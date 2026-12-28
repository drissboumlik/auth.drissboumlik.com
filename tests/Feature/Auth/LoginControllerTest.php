<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class LoginControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guest_is_redirected_from_home_to_login(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    #[Test]
    public function can_access_login_page(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertViewIs('auth.login')
            ->assertSee('Login' . config('ui.page.title'))
            ->assertSee('Forgot password');
    }

    #[Test]
    public function authenticated_user_is_redirected_from_login_to_home(): void
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)
            ->get(route('login'))
            ->assertRedirect(route('home'));
    }

    #[Test]
    public function authenticated_user_sees_account_home_page(): void
    {
        $user = UserFactory::new()->create();

        $this->actingAs($user)
            ->get(route('home'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee($user->email)
            ->assertSee(route('profile'))
            ->assertSee(route('users'));
    }

    #[Test]
    public function user_can_login_via_email_and_password(): void
    {
        $user = UserFactory::new()->create();

        $response = $this->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function redirect_to_login_for_non_existent_email(): void
    {
        $response = $this->from(route('login'))->post(route('login.post'), [
            'email' => 'random@email.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[Test]
    public function user_cannot_login_with_invalid_credentials(): void
    {
        $user = UserFactory::new()->create();

        $response = $this->from(route('login'))->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    #[Test]
    public function login_is_throttled_after_too_many_attempts(): void
    {
        $user = UserFactory::new()->create();

        foreach (range(1, 5) as $i) {
            $this->from(route('login'))->post(route('login.post'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->from(route('login'))->post(route('login.post'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
