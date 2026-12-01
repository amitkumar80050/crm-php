<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLeadRequest;
use App\Models\Lead;
use App\Models\LeadStageHistory;
use App\Models\LeadTag;
use App\Models\Remark;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LeadController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Lead::with(['assignee', 'currentStage', 'team', 'tags']);

        if (in_array($user->role, ['telecaller', 'sales_executive'], true)) {
            $query->where('assigned_to', $user->id);
        } elseif ($user->role === 'manager') {
            $teamIds = $user->teams()->pluck('teams.id');
            if ($teamIds->isNotEmpty()) {
                $query->where(fn ($q) => $q->whereIn('team_id', $teamIds)->orWhere('assigned_to', $user->id));
            }
        }

        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('company', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%"));
        }
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($stage = $request->query('stage')) {
            $query->where('current_stage_id', $stage);
        }

        $leads = $query->orderByDesc('created_at')->get();

        return response()->json([
            'success' => true,
            'count' => $leads->count(),
            'data' => $leads,
            'leads' => $leads,
        ]);
    }

    public function myLeads(Request $request): JsonResponse
    {
        $leads = Lead::with(['assignee', 'currentStage', 'team', 'tags'])
            ->where('assigned_to', $request->user()->id)
            ->orderByDesc('created_at')
            ->get();

        return response()->json(['success' => true, 'count' => $leads->count(), 'data' => $leads, 'leads' => $leads]);
    }

    public function stats(Request $request): JsonResponse
    {
        $total = Lead::count();
        $byStatus = Lead::selectRaw('status, count(*) as count')->groupBy('status')->pluck('count', 'status');
        $totalValue = (float) Lead::sum('project_value');

        return response()->json([
            'success' => true,
            'data' => [
                'total' => $total,
                'totalValue' => $totalValue,
                'byStatus' => $byStatus,
            ],
        ]);
    }

    public function store(StoreLeadRequest $request): JsonResponse
    {
        $address = $request->input('address', []);
        $defaultStage = Stage::orderBy('order')->first();

        $lead = Lead::create([
            'lead_code' => 'LD-' . strtoupper(Str::random(6)),
            'name' => $request->input('name'),
            'company' => $request->input('company'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'address_street' => $address['street'] ?? $request->input('address_street'),
            'address_city' => $address['city'] ?? $request->input('address_city'),
            'address_state' => $address['state'] ?? $request->input('address_state'),
            'address_zip_code' => $address['zipCode'] ?? $request->input('address_zip_code'),
            'address_country' => $address['country'] ?? $request->input('address_country'),
            'source' => $request->input('source', 'website'),
            'status' => $request->input('status', 'new'),
            'assigned_to' => $request->input('assignedTo') ?? $request->input('assigned_to') ?? $request->user()->id,
            'created_by' => $request->user()->id,
            'current_stage_id' => $request->input('currentStage') ?? $defaultStage?->id,
            'team_id' => $request->input('team') ?? $request->input('team_id'),
            'project_value' => $request->input('projectValue', $request->input('project_value', 0)),
            'notes' => $request->input('notes'),
            'pipeline_stage' => $request->input('pipelineStage', $defaultStage?->name ?? 'New Lead'),
        ]);

        if (is_array($request->input('tags'))) {
            foreach ($request->input('tags') as $tag) {
                LeadTag::firstOrCreate(['lead_id' => $lead->id, 'tag' => $tag]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Lead created successfully',
            'data' => $lead->load(['assignee', 'currentStage', 'team', 'tags']),
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $lead = Lead::with(['assignee', 'currentStage', 'team', 'tags', 'remarks.user', 'reminders'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $lead, 'lead' => $lead]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $address = $request->input('address', []);

        $lead->update(array_filter([
            'name' => $request->input('name'),
            'company' => $request->input('company'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'source' => $request->input('source'),
            'status' => $request->input('status'),
            'assigned_to' => $request->input('assignedTo', $request->input('assigned_to')),
            'current_stage_id' => $request->input('currentStage', $request->input('current_stage_id')),
            'team_id' => $request->input('team', $request->input('team_id')),
            'project_value' => $request->input('projectValue', $request->input('project_value')),
            'notes' => $request->input('notes'),
            'pipeline_stage' => $request->input('pipelineStage', $request->input('pipeline_stage')),
            'address_street' => $address['street'] ?? null,
            'address_city' => $address['city'] ?? null,
            'address_state' => $address['state'] ?? null,
            'address_zip_code' => $address['zipCode'] ?? null,
            'address_country' => $address['country'] ?? null,
        ], fn ($v) => $v !== null));

        if ($request->has('tags') && is_array($request->input('tags'))) {
            LeadTag::where('lead_id', $lead->id)->delete();
            foreach ($request->input('tags') as $tag) {
                LeadTag::create(['lead_id' => $lead->id, 'tag' => $tag]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Lead updated successfully',
            'data' => $lead->fresh()->load(['assignee', 'currentStage', 'team', 'tags']),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        Lead::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Lead deleted successfully']);
    }

    public function reassign(Request $request, string $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $lead->update(['assigned_to' => $request->input('assignedTo', $request->input('userId'))]);
        return response()->json(['success' => true, 'data' => $lead->fresh()->load('assignee')]);
    }

    public function changeStage(Request $request, string $id): JsonResponse
    {
        $lead = Lead::findOrFail($id);
        $oldStage = $lead->pipeline_stage;
        $newStageName = $request->input('pipelineStage', $request->input('stageName', $oldStage));

        if ($stageId = $request->input('stageId')) {
            $stage = Stage::find($stageId);
            if ($stage) {
                $newStageName = $stage->name;
                $lead->current_stage_id = $stage->id;
            }
        }

        $lead->pipeline_stage = $newStageName;
        $lead->save();

        LeadStageHistory::create([
            'lead_id' => $lead->id,
            'old_stage' => $oldStage,
            'new_stage' => $newStageName,
            'changed_by' => $request->user()->id,
            'notes' => $request->input('notes'),
            'changed_at' => now(),
        ]);

        return response()->json(['success' => true, 'data' => $lead->fresh()->load('currentStage')]);
    }

    public function addNote(Request $request, string $id): JsonResponse
    {
        $request->validate(['content' => ['required', 'string']]);
        $lead = Lead::findOrFail($id);

        $remark = Remark::create([
            'lead_id' => $lead->id,
            'user_id' => $request->user()->id,
            'content' => $request->input('content'),
            'type' => $request->input('type', 'call'),
            'visibility' => 'public',
        ]);

        return response()->json(['success' => true, 'data' => $remark->load('user')], 201);
    }

    public function distribute(Request $request): JsonResponse
    {
        $users = User::whereIn('role', ['telecaller', 'sales_executive'])->where('is_active', true)->pluck('id');
        if ($users->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'No active agents available'], 400);
        }

        $unassigned = Lead::whereNull('assigned_to')->get();
        $count = 0;
        foreach ($unassigned as $i => $lead) {
            $lead->update(['assigned_to' => $users[$i % $users->count()]]);
            $count++;
        }

        return response()->json(['success' => true, 'message' => "Distributed {$count} leads"]);
    }
}
