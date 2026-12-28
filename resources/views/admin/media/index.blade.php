@extends('layouts.admin')

@section('title', 'Media Library')
@section('heading', 'Media Library — Course Cover Images')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data"
          class="lg:col-span-4 bg-white rounded-xl border border-stone-200 p-5 space-y-4 h-fit text-sm">
        @csrf
        <h2 class="font-semibold text-base">Upload New Cover Image</h2>
        <div>
            <label class="block text-xs font-semibold mb-1">Image Title (Optional)</label>
            <input type="text" name="title" placeholder="e.g. Bridal Makeup Cover" class="w-full rounded-lg border border-stone-300 px-3 py-2 text-xs">
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Select Image *</label>
            <input type="file" name="image" accept="image/*" required class="w-full text-xs">
        </div>
        <button class="w-full py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold text-xs hover:bg-stone-900">
            Upload to Media Library
        </button>
    </form>

    <div class="lg:col-span-8 bg-white rounded-xl border border-stone-200 p-5">
        <h2 class="font-semibold text-base mb-4">Uploaded Images ({{ $mediaItems->total() }})</h2>
        <div class="grid sm:grid-cols-3 md:grid-cols-4 gap-4">
            @forelse($mediaItems as $item)
                <div class="rounded-xl border border-stone-200 overflow-hidden bg-stone-50 flex flex-col">
                    <img src="{{ asset('storage/' . $item->file_path) }}" alt="{{ $item->title }}" class="h-28 w-full object-cover">
                    <div class="p-2.5 text-xs flex-1 flex flex-col justify-between gap-2">
                        <div class="font-medium truncate" title="{{ $item->title }}">{{ $item->title }}</div>
                        <form method="POST" action="{{ route('admin.media.destroy', $item) }}" onsubmit="return rdhConfirmForm(event, 'Delete this image?');">
                            @csrf @method('DELETE')
                            <button title="Delete" aria-label="Delete" class="inline-flex items-center justify-center p-1 rounded border border-rose-200 text-rose-700 hover:bg-rose-50 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m2 0v14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2V6h12zM10 11v6M14 11v6"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="col-span-full text-sm text-stone-500 py-8 text-center">No images uploaded yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $mediaItems->links() }}</div>
    </div>
</div>
@endsection
