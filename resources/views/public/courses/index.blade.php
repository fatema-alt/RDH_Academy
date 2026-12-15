@extends('layouts.app')

@section('title', 'Course Catalogue — RDH Academy')

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $sectionsToRender = $pageSections ?? app(\App\Services\LandingPageBuilderService::class)->coursesDefaultSections();
    $assignedVideoSectionId = false;
@endphp

@foreach($sectionsToRender as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif

    @if($sec['type'] === 'page_hero')
        <section class="rdh-hero-bg border-b border-[#E3D2B4] py-14 text-center">
            <div class="max-w-4xl mx-auto px-6">
                @if(!empty($sec['eyebrow']))
                    <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ $sec['eyebrow'] }}</span>
                @endif
                <h1 class="font-serif text-[clamp(34px,5vw,56px)] font-medium text-[#2B2118]">{{ $sec['heading'] ?? 'Course & Service Catalogue' }}</h1>
                @if(!empty($sec['subtitle']))
                    <p class="text-[#7B6B58] mt-2">{{ $sec['subtitle'] }}</p>
                @endif
            </div>
        </section>

    @elseif($sec['type'] === 'courses_catalogue')
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="mb-8 flex flex-wrap items-center justify-center gap-2.5 text-xs tracking-[0.12em] uppercase">
                <a href="{{ route('courses.index') }}"
                   class="px-5 py-2.5 rounded-full border transition {{ !request('category') ? 'bg-[#2B2118] text-[#DCC38B] border-[#2B2118]' : 'bg-[#FFFDF9] text-[#2B2118] border-[#E3D2B4] hover:border-[#2B2118]' }}">
                    All Courses
                </a>
                @foreach($categories as $cat)
                    <a href="{{ route('courses.index', array_merge(request()->except('page'), ['category' => $cat->slug])) }}"
                       class="px-5 py-2.5 rounded-full border transition {{ request('category') === $cat->slug ? 'bg-[#2B2118] text-[#DCC38B] border-[#2B2118]' : 'bg-[#FFFDF9] text-[#2B2118] border-[#E3D2B4] hover:border-[#2B2118]' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('courses.index') }}" class="bg-[#FFFDF9] p-4 border border-[#E3D2B4] mb-10 grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search courses..."
                       class="border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] placeholder:text-[#7B6B58] focus:outline-none focus:border-[#A8844A]">
                <select name="category" onchange="this.form.submit()"
                        class="border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->slug }}" @selected(request('category') === $cat->slug)>{{ $cat->name }}</option>
                    @endforeach
                </select>
                <select name="type"
                        class="border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    <option value="">All Course Types</option>
                    @foreach($courseTypes as $type)
                        <option value="{{ $type->slug }}" @selected(request('type') === $type->slug)>{{ $type->name }}</option>
                    @endforeach
                </select>
                <select name="sort"
                        class="border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    <option value="">Featured</option>
                    <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: Low to High</option>
                    <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: High to Low</option>
                </select>
                <button class="rdh-btn-gold w-full cursor-pointer">Apply Filters</button>
            </form>

            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                @forelse($courses as $course)
                    @include('partials.course-card', ['course' => $course])
                @empty
                    <div class="col-span-full bg-[#FFFDF9] p-12 border border-[#E3D2B4] text-center text-[#7B6B58]">
                        No courses matched your filters.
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

<style>
    @keyframes rdhPlayPulse {
        0%, 100% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(168, 132, 74, 0.4);
        }
        50% {
            transform: scale(1.04);
            box-shadow: 0 0 0 8px rgba(168, 132, 74, 0);
        }
    }
    .rdh-play-pulse {
        animation: rdhPlayPulse 2.8s ease-in-out infinite;
    }
</style>

<aside id="rdh-video-guide-toast"
       role="status"
       aria-live="polite"
       class="fixed bottom-[max(1rem,env(safe-area-inset-bottom))] left-3 right-3 sm:left-auto sm:right-6 sm:bottom-6 sm:w-[360px] z-30 opacity-0 translate-y-4 pointer-events-none transition-all duration-500 ease-out">
    <div class="relative bg-[#FFFDF9]/95 backdrop-blur-md border border-[#E3D2B4] rounded-2xl shadow-[0_18px_45px_-12px_rgba(43,33,24,0.28)] overflow-hidden">
        <div class="h-1 w-full bg-gradient-to-r from-[#A8844A] via-[#DCC38B] to-[#A8844A]"></div>

        <button type="button"
                id="rdh-video-guide-close"
                aria-label="নোটিফিকেশন বন্ধ করুন"
                class="absolute top-2.5 right-2.5 w-7 h-7 rounded-full inline-flex items-center justify-center text-[#7B6B58] hover:text-[#2B2118] hover:bg-[#F0E5D1] transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M18 6 6 18M6 6l12 12"/>
            </svg>
        </button>

        <div class="p-3.5 sm:p-4 pr-9 flex items-start gap-3">
            <div class="shrink-0 mt-0.5">
                <div class="rdh-play-pulse w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-[#2B2118] border border-[#A8844A]/60 text-[#DCC38B] flex items-center justify-center shadow-sm">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"/>
                        <polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none"/>
                    </svg>
                </div>
            </div>

            <div class="min-w-0 flex-1 space-y-1.5">
                <h3 class="font-sans text-[14px] sm:text-[15px] font-semibold text-[#2B2118] leading-snug">
                    কোর্স কিনবেন কীভাবে?
                </h3>
                <p class="text-[12px] sm:text-[12.5px] text-[#7B6B58] leading-relaxed">
                    কীভাবে কোর্স কিনবেন এবং Student Portal-এর মাধ্যমে ক্লাস করবেন, তা জানতে আমাদের ভিডিও গাইডটি দেখুন।
                </p>
                <div class="pt-1">
                    <button type="button"
                            id="rdh-video-guide-cta"
                            class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-[#A8844A] hover:bg-[#8f6e3a] text-white text-[12px] font-medium tracking-wide shadow-sm transition cursor-pointer">
                        <span>ভিডিও গাইড দেখুন ↓</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</aside>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toast = document.getElementById('rdh-video-guide-toast');
    const closeBtn = document.getElementById('rdh-video-guide-close');
    const ctaBtn = document.getElementById('rdh-video-guide-cta');
    if (!toast) return;

    let dismissed = false;

    const showToast = () => {
        if (dismissed) return;
        toast.classList.remove('opacity-0', 'translate-y-4', 'pointer-events-none');
        toast.classList.add('opacity-100', 'translate-y-0', 'pointer-events-auto');
    };

    const hideToast = () => {
        dismissed = true;
        toast.classList.remove('opacity-100', 'translate-y-0', 'pointer-events-auto');
        toast.classList.add('opacity-0', 'translate-y-4', 'pointer-events-none');
    };

    setTimeout(showToast, 2000);

    if (closeBtn) {
        closeBtn.addEventListener('click', hideToast);
    }

    if (ctaBtn) {
        ctaBtn.addEventListener('click', function () {
            let target = document.getElementById('course-guide-video');
            if (!target) {
                const mediaEl = document.querySelector('main section video, main section iframe');
                target = mediaEl ? mediaEl.closest('section') : null;
                if (target) {
                    target.id = 'course-guide-video';
                    target.classList.add('scroll-mt-24');
                }
            }
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            hideToast();
        });
    }
});
</script>
@endsection
