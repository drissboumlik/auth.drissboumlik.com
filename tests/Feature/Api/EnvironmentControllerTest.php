<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Console\Kernel as ConsoleKernelContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Mockery;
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
    public function guest_cannot_update_environment_variables(): void
    {
        auth()->logout();

        $this->postJson(route('api.environment.update'), [
            'APP_ENV' => 'testing',
        ])->assertUnauthorized();
    }

    #[Test]
    public function sets_environment_variables_successfully(): void
    {
        $environmentPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'auth-env-api-' . uniqid('', true);
        mkdir($environmentPath);
        $this->app->useEnvironmentPath($environmentPath);
        $environmentFile = $this->app->environmentFilePath();
        file_put_contents($environmentFile, "APP_ENV=local\n");

        $artisan = Mockery::mock(ConsoleKernelContract::class);
        $artisan->expects('call')->with('config:clear')->andReturns(0);
        Artisan::swap($artisan);

        try {
            $response = $this->postJson(route('api.environment.update'), [
                'APP_ENV' => 'testing',
                'UNSUPPORTED' => 'ignored',
            ]);

            $response->assertOk()
                ->assertJson([
                    'message' => 'Env vars were set successfully!',
                    'icon' => config('ui.icons.success'),
                    'class' => config('ui.alerts.success'),
                ]);

            $contents = file_get_contents($environmentFile);
            $this->assertStringContainsString('APP_ENV="testing"', $contents);
            $this->assertStringNotContainsString('UNSUPPORTED', $contents);
        } finally {
            unlink($environmentFile);
            rmdir($environmentPath);
        }
    }

    #[Test]
    public function handles_failure_when_setting_environment_variables(): void
    {
        $environmentPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'auth-env-missing-' . uniqid('', true);
        $this->app->useEnvironmentPath($environmentPath);
        set_error_handler(static fn (): bool => true);

        try {
            $response = $this->postJson(route('api.environment.update'), [
                'APP_ENV' => 'testing',
            ]);

            $response->assertUnprocessable()
                ->assertJsonPath('message', 'Unable to read .env')
                ->assertJsonPath('icon', config('ui.icons.error'))
                ->assertJsonPath('class', config('ui.alerts.danger'));
        } finally {
            restore_error_handler();
        }
    }
}
