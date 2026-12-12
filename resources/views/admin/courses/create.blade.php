@extends('layouts.admin')

@section('title', 'Create Course')
@section('heading', 'Create Course — Quick Setup')

@section('content')
<form method="POST" action="{{ route('admin.courses.store') }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-stone-200 p-6 max-w-4xl space-y-5 text-sm">
    @csrf
    <div class="grid sm:grid-cols-12 gap-4">
        <div class="sm:col-span-8">
            <label class="block text-xs font-semibold mb-1">Course Title *</label>
            <input type="text" name="title" required placeholder="e.g. Professional Bridal Makeup" class="w-full rounded-xl border border-stone-300 px-3 py-2">
        </div>
        <div class="sm:col-span-4">
            <label class="block text-xs font-semibold mb-1">Status</label>
            <select name="status" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                <option value="published">Published</option>
                <option value="draft">Draft</option>
            </select>
        </div>
    </div>

    <div class="grid sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-semibold mb-1">Category</label>
            <select name="category_id" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                @foreach($categories as $c) <option value="{{ $c->id }}">{{ $c->name }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Course Type</label>
            <select name="course_type_id" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                @foreach($courseTypes as $t) <option value="{{ $t->id }}">{{ $t->name }}</option> @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Instructor</label>
            <select name="instructor_id" class="w-full rounded-xl border border-stone-300 px-3 py-2">
                @foreach($instructors as $i) <option value="{{ $i->id }}">{{ $i->name }}</option> @endforeach
            </select>
        </div>
    </div>

    <div class="grid sm:grid-cols-4 gap-4">
        <div>
            <label class="block text-xs font-semibold mb-1">Regular Price (৳) *</label>
            <input type="number" step="0.01" name="regular_price" required class="w-full rounded-xl border border-stone-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Sale Price (৳)</label>
            <input type="number" step="0.01" name="sale_price" class="w-full rounded-xl border border-stone-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Duration</label>
            <input type="text" name="duration" placeholder="e.g. 4 Weeks / Recorded" class="w-full rounded-xl border border-stone-300 px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Level</label>
            <input type="text" name="level" value="Beginner to Pro" required class="w-full rounded-xl border border-stone-300 px-3 py-2">
        </div>
    </div>

    @include('admin.media.picker', ['currentThumbnail' => null, 'mediaItems' => $mediaItems])

    <div>
        <label class="block text-xs font-semibold mb-1">Short Summary</label>
        <textarea name="short_description" rows="2" placeholder="One or two sentences describing the course..." class="w-full rounded-xl border border-stone-300 px-3 py-2"></textarea>
    </div>

    <div>
        <label class="block text-xs font-semibold mb-1">Full Description</label>
        <textarea name="description" rows="4" placeholder="Detailed syllabus overview and benefits..." class="w-full rounded-xl border border-stone-300 px-3 py-2"></textarea>
    </div>

    <div class="flex items-center justify-between pt-2">
        <label class="flex items-center gap-2 text-xs"><input type="checkbox" name="is_featured" value="1" checked> Feature on Homepage</label>
        <button class="px-6 py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold hover:bg-stone-900">
            Save &amp; Add Tutorial Links &rarr;
        </button>
    </div>
</form>
@endsection
