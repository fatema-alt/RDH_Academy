<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') — RDH Academy</title>
    <link rel="icon" type="image/webp" href="{{ asset('favicon.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/rdh-logo.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@600;700&family=Pinyon+Script&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --rdh-primary: {{ \App\Models\Setting::getValue('primary_color', '#2B2118') }};
            --rdh-accent: {{ \App\Models\Setting::getValue('accent_color', '#A8844A') }};
        }
    </style>
</head>
<body class="rdh-admin bg-[#FBF7F0] text-[#2B2118] antialiased min-h-screen flex selection:bg-[#DCC38B]/40 selection:text-[#2B2118]">
    @php
        $user = auth()->user();
        $navGroups = [
            [
                'heading' => 'Overview',
                'items' => [
                    [
                        'label' => 'Dashboard',
                        'desc' => 'KPIs, revenue & quick stats',
                        'route' => route('admin.dashboard'),
                        'active' => request()->routeIs('admin.dashboard'),
                        'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                        'visible' => true,
                    ],
                ],
            ],
            [
                'heading' => 'Academy & Students',
                'items' => [
                    [
                        'label' => 'Courses & Batches',
                        'desc' => 'Curriculum, lessons & pricing',
                        'route' => route('admin.courses.index'),
                        'active' => request()->routeIs('admin.courses.*'),
                        'icon' => 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
                        'visible' => $user->hasPermission('courses.manage'),
                    ],
                    [
                        'label' => 'Media Library',
                        'desc' => 'Videos, images & resources',
                        'route' => route('admin.media.index'),
                        'active' => request()->routeIs('admin.media.*'),
                        'icon' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
                        'visible' => $user->hasPermission('courses.manage'),
                    ],
                    [
                        'label' => 'Students & Access',
                        'desc' => 'Enrollments, devices & status',
                        'route' => route('admin.students.index'),
                        'active' => request()->routeIs('admin.students.*'),
                        'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
                        'visible' => $user->hasPermission('students.manage'),
                    ],
                ],
            ],
            [
                'heading' => 'Sales & Marketing',
                'items' => [
                    [
                        'label' => 'Orders & Payments',
                        'desc' => 'EPS sync, manual checks & refunds',
                        'route' => route('admin.orders.index'),
                        'active' => request()->routeIs('admin.orders.*'),
                        'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
                        'visible' => $user->hasPermission('orders.manage'),
                    ],
                    [
                        'label' => 'Coupons & Discounts',
                        'desc' => 'Promo codes, limits & expiry',
                        'route' => route('admin.coupons.index'),
                        'active' => request()->routeIs('admin.coupons.*'),
                        'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
                        'visible' => $user->hasPermission('orders.manage'),
                    ],
                    [
                        'label' => 'Abandoned Carts',
                        'desc' => 'Checkout leads & CSV export',
                        'route' => route('admin.abandoned-carts.index'),
                        'active' => request()->routeIs('admin.abandoned-carts.*'),
                        'icon' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
                        'visible' => $user->hasPermission('orders.manage'),
                    ],
                ],
            ],
            [
                'heading' => 'Website & Support',
                'items' => [
                    [
                        'label' => 'Landing Page Builder',
                        'desc' => 'Sections, layout & live preview',
                        'route' => route('admin.landing-builder'),
                        'active' => request()->routeIs('admin.landing-builder*'),
                        'icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z',
                        'visible' => $user->hasPermission('content.manage'),
                    ],
                    [
                        'label' => 'Content & Settings',
                        'desc' => 'EPS gateway, GTM, blog & FAQs',
                        'route' => route('admin.content.index'),
                        'active' => request()->routeIs('admin.content.*'),
                        'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
                        'visible' => $user->hasPermission('content.manage'),
                    ],
                    [
                        'label' => 'Support Tickets',
                        'desc' => 'Student questions & replies',
                        'route' => route('admin.tickets.index'),
                        'active' => request()->routeIs('admin.tickets.*'),
                        'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z',
                        'visible' => $user->hasPermission('support.manage'),
                    ],
                ],
            ],
            [
                'heading' => 'System & Security',
                'items' => [
                    [
                        'label' => 'Reports & Export',
                        'desc' => 'Sales analytics & CSV downloads',
                        'route' => route('admin.reports'),
                        'active' => request()->routeIs('admin.reports*'),
                        'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
                        'visible' => $user->hasPermission('reports.view'),
                    ],
                    [
                        'label' => 'Roles & Staff',
                        'desc' => 'Team roles & permissions',
                        'route' => route('admin.roles.index'),
                        'active' => request()->routeIs('admin.roles.*'),
                        'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                        'visible' => $user->hasPermission('roles.manage'),
                    ],
                    [
                        'label' => 'Audit & Playback Logs',
                        'desc' => 'Admin actions & video sessions',
                        'route' => route('admin.logs'),
                        'active' => request()->routeIs('admin.logs'),
                        'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
                        'visible' => $user->hasPermission('logs.view'),
                    ],
                    [
                        'label' => 'Database Backups',
                        'desc' => 'Create & download snapshots',
                        'route' => route('admin.backups.index'),
                        'active' => request()->routeIs('admin.backups.*'),
                        'icon' => 'M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4',
                        'visible' => $user->hasPermission('logs.view'),
                    ],
                    [
                        'label' => 'Account & Password',
                        'desc' => 'Your profile & credentials',
                        'route' => route('admin.account.edit'),
                        'active' => request()->routeIs('admin.account.*'),
                        'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                        'visible' => true,
                    ],
                ],
            ],
        ];
    @endphp

    <aside class="w-64 bg-[#2B2118]/90 backdrop-blur-2xl text-[#F3E8D4] flex-shrink-0 hidden md:flex flex-col border-r border-[#DCC38B]/20 shadow-[8px_0_32px_rgba(43,33,24,0.16)] sticky top-0 h-screen">
        <div class="p-5 border-b border-[#DCC38B]/15 space-y-2.5 flex-shrink-0 bg-gradient-to-b from-white/[0.04] to-transparent">
            <a href="{{ route('admin.dashboard') }}" class="block">
                <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-10 w-auto object-contain">
            </a>
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] tracking-[0.14em] uppercase text-[#DCC38B] font-medium truncate">{{ $user->name }}</p>
                <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-white/[0.08] text-[#DCC38B] border border-[#DCC38B]/25 backdrop-blur-sm">Admin</span>
            </div>
        </div>

        <nav class="p-3.5 space-y-5 flex-1 overflow-y-auto">
            @foreach($navGroups as $group)
                @php($visibleItems = array_values(array_filter($group['items'], fn ($item) => $item['visible'])))
                @if(count($visibleItems) > 0)
                    <div class="space-y-1">
                        <div class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#DCC38B]/55">
                            {{ $group['heading'] }}
                        </div>
                        @foreach($visibleItems as $item)
                            <a href="{{ $item['route'] }}"
                               class="group flex items-center gap-3 px-3 py-2 rounded-xl text-[13.5px] font-medium transition {{ $item['active'] ? 'bg-gradient-to-r from-[#A8844A] to-[#8f6e3a] text-white shadow-[0_6px_18px_rgba(168,132,74,0.35)] ring-1 ring-[#F3E8D4]/25' : 'text-[#F3E8D4]/85 hover:bg-white/[0.06] hover:text-[#DCC38B]' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ $item['active'] ? 'text-white' : 'text-[#DCC38B]/75 group-hover:text-[#DCC38B]' }}"
                                     fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                </svg>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="p-3.5 border-t border-[#DCC38B]/15 flex-shrink-0">
            <div class="rounded-xl bg-white/[0.05] border border-[#DCC38B]/15 p-3 text-xs space-y-2">
                <a href="{{ route('home') }}" class="block text-[#DCC38B]/90 hover:text-[#FBF7F0] transition">&larr; Public Website</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-rose-300 hover:text-rose-200 transition cursor-pointer">Sign Out</button>
                </form>
            </div>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-[#FFFDF9]/65 backdrop-blur-xl border-b border-[#DCC38B]/40 shadow-[0_4px_24px_rgba(43,33,24,0.04)] px-4 sm:px-6 py-4 flex items-center justify-between gap-3 sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('admin-mobile-nav').classList.toggle('hidden')"
                        class="md:hidden p-2 rounded-lg border border-[#E3D2B4] bg-[#FFFDF9]/70 text-[#2B2118] hover:border-[#A8844A] transition" aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="font-serif text-2xl font-medium text-[#2B2118]">@yield('heading', 'Admin Panel')</h1>
            </div>
            <a href="{{ route('home') }}" class="text-[11px] tracking-[0.14em] uppercase font-medium text-[#A8844A] hover:underline md:hidden">Public Site</a>
        </header>
        <div id="admin-mobile-nav" class="hidden md:hidden bg-[#2B2118]/95 backdrop-blur-xl text-[#F3E8D4] px-4 py-4 space-y-4 text-sm border-b border-[#DCC38B]/20">
            @foreach($navGroups as $group)
                @php($visibleItems = array_values(array_filter($group['items'], fn ($item) => $item['visible'])))
                @if(count($visibleItems) > 0)
                    <div class="space-y-1">
                        <div class="px-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#DCC38B]/60">{{ $group['heading'] }}</div>
                        @foreach($visibleItems as $item)
                            <a href="{{ $item['route'] }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl {{ $item['active'] ? 'bg-gradient-to-r from-[#A8844A] to-[#8f6e3a] text-white font-medium' : 'hover:bg-white/[0.06] hover:text-[#DCC38B]' }}">
                                <svg class="w-4 h-4 flex-shrink-0 {{ $item['active'] ? 'text-white' : 'text-[#DCC38B]/75' }}"
                                     fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                </svg>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>

        <main class="p-6 flex-1 rdh-admin-canvas">
            @if(session('status'))
                <div class="mb-4 rounded-xl bg-[#FFFDF9] border border-[#A8844A]/50 text-[#2B2118] px-4 py-3 text-sm shadow-xs">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 px-4 py-3 text-sm">
                    @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>
    @include('partials.in-app-dialogs')
</body>
</html>
