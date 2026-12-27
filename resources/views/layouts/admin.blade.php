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
        $navGroups = collect(config('admin_navigation', []))->map(function (array $group) use ($user) {
            $items = collect($group['items'] ?? [])->map(function (array $item) use ($user) {
                $item['route'] = route($item['route_name']);
                $item['active'] = request()->routeIs($item['active_pattern']);
                $item['visible'] = $user->hasAnyPermission($item['permissions'] ?? []);
                return $item;
            })->filter(fn (array $item) => $item['visible'])->values()->all();

            return [
                'heading' => $group['heading'],
                'items' => $items,
                'has_active' => collect($items)->contains('active', true),
            ];
        })->filter(fn (array $group) => count($group['items']) > 0)->values()->all();
    @endphp

    <aside class="w-64 bg-[#2B2118]/90 backdrop-blur-2xl text-[#F3E8D4] flex-shrink-0 hidden md:flex flex-col border-r border-[#DCC38B]/20 shadow-[8px_0_32px_rgba(43,33,24,0.16)] sticky top-0 h-screen">
        <div class="p-5 border-b border-[#DCC38B]/15 space-y-2.5 flex-shrink-0 bg-gradient-to-b from-white/[0.04] to-transparent">
            <a href="{{ route('admin.dashboard') }}" class="block">
                <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-10 w-auto object-contain">
            </a>
            <div class="flex items-center justify-between gap-2">
                <p class="text-[11px] tracking-[0.14em] uppercase text-[#DCC38B] font-medium truncate">{{ $user->name }}</p>
                <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-white/[0.08] text-[#DCC38B] border border-[#DCC38B]/25 backdrop-blur-sm">
                    {{ $user->roles->first()?->name ?? 'Staff' }}
                </span>
            </div>
        </div>

        <nav class="p-3.5 space-y-3 flex-1 overflow-y-auto">
            @foreach($navGroups as $group)
                <details class="group/section" @if($group['has_active'] || $group['heading'] === 'Overview') open @endif>
                    <summary class="flex items-center justify-between px-3 py-1.5 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#DCC38B]/65 hover:text-[#DCC38B] cursor-pointer list-none select-none">
                        <span>{{ $group['heading'] }}</span>
                        <svg class="w-3 h-3 transition-transform group-open/section:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </summary>
                    <div class="mt-1 space-y-1">
                        @foreach($group['items'] as $item)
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
                </details>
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
                <div class="space-y-1">
                    <div class="px-2 text-[10px] font-semibold uppercase tracking-[0.16em] text-[#DCC38B]/60">{{ $group['heading'] }}</div>
                    @foreach($group['items'] as $item)
                        <a href="{{ $item['route'] }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl {{ $item['active'] ? 'bg-gradient-to-r from-[#A8844A] to-[#8f6e3a] text-white font-medium' : 'hover:bg-white/[0.06] hover:text-[#DCC38B]' }}">
                            <svg class="w-4 h-4 flex-shrink-0 {{ $item['active'] ? 'text-white' : 'text-[#DCC38B]/75' }}"
                                 fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                            </svg>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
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
