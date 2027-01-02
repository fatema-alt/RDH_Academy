@extends('layouts.app')

@section('title', \App\Models\Setting::getValue('site_name', 'RDH Academy of Beautification'))

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $contactPhone = \App\Models\Setting::getValue('contact_phone', '01816692115 · 01886092117');
    $contactEmail = \App\Models\Setting::getValue('contact_email', 'info@rdhacademyofbeautification.com');
    $contactAddress = \App\Models\Setting::getValue('contact_address', 'বাসা-২৬, রোড-০২, ব্লক-ডি, মিরপুর-৬, ঢাকা');
    $sectionsToRender = $pageSections ?? app(\App\Services\LandingPageBuilderService::class)->homeDefaultSections();
    $heroSection = collect($sectionsToRender)->firstWhere('type', 'home_hero');
    $heroImageUrl = asset(ltrim($heroSection['image'] ?? '/images/hero-founder.jpg', '/'));

    $testimonialPayload = $testimonials->map(fn ($t) => [
        'quote' => '“' . $t->quote . '”',
        'name' => $t->student_name,
        'course' => $t->course_title ?: 'RDH Academy Alumni',
        'initial' => mb_strtoupper(mb_substr(trim($t->student_name), 0, 1)) ?: 'R',
    ])->values();
@endphp

@push('head')
    <link rel="preload" as="image" href="{{ $heroImageUrl }}" fetchpriority="high">
@endpush

<svg width="0" height="0" class="absolute pointer-events-none" aria-hidden="true">
    <defs>
        <symbol id="rdh-leaf" viewBox="0 0 200 300">
            <g fill="none" stroke="currentColor" stroke-width="1.3">
                <path d="M100 300C95 200 110 100 150 10"/>
                <path d="M104 230C70 220 50 195 46 165C80 172 100 198 104 230Z"/>
                <path d="M106 190C140 180 160 155 164 125C130 132 110 158 106 190Z"/>
                <path d="M112 140C80 130 66 108 64 82C92 90 110 112 112 140Z"/>
                <path d="M122 100C150 92 164 72 166 48C138 54 124 74 122 100Z"/>
                <path d="M134 60C112 52 102 36 100 18C120 24 132 40 134 60Z"/>
            </g>
        </symbol>
        <symbol id="rdh-ic-sparkle" viewBox="0 0 24 24"><path d="M12 2l2.5 7.5L22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5z"/></symbol>
        <symbol id="rdh-ic-lip" viewBox="0 0 24 24"><path d="M8 21v-9h8v9zM9.5 12V8l2.5-5 2.5 5v4M8 16h8"/></symbol>
        <symbol id="rdh-ic-hair" viewBox="0 0 24 24"><circle cx="6" cy="18" r="3"/><circle cx="18" cy="18" r="3"/><path d="M8 16L18 3M16 16L6 3"/></symbol>
        <symbol id="rdh-ic-gem" viewBox="0 0 24 24"><path d="M12 3l8 6-8 12L4 9zM4 9h16M9 9l3 12 3-12M9 9l3-6 3 6"/></symbol>
        <symbol id="rdh-ic-users" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-5 4-7 8-7s8 2 8 7"/></symbol>
        <symbol id="rdh-ic-award" viewBox="0 0 24 24"><circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/></symbol>
    </defs>
</svg>

@foreach($sectionsToRender as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif

    @if($sec['type'] === 'home_hero')
        <header data-section-id="{{ $sec['id'] ?? '' }}" class="relative overflow-hidden pt-20 pb-24 sm:pt-28 sm:pb-40 text-center lg:text-left bg-[#1A130D]">
            <img src="{{ asset(ltrim($sec['image'] ?? '/images/hero-founder.jpg', '/')) }}"
                 alt="{{ $sec['heading'] ?? 'RDH Academy of Beautification Studio' }}"
                 fetchpriority="high"
                 loading="eager"
                 decoding="async"
                 class="rdh-hero-kenburns absolute inset-0 w-full h-full object-cover object-[78%_15%] lg:object-right">
            <div class="absolute inset-0 bg-gradient-to-b from-[#1A130D]/75 via-[#1A130D]/55 to-[#1A130D]/90 lg:bg-gradient-to-r lg:from-[#1A130D]/90 lg:via-[#1A130D]/55 lg:to-transparent"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-[#2B2118]/85 via-transparent to-[#2B2118]/30 pointer-events-none"></div>

            <div class="max-w-6xl mx-auto px-6 relative z-10">
                <div class="max-w-2xl mx-auto lg:mx-0">
                    <div class="rdh-hero-stagger inline-flex items-center gap-3 sm:gap-4 mb-3 sm:mb-4" style="--rdh-delay: 0ms;">
                        <span class="w-8 sm:w-12 h-px bg-[#DCC38B]/60"></span>
                        <span class="text-[10px] sm:text-[11px] font-medium tracking-[0.26em] uppercase text-[#DCC38B]">
                            {{ __($sec['eyebrow'] ?? 'Certified Beauty & Makeup Academy') }}
                        </span>
                        <span class="w-8 sm:w-12 h-px bg-[#DCC38B]/60 lg:hidden"></span>
                    </div>

                    <h1 class="font-editorial rdh-hero-stagger rdh-gold-text font-serif font-semibold text-[clamp(40px,8vw,96px)] leading-[1.02] tracking-[0.05em] pb-2 drop-shadow-[0_6px_24px_rgba(0,0,0,0.35)]"
                        style="--rdh-delay: 100ms;">
                        {{ $sec['heading'] ?? 'RDH ACADEMY' }}
                    </h1>
                    @if(!empty($sec['subtitle']))
                        <p class="rdh-hero-stagger font-serif italic text-[clamp(18px,2.3vw,28px)] text-[#FBF7F0] mt-1 mb-2 drop-shadow-xs"
                           style="--rdh-delay: 200ms;">
                            {{ __($sec['subtitle']) }}
                        </p>
                    @endif
                    @if(!empty($sec['tagline']))
                        <p class="rdh-hero-stagger text-[11px] sm:text-[12px] tracking-[0.22em] uppercase text-[#E3D2B4] mb-8 sm:mb-10"
                           style="--rdh-delay: 280ms;">
                            {{ __($sec['tagline']) }}
                        </p>
                    @endif

                    <div class="rdh-hero-stagger flex flex-wrap items-center justify-center lg:justify-start gap-3.5" style="--rdh-delay: 360ms;">
                        @if(!empty($sec['primary_cta_text']))
                            <a href="{{ $sec['primary_cta_url'] ?? '#courses' }}" class="rdh-btn-gold">{{ __($sec['primary_cta_text']) }}</a>
                        @endif
                        @if(!empty($sec['secondary_cta_text']))
                            <a href="{{ $sec['secondary_cta_url'] ?? route('free-session.show') }}"
                               class="inline-flex items-center justify-center px-7 py-3 bg-white/5 backdrop-blur-[2px] text-[#FBF7F0] border border-[#FBF7F0]/75 font-sans text-xs font-medium tracking-[0.16em] uppercase hover:bg-[#FBF7F0] hover:text-[#2B2118] transition duration-200">
                                {{ __($sec['secondary_cta_text']) }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="hidden sm:flex flex-col items-center absolute bottom-20 left-1/2 -translate-x-1/2 z-10 pointer-events-none" aria-hidden="true">
                <span class="w-px h-7 bg-[#DCC38B]/80 rdh-scroll-cue"></span>
            </div>
        </header>

    @elseif($sec['type'] === 'home_trust_cards')
        <div data-section-id="{{ $sec['id'] ?? '' }}" class="relative z-20 -mt-10 sm:-mt-16 pb-2 sm:pb-4">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6">
                <div class="rdh-reveal relative bg-[#FFFDF9] border border-[#E3D2B4] shadow-[0_10px_24px_rgba(43,33,24,0.08)] pt-7 pb-4 px-3 sm:pt-10 sm:pb-6 sm:px-5 text-center mt-3 sm:mt-0 hover:-translate-y-1 hover:border-[#A8844A]/60 transition duration-300" data-delay="0">
                    <div class="absolute -top-4 sm:-top-6 left-1/2 -translate-x-1/2 w-9 h-10 sm:w-12 sm:h-14 rounded-t-full bg-[#FFFDF9] border border-[#E3D2B4] outline outline-1 outline-[#DCC38B] -outline-offset-[3px] sm:-outline-offset-4 grid place-items-center text-[#A8844A]">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 stroke-current" fill="none" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><use href="#rdh-ic-gem"/></svg>
                    </div>
                    <div class="font-serif text-lg sm:text-[26px] font-medium text-[#2B2118] leading-tight" data-rdh-count>{{ __($sec['card1_value'] ?? '10,000+') }}</div>
                    <div class="text-[10px] sm:text-[11px] font-medium tracking-[0.14em] sm:tracking-[0.18em] uppercase text-[#A8844A] mt-0.5 sm:mt-1">{{ __($sec['card1_label'] ?? 'Salon Clients') }}</div>
                    <div class="text-[11px] sm:text-[13px] text-[#7B6B58] mt-0.5 sm:mt-1 leading-snug">{{ __($sec['card1_sub'] ?? 'real salon experience') }}</div>
                </div>

                <div class="rdh-reveal relative bg-[#FFFDF9] border border-[#E3D2B4] shadow-[0_10px_24px_rgba(43,33,24,0.08)] pt-7 pb-4 px-3 sm:pt-10 sm:pb-6 sm:px-5 text-center mt-3 sm:mt-0 hover:-translate-y-1 hover:border-[#A8844A]/60 transition duration-300" data-delay="80">
                    <div class="absolute -top-4 sm:-top-6 left-1/2 -translate-x-1/2 w-9 h-10 sm:w-12 sm:h-14 rounded-t-full bg-[#FFFDF9] border border-[#E3D2B4] outline outline-1 outline-[#DCC38B] -outline-offset-[3px] sm:-outline-offset-4 grid place-items-center text-[#A8844A]">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 stroke-current" fill="none" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><use href="#rdh-ic-users"/></svg>
                    </div>
                    <div class="font-serif text-lg sm:text-[26px] font-medium text-[#2B2118] leading-tight" data-rdh-count>{{ __($sec['card2_value'] ?? '5,000+') }}</div>
                    <div class="text-[10px] sm:text-[11px] font-medium tracking-[0.14em] sm:tracking-[0.18em] uppercase text-[#A8844A] mt-0.5 sm:mt-1">{{ __($sec['card2_label'] ?? 'Learners') }}</div>
                    <div class="text-[11px] sm:text-[13px] text-[#7B6B58] mt-0.5 sm:mt-1 leading-snug">{{ __($sec['card2_sub'] ?? 'across Bangladesh') }}</div>
                </div>

                <div class="rdh-reveal relative bg-[#FFFDF9] border border-[#E3D2B4] shadow-[0_10px_24px_rgba(43,33,24,0.08)] pt-7 pb-4 px-3 sm:pt-10 sm:pb-6 sm:px-5 text-center mt-3 sm:mt-0 hover:-translate-y-1 hover:border-[#A8844A]/60 transition duration-300" data-delay="160">
                    <div class="absolute -top-4 sm:-top-6 left-1/2 -translate-x-1/2 w-9 h-10 sm:w-12 sm:h-14 rounded-t-full bg-[#FFFDF9] border border-[#E3D2B4] outline outline-1 outline-[#DCC38B] -outline-offset-[3px] sm:-outline-offset-4 grid place-items-center text-[#A8844A]">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 stroke-current" fill="none" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><use href="#rdh-ic-sparkle"/></svg>
                    </div>
                    <div class="font-serif text-lg sm:text-[26px] font-medium text-[#2B2118] leading-tight" data-rdh-count>{{ __($sec['card3_value'] ?? '80%') }}</div>
                    <div class="text-[10px] sm:text-[11px] font-medium tracking-[0.14em] sm:tracking-[0.18em] uppercase text-[#A8844A] mt-0.5 sm:mt-1">{{ __($sec['card3_label'] ?? 'Practical') }}</div>
                    <div class="text-[11px] sm:text-[13px] text-[#7B6B58] mt-0.5 sm:mt-1 leading-snug">{{ __($sec['card3_sub'] ?? 'hands-on in our studio') }}</div>
                </div>

                <a href="{{ route('certificates.verify') }}" class="rdh-reveal relative bg-[#FFFDF9] border border-[#E3D2B4] shadow-[0_10px_24px_rgba(43,33,24,0.08)] pt-7 pb-4 px-3 sm:pt-10 sm:pb-6 sm:px-5 text-center mt-3 sm:mt-0 group hover:-translate-y-1 hover:border-[#A8844A] transition duration-300 block" data-delay="240">
                    <div class="absolute -top-4 sm:-top-6 left-1/2 -translate-x-1/2 w-9 h-10 sm:w-12 sm:h-14 rounded-t-full bg-[#FFFDF9] border border-[#E3D2B4] outline outline-1 outline-[#DCC38B] -outline-offset-[3px] sm:-outline-offset-4 grid place-items-center text-[#A8844A] group-hover:border-[#A8844A] transition">
                        <svg class="w-4 h-4 sm:w-5 sm:h-5 stroke-current" fill="none" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"><use href="#rdh-ic-award"/></svg>
                    </div>
                    <div class="font-serif text-lg sm:text-[26px] font-medium text-[#2B2118] group-hover:text-[#A8844A] transition leading-tight">{{ __($sec['card4_value'] ?? 'Verified') }}</div>
                    <div class="text-[10px] sm:text-[11px] font-medium tracking-[0.14em] sm:tracking-[0.18em] uppercase text-[#A8844A] mt-0.5 sm:mt-1">{{ __($sec['card4_label'] ?? 'Certificate') }}</div>
                    <div class="text-[11px] sm:text-[13px] text-[#7B6B58] mt-0.5 sm:mt-1 leading-snug">{{ __($sec['card4_sub'] ?? 'check it online') }}</div>
                </a>
            </div>
        </div>

    @elseif($sec['type'] === 'home_courses')
        <section id="courses" data-section-id="{{ $sec['id'] ?? '' }}" class="rdh-marble-bg relative overflow-hidden py-20 sm:py-24">
            <svg class="hidden md:block absolute -left-10 top-10 w-64 h-96 text-[#2B2118] opacity-[0.06] blur-[3px] pointer-events-none -rotate-12" aria-hidden="true">
                <use href="#rdh-leaf"/>
            </svg>
            <div class="rdh-gold-blob rdh-float-slow hidden sm:block w-44 h-60 -left-24 bottom-20 opacity-95"></div>
            <svg class="hidden md:block absolute -right-12 top-24 w-64 h-80 text-[#A8844A] opacity-60 pointer-events-none" viewBox="0 0 220 300" fill="none" aria-hidden="true">
                <path d="M220 40C150 30 95 75 110 135C125 195 70 220 140 270C180 295 215 265 220 225" stroke="currentColor" stroke-width="1.2"/>
                <path d="M220 95C175 105 145 145 165 190C180 225 210 215 220 205" stroke="currentColor" stroke-width="0.9" opacity="0.65"/>
            </svg>

            <div class="max-w-6xl mx-auto px-6 relative z-10">
                <div class="rdh-reveal rdh-section-title text-center mb-12">
                    <h2 class="font-editorial font-serif text-[clamp(32px,4.4vw,52px)] font-semibold tracking-[0.02em] text-[#2B2118]">
                        {{ __($sec['heading'] ?? 'Find your perfect course') }}
                    </h2>
                    @if(!empty($sec['subtitle']))
                        <p class="text-[#7B6B58] mt-2.5 max-w-md mx-auto">
                            {{ __($sec['subtitle']) }}
                        </p>
                    @endif
                </div>

                <div class="rdh-cat-filter flex justify-center gap-2.5 sm:gap-3 flex-wrap mb-12" role="group" aria-label="Filter by category">
                    <button type="button" aria-pressed="true" data-filter="all"
                            class="cursor-pointer px-6 py-2.5 rounded-full border text-xs tracking-[0.14em] uppercase font-medium transition bg-[#2B2118] text-[#DCC38B] border-[#2B2118]">
                        {{ __('All') }}
                    </button>
                    @foreach($categories as $category)
                        <button type="button" aria-pressed="false" data-filter="{{ $category->slug }}"
                                class="cursor-pointer px-6 py-2.5 rounded-full border text-xs tracking-[0.14em] uppercase font-medium transition bg-[#FFFDF9] text-[#2B2118] border-[#E3D2B4] hover:border-[#2B2118]">
                            {{ __($category->name) }}
                        </button>
                    @endforeach
                </div>

                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($featuredCourses as $course)
                        @include('partials.course-card', ['course' => $course, 'revealDelay' => ($loop->index % 3) * 80])
                    @endforeach
                </div>

                <div class="text-center mt-12">
                    <a href="{{ route('courses.index') }}" class="rdh-btn-outline">{{ __($sec['cta_text'] ?? 'View All Courses →') }}</a>
                </div>
            </div>
        </section>

    @elseif($sec['type'] === 'home_arches')
        <section id="learn" data-section-id="{{ $sec['id'] ?? '' }}" class="bg-[#F0E5D1] py-20 sm:py-24">
            <div class="max-w-6xl mx-auto px-6">
                <div class="rdh-reveal rdh-section-title text-center mb-14">
                    <h2 class="font-editorial font-serif text-[clamp(32px,4.4vw,52px)] font-semibold tracking-[0.02em] text-[#2B2118]">
                        {{ __($sec['heading'] ?? 'Learn the way that suits you') }}
                    </h2>
                </div>

                @php
                    $archStyles = [
                        ['from' => '#E9D9BE', 'to' => '#C4A06B', 'center' => false],
                        ['from' => '#D8BC8E', 'to' => '#8F6B40', 'center' => true],
                        ['from' => '#EBD3CB', 'to' => '#C99B8E', 'center' => false],
                    ];
                    $displayTypes = $courseTypes->take(3)->sortBy(function ($t) {
                        $k = strtolower($t->slug . ' ' . $t->name);
                        if (str_contains($k, 'offline') || str_contains($k, 'classroom')) return 1;
                        if (str_contains($k, 'record')) return 0;
                        return 2;
                    })->values();
                @endphp

                <div class="flex flex-col md:flex-row justify-center items-center md:items-end gap-10 md:gap-9">
                    @foreach($displayTypes as $idx => $type)
                        @php
                            $st = $archStyles[$idx % 3];
                            $widthClass = $st['center'] ? 'w-64 md:w-[min(320px,34%)]' : 'w-56 md:w-[min(260px,28%)]';
                            $typeKey = strtolower($type->slug . ' ' . $type->name);
                            if (str_contains($typeKey, 'offline') || str_contains($typeKey, 'classroom')) {
                                $archImage = asset(ltrim($sec['offline_image'] ?? '/images/learn-offline.jpg', '/'));
                                $subtitle = 'Mirpur-6 studio campus';
                            } elseif (str_contains($typeKey, 'live')) {
                                $archImage = asset(ltrim($sec['live_image'] ?? '/images/learn-live.jpg', '/'));
                                $subtitle = 'Live classes with support';
                            } elseif (str_contains($typeKey, 'record')) {
                                $archImage = asset(ltrim($sec['recorded_image'] ?? '/images/learn-recorded.jpg', '/'));
                                $subtitle = 'Self-paced HD classes';
                            } elseif (str_contains($typeKey, 'online')) {
                                $archImage = asset(ltrim($sec['live_image'] ?? '/images/learn-live.jpg', '/'));
                                $subtitle = 'Live classes with support';
                            } else {
                                $archImage = asset(ltrim($sec['recorded_image'] ?? '/images/learn-recorded.jpg', '/'));
                                $subtitle = 'Guided beauty training';
                            }
                        @endphp
                        <a href="{{ route('courses.index', ['type' => $type->slug]) }}" class="rdh-reveal {{ $widthClass }} text-center group block" data-delay="{{ $idx * 100 }}">
                            <div class="aspect-[3/4] rounded-t-full rounded-b-[40px] overflow-hidden outline outline-1 outline-[#A8844A] outline-offset-[8px] mb-6 transition duration-300 group-hover:-translate-y-1.5 relative bg-gradient-to-br"
                                 style="background: linear-gradient(170deg, {{ $st['from'] }}, {{ $st['to'] }});">
                                <img src="{{ $archImage }}" alt="{{ $type->name }}"
                                     loading="lazy" decoding="async"
                                     class="w-full h-full object-cover object-center transition duration-500 group-hover:scale-105">
                            </div>
                            <h3 class="font-serif text-[28px] font-medium text-[#2B2118] group-hover:text-[#A8844A] transition">{{ __($type->name) }}</h3>
                            <p class="text-sm text-[#7B6B58] mt-0.5">{{ __($subtitle) }} &middot; {{ $type->courses_count }} {{ __('courses') }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

    @elseif($sec['type'] === 'home_split_banners')
        <div data-section-id="{{ $sec['id'] ?? '' }}" class="grid md:grid-cols-2">
            <div class="rdh-reveal bg-gradient-to-br from-[#F0E5D1] to-[#E6D6B9] px-[8%] py-16 sm:py-20 min-h-[300px] flex flex-col justify-center items-start gap-4">
                <h2 class="font-serif text-[clamp(30px,3.6vw,44px)] font-medium text-[#2B2118] leading-tight">
                    {{ __($sec['left_heading'] ?? 'Crafted for life’s special moments') }}
                </h2>
                <p class="text-[#7B6B58] max-w-sm">
                    {{ __($sec['left_text'] ?? 'Hands-on studio training, 80% practical sessions, ending with a verified certificate you can show clients.') }}
                </p>
                <a href="{{ $sec['left_url'] ?? route('courses.index', ['category' => 'offline']) }}" class="rdh-btn-gold mt-1">
                    {{ __($sec['left_cta'] ?? 'Explore Studio Courses') }}
                </a>
            </div>
            <div class="rdh-reveal bg-[#2B2118] text-[#f3e8d4] px-[8%] py-16 sm:py-20 min-h-[300px] flex flex-col justify-center items-start gap-4" data-delay="100">
                <h2 class="font-serif text-[clamp(30px,3.6vw,44px)] font-medium leading-tight">
                    {{ __($sec['right_heading'] ?? 'Begin today from ' . $currency . '2,500') }}
                </h2>
                <p class="text-[#cdbb9c] max-w-sm">
                    {{ __($sec['right_text'] ?? 'Recorded masterclasses you can replay whenever you like, on your own schedule.') }}
                </p>
                <a href="{{ $sec['right_url'] ?? route('courses.index', ['category' => 'recorded']) }}"
                   class="inline-flex items-center justify-center px-7 py-3 bg-[#f3e8d4] text-[#2B2118] border border-[#f3e8d4] font-sans text-xs font-medium tracking-[0.16em] uppercase hover:bg-white transition mt-1">
                    {{ __($sec['right_cta'] ?? 'Shop Masterclasses') }}
                </a>
            </div>
        </div>

    @elseif($sec['type'] === 'home_founder' && $founder)
        <section id="about" data-section-id="{{ $sec['id'] ?? '' }}" class="rdh-marble-bg relative overflow-hidden py-20 sm:py-24">
            <svg class="hidden md:block absolute -left-12 top-16 w-60 h-72 text-[#A8844A] opacity-55 pointer-events-none" viewBox="0 0 220 280" fill="none" aria-hidden="true">
                <path d="M0 30C65 40 110 85 85 145C60 205 115 235 45 265C20 275 5 255 0 225" stroke="currentColor" stroke-width="1.2"/>
            </svg>
            <div class="rdh-gold-blob rdh-float-slow hidden sm:block w-48 h-64 -right-24 top-16 opacity-95"></div>
            <svg class="hidden md:block absolute -right-10 -bottom-16 w-64 h-96 text-[#2B2118] opacity-[0.06] blur-[3px] pointer-events-none rotate-[165deg]" aria-hidden="true">
                <use href="#rdh-leaf"/>
            </svg>

            <div class="max-w-6xl mx-auto px-6 relative z-10 grid md:grid-cols-12 gap-12 md:gap-16 items-center">
                <div class="rdh-reveal md:col-span-5 flex justify-center">
                    <div class="relative w-full max-w-[340px] aspect-[3/4] rounded-t-full rounded-b-[6px] outline outline-1 outline-[#A8844A] outline-offset-[10px] bg-gradient-to-br from-[#bf9d63] to-[#5b4126]">
                        <img src="{{ asset(ltrim($sec['image'] ?? '/images/founder-award-2025.webp', '/')) }}"
                             alt="{{ $sec['name'] ?? $founder->name }}"
                             loading="lazy" decoding="async"
                             class="w-full h-full object-cover rounded-t-full rounded-b-[6px]">
                        @if(!empty($sec['seal_text']))
                            <div class="absolute -right-5 sm:-right-10 bottom-8 w-28 h-28 rounded-full bg-[#FFFDF9] border border-[#A8844A] outline outline-1 outline-[#A8844A] -outline-offset-[6px] grid place-items-center text-center font-serif italic text-[13px] leading-tight p-3 text-[#2B2118] shadow-md">
                                {{ $sec['seal_text'] }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="rdh-reveal md:col-span-7" data-delay="120">
                    <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ __($sec['eyebrow'] ?? 'RDH Faculty') }}</span>
                    <h2 class="font-serif text-[clamp(34px,4.6vw,58px)] font-medium tracking-[0.03em] text-[#2B2118]">
                        {{ $sec['name'] ?? $founder->name }}
                    </h2>
                    @if(!empty($sec['quote']))
                        <div class="font-script text-[34px] sm:text-[38px] leading-[1.15] text-[#A8844A] my-4">
                            {{ $sec['quote'] }}
                        </div>
                    @endif
                    <ul class="divide-y divide-[#E3D2B4] border-t border-b border-[#E3D2B4] mb-7 text-[15px] text-[#2B2118]">
                        @foreach($sec['bullets'] ?? [] as $b)
                            <li class="py-2.5">{{ __($b) }}</li>
                        @endforeach
                    </ul>
                    @if($founder->bio)
                        <p class="text-sm text-[#7B6B58] leading-relaxed mb-7">{{ $founder->bio }}</p>
                    @endif
                    <a href="{{ route('about') }}" class="rdh-btn-gold">{{ __($sec['cta_text'] ?? 'Meet Our Trainers') }}</a>
                </div>
            </div>
        </section>

    @elseif($sec['type'] === 'home_stories' && $testimonialPayload->isNotEmpty())
        <section id="stories" data-section-id="{{ $sec['id'] ?? '' }}" class="rdh-marble-bg relative overflow-hidden py-20 sm:py-24">
            <div class="rdh-gold-blob rdh-float-slow hidden sm:block w-36 h-48 -left-20 top-14 opacity-90"></div>
            <svg class="hidden md:block absolute -right-10 bottom-8 w-56 h-72 text-[#A8844A] opacity-55 pointer-events-none" viewBox="0 0 220 280" fill="none" aria-hidden="true">
                <path d="M220 35C155 45 120 95 140 155C160 215 95 235 160 268" stroke="currentColor" stroke-width="1.2"/>
            </svg>
            <div class="max-w-6xl mx-auto px-6 relative z-10 grid md:grid-cols-12 gap-10 md:gap-14 items-center">
                <div class="rdh-reveal md:col-span-4 flex justify-center">
                    <div class="w-52 sm:w-64 aspect-[3/4] rounded-t-full rounded-b-[6px] bg-gradient-to-br from-[#F0E5D1] to-[#E3D2B4] grid place-items-center outline outline-1 outline-[#DCC38B] outline-offset-[8px]">
                        <span id="rdh-story-initial" class="rdh-story-fade font-serif text-[96px] sm:text-[120px] font-normal text-[#A8844A] leading-none">
                            {{ $testimonialPayload[0]['initial'] }}
                        </span>
                    </div>
                </div>

                <div class="rdh-reveal md:col-span-8 text-center" data-delay="120">
                    <div class="rdh-section-title mb-7">
                        <h2 class="font-editorial font-serif text-[clamp(32px,4.2vw,48px)] font-semibold text-[#2B2118]">{{ __($sec['heading'] ?? 'Student stories') }}</h2>
                    </div>

                    <div class="min-h-[190px] flex flex-col justify-center">
                        <blockquote id="rdh-story-quote" class="rdh-story-fade text-[20px] sm:text-[22px] leading-[1.8] text-[#A8844A] mb-5" style="font-family:'Hind Siliguri',sans-serif">
                            {{ $testimonialPayload[0]['quote'] }}
                        </blockquote>
                        <b id="rdh-story-name" class="rdh-story-fade font-sans text-xs font-medium tracking-[0.18em] uppercase text-[#2B2118] block">
                            {{ $testimonialPayload[0]['name'] }}
                        </b>
                        <small id="rdh-story-course" class="rdh-story-fade text-sm text-[#7B6B58] mt-1 block">
                            {{ $testimonialPayload[0]['course'] }}
                        </small>
                    </div>

                    @if($testimonialPayload->count() > 1)
                        <div class="flex justify-center items-center gap-4 mt-6">
                            <button type="button" id="rdh-story-prev" aria-label="Previous story"
                                    class="w-10 h-10 rounded-full border border-[#E3D2B4] text-[#2B2118] hover:border-[#A8844A] hover:text-[#A8844A] transition cursor-pointer grid place-items-center text-lg">
                                &lsaquo;
                            </button>
                            <div class="flex items-center gap-2">
                                @foreach($testimonialPayload as $idx => $item)
                                    <span class="rdh-story-dot w-2 h-2 rounded-full transition {{ $idx === 0 ? 'bg-[#A8844A]' : 'bg-[#E3D2B4]' }}"></span>
                                @endforeach
                            </div>
                            <button type="button" id="rdh-story-next" aria-label="Next story"
                                    class="w-10 h-10 rounded-full border border-[#E3D2B4] text-[#2B2118] hover:border-[#A8844A] hover:text-[#A8844A] transition cursor-pointer grid place-items-center text-lg">
                                &rsaquo;
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </section>

    @elseif($sec['type'] === 'home_faq_contact')
        <section id="contact" data-section-id="{{ $sec['id'] ?? '' }}" class="bg-[#F0E5D1] py-20 sm:py-24">
            <div class="max-w-6xl mx-auto px-6 grid md:grid-cols-2 gap-12 md:gap-14 items-start">
                <div class="rdh-reveal">
                    <h2 class="font-editorial font-serif text-[36px] sm:text-[42px] font-semibold text-[#2B2118] mb-6">
                        {{ __($sec['faq_heading'] ?? 'Frequently asked questions') }}
                    </h2>
                    <div class="divide-y divide-[#E3D2B4] border-t border-b border-[#E3D2B4]">
                        @foreach($faqs as $faq)
                            <details class="rdh-faq-item py-4" style="font-family:'Hind Siliguri',sans-serif">
                                <summary class="cursor-pointer flex items-center justify-between gap-4 text-[17px] font-medium text-[#2B2118]">
                                    <span>{{ $faq->question }}</span>
                                </summary>
                                <p class="mt-2.5 text-[#7B6B58] text-[15px] leading-relaxed">{{ $faq->answer }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>

                <div class="rdh-reveal bg-[#FFFDF9] p-8 sm:p-11 outline outline-1 outline-[#A8844A] -outline-offset-[10px] text-center" data-delay="120">
                    <h2 class="font-editorial font-serif text-[32px] sm:text-[36px] font-semibold text-[#2B2118] mb-3">
                        {{ __($sec['card_heading'] ?? 'Ready to start your beauty career?') }}
                    </h2>
                    <p class="text-[#7B6B58] text-[15px] mb-5">
                        {{ __($sec['card_subtitle'] ?? 'Ask about batches, online access or bridal services.') }}
                    </p>
                    <div class="space-y-1.5 text-[15px] text-[#7B6B58]">
                        <p>{{ $contactPhone }}</p>
                        <p>{{ $contactEmail }}</p>
                        <p style="font-family:'Hind Siliguri',sans-serif">{{ $contactAddress }}</p>
                    </div>
                    <div class="flex flex-wrap justify-center gap-3 mt-7">
                        <a href="{{ route('courses.index') }}" class="rdh-btn-gold">{{ __('Browse Courses') }}</a>
                        <a href="{{ route('contact') }}" class="rdh-btn-outline">{{ __('Contact Us') }}</a>
                    </div>
                </div>
            </div>
        </section>

    @else
        @include('partials.builder-custom-section', ['sec' => $sec])
    @endif
@endforeach

<script>
document.addEventListener('DOMContentLoaded', function () {
    const filterButtons = document.querySelectorAll('.rdh-cat-filter button[data-filter]');
    const courseCards = document.querySelectorAll('.rdh-course-card');

    filterButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const selected = btn.dataset.filter;
            filterButtons.forEach(function (b) {
                const active = b === btn;
                b.setAttribute('aria-pressed', active ? 'true' : 'false');
                b.classList.toggle('bg-[#2B2118]', active);
                b.classList.toggle('text-[#DCC38B]', active);
                b.classList.toggle('border-[#2B2118]', active);
                b.classList.toggle('bg-[#FFFDF9]', !active);
                b.classList.toggle('text-[#2B2118]', !active);
                b.classList.toggle('border-[#E3D2B4]', !active);
            });
            courseCards.forEach(function (card) {
                const match = selected === 'all' || card.dataset.category === selected;
                card.classList.toggle('hidden', !match);
            });
        });
    });

    const stories = @json($testimonialPayload);
    if (stories.length > 1) {
        let index = 0;
        const quoteEl = document.getElementById('rdh-story-quote');
        const nameEl = document.getElementById('rdh-story-name');
        const courseEl = document.getElementById('rdh-story-course');
        const initialEl = document.getElementById('rdh-story-initial');
        const dots = document.querySelectorAll('.rdh-story-dot');
        const prevBtn = document.getElementById('rdh-story-prev');
        const nextBtn = document.getElementById('rdh-story-next');

        if (quoteEl && prevBtn && nextBtn) {
            const fadeEls = [quoteEl, nameEl, courseEl, initialEl].filter(Boolean);
            function renderStory(nextIndex) {
                index = (nextIndex + stories.length) % stories.length;
                const s = stories[index];
                fadeEls.forEach(function (el) { el.classList.add('is-switching'); });
                setTimeout(function () {
                    quoteEl.textContent = s.quote;
                    nameEl.textContent = s.name;
                    courseEl.textContent = s.course;
                    initialEl.textContent = s.initial;
                    fadeEls.forEach(function (el) { el.classList.remove('is-switching'); });
                }, 170);
                dots.forEach(function (dot, i) {
                    dot.classList.toggle('bg-[#A8844A]', i === index);
                    dot.classList.toggle('bg-[#E3D2B4]', i !== index);
                });
            }

            prevBtn.addEventListener('click', function () { renderStory(index - 1); });
            nextBtn.addEventListener('click', function () { renderStory(index + 1); });
        }
    }
});
</script>
@endsection
