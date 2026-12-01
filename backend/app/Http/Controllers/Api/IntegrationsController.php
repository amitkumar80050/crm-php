<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WhatsappMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IntegrationsController extends Controller
{
    public function whatsappStatus(): JsonResponse
    {
        return response()->json(['success' => true, 'status' => 'disconnected', 'ready' => false]);
    }

    public function whatsappInit(): JsonResponse
    {
        return response()->json(['success' => true, 'status' => 'initializing', 'qr' => null]);
    }

    public function whatsappLogout(): JsonResponse
    {
        return response()->json(['success' => true, 'status' => 'disconnected']);
    }

    public function whatsappSend(Request $request): JsonResponse
    {
        $msg = WhatsappMessage::create([
            'lead_id' => $request->input('leadId'),
            'phone' => $request->input('phone'),
            'direction' => 'outgoing',
            'body' => $request->input('body'),
            'sent_by' => $request->user()?->id,
        ]);

        return response()->json(['success' => true, 'data' => $msg], 201);
    }

    public function whatsappMessages(string $leadId): JsonResponse
    {
        $messages = WhatsappMessage::where('lead_id', $leadId)->orderBy('created_at')->get();
        return response()->json(['success' => true, 'data' => $messages]);
    }

    public function vapiCall(Request $request, string $leadId): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'Call queued', 'leadId' => $leadId]);
    }

    public function vapiWebhook(Request $request): JsonResponse
    {
        return response()->json(['success' => true]);
    }

    public function devCreditStatus(): JsonResponse
    {
        return response()->json(['enabled' => (bool) env('DEV_CREDIT_ENABLED', false)]);
    }

    public function devCreditLogin(Request $request): JsonResponse
    {
        return response()->json(['success' => false, 'message' => 'Developer credit portal disabled'], 403);
    }

    public function devCreditMe(): JsonResponse
    {
        return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
    }

    public function devCreditLogout(): JsonResponse
    {
        return response()->json(['success' => true]);
    }
}
