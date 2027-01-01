<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\EnvironmentService;
use Illuminate\View\View;

final class EnvironmentController extends Controller
{
    public function index(EnvironmentService $environment): View
    {
        return view('environment', [
            'envGroups' => $environment->getEnvVars(),
        ]);
    }
}
