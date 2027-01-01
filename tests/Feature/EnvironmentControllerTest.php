<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class EnvironmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private string $originalEnvironmentPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalEnvironmentPath = $this->app->environmentPath();
        $user = UserFactory::new()->create();
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        $this->app->useEnvironmentPath($this->originalEnvironmentPath);

        parent::tearDown();
    }

    #[Test]
    public function guest_cannot_access_environment_page(): void
    {
        auth()->logout();

        $this->get(route('environment'))->assertRedirect(route('login'));
    }

    #[Test]
    public function environment_page_loads_successfully(): void
    {
        $environmentPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'auth-env-page-' . uniqid('', true);
        mkdir($environmentPath);
        $this->app->useEnvironmentPath($environmentPath);
        $environmentFile = $this->app->environmentFilePath();
        file_put_contents($environmentFile, "APP_ENV=local\nAPP_URL=https://auth.test\n");

        try {
            $this->get(route('environment'))
                ->assertOk()
                ->assertViewIs('environment')
                ->assertViewHas('envGroups')
                ->assertSee('APP_ENV')
                ->assertSee('https://auth.test')
                ->assertSee(route('api.environment.update'));
        } finally {
            unlink($environmentFile);
            rmdir($environmentPath);
        }
    }
}
