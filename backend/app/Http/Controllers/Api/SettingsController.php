<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SettingListItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(): JsonResponse
    {
        $rows = Setting::all();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row->section][$row->key] = json_decode($row->value, true) ?? $row->value;
        }
        $lists = SettingListItem::orderBy('sort_order')->get();
        foreach ($lists as $item) {
            $grouped[$item->section][$item->list_key][] = $item->value;
        }

        return response()->json(['success' => true, 'data' => $grouped, 'settings' => $grouped]);
    }

    public function updateSection(Request $request, string $section): JsonResponse
    {
        foreach ($request->all() as $key => $val) {
            if (is_array($val) && array_is_list($val)) {
                SettingListItem::where('section', $section)->where('list_key', $key)->delete();
                foreach ($val as $idx => $item) {
                    SettingListItem::create([
                        'section' => $section,
                        'list_key' => $key,
                        'value' => (string) $item,
                        'sort_order' => $idx,
                    ]);
                }
            } else {
                Setting::updateOrCreate(
                    ['section' => $section, 'key' => $key],
                    ['value' => is_scalar($val) ? (string) $val : json_encode($val)]
                );
            }
        }

        return response()->json(['success' => true, 'message' => "Updated {$section} settings"]);
    }

    public function testEmail(): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'Test email endpoint ready']);
    }

    public function uploadLogo(Request $request): JsonResponse
    {
        $request->validate(['logo' => ['required', 'image', 'max:5120']]);
        $path = $request->file('logo')->store('company', 'public');
        $url = '/storage/' . $path;
        Setting::updateOrCreate(['section' => 'company', 'key' => 'logo'], ['value' => $url]);
        return response()->json(['success' => true, 'url' => $url]);
    }

    public function uploadFavicon(Request $request): JsonResponse
    {
        $request->validate(['favicon' => ['required', 'image', 'max:2048']]);
        $path = $request->file('favicon')->store('company', 'public');
        $url = '/storage/' . $path;
        Setting::updateOrCreate(['section' => 'company', 'key' => 'favicon'], ['value' => $url]);
        return response()->json(['success' => true, 'url' => $url]);
    }
}
