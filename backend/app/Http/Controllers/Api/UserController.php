<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserPermission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['teams', 'permissions']);
        if (!$request->boolean('includeDeleted')) {
            $query->where('is_deleted', false);
        }
        if ($role = $request->query('role')) {
            $query->where('role', $role);
        }
        if ($search = $request->query('search')) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }

        $users = $query->orderByDesc('created_at')->get();

        return response()->json([
            'success' => true,
            'count' => $users->count(),
            'data' => $users,
            'users' => $users,
        ]);
    }

    public function listScoped(Request $request): JsonResponse
    {
        $authUser = $request->user();
        $query = User::with(['teams', 'permissions'])->where('is_deleted', false);

        if ($authUser->role === 'manager') {
            $teamIds = $authUser->teams()->pluck('teams.id');
            $query->whereHas('teams', fn ($q) => $q->whereIn('teams.id', $teamIds));
        }

        $users = $query->orderBy('name')->get();
        return response()->json(['success' => true, 'users' => $users, 'data' => $users]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'role' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'department' => ['nullable', 'string'],
        ]);

        $user = User::create([
            'user_id' => 'USR-' . strtoupper(Str::random(6)),
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'] ?? 'telecaller',
            'phone' => $validated['phone'] ?? null,
            'department' => $validated['department'] ?? 'Sales',
            'is_active' => true,
            'status' => 'active',
            'email_verified' => true,
            'email_verified_at' => now(),
            'created_by' => $request->user()?->id,
        ]);

        if ($request->filled('teamIds') && is_array($request->input('teamIds'))) {
            $user->teams()->sync($request->input('teamIds'));
        }

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user->load(['teams', 'permissions']),
            'user' => $user->load(['teams', 'permissions']),
        ], 201);
    }

    public function show(string $id): JsonResponse
    {
        $user = User::with(['teams', 'permissions'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $user, 'user' => $user]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $data = $request->only(['name', 'email', 'role', 'phone', 'department', 'status']);
        if ($request->has('isActive')) {
            $data['is_active'] = $request->boolean('isActive');
        }
        $user->update($data);

        if ($request->has('teamIds') && is_array($request->input('teamIds'))) {
            $user->teams()->sync($request->input('teamIds'));
        }

        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user->fresh()->load(['teams', 'permissions']),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->update(['is_deleted' => true, 'is_active' => false, 'deleted_at' => now()]);
        return response()->json(['success' => true, 'message' => 'User deleted successfully']);
    }

    public function restore(string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->update(['is_deleted' => false, 'is_active' => true, 'deleted_at' => null]);
        return response()->json(['success' => true, 'message' => 'User restored successfully', 'data' => $user]);
    }

    public function forceDestroy(string $id): JsonResponse
    {
        User::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'User permanently deleted']);
    }

    public function resetPassword(Request $request, string $id): JsonResponse
    {
        $request->validate(['newPassword' => ['required', 'string', 'min:6']]);
        $user = User::findOrFail($id);
        $user->update(['password' => Hash::make($request->input('newPassword'))]);
        return response()->json(['success' => true, 'message' => 'Password reset successfully']);
    }

    public function assignRole(Request $request, string $id): JsonResponse
    {
        $request->validate(['role' => ['required', 'string']]);
        $user = User::findOrFail($id);
        $user->update(['role' => $request->input('role')]);
        return response()->json(['success' => true, 'data' => $user]);
    }

    public function assignPermissions(Request $request, string $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $perms = $request->input('permissions', []);
        UserPermission::where('user_id', $user->id)->delete();
        foreach ($perms as $perm) {
            UserPermission::create(['user_id' => $user->id, 'permission' => $perm]);
        }
        return response()->json(['success' => true, 'data' => $user->load('permissions')]);
    }
}
