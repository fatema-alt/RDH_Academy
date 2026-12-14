@extends('layouts.app')

@section('title', 'About RDH Academy of Beautification — Our Story, Founder & Training Philosophy')
@section('meta_description', 'Learn about RDH Academy of Beautification in Mirpur, Dhaka — founded by Habiba Akter in 2020 with 80% practical beauty, makeup, hair, and skincare training.')

@section('content')
@php
    $sectionsToRender = $pageSections ?? app(\App\Services\LandingPageBuilderService::class)->aboutDefaultSections();
    $sectionByType = collect($sectionsToRender)->keyBy('type');
    $heroSec = $sectionByType->get('about_hero', []);
    $pillarsSec = $sectionByType->get('about_pillars', []);
    $facultySec = $sectionByType->get('about_faculty', []);
    $admissionsSec = $sectionByType->get('about_admissions', []);

    $contactAddress = \App\Models\Setting::getValue('contact_address', 'Mirpur-6, Dhaka, Bangladesh');
    $contactPhone = \App\Models\Setting::getValue('contact_phone', '01816692116');
    $contactEmail = \App\Models\Setting::getValue('contact_email', 'info@rdhacademyofbeautification.com');

    $courseList = $courses ?? collect();
    $findCourseImg = function (array $keywords, string $fallback) use ($courseList) {
        $match = $courseList->first(function ($c) use ($keywords) {
            $haystack = strtolower($c->title . ' ' . ($c->slug ?? '') . ' ' . ($c->short_description ?? ''));
            foreach ($keywords as $kw) {
                if (str_contains($haystack, strtolower($kw))) return true;
            }
            return false;
        });
        if ($match && $match->thumbnail) {
            return str_starts_with($match->thumbnail, 'http') ? $match->thumbnail : asset(ltrim($match->thumbnail, '/'));
        }
        return asset($fallback);
    };
    $findCourseUrl = function (array $keywords, string $searchQuery) use ($courseList) {
        $match = $courseList->first(function ($c) use ($keywords) {
            $haystack = strtolower($c->title . ' ' . ($c->slug ?? ''));
            foreach ($keywords as $kw) {
                if (str_contains($haystack, strtolower($kw))) return true;
            }
            return false;
        });
        return $match ? route('courses.show', $match->slug) : route('courses.index', ['q' => $searchQuery]);
    };
@endphp

{{-- SECTION 01 – About Hero --}}
@if($heroSec['enabled'] ?? true)
<section class="rdh-hero-bg border-b border-[#E3D2B4] py-14 sm:py-20 overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 lg:gap-14 items-center">
        <div class="lg:col-span-7 space-y-6">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block">
                ABOUT RDH ACADEMY &middot; OUR STORY
            </span>
            <h1 class="font-serif text-[clamp(32px,4.4vw,54px)] font-medium text-[#2B2118] leading-[1.16]" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                দক্ষতা থেকে আত্মবিশ্বাস, আত্মবিশ্বাস থেকে সফলতা।
            </h1>
            <p class="text-[#7B6B58] text-base sm:text-lg leading-relaxed max-w-2xl" style="font-family:'Hind Siliguri',sans-serif">
                RDH Academy of Beautification একটি পেশাদার বিউটি ট্রেনিং ইনস্টিটিউট, যেখানে নারীরা আধুনিক বিউটি স্কিল, বাস্তব অভিজ্ঞতা এবং সঠিক দিকনির্দেশনার মাধ্যমে নিজেদের ক্যারিয়ার গড়ে তোলার সুযোগ পান।
            </p>
            <div class="flex flex-col sm:flex-row flex-wrap gap-3.5 pt-2">
                <a href="{{ route('courses.index') }}" class="rdh-btn-gold w-full sm:w-auto text-center" style="font-family:'Hind Siliguri',sans-serif">
                    আমাদের কোর্সসমূহ দেখুন
                </a>
                <a href="{{ route('free-session.show') }}" class="rdh-btn-outline w-full sm:w-auto text-center" style="font-family:'Hind Siliguri',sans-serif">
                    ফ্রি কাউন্সেলিং বুক করুন
                </a>
            </div>
        </div>

        <div class="lg:col-span-5 flex justify-center lg:justify-end">
            <div class="relative w-full max-w-[400px]">
                <div class="aspect-[4/5] rounded-t-full rounded-b-[14px] overflow-hidden border border-[#A8844A]/50 outline outline-1 outline-[#A8844A] outline-offset-[10px] bg-[#2B2118] shadow-xl">
                    <img src="{{ asset('images/hero-salon.jpg') }}"
                         alt="RDH Academy of Beautification studio training environment"
                         class="w-full h-full object-cover object-center">
                </div>
                <div class="hidden sm:flex items-center gap-3 bg-[#FFFDF9] border border-[#A8844A]/50 px-4 py-3 shadow-md absolute -left-6 bottom-8">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#A8844A]"></span>
                    <div class="text-xs leading-tight">
                        <div class="font-semibold text-[#2B2118] tracking-[0.06em] uppercase">Est. 2020</div>
                        <div class="text-[#7B6B58]">Mirpur-6 Studio, Dhaka</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endif

{{-- SECTION 02 – Academy at a Glance --}}
<section class="bg-[#FBF7F0] py-14 sm:py-16 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 sm:p-7 space-y-2 hover:border-[#A8844A] transition">
                <div class="w-10 h-10 rounded-full bg-[#F0E5D1] border border-[#A8844A]/35 text-[#A8844A] grid place-items-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 100-18 9 9 0 000 18z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
                </div>
                <div class="font-serif text-3xl sm:text-4xl font-semibold text-[#2B2118]">10,000+</div>
                <div class="text-xs font-semibold uppercase tracking-[0.12em] text-[#A8844A]">Salon Clients</div>
                <p class="text-xs text-[#7B6B58]">Real-world beauty &amp; makeover experience</p>
            </div>
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 sm:p-7 space-y-2 hover:border-[#A8844A] transition">
                <div class="w-10 h-10 rounded-full bg-[#F0E5D1] border border-[#A8844A]/35 text-[#A8844A] grid place-items-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </div>
                <div class="font-serif text-3xl sm:text-4xl font-semibold text-[#2B2118]">5,000+</div>
                <div class="text-xs font-semibold uppercase tracking-[0.12em] text-[#A8844A]">Learners</div>
                <p class="text-xs text-[#7B6B58]">Trained across Bangladesh</p>
            </div>
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 sm:p-7 space-y-2 hover:border-[#A8844A] transition">
                <div class="w-10 h-10 rounded-full bg-[#F0E5D1] border border-[#A8844A]/35 text-[#A8844A] grid place-items-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                </div>
                <div class="font-serif text-3xl sm:text-4xl font-semibold text-[#2B2118]">80%</div>
                <div class="text-xs font-semibold uppercase tracking-[0.12em] text-[#A8844A]">Practical Training</div>
                <p class="text-xs text-[#7B6B58]">Hands-on practice with 20% theory</p>
            </div>
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 sm:p-7 space-y-2 hover:border-[#A8844A] transition">
                <div class="w-10 h-10 rounded-full bg-[#F0E5D1] border border-[#A8844A]/35 text-[#A8844A] grid place-items-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </div>
                <div class="font-serif text-3xl sm:text-4xl font-semibold text-[#2B2118]">2020</div>
                <div class="text-xs font-semibold uppercase tracking-[0.12em] text-[#A8844A]">Established</div>
                <p class="text-xs text-[#7B6B58]">Built from RDH Makeover &amp; Skin Care Salon</p>
            </div>
        </div>
    </div>
</section>

{{-- SECTION 03 – Our Story --}}
<section class="bg-[#F0E5D1] py-16 sm:py-24 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 lg:gap-14 items-center">
        <div class="lg:col-span-5">
            <div class="relative bg-[#FFFDF9] p-3 border border-[#E3D2B4] shadow-md">
                <img src="{{ asset('images/learn-offline.jpg') }}"
                     alt="RDH Academy hands-on beauty training session"
                     class="w-full aspect-[4/5] object-cover">
            </div>
        </div>
        <div class="lg:col-span-7 space-y-5">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block">OUR STORY &middot; SINCE 2020</span>
            <h2 class="font-serif text-[clamp(28px,3.8vw,44px)] font-medium text-[#2B2118] leading-snug" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                একটি ছোট স্বপ্ন থেকে একটি বড় উদ্যোগ
            </h2>
            <div class="w-16 h-px bg-[#A8844A]"></div>
            <div class="space-y-3.5 text-[#2B2118]/90 text-[15px] sm:text-base leading-[1.85]" style="font-family:'Hind Siliguri',sans-serif">
                <p>RDH Academy of Beautification-এর যাত্রা শুরু হয় ২০২০ সালে, RDH Makeover &amp; Skin Care Salon-এর অভিজ্ঞতা ও সাফল্যের ধারাবাহিকতায়।</p>
                <p>আমরা লক্ষ্য করেছি, অনেক নারী বিউটি ইন্ডাস্ট্রিতে কাজ করতে আগ্রহী হলেও সঠিক প্রশিক্ষণ, বাস্তব অভিজ্ঞতা এবং প্রয়োজনীয় দিকনির্দেশনার অভাবে নিজেদের দক্ষতা কাজে লাগাতে পারেন না।</p>
                <p class="font-medium text-[#2B2118] border-l-2 border-[#A8844A] pl-4">এই জায়গা থেকেই RDH Academy-এর উদ্যোগ।</p>
                <p>আমরা এমন একটি প্রশিক্ষণ পরিবেশ তৈরি করতে চেয়েছি, যেখানে একজন শিক্ষার্থী শুধু বইয়ের জ্ঞান নয়, বাস্তব কাজের অভিজ্ঞতাও অর্জন করতে পারবেন।</p>
                <p class="text-[#7B6B58]">আমাদের বিশ্বাস, একটি দক্ষতা একজন মানুষের জীবন বদলে দিতে পারে।</p>
            </div>
        </div>
    </div>
</section>

{{-- SECTION 04 – Mission, Vision & Core Values --}}
@if($pillarsSec['enabled'] ?? true)
<section class="bg-[#FBF7F0] py-16 sm:py-24 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rdh-section-title text-center mb-12">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">PURPOSE &amp; PRINCIPLES</span>
            <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">Mission, Vision &amp; Core Values</h2>
        </div>

        <div class="grid md:grid-cols-3 gap-6">
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 space-y-4 hover:border-[#A8844A] hover:-translate-y-0.5 transition">
                <div class="w-11 h-11 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] grid place-items-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/></svg>
                </div>
                <div class="text-[11px] font-semibold tracking-[0.18em] uppercase text-[#A8844A]">OUR MISSION</div>
                <p class="text-[15px] text-[#2B2118] leading-[1.8]" style="font-family:'Hind Siliguri',sans-serif">
                    মানসম্মত, আধুনিক ও বাস্তবমুখী বিউটি প্রশিক্ষণের মাধ্যমে দক্ষ এবং আত্মবিশ্বাসী প্রফেশনাল তৈরি করা।
                </p>
            </div>

            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 space-y-4 hover:border-[#A8844A] hover:-translate-y-0.5 transition">
                <div class="w-11 h-11 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] grid place-items-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </div>
                <div class="text-[11px] font-semibold tracking-[0.18em] uppercase text-[#A8844A]">OUR VISION</div>
                <p class="text-[15px] text-[#2B2118] leading-[1.8]" style="font-family:'Hind Siliguri',sans-serif">
                    বাংলাদেশের বিউটি ইন্ডাস্ট্রিতে দক্ষ জনশক্তি তৈরি এবং নারীদের স্বাবলম্বী হওয়ার সুযোগ সম্প্রসারণ করা।
                </p>
            </div>

            <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 space-y-4 hover:border-[#A8844A] hover:-translate-y-0.5 transition">
                <div class="w-11 h-11 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] grid place-items-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                </div>
                <div class="text-[11px] font-semibold tracking-[0.18em] uppercase text-[#A8844A]">OUR VALUES</div>
                <ul class="grid grid-cols-1 gap-2 text-sm text-[#2B2118]">
                    @foreach(['Quality Education', 'Practical Learning', 'Creativity', 'Professionalism', "Women's Empowerment", 'Continuous Growth'] as $val)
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
@endif

{{-- SECTION 05 – Why Choose RDH Academy? --}}
<section class="bg-[#F0E5D1] py-16 sm:py-24 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rdh-section-title text-center mb-12">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">THE RDH DIFFERENCE</span>
            <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                কেন RDH Academy বেছে নেবেন?
            </h2>
        </div>

        @php
            $whyFeatures = [
                ['01', 'Industry-Based Training', 'বাস্তব বিউটি ইন্ডাস্ট্রির কাজের অভিজ্ঞতার ভিত্তিতে তৈরি প্রশিক্ষণ।'],
                ['02', '80% Practical Learning', 'হাতে-কলমে অনুশীলন এবং বাস্তব কাজের মাধ্যমে শেখার সুযোগ।'],
                ['03', 'Experienced Trainers', 'অভিজ্ঞ প্রশিক্ষকদের কাছ থেকে প্রয়োজনীয় কৌশল ও গাইডলাইন শেখা।'],
                ['04', 'Multiple Learning Formats', 'Recorded, Live Online এবং Offline Classroom Training।'],
                ['05', 'Career-Focused Guidance', 'পেশাগত দক্ষতা, ক্লায়েন্ট হ্যান্ডলিং ও কাজের প্রস্তুতি।'],
                ['06', 'Supportive Learning Environment', 'শিক্ষার্থীদের শেখা, অনুশীলন এবং আত্মবিশ্বাস তৈরির সহায়ক পরিবেশ।'],
            ];
        @endphp

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($whyFeatures as [$num, $title, $desc])
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-3 hover:border-[#A8844A] transition">
                    <div class="flex items-center justify-between">
                        <span class="font-serif text-2xl font-medium text-[#A8844A]">{{ $num }}</span>
                        <span class="w-8 h-px bg-[#E3D2B4]"></span>
                    </div>
                    <h3 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $title }}</h3>
                    <p class="text-sm text-[#7B6B58] leading-relaxed" style="font-family:'Hind Siliguri',sans-serif">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- SECTION 06 – Founder & Principal Trainer --}}
@if($facultySec['enabled'] ?? true)
<section class="rdh-marble-bg relative overflow-hidden py-16 sm:py-24 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 lg:gap-16 items-center">
        <div class="lg:col-span-5 flex justify-center">
            <div class="relative w-full max-w-[360px]">
                <div class="aspect-[3/4] rounded-t-full rounded-b-[10px] overflow-hidden outline outline-1 outline-[#A8844A] outline-offset-[10px] bg-gradient-to-br from-[#bf9d63] to-[#5b4126] shadow-xl">
                    <img src="{{ asset('images/founder-award-2025.webp') }}"
                         alt="Habiba Akter — Founder & Principal Trainer, RDH Academy of Beautification"
                         class="w-full h-full object-cover object-top">
                </div>
                <span class="absolute top-6 left-4 px-3.5 py-1.5 bg-[#2B2118] border border-[#DCC38B]/60 text-[#DCC38B] text-[11px] font-medium tracking-[0.18em] uppercase shadow">
                    Founder
                </span>
            </div>
        </div>

        <div class="lg:col-span-7 space-y-5">
            <div>
                <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-1.5">
                    FOUNDER &amp; PRINCIPAL TRAINER
                </span>
                <h2 class="font-serif text-[clamp(32px,4.2vw,52px)] font-medium text-[#2B2118] leading-tight" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                    হাবিবা আক্তার &middot; Habiba Akter
                </h2>
                <p class="text-xs uppercase tracking-[0.16em] text-[#7B6B58] font-medium mt-1">
                    Founder &amp; Principal Trainer &middot; RDH Academy of Beautification
                </p>
            </div>

            <div class="space-y-3 text-[#2B2118]/90 text-[15px] leading-[1.85]" style="font-family:'Hind Siliguri',sans-serif">
                <p>আমি নিজেও একসময় শুধু স্বপ্ন দেখতাম। ছোট একটি সেলুন দিয়ে আমার যাত্রা শুরু হয়েছিল। এই পথচলায় আমি বুঝেছি, সঠিক প্রশিক্ষণ এবং দিকনির্দেশনা একজন নারীর জীবনে কত বড় পরিবর্তন আনতে পারে।</p>
                <p>RDH Academy প্রতিষ্ঠার মূল উদ্দেশ্য হলো নারীদের দক্ষ করে তোলা, তাদের আত্মবিশ্বাস বাড়ানো এবং নিজেদের পায়ে দাঁড়ানোর সুযোগ তৈরি করা।</p>
                <p>আমি বিশ্বাস করি, প্রত্যেক নারীর মধ্যে নিজেকে প্রতিষ্ঠিত করার ক্ষমতা রয়েছে।</p>
            </div>

            <blockquote class="font-script text-3xl sm:text-4xl text-[#A8844A] leading-snug pt-1">
                “She mentors, inspires, and shows you how.”
            </blockquote>

            <div class="pt-3 border-t border-[#E3D2B4]">
                <div class="text-[11px] font-semibold tracking-[0.16em] uppercase text-[#A8844A] mb-2.5">Verified Experience &amp; Milestones</div>
                <ul class="grid sm:grid-cols-2 gap-2.5 text-xs sm:text-sm text-[#2B2118]">
                    <li class="flex items-start gap-2"><span class="text-[#A8844A] font-bold">&bull;</span><span>Founder of RDH Makeover &amp; Skin Care Salon</span></li>
                    <li class="flex items-start gap-2"><span class="text-[#A8844A] font-bold">&bull;</span><span>Founder of RDH Academy of Beautification (2020)</span></li>
                    <li class="flex items-start gap-2"><span class="text-[#A8844A] font-bold">&bull;</span><span>12+ Years of Beauty Industry &amp; Salon Entrepreneurship Experience</span></li>
                    <li class="flex items-start gap-2"><span class="text-[#A8844A] font-bold">&bull;</span><span>80% Practical &amp; 20% Theory Training Approach</span></li>
                </ul>
            </div>
        </div>
    </div>
</section>
@endif

{{-- SECTION 07 – Our Training Philosophy --}}
<section class="bg-[#2B2118] text-[#F3E8D4] py-16 sm:py-24 border-b border-[#A8844A]/35">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto space-y-3 mb-12">
            <span class="inline-block px-4 py-1 border border-[#DCC38B]/40 text-[#DCC38B] text-[11px] font-medium tracking-[0.2em] uppercase">
                80% Practical &middot; 20% Theory
            </span>
            <h2 class="font-serif text-[clamp(32px,4.4vw,52px)] font-medium text-[#FBF7F0]">
                Learn by Doing
            </h2>
            <p class="text-sm text-[#CDBB9C]">A structured four-stage training methodology designed to turn observation into mastery.</p>
        </div>

        @php
            $stages = [
                ['01', 'Learn', 'প্রয়োজনীয় তত্ত্ব ও কৌশল বোঝা।'],
                ['02', 'Observe', 'প্রশিক্ষকের ডেমোনস্ট্রেশন দেখা।'],
                ['03', 'Practice', 'নিজে হাতে-কলমে কাজ অনুশীলন করা।'],
                ['04', 'Improve', 'ফিডব্যাক নিয়ে দক্ষতা উন্নত করা।'],
            ];
        @endphp

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach($stages as [$num, $stageTitle, $stageDesc])
                <div class="bg-[#3A2D21]/80 border border-[#A8844A]/35 p-7 space-y-3 hover:border-[#DCC38B] transition">
                    <div class="text-xs font-semibold tracking-[0.2em] uppercase text-[#DCC38B]">Stage {{ $num }}</div>
                    <h3 class="font-serif text-3xl font-medium text-[#FBF7F0]">{{ $stageTitle }}</h3>
                    <div class="w-10 h-px bg-[#A8844A]"></div>
                    <p class="text-sm text-[#CDBB9C] leading-relaxed" style="font-family:'Hind Siliguri',sans-serif">{{ $stageDesc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- SECTION 08 – Explore Our Training Programs --}}
<section class="bg-[#FBF7F0] py-16 sm:py-24 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rdh-section-title text-center mb-12">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">TRAINING PROGRAMS</span>
            <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">
                Explore Your Passion. Build Your Skills.
            </h2>
        </div>

        @php
            $programCategories = [
                ['Hair Styling & Haircut', ['hair', 'haircut', 'styling'], 'hair', 'images/learn-live.jpg'],
                ['Hair Colour & Hair Treatment', ['hair', 'rebonding', 'colour'], 'hair', 'images/learn-recorded.jpg'],
                ['Professional Makeup', ['makeup', 'bridal', 'beautification'], 'makeup', 'images/hero-salon.jpg'],
                ['Facial & Skincare', ['skin', 'facial', 'beautification'], 'facial', 'images/learn-offline.jpg'],
                ['Hydra Facial', ['hydra', 'facial', 'skin'], 'hydra', 'images/learn-recorded.jpg'],
                ['Manicure & Pedicure', ['manicure', 'pedicure', 'beautification'], 'manicure', 'images/learn-offline.jpg'],
                ['Threading & Piercing', ['threading', 'piercing', 'beautification'], 'threading', 'images/learn-live.jpg'],
            ];
        @endphp

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($programCategories as [$catName, $keywords, $queryTerm, $fallbackImg])
                <a href="{{ $findCourseUrl($keywords, $queryTerm) }}"
                   class="group bg-[#FFFDF9] border border-[#E3D2B4] overflow-hidden hover:border-[#A8844A] transition flex flex-col">
                    <div class="aspect-[4/3] overflow-hidden bg-[#F0E5D1]">
                        <img src="{{ $findCourseImg($keywords, $fallbackImg) }}"
                             alt="{{ $catName }} training at RDH Academy"
                             class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                    </div>
                    <div class="p-5 flex items-center justify-between gap-3">
                        <h3 class="font-serif text-xl font-medium text-[#2B2118] group-hover:text-[#A8844A] transition">{{ $catName }}</h3>
                        <span class="text-[#A8844A] text-sm shrink-0">&rarr;</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- SECTION 09 – Learning Opportunities --}}
<section class="bg-[#F0E5D1] py-16 sm:py-24 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rdh-section-title text-center mb-12">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">FLEXIBLE FORMATS</span>
            <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">Learning Opportunities</h2>
        </div>

        <div class="grid md:grid-cols-3 gap-7">
            <a href="{{ route('courses.index', ['category' => 'recorded']) }}" class="group bg-[#FFFDF9] border border-[#E3D2B4] overflow-hidden hover:border-[#A8844A] transition">
                <div class="aspect-[4/3] overflow-hidden bg-[#2B2118]">
                    <img src="{{ asset('images/learn-recorded.jpg') }}" alt="Recorded Online Courses" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                </div>
                <div class="p-6 space-y-2">
                    <div class="text-[11px] font-semibold tracking-[0.16em] uppercase text-[#A8844A]">Self-Paced</div>
                    <h3 class="font-serif text-2xl font-medium text-[#2B2118]">Recorded Online Courses</h3>
                    <p class="text-sm text-[#7B6B58]" style="font-family:'Hind Siliguri',sans-serif">নিজের সুবিধামতো সময়ে ভিডিও লেসন দেখে শিখুন।</p>
                </div>
            </a>

            <a href="{{ route('courses.index', ['category' => 'online']) }}" class="group bg-[#FFFDF9] border border-[#E3D2B4] overflow-hidden hover:border-[#A8844A] transition">
                <div class="aspect-[4/3] overflow-hidden bg-[#2B2118]">
                    <img src="{{ asset('images/learn-live.jpg') }}" alt="Live Online Courses" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                </div>
                <div class="p-6 space-y-2">
                    <div class="text-[11px] font-semibold tracking-[0.16em] uppercase text-[#A8844A]">Interactive</div>
                    <h3 class="font-serif text-2xl font-medium text-[#2B2118]">Live Online Courses</h3>
                    <p class="text-sm text-[#7B6B58]" style="font-family:'Hind Siliguri',sans-serif">লাইভ ক্লাসে প্রশিক্ষকের কাছ থেকে শিখুন এবং প্রশ্ন করুন।</p>
                </div>
            </a>

            <a href="{{ route('courses.index', ['category' => 'offline']) }}" class="group bg-[#FFFDF9] border border-[#E3D2B4] overflow-hidden hover:border-[#A8844A] transition">
                <div class="aspect-[4/3] overflow-hidden bg-[#2B2118]">
                    <img src="{{ asset('images/learn-offline.jpg') }}" alt="Offline Classroom Training" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                </div>
                <div class="p-6 space-y-2">
                    <div class="text-[11px] font-semibold tracking-[0.16em] uppercase text-[#A8844A]">Mirpur-6 Campus</div>
                    <h3 class="font-serif text-2xl font-medium text-[#2B2118]">Offline / Classroom Training</h3>
                    <p class="text-sm text-[#7B6B58]" style="font-family:'Hind Siliguri',sans-serif">স্টুডিওতে সরাসরি প্রশিক্ষণ ও হাতে-কলমে অনুশীলনের সুযোগ।</p>
                </div>
            </a>
        </div>
    </div>
</section>

{{-- SECTION 10 – Career Opportunities --}}
<section class="bg-[#FBF7F0] py-16 sm:py-24 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl mx-auto text-center space-y-3 mb-12">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block">CAREER PATHWAYS</span>
            <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">
                Your Skills Can Create New Opportunities
            </h2>
            <p class="text-[15px] text-[#7B6B58] leading-relaxed" style="font-family:'Hind Siliguri',sans-serif">
                বিউটি ইন্ডাস্ট্রি শুধু সৌন্দর্যচর্চার মধ্যে সীমাবদ্ধ নয়। সঠিক দক্ষতা ও অভিজ্ঞতা অর্জনের মাধ্যমে এই খাতে বিভিন্ন পেশাগত সুযোগ তৈরি হতে পারে।
            </p>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @foreach([
                ['Professional Beautician', 'Delivering full-spectrum skin, hair, and personal care services with confidence.'],
                ['Makeup Artist', 'Working across bridal, party, editorial, and special-event beauty styling.'],
                ['Salon Professional', 'Serving clients in established beauty salons with structured hygiene and consultation skills.'],
                ['Beauty Entrepreneur', 'Building an independent home studio, freelance service, or beauty brand.'],
            ] as [$roleTitle, $roleDesc])
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-3 hover:border-[#A8844A] transition">
                    <div class="w-9 h-9 rounded-full bg-[#F0E5D1] border border-[#A8844A]/40 text-[#A8844A] grid place-items-center text-sm font-serif font-semibold">
                        &starf;
                    </div>
                    <h3 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $roleTitle }}</h3>
                    <p class="text-xs text-[#7B6B58] leading-relaxed">{{ $roleDesc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- SECTION 11 – Inside Our Academy --}}
<section class="bg-[#F0E5D1] py-16 sm:py-24 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rdh-section-title text-center mb-12">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">INSIDE OUR ACADEMY</span>
            <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">
                A Place Where Skills Come to Life
            </h2>
        </div>

        <div class="grid md:grid-cols-12 gap-5">
            <div class="md:col-span-6 relative group overflow-hidden border border-[#E3D2B4] bg-[#2B2118]">
                <img src="{{ asset('images/hero-salon.jpg') }}" alt="RDH Academy Training Studio" class="w-full h-72 sm:h-96 object-cover group-hover:scale-105 transition duration-500">
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#2B2118]/90 via-[#2B2118]/40 to-transparent p-5">
                    <span class="text-[11px] tracking-[0.16em] uppercase text-[#DCC38B] font-medium">Training Studio</span>
                </div>
            </div>

            <div class="md:col-span-6 grid grid-cols-2 gap-5">
                <div class="col-span-2 relative group overflow-hidden border border-[#E3D2B4] bg-[#2B2118]">
                    <img src="{{ asset('images/learn-offline.jpg') }}" alt="Practical Demonstrations at RDH Academy" class="w-full h-44 sm:h-48 object-cover group-hover:scale-105 transition duration-500">
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#2B2118]/90 to-transparent p-4">
                        <span class="text-[11px] tracking-[0.16em] uppercase text-[#DCC38B] font-medium">Practical Demonstrations</span>
                    </div>
                </div>
                <div class="relative group overflow-hidden border border-[#E3D2B4] bg-[#2B2118]">
                    <img src="{{ asset('images/learn-recorded.jpg') }}" alt="Professional Equipment at RDH Academy" class="w-full h-40 sm:h-44 object-cover group-hover:scale-105 transition duration-500">
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#2B2118]/90 to-transparent p-3.5">
                        <span class="text-[11px] tracking-[0.14em] uppercase text-[#DCC38B] font-medium">Professional Equipment</span>
                    </div>
                </div>
                <div class="relative group overflow-hidden border border-[#E3D2B4] bg-[#2B2118]">
                    <img src="{{ asset('images/learn-live.jpg') }}" alt="Student Activities at RDH Academy" class="w-full h-40 sm:h-44 object-cover group-hover:scale-105 transition duration-500">
                    <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-[#2B2118]/90 to-transparent p-3.5">
                        <span class="text-[11px] tracking-[0.14em] uppercase text-[#DCC38B] font-medium">Student Activities</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- SECTION 12 – Student Experiences --}}
@if(($testimonials ?? collect())->isNotEmpty())
<section class="rdh-marble-bg py-16 sm:py-24 border-b border-[#E3D2B4]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rdh-section-title text-center mb-12">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">STUDENT EXPERIENCES</span>
            <h2 class="font-serif text-[clamp(30px,4vw,46px)] font-medium text-[#2B2118]">Every Student Has a Story</h2>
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
@endif

{{-- SECTION 13 – Admission Information --}}
@if($admissionsSec['enabled'] ?? true)
<section class="bg-[#2B2118] text-[#F3E8D4] py-16 sm:py-24 border-b border-[#A8844A]/35">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-10 lg:gap-12 items-start">
        <div class="lg:col-span-5 space-y-5">
            <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#DCC38B] block">ADMISSION INFORMATION</span>
            <h2 class="font-serif text-[clamp(30px,4vw,44px)] font-medium text-[#FBF7F0]">Start Your Learning Journey</h2>

            <div class="space-y-3 text-sm text-[#CDBB9C]" style="font-family:'Hind Siliguri',sans-serif">
                <div class="font-semibold text-[#DCC38B] uppercase tracking-[0.12em] text-xs font-sans">Eligibility &amp; Policy</div>
                <ul class="space-y-2">
                    @foreach($admissionsSec['bullets'] ?? [
                        'ন্যূনতম এসএসসি পাস ও বয়স ১৬ বছর বা তার বেশি',
                        'ফ্রি কাউন্সেলিং সেশন ও মাসিক কিস্তিতে পেমেন্টের সুবিধা',
                        'সকাল ১০টা – রাত ৮টা (শুক্রবার বন্ধ)',
                    ] as $bullet)
                        <li class="flex items-start gap-2">
                            <span class="text-[#DCC38B]">&bull;</span>
                            <span>{{ $bullet }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="bg-[#3A2D21] border border-[#A8844A]/35 p-5 space-y-1.5 text-sm">
                <div class="text-[11px] uppercase tracking-[0.16em] text-[#DCC38B] font-semibold">Campus &amp; Admissions Desk</div>
                <p class="text-[#F3E8D4]" style="font-family:'Hind Siliguri',sans-serif">{{ $contactAddress }}</p>
                <p class="text-[#CDBB9C]">Hotline: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}" class="text-[#DCC38B] hover:underline">{{ $contactPhone }}</a></p>
                <p class="text-[#CDBB9C]">Email: {{ $contactEmail }}</p>
            </div>
        </div>

        <div class="lg:col-span-7 bg-[#3A2D21]/60 border border-[#A8844A]/35 p-7 sm:p-9 space-y-6">
            <div class="text-xs font-semibold tracking-[0.18em] uppercase text-[#DCC38B]">5-Step Admission Process</div>
            <div class="grid sm:grid-cols-2 gap-4">
                @foreach([
                    ['01', 'Choose Your Course', 'Browse Online, Recorded, or Offline Studio programs that match your goals.'],
                    ['02', 'Book Free Counselling', 'Speak with our admissions team for course & career guidance.'],
                    ['03', 'Understand Course Details', 'Review curriculum, batch schedule, and training requirements.'],
                    ['04', 'Complete Registration', 'Confirm your seat online through our secure enrollment checkout.'],
                    ['05', 'Start Learning', 'Access your student portal, lessons, and hands-on studio sessions.'],
                ] as [$stepNo, $stepTitle, $stepDesc])
                    <div class="p-4 border border-[#A8844A]/25 bg-[#2B2118]/60 space-y-1">
                        <div class="text-[11px] font-semibold tracking-[0.16em] text-[#DCC38B]">STEP {{ $stepNo }}</div>
                        <div class="font-serif text-xl font-medium text-[#FBF7F0]">{{ $stepTitle }}</div>
                        <p class="text-xs text-[#CDBB9C] leading-relaxed">{{ $stepDesc }}</p>
                    </div>
                @endforeach
            </div>
            <div class="pt-2">
                <a href="{{ route('free-session.show') }}" class="rdh-btn-gold w-full sm:w-auto text-center">
                    Book Free Counselling
                </a>
            </div>
        </div>
    </div>
</section>
@endif

{{-- SECTION 14 – FAQ & Final CTA --}}
<section class="bg-[#FBF7F0] py-16 sm:py-24">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
        <div>
            <div class="rdh-section-title text-center mb-10">
                <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block mb-2">QUESTIONS &amp; ANSWERS</span>
                <h2 class="font-serif text-[clamp(30px,4vw,44px)] font-medium text-[#2B2118]">Frequently Asked Questions</h2>
            </div>

            @php
                $aboutFaqs = [
                    ['What courses are available?', 'RDH Academy offers professional training in Beautification, Makeup, Bridal Styling, Haircut & Hair Styling, Hair Rebonding & Colour, Skincare & Hydra Facial, Manicure & Pedicure, and Threading & Piercing.'],
                    ['Can beginners join?', 'Yes. Our courses are structured for beginners to advanced learners (minimum SSC pass and age 16+), starting from fundamentals before moving to advanced techniques.'],
                    ['Are online and offline classes available?', 'Yes. You can learn through Recorded Online Courses, Live Online Classes, or Offline Classroom Training at our Mirpur-6, Dhaka studio campus.'],
                    ['Is practical training included?', 'Yes. Our training model focuses on 80% practical hands-on learning and 20% theory so students gain real studio confidence.'],
                    ['Are certificates provided?', 'Yes. Students receive a verifiable RDH Academy certificate upon completing their course, which can be verified online via our Certificate Verification page.'],
                    ['How can students enroll?', 'You can choose any course on our website and complete enrollment online, or book a Free Counselling Session first to get guidance from our admissions team.'],
                ];
            @endphp

            <div class="divide-y divide-[#E3D2B4] border-t border-b border-[#E3D2B4]">
                @foreach($aboutFaqs as [$q, $a])
                    <details class="rdh-faq-item py-4">
                        <summary class="cursor-pointer flex items-center justify-between gap-4 text-[17px] font-medium text-[#2B2118]">
                            <span>{{ $q }}</span>
                        </summary>
                        <p class="mt-2.5 text-[#7B6B58] text-[15px] leading-relaxed">{{ $a }}</p>
                    </details>
                @endforeach
            </div>
        </div>

        <div class="bg-[#2B2118] text-[#F3E8D4] border border-[#A8844A]/45 p-8 sm:p-12 text-center space-y-6 outline outline-1 outline-[#A8844A]/35 -outline-offset-[10px]">
            <h2 class="font-serif text-[clamp(28px,3.8vw,42px)] font-medium text-[#FBF7F0]" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                আপনার দক্ষতার যাত্রা শুরু হোক আজ থেকেই।
            </h2>
            <div class="flex flex-col sm:flex-row justify-center gap-3.5">
                <a href="{{ route('courses.index') }}" class="rdh-btn-gold w-full sm:w-auto text-center">Explore Courses</a>
                <a href="{{ route('contact') }}" class="inline-flex items-center justify-center px-7 py-3 border border-[#DCC38B] text-[#DCC38B] text-xs font-medium tracking-[0.16em] uppercase hover:bg-[#DCC38B] hover:text-[#2B2118] transition w-full sm:w-auto">
                    Contact Us
                </a>
            </div>
        </div>
    </div>
</section>

{{-- Render any custom sections added via Page Builder --}}
@foreach($sectionsToRender as $sec)
    @if(($sec['enabled'] ?? true) && str_starts_with($sec['type'] ?? '', 'custom_'))
        @include('partials.builder-custom-section', ['sec' => $sec])
    @endif
@endforeach
@endsection
