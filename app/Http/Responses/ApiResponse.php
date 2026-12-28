<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class ApiResponse
{
    public static function json(array $data, int $statusCode): JsonResponse
    {
        return response()->json($data, $statusCode);
    }

    public static function error(array $data, int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY): JsonResponse
    {
        if (isset($data['exception']['instance']) && $data['exception']['instance'] instanceof Throwable) {
            $th = $data['exception']['instance'];
            $message = $data['exception']['message'] ?? $th->getMessage();
            Log::error("{$message}\n", ['stack' => $th->getTraceAsString()]);
        }

        unset($data['exception']);

        $data['message'] ??= 'Something went wrong!';
        $data['icon'] ??= config('ui.icons.error');
        $data['class'] ??= config('ui.alerts.danger');

        return self::json($data, $statusCode);
    }

    public static function success(array $data, int $statusCode = Response::HTTP_OK): JsonResponse
    {
        $data['message'] ??= 'Operation succeeded!';
        $data['icon'] ??= config('ui.icons.success');
        $data['class'] ??= config('ui.alerts.success');

        return self::json($data, $statusCode);
    }

    public static function created(array $data): JsonResponse
    {
        return self::success($data, Response::HTTP_CREATED);
    }

    public static function ok(array $data): JsonResponse
    {
        return self::success($data, Response::HTTP_OK);
    }

    public static function unprocessable(array $data): JsonResponse
    {
        return self::error($data, Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    public static function notFound(array $data): JsonResponse
    {
        return self::error($data, Response::HTTP_NOT_FOUND);
    }

    public static function badRequest(array $data): JsonResponse
    {
        return self::error($data, Response::HTTP_BAD_REQUEST);
    }

    public static function unauthorized(array $data): JsonResponse
    {
        return self::error($data, Response::HTTP_UNAUTHORIZED);
    }

    public static function internalServerError(array $data): JsonResponse
    {
        return self::error($data, Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    public static function forbidden(array $data): JsonResponse
    {
        return self::error($data, Response::HTTP_FORBIDDEN);
    }
}
