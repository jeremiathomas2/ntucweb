<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\MediaItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index()
    {
        return view('admin.media.index', [
            'pageTitle' => 'Media library',
            'items' => MediaItem::latest('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:png,jpg,jpeg,webp|max:400',
        ]);

        $file = $request->file('image');
        $path = $file->store('media', 'public');

        MediaItem::create([
            'name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime' => $file->getClientMimeType(),
            'size' => $file->getSize(),
        ]);

        ActivityLog::record('Uploaded: ' . $file->getClientOriginalName());

        return redirect()->route('admin.media.index')->with('toast', 'Uploaded');
    }

    public function destroy(MediaItem $media)
    {
        Storage::disk('public')->delete($media->path);
        $media->delete();

        ActivityLog::record('File deleted');

        return redirect()->route('admin.media.index')->with('toast', 'Deleted');
    }
}
