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

@if(!$hasCustomFloatingGuide)
    @include('partials.floating-guide-popup', [
        'popupId' => 'rdh-video-guide-toast',
    ])
@endif
@endsection
