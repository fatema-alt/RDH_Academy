@extends('layouts.admin')

@section('title', 'Admin Dashboard')
@section('breadcrumb', 'Overview')
@section('heading', 'Dashboard')

@section('content')
@php
    $currency = \App\Models\Setting::getValue('currency_symbol', '৳');
    $currentRange = $range ?? '7d';
    $rangeLabel = match ($currentRange) {
        '30d' => 'Last 30 Days',
        '90d' => 'Last 90 Days',
        default => 'Last 7 Days',
    };
    $hasTrendData = collect($trendRevenue)->sum() > 0 || collect($trendEnrollments)->sum() > 0 || collect($trendActivity)->sum() > 0;
    $hasCategoryData = collect($categoryChart)->sum('count') > 0;
    $totalOrdersForBar = max(1, (int) ($stats['orders'] ?? 0));
    $paidPct = min(100, (int) round((($orderStatusCounts['paid'] ?? 0) / $totalOrdersForBar) * 100));
@endphp

<div class="space-y-5">
    {{-- Admin Subbar (.admin-subbar) --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-[22px] font-bold text-[#33291F] leading-tight">Dashboard</h1>
            <p class="text-[13px] text-[#82776A]">Welcome back, {{ auth()->user()->name }}. Here is your academy snapshot.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-full border border-[#EAE2D5] bg-white px-3 py-1 text-[12px] font-semibold text-[#33291F]">
                {{ number_format($stats['active_courses']) }} Courses
            </span>
            <span class="inline-flex items-center rounded-full border border-[#EAE2D5] bg-white px-3 py-1 text-[12px] font-semibold text-[#33291F]">
                {{ number_format($stats['students']) }} Students
            </span>

            <div class="inline-flex items-center rounded-full border border-[#EAE2D5] bg-white p-0.5 text-[12px] font-semibold">
                @foreach(['7d' => '7D', '30d' => '30D', '90d' => '90D'] as $key => $label)
                    <a href="{{ route('admin.dashboard', ['range' => $key]) }}"
                       class="rounded-full px-3 py-1 transition {{ $currentRange === $key ? 'bg-[#33291F] text-[#F7F3EA]' : 'text-[#82776A] hover:text-[#33291F]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Glass Hero Banner (.glass-hero in RDH Ivory & Champagne Gold) --}}
    <section
        style="background: linear-gradient(135deg, #FFFFFF 0%, #F7F3EA 58%, #EFE5D3 100%);"
        class="rounded-[18px] border border-white/95 px-6 py-5 sm:px-7 sm:py-6 shadow-[0_10px_32px_rgba(51,41,31,0.06)]">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div class="space-y-1 max-w-2xl">
                <div class="inline-flex items-center gap-2 text-[11px] font-bold uppercase tracking-[0.8px] text-[#B89658]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#B89658]"></span>
                    <span>RDH Academy Control Center</span>
                </div>
                <h2 class="text-[22px] sm:text-[24px] font-extrabold text-[#33291F] leading-snug">
                    Executive Overview &amp; Operations
                </h2>
                <p class="text-[13px] text-[#82776A] leading-relaxed">
                    Monitor verified revenue, student enrollments, pending verifications, and daily academy workflows in real time.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-[12.5px]">
                @if(auth()->user()->hasAnyPermission(['courses.manage', 'courses.create']))
                    <a href="{{ route('admin.courses.create') }}"
                       class="inline-flex items-center rounded-full bg-[#33291F] px-4 py-2 font-semibold text-[#F7F3EA] hover:bg-[#46392C] transition whitespace-nowrap">
                        + New Course
                    </a>
                    <a href="{{ route('admin.media.index') }}"
                       class="inline-flex items-center rounded-full border border-[#EAE2D5] bg-white px-4 py-2 font-semibold text-[#33291F] hover:border-[#B89658] transition whitespace-nowrap">
                        Media Library
                    </a>
                @endif
                @if(auth()->user()->hasPermission('content.manage'))
                    <a href="{{ route('admin.landing-builder') }}"
                       class="inline-flex items-center rounded-full border border-[#EAE2D5] bg-white px-4 py-2 font-semibold text-[#33291F] hover:border-[#B89658] transition whitespace-nowrap">
                        Landing Builder
                    </a>
                @endif
                @if(auth()->user()->hasAnyPermission(['reports.view', 'reports.export']))
                    <a href="{{ route('admin.reports.export') }}"
                       class="inline-flex items-center rounded-full border border-[#B89658]/50 bg-[#F7F3EA] px-4 py-2 font-semibold text-[#8C6D36] hover:bg-[#EFE5D3] transition whitespace-nowrap">
                        Export CSV
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Two Rows of 4-Column Bento KPI Cards (.bento-grid-4) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3.5">
        <x-admin.kpi-card
            label="Total Revenue"
            :value="$currency . number_format($stats['revenue'])"
            :subtext="'All-time verified sales (' . number_format($stats['orders']) . ' orders)'"
            tone="gold"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-slot:icon>
        </x-admin.kpi-card>

        <x-admin.kpi-card
            label="This Month Revenue"
            :value="$currency . number_format($stats['month_revenue'])"
            :subtext="'Refunds processed: ' . $currency . number_format($stats['refunds_total'])"
            tone="gold"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v18h18M7 14l4-4 4 4 5-5"/>
                </svg>
            </x-slot:icon>
        </x-admin.kpi-card>

        <x-admin.kpi-card
            label="Enrollments"
            :value="number_format($stats['enrollments'])"
            :subtext="$stats['completed_courses'] . ' courses completed'"
            tone="success"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                </svg>
            </x-slot:icon>
        </x-admin.kpi-card>

        <x-admin.kpi-card
            label="Students"
            :value="number_format($stats['students'])"
            :subtext="'+' . $stats['new_students_week'] . ' joined in last 7 days'"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </x-slot:icon>
        </x-admin.kpi-card>

        <x-admin.kpi-card
            label="Active Courses"
            :value="number_format($stats['active_courses'])"
            :subtext="'Published curriculum catalog'"
            :href="route('admin.courses.index')"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </x-slot:icon>
        </x-admin.kpi-card>

        <x-admin.kpi-card
            label="Pending Payments"
            :value="number_format($stats['pending_payments'])"
            :subtext="'Awaiting MFS verification or EPS sync'"
            :href="route('admin.orders.index')"
            :tone="$stats['pending_payments'] > 0 ? 'gold' : 'default'"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-slot:icon>
        </x-admin.kpi-card>

        <x-admin.kpi-card
            label="Open Tickets"
            :value="number_format($stats['open_tickets'])"
            :subtext="'Active student support requests'"
            :href="route('admin.tickets.index')"
            :tone="$stats['open_tickets'] > 0 ? 'rose' : 'default'"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
            </x-slot:icon>
        </x-admin.kpi-card>

        <x-admin.kpi-card
            label="New Enquiries"
            :value="number_format($stats['new_enquiries'])"
            :subtext="$followUpsDueCount . ' CRM follow-ups due today'"
            :href="route('admin.crm.index')"
        >
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            </x-slot:icon>
        </x-admin.kpi-card>
    </div>

    {{-- Middle Row (1.4fr 1fr): Work To Do Now & Order Settlement Progress --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <x-admin.card class="lg:col-span-7" title="Work to do now" subtitle="Priority operational queues requiring staff attention">
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <a href="{{ route('admin.orders.index') }}" class="rounded-[10px] border border-[#EAE2D5] bg-[#F7F3EA]/65 p-2.5 hover:border-[#B89658] transition">
                    <div class="text-[11px] font-semibold text-[#82776A]">Pending Payments</div>
                    <div class="text-[20px] font-extrabold tabular-nums text-[#8C6D36] mt-1">{{ $stats['pending_payments'] }}</div>
                </a>
                <a href="{{ route('admin.tickets.index') }}" class="rounded-[10px] border border-[#EAE2D5] bg-[#F7F3EA]/65 p-2.5 hover:border-[#B89658] transition">
                    <div class="text-[11px] font-semibold text-[#82776A]">Open Tickets</div>
                    <div class="text-[20px] font-extrabold tabular-nums {{ $stats['open_tickets'] > 0 ? 'text-[#A86B64]' : 'text-[#33291F]' }} mt-1">{{ $stats['open_tickets'] }}</div>
                </a>
                <a href="{{ route('admin.crm.index') }}" class="rounded-[10px] border border-[#EAE2D5] bg-[#F7F3EA]/65 p-2.5 hover:border-[#B89658] transition">
                    <div class="text-[11px] font-semibold text-[#82776A]">Follow-ups Due</div>
                    <div class="text-[20px] font-extrabold tabular-nums text-[#33291F] mt-1">{{ $followUpsDueCount }}</div>
                </a>
                <a href="{{ route('admin.batches.index') }}" class="rounded-[10px] border border-[#EAE2D5] bg-[#F7F3EA]/65 p-2.5 hover:border-[#B89658] transition">
                    <div class="text-[11px] font-semibold text-[#82776A]">Upcoming Classes</div>
                    <div class="text-[20px] font-extrabold tabular-nums text-[#33291F] mt-1">{{ $upcomingClasses->count() }}</div>
                </a>
            </div>
        </x-admin.card>

        <x-admin.card class="lg:col-span-5" title="Order Settlement &amp; System Health" subtitle="Paid conversion rate and live environment status">
            <div class="space-y-3">
                <div>
                    <div class="flex items-center justify-between text-[12px] font-semibold mb-1.5">
                        <span class="text-[#82776A]">Paid Orders Ratio</span>
                        <span class="text-[#33291F] tabular-nums">{{ $paidPct }}% ({{ $orderStatusCounts['paid'] }} / {{ $stats['orders'] }})</span>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-[#F7F3EA] overflow-hidden border border-[#EAE2D5]">
                        <div class="h-full rounded-full bg-[#B89658]" style="width: {{ $paidPct }}%;"></div>
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-2 pt-1 text-[11px]">
                    <div class="rounded-xl bg-[#F7F3EA]/65 border border-[#EAE2D5] px-2.5 py-2">
                        <div class="text-[#82776A]">Queue</div>
                        <div class="font-bold text-[#33291F]">{{ ucfirst($systemHealth['queue_driver']) }}</div>
                    </div>
                    <div class="rounded-xl bg-[#F7F3EA]/65 border border-[#EAE2D5] px-2.5 py-2">
                        <div class="text-[#82776A]">Failed Jobs</div>
                        <div class="font-bold {{ $systemHealth['failed_jobs'] > 0 ? 'text-[#A86B64]' : 'text-[#2F6849]' }}">{{ $systemHealth['failed_jobs'] }}</div>
                    </div>
                    <div class="rounded-xl bg-[#F7F3EA]/65 border border-[#EAE2D5] px-2.5 py-2">
                        <div class="text-[#82776A]">EPS</div>
                        <div class="font-bold text-[#33291F]">{{ $systemHealth['eps_enabled'] ? ucfirst($systemHealth['eps_mode']) : 'Disabled' }}</div>
                    </div>
                </div>
            </div>
        </x-admin.card>
    </div>

    {{-- Analytics Row --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <x-admin.card
            class="lg:col-span-7"
            title="Performance Trends"
            :subtitle="$rangeLabel . ' — Verified sales, enrollments, and student playback activity'"
        >
            <x-slot:actions>
                <div class="inline-flex rounded-full border border-[#EAE2D5] bg-[#F7F3EA] p-0.5 text-[11.5px] font-semibold" role="tablist">
                    <button type="button" data-chart-metric="revenue" onclick="switchTrendMetric('revenue')"
                            class="trend-tab rounded-full px-3 py-1 transition bg-white text-[#33291F] shadow-2xs cursor-pointer">
                        Revenue
                    </button>
                    <button type="button" data-chart-metric="enrollments" onclick="switchTrendMetric('enrollments')"
                            class="trend-tab rounded-full px-3 py-1 transition text-[#82776A] hover:text-[#33291F] cursor-pointer">
                        Enrollments
                    </button>
                    <button type="button" data-chart-metric="activity" onclick="switchTrendMetric('activity')"
                            class="trend-tab rounded-full px-3 py-1 transition text-[#82776A] hover:text-[#33291F] cursor-pointer">
                        Activity
                    </button>
                </div>
            </x-slot:actions>

            @if($hasTrendData)
                <div class="h-64">
                    <canvas id="rdhTrendChart"></canvas>
                </div>
            @else
                <div class="h-64 flex flex-col items-center justify-center text-center border border-dashed border-[#EAE2D5] rounded-xl bg-[#F7F3EA]/40 px-4">
                    <p class="text-[13px] font-semibold text-[#33291F]">No recorded activity for {{ strtolower($rangeLabel) }}</p>
                    <p class="text-[12px] text-[#82776A] mt-1">Verified orders, enrollments, and playback logs will appear here automatically.</p>
                </div>
            @endif
        </x-admin.card>

        <x-admin.card
            class="lg:col-span-5 flex flex-col justify-between"
            title="Enrollments &amp; Payment Summary"
            subtitle="Category distribution and order settlement status"
        >
            @if($hasCategoryData)
                <div class="h-48 flex items-center justify-center">
                    <canvas id="rdhCategoryChart"></canvas>
                </div>
            @else
                <div class="h-48 flex items-center justify-center text-center border border-dashed border-[#EAE2D5] rounded-xl bg-[#F7F3EA]/40 px-4">
                    <p class="text-[12px] text-[#82776A]">No category enrollment data available yet.</p>
                </div>
            @endif

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-4 mt-4 border-t border-[#EAE2D5] text-center">
                <div class="rounded-xl bg-[#EEF6F1] border border-[#CFE5D8] p-2.5">
                    <div class="text-[15px] font-extrabold tabular-nums text-[#2F6849]">{{ $orderStatusCounts['paid'] }}</div>
                    <div class="text-[11px] font-semibold text-[#2F6849]/80">Paid</div>
                </div>
                <div class="rounded-xl bg-[#FBF5E8] border border-[#E6D4AE] p-2.5">
                    <div class="text-[15px] font-extrabold tabular-nums text-[#8C6D36]">{{ $orderStatusCounts['pending'] }}</div>
                    <div class="text-[11px] font-semibold text-[#8C6D36]/80">Pending</div>
                </div>
                <div class="rounded-xl bg-[#FAF0EE] border border-[#E5C5C1] p-2.5">
                    <div class="text-[15px] font-extrabold tabular-nums text-[#A86B64]">{{ $orderStatusCounts['failed'] }}</div>
                    <div class="text-[11px] font-semibold text-[#A86B64]/80">Failed</div>
                </div>
                <div class="rounded-xl bg-[#F7F3EA] border border-[#EAE2D5] p-2.5">
                    <div class="text-[15px] font-extrabold tabular-nums text-[#33291F]">{{ $orderStatusCounts['refunded'] }}</div>
                    <div class="text-[11px] font-semibold text-[#82776A]">Refunded</div>
                </div>
            </div>
        </x-admin.card>
    </div>

    {{-- Bottom 3-Column Bento Grid (.bento-grid-3): Recent Orders, Recent Enrollments, Top Courses & Activity --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <x-admin.card title="Recent Orders">
            <x-slot:actions>
                <a href="{{ route('admin.orders.index') }}" class="text-[12px] font-semibold text-[#B89658] hover:underline">All orders &rarr;</a>
            </x-slot:actions>
            <div class="divide-y divide-[#EAE2D5]/70 text-[13px]">
                @forelse($recentOrders as $order)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.orders.show', $order) }}" class="font-mono text-[12px] font-bold text-[#33291F] hover:text-[#B89658] truncate block">
                                {{ $order->order_number }}
                            </a>
                            <div class="text-[12px] text-[#82776A] truncate">{{ $order->student_name }}</div>
                        </div>
                        <div class="text-right flex-shrink-0 space-y-1">
                            <div class="font-bold text-[12.5px] tabular-nums text-[#33291F]">{{ $currency }}{{ number_format($order->total_amount) }}</div>
                            <x-admin.status-badge :status="$order->status" />
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-center text-[12px] text-[#82776A]">No orders yet.</p>
                @endforelse
            </div>
        </x-admin.card>

        <x-admin.card title="Recent Enrollments">
            <x-slot:actions>
                <a href="{{ route('admin.students.index') }}" class="text-[12px] font-semibold text-[#B89658] hover:underline">Students &rarr;</a>
            </x-slot:actions>
            <div class="divide-y divide-[#EAE2D5]/70 text-[13px]">
                @forelse($recentEnrollments as $enrollment)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-semibold text-[12.5px] text-[#33291F] truncate">{{ $enrollment->user?->name ?? 'Student' }}</div>
                            <div class="text-[12px] text-[#82776A] truncate">{{ $enrollment->course?->title ?? 'Course' }}</div>
                        </div>
                        <x-admin.status-badge :status="$enrollment->status" />
                    </div>
                @empty
                    <p class="py-4 text-center text-[12px] text-[#82776A]">No enrollments yet.</p>
                @endforelse
            </div>
        </x-admin.card>

        <x-admin.card title="Top Courses &amp; Audit Activity">
            <x-slot:actions>
                <a href="{{ route('admin.courses.index') }}" class="text-[12px] font-semibold text-[#B89658] hover:underline">Courses &rarr;</a>
            </x-slot:actions>
            <div class="space-y-4 text-[12.5px]">
                <div class="divide-y divide-[#EAE2D5]/70">
                    @forelse($topCourses as $tc)
                        <div class="py-2 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-semibold text-[#33291F] truncate">{{ $tc->title }}</div>
                                <div class="text-[11px] text-[#82776A] truncate">{{ $tc->category?->name }}</div>
                            </div>
                            <span class="rounded-full bg-[#F7F3EA] border border-[#EAE2D5] px-2.5 py-0.5 text-[11px] font-semibold text-[#33291F] flex-shrink-0">
                                {{ $tc->enrollments_count }} enr.
                            </span>
                        </div>
                    @empty
                        <p class="py-2 text-[#82776A]">No published courses yet.</p>
                    @endforelse
                </div>

                <div class="pt-3 border-t border-[#EAE2D5]">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-bold text-[#33291F]">Recent Audit Events</span>
                        <a href="{{ route('admin.logs') }}" class="text-[11px] font-semibold text-[#B89658] hover:underline">View all</a>
                    </div>
                    <div class="space-y-2">
                        @forelse($recentLogs->take(4) as $log)
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-medium text-[#33291F] truncate">{{ $log->action }}</span>
                                <span class="text-[#82776A] flex-shrink-0">{{ $log->created_at->diffForHumans(short: true) }}</span>
                            </div>
                        @empty
                            <p class="text-[11px] text-[#82776A]">No audit events yet.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-admin.card>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const rdhTrendDatasets = {
    revenue: {
        label: 'Verified Revenue ({{ $currency }})',
        data: @json($trendRevenue),
        borderColor: '#B89658',
        backgroundColor: 'rgba(184, 150, 88, 0.16)',
        type: 'line'
    },
    enrollments: {
        label: 'New Enrollments',
        data: @json($trendEnrollments),
        borderColor: '#33291F',
        backgroundColor: 'rgba(51, 41, 31, 0.82)',
        type: 'bar'
    },
    activity: {
        label: 'Student Playback Sessions',
        data: @json($trendActivity),
        borderColor: '#A86B64',
        backgroundColor: 'rgba(168, 107, 100, 0.18)',
        type: 'line'
    }
};

let rdhTrendChartInstance = null;

function switchTrendMetric(metric) {
    if (!rdhTrendChartInstance || !rdhTrendDatasets[metric]) return;
    const cfg = rdhTrendDatasets[metric];
    rdhTrendChartInstance.config.type = cfg.type;
    rdhTrendChartInstance.data.datasets[0] = {
        label: cfg.label,
        data: cfg.data,
        borderColor: cfg.borderColor,
        backgroundColor: cfg.backgroundColor,
        borderWidth: 2,
        borderRadius: cfg.type === 'bar' ? 6 : 0,
        fill: cfg.type === 'line',
        tension: 0.25,
        pointRadius: 3,
        pointHoverRadius: 5,
    };
    rdhTrendChartInstance.update();

    document.querySelectorAll('.trend-tab').forEach((btn) => {
        const active = btn.dataset.chartMetric === metric;
        btn.classList.toggle('bg-white', active);
        btn.classList.toggle('text-[#33291F]', active);
        btn.classList.toggle('shadow-2xs', active);
        btn.classList.toggle('text-[#82776A]', !active);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const trendCtx = document.getElementById('rdhTrendChart');
    if (trendCtx) {
        const initial = rdhTrendDatasets.revenue;
        rdhTrendChartInstance = new Chart(trendCtx, {
            type: initial.type,
            data: {
                labels: @json($trendLabels),
                datasets: [{
                    label: initial.label,
                    data: initial.data,
                    borderColor: initial.borderColor,
                    backgroundColor: initial.backgroundColor,
                    borderWidth: 2,
                    fill: true,
                    tension: 0.25,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#33291F',
                        titleColor: '#F7F3EA',
                        bodyColor: '#EAE2D5',
                        borderColor: '#B89658',
                        borderWidth: 1,
                        padding: 10,
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#82776A', font: { size: 11, family: 'Poppins' } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#EAE2D5' },
                        ticks: { color: '#82776A', font: { size: 11, family: 'Poppins' } }
                    }
                }
            }
        });
    }

    const catCtx = document.getElementById('rdhCategoryChart');
    if (catCtx) {
        const catData = @json($categoryChart);
        new Chart(catCtx, {
            type: 'doughnut',
            data: {
                labels: catData.map(c => c.name),
                datasets: [{
                    data: catData.map(c => c.count),
                    backgroundColor: ['#B89658', '#33291F', '#A86B64', '#82776A', '#5B8A72'],
                    borderColor: '#FFFFFF',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { color: '#33291F', boxWidth: 10, padding: 14, font: { size: 11, family: 'Poppins' } }
                    },
                    tooltip: {
                        backgroundColor: '#33291F',
                        titleColor: '#F7F3EA',
                        bodyColor: '#EAE2D5',
                    }
                }
            }
        });
    }
});
</script>
@endsection
