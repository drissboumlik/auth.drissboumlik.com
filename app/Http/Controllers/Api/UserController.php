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
use Laravel\Passport\Passport;
use Throwable;

final class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:200'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:60'],
        ]);

        $perPage = (int) ($filters['per_page'] ?? 15);
        $search = trim((string) ($filters['search'] ?? ''));

        $paginator = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->paginate($perPage);

        return ApiResponse::ok([
            'items' => collect($paginator->items())
                ->map(fn (User $user): array => $this->formatUser($user))
                ->values()
                ->all(),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'avatar' => ['nullable', 'image', 'max:5120'],
            'avatar_media_id' => ['nullable', 'integer', 'exists:media,id'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $uploadId = null;
        $message = 'User created successfully.';

        if ($request->hasFile('avatar')) {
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
                    (int) Auth::id(),
                );
                $message = 'User created successfully. Avatar upload queued.';
            } catch (Throwable $exception) {
                return ApiResponse::internalServerError([
                    'message' => 'User created, but avatar upload could not be queued.',
                    'item' => $this->formatUser($user->fresh()),
                    'persisted' => true,
                    'errors' => ['avatar' => ['Avatar upload could not be queued.']],
                    'exception' => [
                        'instance' => $exception,
                        'message' => 'Failed to queue new user avatar upload.',
                    ],
                ]);
            }
        } elseif (! empty($data['avatar_media_id'])) {
            $user->syncMedia('avatar', (int) $data['avatar_media_id'])->save();
        }

        return ApiResponse::created([
            'message' => $message,
            'item' => $this->formatUser($user->fresh()),
            'upload_id' => $uploadId,
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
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
        $message = 'User updated successfully.';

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
                    (int) Auth::id(),
                );
                $message = 'User updated successfully. Avatar upload queued.';
            } catch (Throwable $exception) {
                return ApiResponse::internalServerError([
                    'message' => 'User updated, but avatar upload could not be queued.',
                    'item' => $this->formatUser($user->fresh()),
                    'persisted' => true,
                    'errors' => ['avatar' => ['Avatar upload could not be queued.']],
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
            'item' => $this->formatUser($user->fresh()),
            'upload_id' => $uploadId,
        ]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === (int) $request->user()?->id) {
            return ApiResponse::unprocessable([
                'message' => 'You cannot delete your own account.',
            ]);
        }

        Passport::token()
            ->newQuery()
            ->where('user_id', $user->getAuthIdentifier())
            ->where('revoked', false)
            ->update(['revoked' => true]);

        $user->delete();

        return ApiResponse::ok([
            'message' => 'User deleted successfully.',
        ]);
    }

    /**
     * @return array{id: int, name: string, email: string, avatar: ?object, created_at: ?string, is_current_user: bool}
     */
    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'created_at' => $user->created_at?->toIso8601String(),
            'is_current_user' => $user->id === (int) Auth::id(),
        ];
    }
}
