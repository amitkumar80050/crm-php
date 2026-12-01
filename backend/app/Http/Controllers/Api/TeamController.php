<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\TeamChannel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TeamController extends Controller
{
    public function index(): JsonResponse
    {
        $teams = Team::with(['members', 'teamLead'])->orderBy('name')->get();
        return response()->json(['success' => true, 'data' => $teams, 'teams' => $teams]);
    }

    public function show(string $id): JsonResponse
    {
        $team = Team::with(['members', 'teamLead', 'channels'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $team, 'team' => $team]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'unique:teams,code'],
            'department' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
        ]);

        $team = Team::create([
            'name' => $validated['name'],
            'name_key' => Str::slug($validated['name']),
            'code' => $validated['code'] ?? 'TEAM-' . strtoupper(Str::random(5)),
            'department' => $validated['department'] ?? 'Sales',
            'description' => $validated['description'] ?? null,
            'team_lead_id' => $request->input('teamLead'),
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);

        TeamChannel::create(['team_id' => $team->id, 'name' => 'general', 'created_by' => $request->user()->id]);

        return response()->json(['success' => true, 'data' => $team->load('members')], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $team = Team::findOrFail($id);
        $team->update($request->only(['name', 'department', 'description', 'status']));
        return response()->json(['success' => true, 'data' => $team->fresh()->load('members')]);
    }

    public function destroy(string $id): JsonResponse
    {
        Team::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Team deleted']);
    }

    public function addMember(Request $request, string $teamId): JsonResponse
    {
        $team = Team::findOrFail($teamId);
        $team->members()->syncWithoutDetaching([$request->input('userId')]);
        return response()->json(['success' => true, 'data' => $team->load('members')]);
    }

    public function removeMember(string $teamId, string $userId): JsonResponse
    {
        $team = Team::findOrFail($teamId);
        $team->members()->detach($userId);
        return response()->json(['success' => true, 'data' => $team->load('members')]);
    }
}
