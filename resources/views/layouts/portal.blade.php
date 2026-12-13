<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Student Portal — RDH Academy')</title>
    <link rel="icon" type="image/webp" href="{{ asset('favicon.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Hind+Siliguri:wght@400;500;600;700&family=Jost:wght@300;400;500;600&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Tiro+Bangla:ital@0;1&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#17120D] text-[#F3E8D4] antialiased min-h-screen flex flex-col">
    @php
        $portalUser = auth()->user();
        $portalNotifications = $portalUser
            ? \App\Models\UserNotification::where('user_id', $portalUser->id)->latest()->take(10)->get()
            : collect();
        $unreadCount = $portalUser
            ? \App\Models\UserNotification::where('user_id', $portalUser->id)->whereNull('read_at')->count()
            : 0;
    @endphp

    <header class="bg-[#2B2118] border-b border-[#A8844A]/35 sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <button type="button" onclick="document.getElementById('portal-mobile-menu').classList.toggle('hidden')"
                        class="md:hidden p-2 border border-[#A8844A]/40 text-[#F3E8D4] hover:text-[#DCC38B]" aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <a href="{{ route('student.dashboard') }}" class="flex items-center gap-2.5">
                    <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-10 w-auto object-contain">
                </a>
            </div>

            <nav class="hidden md:flex items-center gap-3 text-xs tracking-[0.12em] uppercase font-medium text-[#CDBB9C]">
                <a href="{{ route('student.dashboard') }}" class="px-3 py-2 {{ request()->routeIs('student.dashboard') ? 'text-[#DCC38B] border-b-2 border-[#DCC38B]' : 'hover:text-[#FBF7F0]' }}">Overview</a>
                <a href="{{ route('student.courses') }}" class="px-3 py-2 {{ request()->routeIs('student.courses') || request()->routeIs('learn.*') ? 'text-[#DCC38B] border-b-2 border-[#DCC38B]' : 'hover:text-[#FBF7F0]' }}">My courses</a>
                <a href="{{ route('student.orders') }}" class="px-3 py-2 {{ request()->routeIs('student.orders*') || request()->routeIs('student.invoice') ? 'text-[#DCC38B] border-b-2 border-[#DCC38B]' : 'hover:text-[#FBF7F0]' }}">Orders &amp; invoices</a>
                <a href="{{ route('student.sessions') }}" class="px-3 py-2 {{ request()->routeIs('student.sessions') ? 'text-[#DCC38B] border-b-2 border-[#DCC38B]' : 'hover:text-[#FBF7F0]' }}">Devices</a>
                <a href="{{ route('student.tickets') }}" class="px-3 py-2 {{ request()->routeIs('student.tickets') ? 'text-[#DCC38B] border-b-2 border-[#DCC38B]' : 'hover:text-[#FBF7F0]' }}">Support</a>
                <a href="{{ route('student.profile') }}" class="px-3 py-2 {{ request()->routeIs('student.profile') ? 'text-[#DCC38B] border-b-2 border-[#DCC38B]' : 'hover:text-[#FBF7F0]' }}">Profile</a>
            </nav>

            <div class="flex items-center gap-3">
                {{-- Facebook-style Notification Bell Dropdown --}}
                <div class="relative">
                    <button type="button" onclick="toggleBellDropdown()" id="bell-btn"
                            class="relative p-2 rounded-full bg-stone-900 border border-stone-800 text-stone-200 hover:text-amber-400 hover:border-amber-500/40 transition"
                            aria-label="Notifications">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        @if($unreadCount > 0)
                            <span class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center">
                                {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                            </span>
                        @endif
                    </button>

                    <div id="bell-dropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-stone-900 border border-stone-700 shadow-2xl overflow-hidden z-50">
                        <div class="px-4 py-3 border-b border-stone-800 flex items-center justify-between">
                            <span class="font-serif font-bold text-sm text-white">Notifications</span>
                            @if($unreadCount > 0)
                                <form method="POST" action="{{ route('student.notifications.read') }}">
                                    @csrf
                                    <button class="text-[11px] font-semibold text-amber-400 hover:underline">Mark all read</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-80 overflow-y-auto divide-y divide-stone-800">
                            @forelse($portalNotifications as $n)
                                <div class="px-4 py-3 text-xs {{ $n->read_at ? '' : 'bg-amber-500/10' }}">
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0 {{ $n->read_at ? 'bg-stone-600' : 'bg-amber-400' }}"></span>
                                        <div class="flex-1 min-w-0">
                                            <div class="font-semibold text-white">{{ $n->title }}</div>
                                            <div class="text-stone-400 mt-0.5 leading-relaxed">{{ $n->message }}</div>
                                            <div class="text-[10px] text-amber-400/80 mt-1">{{ $n->created_at->diffForHumans() }}</div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="px-4 py-8 text-center text-xs text-stone-500">No notifications yet.</div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="px-3 py-1.5 rounded-lg border border-stone-800 text-xs font-semibold text-amber-400 hover:bg-stone-900">Sign out</button>
                </form>
            </div>
        </div>

        {{-- Mobile Nav Drawer --}}
        <div id="portal-mobile-menu" class="hidden md:hidden border-t border-stone-800 bg-stone-950 px-4 py-3 space-y-1 text-sm">
            <a href="{{ route('student.dashboard') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('student.dashboard') ? 'bg-amber-500 text-stone-950 font-bold' : 'text-stone-300' }}">Overview</a>
            <a href="{{ route('student.courses') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('student.courses') ? 'bg-amber-500 text-stone-950 font-bold' : 'text-stone-300' }}">My courses</a>
            <a href="{{ route('student.orders') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('student.orders*') ? 'bg-amber-500 text-stone-950 font-bold' : 'text-stone-300' }}">Orders &amp; invoices</a>
            <a href="{{ route('student.sessions') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('student.sessions') ? 'bg-amber-500 text-stone-950 font-bold' : 'text-stone-300' }}">Devices</a>
            <a href="{{ route('student.tickets') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('student.tickets') ? 'bg-amber-500 text-stone-950 font-bold' : 'text-stone-300' }}">Support</a>
            <a href="{{ route('student.profile') }}" class="block px-3 py-2 rounded-lg {{ request()->routeIs('student.profile') ? 'bg-amber-500 text-stone-950 font-bold' : 'text-stone-300' }}">Profile</a>
        </div>
    </header>

    @if(session('status'))
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            <div class="rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-200 px-4 py-3 text-sm">
                {{ session('status') }}
            </div>
        </div>
    @endif

    @if($errors->any())
        <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 mt-4">
            <div class="rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-200 px-4 py-3 text-sm">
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

    <script>
    function toggleBellDropdown() {
        document.getElementById('bell-dropdown').classList.toggle('hidden');
    }
    document.addEventListener('click', (e) => {
        const dd = document.getElementById('bell-dropdown');
        const btn = document.getElementById('bell-btn');
        if (dd && btn && !dd.contains(e.target) && !btn.contains(e.target)) {
            dd.classList.add('hidden');
        }
    });
    </script>
    @include('partials.in-app-dialogs')
</body>
</html>
