<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Database\Factories\UserFactory;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function can_access_password_request_page(): void
    {
        $this->get(route('password.request'))
            ->assertOk()
            ->assertViewIs('auth.passwords.email')
            ->assertSee('Password Request' . config('ui.page.title'))
            ->assertSee('Send Password Reset Link');
    }

    #[Test]
    public function can_request_password_email(): void
    {
        Notification::fake();
        $user = UserFactory::new()->create();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => $user->email,
        ]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
    }

    #[Test]
    public function redirect_to_request_password_for_non_existent_email(): void
    {
        Notification::fake();

        $response = $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'missing@example.com',
        ]);

        $response->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email');
        Notification::assertNothingSent();
    }

    #[Test]
    public function can_access_reset_password_page(): void
    {
        $this->get(route('password.reset', ['token' => Str::random(40), 'email' => 'user@example.com']))
            ->assertOk()
            ->assertViewIs('auth.passwords.reset')
            ->assertSee('Reset Password' . config('ui.page.title'))
            ->assertSee('user@example.com');
    }

    #[Test]
    public function can_reset_password(): void
    {
        $user = UserFactory::new()->create();
        $token = Password::broker()->createToken($user);

        $response = $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ]);

        $response->assertRedirect(route('home'))
            ->assertSessionHas('status');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
        $this->assertFalse(Hash::check('old-password', $user->fresh()->password));
    }

    #[Test]
    public function cannot_reset_password_with_invalid_token(): void
    {
        $user = UserFactory::new()->create();

        $response = $this->from(route('password.reset', ['token' => 'bad-token']))
            ->post(route('password.update'), [
                'token' => 'bad-token',
                'email' => $user->email,
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ]);

        $response->assertRedirect(route('password.reset', ['token' => 'bad-token']))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
