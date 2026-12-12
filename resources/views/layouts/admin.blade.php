<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') — RDH Academy</title>
    <link rel="icon" type="image/webp" href="{{ asset('favicon.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Tiro+Bangla:ital@0;1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-100 text-stone-900 min-h-screen flex">
    <aside class="w-64 bg-stone-950 text-stone-200 flex-shrink-0 hidden md:flex flex-col border-r border-amber-500/20">
        <div class="p-5 border-b border-stone-800 space-y-2">
            <a href="{{ route('admin.dashboard') }}" class="block">
                <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-10 w-auto object-contain">
            </a>
            <p class="text-xs text-amber-400/90 font-medium">{{ auth()->user()->name }}</p>
        </div>
        <nav class="p-4 space-y-1 text-sm flex-1">
            <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Dashboard</a>
            @if(auth()->user()->hasPermission('courses.manage'))
                <a href="{{ route('admin.courses.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.courses.*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Courses &amp; Batches</a>
                <a href="{{ route('admin.media.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.media.*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Media Library</a>
            @endif
            @if(auth()->user()->hasPermission('students.manage'))
                <a href="{{ route('admin.students.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.students.*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Students & Access</a>
            @endif
            @if(auth()->user()->hasPermission('orders.manage'))
                <a href="{{ route('admin.orders.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.orders.*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Orders & Payments</a>
            @endif
            @if(auth()->user()->hasPermission('support.manage'))
                <a href="{{ route('admin.tickets.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.tickets.*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Support Tickets</a>
            @endif
            @if(auth()->user()->hasPermission('content.manage'))
                <a href="{{ route('admin.landing-builder') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.landing-builder*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Landing Page Builder</a>
                <a href="{{ route('admin.content.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.content.*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Content & Settings</a>
            @endif
            @if(auth()->user()->hasPermission('reports.view'))
                <a href="{{ route('admin.reports') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.reports*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Reports & Export</a>
            @endif
            @if(auth()->user()->hasPermission('roles.manage'))
                <a href="{{ route('admin.roles.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.roles.*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Roles & Staff</a>
            @endif
            @if(auth()->user()->hasPermission('logs.view'))
                <a href="{{ route('admin.logs') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.logs') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Audit & Playback Logs</a>
                <a href="{{ route('admin.backups.index') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.backups.*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Database Backups</a>
            @endif
            <a href="{{ route('admin.account.edit') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('admin.account.*') ? 'bg-amber-500 text-stone-950 font-semibold' : 'hover:bg-stone-800' }}">Account &amp; Password</a>
        </nav>
        <div class="p-4 border-t border-stone-800 text-xs space-y-2">
            <a href="{{ route('home') }}" class="block text-stone-400 hover:text-white">&larr; Public Website</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="text-rose-400 hover:text-rose-300">Sign Out</button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white border-b border-stone-200 px-4 sm:px-6 py-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('admin-mobile-nav').classList.toggle('hidden')"
                        class="md:hidden p-2 rounded-lg border border-stone-300 text-stone-700" aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="text-lg font-semibold">@yield('heading', 'Admin Panel')</h1>
            </div>
            <a href="{{ route('home') }}" class="text-sm text-amber-700 hover:underline md:hidden">Public Site</a>
        </header>
        <div id="admin-mobile-nav" class="hidden md:hidden bg-stone-950 text-stone-200 px-4 py-3 space-y-1 text-sm border-b border-stone-800">
            <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-lg hover:bg-stone-800">Dashboard</a>
            @if(auth()->user()->hasPermission('courses.manage'))
                <a href="{{ route('admin.courses.index') }}" class="block px-3 py-2 rounded-lg hover:bg-stone-800">Courses &amp; Batches</a>
                <a href="{{ route('admin.media.index') }}" class="block px-3 py-2 rounded-lg hover:bg-stone-800">Media Library</a>
            @endif
            @if(auth()->user()->hasPermission('students.manage'))
                <a href="{{ route('admin.students.index') }}" class="block px-3 py-2 rounded-lg hover:bg-stone-800">Students &amp; Access</a>
            @endif
            @if(auth()->user()->hasPermission('orders.manage'))
                <a href="{{ route('admin.orders.index') }}" class="block px-3 py-2 rounded-lg hover:bg-stone-800">Orders &amp; Payments</a>
            @endif
            @if(auth()->user()->hasPermission('content.manage'))
                <a href="{{ route('admin.landing-builder') }}" class="block px-3 py-2 rounded-lg hover:bg-stone-800">Landing Page Builder</a>
                <a href="{{ route('admin.content.index') }}" class="block px-3 py-2 rounded-lg hover:bg-stone-800">Content &amp; Settings</a>
            @endif
            @if(auth()->user()->hasPermission('logs.view'))
                <a href="{{ route('admin.backups.index') }}" class="block px-3 py-2 rounded-lg hover:bg-stone-800">Database Backups</a>
            @endif
            <a href="{{ route('admin.account.edit') }}" class="block px-3 py-2 rounded-lg hover:bg-stone-800">Account &amp; Password</a>
        </div>

        <main class="p-6 flex-1">
            @if(session('status'))
                <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 text-sm">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 text-amber-700 px-4 py-3 text-sm">
                    @foreach($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            @yield('content')
        </main>
    </div>
    @include('partials.in-app-dialogs')
</body>
</html>
