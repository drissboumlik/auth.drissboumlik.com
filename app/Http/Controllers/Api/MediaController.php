<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

final class MediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:200'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:60'],
        ]);

        $page = (int) ($filters['page'] ?? 1);
        $perPage = (int) ($filters['per_page'] ?? 24);
        $search = trim((string) ($filters['search'] ?? ''));

        if ($request->boolean('forget')) {
            Cache::forget('media-index');
        }

        $allMedia = Cache::rememberForever('media-index', function (): array {
            return Media::query()
                ->orderByDesc('id')
                ->get(['id', 'original_url', 'compressed_url'])
                ->map(fn (Media $item): array => [
                    'id' => $item->getKey(),
                    'original' => $item->original_url,
                    'compressed' => $item->compressed_url,
                ])->all();
        });

        $filteredMedia = collect($allMedia)
            ->when($search !== '', fn (Collection $items): Collection => $items
                ->filter(fn (array $item): bool => mb_stripos($item['original'], $search) !== false
                    || mb_stripos($item['compressed'], $search) !== false)
                ->values());

        $total = $filteredMedia->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        return ApiResponse::ok([
            'items' => $filteredMedia->forPage($page, $perPage)->values()->all(),
            'pagination' => [
                'current_page' => $page,
                'last_page' => $lastPage,
                'total' => $total,
            ],
        ]);
    }

    public function uploadStatus(string $uploadId): JsonResponse
    {
        $upload = MediaService::uploadStatusForUser(
            $uploadId,
            (int) Auth::id(),
        );

        if ($upload === null) {
            return ApiResponse::notFound(['message' => 'Upload not found.']);
        }

        return ApiResponse::ok(['item' => $upload]);
    }
}
