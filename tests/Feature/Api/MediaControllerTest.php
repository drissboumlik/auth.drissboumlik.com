<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Models\Media;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MediaControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = UserFactory::new()->create();
        $this->actingAs($this->user);
    }

    #[Test]
    public function media_index_lists_paginated_media_and_filters_by_url(): void
    {
        $firstId = DB::table('media')->insertGetId([
            'original_url' => 'https://images.example.com/original/portfolio.png',
            'compressed_url' => 'https://images.example.com/compressed/portfolio.webp',
            'url_hash' => hash('sha256', 'portfolio'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('media')->insert([
            'original_url' => 'https://images.example.com/original/other.png',
            'compressed_url' => 'https://images.example.com/compressed/other.webp',
            'url_hash' => hash('sha256', 'other'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson(route('api.media.index', ['per_page' => 1]))
            ->assertOk()
            ->assertJsonPath('pagination.total', 2)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.current_page', 1);

        $this->getJson(route('api.media.index', ['search' => 'portfolio', 'per_page' => 1]))
            ->assertOk()
            ->assertJsonPath('items.0.id', $firstId)
            ->assertJsonPath('items.0.original', 'https://images.example.com/original/portfolio.png')
            ->assertJsonPath('items.0.compressed', 'https://images.example.com/compressed/portfolio.webp')
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('pagination.current_page', 1);
    }

    #[Test]
    public function media_index_caches_the_full_list_and_serves_each_page_from_it(): void
    {
        Cache::flush();
        $this->insertMedia('cached-original.png', 'cached-compressed.webp', 'cached');
        $this->insertMedia('older-original.png', 'older-compressed.webp', 'older');

        $pageOne = route('api.media.index', ['page' => 1, 'per_page' => 1]);
        $this->getJson($pageOne)
            ->assertOk()
            ->assertJsonPath('pagination.total', 2)
            ->assertJsonPath('items.0.original', 'https://images.example.com/older-original.png');

        $this->insertMedia('new-original.png', 'new-compressed.webp', 'new');

        $this->getJson($pageOne)
            ->assertOk()
            ->assertJsonPath('pagination.total', 2)
            ->assertJsonPath('items.0.original', 'https://images.example.com/older-original.png');

        $this->getJson(route('api.media.index', ['page' => 2, 'per_page' => 1]))
            ->assertOk()
            ->assertJsonPath('pagination.total', 2)
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('items.0.original', 'https://images.example.com/cached-original.png');

        $this->getJson(route('api.media.index', ['page' => 1, 'per_page' => 1, 'forget' => 1]))
            ->assertOk()
            ->assertJsonPath('pagination.total', 3)
            ->assertJsonPath('items.0.original', 'https://images.example.com/new-original.png');
    }

    #[Test]
    public function media_index_requires_authentication(): void
    {
        auth()->logout();

        $this->getJson(route('api.media.index'))->assertUnauthorized();
    }

    #[Test]
    public function creating_media_invalidates_the_cached_full_list(): void
    {
        Cache::flush();
        $this->getJson(route('api.media.index'))
            ->assertOk()
            ->assertJsonPath('pagination.total', 0);

        Media::findOrCreateFromUrls(
            'https://images.example.com/original/new.png',
            'https://images.example.com/compressed/new.webp',
        );

        $this->getJson(route('api.media.index'))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('items.0.original', 'https://images.example.com/original/new.png');
    }

    #[Test]
    public function upload_status_returns_upload_for_owner(): void
    {
        $uploadId = $this->createUpload((int) $this->user->id);

        $this->getJson(route('api.uploads.status', ['uploadId' => $uploadId]))
            ->assertOk()
            ->assertJsonStructure(['item'])
            ->assertJsonPath('item.upload_id', $uploadId)
            ->assertJsonPath('item.status', 'queued');
    }

    #[Test]
    public function upload_status_not_found_for_unknown_upload(): void
    {
        $this->getJson(route('api.uploads.status', ['uploadId' => 'does-not-exist']))
            ->assertNotFound()
            ->assertJsonFragment(['message' => 'Upload not found.'])
            ->assertJsonPath('icon', config('ui.icons.error'))
            ->assertJsonPath('class', config('ui.alerts.danger'));
    }

    #[Test]
    public function upload_status_not_found_for_other_users_upload(): void
    {
        $uploadId = $this->createUpload((int) $this->user->id);

        $this->actingAs(UserFactory::new()->create());

        $this->getJson(route('api.uploads.status', ['uploadId' => $uploadId]))
            ->assertNotFound();
    }

    private function createUpload(int $userId): string
    {
        $uploadId = (string) Str::uuid();

        Cache::put("media-upload-{$uploadId}", [
            'upload_id' => $uploadId,
            'user_id' => $userId,
            'model_type' => User::class,
            'model_ids' => [$userId],
            'attribute' => 'avatar',
            'status' => 'queued',
        ], 60);

        return $uploadId;
    }

    private function insertMedia(string $original, string $compressed, string $hash): void
    {
        DB::table('media')->insert([
            'original_url' => "https://images.example.com/{$original}",
            'compressed_url' => "https://images.example.com/{$compressed}",
            'url_hash' => hash('sha256', $hash),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
