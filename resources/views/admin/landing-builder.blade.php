@extends('layouts.admin')

@section('title', 'Landing Page Builder')
@section('heading', 'Elementor-Style Landing Page Section Editor')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div class="text-xs text-stone-600">
        Customize, reorder, show/hide, and style each section of <strong>/free-session</strong>. Click <strong>Publish Changes</strong> to update the live page.
    </div>
    <div class="flex items-center gap-2">
        <button type="button" onclick="setPreviewMode('desktop')" id="btn-desktop" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-stone-950 text-amber-400">Desktop</button>
        <button type="button" onclick="setPreviewMode('mobile')" id="btn-mobile" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-stone-300 text-stone-700">Mobile</button>
        <a href="{{ route('free-session.show') }}" target="_blank" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-stone-300 hover:bg-stone-50">Open Live Page &nearr;</a>
        <form method="POST" action="{{ route('admin.landing-builder.reset') }}" onsubmit="return rdhConfirmForm(event, 'Reset all landing page sections to default?');">
            @csrf
            <button class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-800 border border-rose-200 hover:bg-rose-100">Reset Default</button>
        </form>
    </div>
</div>

<div class="grid lg:grid-cols-12 gap-5 items-start">
    {{-- Left Elementor-style Inspector --}}
    <form method="POST" action="{{ route('admin.landing-builder.save') }}" enctype="multipart/form-data" id="builder-form"
          class="lg:col-span-5 bg-stone-950 text-stone-100 rounded-2xl border border-amber-500/25 p-4 space-y-3 shadow-xl">
        @csrf
        <input type="hidden" name="sections_json" id="sections_json">

        <div class="flex items-center justify-between pb-3 border-b border-stone-800">
            <div>
                <div class="text-xs uppercase tracking-widest text-amber-400 font-bold">RDH Visual Builder</div>
                <div class="text-xs text-stone-400">Drag/reorder sections & edit content</div>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 text-stone-950 font-bold text-xs hover:bg-amber-400 transition">
                Publish Changes
            </button>
        </div>

        <div id="sections-accordion" class="space-y-2.5 max-h-[72vh] overflow-y-auto pr-1"></div>
    </form>

    {{-- Right Live Preview Canvas --}}
    <div class="lg:col-span-7 bg-stone-200 rounded-2xl border border-stone-300 p-3 flex justify-center">
        <iframe id="preview-frame"
                src="{{ route('free-session.show') }}"
                class="w-full h-[78vh] bg-white rounded-xl border border-stone-300 shadow-inner transition-all duration-300"></iframe>
    </div>
</div>

<script>
const initialSections = @json($sections);
let sections = JSON.parse(JSON.stringify(initialSections));
let openIndex = 0;

function esc(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function setPreviewMode(mode) {
    const frame = document.getElementById('preview-frame');
    const bd = document.getElementById('btn-desktop');
    const bm = document.getElementById('btn-mobile');
    if (mode === 'mobile') {
        frame.style.width = '390px';
        bm.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-stone-950 text-amber-400';
        bd.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-stone-300 text-stone-700';
    } else {
        frame.style.width = '100%';
        bd.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-stone-950 text-amber-400';
        bm.className = 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-white border border-stone-300 text-stone-700';
    }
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

function fieldInput(idx, key, label, type = 'text') {
    const val = esc(sections[idx][key] || '');
    if (type === 'textarea') {
        return `<div><label class="block text-[11px] text-stone-400 mb-1">${label}</label>
            <textarea rows="2" oninput="updateField(${idx}, '${key}', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white focus:border-amber-500 focus:outline-none">${val}</textarea></div>`;
    }
    return `<div><label class="block text-[11px] text-stone-400 mb-1">${label}</label>
        <input type="${type}" value="${val}" oninput="updateField(${idx}, '${key}', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white focus:border-amber-500 focus:outline-none"></div>`;
}

function linesInput(idx, key, label) {
    const val = esc((sections[idx][key] || []).join('\n'));
    return `<div><label class="block text-[11px] text-stone-400 mb-1">${label} (one per line)</label>
        <textarea rows="3" oninput="updateLines(${idx}, '${key}', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white focus:border-amber-500 focus:outline-none">${val}</textarea></div>`;
}

function renderFields(idx, sec) {
    if (sec.type === 'hero') {
        return [
            fieldInput(idx, 'badge', 'Top Badge'),
            fieldInput(idx, 'heading', 'Hero Heading'),
            fieldInput(idx, 'subtitle', 'Hero Subtitle', 'textarea'),
            fieldInput(idx, 'cta_text', 'Hero CTA Button Text'),
            fieldInput(idx, 'form_badge', 'Form Eyebrow Badge'),
            fieldInput(idx, 'form_title', 'Form Heading'),
            fieldInput(idx, 'form_subtitle', 'Form Subtitle', 'textarea'),
            fieldInput(idx, 'submit_text', 'Form Submit Button Text'),
            `<div><label class="block text-[11px] text-stone-400 mb-1">Background Style</label>
                <select onchange="updateField(${idx}, 'bg_style', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2.5 py-1.5 text-xs text-white">
                    <option value="obsidian_gold" ${sec.bg_style === 'obsidian_gold' ? 'selected' : ''}>Obsidian Black & Gold Gradient</option>
                    <option value="pure_black" ${sec.bg_style === 'pure_black' ? 'selected' : ''}>Pure Obsidian Black</option>
                    <option value="warm_charcoal" ${sec.bg_style === 'warm_charcoal' ? 'selected' : ''}>Warm Charcoal</option>
                </select></div>`
        ].join('');
    }
    if (sec.type === 'founder_intro') {
        return [
            fieldInput(idx, 'section_heading', 'Section Header'),
            fieldInput(idx, 'name', 'Founder Name'),
            fieldInput(idx, 'role', 'Role / Title'),
            fieldInput(idx, 'bio', 'Intro Bio', 'textarea'),
            linesInput(idx, 'bullets', 'Highlight Bullet Points'),
            fieldInput(idx, 'quote', 'Highlight Italic Quote', 'textarea'),
            fieldInput(idx, 'closing_1', 'Closing Paragraph 1', 'textarea'),
            fieldInput(idx, 'closing_2', 'Closing Paragraph 2', 'textarea'),
            `<div class="grid grid-cols-2 gap-2">
                <div><label class="block text-[11px] text-stone-400 mb-1">Image Position</label>
                    <select onchange="updateField(${idx}, 'image_position', this.value)" class="w-full rounded-lg bg-stone-900 border border-stone-700 px-2 py-1.5 text-xs text-white">
                        <option value="right" ${sec.image_position === 'right' ? 'selected' : ''}>Right</option>
                        <option value="left" ${sec.image_position === 'left' ? 'selected' : ''}>Left</option>
                    </select></div>
                ${fieldInput(idx, 'accent_color', 'Accent Color', 'color')}
            </div>`,
            fieldInput(idx, 'image', 'Image Path / URL'),
            `<div><label class="block text-[11px] text-stone-400 mb-1">Or Upload New Photo</label>
                <input type="file" name="founder_image_file" accept="image/*" class="w-full text-[11px] text-stone-300"></div>`
        ].join('');
    }
    if (sec.type === 'benefits') {
        return [
            fieldInput(idx, 'heading', 'Benefits Section Heading'),
            linesInput(idx, 'outcomes', 'Learning Outcomes'),
            fieldInput(idx, 'side_heading', 'Side Card Heading'),
            linesInput(idx, 'side_bullets', 'Side Card Bullets'),
            fieldInput(idx, 'side_cta', 'Side Card CTA Text'),
        ].join('');
    }
    if (sec.type === 'testimonials') {
        return [
            fieldInput(idx, 'heading', 'Testimonials Heading'),
            fieldInput(idx, 'subtitle', 'Testimonials Subtitle'),
        ].join('');
    }
    return '';
}

function renderBuilder() {
    const container = document.getElementById('sections-accordion');
    container.innerHTML = sections.map((sec, idx) => {
        const isOpen = idx === openIndex;
        return `
        <div class="rounded-xl border ${isOpen ? 'border-amber-500/60 bg-stone-900' : 'border-stone-800 bg-stone-900/60'} overflow-hidden">
            <div class="px-3 py-2.5 flex items-center justify-between gap-2">
                <button type="button" onclick="openIndex = ${isOpen ? -1 : idx}; renderBuilder();" class="text-left flex-1 text-xs font-semibold flex items-center gap-2 ${sec.enabled ? 'text-white' : 'text-stone-500 line-through'}">
                    <span class="text-amber-400">${isOpen ? '▾' : '▸'}</span>
                    <span>${esc(sec.label)}</span>
                </button>
                <div class="flex items-center gap-1 text-[11px]">
                    <button type="button" onclick="moveSection(${idx}, -1)" title="Move Up" class="px-1.5 py-0.5 rounded bg-stone-800 hover:bg-stone-700">↑</button>
                    <button type="button" onclick="moveSection(${idx}, 1)" title="Move Down" class="px-1.5 py-0.5 rounded bg-stone-800 hover:bg-stone-700">↓</button>
                    <button type="button" onclick="toggleSection(${idx})" title="Show/Hide" class="px-2 py-0.5 rounded ${sec.enabled ? 'bg-emerald-900/60 text-emerald-300' : 'bg-stone-800 text-stone-400'}">${sec.enabled ? 'Visible' : 'Hidden'}</button>
                </div>
            </div>
            ${isOpen ? `<div class="p-3 border-t border-stone-800 space-y-2.5">${renderFields(idx, sec)}</div>` : ''}
        </div>`;
    }).join('');
    syncJson();
}

document.addEventListener('DOMContentLoaded', () => {
    renderBuilder();
    document.getElementById('builder-form').addEventListener('submit', () => syncJson());
});
</script>
@endsection
