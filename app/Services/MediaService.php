<?php

declare(strict_types=1);

namespace App\Services;

use App\Jobs\UploadMediaToWsJob;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class MediaService
{
    private const int UPLOAD_STATUS_TTL_SECONDS = 86400;

    private mixed $files;

    private ?array $params;

    public static function make(): self
    {
        $self = new self;
        $self->files = null;
        $self->params = null;

        return $self;
    }

    public function attach(UploadedFile|array $files): self
    {
        $this->files = $files;

        return $this;
    }

    public function params(array $params): self
    {
        $this->params = $params;

        return $this;
    }

    public function uploadToWS(?string $sendingHost = null): ?array
    {
        $http = Http::withHeaders([
            'X-Sending-Host' => $sendingHost ?? request()->getHost(),
            'X-API-KEY' => config('properties.ws.api_key'),
        ])->asMultipart();

        if (is_array($this->files)) {
            foreach ($this->files as $file) {
                $http = $this->attachFile($http, $file);
            }
        } else {
            $http = $this->attachFile($http, $this->files);
        }

        $wsApiUrl = rtrim((string) config('properties.ws.url_api_internal'), '/') . '/files';
        $resp = $http->post($wsApiUrl, $this->params);
        if ($resp->failed()) {
            $error = $resp->json();
            Log::error($error['error'] ?? 'Something went wrong while uploading the files.');

            return null;
        }

        $result = $resp->json();
        if (isset($result['data']) && is_array($result['data'])) {
            foreach ($result['data'] as &$file) {
                if (! isset($file['urls']) || ! is_array($file['urls'])) {
                    continue;
                }

                foreach ($file['urls'] as &$url) {
                    if (is_string($url)) {
                        $url = self::resolve($url);
                    }
                }

                unset($url);
            }

            unset($file);
        }

        return $result;
    }

    private function attachFile(PendingRequest $http, UploadedFile $file): PendingRequest
    {
        return $http->attach(
            'files[]',
            file_get_contents($file->getRealPath()),
            $file->getClientOriginalName()
        );
    }

    public static function makeCover(UploadedFile $file, array $params, ?string $sendingHost = null): ?object
    {
        $result = self::make()->attach($file)->params($params)->uploadToWS($sendingHost);
        if (
            isset($result['data'][0]['urls'])
            && is_array($result['data'])
            && $result['data'] !== []
        ) {
            return (object) $result['data'][0]['urls'];
        }

        return null;
    }

    public static function resolve(string $path): string
    {
        if (preg_match('/^https?:\/\//i', $path) === 1) {
            return $path;
        }

        return rtrim((string) config('properties.ws.url_api'), '/') . '/' . ltrim($path, '/');
    }

    public static function upload(UploadedFile|array $files, string $modelClass, int|string|array $modelIds, string $attribute, array $params, string $sendingHost, int $userId, bool $appendToAttribute = false): string
    {
        if (! is_a($modelClass, Model::class, true)) {
            throw new RuntimeException("Upload target is not an Eloquent model: {$modelClass}");
        }

        $modelIds = array_values(array_unique(array_filter(
            Arr::flatten((array) $modelIds),
            fn (mixed $id): bool => (is_int($id) || is_string($id)) && $id !== '',
        )));

        if ($modelIds === []) {
            throw new RuntimeException('At least one media upload target must be provided.');
        }

        $files = $files instanceof UploadedFile ? [$files] : array_values($files);
        if ($files === []) {
            throw new RuntimeException('At least one media file must be provided.');
        }

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                throw new RuntimeException('Every media upload must be an uploaded file.');
            }
        }

        $uploadId = Str::uuid()->toString();
        $status = [
            'upload_id' => $uploadId,
            'user_id' => $userId,
            'model_type' => $modelClass,
            'model_ids' => $modelIds,
            'attribute' => $attribute,
            'status' => 'queued',
        ];

        $stagedFiles = [];
        try {
            foreach ($files as $file) {
                $filePath = $file->store('queued-uploads', 'local');
                if (! is_string($filePath) || $filePath === '') {
                    throw new RuntimeException('Unable to stage media for upload.');
                }

                $stagedFiles[] = ['file_path' => $filePath, 'original_name' => $file->getClientOriginalName()];
            }

            if (! Cache::put("media-upload-{$uploadId}", $status, self::UPLOAD_STATUS_TTL_SECONDS)) {
                throw new RuntimeException('Unable to store media upload status.');
            }

            dispatch(new UploadMediaToWsJob(
                modelClass: $modelClass,
                modelIds: $modelIds,
                attribute: $attribute,
                uploadId: $uploadId,
                files: $stagedFiles,
                params: $params,
                sendingHost: $sendingHost,
                appendToAttribute: $appendToAttribute,
            ))->afterResponse();
        } catch (Throwable $exception) {
            self::discardQueuedUpload($uploadId, $stagedFiles);

            throw $exception;
        }

        return $uploadId;
    }

    private static function discardQueuedUpload(string $uploadId, array $files): void
    {
        Cache::forget("media-upload-{$uploadId}");

        self::deleteStagedFiles($files, $uploadId);
    }

    public static function deleteStagedFile(string $filePath, string $uploadId): void
    {
        $disk = Storage::disk('local');
        if ($disk->exists($filePath) && ! $disk->delete($filePath)) {
            Log::warning('Unable to delete staged media upload.', [
                'upload_id' => $uploadId,
                'file_path' => $filePath,
            ]);
        }
    }

    public static function deleteStagedFiles(array $files, string $uploadId): void
    {
        foreach ($files as $file) {
            self::deleteStagedFile($file['file_path'], $uploadId);
        }
    }

    /**
     * @return array{upload_id: string, status: string, model_type: string, model_ids: array, attribute: string, media?: array}|null
     */
    public static function uploadStatusForUser(string $uploadId, int $userId): ?array
    {
        $status = Cache::get("media-upload-{$uploadId}");
        if (! is_array($status) || (int) ($status['user_id'] ?? 0) !== $userId) {
            return null;
        }

        $result = [
            'upload_id' => (string) $status['upload_id'],
            'status' => (string) $status['status'],
            'model_type' => (string) $status['model_type'],
            'model_ids' => (array) $status['model_ids'],
            'attribute' => (string) $status['attribute'],
        ];

        if (isset($status['media']) && is_array($status['media'])) {
            $result['media'] = $status['media'];
        }

        return $result;
    }

    public static function markUploadStatus(string $uploadId, string $status, ?array $media = null): void
    {
        $key = "media-upload-{$uploadId}";
        $upload = Cache::get($key);
        if (! is_array($upload)) {
            Log::warning('Media upload status is missing from cache.', [
                'upload_id' => $uploadId,
            ]);

            return;
        }

        $upload['status'] = $status;
        if ($media !== null) {
            $upload['media'] = $media;
        }
        if (! Cache::put($key, $upload, self::UPLOAD_STATUS_TTL_SECONDS)) {
            Log::error('Unable to update media upload status in cache.', [
                'upload_id' => $uploadId,
                'status' => $status,
            ]);
        }
    }
}
