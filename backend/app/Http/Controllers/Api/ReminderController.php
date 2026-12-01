<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReminderRequest;
use App\Models\Reminder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Reminder::with(['lead', 'user'])->where('user_id', $request->user()->id);
        if ($leadId = $request->query('Lead', $request->query('lead_id'))) {
            $query->where('lead_id', $leadId);
        }
        $reminders = $query->orderBy('due_date')->get();
        return response()->json(['success' => true, 'data' => $reminders, 'reminders' => $reminders]);
    }

    public function byLead(string $leadId): JsonResponse
    {
        $reminders = Reminder::with('user')->where('lead_id', $leadId)->orderBy('due_date')->get();
        return response()->json(['success' => true, 'data' => $reminders, 'reminders' => $reminders]);
    }

    public function store(StoreReminderRequest $request): JsonResponse
    {
        $reminder = Reminder::create([
            'lead_id' => $request->input('Lead', $request->input('lead_id')),
            'user_id' => $request->user()->id,
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'due_date' => $request->input('dueDate', $request->input('due_date')),
            'priority' => $request->input('priority', 'medium'),
            'status' => $request->input('status', 'pending'),
            'type' => $request->input('type', 'follow_up'),
            'is_recurring' => $request->boolean('isRecurring', false),
            'recurring_pattern' => $request->input('recurringPattern'),
        ]);

        return response()->json(['success' => true, 'data' => $reminder->load('lead')], 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Reminder::with(['lead', 'user'])->findOrFail($id)]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $reminder = Reminder::findOrFail($id);
        $reminder->update(array_filter([
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'due_date' => $request->input('dueDate', $request->input('due_date')),
            'priority' => $request->input('priority'),
            'status' => $request->input('status'),
            'type' => $request->input('type'),
        ], fn ($v) => $v !== null));

        return response()->json(['success' => true, 'data' => $reminder]);
    }

    public function complete(string $id): JsonResponse
    {
        $reminder = Reminder::findOrFail($id);
        $reminder->update(['status' => 'completed', 'completed_at' => now()]);
        return response()->json(['success' => true, 'data' => $reminder]);
    }

    public function destroy(string $id): JsonResponse
    {
        Reminder::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Reminder deleted']);
    }
}
