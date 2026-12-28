<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Media;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use JsonException;

trait InteractsWithMedia
{
    public function getMedia(string $attribute): Collection
    {
        $this->ensureMediaAttribute($attribute);

        $ids = $this->mediaIds($attribute);
        if ($ids === []) {
            return new Collection;
        }

        $media = Media::query()->whereKey($ids)->get()->keyBy(fn (Media $item): int => (int) $item->getKey());

        return new Collection(array_values(array_filter(
            array_map(fn (int $id): ?Media => $media->get($id), $ids),
        )));
    }

    public function media(string $attribute): Collection
    {
        return $this->getMedia($attribute);
    }

    public function getFirstMedia(string $attribute): ?Media
    {
        return $this->getMedia($attribute)->first();
    }

    public function hasMedia(string $attribute): bool
    {
        return $this->getMedia($attribute)->isNotEmpty();
    }

    /**
     * Replace the stored media IDs for an image attribute.
     *
     * @param  Media|int|array<int, Media|int>|Collection<int, Media>|null  $media
     */
    public function syncMedia(string $attribute, Media|int|array|Collection|null $media): static
    {
        $this->ensureMediaAttribute($attribute);
        $ids = $this->normalizeMediaIds($media);
        $isSingle = $this->mediaAttributeMap()[$attribute] === 'single';

        if ($isSingle && count($ids) > 1) {
            throw new InvalidArgumentException("The {$attribute} media attribute accepts one item.");
        }

        $this->setAttribute($attribute, $isSingle ? ($ids[0] ?? null) : $ids);

        return $this;
    }

    /**
     * Add media IDs without removing existing items.
     *
     * @param  Media|int|array<int, Media|int>|Collection<int, Media>  $media
     */
    public function addMedia(string $attribute, Media|int|array|Collection $media): static
    {
        $this->ensureMediaAttribute($attribute);
        $newIds = $this->normalizeMediaIds($media);

        if ($this->mediaAttributeMap()[$attribute] === 'single') {
            return $this->syncMedia($attribute, $newIds);
        }

        return $this->syncMedia($attribute, [
            ...$this->mediaIds($attribute),
            ...$newIds,
        ]);
    }

    public function clearMedia(string $attribute): static
    {
        return $this->syncMedia($attribute, null);
    }

    /**
     * @return list<int>
     */
    public function mediaIds(string $attribute): array
    {
        $this->ensureMediaAttribute($attribute);

        $value = $this->decodeMediaValue($this->getAttributes()[$attribute] ?? null);
        $values = is_array($value) && array_is_list($value) ? $value : [$value];
        $ids = [];

        foreach ($values as $item) {
            if (is_int($item) || (is_string($item) && ctype_digit($item))) {
                $ids[] = (int) $item;
            }
        }

        return $ids;
    }

    protected function resolveMediaAttribute(string $attribute, mixed $value): mixed
    {
        $this->ensureMediaAttribute($attribute);
        $value = $this->decodeMediaValue($value);

        if ($value === null) {
            return $this->mediaAttributeMap()[$attribute] === 'multiple' ? [] : null;
        }

        if ($this->mediaAttributeMap()[$attribute] === 'single') {
            $resolved = $this->resolveMediaItem($value);

            return is_array($resolved) && ! array_is_list($resolved) ? (object) $resolved : $resolved;
        }

        if (! is_array($value)) {
            return $this->resolveMediaItem($value);
        }

        if (! array_is_list($value)) {
            return $this->resolveMediaItem($value);
        }

        return array_values(array_filter(array_map(
            fn (mixed $item): mixed => $this->resolveMediaItem($item),
            $value,
        )));
    }

    private function resolveMediaItem(mixed $value): mixed
    {
        if (is_int($value) || (is_string($value) && ctype_digit($value))) {
            return Media::query()->find((int) $value)?->toMediaObject();
        }

        if (is_array($value) && (isset($value['original']) || isset($value['compressed']))) {
            return (object) $value;
        }

        return $value;
    }

    /**
     * @param  Media|int|array<int, Media|int>|Collection<int, Media>|null  $media
     * @return list<int>
     */
    private function normalizeMediaIds(Media|int|array|Collection|null $media): array
    {
        if ($media === null) {
            return [];
        }

        $items = $media instanceof Collection || is_array($media) ? $media : [$media];
        $ids = [];

        foreach ($items as $item) {
            $id = $item instanceof Media ? $item->getKey() : $item;
            if (! is_int($id) && (! is_string($id) || ! ctype_digit($id))) {
                throw new InvalidArgumentException('Media references must be media IDs or Media models.');
            }
            $ids[] = (int) $id;
        }

        $uniqueIds = array_values(array_unique($ids));
        if ($uniqueIds !== [] && Media::query()->whereKey($uniqueIds)->count() !== count($uniqueIds)) {
            throw new InvalidArgumentException('One or more media IDs do not exist.');
        }

        return $ids;
    }

    private function ensureMediaAttribute(string $attribute): void
    {
        if (! array_key_exists($attribute, $this->mediaAttributeMap())) {
            throw new InvalidArgumentException("The {$attribute} attribute is not configured for media.");
        }
    }

    /**
     * @return array<string, 'single'|'multiple'>
     */
    protected function mediaAttributeMap(): array
    {
        return [];
    }

    private function decodeMediaValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        try {
            return json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $value;
        }
    }
}
