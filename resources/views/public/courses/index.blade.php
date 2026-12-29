@extends('layouts.app')

@section('title', __('Course Catalogue — RDH Academy'))

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $sectionsToRender = $pageSections ?? app(\App\Services\LandingPageBuilderService::class)->coursesDefaultSections();
    $assignedVideoSectionId = false;
    $hasCustomFloatingGuide = collect($sectionsToRender)->contains(
        fn ($s) => ($s['type'] ?? '') === 'custom_floating_guide' && ($s['enabled'] ?? true)
    );
@endphp

@foreach($sectionsToRender as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif

    @if($sec['type'] === 'page_hero')
        <section class="rdh-hero-bg border-b border-[#E3D2B4] py-14 text-center">
            <div class="max-w-4xl mx-auto px-6">
                @if(!empty($sec['eyebrow']))
                    <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ __($sec['eyebrow']) }}</span>
                @endif
                <h1 class="font-editorial font-serif text-[clamp(34px,5vw,56px)] font-semibold text-[#2B2118]">{{ __($sec['heading'] ?? 'Course & Service Catalogue') }}</h1>
                @if(!empty($sec['subtitle']))
                    <p class="text-[#7B6B58] mt-2">{{ __($sec['subtitle']) }}</p>
                @endif
            </div>
        </section>

    @elseif($sec['type'] === 'courses_catalogue')
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="mb-8 flex flex-wrap items-center justify-center gap-2.5 text-xs tracking-[0.12em] uppercase">
                <a href="{{ route('courses.index') }}"
                   class="px-5 py-2.5 rounded-full border transition {{ !request('category') ? 'bg-[#2B2118] text-[#DCC38B] border-[#2B2118]' : 'bg-[#FFFDF9] text-[#2B2118] border-[#E3D2B4] hover:border-[#2B2118]' }}">
                    {{ __('All Courses') }}
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('courses.index', array_merge(request()->except('page'), ['category' => $cat->slug])) }}"
                       class="px-5 py-2.5 rounded-full border transition {{ request('category') === $cat->slug ? 'bg-[#2B2118] text-[#DCC38B] border-[#2B2118]' : 'bg-[#FFFDF9] text-[#2B2118] border-[#E3D2B4] hover:border-[#2B2118]' }}">
                        {{ __($cat->name) }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('courses.index') }}" class="bg-[#FFFDF9] p-4 border border-[#E3D2B4] mb-10 grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="{{ __('Search courses...') }}"
                       class="border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] placeholder:text-[#7B6B58] focus:outline-none focus:border-[#A8844A]">
                <select name="category" onchange="this.form.submit()"
                        class="border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    <option value="">{{ __('All Categories') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->slug }}" @selected(request('category') === $cat->slug)>{{ __($cat->name) }}</option>
                    @endforeach
                </select>
                <select name="type"
                        class="border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    <option value="">{{ __('All Course Types') }}</option>
                    @foreach($courseTypes as $type)
                        <option value="{{ $type->slug }}" @selected(request('type') === $type->slug)>{{ __($type->name) }}</option>
                    @endforeach
                </select>
                <select name="sort"
                        class="border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    <option value="">{{ __('Featured') }}</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>{{ __('Price: Low to High') }}</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>{{ __('Price: High to Low') }}</option>
                </select>
                <button class="rdh-btn-gold w-full cursor-pointer">{{ __('Apply Filters') }}</button>
            </form>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($courses as $course)
                    @include('partials.course-card', ['course' => $course])
                @empty
                    <div class="col-span-full bg-[#FFFDF9] p-12 border border-[#E3D2B4] text-center text-[#7B6B58]">
                        {{ __('No courses matched your filters.') }}
                    </div>
                @endforelse
            </div>

            <div class="mt-10">{{ $courses->links() }}</div>
        </div>

    @elseif($sec['type'] === 'custom_video' && !$assignedVideoSectionId)
        @php $assignedVideoSectionId = true; @endphp
        @include('partials.builder-custom-section', ['sec' => $sec, 'sectionId' => 'course-guide-video'])
    @else
        @include('partials.builder-custom-section', ['sec' => $sec])
    @endif
@endforeach

@if(isset($testimonials) && $testimonials->isNotEmpty())
    @php
        $avgRating = number_format((float) $testimonials->avg('rating'), 1);
    @endphp
    <section id="course-reviews" class="rdh-marble-bg border-t border-[#E3D2B4] py-16 sm:py-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
                <div>
                    <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ __('Student Reviews') }}</span>
                    <h2 class="font-editorial font-serif text-[clamp(28px,4vw,42px)] font-semibold text-[#2B2118] leading-tight">
                        {{ __('What Our Students Say') }}
                    </h2>
                </div>
                <div class="inline-flex items-center gap-2.5 self-start sm:self-auto px-4 py-2 rounded-full bg-[#FFFDF9] border border-[#E3D2B4] text-xs text-[#2B2118]">
                    <span class="inline-flex items-center gap-0.5 text-[#A8844A]" aria-hidden="true">
                        @for($i = 0; $i < 5; $i++)
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        @endfor
                    </span>
                    <span class="font-semibold">{{ $avgRating }} / 5.0</span>
                    <span class="text-[#7B6B58]">({{ $testimonials->count() }} {{ __('Reviews') }})</span>
                </div>
            </div>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($testimonials as $review)
                    @php
                        $stars = max(1, min(5, (int) ($review->rating ?? 5)));
                        $initial = mb_strtoupper(mb_substr(trim((string) $review->student_name), 0, 1)) ?: 'R';
                    @endphp
                    <article class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 sm:p-7 flex flex-col justify-between gap-5 hover:border-[#A8844A] transition">
                        <div class="space-y-4">
                            <div class="flex items-center gap-1" aria-label="{{ $stars }} out of 5 stars">
                                @for($s = 1; $s <= 5; $s++)
                                    <svg class="w-4 h-4 fill-current {{ $s <= $stars ? 'text-[#A8844A]' : 'text-[#E3D2B4]' }}" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                    </svg>
                                @endfor
                            </div>
                            <p class="text-[14.5px] leading-relaxed text-[#2B2118]" style="font-family:'Hind Siliguri',sans-serif">
                                &ldquo;{{ $review->quote }}&rdquo;
                            </p>
                        </div>

                        <div class="pt-4 border-t border-[#E3D2B4]/70 flex items-center gap-3">
                            <span class="w-10 h-10 rounded-full bg-[#F0E5D1] border border-[#DCC38B] text-[#A8844A] font-serif text-lg font-semibold grid place-items-center shrink-0">
                                {{ $initial }}
                            </span>
                            <div class="min-w-0">
                                <div class="font-medium text-sm text-[#2B2118] truncate">{{ $review->student_name }}</div>
                                @if(!empty($review->course_title))
                                    <div class="text-[11px] text-[#7B6B58] truncate">{{ $review->course_title }}</div>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif

@if(!$hasCustomFloatingGuide)
    @include('partials.floating-guide-popup', [
        'popupId' => 'rdh-video-guide-toast',
    ])
@endif
@endsection
