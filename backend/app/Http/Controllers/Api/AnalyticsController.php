<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Reminder;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AnalyticsController extends Controller
{
    public function dashboard(): JsonResponse
    {
        $totalLeads = Lead::count();
        $totalValue = (float) Lead::sum('project_value');
        $byStage = Stage::withCount([])->orderBy('order')->get()->map(function ($stage) {
            return [
                'name' => $stage->name,
                'color' => $stage->color,
                'count' => Lead::where('current_stage_id', $stage->id)->count(),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'totalLeads' => $totalLeads,
                'totalValue' => $totalValue,
                'activeUsers' => User::where('is_active', true)->where('is_deleted', false)->count(),
                'pendingReminders' => Reminder::where('status', 'pending')->count(),
                'leadsByStage' => $byStage,
            ],
        ]);
    }

    public function performance(): JsonResponse
    {
        $users = User::where('is_deleted', false)
            ->withCount('leads')
            ->get(['id', 'name', 'role', 'email']);

        return response()->json(['success' => true, 'data' => $users]);
    }

    public function reminders(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'pending' => Reminder::where('status', 'pending')->count(),
                'completed' => Reminder::where('status', 'completed')->count(),
                'overdue' => Reminder::where('status', 'pending')->where('due_date', '<', now())->count(),
            ],
        ]);
    }
}
