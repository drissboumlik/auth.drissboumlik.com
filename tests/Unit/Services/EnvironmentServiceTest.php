<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\EnvironmentService;
use Illuminate\Contracts\Console\Kernel as ConsoleKernelContract;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class ReadableUnwritableEnvironmentStream
{
    private string $contents = "APP_ENV=local\n";

    private int $offset = 0;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return str_starts_with($mode, 'r');
    }

    public function stream_read(int $count): string
    {
        $chunk = substr($this->contents, $this->offset, $count);
        $this->offset += strlen($chunk);

        return $chunk;
    }

    public function stream_eof(): bool
    {
        return $this->offset >= strlen($this->contents);
    }

    /**
     * @return array<string, int>
     */
    public function stream_stat(): array
    {
        return ['mode' => 0100444, 'size' => strlen($this->contents)];
    }
}

final class EnvironmentServiceTest extends TestCase
{
    private string $originalEnvironmentPath;

    private EnvironmentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalEnvironmentPath = $this->app->environmentPath();
        $this->service = new EnvironmentService;
    }

    protected function tearDown(): void
    {
        $this->app->useEnvironmentPath($this->originalEnvironmentPath);

        parent::tearDown();
    }

    #[Test]
    public function reads_and_groups_environment_variables(): void
    {
        $environmentPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'auth-env-' . uniqid('', true);
        mkdir($environmentPath);
        $this->app->useEnvironmentPath($environmentPath);
        file_put_contents(
            $this->app->environmentFilePath(),
            "# ignored\nAPP_ENV=local # inline comment\nAPP_DEBUG=true\nAPP_WS_URL=\"https://ws.example\"\nAPP_ASSET_URL='https://assets.example'\nMAIL_FROM_NAME=\"Auth \\\"App\\\"\"\nUNRELATED=value\n",
        );

        try {
            $this->assertSame([
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
                'APP_WS_URL' => 'https://ws.example',
                'APP_ASSET_URL' => 'https://assets.example',
                'MAIL_FROM_NAME' => 'Auth "App"',
                'UNRELATED' => 'value',
            ], $this->service->readEnvFile());

            $environment = $this->service->getEnvVars();

            $this->assertSame('local', $environment['general']['APP_ENV']);
            $this->assertSame('true', $environment['general']['APP_DEBUG']);
            $this->assertSame('https://ws.example', $environment['urls']['APP_WS_URL']);
            $this->assertSame('https://assets.example', $environment['urls']['APP_ASSET_URL']);
            $this->assertSame('Auth "App"', $environment['mail']['MAIL_FROM_NAME']);
            $this->assertSame('', $environment['logging']['LOG_CHANNEL']);
            $this->assertArrayNotHasKey('UNRELATED', $environment['general']);
        } finally {
            unlink($this->app->environmentFilePath());
            rmdir($environmentPath);
        }
    }

    #[Test]
    public function writes_environment_variables_and_clears_the_config_cache(): void
    {
        $environmentPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'auth-env-' . uniqid('', true);
        mkdir($environmentPath);
        $this->app->useEnvironmentPath($environmentPath);
        $environmentFile = $this->app->environmentFilePath();
        file_put_contents(
            $environmentFile,
            "APP_ENV=local\nAPP_DEBUG=true\nMAIL_PORT=2525\nUNRELATED=value\n",
        );

        $artisan = Mockery::mock(ConsoleKernelContract::class);
        $artisan->expects('call')->with('config:clear')->andReturns(0);
        Artisan::swap($artisan);

        try {
            $this->service->writeEnvVars([
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'FALSE',
                'MAIL_PORT' => '587',
                'APP_ASSET_URL' => '${APP_URL}/assets',
                'UNRELATED' => "updated\nvalue",
            ]);

            $contents = file_get_contents($environmentFile);
            $this->assertStringContainsString('APP_ENV=local', $contents);
            $this->assertStringContainsString('APP_DEBUG=false', $contents);
            $this->assertStringContainsString('MAIL_PORT=587', $contents);
            $this->assertStringContainsString('APP_ASSET_URL="${APP_URL}/assets"', $contents);
            $this->assertStringContainsString('UNRELATED="updatedvalue"', $contents);
            $this->assertSame('local', $this->service->getEnvVars()['general']['APP_ENV']);
            $this->assertSame('${APP_URL}/assets', $this->service->getEnvVars()['urls']['APP_ASSET_URL']);
        } finally {
            unlink($environmentFile);
            rmdir($environmentPath);
        }
    }

    #[Test]
    public function throws_when_the_environment_file_cannot_be_read(): void
    {
        $environmentPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'auth-env-missing-' . uniqid('', true);
        mkdir($environmentPath);
        $this->app->useEnvironmentPath($environmentPath);
        set_error_handler(static fn (): bool => true);

        try {
            try {
                $this->service->readEnvFile();
                $this->fail('Expected readEnvFile to throw.');
            } catch (RuntimeException $exception) {
                $this->assertSame('Unable to read .env', $exception->getMessage());
            }

            try {
                $this->service->writeEnvVars(['APP_ENV' => 'production']);
                $this->fail('Expected writeEnvVars to throw.');
            } catch (RuntimeException $exception) {
                $this->assertSame('Unable to read .env', $exception->getMessage());
            }
        } finally {
            restore_error_handler();
            rmdir($environmentPath);
        }
    }

    #[Test]
    public function throws_when_the_environment_file_cannot_be_written(): void
    {
        stream_wrapper_register('auth-env', ReadableUnwritableEnvironmentStream::class);
        $this->app->useEnvironmentPath('auth-env://env');
        set_error_handler(static fn (): bool => true);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Unable to write .env');

            $this->service->writeEnvVars(['APP_ENV' => 'production']);
        } finally {
            restore_error_handler();
            stream_wrapper_unregister('auth-env');
        }
    }

    #[Test]
    public function write_env_vars_skips_writing_and_config_clear_when_nothing_changed(): void
    {
        $environmentPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'auth-env-' . uniqid('', true);
        mkdir($environmentPath);
        $this->app->useEnvironmentPath($environmentPath);
        $environmentFile = $this->app->environmentFilePath();

        $original = "APP_ENV=local\nAPP_DEBUG=true";
        file_put_contents($environmentFile, $original);

        $artisan = Mockery::mock(ConsoleKernelContract::class);
        $artisan->allows('call')->never();
        Artisan::swap($artisan);

        try {
            $this->service->writeEnvVars([
                'APP_ENV' => 'local',
                'APP_DEBUG' => 'true',
                'APP_ASSET_URL' => null,
            ]);

            $this->assertSame($original, file_get_contents($environmentFile));
        } finally {
            unlink($environmentFile);
            rmdir($environmentPath);
        }
    }
}
