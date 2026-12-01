<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function checkIn(Request $request): JsonResponse
    {
        $today = now()->toDateString();
        $attendance = Attendance::firstOrCreate(
            ['user_id' => $request->user()->id, 'date' => $today],
            [
                'check_in_time' => now(),
                'user_notes' => $request->input('userNotes', ''),
                'marked_at' => now(),
                'status' => 'PENDING',
            ]
        );

        return response()->json(['success' => true, 'data' => $attendance, 'attendance' => $attendance]);
    }

    public function checkOut(Request $request): JsonResponse
    {
        $attendance = Attendance::where('user_id', $request->user()->id)
            ->where('date', now()->toDateString())
            ->firstOrFail();

        $hours = $attendance->check_in_time ? round(now()->diffInMinutes($attendance->check_in_time) / 60, 2) : 0;
        $attendance->update(['check_out_time' => now(), 'hours_worked' => $hours]);

        return response()->json(['success' => true, 'data' => $attendance]);
    }

    public function mark(Request $request): JsonResponse
    {
        return $this->checkIn($request);
    }

    public function my(Request $request): JsonResponse
    {
        $records = Attendance::where('user_id', $request->user()->id)->orderByDesc('date')->get();
        return response()->json(['success' => true, 'data' => $records, 'attendance' => $records]);
    }

    public function pending(): JsonResponse
    {
        $records = Attendance::with('user')->where('status', 'PENDING')->orderByDesc('date')->get();
        return response()->json(['success' => true, 'data' => $records, 'attendance' => $records]);
    }

    public function team(): JsonResponse
    {
        $records = Attendance::with('user')->orderByDesc('date')->get();
        return response()->json(['success' => true, 'data' => $records, 'attendance' => $records]);
    }

    public function approve(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->update([
            'status' => 'APPROVED',
            'manager_remarks' => $request->input('managerRemarks', $request->input('remarks')),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        return response()->json(['success' => true, 'data' => $attendance]);
    }

    public function reject(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::findOrFail($id);
        $attendance->update([
            'status' => 'REJECTED',
            'rejection_reason' => $request->input('reason', $request->input('remarks')),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        return response()->json(['success' => true, 'data' => $attendance]);
    }

    public function review(Request $request, string $id): JsonResponse
    {
        $decision = strtoupper((string) $request->input('decision', 'APPROVED'));
        return $decision === 'REJECTED' ? $this->reject($request, $id) : $this->approve($request, $id);
    }
}
