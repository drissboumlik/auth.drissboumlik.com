<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Models\Media;
use App\Models\PassportClient;
use Database\Factories\UserFactory;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Passport\Contracts\AuthorizationViewResponse;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class OAuthServerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function passport_client_model_is_configured_and_skips_authorization(): void
    {
        $user = UserFactory::new()->create();
        $client = new PassportClient;

        $this->assertSame(PassportClient::class, Passport::clientModel());
        $this->assertTrue($client->skipsAuthorization($user, []));
    }

    #[Test]
    public function authorization_view_response_is_bound_in_container(): void
    {
        $response = $this->app->make(AuthorizationViewResponse::class);

        $this->assertInstanceOf(AuthorizationViewResponse::class, $response);
    }

    #[Test]
    public function unauthenticated_exception_without_redirect_redirects_to_login(): void
    {
        $handler = $this->app->make(ExceptionHandler::class);
        $request = Request::create('/oauth/authorize', 'GET');
        $request->setLaravelSession($this->app['session.store']);

        $response = $handler->render($request, new AuthenticationException);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(route('login'), $response->headers->get('Location'));
    }

    #[Test]
    public function unauthenticated_json_request_returns_401(): void
    {
        $handler = $this->app->make(ExceptionHandler::class);
        $request = Request::create('/api/user', 'GET', server: ['HTTP_ACCEPT' => 'application/json']);

        $response = $handler->render($request, new AuthenticationException);

        $this->assertSame(401, $response->getStatusCode());
    }

    #[Test]
    public function api_user_returns_authenticated_user_profile(): void
    {
        $user = UserFactory::new()->create();
        Passport::actingAs($user);

        $this->getJson(route('api.user'))
            ->assertOk()
            ->assertExactJson([
                'message' => 'Operation succeeded!',
                'icon' => config('ui.icons.success'),
                'class' => config('ui.alerts.success'),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => null,
                ],
            ]);
    }

    #[Test]
    public function api_user_includes_resolved_avatar_media_object(): void
    {
        $media = Media::findOrCreateFromUrls(
            'https://ws.test/original.png',
            'https://ws.test/compressed.webp',
        );
        $user = UserFactory::new()->create();
        $user->syncMedia('avatar', $media)->save();
        Passport::actingAs($user->fresh());

        $this->getJson(route('api.user'))
            ->assertOk()
            ->assertExactJson([
                'message' => 'Operation succeeded!',
                'icon' => config('ui.icons.success'),
                'class' => config('ui.alerts.success'),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'avatar' => [
                        'id' => $media->getKey(),
                        'original' => 'https://ws.test/original.png',
                        'compressed' => 'https://ws.test/compressed.webp',
                    ],
                ],
            ]);
    }

    #[Test]
    public function api_user_requires_authentication(): void
    {
        $this->getJson(route('api.user'))->assertUnauthorized();
    }

    #[Test]
    public function oauth_authorize_redirects_guest_to_login(): void
    {
        $client = $this->createPassportClient();

        $response = $this->get('/oauth/authorize?' . http_build_query([
            'client_id' => $client->getKey(),
            'redirect_uri' => 'https://example.com/admin/oauth/callback',
            'response_type' => 'code',
            'scope' => '',
            'state' => 'test-state',
        ]));

        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function oauth_authorize_skips_consent_and_redirects_with_code(): void
    {
        $user = UserFactory::new()->create();
        $client = $this->createPassportClient();

        $response = $this->actingAs($user)->get('/oauth/authorize?' . http_build_query([
            'client_id' => $client->getKey(),
            'redirect_uri' => 'https://example.com/admin/oauth/callback',
            'response_type' => 'code',
            'scope' => '',
            'state' => 'test-state',
        ]));

        $response->assertRedirect();
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://example.com/admin/oauth/callback?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('test-state', $query['state'] ?? null);
        $this->assertNotEmpty($query['code'] ?? null);
    }

    #[Test]
    public function oauth_authorize_with_prompt_login_logs_out_and_redirects_to_login(): void
    {
        $user = UserFactory::new()->create();
        $client = $this->createPassportClient();

        $response = $this->actingAs($user)->get('/oauth/authorize?' . http_build_query([
            'client_id' => $client->getKey(),
            'redirect_uri' => 'https://example.com/admin/oauth/callback',
            'response_type' => 'code',
            'scope' => '',
            'state' => 'test-state',
            'prompt' => 'login',
        ]));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    #[Test]
    public function logout_without_logout_all_clients_keeps_tokens_active(): void
    {
        $user = UserFactory::new()->create();
        $client = $this->createPassportClient();
        $token = $this->createAccessToken($user->id, (string) $client->getKey());

        $response = $this->actingAs($user)->post(route('logout'), [
            'logout_all_clients' => '0',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('oauth_access_tokens', [
            'id' => $token->getKey(),
            'revoked' => false,
        ]);
    }

    #[Test]
    public function logout_with_logout_all_clients_revokes_only_current_users_tokens(): void
    {
        $user = UserFactory::new()->create();
        $otherUser = UserFactory::new()->create();
        $client = $this->createPassportClient();

        $userTokenA = $this->createAccessToken($user->id, (string) $client->getKey());
        $userTokenB = $this->createAccessToken($user->id, (string) $client->getKey());
        $otherToken = $this->createAccessToken($otherUser->id, (string) $client->getKey());

        $response = $this->actingAs($user)->post(route('logout'), [
            'logout_all_clients' => '1',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $this->assertDatabaseHas('oauth_access_tokens', [
            'id' => $userTokenA->getKey(),
            'revoked' => true,
        ]);
        $this->assertDatabaseHas('oauth_access_tokens', [
            'id' => $userTokenB->getKey(),
            'revoked' => true,
        ]);
        $this->assertDatabaseHas('oauth_access_tokens', [
            'id' => $otherToken->getKey(),
            'revoked' => false,
        ]);
    }

    private function createPassportClient(): PassportClient
    {
        return Passport::client()->newQuery()->create([
            'id' => (string) Str::uuid(),
            'name' => 'Test Client',
            'secret' => 'test-secret',
            'redirect_uris' => ['https://example.com/admin/oauth/callback'],
            'grant_types' => ['authorization_code'],
            'revoked' => false,
        ]);
    }

    private function createAccessToken(int $userId, string $clientId): mixed
    {
        return Passport::token()->newQuery()->create([
            'id' => Str::random(80),
            'user_id' => $userId,
            'client_id' => $clientId,
            'name' => 'test-token',
            'scopes' => [],
            'revoked' => false,
            'expires_at' => Carbon::now()->addHour(),
        ]);
    }
}
