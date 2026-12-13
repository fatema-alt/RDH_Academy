@extends('layouts.app')

@section('title', 'About & Trainers — RDH Academy of Beautification')

@section('content')
@php($sectionsToRender = $pageSections ?? app(\App\Services\LandingPageBuilderService::class)->aboutDefaultSections())

@foreach($sectionsToRender as $sec)
    @if(!($sec['enabled'] ?? true))
        @continue
    @endif

    @if($sec['type'] === 'about_hero')
        <section class="rdh-hero-bg border-b border-[#E3D2B4] py-16">
            <div class="max-w-4xl mx-auto px-6 text-center space-y-4">
                @if(!empty($sec['eyebrow']))
                    <span class="text-[11px] font-medium tracking-[0.22em] uppercase text-[#A8844A] block">{{ $sec['eyebrow'] }}</span>
                @endif
                <h1 class="font-serif text-[clamp(30px,4.5vw,48px)] font-medium text-[#2B2118] leading-snug" style="font-family:'Cormorant Garamond','Hind Siliguri',serif">
                    {{ $sec['heading'] ?? '“একটি মেয়ে যখন শেখে, সে শেখায় তার পুরো পরিবারকে।”' }}
                </h1>
                @if(!empty($sec['body']))
                    <p class="text-[#7B6B58] leading-relaxed max-w-3xl mx-auto" style="font-family:'Hind Siliguri',sans-serif">
                        {{ $sec['body'] }}
                    </p>
                @endif
            </div>
        </section>

    @elseif($sec['type'] === 'about_pillars')
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14">
            <div class="grid md:grid-cols-3 gap-6">
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-2.5">
                    <div class="text-[11px] font-medium tracking-[0.16em] text-[#A8844A] uppercase">{{ $sec['p1_eyebrow'] ?? '১. Quality Education' }}</div>
                    <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $sec['p1_title'] ?? 'আন্তর্জাতিক মানের শিক্ষা' }}</h2>
                    <p class="text-sm text-[#7B6B58] leading-relaxed" style="font-family:'Hind Siliguri',sans-serif">{{ $sec['p1_body'] ?? '' }}</p>
                </div>
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-2.5">
                    <div class="text-[11px] font-medium tracking-[0.16em] text-[#A8844A] uppercase">{{ $sec['p2_eyebrow'] ?? '২. Practical Exposure' }}</div>
                    <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $sec['p2_title'] ?? '৮০% প্র্যাকটিক্যাল ও ২০% থিওরি' }}</h2>
                    <p class="text-sm text-[#7B6B58] leading-relaxed" style="font-family:'Hind Siliguri',sans-serif">{{ $sec['p2_body'] ?? '' }}</p>
                </div>
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-2.5">
                    <div class="text-[11px] font-medium tracking-[0.16em] text-[#A8844A] uppercase">{{ $sec['p3_eyebrow'] ?? '৩. Women Empowerment' }}</div>
                    <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $sec['p3_title'] ?? 'নারীদের স্বাবলম্বী করা' }}</h2>
                    <p class="text-sm text-[#7B6B58] leading-relaxed" style="font-family:'Hind Siliguri',sans-serif">{{ $sec['p3_body'] ?? '' }}</p>
                </div>
            </div>
        </section>

    @elseif($sec['type'] === 'about_faculty')
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14">
            <div class="rdh-section-title text-center mb-10">
                <h2 class="font-serif text-3xl sm:text-4xl font-medium text-[#2B2118]">{{ $sec['heading'] ?? 'প্রতিষ্ঠাতা ও প্রশিক্ষক • Founder & Faculty' }}</h2>
            </div>
            <div class="grid md:grid-cols-2 gap-6">
                @foreach($instructors as $inst)
                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h3 class="font-serif text-2xl font-medium text-[#2B2118]">{{ $inst->name }}</h3>
                                <p class="text-xs tracking-[0.12em] uppercase text-[#A8844A] font-medium mt-0.5">{{ $inst->title }}</p>
                            </div>
                            @if($inst->is_founder)
                                <span class="px-3 py-1 bg-[#F0E5D1] border border-[#A8844A]/40 text-[#2B2118] text-[11px] tracking-[0.12em] uppercase font-medium">Founder</span>
                            @endif
                        </div>
                        <p class="text-sm text-[#7B6B58] leading-relaxed">{{ $inst->bio }}</p>
                        @if($inst->achievements)
                            <ul class="text-xs text-[#2B2118] space-y-1.5 pt-3 border-t border-[#E3D2B4]">
                                @foreach($inst->achievements as $ach)
                                    <li>&bull; {{ $ach }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

    @elseif($sec['type'] === 'about_admissions')
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
            <div class="bg-[#2B2118] text-[#f3e8d4] p-8 sm:p-10 grid md:grid-cols-2 gap-8 items-center border border-[#A8844A]/40">
                <div class="space-y-3">
                    <h2 class="font-serif text-3xl font-medium text-[#DCC38B]">{{ $sec['heading'] ?? 'ভর্তি প্রক্রিয়া ও যোগ্যতা' }}</h2>
                    <ul class="text-sm text-[#cdbb9c] space-y-1.5" style="font-family:'Hind Siliguri',sans-serif">
                        @foreach($sec['bullets'] ?? [] as $b)
                            <li>&bull; {{ $b }}</li>
                        @endforeach
                    </ul>
                </div>
                <div class="text-sm space-y-2 bg-[#FFFDF9]/10 p-6 border border-[#DCC38B]/25">
                    <div class="font-medium tracking-[0.1em] uppercase text-xs text-[#DCC38B]">{{ $sec['campus_label'] ?? 'প্রধান কার্যালয় (Mirpur-6 Campus)' }}</div>
                    <p>{{ \App\Models\Setting::getValue('contact_address') }}</p>
                    <p>হটলাইন: {{ \App\Models\Setting::getValue('contact_phone') }}</p>
                </div>
            </div>
        </section>

    @else
        @include('partials.builder-custom-section', ['sec' => $sec])
    @endif
@endforeach
@endsection
