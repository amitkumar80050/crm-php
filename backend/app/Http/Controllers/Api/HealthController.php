<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => 'OK',
            'message' => 'Laravel CRM API is running',
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
