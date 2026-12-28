<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs;

use App\Jobs\UploadMediaToWsJob;
use App\Models\Concerns\InteractsWithMedia;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use stdClass;
use Tests\TestCase;

final class UploadMediaToWsJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'properties.ws.url_api' => 'https://ws.test/api',
            'properties.ws.url_api_internal' => 'https://ws.test/api',
            'properties.ws.api_key' => 'test-key',
        ]);

        Schema::create('upload_test_models', function (Blueprint $table): void {
            $table->id();
            $table->json('cover')->nullable();
            $table->timestamps();
        });
        Schema::create('upload_test_models_without_media', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('upload_test_models');
        Schema::dropIfExists('upload_test_models_without_media');

        parent::tearDown();
    }

    #[Test]
    public function handle_uploads_single_file_and_stores_a_media_reference(): void
    {
        Storage::fake('local');
        $this->fakeWs([
            [
                'file_name' => 'original',
                'urls' => ['original' => 'https://ws.test/original.jpg', 'compressed' => 'https://ws.test/compressed.jpg'],
            ],
        ]);
        $model = UploadTestModel::query()->create();
        $uploadId = $this->createUpload($model);
        $filePath = $this->stage('cover.jpg');

        $this->makeJob($model, $uploadId, [$this->staged($filePath, 'cover.jpg')])->handle();

        $this->assertSame('uploaded', Cache::get($this->cacheKey($uploadId))['status']);
        $this->assertCount(1, $model->fresh()->cover);
        $this->assertSame(1, Media::query()->count());
        $this->assertSame('https://ws.test/original.jpg', $model->fresh()->cover[0]->original);
        $this->assertSame('https://ws.test/compressed.jpg', $model->fresh()->cover[0]->compressed);
        Storage::disk('local')->assertMissing($filePath);
        Http::assertSent(fn ($request): bool => $request->hasHeader('X-Sending-Host', 'example.test'));
    }

    #[Test]
    public function handle_appends_to_existing_list(): void
    {
        Storage::fake('local');
        $this->fakeWs([
            ['file_name' => 'new', 'urls' => ['original' => 'https://ws.test/new.jpg']],
        ]);
        $model = UploadTestModel::query()->create();
        $model->syncMedia('cover', Media::findOrCreateFromUrls('https://ws.test/old.jpg', 'https://ws.test/old.jpg'))->save();
        $uploadId = $this->createUpload($model);
        $filePath = $this->stage('new.jpg');

        $this->makeJob($model, $uploadId, [$this->staged($filePath, 'new.jpg')], append: true)->handle();

        $cover = $model->fresh()->cover;
        $this->assertCount(2, $cover);
        $this->assertSame('https://ws.test/old.jpg', $cover[0]->original);
        $this->assertSame('https://ws.test/new.jpg', $cover[1]->original);
    }

    #[Test]
    public function handle_marks_upload_failed_when_target_model_is_gone(): void
    {
        Storage::fake('local');
        $model = new UploadTestModel;
        $model->id = 999;

        $uploadId = $this->createUpload($model);
        $filePath = $this->stage('cover.jpg');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Upload targets not found for ' . UploadTestModel::class);

        $this->makeJob($model, $uploadId, [$this->staged($filePath, 'cover.jpg')])->handle();
    }

    #[Test]
    public function failed_marks_upload_failed_and_removes_staged_file(): void
    {
        Storage::fake('local');
        $model = UploadTestModel::query()->create();
        $uploadId = $this->createUpload($model);
        $filePath = $this->stage('cover.jpg');

        $this->makeJob($model, $uploadId, [$this->staged($filePath, 'cover.jpg')])
            ->failed(new RuntimeException('WS unavailable'));

        $this->assertSame('failed', Cache::get($this->cacheKey($uploadId))['status']);
        Storage::disk('local')->assertMissing($filePath);
    }

    #[Test]
    public function handle_throws_when_no_files_are_staged(): void
    {
        Storage::fake('local');
        $model = UploadTestModel::query()->create();
        $uploadId = $this->createUpload($model);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('At least one staged media file must be provided.');

        $this->makeJob($model, $uploadId, [])->handle();
    }

    #[Test]
    public function handle_throws_when_staged_file_is_missing(): void
    {
        Storage::fake('local');
        $model = UploadTestModel::query()->create();
        $uploadId = $this->createUpload($model);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Staged media upload is missing: queued-uploads/missing.jpg');

        $this->makeJob($model, $uploadId, [$this->staged('queued-uploads/missing.jpg', 'missing.jpg')])->handle();
    }

    #[Test]
    public function handle_throws_when_ws_returns_no_media_urls(): void
    {
        Storage::fake('local');
        Http::fake([
            config('properties.ws.url_api_internal') . '/files' => Http::response([], 500),
        ]);
        $model = UploadTestModel::query()->create();
        $uploadId = $this->createUpload($model);
        $filePath = $this->stage('cover.jpg');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage("WS did not return media URLs for {$uploadId}");

        $this->makeJob($model, $uploadId, [$this->staged($filePath, 'cover.jpg')])->handle();
    }

    #[Test]
    public function handle_throws_when_target_is_not_an_eloquent_model(): void
    {
        Storage::fake('local');

        $job = new UploadMediaToWsJob(
            modelClass: stdClass::class,
            modelIds: 1,
            attribute: 'cover',
            uploadId: (string) Str::uuid(),
            files: [$this->staged('queued-uploads/cover.jpg', 'cover.jpg')],
            params: [],
            sendingHost: 'example.test',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Upload target is not an Eloquent model: stdClass');

        $job->handle();
    }

    #[Test]
    public function handle_throws_when_eloquent_target_does_not_interact_with_media(): void
    {
        $model = UploadTestModelWithoutMedia::query()->create();

        $job = new UploadMediaToWsJob(
            modelClass: UploadTestModelWithoutMedia::class,
            modelIds: $model->getKey(),
            attribute: 'cover',
            uploadId: (string) Str::uuid(),
            files: [],
            params: [],
            sendingHost: 'example.test',
        );

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Upload target does not interact with media: ' . UploadTestModelWithoutMedia::class,
        );

        $job->handle();
    }

    #[Test]
    public function handle_bumps_updated_at_when_replacing_on_a_timestamped_model(): void
    {
        Storage::fake('local');
        $this->fakeWs([
            ['urls' => ['original' => 'https://ws.test/new.jpg']],
        ]);

        Carbon::setTestNow('2026-01-01 00:00:00');
        $model = UploadTestModel::query()->create();
        $uploadId = $this->createUpload($model);
        $filePath = $this->stage('new.jpg');

        Carbon::setTestNow('2026-01-02 12:00:00');

        $this->makeJob($model, $uploadId, [$this->staged($filePath, 'new.jpg')])->handle();

        $fresh = $model->fresh();
        $this->assertSame('2026-01-02 12:00:00', $fresh->updated_at->toDateTimeString());
        $this->assertSame('2026-01-01 00:00:00', $fresh->created_at->toDateTimeString());
        $this->assertSame('https://ws.test/new.jpg', $fresh->cover[0]->original);
    }

    #[Test]
    #[DataProvider('invalidWsEntries')]
    public function handle_throws_when_ws_entry_is_invalid(mixed $entry): void
    {
        Storage::fake('local');
        $this->fakeWs([$entry]);
        $model = UploadTestModel::query()->create();
        $uploadId = $this->createUpload($model);
        $filePath = $this->stage('cover.jpg');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('WS did not return media URLs');

        $this->makeJob($model, $uploadId, [$this->staged($filePath, 'cover.jpg')])->handle();
    }

    public static function invalidWsEntries(): array
    {
        return [
            'entry is not an array' => ['not-an-array'],
            'urls missing' => [['file_name' => 'cover']],
            'urls not an array' => [['urls' => 'https://ws.test/a.jpg']],
            'urls empty' => [['urls' => []]],
            'urls contain no string URL' => [['urls' => ['original' => 123, 'compressed' => false]]],
        ];
    }

    private function fakeWs(array $data): void
    {
        Http::fake([
            config('properties.ws.url_api_internal') . '/files' => Http::response(['data' => $data]),
        ]);
    }

    private function stage(string $name): string
    {
        return UploadedFile::fake()->image($name)->store('queued-uploads', 'local');
    }

    private function staged(string $filePath, string $originalName): array
    {
        return ['file_path' => $filePath, 'original_name' => $originalName];
    }

    private function createUpload(Model $model): string
    {
        $uploadId = (string) Str::uuid();
        Cache::put($this->cacheKey($uploadId), [
            'upload_id' => $uploadId,
            'user_id' => 1,
            'model_type' => $model::class,
            'model_ids' => [(string) $model->getKey()],
            'attribute' => 'cover',
            'status' => 'queued',
        ], 86400);

        return $uploadId;
    }

    private function makeJob(Model $model, string $uploadId, array $files, bool $append = false): UploadMediaToWsJob
    {
        return new UploadMediaToWsJob(
            modelClass: $model::class,
            modelIds: $model->getKey(),
            attribute: 'cover',
            uploadId: $uploadId,
            files: $files,
            params: ['visibility' => 'public', 'path' => 'uploads/test'],
            sendingHost: 'example.test',
            appendToAttribute: $append,
        );
    }

    private function cacheKey(string $uploadId): string
    {
        return 'media-upload-' . $uploadId;
    }
}

final class UploadTestModel extends Model
{
    use InteractsWithMedia;

    protected $table = 'upload_test_models';

    protected $guarded = [];

    protected $casts = ['cover' => 'object'];

    protected function mediaAttributeMap(): array
    {
        return ['cover' => 'multiple'];
    }

    public function getCoverAttribute(mixed $value): mixed
    {
        return $this->resolveMediaAttribute('cover', $value);
    }
}

final class UploadTestModelWithoutMedia extends Model
{
    protected $table = 'upload_test_models_without_media';

    protected $guarded = [];
}
