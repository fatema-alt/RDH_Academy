@extends('layouts.app')

@section('title', 'About RDH Academy of Beautification — Our Story, Founder & Training Philosophy')
@section('meta_description', 'Learn about RDH Academy of Beautification in Mirpur, Dhaka — founded by Habiba Akter in 2020 with 80% practical beauty, makeup, hair, and skincare training.')

@section('content')
@php
    $sectionsToRender = $pageSections ?? app(\App\Services\LandingPageBuilderService::class)->aboutDefaultSections();

    $contactAddress = \App\Models\Setting::getValue('contact_address', 'Mirpur-6, Dhaka, Bangladesh');
    $contactPhone = \App\Models\Setting::getValue('contact_phone', '01816692116');
    $contactEmail = \App\Models\Setting::getValue('contact_email', 'info@rdhacademyofbeautification.com');

    $courseList = $courses ?? collect();
    $resolveAsset = fn (?string $path, string $fallback) => $path
        ? (str_starts_with($path, 'http') ? $path : asset(ltrim($path, '/')))
        : asset($fallback);

    $findCourseImg = function (string $keyword, string $fallback) use ($courseList, $resolveAsset) {
        $kw = strtolower(trim($keyword));
        $match = $kw !== '' ? $courseList->first(function ($c) use ($kw) {
            return str_contains(strtolower($c->title . ' ' . ($c->slug ?? '') . ' ' . ($c->short_description ?? '')), $kw);
        }) : null;
        if ($match && $match->thumbnail) {
            return $resolveAsset($match->thumbnail, $fallback);
        }
        return $resolveAsset($fallback, $fallback);
    };

    $findCourseUrl = function (string $keyword) use ($courseList) {
        $kw = strtolower(trim($keyword));
        $match = $kw !== '' ? $courseList->first(function ($c) use ($kw) {
            return str_contains(strtolower($c->title . ' ' . ($c->slug ?? '')), $kw);
        }) : null;
        return $match ? route('courses.show', $match->slug) : route('courses.index', ['q' => $keyword]);
    };
@endphp

@foreach($sectionsToRender as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif
    @php $type = $sec['type'] ?? ''; @endphp

    @if($type === 'about_hero')
        <section class="rdh-hero-bg border-b border-[#E3D2B4] py-14 sm:py-20 overflow-hidden">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                <div class="lg:col-span-7 space-y-6">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h1 class="font-serif text-[clamp(32px,4.4vw,54px)] font-medium text-[#2B2118] leading-[1.16]" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                        {{ $sec['heading'] ?? 'দক্ষতা থেকে আত্মবিশ্বাস, আত্মবিশ্বাস থেকে সফলতা।' }}
                    </h1>
                    @if(!empty($sec['body']))
                        <p class="text-[#7B6B58] text-base sm:text-lg leading-relaxed max-w-2xl" style="font-family:'Hind Siliguri',sans-serif">
                            {{ $sec['body'] }}
                        </p>
                    @endif
                    <div class="flex flex-col sm:flex-row flex-wrap gap-3.5 pt-2">
                        @if(!empty($sec['primary_cta_text']))
                            <a href="{{ $sec['primary_cta_url'] ?? route('courses.index') }}" class="rdh-btn-gold w-full sm:w-auto text-center" style="font-family:'Hind Siliguri',sans-serif">
                                {{ $sec['primary_cta_text'] }}
                            </a>
                        @endif
                        @if(!empty($sec['secondary_cta_text']))
                            <a href="{{ $sec['secondary_cta_url'] ?? route('free-session.show') }}" class="rdh-btn-outline w-full sm:w-auto text-center" style="font-family:'Hind Siliguri',sans-serif">
                                {{ $sec['secondary_cta_text'] }}
                            </a>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-5 flex justify-center lg:justify-end">
                    <div class="relative w-full max-w-[400px]">
                        <div class="aspect-[4/5] rounded-t-full rounded-b-[14px] overflow-hidden border border-[#A8844A]/50 outline outline-1 outline-[#A8844A] outline-offset-[10px] bg-[#2B2118] shadow-xl">
                            <img src="{{ $resolveAsset($sec['image'] ?? '/images/hero-salon.jpg', 'images/hero-salon.jpg') }}"
                                 alt="{{ $sec['heading'] ?? 'RDH Academy of Beautification studio training environment' }}"
                                 class="w-full h-full object-cover object-center">
                        </div>
                        @if(!empty($sec['badge_title']) || !empty($sec['badge_subtitle']))
                            <div class="hidden sm:flex items-center gap-3 bg-[#FFFDF9] border border-[#A8844A]/50 px-4 py-3 shadow-md absolute -left-6 bottom-8">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#A8844A]"></span>
                                <div class="text-xs leading-tight">
                                    <div class="font-semibold text-[#2B2118] tracking-[0.06em] uppercase">{{ $sec['badge_title'] ?? 'Est. 2020' }}</div>
                                    <div class="text-[#7B6B58]">{{ $sec['badge_subtitle'] ?? 'Mirpur-6 Studio, Dhaka' }}</div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>

    @elseif($type === 'about_stats')
        <section class="bg-[#FBF7F0] py-14 sm:py-16 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                    @foreach([1, 2, 3, 4] as $n)
                        <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 sm:p-7 space-y-2 hover:border-[#A8844A] transition">
                            <div class="w-10 h-10 rounded-full bg-[#F0E5D1] border border-[#A8844A]/35 text-[#A8844A] grid place-items-center">
                                @if($n === 1)
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                                @elseif($n === 2)
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                @elseif($n === 3)
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                @endif
                            </div>
                            <div class="font-serif text-3xl sm:text-4xl font-semibold text-[#2B2118]">{{ $sec["s{$n}_value"] ?? '' }}</div>
                            <div class="text-xs font-semibold uppercase tracking-[0.12em] text-[#A8844A]">{{ $sec["s{$n}_label"] ?? '' }}</div>
                            <p class="text-xs text-[#7B6B58]">{{ $sec["s{$n}_sub"] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

    @elseif($type === 'about_story')
        <section class="bg-[#F0E5D1] py-16 sm:py-24 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 lg:gap-14 items-center">
                <div class="lg:col-span-5">
                    <div class="relative bg-[#FFFDF9] p-3 border border-[#E3D2B4] shadow-md">
                        <img src="{{ $resolveAsset($sec['image'] ?? '/images/learn-offline.jpg', 'images/learn-offline.jpg') }}"
                             alt="{{ $sec['heading'] ?? 'RDH Academy hands-on beauty training session' }}"
                             class="w-full aspect-[4/5] object-cover">
                    </div>
                </div>
                <div class="lg:col-span-7 space-y-5">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h2 class="font-serif text-[clamp(28px,3.8vw,44px)] font-medium text-[#2B2118] leading-snug" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                        {{ $sec['heading'] ?? 'একটি ছোট স্বপ্ন থেকে একটি বড় উদ্যোগ' }}
                    </h2>
                    <div class="w-16 h-px bg-[#A8844A]"></div>
                    <div class="space-y-3.5 text-[#2B2118]/90 text-[15px] sm:text-base leading-[1.85]" style="font-family:'Hind Siliguri',sans-serif">
                        @foreach($sec['paragraphs'] ?? [] as $pIdx => $para)
                            <p class="{{ $pIdx === 2 ? 'font-medium text-[#2B2118] border-l-2 border-[#A8844A] pl-4' : '' }}">{{ $para }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
        </section>

    @elseif($type === 'about_pillars')
        <section class="bg-[#FBF7F0] py-16 sm:py-24 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rdh-section-title text-center mb-12">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">{{ $sec['heading'] ?? 'Mission, Vision & Core Values' }}</h2>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 space-y-4 hover:border-[#A8844A] hover:-translate-y-0.5 transition">
                        <div class="w-11 h-11 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] grid place-items-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg>
                        </div>
                        <div class="text-[11px] font-semibold tracking-[0.18em] uppercase text-[#A8844A]">{{ $sec['mission_title'] ?? 'OUR MISSION' }}</div>
                        <p class="text-[15px] text-[#2B2118] leading-[1.8]" style="font-family:'Hind Siliguri',sans-serif">
                            {{ $sec['mission_body'] ?? '' }}
                        </p>
                    </div>

                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 space-y-4 hover:border-[#A8844A] hover:-translate-y-0.5 transition">
                        <div class="w-11 h-11 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] grid place-items-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </div>
                        <div class="text-[11px] font-semibold tracking-[0.18em] uppercase text-[#A8844A]">{{ $sec['vision_title'] ?? 'OUR VISION' }}</div>
                        <p class="text-[15px] text-[#2B2118] leading-[1.8]" style="font-family:'Hind Siliguri',sans-serif">
                            {{ $sec['vision_body'] ?? '' }}
                        </p>
                    </div>

                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 space-y-4 hover:border-[#A8844A] hover:-translate-y-0.5 transition">
                        <div class="w-11 h-11 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] grid place-items-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                        </div>
                        <div class="text-[11px] font-semibold tracking-[0.18em] uppercase text-[#A8844A]">{{ $sec['values_title'] ?? 'OUR VALUES' }}</div>
                        <ul class="grid grid-cols-1 gap-2 text-sm text-[#2B2118]">
                            @foreach($sec['values'] ?? [] as $val)
                                <li class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#A8844A]"></span>
                                    <span>{{ $val }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </section>

    @elseif($type === 'about_why')
        <section class="bg-[#F0E5D1] py-16 sm:py-24 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rdh-section-title text-center mb-12">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                        {{ $sec['heading'] ?? 'কেন RDH Academy বেছে নেবেন?' }}
                    </h2>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($sec['items'] ?? [] as $wIdx => $line)
                        @php
                            $parts = explode('|', $line, 2);
                            $title = trim($parts[0] ?? '');
                            $desc = trim($parts[1] ?? '');
                        @endphp
                        @if($title !== '')
                            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-3 hover:border-[#A8844A] transition">
                                <div class="flex items-center justify-between">
                                    <span class="font-serif text-2xl font-medium text-[#A8844A]">{{ str_pad((string) ($wIdx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="w-8 h-px bg-[#E3D2B4]"></span>
                                </div>
                                <h3 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $title }}</h3>
                                @if($desc !== '')
                                    <p class="text-sm text-[#7B6B58] leading-relaxed" style="font-family:'Hind Siliguri',sans-serif">{{ $desc }}</p>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>

    @elseif($type === 'about_faculty')
        <section class="rdh-marble-bg relative overflow-hidden py-16 sm:py-24 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 lg:gap-16 items-center">
                <div class="lg:col-span-5 flex justify-center">
                    <div class="relative w-full max-w-[360px]">
                        <div class="aspect-[3/4] rounded-t-full rounded-b-[10px] overflow-hidden outline outline-1 outline-[#A8844A] outline-offset-[10px] bg-gradient-to-br from-[#bf9d63] to-[#5b4126] shadow-xl">
                            <img src="{{ $resolveAsset($sec['image'] ?? '/images/founder-award-2025.webp', 'images/founder-award-2025.webp') }}"
                                 alt="{{ $sec['name'] ?? 'Habiba Akter — Founder & Principal Trainer' }}"
                                 class="w-full h-full object-cover object-top">
                        </div>
                        @if(!empty($sec['badge']))
                            <span class="absolute top-6 left-4 px-3.5 py-1.5 bg-[#2B2118] border border-[#DCC38B]/60 text-[#DCC38B] text-[11px] font-medium tracking-[0.18em] uppercase shadow">
                                {{ $sec['badge'] }}
                            </span>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-7 space-y-5">
                    <div>
                        @if(!empty($sec['eyebrow']))
                            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-1.5">{{ $sec['eyebrow'] }}</span>
                        @endif
                        <h2 class="font-serif text-[clamp(32px,4.2vw,52px)] font-medium text-[#2B2118] leading-tight" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                            {{ $sec['name'] ?? 'হাবিবা আক্তার · Habiba Akter' }}
                        </h2>
                        @if(!empty($sec['designation']))
                            <p class="text-xs uppercase tracking-[0.16em] text-[#7B6B58] font-medium mt-1">{{ $sec['designation'] }}</p>
                        @endif
                    </div>

                    <div class="space-y-3 text-[#2B2118]/90 text-[15px] leading-[1.85]" style="font-family:'Hind Siliguri',sans-serif">
                        @foreach($sec['bio_paragraphs'] ?? [] as $bp)
                            <p>{{ $bp }}</p>
                        @endforeach
                    </div>

                    @if(!empty($sec['quote']))
                        <blockquote class="font-script text-3xl sm:text-4xl text-[#A8844A] leading-snug pt-1">
                            {{ $sec['quote'] }}
                        </blockquote>
                    @endif

                    @if(!empty($sec['achievements']))
                        <div class="pt-3 border-t border-[#E3D2B4]">
                            <div class="text-[11px] font-semibold tracking-[0.16em] uppercase text-[#A8844A] mb-2.5">{{ $sec['achievements_heading'] ?? 'Verified Experience & Milestones' }}</div>
                            <ul class="grid sm:grid-cols-2 gap-2.5 text-xs sm:text-sm text-[#2B2118]">
                                @foreach($sec['achievements'] as $ach)
                                    <li class="flex items-start gap-2"><span class="text-[#A8844A] font-bold">&bull;</span><span>{{ $ach }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </section>

    @elseif($type === 'about_philosophy')
        <section class="bg-[#2B2118] text-[#F3E8D4] py-16 sm:py-24 border-b border-[#A8844A]/35">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center max-w-2xl mx-auto space-y-3 mb-12">
                    @if(!empty($sec['badge']))
                        <span class="inline-block px-4 py-1 border border-[#DCC38B]/40 text-[#DCC38B] text-[11px] font-medium tracking-[0.2em] uppercase">
                            {{ $sec['badge'] }}
                        </span>
                    @endif
                    <h2 class="font-serif text-[clamp(32px,4.4vw,52px)] font-medium text-[#FBF7F0]">
                        {{ $sec['heading'] ?? 'Learn by Doing' }}
                    </h2>
                    @if(!empty($sec['subtitle']))
                        <p class="text-sm text-[#CDBB9C]">{{ $sec['subtitle'] }}</p>
                    @endif
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($sec['stages'] ?? [] as $sIdx => $line)
                        @php
                            $parts = explode('|', $line, 2);
                            $stTitle = trim($parts[0] ?? '');
                            $stDesc = trim($parts[1] ?? '');
                        @endphp
                        @if($stTitle !== '')
                            <div class="bg-[#3A2D21]/80 border border-[#A8844A]/35 p-7 space-y-3 hover:border-[#DCC38B] transition">
                                <div class="text-xs font-semibold tracking-[0.2em] uppercase text-[#DCC38B]">Stage {{ str_pad((string) ($sIdx + 1), 2, '0', STR_PAD_LEFT) }}</div>
                                <h3 class="font-serif text-3xl font-medium text-[#FBF7F0]">{{ $stTitle }}</h3>
                                <div class="w-10 h-px bg-[#A8844A]"></div>
                                @if($stDesc !== '')
                                    <p class="text-sm text-[#CDBB9C] leading-relaxed" style="font-family:'Hind Siliguri',sans-serif">{{ $stDesc }}</p>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>

    @elseif($type === 'about_programs')
        <section class="bg-[#FBF7F0] py-16 sm:py-24 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rdh-section-title text-center mb-12">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">
                        {{ $sec['heading'] ?? 'Explore Your Passion. Build Your Skills.' }}
                    </h2>
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
                    @foreach($sec['items'] ?? [] as $line)
                        @php
                            $parts = array_map('trim', explode('|', $line));
                            $catName = $parts[0] ?? '';
                            $kw = $parts[1] ?? $catName;
                            $fallbackImg = $parts[2] ?? 'images/hero-salon.jpg';
                        @endphp
                        @if($catName !== '')
                            <a href="{{ $findCourseUrl($kw) }}"
                               class="group bg-[#FFFDF9] border border-[#E3D2B4] overflow-hidden hover:border-[#A8844A] transition flex flex-col">
                                <div class="aspect-[4/3] overflow-hidden bg-[#F0E5D1]">
                                    <img src="{{ $findCourseImg($kw, $fallbackImg) }}"
                                         alt="{{ $catName }} training at RDH Academy"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                </div>
                                <div class="p-5 flex items-center justify-between gap-3">
                                    <h3 class="font-serif text-xl font-medium text-[#2B2118] group-hover:text-[#A8844A] transition">{{ $catName }}</h3>
                                    <span class="text-[#A8844A] text-sm shrink-0">&rarr;</span>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>

    @elseif($type === 'about_learning')
        <section class="bg-[#F0E5D1] py-16 sm:py-24 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rdh-section-title text-center mb-12">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">{{ $sec['heading'] ?? 'Learning Opportunities' }}</h2>
                </div>

                <div class="grid md:grid-cols-3 gap-7">
                    @foreach([1, 2, 3] as $n)
                        <a href="{{ $sec["f{$n}_url"] ?? '/courses' }}" class="group bg-[#FFFDF9] border border-[#E3D2B4] overflow-hidden hover:border-[#A8844A] transition">
                            <div class="aspect-[4/3] overflow-hidden bg-[#2B2118]">
                                <img src="{{ $resolveAsset($sec["f{$n}_image"] ?? 'images/learn-recorded.jpg', 'images/learn-recorded.jpg') }}"
                                     alt="{{ $sec["f{$n}_title"] ?? '' }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            </div>
                            <div class="p-6 space-y-2">
                                <div class="text-[11px] font-semibold tracking-[0.16em] uppercase text-[#A8844A]">{{ $sec["f{$n}_badge"] ?? '' }}</div>
                                <h3 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $sec["f{$n}_title"] ?? '' }}</h3>
                                <p class="text-sm text-[#7B6B58]" style="font-family:'Hind Siliguri',sans-serif">{{ $sec["f{$n}_desc"] ?? '' }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>

    @elseif($type === 'about_careers')
        <section class="bg-[#FBF7F0] py-16 sm:py-24 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="max-w-3xl mx-auto text-center space-y-3 mb-12">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">
                        {{ $sec['heading'] ?? 'Your Skills Can Create New Opportunities' }}
                    </h2>
                    @if(!empty($sec['description']))
                        <p class="text-[15px] text-[#7B6B58] leading-relaxed" style="font-family:'Hind Siliguri',sans-serif">
                            {{ $sec['description'] }}
                        </p>
                    @endif
                </div>

                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($sec['items'] ?? [] as $line)
                        @php
                            $parts = explode('|', $line, 2);
                            $roleTitle = trim($parts[0] ?? '');
                            $roleDesc = trim($parts[1] ?? '');
                        @endphp
                        @if($roleTitle !== '')
                            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-3 hover:border-[#A8844A] transition">
                                <div class="w-9 h-9 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] grid place-items-center text-sm font-serif font-semibold">
                                    &starf;
                                </div>
                                <h3 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $roleTitle }}</h3>
                                @if($roleDesc !== '')
                                    <p class="text-xs text-[#7B6B58] leading-relaxed">{{ $roleDesc }}</p>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>

    @elseif($type === 'about_gallery')
        <section class="bg-[#F0E5D1] py-16 sm:py-24 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rdh-section-title text-center mb-12">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">
                        {{ $sec['heading'] ?? 'A Place Where Skills Come to Life' }}
                    </h2>
                </div>

                <div class="grid md:grid-cols-12 gap-5">
                    <div class="md:col-span-6 relative group overflow-hidden border border-[#E3D2B4] bg-[#2B2118]">
                        <img src="{{ $resolveAsset($sec['img1'] ?? 'images/hero-salon.jpg', 'images/hero-salon.jpg') }}" alt="{{ $sec['img1_label'] ?? 'Training Studio' }}" class="w-full h-72 sm:h-96 object-cover group-hover:scale-105 transition duration-500">
                        <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#2B2118]/90 via-[#2B2118]/40 to-transparent p-5">
                            <span class="text-[11px] tracking-[0.16em] uppercase text-[#DCC38B] font-medium">{{ $sec['img1_label'] ?? 'Training Studio' }}</span>
                        </div>
                    </div>

                    <div class="md:col-span-6 grid grid-cols-2 gap-5">
                        <div class="col-span-2 relative group overflow-hidden border border-[#E3D2B4] bg-[#2B2118]">
                            <img src="{{ $resolveAsset($sec['img2'] ?? 'images/learn-offline.jpg', 'images/learn-offline.jpg') }}" alt="{{ $sec['img2_label'] ?? 'Practical Demonstrations' }}" class="w-full h-44 sm:h-48 object-cover group-hover:scale-105 transition duration-500">
                            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#2B2118]/90 to-transparent p-4">
                                <span class="text-[11px] tracking-[0.16em] uppercase text-[#DCC38B] font-medium">{{ $sec['img2_label'] ?? 'Practical Demonstrations' }}</span>
                            </div>
                        </div>
                        <div class="relative group overflow-hidden border border-[#E3D2B4] bg-[#2B2118]">
                            <img src="{{ $resolveAsset($sec['img3'] ?? 'images/learn-recorded.jpg', 'images/learn-recorded.jpg') }}" alt="{{ $sec['img3_label'] ?? 'Professional Equipment' }}" class="w-full h-40 sm:h-44 object-cover group-hover:scale-105 transition duration-500">
                            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#2B2118]/90 to-transparent p-3.5">
                                <span class="text-[11px] tracking-[0.14em] uppercase text-[#DCC38B] font-medium">{{ $sec['img3_label'] ?? 'Professional Equipment' }}</span>
                            </div>
                        </div>
                        <div class="relative group overflow-hidden border border-[#E3D2B4] bg-[#2B2118]">
                            <img src="{{ $resolveAsset($sec['img4'] ?? 'images/learn-live.jpg', 'images/learn-live.jpg') }}" alt="{{ $sec['img4_label'] ?? 'Student Activities' }}" class="w-full h-40 sm:h-44 object-cover group-hover:scale-105 transition duration-500">
                            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#2B2118]/90 to-transparent p-3.5">
                                <span class="text-[11px] tracking-[0.14em] uppercase text-[#DCC38B] font-medium">{{ $sec['img4_label'] ?? 'Student Activities' }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    @elseif($type === 'about_stories' && ($testimonials ?? collect())->isNotEmpty())
        <section class="rdh-marble-bg py-16 sm:py-24 border-b border-[#E3D2B4]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="rdh-section-title text-center mb-12">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">{{ $sec['heading'] ?? 'Every Student Has a Story' }}</h2>
                </div>

                <div class="grid md:grid-cols-3 gap-6">
                    @foreach($testimonials->take(6) as $t)
                        <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 flex flex-col justify-between space-y-5 hover:border-[#A8844A] transition">
                            <p class="text-[15px] text-[#2B2118] leading-[1.8]" style="font-family:'Hind Siliguri',sans-serif">
                                “{{ $t->quote }}”
                            </p>
                            <div class="flex items-center gap-3.5 pt-4 border-t border-[#E3D2B4]">
                                @if($t->avatar)
                                    <img src="{{ asset(ltrim($t->avatar, '/')) }}" alt="{{ $t->student_name }}" class="w-11 h-11 rounded-full object-cover border border-[#A8844A]/40">
                                @else
                                    <div class="w-11 h-11 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] font-serif text-lg font-semibold grid place-items-center shrink-0">
                                        {{ mb_substr($t->student_name, 0, 1) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="font-medium text-sm text-[#2B2118] truncate">{{ $t->student_name }}</div>
                                    <div class="text-xs text-[#7B6B58] truncate">{{ $t->course_title }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

    @elseif($type === 'about_admissions')
        <section class="bg-[#2B2118] text-[#F3E8D4] py-16 sm:py-24 border-b border-[#A8844A]/35">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                <div class="lg:col-span-5 space-y-5">
                    @if(!empty($sec['eyebrow']))
                        <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#DCC38B] block">{{ $sec['eyebrow'] }}</span>
                    @endif
                    <h2 class="font-serif text-[clamp(30px,4vw,44px)] font-medium text-[#FBF7F0]">{{ $sec['heading'] ?? 'Start Your Learning Journey' }}</h2>

                    <div class="space-y-3 text-sm text-[#CDBB9C]" style="font-family:'Hind Siliguri',sans-serif">
                        <div class="font-semibold text-[#DCC38B] uppercase tracking-[0.12em] text-xs font-sans">{{ $sec['policy_heading'] ?? 'Eligibility & Policy' }}</div>
                        <ul class="space-y-2">
                            @foreach($sec['bullets'] ?? [] as $bullet)
                                <li class="flex items-start gap-2">
                                    <span class="text-[#DCC38B]">&bull;</span>
                                    <span>{{ $bullet }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="bg-[#3A2D21] border border-[#A8844A]/35 p-5 space-y-1.5 text-sm">
                        <div class="text-[11px] uppercase tracking-[0.16em] text-[#DCC38B] font-semibold">{{ $sec['campus_label'] ?? 'Campus & Admissions Desk' }}</div>
                        <p class="text-[#F3E8D4]" style="font-family:'Hind Siliguri',sans-serif">{{ $contactAddress }}</p>
                        <p class="text-[#CDBB9C]">Hotline: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}" class="text-[#DCC38B] hover:underline">{{ $contactPhone }}</a></p>
                        <p class="text-[#CDBB9C]">Email: {{ $contactEmail }}</p>
                    </div>
                </div>

                <div class="lg:col-span-7 bg-[#3A2D21]/60 border border-[#A8844A]/35 p-7 sm:p-9 space-y-6">
                    <div class="text-xs font-semibold tracking-[0.18em] uppercase text-[#DCC38B]">{{ $sec['steps_heading'] ?? '5-Step Admission Process' }}</div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach($sec['steps'] ?? [] as $stIdx => $line)
                            @php
                                $parts = explode('|', $line, 2);
                                $stepTitle = trim($parts[0] ?? '');
                                $stepDesc = trim($parts[1] ?? '');
                            @endphp
                            @if($stepTitle !== '')
                                <div class="p-4 border border-[#A8844A]/25 bg-[#2B2118]/60 space-y-1">
                                    <div class="text-[11px] font-semibold tracking-[0.16em] text-[#DCC38B]">STEP {{ str_pad((string) ($stIdx + 1), 2, '0', STR_PAD_LEFT) }}</div>
                                    <div class="font-serif text-xl font-medium text-[#FBF7F0]">{{ $stepTitle }}</div>
                                    @if($stepDesc !== '')
                                        <p class="text-xs text-[#CDBB9C] leading-relaxed">{{ $stepDesc }}</p>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                    @if(!empty($sec['cta_text']))
                        <div class="pt-2">
                            <a href="{{ $sec['cta_url'] ?? route('free-session.show') }}" class="rdh-btn-gold w-full sm:w-auto text-center">
                                {{ $sec['cta_text'] }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </section>

    @elseif($type === 'about_faq_cta')
        <section class="bg-[#FBF7F0] py-16 sm:py-24">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
                <div>
                    <div class="rdh-section-title text-center mb-10">
                        @if(!empty($sec['faq_eyebrow']))
                            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">{{ $sec['faq_eyebrow'] }}</span>
                        @endif
                        <h2 class="font-serif text-[clamp(30px,4vw,44px)] font-medium text-[#2B2118]">{{ $sec['faq_heading'] ?? 'Frequently Asked Questions' }}</h2>
                    </div>

                    <div class="divide-y divide-[#E3D2B4] border-t border-b border-[#E3D2B4]">
                        @foreach($sec['faqs'] ?? [] as $line)
                            @php
                                $parts = explode('|', $line, 2);
                                $q = trim($parts[0] ?? '');
                                $a = trim($parts[1] ?? '');
                            @endphp
                            @if($q !== '')
                                <details class="rdh-faq-item py-4">
                                    <summary class="cursor-pointer flex items-center justify-between gap-4 text-[17px] font-medium text-[#2B2118]">
                                        <span>{{ $q }}</span>
                                    </summary>
                                    @if($a !== '')
                                        <p class="mt-2.5 text-[#7B6B58] text-[15px] leading-relaxed">{{ $a }}</p>
                                    @endif
                                </details>
                            @endif
                        @endforeach
                    </div>
                </div>

                <div class="bg-[#2B2118] text-[#F3E8D4] border border-[#A8844A]/45 p-8 sm:p-12 text-center space-y-6 outline outline-1 outline-[#A8844A]/35 -outline-offset-[10px]">
                    <h2 class="font-serif text-[clamp(28px,3.8vw,42px)] font-medium text-[#FBF7F0]" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                        {{ $sec['cta_heading'] ?? 'আপনার দক্ষতার যাত্রা শুরু হোক আজ থেকেই।' }}
                    </h2>
                    <div class="flex flex-col sm:flex-row justify-center gap-3.5">
                        @if(!empty($sec['cta_primary_text']))
                            <a href="{{ $sec['cta_primary_url'] ?? route('courses.index') }}" class="rdh-btn-gold w-full sm:w-auto text-center">{{ $sec['cta_primary_text'] }}</a>
                        @endif
                        @if(!empty($sec['cta_secondary_text']))
                            <a href="{{ $sec['cta_secondary_url'] ?? route('contact') }}" class="inline-flex items-center justify-center px-7 py-3 border border-[#DCC38B] text-[#DCC38B] text-xs font-medium tracking-[0.16em] uppercase hover:bg-[#DCC38B] hover:text-[#2B2118] transition w-full sm:w-auto">
                                {{ $sec['cta_secondary_text'] }}
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>

    @else
        @include('partials.builder-custom-section', ['sec' => $sec])
    @endif
@endforeach
@endsection
