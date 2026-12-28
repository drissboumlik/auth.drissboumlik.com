<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Throwable;

final class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
            'avatar' => ['nullable', 'image', 'max:5120'],
            'avatar_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'remove_avatar' => ['nullable', 'boolean'],
        ]);

        $attributes = [
            'name' => $data['name'],
            'email' => $data['email'],
        ];

        if (! empty($data['password'])) {
            $attributes['password'] = Hash::make($data['password']);
        }

        $user->update($attributes);

        $uploadId = null;
        $message = 'Profile updated successfully.';

        if ($request->boolean('remove_avatar')) {
            $user->clearMedia('avatar')->save();
        } elseif ($request->hasFile('avatar')) {
            try {
                $uploadId = MediaService::upload(
                    $request->file('avatar'),
                    User::class,
                    $user->id,
                    'avatar',
                    [
                        'visibility' => 'public',
                        'path' => 'users/' . $user->id,
                    ],
                    $request->getHost(),
                    $user->id,
                );
                $message = 'Profile updated successfully. Avatar upload queued.';
            } catch (Throwable $exception) {
                return ApiResponse::internalServerError([
                    'message' => 'Profile updated, but avatar upload could not be queued.',
                    'errors' => ['avatar' => ['Avatar upload could not be queued.']],
                    'user' => $this->formatUser($user->fresh()),
                    'persisted' => true,
                    'exception' => [
                        'instance' => $exception,
                        'message' => 'Failed to queue user avatar upload.',
                    ],
                ]);
            }
        } elseif (! empty($data['avatar_media_id'])) {
            $user->syncMedia('avatar', (int) $data['avatar_media_id'])->save();
        }

        return ApiResponse::ok([
            'message' => $message,
            'user' => $this->formatUser($user->fresh()),
            'upload_id' => $uploadId,
        ]);
    }

    public function destroyAvatar(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->clearMedia('avatar')->save();

        return ApiResponse::ok([
            'message' => 'Avatar removed successfully.',
            'user' => $this->formatUser($user->fresh()),
        ]);
    }

    /**
     * @return array{id: int, name: string, email: string, avatar: ?object}
     */
    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
        ];
    }
}
