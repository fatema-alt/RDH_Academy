@extends('layouts.admin')

@section('title', 'Visual Page Builder')
@section('heading', 'Elementor-Style Visual Page Builder')

@section('content')
@php
    $currentPageMeta = $pages[$activePage] ?? reset($pages);
    $liveUrl = url($currentPageMeta['url'] ?? '/');
@endphp

{{-- Page Switcher Bar --}}
<div class="bg-white rounded-2xl border border-stone-200 p-3 mb-4 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-1.5">
        <span class="text-[11px] font-bold uppercase tracking-wider text-stone-500 px-2">Editing Page:</span>
        @foreach($pages as $slug => $meta)
            <a href="{{ route('admin.landing-builder', ['page' => $slug]) }}"
               class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $activePage === $slug ? 'bg-stone-950 text-amber-400' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                {{ $meta['label'] }}
            </a>
        @endforeach
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <button type="button" onclick="setPreviewMode('desktop')" id="btn-desktop" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-stone-950 text-amber-400 cursor-pointer">Desktop</button>
        <button type="button" onclick="setPreviewMode('mobile')" id="btn-mobile" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-stone-300 text-stone-700 cursor-pointer">Mobile</button>
        <a href="{{ $liveUrl }}" target="_blank" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-stone-300 hover:bg-stone-50">Open Live Page &nearr;</a>
        <form method="POST" action="{{ route('admin.landing-builder.reset') }}" onsubmit="return rdhConfirmForm(event, 'Reset all sections on {{ $currentPageMeta['label'] }} to default?');">
            @csrf
            <input type="hidden" name="page" value="{{ $activePage }}">
            <button class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100 cursor-pointer">Reset Default</button>
        </form>
    </div>
</div>

<div class="grid lg:grid-cols-12 gap-5 items-start">
    {{-- Left Elementor-style Inspector --}}
    <form method="POST" action="{{ route('admin.landing-builder.save') }}" enctype="multipart/form-data" id="builder-form"
          class="lg:col-span-5 bg-stone-950 text-stone-100 rounded-2xl border border-amber-500/25 p-4 space-y-3 shadow-xl">
        @csrf
        <input type="hidden" name="page" value="{{ $activePage }}">
        <input type="hidden" name="sections_json" id="sections_json">

        <div class="flex items-center justify-between pb-3 border-b border-stone-800">
            <div>
                <div class="text-xs uppercase tracking-widest text-amber-400 font-bold">RDH Visual Builder</div>
                <div class="text-[11px] text-stone-400">Edit, reorder, add, or remove any section</div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="toggleAddPalette()"
                        class="px-3 py-2 rounded-xl bg-stone-800 border border-amber-500/40 text-amber-300 font-semibold text-xs hover:bg-stone-700 transition cursor-pointer">
                    + Add Section
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-stone-950 font-bold text-xs hover:bg-amber-400 transition cursor-pointer">
                    Publish
                </button>
            </div>
        </div>

        {{-- Add Section Widget Palette --}}
        <div id="add-palette" class="hidden bg-stone-900 border border-amber-500/30 rounded-xl p-3 space-y-2">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-amber-400">Choose a Section Widget</span>
                <button type="button" onclick="toggleAddPalette()" class="text-xs text-stone-400 hover:text-white cursor-pointer">&times;</button>
            </div>
            <div class="grid grid-cols-2 gap-2 text-xs">
                <button type="button" onclick="addCustomSection('custom_text')" class="p-2.5 rounded-lg bg-stone-950 border border-stone-700 hover:border-amber-400 text-left cursor-pointer">
                    <div class="font-semibold text-amber-300">Text / Editorial</div>
                    <div class="text-[10px] text-stone-400">Heading, copy &amp; CTA</div>
                </button>
                <button type="button" onclick="addCustomSection('custom_image_text')" class="p-2.5 rounded-lg bg-stone-950 border border-stone-700 hover:border-amber-400 text-left cursor-pointer">
                    <div class="font-semibold text-amber-300">Image + Text Split</div>
                    <div class="text-[10px] text-stone-400">Photo upload &amp; story</div>
                </button>
                <button type="button" onclick="addCustomSection('custom_video')" class="p-2.5 rounded-lg bg-stone-950 border border-stone-700 hover:border-amber-400 text-left cursor-pointer">
                    <div class="font-semibold text-amber-300">Video Showcase</div>
                    <div class="text-[10px] text-stone-400">MP4 upload or YouTube</div>
                </button>
                <button type="button" onclick="addCustomSection('custom_gallery')" class="p-2.5 rounded-lg bg-stone-950 border border-stone-700 hover:border-amber-400 text-left cursor-pointer">
                    <div class="font-semibold text-amber-300">Image Gallery</div>
                    <div class="text-[10px] text-stone-400">2 or 3-column grid</div>
                </button>
                <button type="button" onclick="addCustomSection('custom_cta')" class="p-2.5 rounded-lg bg-stone-950 border border-stone-700 hover:border-amber-400 text-left cursor-pointer">
                    <div class="font-semibold text-amber-300">CTA Banner</div>
                    <div class="text-[10px] text-stone-400">Call-to-action strip</div>
                </button>
                <button type="button" onclick="addCustomSection('custom_divider')" class="p-2.5 rounded-lg bg-stone-950 border border-stone-700 hover:border-amber-400 text-left cursor-pointer">
                    <div class="font-semibold text-amber-300">Gold Divider</div>
                    <div class="text-[10px] text-stone-400">Clean hairline spacer</div>
                </button>
            </div>
        </div>

        <div id="sections-accordion" class="space-y-2.5 max-h-[70vh] overflow-y-auto pr-1"></div>
    </form>

    {{-- Right Live Preview Canvas --}}
    <div class="lg:col-span-7 bg-stone-200 rounded-2xl border border-stone-300 p-3 flex justify-center">
        <iframe id="preview-frame"
                src="{{ $liveUrl }}"
                class="w-full h-[78vh] bg-white rounded-xl border border-stone-300 shadow-inner transition-all duration-300"></iframe>
    </div>
</div>

<script>
const initialSections = @json($sections);
const uploadUrl = @json(route('admin.landing-builder.upload'));
const csrfToken = @json(csrf_token());
let sections = JSON.parse(JSON.stringify(initialSections));
let openIndex = sections.length > 0 ? 0 : -1;

function esc(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function setPreviewMode(mode) {
    const frame = document.getElementById('preview-frame');
    const bd = document.getElementById('btn-desktop');
    const bm = document.getElementById('btn-mobile');
    if (mode === 'mobile') {
        frame.style.width = '390px';
        bm.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-stone-950 text-amber-400 cursor-pointer';
        bd.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-stone-300 text-stone-700 cursor-pointer';
    } else {
        frame.style.width = '100%';
        bd.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-stone-950 text-amber-400 cursor-pointer';
        bm.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-stone-300 text-stone-700 cursor-pointer';
    }
}

function toggleAddPalette() {
    document.getElementById('add-palette').classList.toggle('hidden');
}

function addCustomSection(type) {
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
    openIndex = sections.length - 1;
    toggleAddPalette();
    renderBuilder();
}

function moveSection(idx, dir) {
    const target = idx + dir;
    if (target < 0 || target >= sections.length) return;
    const tmp = sections[idx];
    sections[idx] = sections[target];
    sections[target] = tmp;
    if (openIndex === idx) openIndex = target;
    else if (openIndex === target) openIndex = idx;
    renderBuilder();
}

function duplicateSection(idx) {
    const copy = JSON.parse(JSON.stringify(sections[idx]));
    copy.id = (copy.type || 'sec') + '_' + Date.now();
    copy.label = (copy.label || copy.type) + ' (Copy)';
    sections.splice(idx + 1, 0, copy);
    openIndex = idx + 1;
    renderBuilder();
}

function removeSection(idx) {
    sections.splice(idx, 1);
    if (openIndex === idx) openIndex = -1;
    else if (openIndex > idx) openIndex--;
    renderBuilder();
}

function toggleSection(idx) {
    sections[idx].enabled = !sections[idx].enabled;
    renderBuilder();
}

function updateField(idx, key, value) {
    sections[idx][key] = value;
    syncJson();
}

function updateLines(idx, key, value) {
    sections[idx][key] = value.split('\n').map(s => s.trim()).filter(Boolean);
    syncJson();
}

function syncJson() {
    document.getElementById('sections_json').value = JSON.stringify(sections);
}

async function uploadMediaFile(idx, key, inputEl, isArray = false) {
    const file = inputEl.files && inputEl.files[0];
    if (!file) return;
    const statusEl = inputEl.parentElement.querySelector('.upload-status');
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
        if (isArray) {
            const arr = Array.isArray(sections[idx][key]) ? sections[idx][key] : [];
            arr.push(json.url);
            sections[idx][key] = arr;
        } else {
            sections[idx][key] = json.url;
        }
        renderBuilder();
    } catch (e) {
        if (statusEl) statusEl.textContent = 'Upload error.';
    }
}

function fieldInput(idx, key, label, type = 'text') {
    const val = esc(sections[idx][key] || '');
    if (type === 'textarea') {
        return `<div><label class="block text-[11px] text-stone-400 mb-1">${label}</label>
            <textarea rows="3" oninput="updateField(${idx}, '${key}', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white focus:border-amber-500 focus:outline-none">${val}</textarea></div>`;
    }
    return `<div><label class="block text-[11px] text-stone-400 mb-1">${label}</label>
        <input type="${type}" value="${val}" oninput="updateField(${idx}, '${key}', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white focus:border-amber-500 focus:outline-none"></div>`;
}

function mediaInput(idx, key, label, accept = 'image/*') {
    const val = esc(sections[idx][key] || '');
    const isVideo = accept.includes('video');
    return `<div>
        <label class="block text-[11px] text-stone-400 mb-1">${label}</label>
        <div class="flex gap-1.5">
            <input type="text" value="${val}" placeholder="${isVideo ? 'YouTube URL, Vimeo URL, or upload MP4' : '/images/... or /storage/...'}"
                   oninput="updateField(${idx}, '${key}', this.value)"
                   class="flex-1 rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white focus:border-amber-500 focus:outline-none">
            <label class="px-2.5 py-1.5 rounded-lg bg-amber-500/20 border border-amber-500/40 text-amber-300 text-[11px] font-semibold cursor-pointer hover:bg-amber-500/30 shrink-0">
                Upload
                <input type="file" accept="${accept}" class="hidden" onchange="uploadMediaFile(${idx}, '${key}', this, false)">
            </label>
        </div>
        <div class="upload-status text-[10px] text-amber-400 mt-0.5"></div>
    </div>`;
}

function bgSelect(idx) {
    const val = sections[idx].bg_style || 'ivory';
    return `<div><label class="block text-[11px] text-stone-400 mb-1">Background Style</label>
        <select onchange="updateField(${idx}, 'bg_style', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white">
            <option value="ivory" ${val==='ivory'?'selected':''}>Warm Ivory (#FBF7F0)</option>
            <option value="champagne" ${val==='champagne'?'selected':''}>Champagne Sand (#F0E5D1)</option>
            <option value="marble" ${val==='marble'?'selected':''}>Gold-Veined Marble</option>
            <option value="espresso" ${val==='espresso'?'selected':''}>Deep Espresso Brown (#2B2118)</option>
        </select></div>`;
}

function linesInput(idx, key, label) {
    const val = esc((sections[idx][key] || []).join('\n'));
    return `<div><label class="block text-[11px] text-stone-400 mb-1">${label} (one per line)</label>
        <textarea rows="3" oninput="updateLines(${idx}, '${key}', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white focus:border-amber-500 focus:outline-none">${val}</textarea></div>`;
}

function renderFields(idx, sec) {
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
            <div class="p-2 rounded-lg bg-stone-950/60 border border-stone-800 space-y-1.5">
                <div class="text-[10px] font-bold text-amber-400 uppercase">Card ${n}</div>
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
    if (t === 'home_stories' || t === 'about_faculty') {
        return fieldInput(idx, 'heading', 'Section Heading');
    }
    if (t === 'home_faq_contact') {
        return [
            fieldInput(idx, 'faq_heading', 'FAQ Heading'),
            fieldInput(idx, 'card_heading', 'Admissions Card Heading'),
            fieldInput(idx, 'card_subtitle', 'Admissions Card Subtitle', 'textarea'),
        ].join('');
    }
    if (t === 'about_hero') {
        return [fieldInput(idx, 'eyebrow', 'Eyebrow'), fieldInput(idx, 'heading', 'Headline'), fieldInput(idx, 'body', 'Story Paragraph', 'textarea')].join('');
    }
    if (t === 'about_pillars') {
        return [1, 2, 3].map(n => `
            <div class="p-2 rounded-lg bg-stone-950/60 border border-stone-800 space-y-1.5">
                <div class="text-[10px] font-bold text-amber-400 uppercase">Pillar ${n}</div>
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
    if (t === 'contact_form_section') {
        return fieldInput(idx, 'card_heading', 'Studio Card Heading');
    }
    if (t === 'courses_catalogue' || t === 'blog_grid') {
        return `<div class="text-[11px] text-stone-400">Dynamic database catalogue/grid. Toggle visibility, reorder, or add custom sections above/below it.</div>`;
    }
    // Free-session built-in types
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
    if (t === 'testimonials') {
        return [fieldInput(idx, 'heading', 'Heading'), fieldInput(idx, 'subtitle', 'Subtitle')].join('');
    }
    // Custom Widgets
    if (t === 'custom_text') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            fieldInput(idx, 'body', 'Content', 'textarea'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`,
            bgSelect(idx),
        ].join('');
    }
    if (t === 'custom_image_text') {
        const pos = sec.image_position || 'left';
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            fieldInput(idx, 'body', 'Content', 'textarea'),
            mediaInput(idx, 'image', 'Image', 'image/*'),
            `<div><label class="block text-[11px] text-stone-400 mb-1">Image Side</label>
                <select onchange="updateField(${idx}, 'image_position', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white">
                    <option value="left" ${pos==='left'?'selected':''}>Left</option>
                    <option value="right" ${pos==='right'?'selected':''}>Right</option>
                </select></div>`,
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`,
            bgSelect(idx),
        ].join('');
    }
    if (t === 'custom_video') {
        return [
            fieldInput(idx, 'eyebrow', 'Eyebrow'),
            fieldInput(idx, 'heading', 'Heading'),
            fieldInput(idx, 'subtitle', 'Subtitle', 'textarea'),
            mediaInput(idx, 'video_url', 'Video (Upload MP4/WebM or paste YouTube/Vimeo URL)', 'video/mp4,video/webm,video/quicktime'),
            bgSelect(idx),
        ].join('');
    }
    if (t === 'custom_gallery') {
        const cols = sec.columns || '3';
        return [
            fieldInput(idx, 'heading', 'Gallery Heading'),
            fieldInput(idx, 'subtitle', 'Subtitle'),
            linesInput(idx, 'images', 'Image URLs'),
            `<div>
                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-amber-500/20 border border-amber-500/40 text-amber-300 text-[11px] font-semibold cursor-pointer hover:bg-amber-500/30">
                    + Upload Photo to Gallery
                    <input type="file" accept="image/*" class="hidden" onchange="uploadMediaFile(${idx}, 'images', this, true)">
                </label>
                <span class="upload-status text-[10px] text-amber-400 ml-2"></span>
            </div>`,
            `<div><label class="block text-[11px] text-stone-400 mb-1">Columns</label>
                <select onchange="updateField(${idx}, 'columns', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white">
                    <option value="3" ${cols==='3'?'selected':''}>3 Columns</option>
                    <option value="2" ${cols==='2'?'selected':''}>2 Columns</option>
                </select></div>`,
            bgSelect(idx),
        ].join('');
    }
    if (t === 'custom_cta') {
        return [
            fieldInput(idx, 'heading', 'Heading'),
            fieldInput(idx, 'subtitle', 'Subtitle', 'textarea'),
            `<div class="grid grid-cols-2 gap-2">${fieldInput(idx, 'cta_text', 'Button Text')}${fieldInput(idx, 'cta_url', 'Button URL')}</div>`,
            bgSelect(idx),
        ].join('');
    }
    if (t === 'custom_divider') {
        return bgSelect(idx);
    }
    return '';
}

function renderBuilder() {
    const container = document.getElementById('sections-accordion');
    if (sections.length === 0) {
        container.innerHTML = `<div class="p-6 text-center text-xs text-stone-400 border border-dashed border-stone-700 rounded-xl">No sections on this page. Click <strong>+ Add Section</strong> above to build your page.</div>`;
        syncJson();
        return;
    }

    container.innerHTML = sections.map((sec, idx) => {
        const isOpen = idx === openIndex;
        return `
        <div class="rounded-xl border ${sec.enabled ? 'border-stone-800 bg-stone-900/90' : 'border-stone-800/50 bg-stone-900/40 opacity-65'}">
            <div class="px-3 py-2.5 flex items-center justify-between gap-2">
                <button type="button" onclick="openIndex = (${idx} === openIndex ? -1 : ${idx}); renderBuilder();"
                        class="flex items-center gap-2 text-left flex-1 min-w-0 cursor-pointer">
                    <span class="text-amber-400 text-xs">${isOpen ? '▾' : '▸'}</span>
                    <span class="font-semibold text-xs text-white truncate">${esc(sec.label || sec.type)}</span>
                </button>
                <div class="flex items-center gap-1 flex-shrink-0">
                    <button type="button" onclick="moveSection(${idx}, -1)" title="Move up" class="px-1.5 py-1 rounded bg-stone-800 text-[10px] hover:bg-stone-700 cursor-pointer">↑</button>
                    <button type="button" onclick="moveSection(${idx}, 1)" title="Move down" class="px-1.5 py-1 rounded bg-stone-800 text-[10px] hover:bg-stone-700 cursor-pointer">↓</button>
                    <button type="button" onclick="duplicateSection(${idx})" title="Duplicate" class="px-1.5 py-1 rounded bg-stone-800 text-[10px] hover:bg-stone-700 cursor-pointer">❐</button>
                    <button type="button" onclick="toggleSection(${idx})" title="Show/Hide"
                            class="px-2 py-1 rounded text-[10px] font-bold cursor-pointer ${sec.enabled ? 'bg-emerald-900/60 text-emerald-300' : 'bg-stone-800 text-stone-400'}">
                        ${sec.enabled ? 'On' : 'Off'}
                    </button>
                    <button type="button" onclick="removeSection(${idx})" title="Remove section"
                            class="px-1.5 py-1 rounded bg-rose-950/70 text-rose-300 text-[10px] hover:bg-rose-900 cursor-pointer">&times;</button>
                </div>
            </div>
            ${isOpen ? `<div class="px-3 pb-3 pt-2 border-t border-stone-800 space-y-2.5">
                ${fieldInput(idx, 'label', 'Section Label (Admin Only)')}
                ${renderFields(idx, sec)}
            </div>` : ''}
        </div>`;
    }).join('');
    syncJson();
}

renderBuilder();
</script>
@endsection
