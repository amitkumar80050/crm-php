<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SiteVisit;
use App\Models\SiteVisitMedia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SiteVisitController extends Controller
{
    public function index(): JsonResponse
    {
        $visits = SiteVisit::with(['lead', 'assignee', 'media'])->orderByDesc('scheduled_at')->get();
        return response()->json(['success' => true, 'data' => $visits, 'visits' => $visits]);
    }

    public function my(Request $request): JsonResponse
    {
        $visits = SiteVisit::with(['lead', 'media'])
            ->where('assigned_to', $request->user()->id)
            ->orderByDesc('scheduled_at')
            ->get();
        return response()->json(['success' => true, 'data' => $visits, 'visits' => $visits]);
    }

    public function reverseGeocode(Request $request): JsonResponse
    {
        $lat = $request->query('lat');
        $lng = $request->query('lng');
        return response()->json([
            'success' => true,
            'address' => "Lat: {$lat}, Lng: {$lng}",
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $visit = SiteVisit::with(['lead', 'assignee', 'media'])->findOrFail($id);
        return response()->json(['success' => true, 'data' => $visit, 'visit' => $visit]);
    }

    public function complete(Request $request, string $id): JsonResponse
    {
        $visit = SiteVisit::findOrFail($id);
        $photoUrl = null;

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('site-visits', 'public');
            $photoUrl = '/storage/' . $path;

            SiteVisitMedia::create([
                'site_visit_id' => $visit->id,
                'type' => 'photo',
                'url' => $photoUrl,
                'latitude' => $request->input('latitude'),
                'longitude' => $request->input('longitude'),
                'accuracy' => $request->input('accuracy'),
                'address' => $request->input('address'),
                'uploaded_by' => $request->user()->id,
            ]);
        }

        $visit->update([
            'status' => 'completed',
            'photo_url' => $photoUrl ?? $visit->photo_url,
            'latitude' => $request->input('latitude', $visit->latitude),
            'longitude' => $request->input('longitude', $visit->longitude),
            'completed_at' => now(),
            'completion_notes' => $request->input('completionNotes', $request->input('notes')),
        ]);

        return response()->json(['success' => true, 'data' => $visit->fresh()->load('media')]);
    }

    public function notDone(Request $request, string $id): JsonResponse
    {
        $visit = SiteVisit::findOrFail($id);
        $visit->update([
            'status' => 'not_done',
            'not_done_reason' => $request->input('reason', $request->input('notDoneReason')),
            'not_done_next_date' => $request->input('nextDate', $request->input('notDoneNextDate')),
        ]);

        return response()->json(['success' => true, 'data' => $visit]);
    }
}
