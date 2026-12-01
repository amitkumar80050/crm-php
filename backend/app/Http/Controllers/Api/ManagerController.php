<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Lead;
use App\Models\SiteVisit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ManagerController extends Controller
{
    public function dashboard(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'totalLeads' => Lead::count(),
                'pendingVisits' => SiteVisit::where('status', 'scheduled')->count(),
                'pendingAttendance' => Attendance::where('status', 'PENDING')->count(),
                'teamMembers' => User::where('is_deleted', false)->count(),
            ],
        ]);
    }

    public function distribute(Request $request): JsonResponse
    {
        return app(LeadController::class)->distribute($request);
    }

    public function assignVisit(Request $request): JsonResponse
    {
        $request->validate([
            'leadId' => ['required_without:lead_id', 'integer', 'exists:leads,id'],
            'assignedTo' => ['required_without:assigned_to', 'integer', 'exists:users,id'],
            'scheduledAt' => ['required_without:scheduled_at', 'date'],
            'address' => ['required', 'string'],
        ]);

        $visit = SiteVisit::create([
            'lead_id' => $request->input('leadId', $request->input('lead_id')),
            'assigned_to' => $request->input('assignedTo', $request->input('assigned_to')),
            'created_by' => $request->user()->id,
            'scheduled_at' => $request->input('scheduledAt', $request->input('scheduled_at')),
            'address' => $request->input('address'),
            'priority' => $request->input('priority', 'medium'),
            'notes' => $request->input('notes'),
            'status' => 'scheduled',
        ]);

        return response()->json(['success' => true, 'data' => $visit->load(['lead', 'assignee'])], 201);
    }

    public function attendance(): JsonResponse
    {
        $records = Attendance::with('user')->orderByDesc('date')->get();
        return response()->json(['success' => true, 'data' => $records]);
    }

    public function updateAttendance(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->update([
            'status' => $request->input('status', $attendance->status),
            'manager_remarks' => $request->input('managerRemarks', $attendance->manager_remarks),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        return response()->json(['success' => true, 'data' => $attendance]);
    }
}
