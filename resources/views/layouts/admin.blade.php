<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') — RDH Academy</title>
    <link rel="icon" type="image/webp" href="{{ asset('favicon.webp') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/rdh-logo.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --rdh-primary: {{ \App\Models\Setting::getValue('primary_color', '#33291F') }};
            --rdh-accent: {{ \App\Models\Setting::getValue('accent_color', '#B89658') }};
        }
    </style>
</head>
<body class="rdh-admin bg-[#F7F3EA] text-[#33291F] antialiased min-h-screen flex overflow-x-hidden selection:bg-[#B89658]/25 selection:text-[#33291F]">
    @php
        $user = auth()->user();
        $headerPendingPayments = $user->hasAnyPermission(['payments.view', 'orders.manage'])
            ? \App\Models\Payment::where('status', 'pending')->count()
            : 0;
        $headerOpenTickets = $user->hasAnyPermission(['support.view', 'support.manage'])
            ? \App\Models\SupportTicket::whereIn('status', ['open', 'in_progress'])->count()
            : 0;
        $staffNotifications = \App\Models\UserNotification::where('user_id', $user->id)
            ->latest()
            ->take(8)
            ->get();
        $staffUnreadCount = \App\Models\UserNotification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
        $headerAlertsCount = $headerPendingPayments + $headerOpenTickets + $staffUnreadCount;

        $navGroups = collect(config('admin_navigation', []))->map(function (array $group) use ($user, $headerPendingPayments, $headerOpenTickets) {
            $items = collect($group['items'] ?? [])->map(function (array $item) use ($user, $headerPendingPayments, $headerOpenTickets) {
                $item['route'] = route($item['route_name']);
                $item['active'] = request()->routeIs($item['active_pattern']);
                $item['visible'] = $user->hasAnyPermission($item['permissions'] ?? []);
                $item['badge'] = match ($item['route_name']) {
                    'admin.orders.index' => $headerPendingPayments > 0 ? $headerPendingPayments : null,
                    'admin.tickets.index' => $headerOpenTickets > 0 ? $headerOpenTickets : null,
                    default => null,
                };
                $item['badge_warn'] = in_array($item['route_name'], ['admin.orders.index', 'admin.tickets.index'], true);
                return $item;
            })->filter(fn (array $item) => $item['visible'])->values()->all();

            return [
                'heading' => $group['heading'],
                'items' => $items,
                'has_active' => collect($items)->contains('active', true),
            ];
        })->filter(fn (array $group) => count($group['items']) > 0)->values()->all();

        $initials = collect(explode(' ', trim($user->name ?? 'Admin')))
            ->filter()
            ->take(2)
            ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'A';

        $shortName = explode(' ', trim($user->name ?? 'Admin'))[0] ?? 'Admin';
        $roleName = $user->roles->first()?->name ?? 'Staff';

        $headerSearchAction = null;
        $headerSearchPlaceholder = 'Search students, orders, courses...';
        if ($user->hasAnyPermission(['students.view', 'students.manage'])) {
            $headerSearchAction = route('admin.students.index');
            $headerSearchPlaceholder = 'Search students...';
        } elseif ($user->hasAnyPermission(['payments.view', 'orders.manage'])) {
            $headerSearchAction = route('admin.orders.index');
            $headerSearchPlaceholder = 'Search orders...';
        }
    @endphp

    {{-- Desktop Sidebar (272px ERP Sidebar in RDH Espresso & Gold) --}}
    <aside class="w-[272px] bg-[#33291F] text-[#F7F3EA] flex-shrink-0 hidden lg:flex flex-col border-r border-[#46392C] sticky top-0 h-screen">
        {{-- Brand Header (66px) --}}
        <div class="h-[66px] px-[18px] border-b border-[#46392C] flex items-center gap-3 flex-shrink-0">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0">
                <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-9 w-auto object-contain flex-shrink-0">
                <div class="min-w-0">
                    <div class="text-[14px] font-bold leading-[1.15] text-[#F7F3EA] truncate">RDH Admin</div>
                    <div class="text-[10.5px] text-[#B89658] truncate mt-0.5">Academy of Beautification</div>
                </div>
            </a>
        </div>

        {{-- Scrollable Nav Region --}}
        <nav class="flex-1 overflow-y-auto p-3 flex flex-col gap-0.5" aria-label="Admin Navigation">
            @foreach($navGroups as $index => $group)
                <details class="group/section" @if($group['has_active'] || $group['heading'] === 'Overview') open @endif>
                    <summary class="flex items-center justify-between px-3 pt-3.5 pb-1 text-[10px] font-bold uppercase tracking-[0.8px] text-[#B89658]/75 hover:text-[#E5CFA2] cursor-pointer list-none select-none transition">
                        <span>{{ $group['heading'] }}</span>
                        <svg class="w-3.5 h-3.5 text-[#82776A] transition-transform duration-200 group-open/section:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </summary>
                    <div class="mt-0.5 pl-2.5 ml-2 border-l-[1.5px] border-[#46392C] flex flex-col gap-0.5">
                        @foreach($group['items'] as $item)
                            <a href="{{ $item['route'] }}"
                               class="group flex items-center justify-between gap-2 px-3 py-[9px] rounded-lg text-[13px] transition duration-150 {{ $item['active'] ? 'bg-[#B89658]/20 text-[#F7F3EA] font-semibold' : 'font-medium text-[#EAE2D5]/80 hover:bg-white/[0.06] hover:text-[#F7F3EA]' }}">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <svg class="w-[17px] h-[17px] flex-shrink-0 {{ $item['active'] ? 'text-[#B89658]' : 'text-[#B89658]/70 group-hover:text-[#B89658]' }}"
                                         fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                    </svg>
                                    <span class="truncate">{{ $item['label'] }}</span>
                                </span>
                                @if(!empty($item['badge']))
                                    <span class="rounded-full px-2 py-[1px] text-[11px] font-semibold flex-shrink-0 {{ $item['active'] ? 'bg-[#B89658] text-[#2B2118]' : ($item['badge_warn'] ? 'bg-[#B89658]/20 text-[#E5CFA2]' : 'bg-white/10 text-[#EAE2D5]') }}">
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </details>
            @endforeach
        </nav>

        {{-- Sidebar Footer (71px) --}}
        <div class="h-[71px] p-3 border-t border-[#46392C] flex items-center justify-between gap-2 flex-shrink-0 bg-[#2B2219]/50">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="inline-flex h-[34px] w-[34px] flex-shrink-0 items-center justify-center rounded-full bg-[#B89658]/20 border border-[#B89658]/40 text-xs font-bold text-[#E5CFA2]">
                    {{ $initials }}
                </span>
                <div class="min-w-0">
                    <div class="text-[12.5px] font-semibold text-[#F7F3EA] truncate leading-tight">{{ $user->name }}</div>
                    <div class="text-[11px] text-[#B89658] truncate">{{ $roleName }}</div>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="flex-shrink-0">
                @csrf
                <button type="submit" class="rounded-lg border border-white/10 bg-white/[0.05] px-2.5 py-1.5 text-[11px] font-semibold text-[#E09F98] hover:bg-white/[0.1] hover:text-white transition cursor-pointer">
                    Sign Out
                </button>
            </form>
        </div>
    </aside>

    {{-- Mobile Drawer Overlay --}}
    <div id="admin-mobile-backdrop" onclick="toggleAdminDrawer(false)" class="fixed inset-0 z-40 bg-[#33291F]/50 backdrop-blur-xs hidden lg:hidden"></div>
    <aside id="admin-mobile-drawer" class="fixed inset-y-0 left-0 z-50 w-[272px] max-w-[85vw] bg-[#33291F] text-[#F7F3EA] flex flex-col border-r border-[#46392C] transform -translate-x-full transition-transform duration-200 ease-out lg:hidden">
        <div class="h-[66px] px-[18px] border-b border-[#46392C] flex items-center justify-between gap-3">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-8 w-auto object-contain flex-shrink-0">
                <span class="text-[14px] font-bold text-[#F7F3EA]">RDH Admin</span>
            </a>
            <button type="button" onclick="toggleAdminDrawer(false)" class="p-1.5 rounded-lg text-[#EAE2D5]/80 hover:bg-white/10" aria-label="Close navigation">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <nav class="p-3 space-y-1 flex-1 overflow-y-auto">
            @foreach($navGroups as $group)
                <div class="pt-2.5 pb-1">
                    <div class="px-3 pb-1 text-[10px] font-bold uppercase tracking-[0.8px] text-[#B89658]/75">{{ $group['heading'] }}</div>
                    @foreach($group['items'] as $item)
                        <a href="{{ $item['route'] }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-[13px] {{ $item['active'] ? 'bg-[#B89658]/20 text-[#F7F3EA] font-semibold' : 'font-medium text-[#EAE2D5]/80 hover:bg-white/[0.06]' }}">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <svg class="w-[17px] h-[17px] flex-shrink-0 text-[#B89658]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                                </svg>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </span>
                            @if(!empty($item['badge']))
                                <span class="rounded-full px-2 py-[1px] text-[11px] font-semibold bg-[#B89658]/25 text-[#E5CFA2]">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="p-4 border-t border-[#46392C] flex items-center justify-between text-xs">
            <a href="{{ route('home') }}" class="text-[#EAE2D5]/80 hover:text-white">&larr; Storefront</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-[#E09F98] hover:text-white font-semibold cursor-pointer">Sign Out</button>
            </form>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="flex-1 flex flex-col min-w-0">
        {{-- Sticky Topbar (66px, Glass Blur) --}}
        <header class="h-[66px] px-4 sm:px-6 bg-white/85 backdrop-blur-md border-b border-[#EAE2D5] flex items-center justify-between gap-3.5 sticky top-0 z-30">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <button type="button" onclick="toggleAdminDrawer(true)"
                        class="lg:hidden p-2 rounded-xl border border-[#EAE2D5] bg-[#F7F3EA] text-[#33291F] hover:border-[#B89658] transition flex-shrink-0" aria-label="Open menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>

                {{-- Branch / Academy Live Pill --}}
                <div class="hidden xl:inline-flex items-center gap-2 rounded-full border border-[#EAE2D5] bg-[#F7F3EA] px-3 py-[5px] text-[12px] font-semibold text-[#33291F] flex-shrink-0">
                    <span class="h-[7px] w-[7px] rounded-full bg-[#3D7A5A] animate-pulse"></span>
                    <span>RDH Campus · Live</span>
                </div>

                {{-- Pill Search Bar --}}
                @if($headerSearchAction)
                    <form method="GET" action="{{ $headerSearchAction }}" class="hidden md:flex items-center flex-1 max-w-[360px] rounded-full border border-[#EAE2D5] bg-[#F7F3EA]/75 pl-3.5 pr-2.5 py-[6px] gap-2 focus-within:bg-white focus-within:border-[#B89658] transition">
                        <svg class="w-4 h-4 text-[#82776A] flex-shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/>
                        </svg>
                        <input id="admin-global-search" type="text" name="q" placeholder="{{ $headerSearchPlaceholder }}"
                               class="w-full bg-transparent text-[12.5px] text-[#33291F] placeholder:text-[#82776A] focus:outline-none">
                        <span class="rounded-[6px] border border-[#EAE2D5] bg-white px-1.5 py-0.5 text-[10px] font-semibold text-[#82776A] flex-shrink-0">Ctrl K</span>
                    </form>
                @else
                    <h1 class="text-[18px] font-bold text-[#33291F] truncate">@yield('heading', 'Admin Panel')</h1>
                @endif
            </div>

            {{-- Right Topbar Action Dock --}}
            <div class="flex items-center gap-2 flex-shrink-0">
                {{-- Notification Icon Dock --}}
                <div class="inline-flex items-center rounded-full bg-[#F7F3EA] border border-[#EAE2D5] p-[3px]">
                    <details class="relative">
                        <summary
                           title="Notifications &amp; Operational Alerts"
                           class="relative inline-flex h-[30px] w-[30px] items-center justify-center rounded-full bg-white text-[#33291F] hover:text-[#B89658] transition cursor-pointer list-none select-none shadow-2xs">
                            <svg class="w-[16px] h-[16px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                            </svg>
                            <span id="rdh-notif-badge" class="absolute -top-0.5 -right-0.5 inline-flex min-w-[14px] h-[14px] items-center justify-center rounded-full bg-[#A86B64] px-1 text-[9px] font-bold text-white {{ $headerAlertsCount > 0 ? '' : 'hidden' }}">
                                {{ $headerAlertsCount > 99 ? '99+' : $headerAlertsCount }}
                            </span>
                        </summary>
                        <div class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl border border-[#EAE2D5] bg-white shadow-xl overflow-hidden z-40 text-xs">
                            <div class="px-4 py-3 border-b border-[#EAE2D5] bg-[#F7F3EA]/60 flex items-center justify-between gap-2">
                                <span class="text-[13px] font-bold text-[#33291F]">Notifications</span>
                                @if($staffUnreadCount > 0)
                                    <form method="POST" action="{{ route('admin.notifications.read') }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-semibold text-[#B89658] hover:underline cursor-pointer">Mark all read</button>
                                    </form>
                                @endif
                            </div>

                            @if($user->hasAnyPermission(['payments.view', 'orders.manage', 'support.view', 'support.manage']))
                                <div class="grid grid-cols-2 gap-2 p-3 border-b border-[#EAE2D5] bg-[#FFFDF9]">
                                    @if($user->hasAnyPermission(['payments.view', 'orders.manage']))
                                        <a href="{{ route('admin.orders.index') }}" class="rounded-xl border border-[#EAE2D5] bg-[#F7F3EA]/60 px-3 py-2 hover:border-[#B89658] transition">
                                            <div class="text-[11px] text-[#82776A]">Pending Payments</div>
                                            <div class="text-sm font-bold text-[#33291F] mt-0.5">{{ $headerPendingPayments }}</div>
                                        </a>
                                    @endif
                                    @if($user->hasAnyPermission(['support.view', 'support.manage']))
                                        <a href="{{ route('admin.tickets.index') }}" class="rounded-xl border border-[#EAE2D5] bg-[#F7F3EA]/60 px-3 py-2 hover:border-[#B89658] transition">
                                            <div class="text-[11px] text-[#82776A]">Open Tickets</div>
                                            <div class="text-sm font-bold {{ $headerOpenTickets > 0 ? 'text-[#A86B64]' : 'text-[#33291F]' }} mt-0.5">{{ $headerOpenTickets }}</div>
                                        </a>
                                    @endif
                                </div>
                            @endif

                            <div class="max-h-72 overflow-y-auto divide-y divide-[#EAE2D5]/70">
                                @forelse($staffNotifications as $n)
                                    <div class="px-4 py-3 {{ $n->read_at ? '' : 'bg-[#F7F3EA]/65' }} hover:bg-[#F7F3EA]/40 transition">
                                        <div class="flex items-start gap-2.5">
                                            <span class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0 {{ $n->read_at ? 'bg-[#EAE2D5]' : 'bg-[#B89658]' }}"></span>
                                            <div class="min-w-0 flex-1">
                                                @if($n->action_url)
                                                    <a href="{{ $n->action_url }}" class="font-semibold text-[#33291F] hover:text-[#B89658] block truncate">{{ $n->title }}</a>
                                                @else
                                                    <div class="font-semibold text-[#33291F] truncate">{{ $n->title }}</div>
                                                @endif
                                                <div class="text-[#82776A] mt-0.5 leading-snug">{{ $n->message }}</div>
                                                <div class="text-[10px] font-medium text-[#B89658] mt-1">{{ $n->created_at->diffForHumans() }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="px-4 py-6 text-center text-[#82776A]">No personal staff notifications yet.</div>
                                @endforelse
                            </div>
                        </div>
                    </details>
                </div>

                {{-- Quick Action Pill --}}
                @if($user->hasAnyPermission(['courses.manage', 'courses.create']))
                    <a href="{{ route('admin.courses.create') }}"
                       style="background: linear-gradient(135deg, #33291F, #B89658);"
                       class="hidden sm:inline-flex items-center gap-1.5 rounded-full px-3.5 py-[7px] text-[12.5px] font-semibold text-white shadow-xs hover:opacity-95 transition whitespace-nowrap">
                        <span>+ New Course</span>
                    </a>
                @endif

                {{-- Storefront Pill --}}
                <a href="{{ route('home') }}"
                   class="hidden sm:inline-flex items-center rounded-full border border-[#B89658]/40 bg-[#F7F3EA] px-3.5 py-[7px] text-[12.5px] font-semibold text-[#8C6D36] hover:bg-[#EFE5D3] transition whitespace-nowrap">
                    Storefront
                </a>

                {{-- Topbar Profile Pill --}}
                <details class="relative">
                    <summary class="flex items-center gap-2 rounded-full border border-[#EAE2D5] bg-white py-[3px] pr-2.5 pl-1 cursor-pointer list-none select-none hover:border-[#B89658] transition">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-[#33291F] text-[11px] font-bold text-[#F7F3EA]">
                            {{ $initials }}
                        </span>
                        <span class="hidden sm:block text-[12.5px] font-semibold text-[#33291F] max-w-[100px] truncate">{{ $shortName }}</span>
                        <svg class="w-3.5 h-3.5 text-[#82776A]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </summary>
                    <div class="absolute right-0 mt-2 w-52 rounded-2xl border border-[#EAE2D5] bg-white shadow-lg p-2 text-xs z-40">
                        <div class="px-3 py-2 border-b border-[#EAE2D5]/70">
                            <div class="font-bold text-[#33291F] truncate">{{ $user->name }}</div>
                            <div class="text-[11px] text-[#82776A] truncate">{{ $roleName }}</div>
                        </div>
                        <a href="{{ route('admin.account.edit') }}" class="block rounded-xl px-3 py-2 mt-1 font-medium text-[#33291F] hover:bg-[#F7F3EA] transition">My Account</a>
                        <a href="{{ route('home') }}" class="block rounded-xl px-3 py-2 font-medium text-[#33291F] hover:bg-[#F7F3EA] transition">Storefront</a>
                        <form method="POST" action="{{ route('logout') }}" class="mt-1 pt-1 border-t border-[#EAE2D5]/70">
                            @csrf
                            <button type="submit" class="w-full text-left rounded-xl px-3 py-2 font-semibold text-[#A86B64] hover:bg-[#FAF0EE] transition cursor-pointer">Sign Out</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        {{-- Main Content Workspace (24px padding) --}}
        <main class="p-4 sm:p-6 flex-1">
            @if(!request()->routeIs('admin.dashboard'))
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-1.5 text-[11px] font-medium text-[#82776A]">
                            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#33291F] transition">Dashboard</a>
                            <span>/</span>
                            <span class="text-[#B89658]">@yield('breadcrumb', View::getSection('heading') ?: 'Module')</span>
                        </div>
                        <h1 class="text-[22px] font-bold text-[#33291F] leading-tight mt-0.5">@yield('heading', 'Admin Panel')</h1>
                    </div>
                    @yield('header_actions')
                </div>
            @endif

            @if(session('status'))
                <div class="mb-4 rounded-xl bg-white border border-[#B89658]/50 text-[#33291F] px-4 py-3 text-sm shadow-xs">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl bg-[#FAF0EE] border border-[#A86B64]/40 text-[#33291F] px-4 py-3 text-sm">
                    @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function toggleAdminDrawer(open) {
            const drawer = document.getElementById('admin-mobile-drawer');
            const backdrop = document.getElementById('admin-mobile-backdrop');
            if (!drawer || !backdrop) return;
            if (open) {
                drawer.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                drawer.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                const input = document.getElementById('admin-global-search');
                if (input) {
                    e.preventDefault();
                    input.focus();
                }
            }
        });
    </script>
    @include('partials.notification-sound', [
        'pollUrl' => route('admin.notifications.poll'),
        'userId' => $user->id,
        'initialLatestId' => $staffNotifications->first()?->id ?? 0,
        'initialAlertsCount' => $headerAlertsCount,
        'maxBadge' => 99,
    ])
    @include('partials.in-app-dialogs')
</body>
</html>
