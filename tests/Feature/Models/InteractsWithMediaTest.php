<?php

declare(strict_types=1);

namespace Tests\Feature\Models;

use App\Models\Concerns\InteractsWithMedia;
use App\Models\Media;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class InteractsWithMediaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_returns_empty_collections_and_supports_media_alias_helpers(): void
    {
        $model = new MediaTraitTestModel;
        $model->setRawAttributes(['single_media' => null, 'multiple_media' => null], true);

        $this->assertInstanceOf(Collection::class, $model->getMedia('multiple_media'));
        $this->assertTrue($model->getMedia('multiple_media')->isEmpty());
        $this->assertTrue($model->media('multiple_media')->isEmpty());
        $this->assertNull($model->getFirstMedia('single_media'));
        $this->assertFalse($model->hasMedia('single_media'));
        $this->assertSame([], $model->multiple_media);
    }

    #[Test]
    public function it_resolves_media_ids_and_legacy_media_values(): void
    {
        $first = $this->makeMedia('first');
        $second = $this->makeMedia('second');
        $model = new MediaTraitTestModel;
        $model->setRawAttributes([
            'single_media' => (string) $first->getKey(),
            'multiple_media' => json_encode([
                $first->getKey(),
                999999,
                ['original' => 'https://images.test/legacy.png', 'compressed' => 'https://images.test/legacy.webp'],
            ], JSON_THROW_ON_ERROR),
        ], true);

        $this->assertSame($first->getKey(), $model->single_media->id);
        $this->assertSame($first->getKey(), $model->getFirstMedia('single_media')?->getKey());
        $this->assertTrue($model->hasMedia('single_media'));
        $this->assertSame(
            [
                ['id' => $first->getKey(), 'original' => $first->original_url, 'compressed' => $first->compressed_url],
                ['original' => 'https://images.test/legacy.png', 'compressed' => 'https://images.test/legacy.webp'],
            ],
            array_map(
                fn (mixed $media): array => (array) $media,
                $model->multiple_media,
            ),
        );

        $model->setRawAttributes(['multiple_media' => (string) $second->getKey()], true);
        $this->assertSame($second->getKey(), $model->multiple_media->id);
    }

    #[Test]
    public function it_syncs_adds_and_clears_media_references(): void
    {
        $first = $this->makeMedia('sync-first');
        $second = $this->makeMedia('sync-second');
        $model = new MediaTraitTestModel;

        $this->assertSame($model, $model->syncMedia('multiple_media', $first));
        $model->addMedia('multiple_media', $second);
        $this->assertSame([$first->getKey(), $second->getKey()], $model->mediaIds('multiple_media'));

        $model->addMedia('single_media', $first);
        $this->assertSame([$first->getKey()], $model->mediaIds('single_media'));

        $model->clearMedia('multiple_media');
        $this->assertSame([], $model->mediaIds('multiple_media'));
        $model->clearMedia('single_media');
        $this->assertSame([], $model->mediaIds('single_media'));
    }

    #[Test]
    public function it_rejects_invalid_media_ids_and_unconfigured_attributes(): void
    {
        $model = new MediaTraitTestModel;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The image attribute is not configured for media.');
        $model->mediaIds('image');
    }

    #[Test]
    public function it_rejects_attributes_when_no_media_map_is_defined(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The image attribute is not configured for media.');
        (new MediaWithoutMapTestModel)->mediaIds('image');
    }

    #[Test]
    public function it_rejects_non_id_values_missing_records_and_multiple_ids_for_single_media(): void
    {
        $model = new MediaTraitTestModel;
        $media = $this->makeMedia('validation');
        $secondMedia = $this->makeMedia('validation-second');

        try {
            $model->syncMedia('multiple_media', ['not-a-media-id']);
            $this->fail('Non-ID values must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('Media references must be media IDs or Media models.', $exception->getMessage());
        }

        try {
            $model->syncMedia('multiple_media', [$media->getKey(), 999999]);
            $this->fail('Missing media records must be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertSame('One or more media IDs do not exist.', $exception->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('The single_media media attribute accepts one item.');
        $model->syncMedia('single_media', [$media->getKey(), $secondMedia->getKey()]);
    }

    #[Test]
    public function it_preserves_malformed_json_as_a_legacy_value(): void
    {
        $model = new MediaTraitTestModel;
        $model->setRawAttributes(['multiple_media' => '{invalid-json'], true);

        $this->assertSame('{invalid-json', $model->multiple_media);
    }

    #[Test]
    public function it_resolves_a_legacy_object_stored_in_a_multiple_media_attribute(): void
    {
        $model = new MediaTraitTestModel;
        $model->setRawAttributes([
            'multiple_media' => json_encode([
                'original' => 'https://images.test/legacy.png',
                'compressed' => 'https://images.test/legacy.webp',
            ], JSON_THROW_ON_ERROR),
        ], true);

        $resolved = $model->multiple_media;

        $this->assertIsObject($resolved);
        $this->assertSame('https://images.test/legacy.png', $resolved->original);
        $this->assertSame('https://images.test/legacy.webp', $resolved->compressed);
    }

    private function makeMedia(string $name): Media
    {
        return Media::findOrCreateFromUrls(
            "https://images.test/{$name}-original.png",
            "https://images.test/{$name}-compressed.webp",
        );
    }
}

final class MediaWithoutMapTestModel extends Model
{
    use InteractsWithMedia;
}

final class MediaTraitTestModel extends Model
{
    use InteractsWithMedia;

    protected $casts = [
        'single_media' => 'object',
        'multiple_media' => 'array',
    ];

    public function getSingleMediaAttribute(mixed $value): mixed
    {
        return $this->resolveMediaAttribute('single_media', $value);
    }

    public function getMultipleMediaAttribute(mixed $value): mixed
    {
        return $this->resolveMediaAttribute('multiple_media', $value);
    }

    protected function mediaAttributeMap(): array
    {
        return ['single_media' => 'single', 'multiple_media' => 'multiple'];
    }
}
