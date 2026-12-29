@extends('layouts.app')

@section('title', ($course->meta_title ?: $course->title) . ' — RDH Academy')
@section('meta_description', $course->meta_description ?: strip_tags((string) $course->short_description))

@push('datalayer')
<script>
window.dataLayer = window.dataLayer || [];
window.dataLayer.push({ ecommerce: null });
window.dataLayer.push(@json(app(\App\Services\DataLayerService::class)->viewItem($course)));
</script>
@endpush

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $totalLessons = $course->modules->sum(fn ($m) => $m->lessons->count());
    $totalMinutes = (int) round($course->modules->sum(fn ($m) => $m->lessons->sum('duration_seconds')) / 60);
    $accessText = $course->access_duration_days ? __(':days days access', ['days' => $course->access_duration_days]) : __('Lifetime access');
    $user = auth()->user();
    $hasCourseAccess = $user && (
        $user->isStaff() || $user->enrollments()
            ->where('course_id', $course->id)
            ->whereIn('status', ['active', 'completed'])
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists()
    );
@endphp

{{-- 1. Hero Split (Champagne Editorial Layout) --}}
<section class="rdh-hero-bg border-b border-[#E3D2B4] py-12 sm:py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-6 space-y-5">
            <div class="text-xs text-[#7B6B58] tracking-[0.06em]">
                <a href="{{ route('courses.index') }}" class="hover:text-[#A8844A] transition">{{ __('Courses') }}</a>
                <span class="mx-1.5">/</span>
                <a href="{{ route('courses.index', ['category' => $course->category->slug]) }}" class="hover:text-[#A8844A] transition">{{ __($course->category->name) }}</a>
            </div>

            <div class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A]">
                {{ __($course->courseType->name) }} &middot; {{ __($course->level) }}
            </div>

            <h1 class="font-editorial font-serif text-[clamp(34px,4.8vw,54px)] font-semibold text-[#2B2118] leading-[1.1]">
                {{ $course->title }}
            </h1>

            @if($course->short_description)
                <div class="rdh-rich-content text-[#7B6B58] text-sm sm:text-base leading-relaxed max-w-none">
                    {!! $course->short_description !!}
                </div>
            @endif

            @php
                $initialVariant = $course->variants->first();
                $initialPriceLabel = $initialVariant
                    ? $currency . number_format($initialVariant->effectivePrice())
                    : $course->priceRangeLabel($currency);
            @endphp

            <form method="POST" action="{{ route('cart.add', $course) }}" class="bg-[#FFFDF9] border-2 border-[#A8844A]/60 shadow-sm p-5 sm:p-6 space-y-4 max-w-xl">
                @csrf

                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E3D2B4]">
                    <div>
                        <div class="text-[11px] font-semibold uppercase tracking-[0.18em] text-[#A8844A]">
                            {{ __('Course Fee & Options') }}
                        </div>
                        <div class="flex flex-wrap items-baseline gap-2.5 mt-1">
                            <span id="course-price-display" class="font-serif text-3xl sm:text-4xl font-semibold text-[#2B2118]">
                                {{ $initialPriceLabel }}
                            </span>
                            @if(!$course->hasPriceRange() && $course->hasDiscount())
                                <span class="text-sm text-[#7B6B58] line-through">{{ $currency }}{{ number_format($course->regular_price) }}</span>
                                <span class="px-2.5 py-0.5 bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] text-[11px] tracking-[0.1em] uppercase font-semibold">
                                    {{ __('Save') }} {{ $course->discountPercent() }}%
                                </span>
                            @endif
                        </div>
                    </div>
                    @if($initialVariant)
                        <div id="selected-variant-badge" class="px-3 py-1 bg-[#F0E5D1] border border-[#A8844A]/40 text-[#2B2118] text-xs font-medium">
                            {{ __('Selected') }}: <span id="selected-variant-label" class="font-semibold text-[#A8844A]">{{ $initialVariant->name }}</span>
                        </div>
                    @endif
                </div>

                @if($course->variants->isNotEmpty() || $course->batches->isNotEmpty())
                    <div class="space-y-4">
                        @if($course->variants->isNotEmpty() && !empty($course->attributes))
                            <input type="hidden" name="course_variant_id" id="selected-variant-id" value="{{ $initialVariant->id }}">
                            @php
                                $isSingleAttr = count($course->attributes) === 1;
                                $variantPayload = $course->variants->map(fn ($v) => [
                                    'id' => $v->id,
                                    'name' => $v->name,
                                    'attribute_values' => $v->attribute_values ?? [],
                                    'price_label' => $currency . number_format($v->effectivePrice()),
                                ])->values();
                            @endphp
                            @foreach($course->attributes as $attr)
                                <div class="space-y-2">
                                    <div class="text-[11px] tracking-[0.14em] uppercase font-semibold text-[#2B2118]">
                                        {{ __('Choose') }} {{ __($attr['name']) }}
                                    </div>
                                    <div class="grid {{ $isSingleAttr ? 'sm:grid-cols-2' : 'grid-cols-2 sm:grid-cols-3' }} gap-2.5" data-attr-group="{{ $attr['name'] }}">
                                        @foreach($attr['values'] ?? [] as $vIdx => $val)
                                            @php
                                                $matchedForSingle = $isSingleAttr
                                                    ? $course->variants->first(fn ($v) => (($v->attribute_values ?? [])[$attr['name']] ?? null) === $val)
                                                    : null;
                                            @endphp
                                            <button type="button"
                                                    data-attr-name="{{ $attr['name'] }}"
                                                    data-attr-value="{{ $val }}"
                                                    onclick="selectCourseAttr(this)"
                                                    class="attr-pill text-left px-3.5 py-2.5 border-2 transition cursor-pointer flex items-center justify-between gap-2 {{ $vIdx === 0 ? 'bg-[#2B2118] text-[#FBF7F0] border-[#A8844A]' : 'bg-[#FBF7F0] text-[#2B2118] border-[#E3D2B4] hover:border-[#A8844A]' }}">
                                                <span class="text-xs font-medium leading-snug">{{ $val }}</span>
                                                @if($matchedForSingle)
                                                    <span class="attr-price shrink-0 font-serif text-base font-semibold {{ $vIdx === 0 ? 'text-[#DCC38B]' : 'text-[#A8844A]' }}">
                                                        {{ $currency }}{{ number_format($matchedForSingle->effectivePrice()) }}
                                                    </span>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                            <script>
                            const rdhVariants = @json($variantPayload);
                            const selectedAttrs = {};
                            document.querySelectorAll('[data-attr-group]').forEach(g => {
                                const first = g.querySelector('.attr-pill');
                                if (first) selectedAttrs[first.dataset.attrName] = first.dataset.attrValue;
                            });
                            function matchVariant() {
                                const match = rdhVariants.find(v => {
                                    const av = v.attribute_values || {};
                                    return Object.keys(selectedAttrs).every(k => av[k] === selectedAttrs[k]);
                                });
                                if (match) {
                                    document.getElementById('selected-variant-id').value = match.id;
                                    document.getElementById('course-price-display').textContent = match.price_label;
                                    const lbl = document.getElementById('selected-variant-label');
                                    if (lbl) lbl.textContent = match.name;
                                }
                            }
                            function selectCourseAttr(btn) {
                                const name = btn.dataset.attrName;
                                selectedAttrs[name] = btn.dataset.attrValue;
                                btn.closest('[data-attr-group]').querySelectorAll('.attr-pill').forEach(p => {
                                    p.className = 'attr-pill text-left px-3.5 py-2.5 border-2 transition cursor-pointer flex items-center justify-between gap-2 bg-[#FBF7F0] text-[#2B2118] border-[#E3D2B4] hover:border-[#A8844A]';
                                    const priceEl = p.querySelector('.attr-price');
                                    if (priceEl) {
                                        priceEl.classList.remove('text-[#DCC38B]');
                                        priceEl.classList.add('text-[#A8844A]');
                                    }
                                });
                                btn.className = 'attr-pill text-left px-3.5 py-2.5 border-2 transition cursor-pointer flex items-center justify-between gap-2 bg-[#2B2118] text-[#FBF7F0] border-[#A8844A]';
                                const activePriceEl = btn.querySelector('.attr-price');
                                if (activePriceEl) {
                                    activePriceEl.classList.remove('text-[#A8844A]');
                                    activePriceEl.classList.add('text-[#DCC38B]');
                                }
                                matchVariant();
                            }
                            document.addEventListener('DOMContentLoaded', matchVariant);
                            </script>
                        @elseif($course->variants->isNotEmpty())
                            <div class="space-y-2">
                                <div class="text-[11px] tracking-[0.14em] uppercase font-semibold text-[#2B2118]">
                                    {{ __('Select Package / Pricing Option') }}
                                </div>
                                <input type="hidden" name="course_variant_id" id="selected-variant-id" value="{{ $initialVariant->id }}">
                                <div class="grid sm:grid-cols-2 gap-2.5" id="variant-card-group">
                                    @foreach($course->variants as $vIdx => $variant)
                                        <button type="button"
                                                data-variant-id="{{ $variant->id }}"
                                                data-variant-name="{{ $variant->name }}"
                                                data-price="{{ $currency }}{{ number_format($variant->effectivePrice()) }}"
                                                onclick="selectVariantCard(this)"
                                                class="variant-card text-left px-3.5 py-2.5 border-2 transition cursor-pointer flex items-center justify-between gap-2 {{ $vIdx === 0 ? 'bg-[#2B2118] text-[#FBF7F0] border-[#A8844A]' : 'bg-[#FBF7F0] text-[#2B2118] border-[#E3D2B4] hover:border-[#A8844A]' }}">
                                            <span class="text-xs font-medium leading-snug">{{ $variant->name }}</span>
                                            <span class="variant-price shrink-0 font-serif text-base font-semibold {{ $vIdx === 0 ? 'text-[#DCC38B]' : 'text-[#A8844A]' }}">
                                                {{ $currency }}{{ number_format($variant->effectivePrice()) }}
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                            <script>
                            function selectVariantCard(btn) {
                                document.getElementById('selected-variant-id').value = btn.dataset.variantId;
                                document.getElementById('course-price-display').textContent = btn.dataset.price;
                                const lbl = document.getElementById('selected-variant-label');
                                if (lbl) lbl.textContent = btn.dataset.variantName;
                                document.querySelectorAll('#variant-card-group .variant-card').forEach(c => {
                                    c.className = 'variant-card text-left px-3.5 py-2.5 border-2 transition cursor-pointer flex items-center justify-between gap-2 bg-[#FBF7F0] text-[#2B2118] border-[#E3D2B4] hover:border-[#A8844A]';
                                    const p = c.querySelector('.variant-price');
                                    if (p) { p.classList.remove('text-[#DCC38B]'); p.classList.add('text-[#A8844A]'); }
                                });
                                btn.className = 'variant-card text-left px-3.5 py-2.5 border-2 transition cursor-pointer flex items-center justify-between gap-2 bg-[#2B2118] text-[#FBF7F0] border-[#A8844A]';
                                const activeP = btn.querySelector('.variant-price');
                                if (activeP) { activeP.classList.remove('text-[#A8844A]'); activeP.classList.add('text-[#DCC38B]'); }
                            }
                            </script>
                        @endif
                        @if($course->batches->isNotEmpty())
                            <div class="space-y-1.5">
                                <label class="block text-[11px] tracking-[0.14em] uppercase font-semibold text-[#2B2118]">{{ __('Select Batch') }}</label>
                                <select name="batch_id" class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-xs text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                                    @foreach($course->batches as $batch)
                                        <option value="{{ $batch->id }}">{{ $batch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button type="submit" class="rdh-btn-gold cursor-pointer">
                        {{ __($pageConfig['cta_button_text'] ?? 'Enroll now') }} &rarr;
                    </button>
                </div>
            </form>

            @if($hasCourseAccess)
                <div class="flex flex-wrap items-center gap-3 text-xs text-[#7B6B58] pt-1">
                    <span>
                        {{ __('Already enrolled?') }}
                        <a href="{{ route('learn.player', $course->slug) }}" class="font-medium text-[#A8844A] underline hover:text-[#2B2118]">
                            {{ __('Go to course player') }} &rarr;
                        </a>
                    </span>
                    @if($course->drive_link)
                        <a href="{{ route('learn.course.drive', $course->slug) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-[#FFFDF9] border border-[#A8844A]/60 text-[#2B2118] font-medium hover:border-[#A8844A] hover:text-[#A8844A] transition">
                            <span>{{ $course->drive_link_title ?: __('Product List / Drive') }}</span>
                            <span aria-hidden="true">&nearr;</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <div class="lg:col-span-6">
            <div data-rdh-zoom-frame class="rdh-zoom-frame relative overflow-hidden bg-gradient-to-br from-[#E6D2B2] to-[#B68E58] shadow-md aspect-square max-w-[460px] mx-auto border border-[#E3D2B4] outline outline-1 outline-[#DCC38B] -outline-offset-[10px]">
                @if($course->thumbnail)
                    <img src="{{ asset('storage/' . $course->thumbnail) }}" alt="{{ $course->title }}" class="w-full h-full object-cover rdh-zoom-img">
                    <span data-rdh-zoom-badge class="rdh-zoom-badge lg:hidden">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M21 21l-4.35-4.35M11 8v6M8 11h6"/></svg>
                        <span data-rdh-zoom-label>{{ __('Tap to zoom') }}</span>
                    </span>
                @else
                    <div class="w-full h-full flex items-center justify-center p-8 text-center">
                        <span class="font-serif text-3xl font-medium text-white">{{ $course->title }}</span>
                    </div>
                @endif
                <div class="absolute bottom-5 left-5 px-4 py-2 bg-[#FFFDF9]/95 backdrop-blur border border-[#E3D2B4] text-[#2B2118] text-xs font-medium tracking-[0.06em] pointer-events-none">
                    {{ __(':count video lessons', ['count' => $totalLessons]) }} &middot; {{ $accessText }}
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 2. 4-Column Metadata Strip --}}
@if($pageConfig['show_meta_bar'])
<section class="bg-[#FFFDF9] border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-[#E3D2B4]">
        <div class="py-5 px-4">
            <div class="text-[11px] uppercase tracking-[0.14em] text-[#7B6B58]">{{ __('Instructor') }}</div>
            <div class="font-medium text-sm text-[#2B2118] mt-1">{{ $course->instructor?->name ?? __('RDH Faculty') }}</div>
        </div>
        <div class="py-5 px-4">
            <div class="text-[11px] uppercase tracking-[0.14em] text-[#7B6B58]">{{ __('Format') }}</div>
            <div class="font-medium text-sm text-[#2B2118] mt-1">{{ $course->delivery_format ?: __('HD video + support') }}</div>
        </div>
        <div class="py-5 px-4">
            <div class="text-[11px] uppercase tracking-[0.14em] text-[#7B6B58]">{{ __('Access') }}</div>
            <div class="font-medium text-sm text-[#2B2118] mt-1">{{ $course->access_duration_days ? __(':days days', ['days' => $course->access_duration_days]) : __('Lifetime') }}</div>
        </div>
        <div class="py-5 px-4">
            <div class="text-[11px] uppercase tracking-[0.14em] text-[#7B6B58]">{{ __('Certificate') }}</div>
            <div class="font-medium text-sm text-[#2B2118] mt-1">{{ __($pageConfig['certificate_label']) }}</div>
        </div>
    </div>
</section>
@endif

{{-- 3. What You Get / Hands-on Skills & Course Overview --}}
@if($pageConfig['show_what_you_get'])
<section class="bg-[#FBF7F0] py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <div class="grid lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-24">
                <div class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A]">{{ __($pageConfig['what_you_get_eyebrow']) }}</div>
                <h2 class="font-serif text-3xl sm:text-4xl font-medium text-[#2B2118] leading-tight">{{ __($pageConfig['what_you_get_heading']) }}</h2>

                @if(!empty($course->target_audience))
                    <div class="pt-2 space-y-2">
                        <div class="text-xs font-medium uppercase tracking-[0.12em] text-[#2B2118]">{{ __('Who it is for') }}</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($course->target_audience as $aud)
                                <span class="px-3.5 py-1.5 bg-[#FFFDF9] border border-[#E3D2B4] text-xs text-[#7B6B58]">{{ $aud }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-7">
                @if(!empty($course->learning_outcomes))
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach($course->learning_outcomes as $idx => $outcome)
                            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-5 space-y-2">
                                <div class="text-lg font-medium text-[#A8844A] font-serif">{{ sprintf('%02d', $idx + 1) }}</div>
                                <div class="text-sm text-[#2B2118] leading-relaxed">{{ $outcome }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        @if(!empty($course->description))
            @php
                $rawDesc = (string) $course->description;
                $isLongDesc = mb_strlen(strip_tags($rawDesc)) > 550;
            @endphp
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 sm:p-9 space-y-3">
                <div class="text-[11px] font-medium uppercase tracking-[0.18em] text-[#A8844A]">{{ __('Course Overview & Syllabus Details') }}</div>
                <div id="course-desc-box"
                     class="rdh-rich-content text-sm text-[#7B6B58] leading-relaxed max-w-none {{ $isLongDesc ? 'max-h-72 overflow-hidden relative' : '' }}">
                    {!! str_contains($rawDesc, '<') ? $rawDesc : nl2br(e($rawDesc)) !!}
                    @if($isLongDesc)
                        <div id="course-desc-fade" class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-[#FFFDF9] to-transparent"></div>
                    @endif
                </div>
                @if($isLongDesc)
                    <button type="button" onclick="toggleCourseDesc(this)" class="text-xs font-medium tracking-[0.1em] uppercase text-[#A8844A] hover:underline pt-1 cursor-pointer">
                        {{ __('Read full details') }} &darr;
                    </button>
                @endif
            </div>
        @endif
    </div>
</section>
<script>
function toggleCourseDesc(btn) {
    const box = document.getElementById('course-desc-box');
    const fade = document.getElementById('course-desc-fade');
    const expanded = box.classList.toggle('max-h-72');
    box.classList.toggle('overflow-hidden', expanded);
    if (fade) fade.classList.toggle('hidden', !expanded);
    btn.innerHTML = expanded ? @json(__('Read full details') . ' &darr;') : @json(__('Show less') . ' &uarr;');
}
</script>
@endif

{{-- 4. Espresso Brown Curriculum Band --}}
@if($pageConfig['show_curriculum'] && $course->modules->isNotEmpty())
<section class="bg-[#2B2118] text-[#F3E8D4] py-16 border-y border-[#A8844A]/30">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        @foreach($course->modules as $module)
            @php
                $modMinutes = (int) round($module->lessons->sum('duration_seconds') / 60);
            @endphp
            <div class="grid lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-4 space-y-2">
                    <div class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#DCC38B]">{{ __($pageConfig['curriculum_eyebrow']) }}</div>
                    <h2 class="font-serif text-2xl sm:text-3xl font-medium text-[#FBF7F0] leading-snug">{{ $module->title }}</h2>
                    <p class="text-xs text-[#CDBB9C]">
                        {{ $module->lessons->count() }} {{ __(\Illuminate\Support\Str::plural('lesson', $module->lessons->count())) }}
                        @if($modMinutes > 0) &middot; {{ __('about :minutes minutes', ['minutes' => $modMinutes]) }} @endif
                    </p>
                </div>

                <div class="lg:col-span-8 divide-y divide-[#A8844A]/20 border-t border-b border-[#A8844A]/20">
                    @foreach($module->lessons as $lIdx => $lesson)
                        <div class="py-4 flex items-center justify-between gap-4 text-sm">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <span class="w-7 h-7 rounded-full bg-[#A8844A] text-white font-medium text-xs flex items-center justify-center flex-shrink-0">
                                    {{ $lIdx + 1 }}
                                </span>
                                <span class="font-normal text-[#FBF7F0] truncate">{{ $lesson->title }}</span>
                                @if($lesson->is_preview)
                                    <span class="px-2.5 py-0.5 bg-[#DCC38B] text-[#2B2118] text-[10px] tracking-[0.08em] uppercase font-medium flex-shrink-0">{{ __('Free preview') }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3 text-xs text-[#CDBB9C] flex-shrink-0">
                                <span>{{ $lesson->formattedDuration() }}</span>
                                @if($lesson->is_preview && auth()->check())
                                    <a href="{{ route('learn.player', [$course->slug, $lesson->slug]) }}" class="text-[#DCC38B] font-medium hover:underline">{{ __('Watch') }}</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- 5. Your Instructor Section --}}
@if($pageConfig['show_instructor'] && $course->instructor)
<section class="rdh-marble-bg py-16 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-12 gap-10 items-center">
        <div class="md:col-span-4 flex justify-center">
            <div data-rdh-zoom-frame class="rdh-zoom-frame relative w-full max-w-[280px] aspect-[3/4] rounded-t-full rounded-b-[6px] overflow-hidden bg-[#2B2118] outline outline-1 outline-[#A8844A] outline-offset-[8px]">
                @if($course->instructor->photo)
                    <img src="{{ asset('storage/' . $course->instructor->photo) }}" alt="{{ $course->instructor->name }}" class="w-full h-full object-cover rdh-zoom-img">
                @else
                    <img src="{{ asset('images/founder-award-2025.webp') }}" alt="{{ $course->instructor->name }}" class="w-full h-full object-cover rdh-zoom-img">
                @endif
                <span data-rdh-zoom-badge class="rdh-zoom-badge lg:hidden" style="top: auto; bottom: 12px; right: 50%; transform: translateX(50%);">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M21 21l-4.35-4.35M11 8v6M8 11h6"/></svg>
                    <span data-rdh-zoom-label>{{ __('Tap to zoom') }}</span>
                </span>
            </div>
        </div>
        <div class="md:col-span-8 space-y-3">
            <div class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A]">{{ __('Your Instructor') }}</div>
            <h2 class="font-serif text-3xl sm:text-4xl font-medium text-[#2B2118]">{{ $course->instructor->name }}</h2>
            <div class="text-xs tracking-[0.12em] uppercase font-medium text-[#A8844A]">{{ $course->instructor->title }}</div>
            <p class="text-sm text-[#7B6B58] leading-relaxed max-w-2xl">{{ $course->instructor->bio }}</p>
        </div>
    </div>
</section>
@endif

{{-- 6. Questions, Answered (2-Column FAQs) --}}
@if($pageConfig['show_faqs'] && !empty($course->faqs))
<section class="bg-[#F0E5D1] py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <h2 class="font-serif text-3xl font-medium text-[#2B2118]">{{ $pageConfig['faq_heading'] }}</h2>
        <div class="grid md:grid-cols-2 gap-4">
            @foreach($course->faqs as $faq)
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 space-y-1.5">
                    <div class="font-medium text-sm text-[#2B2118]">{{ $faq['q'] ?? '' }}</div>
                    <div class="rdh-rich-content text-xs text-[#7B6B58] leading-relaxed">{!! $faq['a'] ?? '' !!}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 7. Bottom CTA Banner --}}
@if($pageConfig['show_bottom_cta'])
<section class="bg-[#FBF7F0] py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-[#2B2118] text-[#F3E8D4] border border-[#A8844A]/40 px-8 py-9 flex flex-wrap items-center justify-between gap-6">
            <div>
                <h2 class="font-serif text-2xl sm:text-3xl font-medium text-[#FBF7F0]">{{ $pageConfig['cta_heading'] }}</h2>
                <p class="text-xs sm:text-sm text-[#CDBB9C] mt-1">
                    {{ $course->title }} &middot; {{ $course->effectivePrice() > 0 ? $currency . number_format($course->effectivePrice()) : __('Free') }} &middot; {{ $accessText }}
                </p>
            </div>
            <form method="POST" action="{{ route('cart.add', $course) }}">
                @csrf
                <button type="submit" class="rdh-btn-gold cursor-pointer">
                    {{ __($pageConfig['cta_button_text'] ?? 'Enroll now') }}
                </button>
            </form>
        </div>
    </div>
</section>
@endif

<style>
    .rdh-zoom-frame {
        cursor: zoom-in;
        touch-action: manipulation;
        user-select: none;
    }
    .rdh-zoom-frame.is-zoomed {
        cursor: zoom-out;
    }
    .rdh-zoom-img {
        transition: transform .42s cubic-bezier(.2,.8,.2,1);
        will-change: transform;
    }
    @media (hover: hover) and (pointer: fine) {
        .rdh-zoom-frame:hover .rdh-zoom-img {
            transform: scale(1.06);
        }
    }
    .rdh-zoom-frame.is-zoomed .rdh-zoom-img {
        transform: scale(1.18) !important;
    }
    .rdh-zoom-badge {
        position: absolute;
        top: 14px;
        right: 14px;
        z-index: 10;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 11px;
        border-radius: 9999px;
        background: rgba(43, 33, 24, 0.82);
        backdrop-filter: blur(6px);
        border: 1px solid rgba(220, 195, 139, 0.45);
        color: #DCC38B;
        font-size: 11px;
        font-weight: 500;
        letter-spacing: 0.03em;
        pointer-events: none;
        white-space: nowrap;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.25);
        transition: opacity .25s ease;
    }
</style>

<script>
(() => {
    const tapLabel = @json(__('Tap to zoom'));
    const resetLabel = @json(__('Tap to reset zoom'));
    const frames = document.querySelectorAll('[data-rdh-zoom-frame]');
    if (!frames.length) return;

    frames.forEach((frame) => {
        const img = frame.querySelector('.rdh-zoom-img');
        if (!img) return;
        const label = frame.querySelector('[data-rdh-zoom-label]');

        frame.addEventListener('click', (e) => {
            e.stopPropagation();
            const zoomed = frame.classList.toggle('is-zoomed');
            if (label) {
                label.textContent = zoomed ? resetLabel : tapLabel;
            }
        });
    });

    document.addEventListener('click', (e) => {
        frames.forEach((frame) => {
            if (!frame.contains(e.target) && frame.classList.contains('is-zoomed')) {
                frame.classList.remove('is-zoomed');
                const label = frame.querySelector('[data-rdh-zoom-label]');
                if (label) label.textContent = tapLabel;
            }
        });
    });
})();
</script>
@endsection
