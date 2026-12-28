<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

final class UploadMediaToWsJob implements ShouldQueue
{
    use Queueable;

    /**
     * @param  class-string<Model>  $modelClass
     * @param  int|string|list<int|string>  $modelIds
     * @param  list<array{file_path: string, original_name: string}>  $files
     */
    public function __construct(
        public readonly string $modelClass,
        public readonly int|string|array $modelIds,
        public readonly string $attribute,
        public readonly string $uploadId,
        public readonly array $files,
        public readonly array $params,
        public readonly string $sendingHost,
        public readonly bool $appendToAttribute = false,
    ) {}

    public function handle(): void
    {
        $probe = $this->newModel();
        if (! method_exists($probe, 'syncMedia') || ! method_exists($probe, 'mediaIds')) {
            throw new RuntimeException("Upload target does not interact with media: {$this->modelClass}");
        }

        $ids = $this->normalizedIds();
        if ($ids === [] || ! $this->query($probe)->whereKey($ids)->exists()) {
            throw new RuntimeException("Upload targets not found for {$this->modelClass}.");
        }

        $mediaIds = array_map(
            fn (Media $item): int => (int) $item->getKey(),
            $this->uploadToWs($this->buildUploadedFiles()),
        );

        $finalValue = $this->appendToAttribute
            ? $this->appendTo($probe, $ids, $mediaIds)
            : $this->replaceOn($probe, $ids, $mediaIds);

        MediaService::markUploadStatus($this->uploadId, 'uploaded', is_array($finalValue) ? $finalValue : [$finalValue]);
        MediaService::deleteStagedFiles($this->files, $this->uploadId);
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Media upload failed.', [
            'upload_id' => $this->uploadId,
            'model_type' => $this->modelClass,
            'model_ids' => $this->modelIds,
            'attribute' => $this->attribute,
            'file_paths' => array_column($this->files, 'file_path'),
            'exception' => $exception->getMessage(),
        ]);

        MediaService::markUploadStatus($this->uploadId, 'failed');
        MediaService::deleteStagedFiles($this->files, $this->uploadId);
    }

    /**
     * @return list<UploadedFile>
     */
    private function buildUploadedFiles(): array
    {
        if ($this->files === []) {
            throw new RuntimeException('At least one staged media file must be provided.');
        }

        $disk = Storage::disk('local');
        $files = [];

        foreach ($this->files as $staged) {
            $path = $disk->path($staged['file_path']);
            if (! is_file($path)) {
                throw new RuntimeException("Staged media upload is missing: {$staged['file_path']}");
            }

            $files[] = new UploadedFile($path, $staged['original_name'], null, null, true);
        }

        return $files;
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return list<Media>
     */
    private function uploadToWs(array $files): array
    {
        $response = MediaService::make()
            ->attach($files)
            ->params($this->params)
            ->uploadToWS($this->sendingHost);

        return $this->mediaFromResponse($response, count($files));
    }

    private function mediaFromResponse(?array $response, int $expectedCount): array
    {
        $data = $response['data'] ?? null;
        if (! is_array($data) || count($data) !== $expectedCount) {
            throw new RuntimeException("WS did not return media URLs for {$this->uploadId}.");
        }

        $media = [];
        foreach ($data as $file) {
            $urls = is_array($file) ? ($file['urls'] ?? null) : null;
            $original = is_array($urls) ? ($urls['original'] ?? $urls['compressed'] ?? null) : null;
            $compressed = is_array($urls) ? ($urls['compressed'] ?? $urls['original'] ?? null) : null;

            if (! is_string($original) || ! is_string($compressed)) {
                throw new RuntimeException("WS did not return media URLs for upload {$this->uploadId}.");
            }

            $media[] = Media::findOrCreateFromUrls($original, $compressed);
        }

        return $media;
    }

    /**
     * One UPDATE for all rows. Skips model events.
     *
     * @param  list<int|string>  $ids
     * @param  list<int>  $mediaIds
     */
    private function replaceOn(Model $model, array $ids, array $mediaIds): mixed
    {
        $model->syncMedia($this->attribute, $mediaIds);

        $values = [$this->attribute => $model->getAttributes()[$this->attribute]];
        if ($model->usesTimestamps() && ($column = $model->getUpdatedAtColumn()) !== null) {
            $values[$column] = $model->fromDateTime($model->freshTimestamp());
        }

        $this->query($model)->whereKey($ids)->update($values);

        return $model->getAttribute($this->attribute);
    }

    /**
     * Existing IDs differ per row, so read-modify-write.
     *
     * @param  list<int|string>  $ids
     * @param  list<int>  $mediaIds
     */
    private function appendTo(Model $model, array $ids, array $mediaIds): mixed
    {
        $models = $this->query($model)->findMany($ids);

        DB::transaction(function () use ($models, $mediaIds): void {
            foreach ($models as $model) {
                $model->syncMedia($this->attribute, [...$model->mediaIds($this->attribute), ...$mediaIds]);
                $model->save();
            }
        });

        return $models->first()->getAttribute($this->attribute);
    }

    private function newModel(): Model
    {
        if (! is_a($this->modelClass, Model::class, true)) {
            throw new RuntimeException("Upload target is not an Eloquent model: {$this->modelClass}");
        }

        return new $this->modelClass;
    }

    private function query(Model $model): Builder
    {
        return $model->newQuery()->withoutGlobalScope(SoftDeletingScope::class);
    }

    /**
     * @return list<int|string>
     */
    private function normalizedIds(): array
    {
        $ids = array_filter(
            Arr::flatten((array) $this->modelIds),
            fn (mixed $id): bool => (is_int($id) || is_string($id)) && $id !== '',
        );

        return array_values(array_unique($ids));
    }
}
