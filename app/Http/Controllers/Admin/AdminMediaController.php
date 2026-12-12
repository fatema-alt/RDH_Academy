<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminMediaController extends Controller
{
    public function index(): View
    {
        $mediaItems = Media::where('collection', 'course_cover')->orWhere('collection', 'general')->latest()->paginate(24);
        return view('admin.media.index', compact('mediaItems'));
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:150'],
            'image' => ['required', 'image', 'max:5120'],
            'collection' => ['nullable', 'string', 'max:50'],
        ]);

        $file = $request->file('image');
        $path = $file->store('media/covers', 'public');

        $media = Media::create([
            'title' => $data['title'] ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_path' => $path,
            'disk' => 'public',
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'collection' => $data['collection'] ?? 'course_cover',
        ]);

        AuditLog::record('media.uploaded', $media, ['file_path' => $path]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $media->id,
                'title' => $media->title,
                'file_path' => $media->file_path,
                'url' => Storage::disk('public')->url($media->file_path),
            ]);
        }

        return back()->with('status', 'Image uploaded to Media Library.');
    }

    public function destroy(Media $media): RedirectResponse
    {
        if ($media->file_path && Storage::disk($media->disk ?: 'public')->exists($media->file_path)) {
            Storage::disk($media->disk ?: 'public')->delete($media->file_path);
        }

        AuditLog::record('media.deleted', $media, ['file_path' => $media->file_path]);
        $media->delete();

        return back()->with('status', 'Media item deleted.');
    }
}
