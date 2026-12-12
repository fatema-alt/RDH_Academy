<div class="rounded-xl border border-stone-200 bg-stone-50 p-4 space-y-3">
    <div class="flex items-center justify-between">
        <div>
            <div class="text-xs font-semibold text-stone-800">Course Cover Image (Media Library)</div>
            <div class="text-[11px] text-stone-500">Pick from Media Library or upload a new image.</div>
        </div>
        <a href="{{ route('admin.media.index') }}" target="_blank" class="text-[11px] font-semibold text-amber-700 hover:underline">Open Media Library &nearr;</a>
    </div>

    <input type="hidden" name="thumbnail_path" id="selected_thumbnail_path" value="{{ old('thumbnail_path', $currentThumbnail ?? '') }}">
    <input type="hidden" name="remove_thumbnail" id="remove_thumbnail_flag" value="0">

    <div class="flex items-center gap-4">
        <div class="w-28 h-20 rounded-lg border border-stone-300 bg-white overflow-hidden flex items-center justify-center flex-shrink-0">
            <img id="cover-preview-img"
                 src="{{ !empty($currentThumbnail) ? asset('storage/' . $currentThumbnail) : '' }}"
                 alt="Cover Preview"
                 class="w-full h-full object-cover {{ empty($currentThumbnail) ? 'hidden' : '' }}">
            <span id="cover-preview-empty" class="text-[10px] text-stone-400 {{ !empty($currentThumbnail) ? 'hidden' : '' }}">No Cover</span>
        </div>

        <div class="flex-1 space-y-2">
            <input type="file" name="thumbnail" id="cover-file-input" accept="image/*" class="w-full text-xs" onchange="if(this.files.length){ document.getElementById('remove_thumbnail_flag').value='0'; }">
            <div class="flex flex-wrap items-center gap-2">
                @if($mediaItems->isNotEmpty())
                    <button type="button" onclick="document.getElementById('media-picker-grid').classList.toggle('hidden')"
                            class="px-3 py-1.5 rounded-lg bg-stone-950 text-amber-400 text-xs font-semibold hover:bg-stone-900">
                        Choose from Media Library ({{ $mediaItems->count() }})
                    </button>
                @endif
                <button type="button" id="btn-remove-cover" onclick="removeSelectedCover()"
                        class="px-3 py-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 {{ empty($currentThumbnail) ? 'hidden' : '' }}">
                    Remove Cover
                </button>
            </div>
        </div>
    </div>

    @if($mediaItems->isNotEmpty())
        <div id="media-picker-grid" class="hidden grid grid-cols-3 sm:grid-cols-5 gap-2 pt-2 border-t border-stone-200 max-h-48 overflow-y-auto">
            @foreach($mediaItems as $m)
                <button type="button"
                        onclick="selectCoverFromLibrary('{{ $m->file_path }}', '{{ asset('storage/' . $m->file_path) }}')"
                        class="rounded-lg border border-stone-300 overflow-hidden hover:ring-2 hover:ring-amber-500 text-left bg-white">
                    <img src="{{ asset('storage/' . $m->file_path) }}" alt="{{ $m->title }}" class="h-14 w-full object-cover">
                    <div class="px-1.5 py-1 text-[10px] truncate">{{ $m->title }}</div>
                </button>
            @endforeach
        </div>
    @endif
</div>

<script>
function selectCoverFromLibrary(path, url) {
    document.getElementById('selected_thumbnail_path').value = path;
    document.getElementById('remove_thumbnail_flag').value = '0';
    const img = document.getElementById('cover-preview-img');
    const empty = document.getElementById('cover-preview-empty');
    const rmBtn = document.getElementById('btn-remove-cover');
    img.src = url;
    img.classList.remove('hidden');
    if (empty) empty.classList.add('hidden');
    if (rmBtn) rmBtn.classList.remove('hidden');
    document.getElementById('media-picker-grid').classList.add('hidden');
    if (typeof updatePreview === 'function') updatePreview();
}

function removeSelectedCover() {
    document.getElementById('selected_thumbnail_path').value = '';
    document.getElementById('remove_thumbnail_flag').value = '1';
    const fileInput = document.getElementById('cover-file-input');
    if (fileInput) fileInput.value = '';
    const img = document.getElementById('cover-preview-img');
    const empty = document.getElementById('cover-preview-empty');
    const rmBtn = document.getElementById('btn-remove-cover');
    img.src = '';
    img.classList.add('hidden');
    if (empty) empty.classList.remove('hidden');
    if (rmBtn) rmBtn.classList.add('hidden');
    if (typeof updatePreview === 'function') updatePreview();
}
</script>
