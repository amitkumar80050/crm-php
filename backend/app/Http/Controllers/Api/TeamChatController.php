<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TeamChannel;
use App\Models\TeamMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeamChatController extends Controller
{
    public function channels(string $teamId): JsonResponse
    {
        $channels = TeamChannel::where('team_id', $teamId)->orderBy('name')->get();
        return response()->json(['success' => true, 'data' => $channels, 'channels' => $channels]);
    }

    public function createChannel(Request $request, string $teamId): JsonResponse
    {
        $request->validate(['name' => ['required', 'string', 'max:100']]);
        $channel = TeamChannel::create([
            'team_id' => $teamId,
            'name' => $request->input('name'),
            'created_by' => $request->user()->id,
        ]);
        return response()->json(['success' => true, 'data' => $channel, 'channel' => $channel], 201);
    }

    public function messages(string $channelId): JsonResponse
    {
        $messages = TeamMessage::with('sender')
            ->where('channel_id', $channelId)
            ->whereNull('deleted_at')
            ->orderBy('created_at')
            ->get();
        return response()->json(['success' => true, 'data' => $messages, 'messages' => $messages]);
    }

    public function sendMessage(Request $request, string $channelId): JsonResponse
    {
        $request->validate(['message' => ['required', 'string']]);
        $channel = TeamChannel::findOrFail($channelId);

        $msg = TeamMessage::create([
            'channel_id' => $channel->id,
            'team_id' => $channel->team_id,
            'sender_id' => $request->user()->id,
            'sender_name' => $request->user()->name,
            'message' => $request->input('message'),
        ]);

        return response()->json(['success' => true, 'data' => $msg->load('sender')], 201);
    }
}
