@extends('layouts.admin')

@section('title', 'Course Setup — ' . $course->title)
@section('heading', 'Course Setup')

@section('content')
@php
    $isPublished = $course->status === 'published';
    $totalLessons = $course->modules->sum(fn ($m) => $m->lessons->count());
@endphp

<div class="max-w-7xl mx-auto space-y-5">
    {{-- Top Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-4 bg-white rounded-2xl border border-stone-200 px-6 py-4">
        <div>
            <div class="text-xs text-stone-500 flex items-center gap-2">
                <a href="{{ route('admin.courses.index') }}" class="hover:underline font-medium">&larr; All courses</a>
                <span>·</span>
                <span class="font-mono">/courses/{{ $course->slug }}</span>
            </div>
            <div class="flex items-center gap-3 mt-1">
                <h2 id="top-title" class="font-serif text-2xl font-bold text-stone-900">{{ $course->title }}</h2>
                <span id="status-pill" class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $isPublished ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ ucfirst($course->status) }}
                </span>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('courses.show', $course->slug) }}" target="_blank"
               class="px-4 py-2 rounded-xl border border-stone-300 bg-white text-xs font-semibold text-stone-800 hover:bg-stone-50">
                View Course Page &nearr;
            </a>
            <button type="button" onclick="submitCourseForm('draft')"
                    class="px-4 py-2 rounded-xl border border-stone-900 bg-white text-xs font-semibold text-stone-900 hover:bg-stone-100">
                Save Draft
            </button>
            <button type="button" id="btn-publish-top" onclick="submitCourseForm('publish')"
                    class="px-5 py-2 rounded-xl bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400">
                Publish
            </button>
        </div>
    </div>

    {{-- 3-Column Step-by-Step Layout --}}
    <div class="grid lg:grid-cols-12 gap-6 items-start">
        {{-- Left Step Rail --}}
        <nav class="lg:col-span-2 flex lg:flex-col gap-1.5 overflow-x-auto lg:sticky lg:top-4" id="step-rail">
            @foreach(['Basics', 'Price & access', 'Cover image', 'Page content', 'Lessons', 'Batches', 'SEO'] as $idx => $stepName)
                <button type="button" data-step="{{ $idx }}" onclick="goStep({{ $idx }})"
                        class="step-btn flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border text-left text-xs font-medium whitespace-nowrap transition {{ $idx === 0 ? 'bg-stone-950 text-amber-400 border-stone-950 font-semibold' : 'bg-white text-stone-700 border-stone-200 hover:bg-stone-50' }}">
                    <span class="step-num w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold flex-shrink-0 {{ $idx === 0 ? 'bg-amber-500 text-stone-950' : 'bg-stone-100 text-stone-700' }}">
                        {{ $idx + 1 }}
                    </span>
                    <span>{{ $stepName }}</span>
                </button>
            @endforeach
        </nav>

        {{-- Center Main Card --}}
        <div class="lg:col-span-7 bg-white rounded-2xl border border-stone-200 p-6 space-y-6">
            <form id="course-setup-form" method="POST" action="{{ route('admin.courses.update', $course) }}" enctype="multipart/form-data" class="space-y-6">
                @csrf @method('PUT')
                <input type="hidden" name="save_action" id="save_action" value="">

                {{-- Step 1: Basics --}}
                <section class="step-pane space-y-4" data-pane="0">
                    <div>
                        <h3 class="font-serif text-xl font-bold">1 · Basics</h3>
                        <p class="text-xs text-stone-500">Who the course is for and where it appears.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Course title *</label>
                        <input type="text" name="title" id="f-title" value="{{ $course->title }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Category</label>
                            <select name="category_id" id="f-cat" class="w-full rounded-xl border border-stone-300 px-2.5 py-2 text-sm">
                                @foreach($categories as $c)
                                    <option value="{{ $c->id }}" data-name="{{ $c->name }}" @selected($course->category_id === $c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Type</label>
                            <select name="course_type_id" id="f-type" class="w-full rounded-xl border border-stone-300 px-2.5 py-2 text-sm">
                                @foreach($courseTypes as $t)
                                    <option value="{{ $t->id }}" data-name="{{ $t->name }}" @selected($course->course_type_id === $t->id)>{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Instructor</label>
                            <select name="instructor_id" class="w-full rounded-xl border border-stone-300 px-2.5 py-2 text-sm">
                                @foreach($instructors as $inst)
                                    <option value="{{ $inst->id }}" @selected($course->instructor_id === $inst->id)>{{ $inst->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Level</label>
                            <input type="text" name="level" id="f-level" value="{{ $course->level }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Duration</label>
                            <input type="text" name="duration" id="f-dur" value="{{ $course->duration }}" placeholder="e.g. 4 Weeks" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Status</label>
                            <select name="status" id="f-status" class="w-full rounded-xl border border-stone-300 px-2.5 py-2 text-sm">
                                @foreach(['draft', 'published', 'archived'] as $st)
                                    <option value="{{ $st }}" @selected($course->status === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs text-stone-700">
                        <input type="checkbox" name="is_featured" value="1" @checked($course->is_featured)>
                        Feature on homepage
                    </label>
                </section>

                {{-- Step 2: Price & access --}}
                <section class="step-pane hidden space-y-4" data-pane="1">
                    <div>
                        <h3 class="font-serif text-xl font-bold">2 · Price &amp; access</h3>
                        <p class="text-xs text-stone-500">Shown on the catalogue card.</p>
                    </div>
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Regular price (৳)</label>
                            <input type="number" step="0.01" name="regular_price" id="f-reg" value="{{ $course->regular_price }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Sale price (৳)</label>
                            <input type="number" step="0.01" name="sale_price" id="f-sale" value="{{ $course->sale_price }}" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Student sees</label>
                            <input type="text" id="f-seen" readonly class="w-full rounded-xl border border-stone-200 bg-stone-50 px-3 py-2 text-sm font-semibold text-amber-700">
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Delivery format</label>
                            <input type="text" name="delivery_format" value="{{ $course->delivery_format }}" placeholder="Protected HD recorded video + support" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Access length <span class="text-stone-400 font-normal">(Days. Blank = lifetime)</span></label>
                            <input type="number" min="1" name="access_duration_days" value="{{ $course->access_duration_days }}" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                        </div>
                    </div>

                    {{-- Attributes & Variants System --}}
                    <div class="pt-4 border-t border-stone-200 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <div class="text-xs font-bold text-stone-800">Attributes &amp; Variants</div>
                                <p class="text-[11px] text-stone-500">Define attributes (e.g. Name: <strong>Accommodation</strong>, Values: <strong>Without Food &amp; Staying, With Food &amp; Staying</strong>), then generate variants and set each variant's price.</p>
                            </div>
                            @if($course->variants->isNotEmpty())
                                <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-900 text-xs font-semibold">
                                    Price range: {{ $course->priceRangeLabel() }}
                                </span>
                            @endif
                        </div>

                        {{-- Attributes Builder --}}
                        <div class="rounded-xl bg-stone-50 border border-stone-200 p-3.5 space-y-2.5 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-stone-700">1. Course Attributes</span>
                                <button type="button" onclick="addAttributeRow()" class="px-2.5 py-1 rounded-lg border border-stone-300 bg-white text-stone-700 font-semibold hover:bg-stone-100">+ Add Attribute</button>
                            </div>
                            <div id="attributes-rows" class="space-y-2">
                                @forelse($course->attributes ?? [] as $attr)
                                    <div class="attr-row grid sm:grid-cols-12 gap-2 items-center">
                                        <input type="text" data-attr="name" value="{{ $attr['name'] ?? '' }}" placeholder="Attribute name (e.g. Accommodation)" class="sm:col-span-4 rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                        <input type="text" data-attr="values" value="{{ implode(', ', $attr['values'] ?? []) }}" placeholder="Values separated by comma (e.g. Without Food & Staying, With Food & Staying)" class="sm:col-span-7 rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                        <button type="button" onclick="this.closest('.attr-row').remove()" title="Remove attribute" class="sm:col-span-1 p-1.5 rounded-lg text-rose-700 hover:bg-rose-100/70 justify-self-end">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                @empty
                                    <div class="attr-row grid sm:grid-cols-12 gap-2 items-center">
                                        <input type="text" data-attr="name" placeholder="Attribute name (e.g. Accommodation)" class="sm:col-span-4 rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                        <input type="text" data-attr="values" placeholder="Values separated by comma (e.g. Without Food & Staying, With Food & Staying)" class="sm:col-span-7 rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                        <button type="button" onclick="this.closest('.attr-row').remove()" title="Remove attribute" class="sm:col-span-1 p-1.5 rounded-lg text-rose-700 hover:bg-rose-100/70 justify-self-end">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                @endforelse
                            </div>
                            <div class="pt-1 flex justify-end">
                                <button type="button" onclick="submitGenerateVariants('{{ route('admin.courses.variants.generate', $course) }}')"
                                        class="px-3.5 py-1.5 rounded-lg bg-stone-950 text-amber-400 font-semibold hover:bg-stone-900">
                                    Save Attributes &amp; Generate Variants
                                </button>
                            </div>
                        </div>

                        {{-- Variants List & Pricing --}}
                        <div class="space-y-2">
                            <div class="text-xs font-semibold text-stone-700">2. Variants ({{ $course->variants->count() }})</div>
                            @if($course->variants->isNotEmpty())
                                <div class="rounded-xl border border-stone-200 divide-y divide-stone-100">
                                    @foreach($course->variants as $v)
                                        <div class="px-3 py-2.5 text-xs space-y-2">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    @if(!empty($v->attribute_values))
                                                        @foreach($v->attribute_values as $ak => $av)
                                                            <span class="px-2 py-0.5 rounded-md bg-stone-100 border border-stone-200 text-stone-700">
                                                                <span class="text-stone-400">{{ $ak }}:</span> <strong>{{ $av }}</strong>
                                                            </span>
                                                        @endforeach
                                                    @else
                                                        <strong class="text-stone-900">{{ $v->name }}</strong>
                                                    @endif
                                                    <span class="ml-1 font-bold text-amber-700">৳{{ number_format($v->effectivePrice()) }}</span>
                                                    @if($v->sale_price && (float) $v->sale_price < (float) $v->price)
                                                        <span class="text-stone-400 line-through">৳{{ number_format($v->price) }}</span>
                                                    @endif
                                                </div>
                                                <div class="flex items-center gap-1">
                                                    <button type="button" onclick="togglePanel('edit-var-{{ $v->id }}')" title="Edit variant" aria-label="Edit variant"
                                                            class="p-1.5 rounded-lg text-amber-700 hover:bg-amber-100/70 transition">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L7.5 19.79l-4 1 1-4L16.862 4.487z"/></svg>
                                                    </button>
                                                    <button type="button" onclick="confirmDeleteVariant('{{ route('admin.courses.variants.destroy', [$course, $v]) }}', 1)" title="Remove variant" aria-label="Remove variant"
                                                            class="p-1.5 rounded-lg text-rose-700 hover:bg-rose-100/70 transition">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </div>
                                            </div>
                                            <div id="edit-var-{{ $v->id }}" class="hidden rounded-lg bg-amber-50/60 border border-stone-200 p-2.5 grid sm:grid-cols-12 gap-2">
                                                <input type="text" data-vfield="name" value="{{ $v->name }}" placeholder="Variant name *" class="sm:col-span-4 rounded border border-stone-300 px-2 py-1 bg-white">
                                                <input type="number" step="0.01" data-vfield="price" value="{{ $v->price }}" placeholder="Price *" class="sm:col-span-2 rounded border border-stone-300 px-2 py-1 bg-white">
                                                <input type="number" step="0.01" data-vfield="sale_price" value="{{ $v->sale_price }}" placeholder="Sale price" class="sm:col-span-2 rounded border border-stone-300 px-2 py-1 bg-white">
                                                <input type="text" data-vfield="description" value="{{ $v->description }}" placeholder="Description" class="sm:col-span-2 rounded border border-stone-300 px-2 py-1 bg-white">
                                                <button type="button" onclick="submitVariantPayload('{{ route('admin.courses.variants.update', [$course, $v]) }}', 'PUT', 'edit-var-{{ $v->id }}', 1)"
                                                        class="sm:col-span-2 rounded bg-stone-950 text-amber-400 font-semibold py-1 px-2">Save</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-[11px] text-stone-500">No variants yet. Add an attribute above and click <strong>Save Attributes &amp; Generate Variants</strong>.</p>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- Step 3: Cover image (Media Library) --}}
                <section class="step-pane hidden space-y-4" data-pane="2">
                    <div>
                        <h3 class="font-serif text-xl font-bold">3 · Cover image</h3>
                        <p class="text-xs text-stone-500">Pick from your Media Library or upload a new cover image.</p>
                    </div>
                    @include('admin.media.picker', ['currentThumbnail' => $course->thumbnail, 'mediaItems' => $mediaItems])
                </section>

                {{-- Step 4: Page content (with Styling Bar on EVERY box) --}}
                <section class="step-pane hidden space-y-5" data-pane="3">
                    <div>
                        <h3 class="font-serif text-xl font-bold">4 · Page content</h3>
                        <p class="text-xs text-stone-500">What visitors read on the individual course page. Use the styling bar on each box to format text.</p>
                    </div>

                    {{-- Box 1: Short summary --}}
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold">Short summary <span class="font-normal text-stone-400">(Hero text at the top of the page)</span></label>
                        <div class="rdh-editor-wrap rounded-xl border border-stone-300 overflow-hidden" data-target="f-sum">
                            <div class="rdh-toolbar bg-stone-950 text-stone-200 px-2 py-1.5 flex flex-wrap items-center gap-1 text-xs border-b border-amber-500/20">
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'bold')" class="px-2 py-1 rounded hover:bg-stone-800 font-bold" title="Bold">B</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'italic')" class="px-2 py-1 rounded hover:bg-stone-800 italic" title="Italic">I</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'underline')" class="px-2 py-1 rounded hover:bg-stone-800 underline" title="Underline">U</button>
                                <span class="text-stone-600">|</span>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'insertUnorderedList')" class="px-2 py-1 rounded hover:bg-stone-800" title="Bullet List">• List</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'insertOrderedList')" class="px-2 py-1 rounded hover:bg-stone-800" title="Numbered List">1. List</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmtColor(this)" class="px-2 py-1 rounded hover:bg-stone-800 text-amber-400 font-semibold" title="Gold Highlight">A</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmtLink(this)" class="px-2 py-1 rounded hover:bg-stone-800" title="Insert Link">Link</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'removeFormat')" class="px-2 py-1 rounded hover:bg-stone-800 text-stone-400 ml-auto" title="Clear Formatting">Clear</button>
                            </div>
                            <div contenteditable="true" class="rdh-editable p-3 min-h-[76px] text-sm bg-white focus:outline-none">{!! $course->short_description !!}</div>
                            <textarea name="short_description" id="f-sum" class="hidden">{{ $course->short_description }}</textarea>
                        </div>
                    </div>

                    {{-- Box 2: Full description --}}
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold">Full description</label>
                        <div class="rdh-editor-wrap rounded-xl border border-stone-300 overflow-hidden" data-target="f-desc">
                            <div class="rdh-toolbar bg-stone-950 text-stone-200 px-2 py-1.5 flex flex-wrap items-center gap-1 text-xs border-b border-amber-500/20">
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'bold')" class="px-2 py-1 rounded hover:bg-stone-800 font-bold">B</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'italic')" class="px-2 py-1 rounded hover:bg-stone-800 italic">I</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'underline')" class="px-2 py-1 rounded hover:bg-stone-800 underline">U</button>
                                <span class="text-stone-600">|</span>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'formatBlock','H3')" class="px-2 py-1 rounded hover:bg-stone-800 font-semibold">H3</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'insertUnorderedList')" class="px-2 py-1 rounded hover:bg-stone-800">• List</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'insertOrderedList')" class="px-2 py-1 rounded hover:bg-stone-800">1. List</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmtColor(this)" class="px-2 py-1 rounded hover:bg-stone-800 text-amber-400 font-semibold">A</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmtLink(this)" class="px-2 py-1 rounded hover:bg-stone-800">Link</button>
                                <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'removeFormat')" class="px-2 py-1 rounded hover:bg-stone-800 text-stone-400 ml-auto">Clear</button>
                            </div>
                            <div contenteditable="true" class="rdh-editable p-3 min-h-[130px] text-sm bg-white focus:outline-none">{!! str_contains((string) $course->description, '<') ? $course->description : nl2br(e($course->description)) !!}</div>
                            <textarea name="description" id="f-desc" class="hidden">{{ $course->description }}</textarea>
                        </div>
                    </div>

                    {{-- Box 3 & 4: What students learn & Who it is for --}}
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold">What students learn <span class="font-normal text-stone-400">(One point per line)</span></label>
                            <div class="rdh-editor-wrap rounded-xl border border-stone-300 overflow-hidden" data-target="f-outcomes" data-lines="1">
                                <div class="rdh-toolbar bg-stone-950 text-stone-200 px-2 py-1.5 flex items-center gap-1 text-xs border-b border-amber-500/20">
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'bold')" class="px-2 py-1 rounded hover:bg-stone-800 font-bold">B</button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'italic')" class="px-2 py-1 rounded hover:bg-stone-800 italic">I</button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'underline')" class="px-2 py-1 rounded hover:bg-stone-800 underline">U</button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmtColor(this)" class="px-2 py-1 rounded hover:bg-stone-800 text-amber-400 font-semibold">A</button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'removeFormat')" class="px-2 py-1 rounded hover:bg-stone-800 text-stone-400 ml-auto">Clear</button>
                                </div>
                                <div contenteditable="true" class="rdh-editable p-3 min-h-[105px] text-xs bg-white focus:outline-none">{!! implode('<br>', $course->learning_outcomes ?? []) !!}</div>
                                <textarea name="learning_outcomes_text" id="f-outcomes" class="hidden">{{ implode("\n", $course->learning_outcomes ?? []) }}</textarea>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label class="block text-xs font-semibold">Who it is for <span class="font-normal text-stone-400">(One point per line)</span></label>
                            <div class="rdh-editor-wrap rounded-xl border border-stone-300 overflow-hidden" data-target="f-audience" data-lines="1">
                                <div class="rdh-toolbar bg-stone-950 text-stone-200 px-2 py-1.5 flex items-center gap-1 text-xs border-b border-amber-500/20">
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'bold')" class="px-2 py-1 rounded hover:bg-stone-800 font-bold">B</button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'italic')" class="px-2 py-1 rounded hover:bg-stone-800 italic">I</button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'underline')" class="px-2 py-1 rounded hover:bg-stone-800 underline">U</button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmtColor(this)" class="px-2 py-1 rounded hover:bg-stone-800 text-amber-400 font-semibold">A</button>
                                    <button type="button" onmousedown="event.preventDefault()" onclick="fmt(this,'removeFormat')" class="px-2 py-1 rounded hover:bg-stone-800 text-stone-400 ml-auto">Clear</button>
                                </div>
                                <div contenteditable="true" class="rdh-editable p-3 min-h-[105px] text-xs bg-white focus:outline-none">{!! implode('<br>', $course->target_audience ?? []) !!}</div>
                                <textarea name="target_audience_text" id="f-audience" class="hidden">{{ implode("\n", $course->target_audience ?? []) }}</textarea>
                            </div>
                        </div>
                    </div>

                    {{-- Box 5: FAQs with styling bar --}}
                    <div class="space-y-2 pt-2 border-t border-stone-100">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold">Frequently asked questions <span class="font-normal text-stone-400">(add at least 3 for checklist)</span></label>
                            <button type="button" onclick="addFaqRow()" class="px-3 py-1.5 rounded-lg border border-stone-300 text-xs font-semibold hover:bg-stone-50">+ Add question</button>
                        </div>
                        <div id="faq-rows" class="space-y-2.5">
                            @foreach($course->faqs ?? [] as $faq)
                                <div class="faq-row rounded-xl border border-stone-200 p-2.5 bg-stone-50 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1 text-[11px] bg-stone-950 text-stone-200 px-2 py-1 rounded-lg">
                                            <button type="button" onclick="faqFmt(this,'bold')" class="px-1.5 font-bold hover:text-amber-400">B</button>
                                            <button type="button" onclick="faqFmt(this,'italic')" class="px-1.5 italic hover:text-amber-400">I</button>
                                            <button type="button" onclick="faqFmt(this,'underline')" class="px-1.5 underline hover:text-amber-400">U</button>
                                        </div>
                                        <button type="button" onclick="this.closest('.faq-row').remove(); updatePreview();" class="text-xs text-rose-700 hover:underline">Remove</button>
                                    </div>
                                    <div class="grid sm:grid-cols-12 gap-2">
                                        <input type="text" name="faq_q[]" value="{{ $faq['q'] ?? '' }}" placeholder="Question..." class="sm:col-span-5 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs bg-white">
                                        <div contenteditable="true" class="faq-ans-edit sm:col-span-7 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs bg-white focus:outline-none">{!! $faq['a'] ?? '' !!}</div>
                                        <input type="hidden" name="faq_a[]" value="{{ $faq['a'] ?? '' }}">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Dynamic Section Visibility & Headings --}}
                    @php
                        $cfg = array_merge([
                            'show_meta_bar' => true,
                            'show_what_you_get' => true,
                            'show_curriculum' => true,
                            'show_instructor' => true,
                            'show_faqs' => true,
                            'show_bottom_cta' => true,
                            'certificate_label' => 'Verifiable ID',
                            'what_you_get_eyebrow' => 'WHAT YOU GET',
                            'what_you_get_heading' => 'Hands-on skills you can use from day one',
                            'curriculum_eyebrow' => 'CURRICULUM',
                            'faq_heading' => 'Questions, answered',
                            'cta_heading' => 'Start learning today',
                            'cta_button_text' => 'Enroll now',
                        ], $pageConfig ?? []);
                    @endphp
                    <div class="pt-4 border-t border-stone-200 space-y-3">
                        <div class="text-xs font-bold uppercase tracking-wider text-amber-700">Page Sections &amp; Custom Headings</div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 text-xs bg-stone-50 p-3 rounded-xl border border-stone-200">
                            <label class="flex items-center gap-2"><input type="checkbox" name="page_config[show_meta_bar]" value="1" @checked($cfg['show_meta_bar'])> Metadata Bar</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="page_config[show_what_you_get]" value="1" @checked($cfg['show_what_you_get'])> What You Get</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="page_config[show_curriculum]" value="1" @checked($cfg['show_curriculum'])> Curriculum Band</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="page_config[show_instructor]" value="1" @checked($cfg['show_instructor'])> Instructor Section</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="page_config[show_faqs]" value="1" @checked($cfg['show_faqs'])> FAQs Section</label>
                            <label class="flex items-center gap-2"><input type="checkbox" name="page_config[show_bottom_cta]" value="1" @checked($cfg['show_bottom_cta'])> Bottom CTA Banner</label>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label class="block font-semibold mb-1">What You Get Eyebrow</label>
                                <input type="text" name="page_config[what_you_get_eyebrow]" value="{{ $cfg['what_you_get_eyebrow'] }}" class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">What You Get Heading</label>
                                <input type="text" name="page_config[what_you_get_heading]" value="{{ $cfg['what_you_get_heading'] }}" class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">Curriculum Eyebrow</label>
                                <input type="text" name="page_config[curriculum_eyebrow]" value="{{ $cfg['curriculum_eyebrow'] }}" class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">Certificate Label</label>
                                <input type="text" name="page_config[certificate_label]" value="{{ $cfg['certificate_label'] }}" class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">FAQ Section Heading</label>
                                <input type="text" name="page_config[faq_heading]" value="{{ $cfg['faq_heading'] }}" class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5">
                            </div>
                            <div>
                                <label class="block font-semibold mb-1">Bottom CTA Heading &amp; Button</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="text" name="page_config[cta_heading]" value="{{ $cfg['cta_heading'] }}" class="rounded-lg border border-stone-300 px-2.5 py-1.5">
                                    <input type="text" name="page_config[cta_button_text]" value="{{ $cfg['cta_button_text'] }}" class="rounded-lg border border-stone-300 px-2.5 py-1.5">
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- Step 7: SEO (inside main form) --}}
                <section class="step-pane hidden space-y-4" data-pane="6">
                    <div>
                        <h3 class="font-serif text-xl font-bold">7 · SEO</h3>
                        <p class="text-xs text-stone-500">How this course looks on Google.</p>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Page title</label>
                        <input type="text" name="meta_title" id="f-seot" value="{{ $course->meta_title ?: $course->title . ' | RDH Academy of Beautification' }}" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Meta description</label>
                        <textarea name="meta_description" id="f-seod" rows="3" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">{{ $course->meta_description }}</textarea>
                    </div>
                    <div class="rounded-xl bg-stone-50 border border-stone-200 p-4 text-xs space-y-1">
                        <div class="text-stone-400 uppercase font-semibold text-[10px]">Google Snippet Preview</div>
                        <div id="gp-title" class="text-blue-700 font-semibold text-sm"></div>
                        <div class="text-emerald-700">https://rdhacademyofbeautification.com/courses/{{ $course->slug }}</div>
                        <div id="gp-desc" class="text-stone-600"></div>
                    </div>
                </section>
            </form>

            {{-- Step 5: Lessons (Separate forms for Modules, Lessons & Materials) --}}
            <section class="step-pane hidden space-y-4" data-pane="4">
                <div>
                    <h3 class="font-serif text-xl font-bold">5 · Modules, Lessons &amp; Materials</h3>
                    <p class="text-xs text-stone-500">Create, edit, drag to reorder, and organize course modules, tutorial lessons, course-wide Google Drive links, and downloadable module materials.</p>
                </div>

                {{-- Overall Course Google Drive Link --}}
                <form method="POST" action="{{ route('admin.courses.drive-link.update', $course) }}"
                      class="rounded-xl bg-stone-50 border border-stone-200 p-4 space-y-2.5 text-xs">
                    @csrf
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-stone-800">Overall Course Google Drive Link (Product List / Resources)</div>
                            <div class="text-[11px] text-stone-500">Shown across the entire course for enrolled students (My Courses &amp; Lesson Player).</div>
                        </div>
                        @if($course->drive_link)
                            <a href="{{ $course->drive_link }}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-semibold text-amber-700 hover:underline">Preview Link &nearr;</a>
                        @endif
                    </div>
                    <div class="grid sm:grid-cols-12 gap-2">
                        <input type="text" name="drive_link_title" value="{{ old('drive_link_title', $course->drive_link_title) }}"
                               placeholder="Label (e.g. Bridal Product List Images)"
                               class="sm:col-span-4 rounded-lg border border-stone-300 px-3 py-2 bg-white">
                        <input type="url" name="drive_link" value="{{ old('drive_link', $course->drive_link) }}"
                               placeholder="https://drive.google.com/drive/folders/..."
                               class="sm:col-span-6 rounded-lg border border-stone-300 px-3 py-2 bg-white">
                        <button type="submit" class="sm:col-span-2 rounded-lg bg-amber-500 text-stone-950 font-semibold py-2 px-3 hover:bg-amber-400 cursor-pointer">
                            Save Link
                        </button>
                    </div>
                </form>

                <div id="modules-sortable-list" data-reorder-url="{{ route('admin.courses.modules.reorder', $course) }}" class="space-y-3">
                    @forelse($course->modules as $module)
                        <div class="module-sortable-item rounded-xl border border-stone-200 overflow-hidden bg-white transition" data-module-id="{{ $module->id }}">
                            <div class="px-4 py-2.5 bg-stone-50 border-b border-stone-200 flex flex-wrap items-center justify-between gap-2 text-xs font-semibold">
                                <div class="flex items-center gap-2.5">
                                    <span class="module-drag-handle cursor-grab active:cursor-grabbing text-stone-400 hover:text-stone-700 p-0.5" title="Drag to reorder module" aria-label="Drag to reorder module">
                                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M7 4a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm-1.5 7.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm7.5-13.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm-1.5 7.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm1.5 4.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z"/></svg>
                                    </span>
                                    <div>
                                        <span>{{ $module->title }}</span>
                                        @if($module->description)
                                            <span class="block text-[11px] text-stone-500 font-normal">{{ $module->description }}</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-stone-500 font-normal mr-1">{{ $module->lessons->count() }} lessons</span>
                                    <button type="button" onclick="togglePanel('edit-mod-{{ $module->id }}')" title="Edit module" aria-label="Edit module"
                                            class="p-1.5 rounded-lg text-amber-700 hover:bg-amber-100/70 transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L7.5 19.79l-4 1 1-4L16.862 4.487z"/></svg>
                                    </button>
                                    <form method="POST" action="{{ route('admin.courses.modules.destroy', [$course, $module]) }}" onsubmit="return rdhConfirmForm(event, 'Remove this module and its lessons?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" title="Remove module" aria-label="Remove module"
                                                class="p-1.5 rounded-lg text-rose-700 hover:bg-rose-100/70 transition">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {{-- Inline Edit Module Form --}}
                            <form id="edit-mod-{{ $module->id }}" method="POST" action="{{ route('admin.courses.modules.update', [$course, $module]) }}"
                                  class="hidden px-4 py-3 bg-amber-50/60 border-b border-stone-200 space-y-2 text-xs">
                                @csrf @method('PUT')
                                <div class="grid sm:grid-cols-6 gap-2">
                                    <input type="text" name="title" value="{{ $module->title }}" required placeholder="Module title *" class="sm:col-span-4 rounded-lg border border-stone-300 px-3 py-1.5 bg-white">
                                    <input type="number" name="sort_order" value="{{ $module->sort_order }}" min="1" placeholder="Order" class="sm:col-span-2 rounded-lg border border-stone-300 px-3 py-1.5 bg-white">
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <input type="text" name="description" value="{{ $module->description }}" placeholder="Module description (optional)" class="flex-1 min-w-[200px] rounded-lg border border-stone-300 px-3 py-1.5 bg-white">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-stone-950 text-amber-400 font-semibold">Save module</button>
                                    <button type="button" onclick="togglePanel('edit-mod-{{ $module->id }}')" class="px-3 py-1.5 rounded-lg border border-stone-300 bg-white text-stone-600">Cancel</button>
                                </div>
                            </form>

                            <div class="lessons-sortable-list divide-y divide-stone-100" data-reorder-url="{{ route('admin.courses.lessons.reorder', [$course, $module]) }}">
                                @foreach($module->lessons as $lesson)
                                    <div class="lesson-sortable-item px-4 py-2.5 space-y-2 text-xs bg-white transition" data-lesson-id="{{ $lesson->id }}">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="lesson-drag-handle cursor-grab active:cursor-grabbing text-stone-400 hover:text-stone-700 p-0.5 flex-shrink-0" title="Drag to reorder lesson" aria-label="Drag to reorder lesson">
                                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path d="M7 4a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm0 6a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm-1.5 7.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm7.5-13.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0zm-1.5 7.5a1.5 1.5 0 1 0 0-3 1.5 1.5 0 0 0 0 3zm1.5 4.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0z"/></svg>
                                            </span>
                                            <div class="min-w-0 flex-1">
                                                <span class="font-medium">{{ $lesson->title }}</span>
                                                @if($lesson->is_preview)
                                                    <span class="ml-1.5 px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-semibold">Free preview</span>
                                                @endif
                                                @if($lesson->resources->isNotEmpty())
                                                    <span class="ml-1.5 px-2 py-0.5 rounded-full bg-stone-100 text-stone-700 text-[10px] font-semibold">{{ $lesson->resources->count() }} material{{ $lesson->resources->count() > 1 ? 's' : '' }}</span>
                                                @endif
                                                <div class="text-[11px] text-stone-400 truncate">{{ $lesson->video_provider }} · {{ $lesson->video_path ?: 'No link' }} · {{ $lesson->formattedDuration() }}</div>
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" onclick="togglePanel('edit-lesson-{{ $lesson->id }}')" title="Edit lesson &amp; link" aria-label="Edit lesson"
                                                        class="p-1.5 rounded-lg text-amber-700 hover:bg-amber-100/70 transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487a2.1 2.1 0 1 1 2.97 2.97L7.5 19.79l-4 1 1-4L16.862 4.487z"/></svg>
                                                </button>
                                                <button type="button" onclick="togglePanel('materials-lesson-{{ $lesson->id }}')" title="Materials ({{ $lesson->resources->count() }})" aria-label="Materials"
                                                        class="p-1.5 rounded-lg text-stone-700 hover:bg-stone-100 transition inline-flex items-center gap-1">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 1 0 2.828 2.828l6.414-6.586a4 4 0 0 0-5.656-5.656l-6.415 6.585a6 6 0 1 0 8.486 8.486L20.5 13"/></svg>
                                                    <span class="text-[10px] font-semibold">{{ $lesson->resources->count() }}</span>
                                                </button>
                                                <form method="POST" action="{{ route('admin.courses.lessons.destroy', [$course, $lesson]) }}" onsubmit="return rdhConfirmForm(event, 'Remove this lesson?');">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" title="Remove lesson" aria-label="Remove lesson"
                                                            class="p-1.5 rounded-lg text-stone-500 hover:text-rose-700 hover:bg-rose-100/70 transition">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>

                                        {{-- Inline Edit Lesson Form --}}
                                        <form id="edit-lesson-{{ $lesson->id }}" method="POST" action="{{ route('admin.courses.lessons.update', [$course, $lesson]) }}"
                                              class="hidden rounded-lg bg-stone-50 border border-stone-200 p-3 space-y-2">
                                            @csrf @method('PUT')
                                            <div class="grid sm:grid-cols-3 gap-2">
                                                <input type="text" name="title" value="{{ $lesson->title }}" required placeholder="Lesson title *" class="rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                                <select name="course_module_id" class="rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                                    @foreach($course->modules as $modOption)
                                                        <option value="{{ $modOption->id }}" @selected($lesson->course_module_id === $modOption->id)>{{ $modOption->title }}</option>
                                                    @endforeach
                                                </select>
                                                <select name="video_provider" class="rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                                    @foreach(['external_url' => 'Direct / Cloud Video URL', 'hls_url' => 'HLS (.m3u8) Stream URL', 'bunny' => 'Bunny Stream Embed / URL', 'vimeo' => 'Vimeo Private Link', 'youtube' => 'YouTube Unlisted Link', 'local_private' => 'Local Private File'] as $provKey => $provLabel)
                                                        <option value="{{ $provKey }}" @selected($lesson->video_provider === $provKey)>{{ $provLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="grid sm:grid-cols-6 gap-2">
                                                <div class="sm:col-span-4 flex items-center gap-1">
                                                    <input id="lesson-url-{{ $lesson->id }}" type="text" name="video_url" value="{{ $lesson->video_path }}" placeholder="Video URL or path (leave empty to remove link)" class="w-full rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                                    <button type="button" onclick="document.getElementById('lesson-url-{{ $lesson->id }}').value = ''" title="Clear video link" aria-label="Clear video link"
                                                            class="p-1.5 rounded-lg text-rose-700 hover:bg-rose-100/70 transition shrink-0">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                                    </button>
                                                </div>
                                                <input type="number" name="duration_seconds" value="{{ $lesson->duration_seconds }}" min="0" placeholder="Duration (sec)" class="sm:col-span-1 rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                                <input type="number" name="sort_order" value="{{ $lesson->sort_order }}" min="1" placeholder="Order" class="sm:col-span-1 rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                            </div>
                                            <div class="flex flex-wrap items-center gap-3">
                                                <input type="text" name="description" value="{{ $lesson->description }}" placeholder="Lesson description (optional)" class="flex-1 min-w-[200px] rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                                <label class="flex items-center gap-1.5"><input type="checkbox" name="is_preview" value="1" @checked($lesson->is_preview)> Free preview</label>
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-stone-950 text-amber-400 font-semibold">Save lesson</button>
                                                <button type="button" onclick="togglePanel('edit-lesson-{{ $lesson->id }}')" class="px-3 py-1.5 rounded-lg border border-stone-300 bg-white text-stone-600">Cancel</button>
                                            </div>
                                        </form>

                                        {{-- Module / Lesson Materials Panel --}}
                                        <div id="materials-lesson-{{ $lesson->id }}" class="hidden rounded-lg bg-stone-50 border border-stone-200 p-3 space-y-2.5">
                                            <div class="font-semibold text-stone-700">Lesson Materials (PDFs, Product Lists, Google Drive Links)</div>
                                            @forelse($lesson->resources as $resource)
                                                <div class="rounded-lg bg-white border border-stone-200 p-2.5 space-y-2">
                                                    <form method="POST" action="{{ route('admin.lessons.resources.update', [$lesson, $resource]) }}" enctype="multipart/form-data"
                                                          class="flex flex-wrap items-center gap-2">
                                                        @csrf @method('PUT')
                                                        <input type="text" name="title" value="{{ $resource->title }}" required placeholder="Material title *" class="flex-1 min-w-[160px] rounded border border-stone-300 px-2.5 py-1">
                                                        <span class="text-[11px] uppercase px-2 py-0.5 rounded bg-stone-100 text-stone-600">{{ $resource->file_type }}</span>
                                                        @if(in_array($resource->file_type, ['drive', 'link'], true))
                                                            <input type="url" name="drive_url" value="{{ $resource->file_path }}" placeholder="Google Drive / external link" class="flex-1 min-w-[200px] rounded border border-stone-300 px-2.5 py-1">
                                                        @endif
                                                        <input type="file" name="file" class="text-[11px] text-stone-600 max-w-[190px]" title="Optional replacement file">
                                                        <button type="submit" title="Update" aria-label="Update" class="inline-flex items-center justify-center p-1.5 rounded bg-stone-900 text-amber-400 hover:bg-stone-800 cursor-pointer">
                                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                        </button>
                                                    </form>
                                                    <div class="flex items-center justify-between text-[11px] text-stone-400">
                                                        <span class="truncate">{{ $resource->file_path }}</span>
                                                        <form method="POST" action="{{ route('admin.lessons.resources.destroy', [$lesson, $resource]) }}" onsubmit="return rdhConfirmForm(event, 'Remove this material?');">
                                                            @csrf @method('DELETE')
                                                            <button type="submit" title="Remove material" aria-label="Remove material"
                                                                    class="p-1 rounded text-rose-700 hover:bg-rose-100/70 transition">
                                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16"/></svg>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            @empty
                                                <p class="text-[11px] text-stone-500">No materials attached to this lesson yet.</p>
                                            @endforelse

                                            <form method="POST" action="{{ route('admin.lessons.resources.store', $lesson) }}" enctype="multipart/form-data"
                                                  class="space-y-2 pt-2 border-t border-stone-200">
                                                @csrf
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <input type="text" name="title" required placeholder="Material title (e.g. Product List Images / Skincare PDF) *" class="flex-1 min-w-[200px] rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                                    <input type="url" name="drive_url" placeholder="Google Drive link (optional if uploading file)" class="flex-1 min-w-[220px] rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
                                                </div>
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <input type="file" name="file" class="text-[11px] text-stone-600" title="Or upload a file instead of a Drive link">
                                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 text-stone-950 font-semibold hover:bg-amber-400">+ Attach material</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-stone-500">No modules yet. Add a module below.</p>
                    @endforelse
                </div>

                @if($course->modules->isNotEmpty())
                    <form method="POST" action="{{ route('admin.courses.lessons.store', [$course, $course->modules->first()]) }}" id="add-lesson-form"
                          class="rounded-xl bg-stone-50 border border-stone-200 p-4 space-y-3 text-xs">
                        @csrf
                        <div class="font-semibold text-stone-800">Add a tutorial lesson</div>
                        <div class="grid sm:grid-cols-3 gap-2">
                            <input type="text" name="title" placeholder="Lesson title *" required class="rounded-lg border border-stone-300 px-3 py-2 bg-white">
                            <select id="lesson-module-select" onchange="updateLessonAction(this.value)" class="rounded-lg border border-stone-300 px-2.5 py-2 bg-white">
                                @foreach($course->modules as $mod)
                                    <option value="{{ route('admin.courses.lessons.store', [$course, $mod]) }}">{{ $mod->title }}</option>
                                @endforeach
                            </select>
                            <select name="video_provider" class="rounded-lg border border-stone-300 px-2.5 py-2 bg-white">
                                <option value="external_url">Direct / Cloud Video URL</option>
                                <option value="hls_url">HLS (.m3u8) Stream URL</option>
                                <option value="bunny">Bunny Stream Embed / URL</option>
                                <option value="vimeo">Vimeo Private Link</option>
                                <option value="youtube">YouTube Unlisted Link</option>
                            </select>
                        </div>
                        <div class="flex flex-wrap items-center gap-3">
                            <input type="url" name="video_url" placeholder="https://... (Paste external tutorial video link) *" required class="flex-1 min-w-[200px] rounded-lg border border-stone-300 px-3 py-2 bg-white">
                            <label class="flex items-center gap-1.5"><input type="checkbox" name="is_preview" value="1"> Free preview</label>
                            <button class="px-4 py-2 rounded-lg bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold">+ Add lesson</button>
                        </div>
                    </form>
                @endif

                <form method="POST" action="{{ route('admin.courses.modules.store', $course) }}" class="flex gap-2 pt-3 border-t border-stone-200 text-xs">
                    @csrf
                    <input type="text" name="title" placeholder="New module title" required class="flex-1 rounded-lg border border-stone-300 px-3 py-2">
                    <button class="px-4 py-2 rounded-lg border border-stone-300 font-semibold hover:bg-stone-50">+ Add module</button>
                </form>
            </section>

            {{-- Step 6: Batches --}}
            <section class="step-pane hidden space-y-5" data-pane="5">
                <div>
                    <h3 class="font-serif text-xl font-bold">6 · Batches</h3>
                    <p class="text-xs text-stone-500">Optional. Manage live/offline cohorts and student attendance.</p>
                </div>

                <div class="rounded-xl bg-stone-50 border border-stone-200 p-3 text-xs text-stone-600" id="batch-note"></div>

                <form method="POST" action="{{ route('admin.courses.batches.store', $course) }}" class="grid sm:grid-cols-4 gap-2 text-xs">
                    @csrf
                    <input type="text" name="name" placeholder="Batch name *" required class="sm:col-span-2 rounded-lg border border-stone-300 px-3 py-2">
                    <input type="number" name="seat_limit" value="25" placeholder="Seats" required class="rounded-lg border border-stone-300 px-3 py-2">
                    <input type="date" name="start_date" class="rounded-lg border border-stone-300 px-3 py-2">
                    <input type="text" name="venue" placeholder="Venue or Meeting Link" class="sm:col-span-3 rounded-lg border border-stone-300 px-3 py-2">
                    <button class="rounded-lg bg-stone-900 text-white font-semibold py-2">+ Add Batch</button>
                </form>

                @foreach($course->batches as $batch)
                    <div class="p-3 rounded-xl bg-stone-50 border border-stone-200 text-xs space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="font-semibold">
                                {{ $batch->name }} ({{ $batch->students->count() }}/{{ $batch->seat_limit }} enrolled)
                                @if($batch->venue)
                                    <span class="font-normal text-stone-500">&middot; {{ $batch->venue }}</span>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('admin.courses.batches.destroy', [$course, $batch]) }}"
                                  onsubmit="return window.rdhConfirmForm(event, 'Remove this batch?')">
                                @csrf @method('DELETE')
                                <button class="text-rose-700 hover:underline font-medium cursor-pointer">Remove</button>
                            </form>
                        </div>
                        @if($batch->students->isNotEmpty())
                            <form method="POST" action="{{ route('admin.batches.attendance', $batch) }}" class="space-y-2">
                                @csrf
                                <input type="date" name="session_date" value="{{ date('Y-m-d') }}" class="rounded border border-stone-300 px-2 py-1">
                                @foreach($batch->students as $bs)
                                    <div class="flex items-center justify-between">
                                        <span>{{ $bs->user->name }}</span>
                                        <select name="statuses[{{ $bs->user_id }}]" class="rounded border border-stone-300 px-2 py-1">
                                            <option value="present">Present</option>
                                            <option value="late">Late</option>
                                            <option value="absent">Absent</option>
                                        </select>
                                    </div>
                                @endforeach
                                <button class="px-3 py-1 rounded bg-stone-950 text-amber-400 font-semibold">Save Attendance</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </section>

            {{-- Bottom Step Navigation --}}
            <div class="flex items-center justify-between pt-4 border-t border-stone-200">
                <button type="button" id="btn-back" onclick="goStep(currentStep - 1)" class="px-4 py-2 rounded-xl border border-stone-300 text-xs font-semibold hover:bg-stone-50 disabled:opacity-40">
                    &larr; Back
                </button>
                <button type="button" id="btn-next" onclick="goStep(currentStep + 1)" class="px-5 py-2 rounded-xl bg-stone-950 text-amber-400 text-xs font-semibold hover:bg-stone-900 disabled:opacity-40">
                    Next &rarr;
                </button>
            </div>
        </div>

        {{-- Right Sidebar: Ready to publish checklist + Live Card Preview --}}
        <aside class="lg:col-span-3 space-y-5 lg:sticky lg:top-4">
            <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-3">
                <div class="font-serif text-base font-bold">Ready to publish?</div>
                <div class="h-2 bg-stone-100 rounded-full overflow-hidden">
                    <div id="ready-bar" class="h-full bg-amber-500 transition-all duration-300" style="width: 0%"></div>
                </div>
                <div id="ready-list" class="space-y-2 text-xs"></div>
            </div>

            <div class="bg-white rounded-2xl border border-stone-200 overflow-hidden">
                <div class="px-4 pt-4 pb-2 text-[11px] font-bold uppercase tracking-wider text-stone-500">Card Preview</div>
                <div class="relative h-36 bg-stone-950 text-white overflow-hidden">
                    <img id="pv-img" src="{{ $course->thumbnail ? asset('storage/' . $course->thumbnail) : '' }}"
                         class="w-full h-full object-cover {{ $course->thumbnail ? '' : 'hidden' }}" alt="">
                    <span id="pv-type" class="absolute top-2.5 left-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-stone-950/90 text-amber-400"></span>
                    <span id="pv-off" class="hidden absolute top-2.5 right-2.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white text-stone-900"></span>
                </div>
                <div class="p-4 space-y-2">
                    <div id="pv-cat" class="text-[10px] font-bold uppercase tracking-wider text-amber-700"></div>
                    <div id="pv-title" class="font-serif text-base font-bold text-stone-950 leading-snug"></div>
                    <div id="pv-meta" class="text-[11px] text-stone-500"></div>
                    <div class="pt-2 border-t border-stone-100 flex items-center justify-between">
                        <div>
                            <span id="pv-reg" class="block text-[11px] text-stone-400 line-through"></span>
                            <span id="pv-price" class="text-base font-bold text-amber-700"></span>
                        </div>
                        <span class="px-3 py-1.5 rounded-lg bg-stone-950 text-amber-400 text-[11px] font-semibold">View course &rarr;</span>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</div>

<script>
let currentStep = {{ (int) session('active_step', 0) }};
const hasServerStep = {{ session()->has('active_step') ? 'true' : 'false' }};
const totalLessons = {{ $totalLessons }};
const hasCoverInitially = {{ $course->thumbnail ? 'true' : 'false' }};

function goStep(step) {
    if (step < 0 || step > 6) return;
    currentStep = step;
    if (history.replaceState) {
        history.replaceState(null, '', '#step-' + step);
    }
    document.querySelectorAll('.step-pane').forEach(p => {
        p.classList.toggle('hidden', parseInt(p.dataset.pane, 10) !== step);
    });
    document.querySelectorAll('.step-btn').forEach(b => {
        const active = parseInt(b.dataset.step, 10) === step;
        b.className = 'step-btn flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border text-left text-xs font-medium whitespace-nowrap transition ' +
            (active ? 'bg-stone-950 text-amber-400 border-stone-950 font-semibold' : 'bg-white text-stone-700 border-stone-200 hover:bg-stone-50');
        const num = b.querySelector('.step-num');
        num.className = 'step-num w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold flex-shrink-0 ' +
            (active ? 'bg-amber-500 text-stone-950' : 'bg-stone-100 text-stone-700');
    });
    document.getElementById('btn-back').disabled = (step === 0);
    document.getElementById('btn-next').disabled = (step === 6);
}

function fmt(btn, cmd, val = null) {
    const wrap = btn.closest('.rdh-editor-wrap');
    const ed = wrap.querySelector('.rdh-editable');
    ed.focus();
    document.execCommand(cmd, false, val);
    syncEditor(wrap);
}

function fmtColor(btn) {
    const wrap = btn.closest('.rdh-editor-wrap');
    const ed = wrap.querySelector('.rdh-editable');
    ed.focus();
    document.execCommand('foreColor', false, '#b45309');
    syncEditor(wrap);
}

async function fmtLink(btn) {
    const url = await rdhPrompt('Enter URL (https://...)');
    if (url) fmt(btn, 'createLink', url);
}

function faqFmt(btn, cmd) {
    const row = btn.closest('.faq-row');
    const ed = row.querySelector('.faq-ans-edit');
    ed.focus();
    document.execCommand(cmd, false, null);
    syncAllFaqRows();
}

function syncEditor(wrap) {
    const ed = wrap.querySelector('.rdh-editable');
    const target = document.getElementById(wrap.dataset.target);
    if (!target) return;
    if (wrap.dataset.lines === '1') {
        const html = ed.innerHTML.replace(/<div>/gi, '\n').replace(/<\/div>/gi, '').replace(/<br\s*\/?>/gi, '\n');
        const tmp = document.createElement('div');
        tmp.innerHTML = html;
        target.value = (tmp.textContent || tmp.innerText || '').trim();
    } else {
        target.value = ed.innerHTML.trim();
    }
    updatePreview();
}

function syncAllEditors() {
    document.querySelectorAll('.rdh-editor-wrap').forEach(syncEditor);
    syncAllFaqRows();
}

function syncAllFaqRows() {
    document.querySelectorAll('.faq-row').forEach(row => {
        const ed = row.querySelector('.faq-ans-edit');
        const hidden = row.querySelector('input[name="faq_a[]"]');
        if (ed && hidden) hidden.value = ed.innerHTML.trim();
    });
}

function addFaqRow() {
    const container = document.getElementById('faq-rows');
    const div = document.createElement('div');
    div.className = 'faq-row rounded-xl border border-stone-200 p-2.5 bg-stone-50 space-y-2';
    div.innerHTML = `
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-1 text-[11px] bg-stone-950 text-stone-200 px-2 py-1 rounded-lg">
                <button type="button" onclick="faqFmt(this,'bold')" class="px-1.5 font-bold hover:text-amber-400">B</button>
                <button type="button" onclick="faqFmt(this,'italic')" class="px-1.5 italic hover:text-amber-400">I</button>
                <button type="button" onclick="faqFmt(this,'underline')" class="px-1.5 underline hover:text-amber-400">U</button>
            </div>
            <button type="button" onclick="this.closest('.faq-row').remove(); updatePreview();" class="text-xs text-rose-700 hover:underline">Remove</button>
        </div>
        <div class="grid sm:grid-cols-12 gap-2">
            <input type="text" name="faq_q[]" placeholder="Question..." class="sm:col-span-5 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs bg-white">
            <div contenteditable="true" class="faq-ans-edit sm:col-span-7 rounded-lg border border-stone-300 px-2.5 py-1.5 text-xs bg-white focus:outline-none"></div>
            <input type="hidden" name="faq_a[]" value="">
        </div>`;
    container.appendChild(div);
    updatePreview();
}

function updateLessonAction(url) {
    const form = document.getElementById('add-lesson-form');
    if (form) form.action = url;
}

function togglePanel(id) {
    const el = document.getElementById(id);
    if (el) el.classList.toggle('hidden');
}

function addAttributeRow() {
    const wrap = document.getElementById('attributes-rows');
    if (!wrap) return;
    const row = document.createElement('div');
    row.className = 'attr-row grid sm:grid-cols-12 gap-2 items-center';
    row.innerHTML = `
        <input type="text" data-attr="name" placeholder="Attribute name (e.g. Accommodation)" class="sm:col-span-4 rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
        <input type="text" data-attr="values" placeholder="Values separated by comma (e.g. Without Food & Staying, With Food & Staying)" class="sm:col-span-7 rounded-lg border border-stone-300 px-2.5 py-1.5 bg-white">
        <button type="button" onclick="this.closest('.attr-row').remove()" title="Remove attribute" class="sm:col-span-1 p-1.5 rounded-lg text-rose-700 hover:bg-rose-100/70 justify-self-end">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0 1 16.138 21H7.862a2 2 0 0 1-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v3M4 7h16"/></svg>
        </button>`;
    wrap.appendChild(row);
}

function submitGenerateVariants(url) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    const add = (n, v) => {
        const i = document.createElement('input');
        i.type = 'hidden'; i.name = n; i.value = v;
        form.appendChild(i);
    };
    add('_token', '{{ csrf_token() }}');
    document.querySelectorAll('#attributes-rows .attr-row').forEach((row) => {
        const n = row.querySelector('[data-attr="name"]')?.value.trim() || '';
        const v = row.querySelector('[data-attr="values"]')?.value.trim() || '';
        if (n && v) {
            add('attr_name[]', n);
            add('attr_values[]', v);
        }
    });
    document.body.appendChild(form);
    form.submit();
}

function submitVariantPayload(url, method, containerId, activeStep) {
    const box = document.getElementById(containerId);
    if (!box) return;
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;

    const addField = (name, value) => {
        const inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = name;
        inp.value = value ?? '';
        form.appendChild(inp);
    };

    addField('_token', '{{ csrf_token() }}');
    if (method !== 'POST') addField('_method', method);
    addField('active_step', activeStep);

    let missingRequired = false;
    box.querySelectorAll('[data-vfield]').forEach((el) => {
        const key = el.dataset.vfield;
        const val = el.value.trim();
        if ((key === 'name' || key === 'price') && !val) missingRequired = true;
        addField(key, val);
    });

    if (missingRequired) {
        if (window.rdhToast) window.rdhToast('Please enter both option name and price.', 'error');
        return;
    }

    document.body.appendChild(form);
    form.submit();
}

function confirmDeleteVariant(url, activeStep) {
    const modal = document.getElementById('rdh-confirm-modal');
    const msgEl = document.getElementById('rdh-confirm-message');
    const okBtn = document.getElementById('rdh-confirm-ok');
    const cancelBtn = document.getElementById('rdh-confirm-cancel');
    if (!modal || !msgEl) return;

    msgEl.textContent = 'Remove this price option?';
    modal.classList.remove('hidden');

    const cleanup = () => {
        modal.classList.add('hidden');
        okBtn.onclick = null;
        cancelBtn.onclick = null;
    };
    cancelBtn.onclick = cleanup;
    okBtn.onclick = () => {
        cleanup();
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = url;
        form.innerHTML = `<input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="_method" value="DELETE"><input type="hidden" name="active_step" value="${activeStep}">`;
        document.body.appendChild(form);
        form.submit();
    };
}

function initSortableList(container, itemSelector, handleSelector, idAttr, successMsg) {
    if (!container) return;
    let dragged = null;

    container.querySelectorAll(itemSelector).forEach((item) => {
        const handle = item.querySelector(handleSelector);
        if (!handle) return;

        handle.addEventListener('mousedown', () => {
            item.setAttribute('draggable', 'true');
        });
        handle.addEventListener('mouseup', () => {
            item.removeAttribute('draggable');
        });

        item.addEventListener('dragstart', (e) => {
            if (e.target !== item) return;
            e.stopPropagation();
            dragged = item;
            item.classList.add('opacity-50', 'ring-2', 'ring-amber-400');
            e.dataTransfer.effectAllowed = 'move';
        });

        item.addEventListener('dragend', async (e) => {
            if (e.target !== item) return;
            e.stopPropagation();
            item.removeAttribute('draggable');
            item.classList.remove('opacity-50', 'ring-2', 'ring-amber-400');
            if (!dragged) return;
            dragged = null;

            const order = Array.from(container.querySelectorAll(':scope > ' + itemSelector))
                .map((el) => parseInt(el.dataset[idAttr], 10))
                .filter((id) => !Number.isNaN(id));

            const url = container.dataset.reorderUrl;
            if (!url || !order.length) return;

            const res = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ order }),
            });
            if (res.ok && window.rdhToast) {
                window.rdhToast(successMsg);
            }
        });
    });

    container.addEventListener('dragover', (e) => {
        if (!dragged || dragged.parentElement !== container) return;
        e.preventDefault();
        e.stopPropagation();
        const siblings = Array.from(container.querySelectorAll(':scope > ' + itemSelector)).filter((el) => el !== dragged);
        const next = siblings.find((sib) => {
            const box = sib.getBoundingClientRect();
            return e.clientY < box.top + box.height / 2;
        });
        container.insertBefore(dragged, next || null);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initSortableList(document.getElementById('modules-sortable-list'), '.module-sortable-item', '.module-drag-handle', 'moduleId', 'Module order saved!');
    document.querySelectorAll('.lessons-sortable-list').forEach((list) => {
        initSortableList(list, '.lesson-sortable-item', '.lesson-drag-handle', 'lessonId', 'Lesson order saved!');
    });
});

function submitCourseForm(action) {
    syncAllEditors();
    document.getElementById('save_action').value = action;
    document.getElementById('course-setup-form').submit();
}

function updatePreview() {
    const title = document.getElementById('f-title').value.trim();
    const reg = parseFloat(document.getElementById('f-reg').value) || 0;
    const sale = parseFloat(document.getElementById('f-sale').value) || 0;
    const catName = document.getElementById('f-cat').selectedOptions[0]?.dataset.name || '';
    const typeName = document.getElementById('f-type').selectedOptions[0]?.dataset.name || '';
    const level = document.getElementById('f-level').value.trim();
    const dur = document.getElementById('f-dur').value.trim();
    const sum = document.getElementById('f-sum').value.trim();
    const desc = document.getElementById('f-desc').value.trim();
    const seot = document.getElementById('f-seot').value.trim();
    const seod = document.getElementById('f-seod').value.trim();

    document.getElementById('top-title').textContent = title || 'Course Setup';
    const eff = (sale > 0 && sale < reg) ? sale : reg;
    const off = (reg > 0 && sale > 0 && sale < reg) ? Math.round((1 - sale / reg) * 100) : 0;

    document.getElementById('f-seen').value = '৳' + eff.toLocaleString() + (off ? ` (${off}% off)` : '');
    document.getElementById('pv-type').textContent = typeName;
    document.getElementById('pv-cat').textContent = catName;
    document.getElementById('pv-title').textContent = title;
    document.getElementById('pv-meta').textContent = [level, dur || 'Self-paced'].filter(Boolean).join(' · ');
    document.getElementById('pv-price').textContent = eff > 0 ? '৳' + eff.toLocaleString() : 'Free';
    document.getElementById('pv-reg').textContent = off ? '৳' + reg.toLocaleString() : '';
    const pvOff = document.getElementById('pv-off');
    if (off > 0) {
        pvOff.textContent = off + '% off';
        pvOff.classList.remove('hidden');
    } else {
        pvOff.classList.add('hidden');
    }

    const coverPath = document.getElementById('selected_thumbnail_path')?.value;
    const removedCover = document.getElementById('remove_thumbnail_flag')?.value === '1';
    const pvImg = document.getElementById('pv-img');
    if (coverPath && !removedCover) {
        pvImg.src = '/storage/' + coverPath;
        pvImg.classList.remove('hidden');
    } else {
        pvImg.src = '';
        pvImg.classList.add('hidden');
    }

    document.getElementById('gp-title').textContent = seot || title;
    document.getElementById('gp-desc').textContent = seod || 'No meta description yet.';
    document.getElementById('batch-note').textContent = typeName.includes('Recorded')
        ? 'Batches are for live or classroom courses. This is a recorded course, so batches are optional.'
        : 'This course type uses batches. Add at least one batch below.';

    const faqCount = document.querySelectorAll('.faq-row').length;
    const checks = [
        ['Title and category', title.length > 0],
        ['Price set', reg >= 0],
        ['Cover image chosen', (Boolean(coverPath) || hasCoverInitially) && !removedCover],
        ['Summary and description', sum.length > 10 && desc.length > 10],
        ['At least one lesson', totalLessons > 0],
        ['3 or more FAQs', faqCount >= 3],
        ['SEO description', seod.length > 10],
    ];

    let done = 0;
    document.getElementById('ready-list').innerHTML = checks.map(([label, ok]) => {
        if (ok) done++;
        return `<div class="flex items-center gap-2 ${ok ? 'text-stone-900' : 'text-stone-400'}">
            <span class="w-4 h-4 rounded-full flex items-center justify-center text-[10px] font-bold ${ok ? 'bg-emerald-600 text-white' : 'border border-stone-300 text-transparent'}">✓</span>
            <span>${label}</span>
        </div>`;
    }).join('');
    document.getElementById('ready-bar').style.width = Math.round((done / checks.length) * 100) + '%';
}

function cleanPastedHtml(html) {
    const tmp = document.createElement('div');
    tmp.innerHTML = html;
    tmp.querySelectorAll('script,style,meta,link').forEach(el => el.remove());
    tmp.querySelectorAll('*').forEach(el => {
        el.removeAttribute('style');
        el.removeAttribute('class');
        el.removeAttribute('id');
    });
    return tmp.innerHTML;
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.rdh-editable').forEach(ed => {
        ed.addEventListener('input', () => syncEditor(ed.closest('.rdh-editor-wrap')));
        ed.addEventListener('paste', (e) => {
            const html = e.clipboardData?.getData('text/html');
            if (html) {
                e.preventDefault();
                document.execCommand('insertHTML', false, cleanPastedHtml(html));
                syncEditor(ed.closest('.rdh-editor-wrap'));
            }
        });
    });
    document.getElementById('faq-rows').addEventListener('input', () => {
        syncAllFaqRows();
        updatePreview();
    });
    document.getElementById('course-setup-form').addEventListener('input', updatePreview);
    document.getElementById('course-setup-form').addEventListener('submit', syncAllEditors);

    if (!hasServerStep && window.location.hash.startsWith('#step-')) {
        const hashStep = parseInt(window.location.hash.replace('#step-', ''), 10);
        if (!isNaN(hashStep) && hashStep >= 0 && hashStep <= 6) {
            currentStep = hashStep;
        }
    }
    goStep(currentStep);
    updatePreview();
});
</script>
@endsection
