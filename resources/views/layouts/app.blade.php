<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" translate="no">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="google" content="notranslate">
    <title>@yield('title', \App\Models\Setting::getValue('site_name', 'RDH Academy of Beautification'))</title>
    <meta name="description" content="@yield('meta_description', \App\Models\Setting::getValue('site_tagline', 'Certified Beauty, Makeup & Skincare Training'))">
    <link rel="icon" type="image/webp" href="{{ asset('favicon.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/rdh-logo.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @php
        $googleFontsUrl = 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@600;700&family=Pinyon+Script&display=swap';
    @endphp
    <link rel="preload" as="style" href="{{ $googleFontsUrl }}">
    <link href="{{ $googleFontsUrl }}" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link href="{{ $googleFontsUrl }}" rel="stylesheet"></noscript>
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --rdh-primary: {{ \App\Models\Setting::getValue('primary_color', '#2B2118') }};
            --rdh-accent: {{ \App\Models\Setting::getValue('accent_color', '#A8844A') }};
        }
    </style>
    @include('partials.ads-tracking')
</head>
<body class="bg-[#FBF7F0] text-[#2B2118] antialiased min-h-screen flex flex-col selection:bg-[#DCC38B]/40 selection:text-[#2B2118]">
    @php
        $siteName = \App\Models\Setting::getValue('site_name', 'RDH Academy of Beautification');
        $siteLogo = \App\Models\Setting::getValue('site_logo', '/images/rdh-logo.webp');
        $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
        $contactPhone = \App\Models\Setting::getValue('contact_phone', '01816692116');
        $cartCount = auth()->check()
            ? \App\Models\Cart::where('user_id', auth()->id())->count()
            : \App\Models\Cart::where('session_id', session()->getId())->count();
    @endphp

    <div class="bg-[#1E1610] text-[#DCC38B] border-b border-[#A8844A]/20 text-center text-[11px] sm:text-xs tracking-[0.16em] uppercase py-2 px-3">
        <a href="{{ route('free-session.show') }}" class="hover:text-[#FBF7F0] transition">
            {{ __('Free Career Session') }} &middot; {{ __('Call') }} {{ $contactPhone }}
        </a>
    </div>

    <header class="sticky top-0 z-40 bg-[#2B2118]/95 backdrop-blur-md border-b border-[#A8844A]/30 text-[#F3E8D4] shadow-sm">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-16 sm:h-20 py-2 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <button type="button" onclick="document.getElementById('public-mobile-menu').classList.toggle('hidden')"
                        class="lg:hidden p-2 rounded-lg border border-[#A8844A]/40 text-[#F3E8D4] hover:border-[#DCC38B] transition shrink-0" aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <a href="{{ route('home') }}" class="flex items-center shrink-0">
                    <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}" width="140" height="56" decoding="async" class="h-10 sm:h-14 w-auto object-contain">
                </a>
            </div>

            @php($isBn = app()->getLocale() === 'bn')
            <nav class="hidden lg:flex items-center gap-7 {{ $isBn ? 'text-[15px] font-medium tracking-normal' : 'text-[13px] font-medium tracking-[0.12em] uppercase' }} text-[#F3E8D4]">
                <a href="{{ route('home') }}" class="py-1.5 border-b {{ request()->routeIs('home') ? 'border-[#DCC38B] text-[#DCC38B] font-semibold' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('Home') }}</a>

                <div class="relative group">
                    <a href="{{ route('courses.index') }}" class="inline-flex items-center gap-1 py-2 border-b {{ request()->routeIs('courses.*') ? 'border-[#DCC38B] text-[#DCC38B] font-semibold' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">
                        <span>{{ __('Courses') }}</span>
                        <svg class="w-3.5 h-3.5 opacity-80" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </a>
                    <div class="hidden group-hover:block absolute left-0 top-full pt-1.5 w-56 z-50">
                        <div class="bg-[#2B2118] border border-[#A8844A]/40 rounded-xl shadow-xl py-1.5 {{ $isBn ? 'text-sm tracking-normal' : 'text-xs tracking-[0.1em]' }} overflow-hidden">
                            <a href="{{ route('courses.index') }}" class="block px-4 py-2.5 text-[#F3E8D4] hover:bg-[#3A2D21] hover:text-[#DCC38B] font-medium border-b border-[#A8844A]/20">{{ __('All Courses') }}</a>
                            <a href="{{ route('courses.index', ['category' => 'online']) }}" class="block px-4 py-2 text-[#F3E8D4] hover:bg-[#3A2D21] hover:text-[#DCC38B]">{{ __('Online Courses') }}</a>
                            <a href="{{ route('courses.index', ['category' => 'offline']) }}" class="block px-4 py-2 text-[#F3E8D4] hover:bg-[#3A2D21] hover:text-[#DCC38B]">{{ __('Offline Courses') }}</a>
                            <a href="{{ route('courses.index', ['category' => 'recorded']) }}" class="block px-4 py-2 text-[#F3E8D4] hover:bg-[#3A2D21] hover:text-[#DCC38B]">{{ __('Recorded Courses') }}</a>
                        </div>
                    </div>
                </div>

                <a href="{{ route('free-session.show') }}" class="px-4 py-1.5 rounded-full border border-[#DCC38B]/50 bg-[#A8844A]/20 text-[#DCC38B] hover:bg-[#A8844A] hover:text-white transition {{ request()->routeIs('free-session.*') ? 'bg-[#A8844A] text-white' : '' }}">{{ __('Free Session') }}</a>
                <a href="{{ route('about') }}" class="py-1.5 border-b {{ request()->routeIs('about') ? 'border-[#DCC38B] text-[#DCC38B] font-semibold' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('About') }}</a>
                <a href="{{ route('blog.index') }}" class="py-1.5 border-b {{ request()->routeIs('blog.*') ? 'border-[#DCC38B] text-[#DCC38B] font-semibold' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('Journal') }}</a>
                <a href="{{ route('certificates.verify') }}" class="py-1.5 border-b {{ request()->routeIs('certificates.*') ? 'border-[#DCC38B] text-[#DCC38B] font-semibold' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('Verify') }}</a>
                <a href="{{ route('contact') }}" class="py-1.5 border-b {{ request()->routeIs('contact') ? 'border-[#DCC38B] text-[#DCC38B] font-semibold' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('Contact') }}</a>
            </nav>

            <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0 {{ $isBn ? 'text-xs sm:text-sm tracking-normal' : 'text-[11px] sm:text-xs tracking-[0.08em] sm:tracking-[0.12em] uppercase' }}">
                <div class="inline-flex items-center rounded-full border border-[#A8844A]/45 bg-[#1E1610]/80 p-0.5 text-[11px] sm:text-xs font-medium tracking-normal shrink-0" role="group" aria-label="Language">
                    <a href="{{ route('locale.switch', 'bn') }}"
                       class="px-2 sm:px-3 py-1 rounded-full whitespace-nowrap transition {{ $isBn ? 'bg-[#A8844A] text-white' : 'text-[#CDBB9C] hover:text-[#FBF7F0]' }}">বাংলা</a>
                    <a href="{{ route('locale.switch', 'en') }}"
                       class="px-2 sm:px-3 py-1 rounded-full whitespace-nowrap transition {{ !$isBn ? 'bg-[#A8844A] text-white' : 'text-[#CDBB9C] hover:text-[#FBF7F0]' }}">EN</a>
                </div>
                @auth
                    @if(auth()->user()->isStaff())
                        <a href="{{ route('admin.dashboard') }}" class="hidden sm:inline-block px-3.5 py-2 rounded-full border border-[#DCC38B]/50 text-[#DCC38B] hover:bg-[#DCC38B] hover:text-[#2B2118] transition font-medium whitespace-nowrap">{{ __('Admin') }}</a>
                    @endif
                    <a href="{{ route('student.dashboard') }}" aria-label="{{ __('Student Portal') }}"
                       class="inline-flex items-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-1.5 sm:py-2 rounded-full bg-[#A8844A] text-white border border-[#A8844A] hover:bg-[#c09958] transition font-medium whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/>
                        </svg>
                        <span>{{ __('Portal') }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" aria-label="{{ __('Sign In') }}" title="{{ __('Sign In') }}"
                       class="hidden sm:inline-flex items-center justify-center w-10 h-10 rounded-full border border-[#A8844A]/45 bg-[#3A2D21] text-[#F3E8D4] hover:border-[#DCC38B] hover:text-[#DCC38B] transition shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/>
                        </svg>
                    </a>
                    <a href="{{ route('register') }}" class="px-3 sm:px-5 py-1.5 sm:py-2.5 rounded-full bg-[#A8844A] text-white border border-[#A8844A] hover:bg-[#c09958] transition font-medium whitespace-nowrap">{{ __('Enroll') }}</a>
                @endauth
            </div>
        </div>

        <div id="public-mobile-menu" class="hidden lg:hidden border-t border-[#A8844A]/30 bg-[#2B2118] px-4 py-4 space-y-1 {{ $isBn ? 'text-sm font-medium tracking-normal' : 'text-xs font-medium tracking-[0.14em] uppercase' }}">
            <a href="{{ route('home') }}" class="block px-3 py-2.5 text-[#F3E8D4] hover:bg-[#3A2D21]">{{ __('Home') }}</a>
            <a href="{{ route('courses.index') }}" class="block px-3 py-2.5 text-[#F3E8D4] hover:bg-[#3A2D21]">{{ __('All Courses') }}</a>
            <a href="{{ route('courses.index', ['category' => 'online']) }}" class="block pl-6 pr-3 py-2 text-[#CDBB9C] hover:text-[#DCC38B]">• {{ __('Online Courses') }}</a>
            <a href="{{ route('courses.index', ['category' => 'offline']) }}" class="block pl-6 pr-3 py-2 text-[#CDBB9C] hover:text-[#DCC38B]">• {{ __('Offline Courses') }}</a>
            <a href="{{ route('courses.index', ['category' => 'recorded']) }}" class="block pl-6 pr-3 py-2 text-[#CDBB9C] hover:text-[#DCC38B]">• {{ __('Recorded Courses') }}</a>
            <a href="{{ route('free-session.show') }}" class="block px-3 py-2.5 text-[#DCC38B] font-medium hover:bg-[#3A2D21]">{{ __('Free Session') }}</a>
            <a href="{{ route('about') }}" class="block px-3 py-2.5 text-[#F3E8D4] hover:bg-[#3A2D21]">{{ __('About & Team') }}</a>
            <a href="{{ route('blog.index') }}" class="block px-3 py-2.5 text-[#F3E8D4] hover:bg-[#3A2D21]">{{ __('Journal') }}</a>
            <a href="{{ route('certificates.verify') }}" class="block px-3 py-2.5 text-[#F3E8D4] hover:bg-[#3A2D21]">{{ __('Verify Certificate') }}</a>
            <a href="{{ route('contact') }}" class="block px-3 py-2.5 text-[#F3E8D4] hover:bg-[#3A2D21]">{{ __('Contact') }}</a>
            @guest
                <a href="{{ route('login') }}" class="block px-3 py-2.5 text-[#F3E8D4] border-t border-[#A8844A]/30 mt-2 pt-3">{{ __('Sign In') }}</a>
            @endguest
        </div>
    </header>

    @if(session('status'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            <div class="bg-[#FFFDF9] border border-[#A8844A] text-[#2B2118] px-4 py-3 text-sm">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            <div class="bg-rose-50 border border-rose-300 text-rose-900 px-4 py-3 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="bg-[#2B2118] text-[#CDBB9C] border-t border-[#A8844A]/35 overflow-hidden">
        <div class="max-w-[1440px] mx-auto px-6 sm:px-10 lg:px-14 py-14 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-10 lg:gap-12 text-sm">
            <div class="lg:col-span-4 space-y-3.5 min-w-0">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-3">
                    <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}" width="120" height="48" loading="lazy" decoding="async" class="h-12 w-auto object-contain shrink-0">
                    <span class="leading-none">
                        <span class="block font-serif text-xl font-medium tracking-[0.12em] text-[#FBF7F0]">RDH</span>
                        <span class="block text-[9px] tracking-[0.18em] uppercase text-[#CDBB9C] mt-1">Academy of Beautification</span>
                    </span>
                </a>
                <p class="leading-relaxed text-[#CDBB9C] max-w-sm">{{ \App\Models\Setting::getValue('footer_about', 'Beauty training that turns learners into working professionals.') }}</p>
            </div>
            <div class="lg:col-span-2 min-w-0">
                <h4 class="font-sans text-[11px] font-medium tracking-[0.18em] uppercase text-[#DCC38B] mb-4">{{ __('Explore') }}</h4>
                <ul class="space-y-2.5">
                    <li><a href="{{ route('courses.index') }}" class="hover:text-[#FBF7F0] transition">{{ __('Course Catalogue') }}</a></li>
                    <li><a href="{{ route('free-session.show') }}" class="hover:text-[#FBF7F0] transition">{{ __('Free Career Session') }}</a></li>
                    <li><a href="{{ route('about') }}" class="hover:text-[#FBF7F0] transition">{{ __('About & Trainers') }}</a></li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-[#FBF7F0] transition">{{ __('Beauty Journal') }}</a></li>
                    <li><a href="{{ route('certificates.verify') }}" class="hover:text-[#FBF7F0] transition">{{ __('Certificate Verification') }}</a></li>
                </ul>
            </div>
            <div class="lg:col-span-3 min-w-0">
                <h4 class="font-sans text-[11px] font-medium tracking-[0.18em] uppercase text-[#DCC38B] mb-4">{{ __('Policies & Support') }}</h4>
                <ul class="space-y-2.5">
                    <li><a href="{{ route('pages.show', 'terms-and-content-policy') }}" class="hover:text-[#FBF7F0] transition">{{ __('Terms & Content Security') }}</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-[#FBF7F0] transition">{{ __('Admissions Enquiry') }}</a></li>
                    @auth
                        <li><a href="{{ route('student.tickets') }}" class="hover:text-[#FBF7F0] transition">{{ __('Student Support Tickets') }}</a></li>
                    @endauth
                </ul>
            </div>
            <div class="lg:col-span-3 min-w-0 space-y-2.5">
                <h4 class="font-sans text-[11px] font-medium tracking-[0.18em] uppercase text-[#DCC38B] mb-4">{{ __('Contact') }}</h4>
                <p class="leading-relaxed break-words">{{ \App\Models\Setting::getValue('contact_address') }}</p>
                <p class="break-words">{{ __('Phone') }}: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}" class="hover:text-[#FBF7F0] transition">{{ $contactPhone }}</a></p>
                <p class="break-words">{{ __('Email') }}: {{ \App\Models\Setting::getValue('contact_email') }}</p>
            </div>
        </div>
        @if(app(\App\Services\EpsPaymentService::class)->isEnabled())
            <div class="border-t border-[#A8844A]/20 py-4 px-4">
                <div class="max-w-4xl mx-auto flex justify-center">
                    <img src="{{ asset('images/eps-footer-dark.png') }}" alt="Verified by EPS Payment Gateway" width="768" height="100" loading="lazy" decoding="async" class="w-full max-w-3xl h-auto rounded">
                </div>
            </div>
        @endif
        <div class="border-t border-[#A8844A]/25 py-5 px-4 text-center text-xs tracking-[0.08em] text-[#A8967B] space-y-1.5">
            <div>&copy; {{ date('Y') }} {{ $siteName }}. {{ __('All rights reserved.') }}</div>
            <div>
                Powered by <a href="https://digislashagency.com/" target="_blank" rel="noopener noreferrer" class="text-[#DCC38B] hover:text-[#FBF7F0] underline underline-offset-4 transition">Digislash Agency</a>
            </div>
        </div>
    </footer>
    @include('partials.floating-support')
    @include('partials.in-app-dialogs')
</body>
</html>
