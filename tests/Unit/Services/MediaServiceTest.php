<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Jobs\UploadMediaToWsJob;
use App\Services\MediaService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use stdClass;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class MediaServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'properties.ws.url_api' => 'https://ws.test/api',
            'properties.ws.url_api_internal' => 'https://ws.test/api',
            'properties.ws.api_key' => 'test-key',
        ]);
    }

    #[Test]
    public function single_file_upload_successful(): void
    {
        Http::fake([
            config('properties.ws.url_api_internal') . '/files' => Http::response([
                'data' => [['urls' => [
                    'original' => 'http://example.com/original_url',
                    'compressed' => 'http://example.com/compressed_url',
                ]]],
            ], 200),
        ]);

        $file = UploadedFile::fake()->image('test.jpg');
        $params = ['visibility' => 'public', 'path' => 'dir1/sub-dir1'];

        $response = MediaService::make()->attach($file)->params($params)->uploadToWS();

        $this->assertIsArray($response);
        $this->assertArrayHasKey('data', $response);
        $this->assertEquals('http://example.com/original_url', $response['data'][0]['urls']['original']);
    }

    #[Test]
    public function multiple_file_upload_successful(): void
    {
        Http::fake([
            config('properties.ws.url_api_internal') . '/files' => Http::response([
                'data' => [
                    ['urls' => [
                        'original' => 'http://example.com/original_url',
                        'compressed' => 'http://example.com/compressed_url',
                    ]],
                    ['urls' => [
                        'original' => 'http://example.com/original_url_2',
                        'compressed' => 'http://example.com/compressed_url_2',
                    ]],
                ],
            ], 200),
        ]);

        $files = [
            UploadedFile::fake()->image('file1.jpg'),
            UploadedFile::fake()->image('file2.jpg'),
        ];

        $response = MediaService::make()->attach($files)->params(['type' => 'gallery'])->uploadToWS();

        $this->assertCount(2, $response['data']);
        $this->assertEquals('http://example.com/original_url_2', $response['data'][1]['urls']['original']);
    }

    #[Test]
    public function upload_failure_returns_null_and_logs_error(): void
    {
        Http::fake([
            config('properties.ws.url_api_internal') . '/files' => Http::response([
                'error' => 'Invalid API key.',
            ], Response::HTTP_UNAUTHORIZED),
        ]);

        Log::shouldReceive('error')->once()->with('Invalid API key.');

        $file = UploadedFile::fake()->image('fail.jpg');

        $response = MediaService::make()->attach($file)->params(['type' => 'image'])->uploadToWS();

        $this->assertNull($response);
    }

    #[Test]
    public function make_cover_successful_and_resolves_relative_url(): void
    {
        config(['properties.ws.url_api' => 'http://example.com']);
        Http::fake([
            config('properties.ws.url_api_internal') . '/files' => Http::response([
                'data' => [['urls' => [
                    'original' => 'original_url',
                    'compressed' => 'compressed_url',
                ]]],
            ], Response::HTTP_OK),
        ]);

        $cover = MediaService::makeCover(UploadedFile::fake()->image('cover.jpg'), ['type' => 'cover']);

        $this->assertIsObject($cover);
        $this->assertEquals('http://example.com/original_url', $cover->original);
    }

    #[Test]
    public function resolve_prefixes_relative_paths_and_preserves_absolute_urls(): void
    {
        config(['properties.ws.url_api' => 'https://api.ws.example/v1/']);

        $this->assertSame(
            'https://api.ws.example/v1/files/image.webp',
            MediaService::resolve('/files/image.webp'),
        );
        $this->assertSame(
            'https://cdn.example/image.webp',
            MediaService::resolve('https://cdn.example/image.webp'),
        );
    }

    #[Test]
    public function upload_throws_when_model_has_no_scalar_key(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('At least one media upload target must be provided.');

        MediaService::upload(
            UploadedFile::fake()->image('cover.jpg'),
            MediaTestModel::class,
            [],
            'cover',
            [],
            'example.test',
            1,
        );
    }

    #[Test]
    public function upload_discards_staged_file_when_status_cannot_be_cached(): void
    {
        Storage::fake('local');

        Cache::shouldReceive('put')->once()->andReturn(false);
        Cache::shouldReceive('forget')->once();

        try {
            MediaService::upload(
                UploadedFile::fake()->image('cover.jpg'),
                MediaTestModel::class,
                $this->makeModel()->id,
                'cover',
                [],
                'example.test',
                1,
            );
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Unable to store media upload status.', $e->getMessage());
        }

        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    #[Test]
    public function delete_staged_file_logs_warning_when_delete_fails(): void
    {
        $disk = Mockery::mock(Filesystem::class);
        $disk->allows('exists')->with('queued-uploads/a.jpg')->andReturns(true);
        $disk->allows('delete')->with('queued-uploads/a.jpg')->andReturns(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);

        Log::shouldReceive('warning')->once()->with('Unable to delete staged media upload.', [
            'upload_id' => 'upload-1',
            'file_path' => 'queued-uploads/a.jpg',
        ]);

        MediaService::deleteStagedFile('queued-uploads/a.jpg', 'upload-1');
    }

    #[Test]
    public function upload_stages_file_stores_status_and_dispatches_job(): void
    {
        Bus::fake();
        Storage::fake('local');

        $uploadId = MediaService::upload(
            UploadedFile::fake()->image('cover.jpg'),
            MediaTestModel::class,
            $this->makeModel(42)->id,
            'cover',
            ['visibility' => 'public'],
            'example.test',
            7,
        );

        $this->assertTrue(Str::isUuid($uploadId));
        $this->assertCount(1, Storage::disk('local')->allFiles('queued-uploads'));
        $this->assertSame('queued', Cache::get("media-upload-{$uploadId}")['status']);

        Bus::assertDispatchedAfterResponse(
            UploadMediaToWsJob::class,
            fn (UploadMediaToWsJob $job): bool => $job->uploadId === $uploadId
                && $job->modelClass === MediaTestModel::class
                && $job->modelIds === [42]
                && $job->attribute === 'cover'
                && $job->sendingHost === 'example.test',
        );
    }

    #[Test]
    public function upload_status_for_user_returns_status_for_owner_and_null_for_others(): void
    {
        Cache::put('media-upload-upload-1', [
            'upload_id' => 'upload-1',
            'user_id' => 7,
            'model_type' => MediaTestModel::class,
            'model_ids' => [5],
            'attribute' => 'cover',
            'status' => 'uploaded',
            'media' => [['id' => 12]],
        ], 60);

        $this->assertSame([
            'upload_id' => 'upload-1',
            'status' => 'uploaded',
            'model_type' => MediaTestModel::class,
            'model_ids' => [5],
            'attribute' => 'cover',
            'media' => [['id' => 12]],
        ], MediaService::uploadStatusForUser('upload-1', 7));

        $this->assertNull(MediaService::uploadStatusForUser('upload-1', 8));
        $this->assertNull(MediaService::uploadStatusForUser('missing', 7));
    }

    #[Test]
    public function upload_throws_when_target_is_not_an_eloquent_model(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Upload target is not an Eloquent model: stdClass');

        MediaService::upload(
            UploadedFile::fake()->image('cover.jpg'),
            stdClass::class,
            1,
            'cover',
            [],
            'example.test',
            1,
        );
    }

    private function makeModel(int|string|null $id = 1): Model
    {
        $model = new MediaTestModel;
        $model->forceFill(['id' => $id]);

        return $model;
    }
}

final class MediaTestModel extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}
