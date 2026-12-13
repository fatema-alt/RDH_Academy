<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RDH Studio Engine — RDH Visual Builder</title>
    <link rel="icon" type="image/webp" href="{{ asset('favicon.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: 'Inter', system-ui, sans-serif; background: #0d1117; color: #e6edf3; }
        .studio-scroll::-webkit-scrollbar { width: 5px; height: 5px; }
        .studio-scroll::-webkit-scrollbar-track { background: transparent; }
        .studio-scroll::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.14); border-radius: 99px; }
        .studio-scroll::-webkit-scrollbar-thumb:hover { background: rgba(220,195,139,0.45); }
    </style>
</head>
<body class="h-screen overflow-hidden flex flex-col select-none">
@php
    $currentPageMeta = $pages[$activePage] ?? reset($pages);
    $liveUrl = url($currentPageMeta['url'] ?? '/');
@endphp

{{-- Top Studio Toolbar --}}
<header class="h-14 shrink-0 bg-[#11151e] border-b border-white/10 px-3 sm:px-4 flex items-center justify-between gap-3 z-30">
    {{-- Left: Back + Brand + Page Selector --}}
    <div class="flex items-center gap-2.5 min-w-0">
        <a href="{{ route('admin.dashboard') }}" title="Back to Admin Dashboard"
           class="w-8 h-8 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 grid place-items-center text-stone-300 hover:text-white transition shrink-0">
            &larr;
        </a>
        <span class="font-serif text-xl font-semibold tracking-wide text-[#FBF7F0] hidden sm:inline">RDH</span>
        <span class="px-2 py-0.5 rounded-full bg-[#A8844A]/20 border border-[#DCC38B]/40 text-[#DCC38B] text-[10px] font-bold tracking-[0.14em] uppercase shrink-0">
            Studio Engine
        </span>

        <div class="hidden md:flex items-center gap-1.5 ml-2 pl-3 border-l border-white/10">
            <span class="text-[10px] font-semibold uppercase tracking-wider text-stone-400">Page:</span>
            <select onchange="if(this.value) window.location.href=this.value;"
                    class="bg-[#1a1f2e] border border-white/10 rounded-lg px-2.5 py-1.5 text-xs text-white font-medium focus:outline-none focus:border-[#DCC38B]">
                @foreach($pages as $slug => $meta)
                    <option value="{{ route('admin.landing-builder', ['page' => $slug]) }}" @selected($activePage === $slug)>
                        {{ $meta['label'] }} ({{ $meta['url'] }})
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Center: Device Viewport Switcher --}}
    <div class="hidden sm:flex items-center bg-[#0b0e14] border border-white/10 rounded-lg p-1 gap-1">
        <button type="button" onclick="setPreviewMode('desktop')" id="btn-desktop"
                class="px-3 py-1 rounded-md text-xs font-medium transition cursor-pointer bg-[#A8844A] text-white">
            Desktop
        </button>
        <button type="button" onclick="setPreviewMode('tablet')" id="btn-tablet"
                class="px-3 py-1 rounded-md text-xs font-medium transition cursor-pointer text-stone-400 hover:text-white">
            Tablet
        </button>
        <button type="button" onclick="setPreviewMode('mobile')" id="btn-mobile"
                class="px-3 py-1 rounded-md text-xs font-medium transition cursor-pointer text-stone-400 hover:text-white">
            Mobile
        </button>
    </div>

    {{-- Right: Status + Reset + Publish --}}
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

{{-- 3-Pane Studio Workspace --}}
<div class="flex-1 flex min-h-0 overflow-hidden">

    {{-- LEFT PANE: Elements / Sections / History --}}
    <aside class="w-72 shrink-0 bg-[#131722] border-r border-white/10 flex flex-col min-h-0">
        <div class="grid grid-cols-3 border-b border-white/10 text-xs font-medium">
            <button type="button" onclick="setLeftTab('elements')" id="ltab-elements"
                    class="py-3 text-center border-b-2 border-[#DCC38B] text-white cursor-pointer">Elements</button>
            <button type="button" onclick="setLeftTab('sections')" id="ltab-sections"
                    class="py-3 text-center border-b-2 border-transparent text-stone-400 hover:text-white cursor-pointer">Sections</button>
            <button type="button" onclick="setLeftTab('history')" id="ltab-history"
                    class="py-3 text-center border-b-2 border-transparent text-stone-400 hover:text-white cursor-pointer">History</button>
        </div>

        {{-- Elements Tab --}}
        <div id="lpanel-elements" class="flex-1 overflow-y-auto studio-scroll p-3.5 space-y-5">
            <div>
                <input type="text" id="widget-search" oninput="filterWidgets(this.value)" placeholder="Search widgets & elements..."
                       class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white placeholder:text-stone-500 focus:outline-none focus:border-[#DCC38B]">
            </div>

            <div class="widget-group space-y-2.5">
                <div class="flex items-center justify-between text-[10px] font-bold tracking-[0.14em] uppercase text-stone-400">
                    <span>Typography &amp; Text</span>
                    <span class="px-1.5 py-0.5 rounded bg-white/5 text-[9px]">TEXT</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="addCustomSection('custom_text')" data-widget="editorial text heading paragraph"
                            class="widget-btn p-3 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1.5 transition cursor-pointer">
                        <span class="w-8 h-8 rounded-lg bg-sky-500/15 text-sky-400 mx-auto grid place-items-center font-serif font-bold text-sm">H</span>
                        <div class="text-[11px] font-semibold text-white">Editorial Text</div>
                        <div class="text-[9px] text-stone-400">Click to Add</div>
                    </button>
                    <button type="button" onclick="addCustomSection('custom_cta')" data-widget="cta banner button action"
                            class="widget-btn p-3 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1.5 transition cursor-pointer">
                        <span class="w-8 h-8 rounded-lg bg-purple-500/15 text-purple-400 mx-auto grid place-items-center text-sm">&#9733;</span>
                        <div class="text-[11px] font-semibold text-white">CTA Banner</div>
                        <div class="text-[9px] text-stone-400">Click to Add</div>
                    </button>
                </div>
            </div>

            <div class="widget-group space-y-2.5">
                <div class="flex items-center justify-between text-[10px] font-bold tracking-[0.14em] uppercase text-stone-400">
                    <span>Media &amp; Visuals</span>
                    <span class="px-1.5 py-0.5 rounded bg-white/5 text-[9px]">UPLOAD</span>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" onclick="addCustomSection('custom_image_text')" data-widget="image upload split photo"
                            class="widget-btn p-3 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1.5 transition cursor-pointer">
                        <span class="w-8 h-8 rounded-lg bg-emerald-500/15 text-emerald-400 mx-auto grid place-items-center text-sm">&#9635;</span>
                        <div class="text-[11px] font-semibold text-white">Image + Text</div>
                        <div class="text-[9px] text-stone-400">Click to Add</div>
                    </button>
                    <button type="button" onclick="addCustomSection('custom_video')" data-widget="video player youtube mp4"
                            class="widget-btn p-3 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1.5 transition cursor-pointer">
                        <span class="w-8 h-8 rounded-lg bg-rose-500/15 text-rose-400 mx-auto grid place-items-center text-xs">&#9654;</span>
                        <div class="text-[11px] font-semibold text-white">Video Player</div>
                        <div class="text-[9px] text-stone-400">MP4 / YouTube</div>
                    </button>
                    <button type="button" onclick="addCustomSection('custom_gallery')" data-widget="gallery grid photos"
                            class="widget-btn p-3 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1.5 transition cursor-pointer">
                        <span class="w-8 h-8 rounded-lg bg-amber-500/15 text-amber-400 mx-auto grid place-items-center text-xs">&#9783;</span>
                        <div class="text-[11px] font-semibold text-white">Image Gallery</div>
                        <div class="text-[9px] text-stone-400">Multi-Photo</div>
                    </button>
                    <button type="button" onclick="addCustomSection('custom_divider')" data-widget="divider spacer gold line"
                            class="widget-btn p-3 rounded-xl bg-[#1a1f2e] hover:bg-[#22283a] border border-white/10 hover:border-[#DCC38B]/50 text-center space-y-1.5 transition cursor-pointer">
                        <span class="w-8 h-8 rounded-lg bg-stone-500/20 text-stone-300 mx-auto grid place-items-center text-xs">&mdash;</span>
                        <div class="text-[11px] font-semibold text-white">Gold Divider</div>
                        <div class="text-[9px] text-stone-400">Click to Add</div>
                    </button>
                </div>
            </div>

            <div class="p-3 rounded-xl bg-[#1a1f2e]/70 border border-white/5 text-[11px] text-stone-400 leading-relaxed">
                Tip: Switch to the <strong class="text-[#DCC38B]">Sections</strong> tab to reorder, show/hide, or remove any existing section on <strong class="text-white">{{ $currentPageMeta['label'] }}</strong>.
            </div>
        </div>

        {{-- Sections Navigator Tab --}}
        <div id="lpanel-sections" class="hidden flex-1 overflow-y-auto studio-scroll p-3 space-y-1.5"></div>

        {{-- History Tab --}}
        <div id="lpanel-history" class="hidden flex-1 overflow-y-auto studio-scroll p-3 space-y-2">
            <div class="flex items-center justify-between text-xs text-stone-400 pb-2 border-b border-white/10">
                <span>Session History</span>
                <button type="button" onclick="undoHistory()" class="px-2.5 py-1 rounded bg-white/5 hover:bg-white/10 text-[#DCC38B] text-[11px] cursor-pointer">Undo</button>
            </div>
            <div id="history-list" class="space-y-1.5 text-xs"></div>
        </div>
    </aside>

    {{-- CENTER PANE: Live Preview Canvas --}}
    <main class="flex-1 bg-[#0b0e14] p-4 sm:p-6 overflow-hidden flex flex-col items-center">
        {{-- Floating Active Section Bar --}}
        <div id="canvas-floating-bar" class="mb-3 px-3 py-1.5 rounded-full bg-[#1a1f2e] border border-[#DCC38B]/40 shadow-lg flex items-center gap-2 text-xs z-10">
            <span id="canvas-active-badge" class="font-bold uppercase tracking-wider text-[10px] text-[#DCC38B] px-2">NO SECTION</span>
            <span class="h-3.5 w-px bg-white/15"></span>
            <button type="button" onclick="moveSection(activeIndex, -1)" title="Move Up" class="px-1.5 py-0.5 rounded hover:bg-white/10 text-stone-300 cursor-pointer">&uarr;</button>
            <button type="button" onclick="moveSection(activeIndex, 1)" title="Move Down" class="px-1.5 py-0.5 rounded hover:bg-white/10 text-stone-300 cursor-pointer">&darr;</button>
            <button type="button" onclick="toggleSection(activeIndex)" title="Toggle Visibility" class="px-1.5 py-0.5 rounded hover:bg-white/10 text-stone-300 cursor-pointer">&#128065;</button>
            <button type="button" onclick="duplicateSection(activeIndex)" title="Duplicate" class="px-1.5 py-0.5 rounded hover:bg-white/10 text-stone-300 cursor-pointer">&#10064;</button>
            <button type="button" onclick="removeSection(activeIndex)" title="Delete Section" class="px-1.5 py-0.5 rounded hover:bg-rose-500/20 text-rose-400 cursor-pointer">&#128465;</button>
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

<script>
const initialSections = @json($sections);
const uploadUrl = @json(route('admin.landing-builder.upload'));
const csrfToken = @json(csrf_token());

let sections = JSON.parse(JSON.stringify(initialSections));
let activeIndex = sections.length > 0 ? 0 : -1;
let rightTab = 'content';
let historyStack = [];

function esc(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function pushHistory(actionLabel) {
    historyStack.unshift({ label: actionLabel, snapshot: JSON.stringify(sections), time: new Date().toLocaleTimeString() });
    if (historyStack.length > 20) historyStack.pop();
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

function selectSection(idx) {
    activeIndex = idx;
    renderSectionsNav();
    renderInspector();
    updateFloatingBar();
}

function addCustomSection(type) {
    pushHistory('Added ' + type.replace('custom_', ''));
    const uid = type + '_' + Date.now();
    const templates = {
        custom_text: { id: uid, type: 'custom_text', label: 'Editorial Text Block', enabled: true, eyebrow: 'RDH Academy', heading: 'New Section Heading', body: 'Write your editorial content here.', cta_text: 'Learn More', cta_url: '/courses', bg_style: 'ivory' },
        custom_image_text: { id: uid, type: 'custom_image_text', label: 'Image & Text Split', enabled: true, eyebrow: 'Featured', heading: 'Studio Excellence', body: 'Describe your program, studio facility, or story here.', image: '/images/hero-salon.jpg', image_position: 'left', cta_text: 'Explore Courses', cta_url: '/courses', bg_style: 'marble' },
        custom_video: { id: uid, type: 'custom_video', label: 'Video Showcase', enabled: true, eyebrow: 'Watch', heading: 'Inside RDH Academy', subtitle: 'See our hands-on beauty training in action.', video_url: '', bg_style: 'champagne' },
        custom_gallery: { id: uid, type: 'custom_gallery', label: 'Image Gallery', enabled: true, heading: 'Studio Gallery', subtitle: 'Moments from our Mirpur-6 campus.', columns: '3', images: ['/images/learn-offline.jpg', '/images/learn-live.jpg', '/images/learn-recorded.jpg'], bg_style: 'ivory' },
        custom_cta: { id: uid, type: 'custom_cta', label: 'Call-To-Action Banner', enabled: true, heading: 'Ready to begin your journey?', subtitle: 'Book a free career counseling session or browse our courses.', cta_text: 'Book Free Session', cta_url: '/free-session', bg_style: 'espresso' },
        custom_divider: { id: uid, type: 'custom_divider', label: 'Gold Hairline Divider', enabled: true, bg_style: 'ivory' },
    };
    sections.push(templates[type]);
    activeIndex = sections.length - 1;
    renderAll();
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
}

function updateLines(idx, key, value) {
    sections[idx][key] = value.split('\n').map(s => s.trim()).filter(Boolean);
    markUnsaved();
    syncJson();
}

function syncJson() {
    document.getElementById('sections_json').value = JSON.stringify(sections);
}

async function uploadMediaFile(idx, key, inputEl, isArray = false) {
    const file = inputEl.files && inputEl.files[0];
    if (!file) return;
    const statusEl = inputEl.closest('div').parentElement.querySelector('.upload-status');
    if (statusEl) statusEl.textContent = 'Uploading...';

    const fd = new FormData();
    fd.append('file', file);
    fd.append('_token', csrfToken);

    try {
        const res = await fetch(uploadUrl, { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
        const json = await res.json();
        if (!res.ok || !json.url) {
            if (statusEl) statusEl.textContent = 'Upload failed.';
            return;
        }
        pushHistory('Uploaded media');
        if (isArray) {
            const arr = Array.isArray(sections[idx][key]) ? sections[idx][key] : [];
            arr.push(json.url);
            sections[idx][key] = arr;
        } else {
            sections[idx][key] = json.url;
        }
        renderAll();
    } catch (e) {
        if (statusEl) statusEl.textContent = 'Upload error.';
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

function mediaInput(idx, key, label, accept = 'image/*') {
    const val = esc(sections[idx][key] || '');
    const isVideo = accept.includes('video');
    return `<div>
        <label class="block text-[11px] text-stone-400 mb-1">${label}</label>
        <div class="flex gap-1.5">
            <input type="text" value="${val}" placeholder="${isVideo ? 'YouTube URL, Vimeo URL, or upload MP4' : '/images/... or /storage/...'}"
                   oninput="updateField(${idx}, '${key}', this.value)"
                   class="flex-1 rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white focus:border-[#DCC38B] focus:outline-none">
            <label class="px-3 py-2 rounded-lg bg-[#A8844A]/20 border border-[#DCC38B]/40 text-[#DCC38B] text-[11px] font-semibold cursor-pointer hover:bg-[#A8844A]/30 shrink-0">
                Upload
                <input type="file" accept="${accept}" class="hidden" onchange="uploadMediaFile(${idx}, '${key}', this, false)">
            </label>
        </div>
        <div class="upload-status text-[10px] text-[#DCC38B] mt-0.5"></div>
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
            fieldInput(idx, 'heading', 'Main Title'),
            fieldInput(idx, 'subtitle', 'Italic Subtitle'),
            fieldInput(idx, 'tagline', 'Uppercase Tagline'),
            mediaInput(idx, 'image', 'Hero Background Image', 'image/*'),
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
    if (t === 'home_courses') {
        return [fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle', 'textarea'), fieldInput(idx, 'cta_text', 'Bottom Button Text')].join('');
    }
    if (t === 'home_arches') {
        return [
            fieldInput(idx, 'heading', 'Section Heading'),
            mediaInput(idx, 'recorded_image', 'Recorded Arch Photo', 'image/*'),
            mediaInput(idx, 'offline_image', 'Offline (Center) Arch Photo', 'image/*'),
            mediaInput(idx, 'live_image', 'Live Online Arch Photo', 'image/*'),
        ].join('');
    }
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
    if (t === 'home_founder') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow Label'),
            fieldInput(idx, 'name', 'Founder Name'),
            fieldInput(idx, 'quote', 'Script Quote'),
            fieldInput(idx, 'seal_text', 'Award Seal Text'),
            mediaInput(idx, 'image', 'Founder Portrait', 'image/*'),
            linesInput(idx, 'bullets', 'Highlights'),
            fieldInput(idx, 'cta_text', 'Button Text'),
        ].join('');
    }
    if (t === 'home_stories' || t === 'about_faculty') return fieldInput(idx, 'heading', 'Section Heading');
    if (t === 'home_faq_contact') {
        return [fieldInput(idx, 'faq_heading', 'FAQ Heading'), fieldInput(idx, 'card_heading', 'Admissions Card Heading'), fieldInput(idx, 'card_subtitle', 'Admissions Card Subtitle', 'textarea')].join('');
    }
    if (t === 'about_hero') {
        return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Headline'), fieldInput(idx, 'body', 'Story Paragraph', 'textarea')].join('');
    }
    if (t === 'about_pillars') {
        return [1, 2, 3].map(n => `
            <div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 space-y-2">
                <div class="text-[10px] font-bold text-[#DCC38B] uppercase">Pillar ${n}</div>
                ${fieldInput(idx, `p${n}_eyebrow`, 'Eyebrow')}
                ${fieldInput(idx, `p${n}_title`, 'Title')}
                ${fieldInput(idx, `p${n}_body`, 'Description', 'textarea')}
            </div>`).join('');
    }
    if (t === 'about_admissions') {
        return [fieldInput(idx, 'heading', 'Heading'), linesInput(idx, 'bullets', 'Eligibility Bullets'), fieldInput(idx, 'campus_label', 'Campus Title')].join('');
    }
    if (t === 'page_hero' || t === 'verify_card') {
        return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle', 'textarea')].join('');
    }
    if (t === 'contact_form_section') return fieldInput(idx, 'card_heading', 'Studio Card Heading');
    if (t === 'courses_catalogue' || t === 'blog_grid') {
        return `<div class="p-3 rounded-xl bg-[#0d1117] border border-white/10 text-xs text-stone-400">Dynamic database feed. Use the <strong class="text-white">Advanced</strong> tab to toggle visibility or remove, or add custom sections from the left panel.</div>`;
    }
    if (t === 'hero') {
        return [
            fieldInput(idx, 'badge', 'Top Badge'),
            fieldInput(idx, 'heading', 'Hero Headline'),
            fieldInput(idx, 'subtitle', 'Hero Subtitle', 'textarea'),
            fieldInput(idx, 'cta_text', 'Hero CTA Button'),
            fieldInput(idx, 'form_badge', 'Form Badge'),
            fieldInput(idx, 'form_title', 'Form Heading'),
            fieldInput(idx, 'form_subtitle', 'Form Subtitle', 'textarea'),
            fieldInput(idx, 'submit_text', 'Submit Button Text'),
        ].join('');
    }
    if (t === 'founder_intro') {
        return [
            fieldInput(idx, 'section_heading', 'Section Heading'),
            fieldInput(idx, 'name', 'Instructor Name'),
            fieldInput(idx, 'role', 'Role / Subtitle'),
            fieldInput(idx, 'bio', 'Intro Bio', 'textarea'),
            linesInput(idx, 'bullets', 'Highlight Bullets'),
            fieldInput(idx, 'quote', 'Featured Quote', 'textarea'),
            mediaInput(idx, 'image', 'Founder Portrait', 'image/*'),
        ].join('');
    }
    if (t === 'benefits') {
        return [
            fieldInput(idx, 'heading', 'Main Benefits Heading'),
            linesInput(idx, 'outcomes', 'Learning Outcomes'),
            fieldInput(idx, 'side_heading', 'Right Card Heading'),
            linesInput(idx, 'side_bullets', 'Right Card Bullets'),
            fieldInput(idx, 'side_cta', 'Right Card Button'),
        ].join('');
    }
    if (t === 'testimonials') return [fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle')].join('');
    if (t === 'custom_text') {
        return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'body', 'Content', 'textarea'), `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`].join('');
    }
    if (t === 'custom_image_text') {
        return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'body', 'Content', 'textarea'), mediaInput(idx, 'image', 'Image', 'image/*'), `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`].join('');
    }
    if (t === 'custom_video') {
        return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle', 'textarea'), mediaInput(idx, 'video_url', 'Video (Upload MP4/WebM or YouTube/Vimeo URL)', 'video/mp4,video/webm,video/quicktime')].join('');
    }
    if (t === 'custom_gallery') {
        return [
            fieldInput(idx, 'heading', 'Gallery Heading'),
            fieldInput(idx, 'subtitle', 'Subtitle'),
            linesInput(idx, 'images', 'Image URLs'),
            `<div><label class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-[#A8844A]/20 border border-[#DCC38B]/40 text-[#DCC38B] text-[11px] font-semibold cursor-pointer hover:bg-[#A8844A]/30">
                + Upload Photo to Gallery
                <input type="file" accept="image/*" class="hidden" onchange="uploadMediaFile(${idx}, 'images', this, true)">
            </label><span class="upload-status text-[10px] text-[#DCC38B] ml-2"></span></div>`,
        ].join('');
    }
    if (t === 'custom_cta') {
        return [fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle', 'textarea'), `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`].join('');
    }
    return '<div class="text-xs text-stone-400">Gold Hairline Divider</div>';
}

function renderInspector() {
    const body = document.getElementById('inspector-body');
    const titleEl = document.getElementById('inspector-title');

    if (activeIndex < 0 || activeIndex >= sections.length) {
        titleEl.textContent = 'No Section Selected';
        body.innerHTML = '<div class="text-xs text-stone-400 p-4 text-center border border-dashed border-white/10 rounded-xl">Select a section from the Sections tab or add a widget from the left panel.</div>';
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
        }
        if (sec.type === 'custom_image_text') {
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Image Position</label>
                <select onchange="updateField(${activeIndex}, 'image_position', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="left" ${pos==='left'?'selected':''}>Left</option>
                    <option value="right" ${pos==='right'?'selected':''}>Right</option>
                </select></div>`;
        }
        if (sec.type === 'custom_gallery') {
            html += `<div><label class="block text-[11px] text-stone-400 mb-1">Grid Columns</label>
                <select onchange="updateField(${activeIndex}, 'columns', this.value)" class="w-full rounded-lg bg-[#0d1117] border border-white/10 px-3 py-2 text-xs text-white">
                    <option value="3" ${cols==='3'?'selected':''}>3 Columns</option>
                    <option value="2" ${cols==='2'?'selected':''}>2 Columns</option>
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
        el.innerHTML = '<div class="text-xs text-stone-500 p-4 text-center">No sections yet.</div>';
        return;
    }
    el.innerHTML = sections.map((sec, idx) => {
        const isActive = idx === activeIndex;
        return `<div onclick="selectSection(${idx})"
                     class="p-2.5 rounded-xl border cursor-pointer flex items-center justify-between gap-2 transition ${isActive ? 'bg-[#A8844A]/15 border-[#DCC38B]/60' : 'bg-[#1a1f2e] border-white/10 hover:border-white/25'} ${sec.enabled ? '' : 'opacity-50'}">
            <div class="min-w-0">
                <div class="text-xs font-medium text-white truncate">${esc(sec.label || sec.type)}</div>
                <div class="text-[10px] text-stone-400">#${idx + 1} &middot; ${esc(sec.type)}</div>
            </div>
            <div class="flex items-center gap-1 shrink-0" onclick="event.stopPropagation()">
                <button type="button" onclick="moveSection(${idx}, -1)" class="px-1.5 py-0.5 rounded bg-white/5 hover:bg-white/15 text-[10px] cursor-pointer">&uarr;</button>
                <button type="button" onclick="moveSection(${idx}, 1)" class="px-1.5 py-0.5 rounded bg-white/5 hover:bg-white/15 text-[10px] cursor-pointer">&darr;</button>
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

function renderAll() {
    syncJson();
    renderSectionsNav();
    renderInspector();
    renderHistory();
    updateFloatingBar();
}

renderAll();
</script>
</body>
</html>
