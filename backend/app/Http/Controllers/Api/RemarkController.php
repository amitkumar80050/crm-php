<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRemarkRequest;
use App\Models\Remark;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RemarkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Remark::with(['user', 'lead', 'attachments']);
        if ($leadId = $request->query('Lead', $request->query('lead_id'))) {
            $query->where('lead_id', $leadId);
        }
        $remarks = $query->orderByDesc('created_at')->get();
        return response()->json(['success' => true, 'data' => $remarks, 'remarks' => $remarks]);
    }

    public function byLead(string $leadId): JsonResponse
    {
        $remarks = Remark::with(['user', 'attachments'])->where('lead_id', $leadId)->orderByDesc('created_at')->get();
        return response()->json(['success' => true, 'data' => $remarks, 'remarks' => $remarks]);
    }

    public function store(StoreRemarkRequest $request): JsonResponse
    {
        $remark = Remark::create([
            'lead_id' => $request->input('Lead', $request->input('lead_id')),
            'user_id' => $request->user()->id,
            'content' => $request->input('content'),
            'type' => $request->input('type', 'general'),
            'visibility' => $request->input('visibility', 'public'),
        ]);

        return response()->json(['success' => true, 'data' => $remark->load('user')], 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(['success' => true, 'data' => Remark::with(['user', 'attachments'])->findOrFail($id)]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $remark = Remark::findOrFail($id);
        $remark->update($request->only(['content', 'type', 'visibility']));
        return response()->json(['success' => true, 'data' => $remark]);
    }

    public function destroy(string $id): JsonResponse
    {
        Remark::findOrFail($id)->delete();
        return response()->json(['success' => true, 'message' => 'Remark deleted']);
    }
}
