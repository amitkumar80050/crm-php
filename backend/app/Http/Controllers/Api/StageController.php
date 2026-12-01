<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadStageHistory;
use App\Models\Stage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StageController extends Controller
{
    public function index(): JsonResponse
    {
        $stages = Stage::orderBy('order')->get();
        return response()->json(['success' => true, 'data' => $stages, 'stages' => $stages]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'unique:stages,name'],
            'description' => ['nullable', 'string'],
            'order' => ['required', 'integer', 'unique:stages,order'],
            'color' => ['nullable', 'string'],
        ]);

        $stage = Stage::create($data);
        return response()->json(['success' => true, 'data' => $stage], 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Stage::findOrFail($id)]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $stage = Stage::findOrFail($id);
        $stage->update($request->only(['name', 'description', 'order', 'color', 'is_active']));
        return response()->json(['success' => true, 'data' => $stage]);
    }

    public function destroy(string $id): JsonResponse
    {
        Stage::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Stage deleted']);
    }

    public function updateLeadStage(Request $request, string $leadId): JsonResponse
    {
        $lead = Lead::findOrFail($leadId);
        $stage = Stage::findOrFail($request->input('stageId'));
        $old = $lead->currentStage?->name ?? $lead->pipeline_stage;

        $lead->update(['current_stage_id' => $stage->id, 'pipeline_stage' => $stage->name]);

        LeadStageHistory::create([
            'lead_id' => $lead->id,
            'old_stage' => $old,
            'new_stage' => $stage->name,
            'changed_by' => $request->user()->id,
            'notes' => $request->input('notes'),
            'changed_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $lead->fresh()->load('currentStage')]);
    }

    public function history(string $leadId): JsonResponse
    {
        $history = LeadStageHistory::with('user')->where('lead_id', $leadId)->orderByDesc('changed_at')->get();
        return response()->json(['success' => true, 'data' => $history]);
    }
}
