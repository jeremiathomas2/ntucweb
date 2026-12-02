<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Content;
use App\Models\MediaItem;
use App\Models\Message;
use App\Models\Page;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        return view('admin.settings.index', [
            'pageTitle' => 'Site settings',
            'settings' => Setting::current(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'tagline' => 'nullable|string|max:255',
            'hero' => 'nullable|string|max:255',
            'verse' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'facebook' => 'nullable|url|max:255',
            'youtube' => 'nullable|url|max:255',
            'instagram' => 'nullable|url|max:255',
        ]);

        foreach (Setting::DEFAULTS as $key => $default) {
            Setting::put($key, $data[$key] ?? '');
        }

        ActivityLog::record('Site settings updated');

        return redirect()->route('admin.settings.index')->with('toast', 'Settings saved');
    }

    public function export()
    {
        return response()->json([
            'settings' => Setting::current(),
            'pages' => Page::orderBy('position')->get(),
            'contents' => Content::orderByDesc('date')->get(),
            'messages' => Message::latest('id')->get(),
            'media' => MediaItem::latest('id')->get(),
            'exported_at' => now()->toIso8601String(),
        ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    public function reset()
    {
        (new \Database\Seeders\CmsSeeder)->run();

        return redirect()->route('admin.settings.index')->with('toast', 'Demo data restored');
    }
}
