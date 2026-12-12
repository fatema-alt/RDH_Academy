@extends('layouts.portal')

@section('title', 'Student Dashboard — RDH Academy')

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $primaryEnr = $activeEnrollments->first();
    $primaryPct = $primaryEnr ? $primaryEnr->completionPercentage() : 0;
    $nextBatch = $upcomingBatches->first();
    $latestDevice = $user->deviceSessions()->where('is_active', true)->latest('last_active_at')->first();
@endphp

<div class="bg-[#0c0a09] text-stone-100 min-h-[75vh] py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        {{-- Top Greeting Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-serif text-3xl sm:text-4xl font-bold text-white">Welcome back, {{ $user->name }}</h1>
                <p class="text-xs text-stone-400 mt-1">Pick up where you left off.</p>
            </div>
            <div class="flex items-center gap-2.5 text-xs">
                <a href="{{ route('student.tickets') }}" class="px-4 py-2 rounded-xl border border-stone-700 bg-stone-900 text-stone-200 font-semibold hover:bg-stone-800 transition">
                    Support desk
                </a>
                <a href="{{ route('courses.index') }}" class="px-4 py-2 rounded-xl bg-amber-500 text-stone-950 font-bold hover:bg-amber-400 transition">
                    Browse catalogue
                </a>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            {{-- Left Column (8 cols) --}}
            <div class="lg:col-span-8 space-y-5">
                {{-- Continue Learning Featured Card --}}
                @if($primaryEnr)
                    <div class="rounded-2xl bg-gradient-to-br from-amber-950/50 via-stone-900 to-stone-950 border border-amber-500/30 p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="uppercase tracking-widest text-amber-400 font-bold text-[11px]">Continue learning</span>
                            <span class="text-stone-400">
                                {{ $primaryEnr->expires_at ? 'Access until ' . $primaryEnr->expires_at->format('d M Y') : 'Lifetime access' }}
                            </span>
                        </div>
                        <div>
                            <div class="text-xs text-stone-400">{{ $primaryEnr->course->courseType?->name }}</div>
                            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-white mt-0.5">{{ $primaryEnr->course->title }}</h2>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="flex-1 h-1.5 bg-stone-800 rounded-full overflow-hidden">
                                <div class="h-full bg-amber-500 rounded-full" style="width: {{ $primaryPct }}%"></div>
                            </div>
                            <span class="text-xs font-semibold text-stone-300">{{ $primaryPct }}%</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <a href="{{ route('learn.player', $primaryEnr->course->slug) }}"
                               class="px-5 py-2.5 rounded-xl bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400 transition">
                                {{ $primaryPct > 0 ? 'Resume course' : 'Start course' }} &rarr;
                            </a>
                            @if($activeEnrollments->count() > 1)
                                <a href="{{ route('student.courses') }}" class="text-xs text-amber-400 hover:underline">
                                    View all {{ $activeEnrollments->count() }} active courses &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="rounded-2xl bg-stone-900 border border-stone-800 p-6 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="font-serif text-xl font-bold text-white">No active courses yet</h2>
                            <p class="text-xs text-stone-400 mt-1">Explore our Online, Offline, and Recorded beautification courses.</p>
                        </div>
                        <a href="{{ route('courses.index') }}" class="px-5 py-2.5 rounded-xl bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400">
                            Browse catalogue &rarr;
                        </a>
                    </div>
                @endif

                {{-- Next Live Class Strip --}}
                @if($nextBatch)
                    <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-4 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 rounded-xl bg-stone-950 border border-stone-800 flex flex-col items-center justify-center flex-shrink-0">
                                <span class="text-sm font-bold text-amber-400 leading-none">{{ $nextBatch->start_date?->format('d') ?? '13' }}</span>
                                <span class="text-[10px] uppercase text-stone-400 mt-0.5">{{ $nextBatch->start_date?->format('M') ?? 'DEC' }}</span>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase tracking-wider text-stone-400 font-semibold">Next live class</div>
                                <div class="font-semibold text-sm text-white">{{ $nextBatch->name }}</div>
                                <div class="text-xs text-stone-400">{{ $nextBatch->venue }}</div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Ready to go Pro? (Upgrade Alert) --}}
                @include('student.partials.upgrade-alert')
            </div>

            {{-- Right Column (4 cols) --}}
            <div class="lg:col-span-4 space-y-5">
                {{-- Your progress --}}
                <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-5 space-y-4">
                    <h2 class="font-serif text-lg font-bold text-white">Your progress</h2>
                    <div class="flex items-center gap-3">
                        <div class="flex-1 h-1.5 bg-stone-800 rounded-full overflow-hidden">
                            <div class="h-full bg-amber-500 rounded-full" style="width: {{ $avgProgress }}%"></div>
                        </div>
                        <span class="text-xs font-bold text-stone-300">{{ $avgProgress }}%</span>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 text-xs">
                        <div class="rounded-xl bg-stone-950 border border-stone-800 p-3">
                            <div class="text-xl font-bold text-white">{{ $activeEnrollments->count() }}</div>
                            <div class="text-stone-400 mt-0.5">Active course</div>
                        </div>
                        <div class="rounded-xl bg-stone-950 border border-stone-800 p-3">
                            <div class="text-xl font-bold text-white">{{ $completedLessonsCount }}</div>
                            <div class="text-stone-400 mt-0.5">Lessons done</div>
                        </div>
                        <div class="rounded-xl bg-stone-950 border border-stone-800 p-3">
                            <div class="text-xl font-bold text-white">{{ $certificatesCount }}</div>
                            <div class="text-stone-400 mt-0.5">Certificates</div>
                        </div>
                        <div class="rounded-xl bg-stone-950 border border-stone-800 p-3">
                            <div class="text-xl font-bold text-white">{{ $recentOrders->count() }}</div>
                            <div class="text-stone-400 mt-0.5">Order</div>
                        </div>
                    </div>
                </div>

                {{-- Finish setting up --}}
                <div class="rounded-2xl bg-stone-900/90 border border-amber-500/30 p-5 space-y-3">
                    <h2 class="font-serif text-lg font-bold text-white">Finish setting up</h2>
                    @if(!$user->email_verified_at)
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-stone-800 text-xs">
                            <div>
                                <div class="font-semibold text-white">Verify your email</div>
                                <div class="text-stone-400">Needed for certificates</div>
                            </div>
                            <form method="POST" action="{{ route('student.profile.verify') }}">
                                @csrf <input type="hidden" name="type" value="email">
                                <button class="px-3 py-1.5 rounded-lg border border-amber-500/40 text-amber-400 font-semibold hover:bg-amber-500/10">Verify</button>
                            </form>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <div>
                            <div class="font-semibold text-white">Devices: {{ $activeDevicesCount }} of {{ $user->max_concurrent_sessions }} in use</div>
                            <div class="text-stone-400">{{ $latestDevice?->device_name ?? 'Active browser session' }}</div>
                        </div>
                        <a href="{{ route('student.sessions') }}" class="px-3 py-1.5 rounded-lg border border-stone-700 text-stone-200 font-semibold hover:bg-stone-800">Manage</a>
                    </div>
                </div>

                {{-- Recent orders --}}
                <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-serif text-lg font-bold text-white">Recent orders</h2>
                        <a href="{{ route('student.orders') }}" class="text-[11px] font-semibold text-amber-400 hover:underline">View all</a>
                    </div>
                    <div class="divide-y divide-stone-800 text-xs">
                        @forelse($recentOrders->take(3) as $order)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-mono font-bold text-stone-200 truncate">{{ $order->order_number }}</div>
                                    <div class="text-stone-400 truncate">{{ $order->items->pluck('title')->join(', ') }}</div>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <div class="font-semibold text-white">{{ $currency }}{{ number_format($order->total_amount) }}</div>
                                    <div class="text-[10px] font-semibold {{ $order->status === 'paid' ? 'text-emerald-400' : ($order->status === 'pending' ? 'text-amber-400' : 'text-rose-400') }}">
                                        {{ ucfirst($order->status) }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-stone-500 py-2">No orders yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
