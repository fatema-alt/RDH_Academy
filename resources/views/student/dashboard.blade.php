@extends('layouts.portal')

@section('title', __('Student Dashboard — RDH Academy'))

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $primaryEnr = $activeEnrollments->first();
    $primaryPct = $primaryEnr ? $primaryEnr->completionPercentage() : 0;
    $nextBatch = $upcomingBatches->first();
    $latestDevice = $user->deviceSessions()->where('is_active', true)->latest('last_active_at')->first();
@endphp

<div class="rdh-marble-bg min-h-[78vh] py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-7">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A] block mb-1">{{ __('Student Portal') }}</span>
                <h1 class="font-serif text-[clamp(28px,4vw,42px)] font-medium text-[#2B2118]">{{ __('Welcome back') }}, {{ $user->name }}</h1>
                <p class="text-xs text-[#7B6B58] mt-1">{{ __('Pick up where you left off.') }}</p>
            </div>
            <div class="flex items-center gap-2.5 text-xs">
                <a href="{{ route('student.tickets') }}" class="rdh-btn-outline bg-[#FFFDF9]">
                    {{ __('Support Desk') }}
                </a>
                <a href="{{ route('courses.index') }}" class="rdh-btn-gold">
                    {{ __('Browse Catalogue') }}
                </a>
            </div>
        </div>

        <div class="grid lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 space-y-6">
                @if($primaryEnr)
                    <div class="bg-[#2B2118] text-[#F3E8D4] border border-[#A8844A]/40 p-7 space-y-5 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="uppercase tracking-[0.2em] text-[#DCC38B] font-medium text-[11px]">{{ __('Continue Learning') }}</span>
                            <span class="text-[#CDBB9C]">
                                {{ $primaryEnr->expires_at ? __('Access until') . ' ' . $primaryEnr->expires_at->format('d M Y') : __('Lifetime access') }}
                            </span>
                        </div>
                        <div>
                            <div class="text-xs text-[#CDBB9C]">{{ $primaryEnr->course->courseType?->name }}</div>
                            <h2 class="font-serif text-2xl sm:text-3xl font-medium text-[#FBF7F0] mt-1">{{ $primaryEnr->course->title }}</h2>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="flex-1 h-1.5 bg-[#3A2D21] rounded-full overflow-hidden">
                                <div class="h-full bg-[#DCC38B] rounded-full" style="width: {{ $primaryPct }}%"></div>
                            </div>
                            <span class="text-xs font-medium text-[#DCC38B]">{{ $primaryPct }}%</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                            <a href="{{ route('learn.player', $primaryEnr->course->slug) }}" class="rdh-btn-gold">
                                {{ $primaryPct > 0 ? __('Resume Course') : __('Start Course') }} &rarr;
                            </a>
                            @if($activeEnrollments->count() > 1)
                                <a href="{{ route('student.courses') }}" class="text-xs text-[#DCC38B] hover:underline">
                                    {{ __('View all') }} {{ $activeEnrollments->count() }} {{ __('active courses') }} &rarr;
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-7 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ __('No active courses yet') }}</h2>
                            <p class="text-xs text-[#7B6B58] mt-1">{{ __('Explore our Online, Offline, and Recorded beautification courses.') }}</p>
                        </div>
                        <a href="{{ route('courses.index') }}" class="rdh-btn-gold">
                            {{ __('Browse Catalogue') }} &rarr;
                        </a>
                    </div>
                @endif

                @if($nextBatch)
                    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-5 flex flex-wrap items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-12 h-12 bg-[#F0E5D1] border border-[#A8844A]/40 flex flex-col items-center justify-center flex-shrink-0">
                                <span class="font-serif text-base font-medium text-[#2B2118] leading-none">{{ $nextBatch->start_date?->format('d') ?? '13' }}</span>
                                <span class="text-[10px] uppercase text-[#A8844A] mt-0.5">{{ $nextBatch->start_date?->format('M') ?? 'DEC' }}</span>
                            </div>
                            <div>
                                <div class="text-[10px] uppercase tracking-[0.16em] text-[#A8844A] font-medium">{{ __('Next Live Class') }}</div>
                                <div class="font-medium text-sm text-[#2B2118]">{{ $nextBatch->name }}</div>
                                <div class="text-xs text-[#7B6B58]">{{ $nextBatch->venue }}</div>
                            </div>
                        </div>
                    </div>
                @endif

                @include('student.partials.upgrade-alert')
            </div>

            <div class="lg:col-span-4 space-y-5">
                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 space-y-4">
                    <h2 class="font-serif text-xl font-medium text-[#2B2118]">{{ __('Your Progress') }}</h2>
                    <div class="flex items-center gap-3">
                        <div class="flex-1 h-1.5 bg-[#F0E5D1] rounded-full overflow-hidden">
                            <div class="h-full bg-[#A8844A] rounded-full" style="width: {{ $avgProgress }}%"></div>
                        </div>
                        <span class="text-xs font-medium text-[#2B2118]">{{ $avgProgress }}%</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="bg-[#FBF7F0] border border-[#E3D2B4] p-3.5">
                            <div class="font-serif text-2xl font-medium text-[#2B2118]">{{ $activeEnrollments->count() }}</div>
                            <div class="text-[#7B6B58] mt-0.5">{{ __('Active course') }}</div>
                        </div>
                        <div class="bg-[#FBF7F0] border border-[#E3D2B4] p-3.5">
                            <div class="font-serif text-2xl font-medium text-[#2B2118]">{{ $completedLessonsCount }}</div>
                            <div class="text-[#7B6B58] mt-0.5">{{ __('Lessons done') }}</div>
                        </div>
                        <div class="bg-[#FBF7F0] border border-[#E3D2B4] p-3.5">
                            <div class="font-serif text-2xl font-medium text-[#2B2118]">{{ $certificatesCount }}</div>
                            <div class="text-[#7B6B58] mt-0.5">{{ __('Certificates') }}</div>
                        </div>
                        <div class="bg-[#FBF7F0] border border-[#E3D2B4] p-3.5">
                            <div class="font-serif text-2xl font-medium text-[#2B2118]">{{ $recentOrders->count() }}</div>
                            <div class="text-[#7B6B58] mt-0.5">{{ __('Orders') }}</div>
                        </div>
                    </div>
                </div>

                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 space-y-3">
                    <h2 class="font-serif text-xl font-medium text-[#2B2118]">{{ __('Finish Setting Up') }}</h2>
                    @if(!$user->email_verified_at)
                        <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#E3D2B4] text-xs">
                            <div>
                                <div class="font-medium text-[#2B2118]">{{ __('Verify your email') }}</div>
                                <div class="text-[#7B6B58]">{{ __('Needed for certificates') }}</div>
                            </div>
                            <form method="POST" action="{{ route('student.profile.verify') }}">
                                @csrf <input type="hidden" name="type" value="email">
                                <button class="px-3 py-1.5 border border-[#A8844A] text-[#A8844A] font-medium hover:bg-[#A8844A] hover:text-white transition cursor-pointer">{{ __('Verify') }}</button>
                            </form>
                        </div>
                    @endif
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <div>
                            <div class="font-medium text-[#2B2118]">{{ __('Devices') }}: {{ __(':active of :max in use', ['active' => $activeDevicesCount, 'max' => $user->max_concurrent_sessions]) }}</div>
                            <div class="text-[#7B6B58]">{{ $latestDevice?->device_name ?? __('Active browser session') }}</div>
                        </div>
                        <a href="{{ route('student.sessions') }}" class="px-3 py-1.5 border border-[#E3D2B4] text-[#2B2118] font-medium hover:border-[#A8844A] transition">{{ __('Manage') }}</a>
                    </div>
                </div>

                <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-6 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-serif text-xl font-medium text-[#2B2118]">{{ __('Recent Orders') }}</h2>
                        <a href="{{ route('student.orders') }}" class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#A8844A] hover:underline">{{ __('View all') }}</a>
                    </div>
                    <div class="divide-y divide-[#E3D2B4] text-xs">
                        @forelse($recentOrders->take(3) as $order)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="font-mono font-medium text-[#2B2118] truncate">{{ $order->order_number }}</div>
                                    <div class="text-[#7B6B58] truncate">{{ $order->items->pluck('title')->join(', ') }}</div>
                                </div>
                                <div class="text-right flex-shrink-0">
                                    <div class="font-medium text-[#2B2118]">{{ $currency }}{{ number_format($order->total_amount) }}</div>
                                    <div class="text-[10px] font-medium {{ $order->status === 'paid' ? 'text-emerald-700' : ($order->status === 'pending' ? 'text-[#A8844A]' : 'text-rose-700') }}">
                                        {{ __(ucfirst($order->status)) }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-[#7B6B58] py-2">{{ __('No orders yet.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
