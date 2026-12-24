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
    <aside class="w-64 bg-[#2B2118] text-[#F3E8D4] flex-shrink-0 hidden md:flex flex-col border-r border-[#A8844A]/30">
        <div class="p-5 border-b border-[#A8844A]/25 space-y-2">
            <a href="{{ route('admin.dashboard') }}" class="block">
                <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-10 w-auto object-contain">
            </a>
            <p class="text-[11px] tracking-[0.14em] uppercase text-[#DCC38B] font-medium">{{ auth()->user()->name }}</p>
        </div>
        <nav class="p-4 space-y-1 text-sm flex-1">
            <a href="{{ route('admin.dashboard') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.dashboard') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Dashboard</a>
            @if(auth()->user()->hasPermission('courses.manage'))
                <a href="{{ route('admin.courses.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.courses.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Courses &amp; Batches</a>
                <a href="{{ route('admin.media.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.media.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Media Library</a>
            @endif
            @if(auth()->user()->hasPermission('students.manage'))
                <a href="{{ route('admin.students.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.students.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Students &amp; Access</a>
            @endif
            @if(auth()->user()->hasPermission('orders.manage'))
                <a href="{{ route('admin.orders.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.orders.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Orders &amp; Payments</a>
                <a href="{{ route('admin.coupons.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.coupons.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Coupons &amp; Discounts</a>
                <a href="{{ route('admin.abandoned-carts.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.abandoned-carts.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Abandoned Carts</a>
            @endif
            @if(auth()->user()->hasPermission('support.manage'))
                <a href="{{ route('admin.tickets.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.tickets.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Support Tickets</a>
            @endif
            @if(auth()->user()->hasPermission('content.manage'))
                <a href="{{ route('admin.landing-builder') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.landing-builder*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Landing Page Builder</a>
                <a href="{{ route('admin.content.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.content.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Content &amp; Settings</a>
            @endif
            @if(auth()->user()->hasPermission('reports.view'))
                <a href="{{ route('admin.reports') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.reports*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Reports &amp; Export</a>
            @endif
            @if(auth()->user()->hasPermission('roles.manage'))
                <a href="{{ route('admin.roles.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.roles.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Roles &amp; Staff</a>
            @endif
            @if(auth()->user()->hasPermission('logs.view'))
                <a href="{{ route('admin.logs') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.logs') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Audit &amp; Playback Logs</a>
                <a href="{{ route('admin.backups.index') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.backups.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Database Backups</a>
            @endif
            <a href="{{ route('admin.account.edit') }}" class="block px-3.5 py-2 rounded-lg transition {{ request()->routeIs('admin.account.*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]/85 hover:bg-[#3A2D21] hover:text-[#DCC38B]' }}">Account &amp; Password</a>
        </nav>
        <div class="p-4 border-t border-[#A8844A]/25 text-xs space-y-2">
            <a href="{{ route('home') }}" class="block text-[#DCC38B]/85 hover:text-[#FBF7F0] transition">&larr; Public Website</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="text-rose-300 hover:text-rose-200 transition cursor-pointer">Sign Out</button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-[#FFFDF9]/95 backdrop-blur-md border-b border-[#E3D2B4] px-4 sm:px-6 py-4 flex items-center justify-between gap-3 sticky top-0 z-30">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('admin-mobile-nav').classList.toggle('hidden')"
                        class="md:hidden p-2 rounded-lg border border-[#E3D2B4] text-[#2B2118] hover:border-[#A8844A] transition" aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="font-serif text-2xl font-medium text-[#2B2118]">@yield('heading', 'Admin Panel')</h1>
            </div>
            <a href="{{ route('home') }}" class="text-[11px] tracking-[0.14em] uppercase font-medium text-[#A8844A] hover:underline md:hidden">Public Site</a>
        </header>
        <div id="admin-mobile-nav" class="hidden md:hidden bg-[#2B2118] text-[#F3E8D4] px-4 py-3 space-y-1 text-sm border-b border-[#A8844A]/30">
            <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Dashboard</a>
            @if(auth()->user()->hasPermission('courses.manage'))
                <a href="{{ route('admin.courses.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Courses &amp; Batches</a>
                <a href="{{ route('admin.media.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Media Library</a>
            @endif
            @if(auth()->user()->hasPermission('students.manage'))
                <a href="{{ route('admin.students.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Students &amp; Access</a>
            @endif
            @if(auth()->user()->hasPermission('orders.manage'))
                <a href="{{ route('admin.orders.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Orders &amp; Payments</a>
                <a href="{{ route('admin.coupons.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Coupons &amp; Discounts</a>
                <a href="{{ route('admin.abandoned-carts.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Abandoned Carts</a>
            @endif
            @if(auth()->user()->hasPermission('content.manage'))
                <a href="{{ route('admin.landing-builder') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Landing Page Builder</a>
                <a href="{{ route('admin.content.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Content &amp; Settings</a>
            @endif
            @if(auth()->user()->hasPermission('logs.view'))
                <a href="{{ route('admin.backups.index') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Database Backups</a>
            @endif
            <a href="{{ route('admin.account.edit') }}" class="block px-3 py-2 rounded-lg hover:bg-[#3A2D21] hover:text-[#DCC38B]">Account &amp; Password</a>
        </div>

        <main class="p-6 flex-1 rdh-marble-bg">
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
