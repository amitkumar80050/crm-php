<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function myLogs(Request $request): JsonResponse
    {
        $logs = Activity::where('user_id', $request->user()->id)->orderByDesc('created_at')->limit(200)->get();
        return response()->json(['success' => true, 'data' => $logs, 'logs' => $logs]);
    }

    public function managedEmployees(Request $request): JsonResponse
    {
        $employees = User::where('is_deleted', false)->orderBy('name')->get();
        return response()->json(['success' => true, 'data' => $employees, 'employees' => $employees]);
    }

    public function employeeLogs(string $userId): JsonResponse
    {
        $logs = Activity::where('user_id', $userId)->orderByDesc('created_at')->limit(200)->get();
        return response()->json(['success' => true, 'data' => $logs, 'logs' => $logs]);
    }

    public function allLogs(): JsonResponse
    {
        $logs = Activity::with('user')->orderByDesc('created_at')->limit(500)->get();
        return response()->json(['success' => true, 'data' => $logs, 'logs' => $logs]);
    }
}
