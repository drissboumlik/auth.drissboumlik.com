<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\EnvironmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

final class EnvironmentController extends Controller
{
    public function update(Request $request, EnvironmentService $environment): JsonResponse
    {
        try {
            $environment->writeEnvVars($request->only($environment->allowedKeys()));

            return ApiResponse::ok(['message' => 'Env vars were set successfully!']);
        } catch (Throwable $th) {
            return ApiResponse::unprocessable([
                'message' => $th->getMessage(),
                'exception' => [
                    'instance' => $th,
                ],
            ]);
        }
    }
}
