<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', \App\Models\Setting::getValue('site_name', 'RDH Academy of Beautification'))</title>
    <meta name="description" content="@yield('meta_description', \App\Models\Setting::getValue('site_tagline', 'Certified Beauty, Makeup & Skincare Training'))">
    <link rel="icon" type="image/webp" href="{{ asset('favicon.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/rdh-logo.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Tiro+Bangla:ital@0;1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --rdh-primary: {{ \App\Models\Setting::getValue('primary_color', '#0c0a09') }};
            --rdh-accent: {{ \App\Models\Setting::getValue('accent_color', '#d4af37') }};
        }
    </style>
</head>
<body class="bg-stone-50 text-stone-900 antialiased min-h-screen flex flex-col">
    @php
        $siteName = \App\Models\Setting::getValue('site_name', 'RDH Academy of Beautification');
        $siteLogo = \App\Models\Setting::getValue('site_logo', '/images/rdh-logo.webp');
        $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
        $cartCount = auth()->check()
            ? \App\Models\Cart::where('user_id', auth()->id())->count()
            : \App\Models\Cart::where('session_id', session()->getId())->count();
    @endphp

    <header class="bg-stone-950 text-stone-100 border-b border-amber-500/25 sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-18 py-2 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('public-mobile-menu').classList.toggle('hidden')"
                        class="md:hidden p-2 rounded-lg border border-stone-800 text-stone-300 hover:text-amber-400" aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}" class="h-10 sm:h-12 w-auto object-contain">
                </a>
            </div>

            <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-stone-200">
                <a href="{{ route('home') }}" class="hover:text-amber-400 transition {{ request()->routeIs('home') ? 'text-amber-400 font-semibold' : '' }}">Home</a>
                <div class="relative group">
                    <a href="{{ route('courses.index') }}" class="inline-flex items-center gap-1 py-2 hover:text-amber-400 transition {{ request()->routeIs('courses.*') ? 'text-amber-400 font-semibold' : '' }}">
                        <span>Courses</span>
                        <svg class="w-3.5 h-3.5 opacity-75" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </a>
                    <div class="hidden group-hover:block absolute left-0 top-full pt-1 w-48 z-50">
                        <div class="bg-stone-950 border border-amber-500/30 rounded-xl shadow-xl py-1.5 text-xs">
                            <a href="{{ route('courses.index') }}" class="block px-4 py-2 text-stone-200 hover:bg-stone-900 hover:text-amber-400 font-semibold border-b border-stone-800">All Courses</a>
                            <a href="{{ route('courses.index', ['category' => 'online']) }}" class="block px-4 py-2 text-stone-200 hover:bg-stone-900 hover:text-amber-400">Online Courses</a>
                            <a href="{{ route('courses.index', ['category' => 'offline']) }}" class="block px-4 py-2 text-stone-200 hover:bg-stone-900 hover:text-amber-400">Offline Courses</a>
                            <a href="{{ route('courses.index', ['category' => 'recorded']) }}" class="block px-4 py-2 text-stone-200 hover:bg-stone-900 hover:text-amber-400">Recorded Courses</a>
                        </div>
                    </div>
                </div>
                <a href="{{ route('free-session.show') }}" class="px-3 py-1 rounded-full bg-amber-500/15 border border-amber-400/40 text-amber-300 hover:bg-amber-500/25 font-semibold transition {{ request()->routeIs('free-session.*') ? 'ring-2 ring-amber-400' : '' }}">Free Session</a>
                <a href="{{ route('about') }}" class="hover:text-amber-400 transition {{ request()->routeIs('about') ? 'text-amber-400 font-semibold' : '' }}">About & Team</a>
                <a href="{{ route('blog.index') }}" class="hover:text-amber-400 transition {{ request()->routeIs('blog.*') ? 'text-amber-400 font-semibold' : '' }}">Blog</a>
                <a href="{{ route('certificates.verify') }}" class="hover:text-amber-400 transition {{ request()->routeIs('certificates.*') ? 'text-amber-400 font-semibold' : '' }}">Verify Certificate</a>
                <a href="{{ route('contact') }}" class="hover:text-amber-400 transition {{ request()->routeIs('contact') ? 'text-amber-400 font-semibold' : '' }}">Contact</a>
            </nav>

            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('cart.index') }}" class="relative px-3 py-1.5 rounded-lg border border-stone-700 text-stone-200 hover:border-amber-400/50 hover:text-amber-300 font-medium transition">
                    Cart
                    @if($cartCount > 0)
                        <span class="ml-1 inline-flex items-center justify-center px-1.5 py-0.5 text-xs font-bold rounded-full bg-amber-500 text-stone-950">{{ $cartCount }}</span>
                    @endif
                </a>

                @auth
                    @if(auth()->user()->isStaff())
                        <a href="{{ route('admin.dashboard') }}" class="px-3 py-1.5 rounded-lg bg-stone-800 border border-stone-700 text-amber-300 hover:bg-stone-700 font-medium">Admin</a>
                    @endif
                    <a href="{{ route('student.dashboard') }}" class="px-3.5 py-1.5 rounded-lg bg-gradient-to-r from-amber-500 to-yellow-500 text-stone-950 hover:from-amber-400 hover:to-yellow-400 font-semibold">Portal</a>
                @else
                    <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-lg text-stone-200 hover:text-amber-300 font-medium">Sign In</a>
                    <a href="{{ route('register') }}" class="px-3.5 py-1.5 rounded-lg bg-gradient-to-r from-amber-500 to-yellow-500 text-stone-950 hover:from-amber-400 hover:to-yellow-400 font-semibold">Enroll</a>
                @endauth
            </div>
        </div>

        <div id="public-mobile-menu" class="hidden md:hidden border-t border-stone-800 bg-stone-950 px-4 py-3 space-y-1 text-sm">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-stone-200 hover:bg-stone-900">Home</a>
            <a href="{{ route('courses.index') }}" class="block px-3 py-2 rounded-lg text-stone-200 hover:bg-stone-900">All Courses</a>
            <a href="{{ route('courses.index', ['category' => 'online']) }}" class="block pl-6 pr-3 py-1.5 rounded-lg text-xs text-stone-400 hover:text-amber-400">• Online Courses</a>
            <a href="{{ route('courses.index', ['category' => 'offline']) }}" class="block pl-6 pr-3 py-1.5 rounded-lg text-xs text-stone-400 hover:text-amber-400">• Offline Courses</a>
            <a href="{{ route('courses.index', ['category' => 'recorded']) }}" class="block pl-6 pr-3 py-1.5 rounded-lg text-xs text-stone-400 hover:text-amber-400">• Recorded Courses</a>
            <a href="{{ route('free-session.show') }}" class="block px-3 py-2 rounded-lg text-amber-300 font-semibold hover:bg-stone-900">Free Session</a>
            <a href="{{ route('about') }}" class="block px-3 py-2 rounded-lg text-stone-200 hover:bg-stone-900">About &amp; Team</a>
            <a href="{{ route('blog.index') }}" class="block px-3 py-2 rounded-lg text-stone-200 hover:bg-stone-900">Blog</a>
            <a href="{{ route('certificates.verify') }}" class="block px-3 py-2 rounded-lg text-stone-200 hover:bg-stone-900">Verify Certificate</a>
            <a href="{{ route('contact') }}" class="block px-3 py-2 rounded-lg text-stone-200 hover:bg-stone-900">Contact</a>
        </div>
    </header>

    @if(session('status'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 text-sm">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            <div class="rounded-xl bg-rose-50 border border-rose-200 text-amber-700 px-4 py-3 text-sm">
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

    <footer class="bg-stone-950 text-stone-300 mt-16 border-t border-amber-500/20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-4 gap-8 text-sm">
            <div class="space-y-3">
                <img src="{{ asset(ltrim($siteLogo, '/')) }}" alt="{{ $siteName }}" class="h-14 w-auto object-contain">
                <p class="text-stone-400 leading-relaxed">{{ \App\Models\Setting::getValue('footer_about') }}</p>
            </div>
            <div>
                <h4 class="text-amber-400 font-semibold mb-3">Explore</h4>
                <ul class="space-y-2">
                    <li><a href="{{ route('courses.index') }}" class="hover:text-amber-300">Course Catalogue</a></li>
                    <li><a href="{{ route('free-session.show') }}" class="hover:text-amber-300">Free Career Session</a></li>
                    <li><a href="{{ route('about') }}" class="hover:text-amber-300">About & Trainers</a></li>
                    <li><a href="{{ route('blog.index') }}" class="hover:text-amber-300">Beauty Journal</a></li>
                    <li><a href="{{ route('certificates.verify') }}" class="hover:text-amber-300">Certificate Verification</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-amber-400 font-semibold mb-3">Policies & Support</h4>
                <ul class="space-y-2">
                    <li><a href="{{ route('pages.show', 'terms-and-content-policy') }}" class="hover:text-amber-300">Terms & Content Security</a></li>
                    <li><a href="{{ route('contact') }}" class="hover:text-amber-300">Admissions Enquiry</a></li>
                    @auth
                        <li><a href="{{ route('student.tickets') }}" class="hover:text-amber-300">Student Support Tickets</a></li>
                    @endauth
                </ul>
            </div>
            <div>
                <h4 class="text-amber-400 font-semibold mb-3">Contact</h4>
                <p class="text-stone-400">{{ \App\Models\Setting::getValue('contact_address') }}</p>
                <p class="text-stone-400 mt-1">Phone: {{ \App\Models\Setting::getValue('contact_phone') }}</p>
                <p class="text-stone-400">Email: {{ \App\Models\Setting::getValue('contact_email') }}</p>
            </div>
        </div>
        <div class="border-t border-stone-800 py-4 text-center text-xs text-stone-500">
            &copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.
        </div>
    </footer>
    @include('partials.in-app-dialogs')
</body>
</html>
