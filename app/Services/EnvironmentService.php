<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use RuntimeException;

final class EnvironmentService
{
    /**
     * @var array<string, list<string>>
     */
    private const array GROUPS = [
        'general' => [
            'APP_ENV',
            'APP_DEBUG',
            'DEBUGBAR_ENABLED',
            'APP_LOCALE',
            'APP_FALLBACK_LOCALE',
        ],
        'urls' => [
            'APP_URL',
            'APP_ASSET_URL',
            'APP_WS_URL',
            'APP_WS_URL_API',
            'APP_WS_URL_API_INTERNAL',
            'WS_API_KEY',
        ],
        'mail' => [
            'MAIL_MAILER',
            'MAIL_SCHEME',
            'MAIL_HOST',
            'MAIL_PORT',
            'MAIL_USERNAME',
            'MAIL_PASSWORD',
            'MAIL_FROM_ADDRESS',
            'MAIL_FROM_NAME',
        ],
        'logging' => [
            'LOG_CHANNEL',
            'LOG_STACK',
            'LOG_LEVEL',
            'LOG_DAILY_DAYS',
        ],
    ];

    /**
     * @return array<string, string>
     */
    public function readEnvFile(): array
    {
        $lines = file(app()->environmentFilePath(), FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            throw new RuntimeException('Unable to read .env');
        }

        $values = [];

        foreach ($lines as $line) {
            if (! preg_match('/^([A-Za-z_][A-Za-z0-9_]*)=(.*)$/', $line, $matches)) {
                continue;
            }

            [, $key, $value] = $matches;
            $value = trim($value);

            if (preg_match('/^"((?:\\\\.|[^"\\\\])*)"/', $value, $quoted)) {
                $value = (string) preg_replace('/\\\\([\\\\"$])/', '$1', $quoted[1]);
            } elseif (preg_match("/^'([^']*)'/", $value, $quoted)) {
                $value = $quoted[1];
            } else {
                $value = rtrim((string) preg_replace('/(^|\s+)#.*$/', '', $value));
            }

            $values[$key] = $value;
        }

        return $values;
    }

    /**
     * @return array<string, array<string, string>>
     */
    public function getEnvVars(): array
    {
        $env = $this->readEnvFile();

        return array_map(
            fn (array $keys): array => array_combine(
                $keys,
                array_map(fn (string $key): string => $env[$key] ?? '', $keys),
            ),
            self::GROUPS,
        );
    }

    /**
     * @return list<string>
     */
    public function allowedKeys(): array
    {
        return array_merge(...array_values(self::GROUPS));
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function writeEnvVars(array $values): void
    {
        $path = app()->environmentFilePath();
        $lines = file($path);

        if ($lines === false) {
            throw new RuntimeException('Unable to read .env');
        }

        $eol = str_ends_with($lines[0] ?? '', "\r\n") ? "\r\n" : "\n";
        $lines = array_map(fn (string $line): string => rtrim($line, "\r\n"), $lines);

        $index = [];
        foreach ($lines as $i => $line) {
            if (preg_match('/^([A-Za-z_][A-Za-z0-9_]*)=/', $line, $matches)) {
                $index[$matches[1]] = $i;
            }
        }

        $current = $this->readEnvFile();
        $changed = false;

        foreach ($values as $key => $value) {
            $value = str_replace(["\r", "\n"], '', (string) $value);
            $old = $current[$key] ?? '';

            if ($value === $old) {
                continue;
            }

            if (in_array(strtolower($value), ['true', 'false'], true) || is_numeric($value)) {
                $line = $key . '=' . strtolower($value);
            } else {
                $escaped = (string) preg_replace('/\\\\\$\{([A-Za-z0-9_]+)\}/', '${$1}', addcslashes($value, '\\"$'));
                $line = $key . '="' . $escaped . '"';
            }

            if (isset($index[$key])) {
                $lines[$index[$key]] = $line;
            } else {
                $lines[] = $line;
            }

            $changed = true;
        }

        if (! $changed) {
            return;
        }

        if (file_put_contents($path, implode($eol, $lines) . $eol, LOCK_EX) === false) {
            throw new RuntimeException('Unable to write .env');
        }

        Artisan::call('config:clear');
    }
}
