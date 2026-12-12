@extends('layouts.app')

@section('title', ($course->meta_title ?: $course->title) . ' — RDH Academy')
@section('meta_description', $course->meta_description ?: strip_tags((string) $course->short_description))

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $totalLessons = $course->modules->sum(fn ($m) => $m->lessons->count());
    $totalMinutes = (int) round($course->modules->sum(fn ($m) => $m->lessons->sum('duration_seconds')) / 60);
    $accessText = $course->access_duration_days ? $course->access_duration_days . ' days access' : 'Lifetime access';
    $enrolled = auth()->check() ? auth()->user()->enrollments()->where('course_id', $course->id)->first() : null;
@endphp

{{-- 1. Hero Split (Warm Cream Editorial Layout) --}}
<section class="bg-[#faf8f3] border-b border-stone-200/80 py-10 sm:py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-6 space-y-5">
            <div class="text-xs text-stone-500">
                <a href="{{ route('courses.index') }}" class="hover:underline">Courses</a>
                <span class="mx-1">/</span>
                <a href="{{ route('courses.index', ['category' => $course->category->slug]) }}" class="hover:underline">{{ $course->category->name }}</a>
            </div>

            <div class="text-[11px] font-bold uppercase tracking-widest text-amber-700">
                {{ $course->courseType->name }} · {{ $course->level }}
            </div>

            <h1 class="font-serif text-4xl sm:text-5xl font-bold text-stone-950 leading-[1.12]">
                {{ $course->title }}
            </h1>

            @if($course->short_description)
                <div class="rdh-rich-content text-stone-600 text-sm sm:text-base leading-relaxed max-w-none">
                    {!! $course->short_description !!}
                </div>
            @endif

            <div class="flex flex-wrap items-baseline gap-3 pt-1">
                <span id="course-price-display" class="text-3xl sm:text-4xl font-bold text-amber-700">
                    {{ $course->priceRangeLabel($currency) }}
                </span>
                @if(!$course->hasPriceRange() && $course->hasDiscount())
                    <span class="text-sm text-stone-400 line-through">{{ $currency }}{{ number_format($course->regular_price) }}</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">
                        Save {{ $course->discountPercent() }}%
                    </span>
                @endif
            </div>

            <form method="POST" action="{{ route('cart.add', $course) }}" class="space-y-3 pt-1">
                @csrf
                @if($course->variants->isNotEmpty() || $course->batches->isNotEmpty())
                    <div class="space-y-3 max-w-lg">
                        @if($course->variants->isNotEmpty() && !empty($course->attributes))
                            <input type="hidden" name="course_variant_id" id="selected-variant-id" value="{{ $course->variants->first()->id }}">
                            @foreach($course->attributes as $attr)
                                <div class="space-y-1.5">
                                    <div class="text-xs font-semibold text-stone-700">{{ $attr['name'] }}</div>
                                    <div class="flex flex-wrap gap-2" data-attr-group="{{ $attr['name'] }}">
                                        @foreach($attr['values'] ?? [] as $vIdx => $val)
                                            <button type="button"
                                                    data-attr-name="{{ $attr['name'] }}"
                                                    data-attr-value="{{ $val }}"
                                                    onclick="selectCourseAttr(this)"
                                                    class="attr-pill px-3 py-1.5 rounded-xl border text-xs font-semibold transition {{ $vIdx === 0 ? 'bg-stone-950 text-amber-400 border-stone-950' : 'bg-white text-stone-700 border-stone-300 hover:border-amber-500' }}">
                                                {{ $val }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                            @php
                                $variantPayload = $course->variants->map(fn ($v) => [
                                    'id' => $v->id,
                                    'attribute_values' => $v->attribute_values ?? [],
                                    'price_label' => $currency . number_format($v->effectivePrice()),
                                ])->values();
                            @endphp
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
                                }
                            }
                            function selectCourseAttr(btn) {
                                const name = btn.dataset.attrName;
                                selectedAttrs[name] = btn.dataset.attrValue;
                                btn.closest('[data-attr-group]').querySelectorAll('.attr-pill').forEach(p => {
                                    p.className = 'attr-pill px-3 py-1.5 rounded-xl border text-xs font-semibold transition bg-white text-stone-700 border-stone-300 hover:border-amber-500';
                                });
                                btn.className = 'attr-pill px-3 py-1.5 rounded-xl border text-xs font-semibold transition bg-stone-950 text-amber-400 border-stone-950';
                                matchVariant();
                            }
                            </script>
                        @elseif($course->variants->isNotEmpty())
                            <select name="course_variant_id" id="course-variant-select"
                                    onchange="const opt=this.selectedOptions[0]; if(opt && opt.dataset.price){ document.getElementById('course-price-display').textContent = opt.dataset.price; }"
                                    class="rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs">
                                <option value="" data-price="{{ $course->priceRangeLabel($currency) }}">Select package / price option...</option>
                                @foreach($course->variants as $variant)
                                    <option value="{{ $variant->id }}" data-price="{{ $currency }}{{ number_format($variant->effectivePrice()) }}">
                                        {{ $variant->name }} — {{ $currency }}{{ number_format($variant->effectivePrice()) }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                        @if($course->batches->isNotEmpty())
                            <select name="batch_id" class="rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs">
                                @foreach($course->batches as $batch)
                                    <option value="{{ $batch->id }}">{{ $batch->name }} ({{ $batch->availableSeats() }} seats)</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="px-6 py-3 rounded-xl bg-amber-500 text-stone-950 font-bold text-sm hover:bg-amber-400 transition">
                        {{ $pageConfig['cta_button_text'] ?? 'Enroll now' }}
                    </button>
                    <button type="submit" class="px-6 py-3 rounded-xl border border-stone-300 bg-white text-stone-900 font-semibold text-sm hover:bg-stone-50 transition">
                        Add to cart
                    </button>
                </div>
            </form>

            @if($enrolled && $enrolled->isAccessible())
                <div class="text-xs text-stone-600 pt-1">
                    Already enrolled?
                    <a href="{{ route('learn.player', $course->slug) }}" class="font-semibold text-emerald-700 underline hover:text-emerald-800">
                        Go to course player &rarr;
                    </a>
                </div>
            @endif
        </div>

        <div class="lg:col-span-6">
            <div class="relative rounded-3xl overflow-hidden bg-gradient-to-br from-stone-950 via-neutral-900 to-amber-950/70 shadow-xl aspect-[16/11] border border-stone-200">
                @if($course->thumbnail)
                    <img src="{{ asset('storage/' . $course->thumbnail) }}" alt="{{ $course->title }}" class="w-full h-full object-cover">
                @else
                    <div class="w-full h-full flex items-center justify-center p-8 text-center">
                        <span class="font-serif text-3xl font-bold text-amber-400">{{ $course->title }}</span>
                    </div>
                @endif
                <div class="absolute bottom-4 left-4 px-4 py-2 rounded-xl bg-white/95 backdrop-blur text-stone-900 text-xs font-semibold shadow">
                    {{ $totalLessons }} video lessons · {{ $accessText }}
                </div>
            </div>
        </div>
    </div>
</section>

{{-- 2. 4-Column Metadata Strip --}}
@if($pageConfig['show_meta_bar'])
<section class="bg-white border-b border-stone-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 lg:grid-cols-4 divide-y lg:divide-y-0 lg:divide-x divide-stone-200">
        <div class="py-5 px-4">
            <div class="text-xs text-stone-500">Instructor</div>
            <div class="font-semibold text-sm text-stone-900 mt-0.5">{{ $course->instructor?->name ?? 'RDH Faculty' }}</div>
        </div>
        <div class="py-5 px-4">
            <div class="text-xs text-stone-500">Format</div>
            <div class="font-semibold text-sm text-stone-900 mt-0.5">{{ $course->delivery_format ?: 'HD video + support' }}</div>
        </div>
        <div class="py-5 px-4">
            <div class="text-xs text-stone-500">Access</div>
            <div class="font-semibold text-sm text-stone-900 mt-0.5">{{ $course->access_duration_days ? $course->access_duration_days . ' days' : 'Lifetime' }}</div>
        </div>
        <div class="py-5 px-4">
            <div class="text-xs text-stone-500">Certificate</div>
            <div class="font-semibold text-sm text-stone-900 mt-0.5">{{ $pageConfig['certificate_label'] }}</div>
        </div>
    </div>
</section>
@endif

{{-- 3. What You Get / Hands-on Skills & Course Overview --}}
@if($pageConfig['show_what_you_get'])
<section class="bg-[#faf8f3] py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
        <div class="grid lg:grid-cols-12 gap-10 items-start">
            <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-20">
                <div class="text-[11px] font-bold uppercase tracking-widest text-amber-700">{{ $pageConfig['what_you_get_eyebrow'] }}</div>
                <h2 class="font-serif text-3xl sm:text-4xl font-bold text-stone-950 leading-tight">{{ $pageConfig['what_you_get_heading'] }}</h2>

                @if(!empty($course->target_audience))
                    <div class="pt-2 space-y-2">
                        <div class="text-xs font-semibold text-stone-700">Who it is for</div>
                        <div class="flex flex-wrap gap-2">
                            @foreach($course->target_audience as $aud)
                                <span class="px-3.5 py-1.5 rounded-full bg-white border border-stone-200 text-xs text-stone-700 shadow-2xs">{{ $aud }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-7">
                @if(!empty($course->learning_outcomes))
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach($course->learning_outcomes as $idx => $outcome)
                            <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2 shadow-2xs">
                                <div class="text-lg font-bold text-amber-600 font-serif">{{ sprintf('%02d', $idx + 1) }}</div>
                                <div class="text-sm text-stone-800 leading-relaxed">{{ $outcome }}</div>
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
            <div class="bg-white rounded-2xl border border-stone-200 p-6 sm:p-8 space-y-3 shadow-2xs">
                <div class="text-xs font-bold uppercase tracking-wider text-amber-700">Course Overview &amp; Syllabus Details</div>
                <div id="course-desc-box"
                     class="rdh-rich-content text-sm text-stone-700 leading-relaxed max-w-none {{ $isLongDesc ? 'max-h-72 overflow-hidden relative' : '' }}">
                    {!! str_contains($rawDesc, '<') ? $rawDesc : nl2br(e($rawDesc)) !!}
                    @if($isLongDesc)
                        <div id="course-desc-fade" class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-white to-transparent"></div>
                    @endif
                </div>
                @if($isLongDesc)
                    <button type="button" onclick="toggleCourseDesc(this)" class="text-xs font-bold text-amber-700 hover:underline pt-1">
                        Read full details &darr;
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
    btn.innerHTML = expanded ? 'Read full details &darr;' : 'Show less &uarr;';
}
</script>
@endif

{{-- 4. Black / Obsidian Curriculum Band --}}
@if($pageConfig['show_curriculum'] && $course->modules->isNotEmpty())
<section class="bg-black text-white py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
        @foreach($course->modules as $module)
            @php
                $modMinutes = (int) round($module->lessons->sum('duration_seconds') / 60);
            @endphp
            <div class="grid lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-4 space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-widest text-amber-400">{{ $pageConfig['curriculum_eyebrow'] }}</div>
                    <h2 class="font-serif text-2xl sm:text-3xl font-bold leading-snug">{{ $module->title }}</h2>
                    <p class="text-xs text-stone-400">
                        {{ $module->lessons->count() }} {{ \Illuminate\Support\Str::plural('lesson', $module->lessons->count()) }}
                        @if($modMinutes > 0) · about {{ $modMinutes }} minutes @endif
                    </p>
                </div>

                <div class="lg:col-span-8 divide-y divide-white/10 border-t border-b border-white/10">
                    @foreach($module->lessons as $lIdx => $lesson)
                        <div class="py-4 flex items-center justify-between gap-4 text-sm">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <span class="w-7 h-7 rounded-full bg-amber-500 text-stone-950 font-bold text-xs flex items-center justify-center flex-shrink-0">
                                    {{ $lIdx + 1 }}
                                </span>
                                <span class="font-medium text-stone-100 truncate">{{ $lesson->title }}</span>
                                @if($lesson->is_preview)
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-500 text-stone-950 text-[10px] font-bold flex-shrink-0">Free preview</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3 text-xs text-stone-400 flex-shrink-0">
                                <span>{{ $lesson->formattedDuration() }}</span>
                                @if($lesson->is_preview && auth()->check())
                                    <a href="{{ route('learn.player', [$course->slug, $lesson->slug]) }}" class="text-amber-400 font-semibold hover:underline">Watch</a>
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
<section class="bg-[#faf8f3] py-14 border-b border-stone-200/70">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-12 gap-8 items-center">
        <div class="md:col-span-4">
            <div class="rounded-3xl overflow-hidden bg-stone-950 border border-stone-200 aspect-square shadow-md">
                @if($course->instructor->photo)
                    <img src="{{ asset('storage/' . $course->instructor->photo) }}" alt="{{ $course->instructor->name }}" class="w-full h-full object-cover">
                @else
                    <img src="{{ asset('images/founder-award-2025.webp') }}" alt="{{ $course->instructor->name }}" class="w-full h-full object-cover">
                @endif
            </div>
        </div>
        <div class="md:col-span-8 space-y-3">
            <div class="text-[11px] font-bold uppercase tracking-widest text-amber-700">Your Instructor</div>
            <h2 class="font-serif text-3xl font-bold text-stone-950">{{ $course->instructor->name }}</h2>
            <div class="text-sm font-semibold text-amber-700">{{ $course->instructor->title }}</div>
            <p class="text-sm text-stone-600 leading-relaxed max-w-2xl">{{ $course->instructor->bio }}</p>
        </div>
    </div>
</section>
@endif

{{-- 6. Questions, Answered (2-Column FAQs) --}}
@if($pageConfig['show_faqs'] && !empty($course->faqs))
<section class="bg-[#faf8f3] pt-12 pb-6">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <h2 class="font-serif text-3xl font-bold text-stone-950">{{ $pageConfig['faq_heading'] }}</h2>
        <div class="grid md:grid-cols-2 gap-4">
            @foreach($course->faqs as $faq)
                <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-1.5">
                    <div class="font-semibold text-sm text-stone-950">{{ $faq['q'] ?? '' }}</div>
                    <div class="rdh-rich-content text-xs text-stone-600 leading-relaxed">{!! $faq['a'] ?? '' !!}</div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- 7. Bottom Amber CTA Banner --}}
@if($pageConfig['show_bottom_cta'])
<section class="bg-[#faf8f3] py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-amber-500 rounded-3xl px-8 py-8 flex flex-wrap items-center justify-between gap-6 shadow-sm">
            <div>
                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-stone-950">{{ $pageConfig['cta_heading'] }}</h2>
                <p class="text-xs sm:text-sm text-stone-900/80 mt-1">
                    {{ $course->title }} · {{ $course->effectivePrice() > 0 ? $currency . number_format($course->effectivePrice()) : 'Free' }} · {{ $accessText }}
                </p>
            </div>
            <form method="POST" action="{{ route('cart.add', $course) }}">
                @csrf
                <button type="submit" class="px-6 py-3 rounded-xl bg-stone-950 text-amber-400 font-bold text-sm hover:bg-stone-900 transition">
                    {{ $pageConfig['cta_button_text'] ?? 'Enroll now' }}
                </button>
            </form>
        </div>
    </div>
</section>
@endif
@endsection
