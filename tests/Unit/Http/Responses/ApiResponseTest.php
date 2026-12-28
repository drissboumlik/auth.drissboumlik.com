<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Responses;

use App\Http\Responses\ApiResponse;
use Exception;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class ApiResponseTest extends TestCase
{
    #[Test]
    public function returns_success_response_with_defaults(): void
    {
        $response = ApiResponse::success(['data' => 'ok']);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());

        $this->assertSame([
            'data' => 'ok',
            'message' => 'Operation succeeded!',
            'icon' => config('ui.icons.success'),
            'class' => config('ui.alerts.success'),
        ], $response->getData(true));
    }

    #[Test]
    public function returns_success_response_with_custom_values(): void
    {
        $response = ApiResponse::success([
            'data' => 'ok',
            'message' => 'Custom success',
        ]);

        $this->assertSame([
            'data' => 'ok',
            'message' => 'Custom success',
            'icon' => config('ui.icons.success'),
            'class' => config('ui.alerts.success'),
        ], $response->getData(true));
    }

    #[Test]
    public function returns_error_response_with_defaults(): void
    {
        $response = ApiResponse::error([]);

        $this->assertSame([
            'message' => 'Something went wrong!',
            'icon' => config('ui.icons.error'),
            'class' => config('ui.alerts.danger'),
        ], $response->getData(true));
    }

    #[Test]
    public function logs_exception_when_provided(): void
    {
        Log::shouldReceive('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                return $message === "Test exception\n"
                    && isset($context['stack']);
            });

        ApiResponse::error([
            'exception' => [
                'instance' => new Exception('Test exception'),
                'message' => 'Test exception',
            ],
        ]);
    }

    #[Test]
    public function does_not_log_if_exception_structure_is_invalid(): void
    {
        Log::shouldReceive('error')->never();

        ApiResponse::error([
            'exception' => [
                'instance' => 'not-a-throwable',
            ],
        ]);
    }

    #[Test]
    public function uses_exception_message_if_not_provided(): void
    {
        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $message): bool => $message === "Fallback message\n");

        ApiResponse::error([
            'exception' => [
                'instance' => new Exception('Fallback message'),
            ],
        ]);
    }

    #[Test]
    public function returns_expected_status_codes(): void
    {
        $this->assertSame(Response::HTTP_CREATED, ApiResponse::created(['data' => 'created'])->getStatusCode());
        $this->assertSame(Response::HTTP_OK, ApiResponse::ok(['data' => 'ok'])->getStatusCode());
        $this->assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, ApiResponse::unprocessable([])->getStatusCode());
        $this->assertSame(Response::HTTP_NOT_FOUND, ApiResponse::notFound([])->getStatusCode());
        $this->assertSame(Response::HTTP_BAD_REQUEST, ApiResponse::badRequest([])->getStatusCode());
        $this->assertSame(Response::HTTP_UNAUTHORIZED, ApiResponse::unauthorized([])->getStatusCode());
        $this->assertSame(Response::HTTP_INTERNAL_SERVER_ERROR, ApiResponse::internalServerError([])->getStatusCode());
        $this->assertSame(Response::HTTP_FORBIDDEN, ApiResponse::forbidden([])->getStatusCode());
    }
}
