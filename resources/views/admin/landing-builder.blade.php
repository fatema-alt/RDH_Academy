<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RDH Studio Engine — RDH Visual Builder</title>
    <link rel="icon" type="image/webp" href="{{ asset('favicon.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: #0d1117; color: #e6edf3; }
        .studio-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .studio-scroll::-webkit-scrollbar-track { background: transparent; }
        .studio-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.14); border-radius: 99px; }
        .studio-scroll::-webkit-scrollbar-thumb:hover { background: rgba(220,195,139,0.45); }
        .drag-over-ring { outline: 2px dashed #DCC38B !important; outline-offset: -2px; background: rgba(168,132,74,0.12) !important; }
    </style>
</head>
<body class="h-screen overflow-hidden flex flex-col select-none">
@php
    $currentPageMeta = $pages[$activePage] ?? reset($pages);
    $liveUrl = url($currentPageMeta['url'] ?? '/');
    $mediaPayload = $mediaItems->map(fn ($m) => [
        'id' => $m->id,
        'title' => $m->title,
        'url' => '/storage/' . ltrim($m->file_path, '/'),
    ])->values();
@endphp

{{-- Top Studio Toolbar --}}
<header class="h-14 shrink-0 bg-[#11151e] border-b border-white/10 px-3 sm:px-4 flex items-center justify-between gap-3 z-30">
    <div class="flex items-center gap-2.5 min-w-0">
        <a href="{{ route('admin.dashboard') }}" title="Back to Admin Dashboard"
           class="w-8 h-8 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 grid place-items-center text-stone-300 hover:text-white transition shrink-0">
            &larr;
        </a>
        <span class="font-serif text-xl font-semibold tracking-wide text-[#FBF7F0] hidden sm:inline">RDH</span>
        <span class="px-2 py-0.5 rounded-full bg-[#A8844A]/20 border border-[#DCC38B]/40 text-[#DCC38B] text-[10px] font-bold tracking-[0.14em] uppercase shrink-0">
            Studio Engine
        </span>

        <div class="flex items-center gap-1.5 ml-1 sm:ml-2 pl-2 sm:pl-3 border-l border-white/10">
            <span class="hidden sm:inline text-[10px] font-semibold uppercase tracking-wider text-stone-400">Page:</span>
            <select onchange="if(this.value) window.location.href=this.value;"
                    class="bg-[#1a1f2e] border border-white/10 rounded-lg px-2 sm:px-2.5 py-1.5 text-xs text-white font-medium focus:outline-none focus:border-[#DCC38B] max-w-[150px] sm:max-w-none">
                @foreach($pages as $slug => $meta)
                    <option value="{{ route('admin.landing-builder', ['page' => $slug]) }}" @selected($activePage === $slug)>
                        {{ $meta['label'] }} ({{ $meta['url'] }})
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="hidden sm:flex items-center bg-[#0b0e14] border border-white/10 rounded-lg p-1 gap-1">
        <button type="button" onclick="setPreviewMode('desktop')" id="btn-desktop"
                class="px-3 py-1 rounded-md text-xs font-medium transition cursor-pointer bg-[#A8844A] text-white">Desktop</button>
        <button type="button" onclick="setPreviewMode('tablet')" id="btn-tablet"
                class="px-3 py-1 rounded-md text-xs font-medium transition cursor-pointer text-stone-400 hover:text-white">Tablet</button>
        <button type="button" onclick="setPreviewMode('mobile')" id="btn-mobile"
                class="px-3 py-1 rounded-md text-xs font-medium transition cursor-pointer text-stone-400 hover:text-white">Mobile</button>
    </div>

    <div class="flex items-center gap-2.5 shrink-0">
        <span id="save-status" class="hidden lg:inline-flex items-center gap-1.5 text-[11px] text-emerald-400 font-medium">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
            All changes synced
        </span>

        <a href="{{ $liveUrl }}" target="_blank"
           class="hidden md:inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-xs text-stone-200 transition">
            View Live &nearr;
        </a>

        <form method="POST" action="{{ route('admin.landing-builder.reset') }}" onsubmit="return confirm('Reset all sections on {{ $currentPageMeta['label'] }} to default?');">
            @csrf
            <input type="hidden" name="page" value="{{ $activePage }}">
            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-500/10 hover:bg-rose-500/20 border border-rose-500/30 text-rose-300 text-xs font-medium transition cursor-pointer">
                Reset
            </button>
        </form>

        <form method="POST" action="{{ route('admin.landing-builder.save') }}" id="builder-form">
            @csrf
            <input type="hidden" name="page" value="{{ $activePage }}">
            <input type="hidden" name="sections_json" id="sections_json">
            <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#A8844A] hover:bg-[#b89254] text-white text-xs font-semibold transition shadow-sm cursor-pointer">
                Publish Live &checkmark;
            </button>
        </form>
    </div>
</header>

@if(session('status'))
    <div id="builder-flash" class="shrink-0 bg-emerald-500/15 border-b border-emerald-500/30 px-4 py-2 text-xs text-emerald-300 flex items-center justify-between gap-3">
        <span>{{ session('status') }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-200 hover:text-white cursor-pointer">&times;</button>
    </div>
@endif
@if($errors->any())
    <div id="builder-error" class="shrink-0 bg-rose-500/15 border-b border-rose-500/30 px-4 py-2 text-xs text-rose-300 flex items-center justify-between gap-3">
        <span>{{ $errors->first() }}</span>
        <button type="button" onclick="this.parentElement.remove()" class="text-rose-200 hover:text-white cursor-pointer">&times;</button>
    </div>
@endif

{{-- 3-Pane Studio Workspace --}}
<div class="flex-1 flex min-h-0 overflow-hidden">

    {{-- LEFT PANE: Elements / Sections / History --}}
    <aside class="w-72 shrink-0 bg-[#131722] border-r border-white/10 flex flex-col min-h-0">
        <div class="grid grid-cols-3 border-b border-white/10 text-xs font-medium">
            <button type="button" onclick="setLeftTab('elements')" id="ltab-elements"
                    class="py-3 text-center border-b-2 border-transparent text-stone-400 hover:text-white cursor-pointer">Elements</button>
            <button type="button" onclick="setLeftTab('sections')" id="ltab-sections"
                    class="py-3 text-center border-b-2 border-[#DCC38B] text-white cursor-pointer">Sections</button>
            <button type="button" onclick="setLeftTab('history')" id="ltab-history"
                    class="py-3 text-center border-b-2 border-transparent text-stone-400 hover:text-white cursor-pointer">History</button>
        </div>

        {{-- Elements Tab --}}
        <div id="lpanel-elements" class="hidden flex-1 overflow-y-auto studio-scroll p-3.5 space-y-5">
            <div>
                <input type="text" id="widget-search" oninput="filterWidgets(this.value)" placeholder="Search 15 widgets & elements..."
                       class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white placeholder:text-stone-500 focus:outline-none focus:border-[#DCC38B]">
            </div>

            {{-- Category 1: Typography & Text --}}
            <div class="widget-group space-y-2">
                <div class="flex items-center justify-between text-[10px] font-bold tracking-[0.14em] uppercase text-stone-400">
                    <span>Typography &amp; Text</span>
                    <span class="px-1.5 py-0.5 rounded bg-white/5 text-[9px]">TEXT</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_text')" onclick="addCustomSection('custom_text')" data-widget="editorial text paragraph copy"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-sky-500/15 text-sky-400 mx-auto grid place-items-center font-serif font-bold text-xs">T</span>
                        <div class="text-[11px] font-semibold text-white">Editorial Text</div>
                        <div class="text-[9px] text-stone-400">Drag to Canvas</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_heading')" onclick="addCustomSection('custom_heading')" data-widget="heading title section header"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-indigo-500/15 text-indigo-400 mx-auto grid place-items-center font-serif font-bold text-xs">H</span>
                        <div class="text-[11px] font-semibold text-white">Section Title</div>
                        <div class="text-[9px] text-stone-400">Drag to Canvas</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_quote')" onclick="addCustomSection('custom_quote')" data-widget="quote script founder"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-amber-500/15 text-amber-300 mx-auto grid place-items-center font-serif font-bold text-sm">&ldquo;</span>
                        <div class="text-[11px] font-semibold text-white">Script Quote</div>
                        <div class="text-[9px] text-stone-400">Drag to Canvas</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_faq')" onclick="addCustomSection('custom_faq')" data-widget="faq accordion questions"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-teal-500/15 text-teal-400 mx-auto grid place-items-center text-xs font-bold">?</span>
                        <div class="text-[11px] font-semibold text-white">FAQ Accordion</div>
                        <div class="text-[9px] text-stone-400">Drag to Canvas</div>
                    </button>
                </div>
            </div>

            {{-- Category 2: Media & Visuals --}}
            <div class="widget-group space-y-2">
                <div class="flex items-center justify-between text-[10px] font-bold tracking-[0.14em] uppercase text-stone-400">
                    <span>Media &amp; Visuals</span>
                    <span class="px-1.5 py-0.5 rounded bg-white/5 text-[9px]">MEDIA</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_image')" onclick="addCustomSection('custom_image')" data-widget="single image photo banner"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-emerald-500/15 text-emerald-400 mx-auto grid place-items-center text-xs">&#9635;</span>
                        <div class="text-[11px] font-semibold text-white">Single Image</div>
                        <div class="text-[9px] text-stone-400">Media Library</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_image_text')" onclick="addCustomSection('custom_image_text')" data-widget="image text split photo"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-green-500/15 text-green-400 mx-auto grid place-items-center text-xs">&#9636;</span>
                        <div class="text-[11px] font-semibold text-white">Image + Text</div>
                        <div class="text-[9px] text-stone-400">Media Library</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_video')" onclick="addCustomSection('custom_video')" data-widget="video player youtube vimeo link"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-rose-500/15 text-rose-400 mx-auto grid place-items-center text-xs">&#9654;</span>
                        <div class="text-[11px] font-semibold text-white">Video Link</div>
                        <div class="text-[9px] text-stone-400">YouTube / Vimeo</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_gallery')" onclick="addCustomSection('custom_gallery')" data-widget="gallery grid photos"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-amber-500/15 text-amber-400 mx-auto grid place-items-center text-xs">&#9783;</span>
                        <div class="text-[11px] font-semibold text-white">Image Gallery</div>
                        <div class="text-[9px] text-stone-400">Media Library</div>
                    </button>
                </div>
            </div>

            {{-- Category 3: Academy & Proof --}}
            <div class="widget-group space-y-2">
                <div class="flex items-center justify-between text-[10px] font-bold tracking-[0.14em] uppercase text-stone-400">
                    <span>Academy &amp; Proof</span>
                    <span class="px-1.5 py-0.5 rounded bg-white/5 text-[9px]">RDH</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_features')" onclick="addCustomSection('custom_features')" data-widget="features cards pillars 3 column"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-cyan-500/15 text-cyan-400 mx-auto grid place-items-center text-xs">&#9782;</span>
                        <div class="text-[11px] font-semibold text-white">Feature Cards</div>
                        <div class="text-[9px] text-stone-400">3-Column Grid</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_stats')" onclick="addCustomSection('custom_stats')" data-widget="stats counters numbers"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-yellow-500/15 text-yellow-400 mx-auto grid place-items-center text-xs font-bold">#</span>
                        <div class="text-[11px] font-semibold text-white">Stats Bar</div>
                        <div class="text-[9px] text-stone-400">4 Counters</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_testimonial')" onclick="addCustomSection('custom_testimonial')" data-widget="testimonial review student story"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-pink-500/15 text-pink-400 mx-auto grid place-items-center text-xs">&#9733;</span>
                        <div class="text-[11px] font-semibold text-white">Testimonial</div>
                        <div class="text-[9px] text-stone-400">Student Review</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_cta')" onclick="addCustomSection('custom_cta')" data-widget="cta banner call to action"
                            class="widget-btn p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-purple-500/15 text-purple-400 mx-auto grid place-items-center text-xs">&#9889;</span>
                        <div class="text-[11px] font-semibold text-white">CTA Banner</div>
                        <div class="text-[9px] text-stone-400">Drag to Canvas</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_floating_guide')" onclick="addCustomSection('custom_floating_guide')" data-widget="floating popup toast notification video guide scroll"
                            class="widget-btn col-span-2 p-2.5 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 flex items-center justify-center gap-2.5 transition cursor-grab active:cursor-grabbing">
                        <span class="w-7 h-7 rounded-lg bg-amber-500/15 text-[#DCC38B] grid place-items-center text-xs shrink-0">&#9654;</span>
                        <div class="text-left">
                            <div class="text-[11px] font-semibold text-white">Floating Guide Popup</div>
                            <div class="text-[9px] text-stone-400">Corner Toast &middot; Smooth Scroll / Link</div>
                        </div>
                    </button>
                </div>
            </div>

            {{-- Category 4: Layout & Actions --}}
            <div class="widget-group space-y-2">
                <div class="flex items-center justify-between text-[10px] font-bold tracking-[0.14em] uppercase text-stone-400">
                    <span>Layout &amp; Actions</span>
                    <span class="px-1.5 py-0.5 rounded bg-white/5 text-[9px]">LAYOUT</span>
                </div>
                <div class="grid grid-cols-3 gap-1.5">
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_button')" onclick="addCustomSection('custom_button')" data-widget="button action link"
                            class="widget-btn p-2 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-6 h-6 rounded bg-amber-500/15 text-amber-300 mx-auto grid place-items-center text-[10px]">BTN</span>
                        <div class="text-[10px] font-semibold text-white">Button</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_spacer')" onclick="addCustomSection('custom_spacer')" data-widget="spacer gap padding"
                            class="widget-btn p-2 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-6 h-6 rounded bg-white/10 text-stone-300 mx-auto grid place-items-center text-[10px]">&#8597;</span>
                        <div class="text-[10px] font-semibold text-white">Spacer</div>
                    </button>
                    <button type="button" draggable="true" ondragstart="onDragNewWidget(event, 'custom_divider')" onclick="addCustomSection('custom_divider')" data-widget="divider hairline gold"
                            class="widget-btn p-2 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1 transition cursor-grab active:cursor-grabbing">
                        <span class="w-6 h-6 rounded bg-white/10 text-stone-300 mx-auto grid place-items-center text-[10px]">&mdash;</span>
                        <div class="text-[10px] font-semibold text-white">Divider</div>
                    </button>
                </div>
            </div>
        </div>

        {{-- Sections Navigator Tab (Drag & Drop Reorderable) --}}
        <div id="lpanel-sections" class="flex-1 overflow-y-auto studio-scroll p-3 space-y-1.5"
             ondragover="event.preventDefault()" ondrop="onDropSectionEnd(event)"></div>

        {{-- History Tab --}}
        <div id="lpanel-history" class="hidden flex-1 overflow-y-auto studio-scroll p-3 space-y-2">
            <div class="flex items-center justify-between text-xs text-stone-400 pb-2 border-b border-white/10">
                <span>Session History</span>
                <button type="button" onclick="undoHistory()" class="px-2.5 py-1 rounded bg-white/5 hover:bg-white/10 text-[#DCC38B] text-[11px] cursor-pointer">Undo</button>
            </div>
            <div id="history-list" class="space-y-1.5 text-xs"></div>
        </div>
    </aside>

    {{-- CENTER PANE: Live Preview Canvas + Dropzone --}}
    <main class="flex-1 bg-[#0b0e14] p-4 sm:p-6 overflow-hidden flex flex-col items-center relative"
          id="canvas-drop-area"
          ondragover="onCanvasDragOver(event)"
          ondragleave="onCanvasDragLeave(event)"
          ondrop="onCanvasDrop(event)">

        {{-- Drag-and-Drop Overlay --}}
        <div id="canvas-drop-overlay" class="hidden absolute inset-4 rounded-2xl border-2 border-dashed border-[#DCC38B] bg-[#2B2118]/80 backdrop-blur-xs z-30 flex flex-col items-center justify-center pointer-events-none">
            <div class="px-5 py-2.5 rounded-full bg-[#A8844A] text-white text-xs font-semibold tracking-[0.14em] uppercase shadow-xl">
                Drop Element Here to Add to Page
            </div>
        </div>

        {{-- Floating Active Section Bar --}}
        <div id="canvas-floating-bar" class="mb-3 px-3 py-1.5 rounded-full bg-[#1a1f2e] border border-[#DCC38B]/40 shadow-lg flex items-center gap-2 text-xs z-10">
            <span id="canvas-active-badge" class="font-bold uppercase tracking-wider text-[10px] text-[#DCC38B] px-2">NO SECTION</span>
            <span class="h-3.5 w-px bg-white/15"></span>
            <button type="button" onclick="moveSection(activeIndex, -1)" title="Move Up" class="px-1.5 py-0.5 rounded hover:bg-white/10 text-stone-300 cursor-pointer">&uarr;</button>
            <button type="button" onclick="moveSection(activeIndex, 1)" title="Move Down" class="px-1.5 py-0.5 rounded hover:bg-white/10 text-stone-300 cursor-pointer">&darr;</button>
            <button type="button" onclick="toggleSection(activeIndex)" title="Toggle Visibility" class="px-1.5 py-0.5 rounded hover:bg-white/10 text-stone-300 cursor-pointer">&#128065;</button>
            <button type="button" onclick="duplicateSection(activeIndex)" title="Duplicate" class="px-1.5 py-0.5 rounded hover:bg-white/10 text-stone-300 cursor-pointer">&#10064;</button>
            <button type="button" onclick="removeSection(activeIndex)" title="Delete Section" class="px-1.5 py-0.5 rounded hover:bg-rose-500/20 text-rose-400 cursor-pointer">&#128465;</button>
            <span class="h-3.5 w-px bg-white/15"></span>
            <span id="preview-sync-badge" class="text-[10px] text-emerald-400 px-1.5">Live</span>
        </div>

        <div class="flex-1 w-full flex justify-center min-h-0">
            <iframe id="preview-frame"
                    src="{{ $liveUrl }}"
                    class="w-full h-full bg-white rounded-xl border border-white/15 shadow-2xl transition-all duration-300"></iframe>
        </div>
    </main>

    {{-- RIGHT PANE: Active Section Inspector --}}
    <aside class="w-80 xl:w-96 shrink-0 bg-[#131722] border-l border-white/10 flex flex-col min-h-0">
        <div class="px-4 py-3 border-b border-white/10 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2 min-w-0">
                <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
                <span id="inspector-title" class="text-xs font-bold uppercase tracking-wider text-white truncate">Select a Section</span>
            </div>
            <span class="px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-400 text-[10px] font-semibold shrink-0">Active Section</span>
        </div>

        <div class="grid grid-cols-3 border-b border-white/10 text-xs font-medium">
            <button type="button" onclick="setRightTab('content')" id="rtab-content"
                    class="py-2.5 text-center border-b-2 border-[#DCC38B] text-white cursor-pointer">Content</button>
            <button type="button" onclick="setRightTab('style')" id="rtab-style"
                    class="py-2.5 text-center border-b-2 border-transparent text-stone-400 hover:text-white cursor-pointer">Style</button>
            <button type="button" onclick="setRightTab('advanced')" id="rtab-advanced"
                    class="py-2.5 text-center border-b-2 border-transparent text-stone-400 hover:text-white cursor-pointer">Advanced</button>
        </div>

        <div id="inspector-body" class="flex-1 overflow-y-auto studio-scroll p-4 space-y-3.5"></div>
    </aside>
</div>

{{-- MEDIA LIBRARY MODAL --}}
<div id="media-modal" class="hidden fixed inset-0 z-50 bg-black/75 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="w-full max-w-4xl bg-[#131722] border border-[#DCC38B]/40 rounded-2xl shadow-2xl overflow-hidden flex flex-col max-h-[86vh]">
        <div class="px-5 py-4 border-b border-white/10 flex flex-wrap items-center justify-between gap-3 bg-[#11151e]">
            <div>
                <h3 class="font-serif text-xl font-semibold text-white">RDH Media Library</h3>
                <p class="text-[11px] text-stone-400">Select an existing image or upload a new one directly to your Media Library.</p>
            </div>
            <div class="flex items-center gap-2.5">
                <label class="px-4 py-2 rounded-lg bg-[#A8844A] hover:bg-[#b89254] text-white text-xs font-semibold cursor-pointer transition">
                    + Upload Image
                    <input type="file" accept="image/*" class="hidden" onchange="uploadToMediaLibrary(this)">
                </label>
                <button type="button" onclick="closeMediaModal()" class="w-8 h-8 rounded-lg bg-white/5 hover:bg-white/10 text-stone-300 text-lg cursor-pointer">&times;</button>
            </div>
        </div>
        <div id="media-upload-status" class="hidden px-5 py-2 bg-[#A8844A]/20 text-[#DCC38B] text-xs font-medium"></div>
        <div id="media-modal-grid" class="flex-1 overflow-y-auto studio-scroll p-5 grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-3"></div>
    </div>
</div>

<script>
const initialSections = @json($sections);
const uploadUrl = @json(route('admin.landing-builder.upload'));
const csrfToken = @json(csrf_token());
let mediaLibrary = @json($mediaPayload);

let sections = JSON.parse(JSON.stringify(initialSections));
let activeIndex = sections.length > 0 ? 0 : -1;
let rightTab = 'content';
let historyStack = [];
let dragPayload = null;
let mediaTarget = null;

function esc(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function pushHistory(actionLabel) {
    historyStack.unshift({ label: actionLabel, snapshot: JSON.stringify(sections), time: new Date().toLocaleTimeString() });
    if (historyStack.length > 25) historyStack.pop();
    markUnsaved();
    renderHistory();
}

function undoHistory() {
    if (historyStack.length === 0) return;
    const prev = historyStack.shift();
    sections = JSON.parse(prev.snapshot);
    if (activeIndex >= sections.length) activeIndex = sections.length - 1;
    renderAll();
}

function markUnsaved() {
    const el = document.getElementById('save-status');
    if (el) {
        el.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span> Unsaved changes';
        el.className = 'hidden lg:inline-flex items-center gap-1.5 text-[11px] text-amber-400 font-medium';
    }
}

function setPreviewMode(mode) {
    const frame = document.getElementById('preview-frame');
    ['desktop', 'tablet', 'mobile'].forEach(m => {
        const b = document.getElementById('btn-' + m);
        b.className = m === mode
            ? 'px-3 py-1 rounded-md text-xs font-medium transition cursor-pointer bg-[#A8844A] text-white'
            : 'px-3 py-1 rounded-md text-xs font-medium transition cursor-pointer text-stone-400 hover:text-white';
    });
    if (mode === 'mobile') frame.style.width = '390px';
    else if (mode === 'tablet') frame.style.width = '768px';
    else frame.style.width = '100%';
}

function setLeftTab(tab) {
    ['elements', 'sections', 'history'].forEach(t => {
        document.getElementById('lpanel-' + t).classList.toggle('hidden', t !== tab);
        document.getElementById('ltab-' + t).className = t === tab
            ? 'py-3 text-center border-b-2 border-[#DCC38B] text-white cursor-pointer'
            : 'py-3 text-center border-b-2 border-transparent text-stone-400 hover:text-white cursor-pointer';
    });
}

function setRightTab(tab) {
    rightTab = tab;
    ['content', 'style', 'advanced'].forEach(t => {
        document.getElementById('rtab-' + t).className = t === tab
            ? 'py-2.5 text-center border-b-2 border-[#DCC38B] text-white cursor-pointer'
            : 'py-2.5 text-center border-b-2 border-transparent text-stone-400 hover:text-white cursor-pointer';
    });
    renderInspector();
}

function filterWidgets(q) {
    const term = q.trim().toLowerCase();
    document.querySelectorAll('.widget-btn').forEach(btn => {
        const hay = (btn.dataset.widget || '') + ' ' + btn.textContent.toLowerCase();
        btn.classList.toggle('hidden', term !== '' && !hay.includes(term));
    });
}

function selectSection(idx, scrollPreview = true) {
    activeIndex = idx;
    renderSectionsNav();
    renderInspector();
    updateFloatingBar();
    if (scrollPreview && idx >= 0 && idx < sections.length) {
        const frame = document.getElementById('preview-frame');
        try {
            const doc = frame?.contentDocument;
            const sid = sections[idx].id;
            const target = sid && doc ? doc.querySelector(`[data-section-id="${CSS.escape(sid)}"]`) : null;
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
                highlightPreviewSection(doc, sid);
            }
        } catch (e) {}
    }
}

function highlightPreviewSection(doc, activeId) {
    if (!doc) return;
    doc.querySelectorAll('[data-section-id]').forEach(el => {
        el.style.outline = (activeId && el.dataset.sectionId === activeId) ? '2px dashed #DCC38B' : '';
        el.style.outlineOffset = (activeId && el.dataset.sectionId === activeId) ? '-4px' : '';
    });
}

function wirePreviewClickToSelect() {
    const frame = document.getElementById('preview-frame');
    if (!frame) return;
    try {
        const doc = frame.contentDocument;
        if (!doc || doc.__rdhBuilderWired) return;
        doc.__rdhBuilderWired = true;
        doc.querySelectorAll('[data-section-id]').forEach(el => {
            el.style.cursor = 'pointer';
        });
        doc.addEventListener('click', (e) => {
            const anchor = e.target.closest('a');
            if (anchor) e.preventDefault();
            const secEl = e.target.closest('[data-section-id]');
            if (!secEl) return;
            const sid = secEl.dataset.sectionId;
            const foundIdx = sections.findIndex(s => s.id === sid);
            if (foundIdx !== -1) {
                selectSection(foundIdx, false);
                highlightPreviewSection(doc, sid);
            }
        }, true);
        if (activeIndex >= 0 && sections[activeIndex]) {
            highlightPreviewSection(doc, sections[activeIndex].id);
        }
    } catch (e) {}
}

function buildSectionTemplate(type) {
    const uid = type + '_' + Date.now();
    const templates = {
        custom_text: { id: uid, type: 'custom_text', label: 'Editorial Text Block', enabled: true, eyebrow: 'RDH Academy', heading: 'New Section Heading', body: 'Write your editorial content here.', cta_text: 'Learn More', cta_url: '/courses', bg_style: 'ivory' },
        custom_heading: { id: uid, type: 'custom_heading', label: 'Section Title', enabled: true, eyebrow: 'Featured', heading: 'Crafted Beauty Education', subtitle: 'Industry-focused beauty training in Dhaka.', bg_style: 'ivory' },
        custom_quote: { id: uid, type: 'custom_quote', label: 'Script Quote', enabled: true, quote: '“Where talent becomes a timeless craft.”', author: 'Umma Habiba', role: 'Founder, RDH Academy', bg_style: 'marble' },
        custom_faq: { id: uid, type: 'custom_faq', label: 'FAQ Accordion', enabled: true, heading: 'Frequently Asked Questions', items: ['How do I enroll? | Choose any course and click Enroll to complete checkout.', 'Do I get a certificate? | Yes, every graduate receives a verifiable RDH certificate.'], bg_style: 'champagne' },
        custom_image: { id: uid, type: 'custom_image', label: 'Single Image', enabled: true, image: '/images/hero-salon.jpg', caption: 'RDH Academy Studio — Mirpur-6, Dhaka', frame_style: 'rounded', bg_style: 'ivory' },
        custom_image_text: { id: uid, type: 'custom_image_text', label: 'Image & Text Split', enabled: true, eyebrow: 'Featured', heading: 'Studio Excellence', body: 'Describe your program, studio facility, or story here.', image: '/images/hero-salon.jpg', image_position: 'left', cta_text: 'Explore Courses', cta_url: '/courses', bg_style: 'marble' },
        custom_video: { id: uid, type: 'custom_video', label: 'Video Link Showcase', enabled: true, eyebrow: 'Watch', heading: 'Inside RDH Academy', subtitle: 'Paste a YouTube, Vimeo, or MP4 video link below.', video_url: '', aspect: '16:9', bg_style: 'champagne' },
        custom_gallery: { id: uid, type: 'custom_gallery', label: 'Image Gallery', enabled: true, heading: 'Studio Gallery', subtitle: 'Moments from our Mirpur-6 campus.', columns: '3', images: ['/images/learn-offline.jpg', '/images/learn-live.jpg', '/images/learn-recorded.jpg'], bg_style: 'ivory' },
        custom_features: { id: uid, type: 'custom_features', label: 'Feature Cards (3 Columns)', enabled: true, heading: 'Why Choose RDH Academy', f1_title: '80% Practical', f1_body: 'Hands-on training with real salon tools.', f2_title: 'Expert Mentorship', f2_body: 'Learn directly from Umma Habiba & faculty.', f3_title: 'Verified Certificate', f3_body: 'Online verifiable graduate credential.', bg_style: 'ivory' },
        custom_stats: { id: uid, type: 'custom_stats', label: 'Stats Counter Bar', enabled: true, s1_value: '10,000+', s1_label: 'Salon Clients', s2_value: '5,000+', s2_label: 'Graduates', s3_value: '80%', s3_label: 'Practical', s4_value: '17+', s4_label: 'Courses', bg_style: 'espresso' },
        custom_testimonial: { id: uid, type: 'custom_testimonial', label: 'Student Testimonial', enabled: true, quote: 'RDH Academy gave me the confidence to launch my own bridal studio.', student_name: 'Maliha Chowdhury', course_title: 'Professional Beautification', bg_style: 'marble' },
        custom_cta: { id: uid, type: 'custom_cta', label: 'CTA Banner', enabled: true, heading: 'Ready to begin your journey?', subtitle: 'Book a free career counseling session or browse our courses.', cta_text: 'Book Free Session', cta_url: '/free-session', bg_style: 'espresso' },
        custom_floating_guide: { id: uid, type: 'custom_floating_guide', label: 'Floating Guide Popup', enabled: true, heading: 'কোর্স কিনবেন কীভাবে?', body: 'কীভাবে কোর্স কিনবেন এবং Student Portal-এর মাধ্যমে ক্লাস করবেন, তা জানতে আমাদের ভিডিও গাইডটি দেখুন।', cta_text: 'ভিডিও গাইড দেখুন ↓', cta_url: '#course-guide-video', delay_ms: '2000', position: 'bottom-right', bg_style: 'ivory' },
        custom_button: { id: uid, type: 'custom_button', label: 'Action Button', enabled: true, cta_text: 'Browse Courses', cta_url: '/courses', align: 'center', variant: 'gold', bg_style: 'ivory' },
        custom_spacer: { id: uid, type: 'custom_spacer', label: 'Spacer', enabled: true, size: 'md', bg_style: 'ivory' },
        custom_divider: { id: uid, type: 'custom_divider', label: 'Gold Divider', enabled: true, bg_style: 'ivory' },
    };
    return templates[type];
}

function addCustomSection(type, insertAt = null) {
    const sec = buildSectionTemplate(type);
    if (!sec) return;
    pushHistory('Added ' + sec.label);
    if (insertAt !== null && insertAt >= 0 && insertAt <= sections.length) {
        sections.splice(insertAt, 0, sec);
        activeIndex = insertAt;
    } else {
        sections.push(sec);
        activeIndex = sections.length - 1;
        pendingScrollToBottom = true;
    }
    renderAll();
}

/* Drag & Drop Handlers */
function setIframePointerEvents(enabled) {
    const frame = document.getElementById('preview-frame');
    if (frame) frame.classList.toggle('pointer-events-none', !enabled);
}

function onDragNewWidget(e, type) {
    dragPayload = { kind: 'new', type: type };
    e.dataTransfer.effectAllowed = 'copy';
    e.dataTransfer.setData('text/plain', type);
    setIframePointerEvents(false);
    document.getElementById('canvas-drop-overlay').classList.remove('hidden');
}

function onDragSection(e, idx) {
    dragPayload = { kind: 'move', index: idx };
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', String(idx));
    setIframePointerEvents(false);
}

document.addEventListener('dragend', () => {
    dragPayload = null;
    setIframePointerEvents(true);
    const ov = document.getElementById('canvas-drop-overlay');
    if (ov) ov.classList.add('hidden');
});

function onCanvasDragOver(e) {
    if (!dragPayload) return;
    e.preventDefault();
    e.dataTransfer.dropEffect = dragPayload.kind === 'new' ? 'copy' : 'move';
    document.getElementById('canvas-drop-overlay').classList.remove('hidden');
}

function onCanvasDragLeave(e) {
    if (e.target.id === 'canvas-drop-area' && !dragPayload) {
        document.getElementById('canvas-drop-overlay').classList.add('hidden');
    }
}

function onCanvasDrop(e) {
    e.preventDefault();
    setIframePointerEvents(true);
    document.getElementById('canvas-drop-overlay').classList.add('hidden');
    if (dragPayload && dragPayload.kind === 'new') {
        addCustomSection(dragPayload.type);
    }
    dragPayload = null;
}

function onDropSectionItem(e, targetIdx) {
    e.preventDefault();
    e.stopPropagation();
    e.currentTarget.classList.remove('drag-over-ring');
    if (!dragPayload) return;

    if (dragPayload.kind === 'new') {
        addCustomSection(dragPayload.type, targetIdx);
    } else if (dragPayload.kind === 'move' && dragPayload.index !== targetIdx) {
        const from = dragPayload.index;
        pushHistory('Reordered ' + (sections[from].label || sections[from].type));
        const [moved] = sections.splice(from, 1);
        sections.splice(targetIdx, 0, moved);
        activeIndex = targetIdx;
        renderAll();
    }
    dragPayload = null;
}

function onDropSectionEnd(e) {
    e.preventDefault();
    if (!dragPayload) return;
    if (dragPayload.kind === 'new') {
        addCustomSection(dragPayload.type);
    }
    dragPayload = null;
}

function moveSection(idx, dir) {
    if (idx < 0 || idx >= sections.length) return;
    const target = idx + dir;
    if (target < 0 || target >= sections.length) return;
    pushHistory('Moved ' + (sections[idx].label || sections[idx].type));
    const tmp = sections[idx];
    sections[idx] = sections[target];
    sections[target] = tmp;
    activeIndex = target;
    renderAll();
}

function duplicateSection(idx) {
    if (idx < 0 || idx >= sections.length) return;
    pushHistory('Duplicated ' + (sections[idx].label || sections[idx].type));
    const copy = JSON.parse(JSON.stringify(sections[idx]));
    copy.id = (copy.type || 'sec') + '_' + Date.now();
    copy.label = (copy.label || copy.type) + ' (Copy)';
    sections.splice(idx + 1, 0, copy);
    activeIndex = idx + 1;
    renderAll();
}

function removeSection(idx) {
    if (idx < 0 || idx >= sections.length) return;
    pushHistory('Removed ' + (sections[idx].label || sections[idx].type));
    sections.splice(idx, 1);
    if (activeIndex >= sections.length) activeIndex = sections.length - 1;
    renderAll();
}

function toggleSection(idx) {
    if (idx < 0 || idx >= sections.length) return;
    pushHistory((sections[idx].enabled ? 'Hid ' : 'Showed ') + (sections[idx].label || sections[idx].type));
    sections[idx].enabled = !sections[idx].enabled;
    renderAll();
}

function updateField(idx, key, value) {
    sections[idx][key] = value;
    markUnsaved();
    syncJson();
    scheduleLivePreview();
}

function updateLines(idx, key, value) {
    sections[idx][key] = value.split('\n').map(s => s.trim()).filter(Boolean);
    markUnsaved();
    syncJson();
    scheduleLivePreview();
}

function syncJson() {
    document.getElementById('sections_json').value = JSON.stringify(sections);
}

let previewTimer = null;
let previewAbort = null;
let pendingScrollToBottom = false;

function scheduleLivePreview() {
    const badge = document.getElementById('preview-sync-badge');
    if (badge) {
        badge.textContent = 'Updating...';
        badge.className = 'text-[10px] text-[#DCC38B] px-1.5';
    }
    clearTimeout(previewTimer);
    previewTimer = setTimeout(refreshLivePreview, 250);
}

async function refreshLivePreview() {
    const frame = document.getElementById('preview-frame');
    const badge = document.getElementById('preview-sync-badge');
    if (!frame) return;

    let prevScrollY = 0;
    try {
        prevScrollY = frame.contentWindow ? frame.contentWindow.scrollY : 0;
    } catch (e) {}

    if (previewAbort) previewAbort.abort();
    previewAbort = new AbortController();

    try {
        const res = await fetch(@json(route('admin.landing-builder.preview')), {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'text/html',
                'X-CSRF-TOKEN': @json(csrf_token()),
            },
            body: JSON.stringify({
                page: @json($activePage),
                sections_json: JSON.stringify(sections),
            }),
            signal: previewAbort.signal,
        });
        if (!res.ok) throw new Error('Preview failed');
        const html = await res.text();
        const scrollBottom = pendingScrollToBottom;
        pendingScrollToBottom = false;

        frame.onload = () => {
            wirePreviewClickToSelect();
            try {
                if (scrollBottom) {
                    const docH = frame.contentDocument?.body?.scrollHeight || 0;
                    frame.contentWindow.scrollTo({ top: docH, behavior: 'smooth' });
                } else if (prevScrollY > 0) {
                    frame.contentWindow.scrollTo(0, prevScrollY);
                }
            } catch (e) {}
        };
        frame.srcdoc = html;

        if (badge) {
            badge.textContent = 'Live';
            badge.className = 'text-[10px] text-emerald-400 px-1.5';
        }
    } catch (err) {
        if (err.name === 'AbortError') return;
        if (badge) {
            badge.textContent = 'Preview error';
            badge.className = 'text-[10px] text-rose-400 px-1.5';
        }
    }
}

/* Media Library Modal */
function openMediaModal(idx, key, isArray = false) {
    mediaTarget = { idx, key, isArray };
    renderMediaGrid();
    document.getElementById('media-modal').classList.remove('hidden');
}

function closeMediaModal() {
    document.getElementById('media-modal').classList.add('hidden');
    mediaTarget = null;
}

function selectMediaItem(url) {
    if (!mediaTarget) return;
    const { idx, key, isArray } = mediaTarget;
    pushHistory('Selected image from Media Library');
    if (isArray) {
        const arr = Array.isArray(sections[idx][key]) ? sections[idx][key] : [];
        arr.push(url);
        sections[idx][key] = arr;
    } else {
        sections[idx][key] = url;
    }
    closeMediaModal();
    renderAll();
}

function renderMediaGrid() {
    const grid = document.getElementById('media-modal-grid');
    if (!mediaLibrary || mediaLibrary.length === 0) {
        grid.innerHTML = '<div class="col-span-full text-center text-xs text-stone-400 py-10">No images in Media Library yet. Click <strong>+ Upload Image</strong> above.</div>';
        return;
    }
    grid.innerHTML = mediaLibrary.map(m => `
        <button type="button" onclick="selectMediaItem('${esc(m.url)}')"
                class="group rounded-xl bg-[#1a1f2e] border border-white/10 hover:border-[#DCC38B] overflow-hidden text-left transition cursor-pointer">
            <div class="aspect-square bg-black/40 overflow-hidden">
                <img src="${esc(m.url)}" alt="${esc(m.title)}" class="w-full h-full object-cover group-hover:scale-105 transition">
            </div>
            <div class="p-2 text-[10px] text-stone-300 truncate">${esc(m.title || 'Image')}</div>
        </button>`).join('');
}

async function uploadToMediaLibrary(inputEl) {
    const file = inputEl.files && inputEl.files[0];
    if (!file) return;
    const statusEl = document.getElementById('media-upload-status');
    statusEl.textContent = 'Uploading image to Media Library...';
    statusEl.classList.remove('hidden');

    const fd = new FormData();
    fd.append('file', file);
    fd.append('_token', csrfToken);

    try {
        const res = await fetch(uploadUrl, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (!res.ok || !json.url) {
            statusEl.textContent = 'Upload failed. Please check image format/size.';
            return;
        }
        mediaLibrary.unshift({ id: json.id, title: json.title || json.name, url: json.url });
        statusEl.textContent = 'Uploaded to Media Library! Click any image to insert.';
        renderMediaGrid();
    } catch (e) {
        statusEl.textContent = 'Upload error.';
    }
}

function fieldInput(idx, key, label, type = 'text') {
    const val = esc(sections[idx][key] || '');
    if (type === 'textarea') {
        return `<div><label class="block text-[11px] text-stone-400 mb-1">${label}</label>
            <textarea rows="3" oninput="updateField(${idx}, '${key}', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white focus:border-[#DCC38B] focus:outline-none">${val}</textarea></div>`;
    }
    return `<div><label class="block text-[11px] text-stone-400 mb-1">${label}</label>
        <input type="${type}" value="${val}" oninput="updateField(${idx}, '${key}', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white focus:border-[#DCC38B] focus:outline-none"></div>`;
}

function mediaInput(idx, key, label) {
    const val = esc(sections[idx][key] || '');
    return `<div>
        <label class="block text-[11px] text-stone-400 mb-1">${label}</label>
        <div class="flex gap-1.5">
            <input type="text" value="${val}" placeholder="/images/... or /storage/..."
                   oninput="updateField(${idx}, '${key}', this.value)"
                   class="flex-1 rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white focus:border-[#DCC38B] focus:outline-none">
            <button type="button" onclick="openMediaModal(${idx}, '${key}', false)"
                    class="px-2.5 py-2 rounded-lg bg-[#A8844A]/20 border border-[#DCC38B]/40 text-[#DCC38B] text-[11px] font-semibold cursor-pointer hover:bg-[#A8844A]/30 shrink-0">
                Media Library
            </button>
        </div>
    </div>`;
}

function linesInput(idx, key, label) {
    const val = esc((sections[idx][key] || []).join('\n'));
    return `<div><label class="block text-[11px] text-stone-400 mb-1">${label} (one per line)</label>
        <textarea rows="3" oninput="updateLines(${idx}, '${key}', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white focus:border-[#DCC38B] focus:outline-none">${val}</textarea></div>`;
}

function renderContentFields(idx, sec) {
    const t = sec.type;
    if (t === 'home_hero') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow Label'),
            fieldInput(idx, 'heading', 'Main Title'),
            fieldInput(idx, 'subtitle', 'Italic Subtitle'),
            fieldInput(idx, 'tagline', 'Uppercase Tagline'),
            mediaInput(idx, 'image', 'Hero Background Image'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'primary_cta_text', 'Primary Button')}${fieldInput(idx, 'primary_cta_url', 'Primary URL')}</div>`,
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'secondary_cta_text', 'Secondary Button')}${fieldInput(idx, 'secondary_cta_url', 'Secondary URL')}</div>`,
        ].join('');
    }
    if (t === 'home_trust_cards') {
        return [1, 2, 3, 4].map(n => `
            <div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 space-y-2">
                <div class="text-[10px] font-bold text-[#DCC38B] uppercase">Highlight Card ${n}</div>
                <div class="grid grid-cols-2 gap-2">${fieldInput(idx, `card${n}_value`, 'Value')}${fieldInput(idx, `card${n}_label`, 'Label')}</div>
                ${fieldInput(idx, `card${n}_sub`, 'Subtitle')}
            </div>`).join('');
    }
    if (t === 'home_courses') return [fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle', 'textarea'), fieldInput(idx, 'cta_text', 'Bottom Button Text')].join('');
    if (t === 'home_arches') return [fieldInput(idx, 'heading', 'Section Heading'), mediaInput(idx, 'recorded_image', 'Recorded Arch Photo'), mediaInput(idx, 'offline_image', 'Offline (Center) Arch Photo'), mediaInput(idx, 'live_image', 'Live Online Arch Photo')].join('');
    if (t === 'home_split_banners') {
        return [
            fieldInput(idx, 'left_heading', 'Left Banner Heading'),
            fieldInput(idx, 'left_text', 'Left Banner Text', 'textarea'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'left_cta', 'Left CTA')}${fieldInput(idx, 'left_url', 'Left URL')}</div>`,
            fieldInput(idx, 'right_heading', 'Right Banner Heading'),
            fieldInput(idx, 'right_text', 'Right Banner Text', 'textarea'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'right_cta', 'Right CTA')}${fieldInput(idx, 'right_url', 'Right URL')}</div>`,
        ].join('');
    }
    if (t === 'home_founder') return [fieldInput(idx, 'eyebrow', 'Eyebrow Label'), fieldInput(idx, 'name', 'Founder Name'), fieldInput(idx, 'quote', 'Script Quote'), fieldInput(idx, 'seal_text', 'Award Seal Text'), mediaInput(idx, 'image', 'Founder Portrait'), linesInput(idx, 'bullets', 'Highlights'), fieldInput(idx, 'cta_text', 'Button Text')].join('');
    if (t === 'home_stories') return fieldInput(idx, 'heading', 'Section Heading');
    if (t === 'home_faq_contact') return [fieldInput(idx, 'faq_heading', 'FAQ Heading'), fieldInput(idx, 'card_heading', 'Admissions Card Heading'), fieldInput(idx, 'card_subtitle', 'Admissions Card Subtitle', 'textarea')].join('');
    if (t === 'about_hero') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Main Heading', 'textarea'),
            fieldInput(idx, 'body', 'Description', 'textarea'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'primary_cta_text', 'Primary Button')}${fieldInput(idx, 'primary_cta_url', 'Primary URL')}</div>`,
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'secondary_cta_text', 'Secondary Button')}${fieldInput(idx, 'secondary_cta_url', 'Secondary URL')}</div>`,
            mediaInput(idx, 'image', 'Hero Image'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'badge_title', 'Badge Title')}${fieldInput(idx, 'badge_subtitle', 'Badge Subtitle')}</div>`,
        ].join('');
    }
    if (t === 'about_stats') {
        return [1, 2, 3, 4].map(n => `
            <div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 space-y-2">
                <div class="text-[10px] font-bold text-[#DCC38B] uppercase">Statistic ${n}</div>
                <div class="grid grid-cols-2 gap-2">${fieldInput(idx, `s${n}_value`, 'Number / Value')}${fieldInput(idx, `s${n}_label`, 'Label')}</div>
                ${fieldInput(idx, `s${n}_sub`, 'Subtitle')}
            </div>`).join('');
    }
    if (t === 'about_story') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            mediaInput(idx, 'image', 'Story Image'),
            linesInput(idx, 'paragraphs', 'Story Paragraphs (One paragraph per line)'),
        ].join('');
    }
    if (t === 'about_pillars') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Section Heading'),
            `<div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 space-y-2"><div class="text-[10px] font-bold text-[#DCC38B] uppercase">Mission</div>${fieldInput(idx, 'mission_title', 'Title')}${fieldInput(idx, 'mission_body', 'Statement', 'textarea')}</div>`,
            `<div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 space-y-2"><div class="text-[10px] font-bold text-[#DCC38B] uppercase">Vision</div>${fieldInput(idx, 'vision_title', 'Title')}${fieldInput(idx, 'vision_body', 'Statement', 'textarea')}</div>`,
            `<div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 space-y-2"><div class="text-[10px] font-bold text-[#DCC38B] uppercase">Values</div>${fieldInput(idx, 'values_title', 'Title')}${linesInput(idx, 'values', 'Core Values (One per line)')}</div>`,
        ].join('');
    }
    if (t === 'about_why') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            linesInput(idx, 'items', 'Features (Format: Title | Description)'),
        ].join('');
    }
    if (t === 'about_faculty') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'name', 'Founder Name'),
            fieldInput(idx, 'designation', 'Designation'),
            fieldInput(idx, 'badge', 'Badge Text'),
            mediaInput(idx, 'image', 'Founder Portrait'),
            linesInput(idx, 'bio_paragraphs', 'Biography Paragraphs (One per line)'),
            fieldInput(idx, 'quote', 'Personal Quote', 'textarea'),
            fieldInput(idx, 'achievements_heading', 'Achievements Heading'),
            linesInput(idx, 'achievements', 'Achievements (One per line)'),
        ].join('');
    }
    if (t === 'about_philosophy') {
        return [
            fieldInput(idx, 'badge', 'Highlight Badge'),
            fieldInput(idx, 'heading', 'Heading'),
            fieldInput(idx, 'subtitle', 'Subtitle', 'textarea'),
            linesInput(idx, 'stages', 'Stages (Format: Title | Description)'),
        ].join('');
    }
    if (t === 'about_programs') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            linesInput(idx, 'items', 'Programs (Format: Title | Keyword | ImageURL)'),
        ].join('');
    }
    if (t === 'about_learning') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            ...[1, 2, 3].map(n => `
                <div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 space-y-2">
                    <div class="text-[10px] font-bold text-[#DCC38B] uppercase">Format Card ${n}</div>
                    <div class="grid grid-cols-2 gap-2">${fieldInput(idx, `f${n}_badge`, 'Badge')}${fieldInput(idx, `f${n}_title`, 'Title')}</div>
                    ${fieldInput(idx, `f${n}_desc`, 'Description', 'textarea')}
                    ${mediaInput(idx, `f${n}_image`, 'Card Image')}
                    ${fieldInput(idx, `f${n}_url`, 'Link URL')}
                </div>`),
        ].join('');
    }
    if (t === 'about_careers') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            fieldInput(idx, 'description', 'Description', 'textarea'),
            linesInput(idx, 'items', 'Career Cards (Format: Role Title | Description)'),
        ].join('');
    }
    if (t === 'about_gallery') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            ...[1, 2, 3, 4].map(n => `
                <div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 space-y-2">
                    <div class="text-[10px] font-bold text-[#DCC38B] uppercase">Gallery Tile ${n}</div>
                    ${fieldInput(idx, `img${n}_label`, 'Caption Label')}
                    ${mediaInput(idx, `img${n}`, 'Image')}
                </div>`),
        ].join('');
    }
    if (t === 'about_stories') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
        ].join('');
    }
    if (t === 'about_admissions') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            fieldInput(idx, 'policy_heading', 'Policy Subheading'),
            linesInput(idx, 'bullets', 'Eligibility Bullets (One per line)'),
            fieldInput(idx, 'campus_label', 'Campus Card Title'),
            fieldInput(idx, 'steps_heading', 'Steps Subheading'),
            linesInput(idx, 'steps', 'Admission Steps (Format: Step Title | Description)'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`,
        ].join('');
    }
    if (t === 'about_faq_cta') {
        return [
            fieldInput(idx, 'faq_eyebrow', 'FAQ Eyebrow'),
            fieldInput(idx, 'faq_heading', 'FAQ Heading'),
            linesInput(idx, 'faqs', 'FAQs (Format: Question | Answer)'),
            fieldInput(idx, 'cta_heading', 'Final CTA Heading', 'textarea'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_primary_text', 'Primary Button')}${fieldInput(idx, 'cta_primary_url', 'Primary URL')}</div>`,
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_secondary_text', 'Secondary Button')}${fieldInput(idx, 'cta_secondary_url', 'Secondary URL')}</div>`,
        ].join('');
    }
    if (t === 'page_hero' || t === 'verify_card') return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle', 'textarea')].join('');
    if (t === 'contact_form_section') return fieldInput(idx, 'card_heading', 'Studio Card Heading');
    if (t === 'courses_catalogue' || t === 'blog_grid') return `<div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 text-xs text-stone-400">Dynamic database feed. Reorder in Sections or toggle in Advanced.</div>`;
    if (t === 'hero') return [fieldInput(idx, 'badge', 'Top Badge'), fieldInput(idx, 'heading', 'Hero Headline'), fieldInput(idx, 'subtitle', 'Hero Subtitle', 'textarea'), fieldInput(idx, 'cta_text', 'Hero CTA Button'), fieldInput(idx, 'form_badge', 'Form Badge'), fieldInput(idx, 'form_title', 'Form Heading'), fieldInput(idx, 'form_subtitle', 'Form Subtitle', 'textarea'), fieldInput(idx, 'submit_text', 'Submit Button Text')].join('');
    if (t === 'founder_intro') return [fieldInput(idx, 'section_heading', 'Section Heading'), fieldInput(idx, 'name', 'Instructor Name'), fieldInput(idx, 'role', 'Role / Subtitle'), fieldInput(idx, 'bio', 'Intro Bio', 'textarea'), linesInput(idx, 'bullets', 'Highlight Bullets'), fieldInput(idx, 'quote', 'Featured Quote', 'textarea'), fieldInput(idx, 'closing_1', 'Closing Paragraph 1', 'textarea'), fieldInput(idx, 'closing_2', 'Closing Paragraph 2', 'textarea'), mediaInput(idx, 'image', 'Founder Portrait')].join('');
    if (t === 'benefits') return [fieldInput(idx, 'heading', 'Main Benefits Heading'), linesInput(idx, 'outcomes', 'Learning Outcomes'), fieldInput(idx, 'side_heading', 'Right Card Heading'), linesInput(idx, 'side_bullets', 'Right Card Bullets'), fieldInput(idx, 'side_cta', 'Right Card Button')].join('');
    if (t === 'testimonials') return [fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle')].join('');

    // 15 Custom Widgets
    if (t === 'custom_text') return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'body', 'Content', 'textarea'), `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`].join('');
    if (t === 'custom_heading') return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle', 'textarea')].join('');
    if (t === 'custom_quote') return [fieldInput(idx, 'quote', 'Quote Text', 'textarea'), fieldInput(idx, 'author', 'Author'), fieldInput(idx, 'role', 'Role / Title')].join('');
    if (t === 'custom_faq') return [fieldInput(idx, 'heading', 'Heading'), linesInput(idx, 'items', 'Questions & Answers (Format: Question | Answer)')].join('');
    if (t === 'custom_image') return [mediaInput(idx, 'image', 'Image'), fieldInput(idx, 'caption', 'Caption')].join('');
    if (t === 'custom_image_text') return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'body', 'Content', 'textarea'), mediaInput(idx, 'image', 'Image'), `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`].join('');
    if (t === 'custom_video') return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle', 'textarea'), fieldInput(idx, 'video_url', 'Video Link (YouTube, Vimeo, or MP4 URL)')].join('');
    if (t === 'custom_gallery') {
        return [
            fieldInput(idx, 'heading', 'Gallery Heading'),
            fieldInput(idx, 'subtitle', 'Subtitle'),
            linesInput(idx, 'images', 'Image URLs'),
            `<button type="button" onclick="openMediaModal(${idx}, 'images', true)" class="w-full py-2 rounded-lg bg-[#A8844A]/20 border border-[#DCC38B]/40 text-[#DCC38B] text-xs font-semibold cursor-pointer hover:bg-[#A8844A]/30">+ Add Photo from Media Library</button>`,
        ].join('');
    }
    if (t === 'custom_features') {
        return [fieldInput(idx, 'heading', 'Section Heading')].concat([1, 2, 3].map(n => `
            <div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 space-y-2">
                <div class="text-[10px] font-bold text-[#DCC38B] uppercase">Feature ${n}</div>
                ${fieldInput(idx, `f${n}_title`, 'Title')}
                ${fieldInput(idx, `f${n}_body`, 'Description', 'textarea')}
            </div>`)).join('');
    }
    if (t === 'custom_stats') {
        return [1, 2, 3, 4].map(n => `
            <div class="p-2.5 rounded-xl bg-[#0d1117] border border-white/10 grid grid-cols-2 gap-2">
                ${fieldInput(idx, `s${n}_value`, `Stat ${n} Value`)}
                ${fieldInput(idx, `s${n}_label`, `Stat ${n} Label`)}
            </div>`).join('');
    }
    if (t === 'custom_testimonial') return [fieldInput(idx, 'quote', 'Quote', 'textarea'), fieldInput(idx, 'student_name', 'Student Name'), fieldInput(idx, 'course_title', 'Course Title')].join('');
    if (t === 'custom_cta') return [fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle', 'textarea'), `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`].join('');
    if (t === 'custom_floating_guide') {
        const targetOptions = sections
            .filter((s, i) => i !== idx && s.type !== 'custom_floating_guide' && (s.anchor_id || s.id))
            .map(s => {
                const sid = (s.anchor_id || s.id).replace(/^#/, '');
                const selected = (sec.cta_url || '') === '#' + sid ? 'selected' : '';
                return `<option value="#${esc(sid)}" ${selected}>${esc(s.label || s.type)} (#${esc(sid)})</option>`;
            }).join('');
        const pickerHtml = targetOptions ? `
            <div>
                <label class="block text-[11px] text-stone-400 mb-1">Quick Pick Target Section</label>
                <select onchange="if(this.value){ updateField(${idx}, 'cta_url', this.value); renderInspector(); }"
                        class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="">— Select a section on this page —</option>
                    ${targetOptions}
                </select>
            </div>` : '';
        return [
            fieldInput(idx, 'heading', 'Popup Title'),
            fieldInput(idx, 'body', 'Message Text', 'textarea'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Target (#id or URL)')}</div>`,
            pickerHtml,
            fieldInput(idx, 'delay_ms', 'Appear Delay (ms)')
        ].join('');
    }
    if (t === 'custom_button') return [`<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`].join('');
    return '<div class="text-xs text-stone-400">Adjust spacing/theme in the Style tab.</div>';
}

function renderInspector() {
    const body = document.getElementById('inspector-body');
    const titleEl = document.getElementById('inspector-title');

    if (activeIndex < 0 || activeIndex >= sections.length) {
        titleEl.textContent = 'No Section Selected';
        body.innerHTML = '<div class="text-xs text-stone-400 p-4 text-center border border-dashed border-white/10 rounded-xl">Drag a widget onto the canvas or select a section.</div>';
        return;
    }

    const sec = sections[activeIndex];
    titleEl.textContent = sec.label || sec.type;

    if (rightTab === 'content') {
        body.innerHTML = `<div class="p-3.5 rounded-xl bg-[#1a1f2e] border border-white/10 space-y-3">${renderContentFields(activeIndex, sec)}</div>`;
    } else if (rightTab === 'style') {
        const bg = sec.bg_style || 'ivory';
        const pos = sec.image_position || 'left';
        const cols = sec.columns || '3';
        const frame = sec.frame_style || 'rounded';
        const aspect = sec.aspect || '16:9';
        const align = sec.align || 'center';
        const variant = sec.variant || 'gold';
        const size = sec.size || 'md';

        let html = `<div class="p-3.5 rounded-xl bg-[#1a1f2e] border border-white/10 space-y-3">
            ${fieldInput(activeIndex, 'label', 'Section Label (Studio)')}`;
        if ((sec.type || '').startsWith('custom_')) {
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Background Theme</label>
                <select onchange="updateField(${activeIndex}, 'bg_style', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="ivory" ${bg==='ivory'?'selected':''}>Warm Ivory (#FBF7F0)</option>
                    <option value="champagne" ${bg==='champagne'?'selected':''}>Champagne Sand (#F0E5D1)</option>
                    <option value="marble" ${bg==='marble'?'selected':''}>Gold-Veined Marble</option>
                    <option value="espresso" ${bg==='espresso'?'selected':''}>Deep Espresso Brown (#2B2118)</option>
                </select></div>`;
            if (sec.type !== 'custom_floating_guide') {
                html += `<div><label class="block text-[11px] text-stone-400 mb-1">Section Anchor ID (for #links)</label>
                    <input type="text" value="${esc(sec.anchor_id || '')}" placeholder="${esc(sec.id || 'e.g. guide-video')}"
                           oninput="updateField(${activeIndex}, 'anchor_id', this.value)"
                           class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white placeholder:text-stone-500"></div>`;
            }
        }
        if (sec.type === 'custom_image') {
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Frame Style</label>
                <select onchange="updateField(${activeIndex}, 'frame_style', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="rounded" ${frame==='rounded'?'selected':''}>Rounded (16:9)</option>
                    <option value="arch" ${frame==='arch'?'selected':''}>Luxury Arch (3:4)</option>
                    <option value="square" ${frame==='square'?'selected':''}>Crisp Square</option>
                </select></div>`;
        }
        if (sec.type === 'custom_image_text' || sec.type === 'founder_intro') {
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Image Position</label>
                <select onchange="updateField(${activeIndex}, 'image_position', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="left" ${pos==='left'?'selected':''}>Left</option>
                    <option value="right" ${pos==='right'?'selected':''}>Right</option>
                </select></div>`;
        }
        if (sec.type === 'custom_video') {
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Aspect Ratio</label>
                <select onchange="updateField(${activeIndex}, 'aspect', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="16:9" ${aspect==='16:9'?'selected':''}>Widescreen (16:9)</option>
                    <option value="4:3" ${aspect==='4:3'?'selected':''}>Classic (4:3)</option>
                </select></div>`;
        }
        if (sec.type === 'custom_gallery') {
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Grid Columns</label>
                <select onchange="updateField(${activeIndex}, 'columns', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="3" ${cols==='3'?'selected':''}>3 Columns</option>
                    <option value="2" ${cols==='2'?'selected':''}>2 Columns</option>
                    <option value="4" ${cols==='4'?'selected':''}>4 Columns</option>
                </select></div>`;
        }
        if (sec.type === 'custom_button') {
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Alignment</label>
                <select onchange="updateField(${activeIndex}, 'align', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="center" ${align==='center'?'selected':''}>Center</option>
                    <option value="left" ${align==='left'?'selected':''}>Left</option>
                    <option value="right" ${align==='right'?'selected':''}>Right</option>
                </select></div>
                <div><label class="block text-[11px] text-stone-400 mb-1">Button Style</label>
                <select onchange="updateField(${activeIndex}, 'variant', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="gold" ${variant==='gold'?'selected':''}>Solid Gold</option>
                    <option value="outline" ${variant==='outline'?'selected':''}>Espresso Outline</option>
                </select></div>`;
        }
        if (sec.type === 'custom_spacer') {
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Spacer Height</label>
                <select onchange="updateField(${activeIndex}, 'size', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="sm" ${size==='sm'?'selected':''}>Small (32px)</option>
                    <option value="md" ${size==='md'?'selected':''}>Medium (64px)</option>
                    <option value="lg" ${size==='lg'?'selected':''}>Large (96px)</option>
                </select></div>`;
        }
        if (sec.type === 'custom_floating_guide') {
            const posCorner = sec.position || 'bottom-right';
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Desktop Position</label>
                <select onchange="updateField(${activeIndex}, 'position', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="bottom-right" ${posCorner==='bottom-right'?'selected':''}>Bottom Right</option>
                    <option value="bottom-left" ${posCorner==='bottom-left'?'selected':''}>Bottom Left</option>
                </select></div>`;
        }
        html += `</div>`;
        body.innerHTML = html;
    } else {
        body.innerHTML = `<div class="p-3.5 rounded-xl bg-[#1a1f2e] border border-white/10 space-y-3 text-xs">
            <div class="flex items-center justify-between">
                <span class="text-stone-300">Show Section on Page</span>
                <button type="button" onclick="toggleSection(${activeIndex})"
                        class="px-3 py-1 rounded-full font-semibold cursor-pointer ${sec.enabled ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40' : 'bg-white/5 text-stone-400 border border-white/10'}">
                    ${sec.enabled ? 'Visible' : 'Hidden'}
                </button>
            </div>
            <div class="text-[11px] text-stone-400">Section ID: <code class="text-[#DCC38B]">${esc(sec.id)}</code></div>
            <div class="pt-2 border-t border-white/10 grid grid-cols-2 gap-2">
                <button type="button" onclick="duplicateSection(${activeIndex})" class="py-2 rounded-lg bg-white/5 hover:bg-white/10 text-stone-200 font-medium cursor-pointer">Duplicate</button>
                <button type="button" onclick="removeSection(${activeIndex})" class="py-2 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 font-medium cursor-pointer">Remove Section</button>
            </div>
        </div>`;
    }
}

function renderSectionsNav() {
    const el = document.getElementById('lpanel-sections');
    if (sections.length === 0) {
        el.innerHTML = '<div class="text-xs text-stone-500 p-4 text-center">Drag elements here or onto the canvas.</div>';
        return;
    }
    el.innerHTML = sections.map((sec, idx) => {
        const isActive = idx === activeIndex;
        return `<div draggable="true"
                     ondragstart="onDragSection(event, ${idx})"
                     ondragover="event.preventDefault(); this.classList.add('drag-over-ring');"
                     ondragleave="this.classList.remove('drag-over-ring');"
                     ondrop="onDropSectionItem(event, ${idx})"
                     onclick="selectSection(${idx})"
                     class="p-2.5 rounded-xl border cursor-grab active:cursor-grabbing flex items-center justify-between gap-2 transition ${isActive ? 'bg-[#A8844A]/15 border-[#DCC38B]/60' : 'bg-[#1a1f2e] border-white/10 hover:border-white/25'} ${sec.enabled ? '' : 'opacity-50'}">
            <div class="flex items-center gap-2 min-w-0">
                <span class="text-stone-500 text-xs">&#8942;&#8942;</span>
                <div class="min-w-0">
                    <div class="text-xs font-medium text-white truncate">${esc(sec.label || sec.type)}</div>
                    <div class="text-[10px] text-stone-400">#${idx + 1} &middot; ${esc(sec.type)}</div>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0" onclick="event.stopPropagation()">
                <button type="button" onclick="removeSection(${idx})" class="px-1.5 py-0.5 rounded bg-rose-500/15 hover:bg-rose-500/30 text-rose-300 text-[10px] cursor-pointer">&times;</button>
            </div>
        </div>`;
    }).join('');
}

function renderHistory() {
    const el = document.getElementById('history-list');
    if (historyStack.length === 0) {
        el.innerHTML = '<div class="text-stone-500 py-4 text-center">No edits yet in this session.</div>';
        return;
    }
    el.innerHTML = historyStack.map(h => `
        <div class="p-2 rounded-lg bg-[#1a1f2e] border border-white/10 flex items-center justify-between">
            <span class="text-stone-200 truncate">${esc(h.label)}</span>
            <span class="text-[10px] text-stone-500 shrink-0">${esc(h.time)}</span>
        </div>`).join('');
}

function updateFloatingBar() {
    const badge = document.getElementById('canvas-active-badge');
    if (activeIndex >= 0 && activeIndex < sections.length) {
        badge.textContent = `${(sections[activeIndex].label || sections[activeIndex].type).toUpperCase()} #${activeIndex + 1}`;
    } else {
        badge.textContent = 'NO SECTION';
    }
}

function renderAll(skipPreview = false) {
    syncJson();
    renderSectionsNav();
    renderInspector();
    renderHistory();
    updateFloatingBar();
    if (!skipPreview) {
        scheduleLivePreview();
    }
}

document.getElementById('preview-frame')?.addEventListener('load', wirePreviewClickToSelect);
renderAll(true);
</script>
</body>
</html>
