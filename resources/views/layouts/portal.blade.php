<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" translate="no">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="google" content="notranslate">
    <title>@yield('title', __('Student Portal — RDH Academy'))</title>
    <link rel="icon" type="image/webp" href="{{ asset('favicon.webp') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400;1,600&family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.ads-tracking')
</head>
<body class="bg-[#FBF7F0] text-[#2B2118] antialiased min-h-screen flex flex-col selection:bg-[#DCC38B]/40 selection:text-[#2B2118]">
    @php
        $portalUser = auth()->user();
        $portalNotifications = $portalUser
            ? \App\Models\UserNotification::where('user_id', $portalUser->id)->latest()->take(10)->get()
            : collect();
        $unreadCount = $portalUser
            ? \App\Models\UserNotification::where('user_id', $portalUser->id)->whereNull('read_at')->count()
            : 0;
    @endphp

    <header class="bg-[#2B2118]/95 backdrop-blur-md border-b border-[#A8844A]/30 text-[#F3E8D4] sticky top-0 z-40 shadow-sm">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-16 sm:h-20 py-2 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                <button type="button" onclick="document.getElementById('portal-mobile-menu').classList.toggle('hidden')"
                        class="md:hidden p-2 rounded-lg border border-[#A8844A]/40 text-[#F3E8D4] hover:border-[#DCC38B] shrink-0" aria-label="Menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <a href="{{ route('student.dashboard') }}" class="flex items-center shrink-0">
                    <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-10 sm:h-13 w-auto object-contain">
                </a>
            </div>

            @php($isBn = app()->getLocale() === 'bn')
            <nav class="hidden md:flex items-center gap-5 {{ $isBn ? 'text-[15px] font-medium tracking-normal' : 'text-[13px] font-medium tracking-[0.12em] uppercase' }} text-[#F3E8D4]">
                <a href="{{ route('student.dashboard') }}" class="py-1.5 border-b {{ request()->routeIs('student.dashboard') ? 'border-[#DCC38B] text-[#DCC38B]' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('Overview') }}</a>
                <a href="{{ route('student.courses') }}" class="py-1.5 border-b {{ request()->routeIs('student.courses') || request()->routeIs('learn.*') ? 'border-[#DCC38B] text-[#DCC38B]' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('My courses') }}</a>
                <a href="{{ route('student.orders') }}" class="py-1.5 border-b {{ request()->routeIs('student.orders*') || request()->routeIs('student.invoice') ? 'border-[#DCC38B] text-[#DCC38B]' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('Orders') }}</a>
                <a href="{{ route('student.sessions') }}" class="py-1.5 border-b {{ request()->routeIs('student.sessions') ? 'border-[#DCC38B] text-[#DCC38B]' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('Devices') }}</a>
                <a href="{{ route('student.tickets') }}" class="py-1.5 border-b {{ request()->routeIs('student.tickets') ? 'border-[#DCC38B] text-[#DCC38B]' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('Support') }}</a>
                <a href="{{ route('student.profile') }}" class="py-1.5 border-b {{ request()->routeIs('student.profile') ? 'border-[#DCC38B] text-[#DCC38B]' : 'border-transparent hover:border-[#DCC38B] hover:text-[#DCC38B]' }} transition">{{ __('Profile') }}</a>
            </nav>

            <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                <div class="inline-flex items-center rounded-full border border-[#A8844A]/45 bg-[#1E1610]/80 p-0.5 text-[10px] font-medium tracking-wider shrink-0" role="group" aria-label="Language">
                    <a href="{{ route('locale.switch', 'bn') }}"
                       class="px-2 py-1 rounded-full whitespace-nowrap transition {{ app()->getLocale() === 'bn' ? 'bg-[#A8844A] text-white' : 'text-[#CDBB9C] hover:text-[#FBF7F0]' }}">বাংলা</a>
                    <a href="{{ route('locale.switch', 'en') }}"
                       class="px-2 py-1 rounded-full whitespace-nowrap transition {{ app()->getLocale() === 'en' ? 'bg-[#A8844A] text-white' : 'text-[#CDBB9C] hover:text-[#FBF7F0]' }}">EN</a>
                </div>
                <div class="relative shrink-0">
                    <button type="button" onclick="toggleBellDropdown()" id="bell-btn"
                            class="relative w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#3A2D21] border border-[#A8844A]/45 text-[#F3E8D4] hover:text-[#DCC38B] hover:border-[#DCC38B] transition grid place-items-center cursor-pointer"
                            aria-label="Notifications">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                            <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                        <span id="rdh-notif-badge" class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-[#DCC38B] text-[#2B2118] text-[10px] font-bold flex items-center justify-center {{ $unreadCount > 0 ? '' : 'hidden' }}">
                            {{ $unreadCount > 9 ? '9+' : $unreadCount }}
                        </span>
                    </button>

                    <div id="bell-dropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-96 rounded-xl bg-[#FFFDF9] border border-[#E3D2B4] text-[#2B2118] shadow-2xl overflow-hidden z-50">
                        <div class="px-4 py-3 border-b border-[#E3D2B4] flex items-center justify-between bg-[#F0E5D1]/50">
                            <span class="font-serif font-medium text-base text-[#2B2118]">{{ __('Notifications') }}</span>
                            @if($unreadCount > 0)
                                <form method="POST" action="{{ route('student.notifications.read') }}">
                                    @csrf
                                    <button class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#A8844A] hover:underline cursor-pointer">{{ __('Mark all read') }}</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-80 overflow-y-auto divide-y divide-[#E3D2B4]">
                            @forelse($portalNotifications as $n)
                                <div class="px-4 py-3 text-xs {{ $n->read_at ? '' : 'bg-[#F0E5D1]/40' }} hover:bg-[#F0E5D1]/25 transition">
                                    <div class="flex items-start gap-2.5">
                                        <span class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0 {{ $n->read_at ? 'bg-[#E3D2B4]' : 'bg-[#A8844A]' }}"></span>
                                        <div class="flex-1 min-w-0">
                                            @if($n->action_url)
                                                <a href="{{ $n->action_url }}" class="font-medium text-[#2B2118] hover:text-[#A8844A] transition block">{{ $n->title }}</a>
                                            @else
                                                <div class="font-medium text-[#2B2118]">{{ $n->title }}</div>
                                            @endif
                                            <div class="text-[#7B6B58] mt-0.5 leading-relaxed">{{ $n->message }}</div>
                                            <div class="flex items-center justify-between gap-2 mt-1">
                                                <span class="text-[10px] text-[#A8844A]">{{ $n->created_at->diffForHumans() }}</span>
                                                @if($n->action_url)
                                                    <a href="{{ $n->action_url }}" class="text-[10px] font-medium text-[#A8844A] hover:underline">{{ __('Open') }} &rarr;</a>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="px-4 py-8 text-center text-xs text-[#7B6B58]">{{ __('No notifications yet.') }}</div>
                            @endforelse
                        </div>
                        <a href="{{ route('student.notifications') }}" class="block px-4 py-2.5 text-center text-[11px] font-medium uppercase tracking-[0.1em] text-[#A8844A] border-t border-[#E3D2B4] bg-[#F0E5D1]/30 hover:bg-[#F0E5D1]/60 transition">
                            {{ __('View all notifications') }} &rarr;
                        </a>
                    </div>
                </div>

                <a href="{{ route('home') }}" class="hidden sm:inline-block px-3.5 py-2 rounded-full border border-[#A8844A]/45 text-[11px] tracking-[0.12em] uppercase text-[#F3E8D4] hover:border-[#DCC38B] hover:text-[#DCC38B] transition">
                    {{ __('Site') }}
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="px-4 py-2 rounded-full bg-[#A8844A] text-white text-[11px] tracking-[0.12em] uppercase font-medium hover:bg-[#c09958] transition cursor-pointer">
                        {{ __('Sign out') }}
                    </button>
                </form>
            </div>
        </div>

        <div id="portal-mobile-menu" class="hidden md:hidden border-t border-[#A8844A]/30 bg-[#2B2118] px-4 py-3 space-y-1 text-xs tracking-[0.14em] uppercase">
            <a href="{{ route('student.dashboard') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('student.dashboard') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]' }}">{{ __('Overview') }}</a>
            <a href="{{ route('student.courses') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('student.courses') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]' }}">{{ __('My courses') }}</a>
            <a href="{{ route('student.orders') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('student.orders*') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]' }}">{{ __('Orders & invoices') }}</a>
            <a href="{{ route('student.sessions') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('student.sessions') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]' }}">{{ __('Devices') }}</a>
            <a href="{{ route('student.tickets') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('student.tickets') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]' }}">{{ __('Support') }}</a>
            <a href="{{ route('student.profile') }}" class="block px-3 py-2.5 rounded-lg {{ request()->routeIs('student.profile') ? 'bg-[#A8844A] text-white font-medium' : 'text-[#F3E8D4]' }}">{{ __('Profile') }}</a>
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
    @if($portalUser)
        @include('partials.notification-sound', [
            'pollUrl' => route('student.notifications.poll'),
            'userId' => $portalUser->id,
            'initialLatestId' => $portalNotifications->first()?->id ?? 0,
            'initialAlertsCount' => $unreadCount,
            'maxBadge' => 9,
        ])
    @endif
    @include('partials.in-app-dialogs')
</body>
</html>
