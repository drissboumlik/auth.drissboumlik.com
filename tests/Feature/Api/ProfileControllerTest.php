<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Jobs\UploadMediaToWsJob;
use App\Models\Media;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ProfileControllerTest extends TestCase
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
    public function guest_cannot_update_profile_or_remove_avatar(): void
    {
        auth()->logout();

        $this->postJson(route('api.profile.update'), [])->assertUnauthorized();
        $this->deleteJson(route('api.profile.avatar.destroy'))->assertUnauthorized();
    }

    #[Test]
    public function user_can_update_name_and_email(): void
    {
        $this->postJson(route('api.profile.update'), [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Profile updated successfully.')
            ->assertJsonPath('icon', config('ui.icons.success'))
            ->assertJsonPath('class', config('ui.alerts.success'))
            ->assertJsonPath('user.name', 'Updated Name')
            ->assertJsonPath('user.email', 'updated@example.com');

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);
        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));
    }

    #[Test]
    public function update_profile_fails_with_invalid_or_duplicate_email(): void
    {
        $other = UserFactory::new()->create(['email' => 'taken@example.com']);

        $this->postJson(route('api.profile.update'), [
            'name' => 'Test User',
            'email' => 'invalid-email',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->postJson(route('api.profile.update'), [
            'name' => 'Test User',
            'email' => $other->email,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    #[Test]
    public function user_can_update_password_with_valid_current_password(): void
    {
        $this->postJson(route('api.profile.update'), [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'current_password' => 'password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Profile updated successfully.')
            ->assertJsonPath('icon', config('ui.icons.success'))
            ->assertJsonPath('class', config('ui.alerts.success'));

        $this->assertTrue(Hash::check('new-secure-password', $this->user->fresh()->password));
    }

    #[Test]
    public function password_update_requires_valid_current_password(): void
    {
        $this->postJson(route('api.profile.update'), [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'current_password' => 'wrong-password',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));
    }

    #[Test]
    public function uploading_avatar_queues_ws_media_upload_job(): void
    {
        Bus::fake();
        Storage::fake('local');

        $response = $this->postJson(route('api.profile.update'), [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'avatar' => UploadedFile::fake()->image('avatar.jpg'),
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Profile updated successfully. Avatar upload queued.')
            ->assertJsonPath('icon', config('ui.icons.success'))
            ->assertJsonPath('class', config('ui.alerts.success'));

        $uploadId = (string) $response->json('upload_id');
        $this->assertTrue(Str::isUuid($uploadId));
        $this->assertCount(1, Storage::disk('local')->allFiles('queued-uploads'));

        Bus::assertDispatchedAfterResponse(
            UploadMediaToWsJob::class,
            fn (UploadMediaToWsJob $job): bool => $job->uploadId === $uploadId
                && $job->modelClass === User::class
                && $job->modelIds === [$this->user->id]
                && $job->attribute === 'avatar'
                && $job->params === [
                    'visibility' => 'public',
                    'path' => 'users/' . $this->user->id,
                ],
        );
    }

    #[Test]
    public function user_can_select_existing_media_as_avatar(): void
    {
        $media = Media::findOrCreateFromUrls(
            'https://ws.test/original.png',
            'https://ws.test/compressed.webp',
        );

        $this->postJson(route('api.profile.update'), [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'avatar_media_id' => $media->getKey(),
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Profile updated successfully.')
            ->assertJsonPath('user.avatar.id', $media->getKey())
            ->assertJsonPath('user.avatar.original', 'https://ws.test/original.png')
            ->assertJsonPath('user.avatar.compressed', 'https://ws.test/compressed.webp');
    }

    #[Test]
    public function user_can_remove_avatar_via_update_and_delete_endpoint(): void
    {
        $media = Media::findOrCreateFromUrls(
            'https://ws.test/original.png',
            'https://ws.test/compressed.webp',
        );
        $this->user->syncMedia('avatar', $media)->save();
        $this->actingAs($this->user->fresh());

        $this->postJson(route('api.profile.update'), [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'remove_avatar' => '1',
        ])
            ->assertOk()
            ->assertJsonPath('user.avatar', null);

        $this->user->refresh()->syncMedia('avatar', $media)->save();
        $this->actingAs($this->user->fresh());

        $this->deleteJson(route('api.profile.avatar.destroy'))
            ->assertOk()
            ->assertJsonPath('message', 'Avatar removed successfully.')
            ->assertJsonPath('icon', config('ui.icons.success'))
            ->assertJsonPath('class', config('ui.alerts.success'))
            ->assertJsonPath('user.avatar', null);
    }
}
