<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Jobs\UploadMediaToWsJob;
use App\Models\Media;
use App\Models\PassportClient;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UserControllerTest extends TestCase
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
    public function guest_cannot_access_users_page_or_api(): void
    {
        auth()->logout();

        $this->get(route('users'))->assertRedirect(route('login'));
        $this->getJson(route('api.users.index'))->assertUnauthorized();
        $this->postJson(route('api.users.store'), [])->assertUnauthorized();
    }

    #[Test]
    public function users_page_renders_successfully(): void
    {
        $this->get(route('users'))
            ->assertOk()
            ->assertViewIs('users')
            ->assertSee('Users');
    }

    #[Test]
    public function users_index_lists_paginated_users_and_filters_by_search(): void
    {
        $alice = UserFactory::new()->create(['name' => 'Alice Example', 'email' => 'alice@example.com']);
        UserFactory::new()->create(['name' => 'Bob Sample', 'email' => 'bob@example.com']);

        $this->getJson(route('api.users.index', ['per_page' => 2]))
            ->assertOk()
            ->assertJsonPath('pagination.total', 3)
            ->assertJsonPath('pagination.last_page', 2);

        $this->getJson(route('api.users.index', ['search' => 'alice']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('items.0.id', $alice->id)
            ->assertJsonPath('items.0.email', 'alice@example.com')
            ->assertJsonPath('items.0.is_current_user', false);
    }

    #[Test]
    public function user_can_be_created_via_ajax(): void
    {
        $response = $this->postJson(route('api.users.store'), [
            'name' => 'New Member',
            'email' => 'new@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'User created successfully.')
            ->assertJsonPath('icon', config('ui.icons.success'))
            ->assertJsonPath('class', config('ui.alerts.success'))
            ->assertJsonPath('item.name', 'New Member')
            ->assertJsonPath('item.email', 'new@example.com')
            ->assertJsonPath('upload_id', null);

        $created = User::query()->where('email', 'new@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secure-password', $created->password));
    }

    #[Test]
    public function creating_user_validates_required_fields_and_unique_email(): void
    {
        $this->postJson(route('api.users.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'password']);

        $this->postJson(route('api.users.store'), [
            'name' => 'Duplicate',
            'email' => $this->user->email,
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    #[Test]
    public function creating_user_with_avatar_queues_ws_upload_job(): void
    {
        Bus::fake();
        Storage::fake('local');

        $response = $this->postJson(route('api.users.store'), [
            'name' => 'Avatar User',
            'email' => 'avatar@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('message', 'User created successfully. Avatar upload queued.');

        $uploadId = $response->json('upload_id');
        $created = User::query()->where('email', 'avatar@example.com')->firstOrFail();
        $this->assertTrue(Str::isUuid((string) $uploadId));

        Bus::assertDispatchedAfterResponse(
            UploadMediaToWsJob::class,
            fn (UploadMediaToWsJob $job): bool => $job->uploadId === $uploadId
                && $job->modelClass === User::class
                && $job->modelIds === [$created->id]
                && $job->attribute === 'avatar',
        );
    }

    #[Test]
    public function creating_user_with_existing_media_attaches_avatar(): void
    {
        $media = Media::findOrCreateFromUrls(
            'https://ws.test/original.png',
            'https://ws.test/compressed.webp',
        );

        $response = $this->postJson(route('api.users.store'), [
            'name' => 'Library User',
            'email' => 'library@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'avatar_media_id' => $media->getKey(),
        ]);

        $response->assertCreated()
            ->assertJsonPath('item.avatar.id', $media->getKey())
            ->assertJsonPath('item.avatar.compressed', 'https://ws.test/compressed.webp');
    }

    #[Test]
    public function user_can_be_updated_with_or_without_changing_password(): void
    {
        $target = UserFactory::new()->create();

        $this->putJson(route('api.users.update', $target), [
            'name' => 'Renamed User',
            'email' => 'renamed@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'User updated successfully.')
            ->assertJsonPath('item.name', 'Renamed User')
            ->assertJsonPath('item.email', 'renamed@example.com');

        $this->assertTrue(Hash::check('password', $target->fresh()->password));

        $this->putJson(route('api.users.update', $target), [
            'name' => 'Renamed User',
            'email' => 'renamed@example.com',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password-123', $target->fresh()->password));
    }

    #[Test]
    public function user_avatar_can_be_updated_via_upload_media_library_and_removed(): void
    {
        Bus::fake();
        Storage::fake('local');
        $target = UserFactory::new()->create();
        $media = Media::findOrCreateFromUrls(
            'https://ws.test/original.png',
            'https://ws.test/compressed.webp',
        );

        $this->putJson(route('api.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'avatar_media_id' => $media->getKey(),
        ])
            ->assertOk()
            ->assertJsonPath('item.avatar.id', $media->getKey());

        $this->putJson(route('api.users.update', $target), [
            'name' => $target->name,
            'email' => $target->email,
            'remove_avatar' => '1',
        ])
            ->assertOk()
            ->assertJsonPath('item.avatar', null);

        $uploadResponse = $this->postJson(route('api.users.update', $target), [
            '_method' => 'PUT',
            'name' => $target->name,
            'email' => $target->email,
            'avatar' => UploadedFile::fake()->image('updated.jpg'),
        ])->assertOk();

        $this->assertTrue(Str::isUuid((string) $uploadResponse->json('upload_id')));
        Bus::assertDispatchedAfterResponse(UploadMediaToWsJob::class);
    }

    #[Test]
    public function user_can_be_deleted_and_revokes_passport_tokens(): void
    {
        $target = UserFactory::new()->create();
        $client = Passport::client()->newQuery()->create([
            'id' => (string) Str::uuid(),
            'name' => 'Test Client',
            'secret' => 'test-secret',
            'redirect_uris' => ['https://example.com/callback'],
            'grant_types' => ['authorization_code'],
            'revoked' => false,
        ]);
        $token = Passport::token()->newQuery()->create([
            'id' => Str::random(80),
            'user_id' => $target->id,
            'client_id' => (string) $client->getKey(),
            'name' => 'test-token',
            'scopes' => [],
            'revoked' => false,
            'expires_at' => Carbon::now()->addHour(),
        ]);

        $this->deleteJson(route('api.users.destroy', $target))
            ->assertOk()
            ->assertJsonPath('message', 'User deleted successfully.');

        $this->assertDatabaseMissing('users', ['id' => $target->id]);
        $this->assertDatabaseHas('oauth_access_tokens', [
            'id' => $token->getKey(),
            'revoked' => true,
        ]);
        $this->assertInstanceOf(PassportClient::class, $client);
    }

    #[Test]
    public function user_cannot_delete_their_own_account(): void
    {
        $this->deleteJson(route('api.users.destroy', $this->user))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'You cannot delete your own account.')
            ->assertJsonPath('icon', config('ui.icons.error'))
            ->assertJsonPath('class', config('ui.alerts.danger'));

        $this->assertDatabaseHas('users', ['id' => $this->user->id]);
    }
}
