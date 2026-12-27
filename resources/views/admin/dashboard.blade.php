@extends('layouts.admin')

@section('title', 'Admin Dashboard')
@section('heading', 'Executive Overview')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6">
    {{-- Quick Actions Bar --}}
    <div class="bg-stone-950 text-white rounded-2xl border border-amber-500/25 px-6 py-4 flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="text-xs uppercase tracking-widest text-amber-400 font-semibold">RDH Academy Control Center</div>
            <div class="text-sm text-stone-300 mt-0.5">Real-time overview of revenue, enrollments, pending verifications, and student activity.</div>
        </div>
        <div class="flex flex-wrap gap-2 text-xs">
            @if(auth()->user()->hasPermission('courses.manage'))
                <a href="{{ route('admin.courses.create') }}" class="px-3.5 py-2 rounded-xl bg-amber-500 text-stone-950 font-bold hover:bg-amber-400">+ New Course</a>
                <a href="{{ route('admin.media.index') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 font-medium">Media Library</a>
            @endif
            @if(auth()->user()->hasPermission('content.manage'))
                <a href="{{ route('admin.landing-builder') }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 font-medium">Landing Builder</a>
            @endif
            @if(auth()->user()->hasPermission('reports.view'))
                <a href="{{ route('admin.reports.export') }}" class="px-3.5 py-2 rounded-xl border border-amber-500/40 text-amber-300 hover:bg-white/10 font-medium">Export CSV</a>
            @endif
        </div>
    </div>

    {{-- Top KPI Grid --}}
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Total Revenue</div>
            <div class="text-2xl font-bold text-amber-700">{{ $currency }}{{ number_format($stats['revenue']) }}</div>
            <div class="text-[11px] text-stone-400">This month: {{ $currency }}{{ number_format($stats['month_revenue']) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Enrollments</div>
            <div class="text-2xl font-bold text-stone-900">{{ $stats['enrollments'] }}</div>
            <div class="text-[11px] text-emerald-700 font-medium">{{ $stats['completed_courses'] }} completed</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Students</div>
            <div class="text-2xl font-bold text-stone-900">{{ $stats['students'] }}</div>
            <div class="text-[11px] text-stone-400">+{{ $stats['new_students_week'] }} last 7 days</div>
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4 space-y-1">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Active Courses</div>
            <div class="text-2xl font-bold text-stone-900">{{ $stats['active_courses'] }}</div>
            <div class="text-[11px] text-stone-400">{{ $stats['orders'] }} total orders</div>
        </div>
        <a href="{{ route('admin.orders.index') }}" class="bg-white rounded-2xl border {{ $stats['pending_payments'] > 0 ? 'border-amber-400 bg-amber-50/40' : 'border-stone-200' }} p-4 space-y-1 hover:shadow-sm transition block">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Pending Payments</div>
            <div class="text-2xl font-bold {{ $stats['pending_payments'] > 0 ? 'text-amber-700' : 'text-stone-900' }}">{{ $stats['pending_payments'] }}</div>
            <div class="text-[11px] text-stone-500">Refunds: {{ $currency }}{{ number_format($stats['refunds_total']) }}</div>
        </a>
        <a href="{{ route('admin.tickets.index') }}" class="bg-white rounded-2xl border {{ $stats['open_tickets'] > 0 ? 'border-rose-300 bg-rose-50/30' : 'border-stone-200' }} p-4 space-y-1 hover:shadow-sm transition block">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-stone-500">Open Tickets</div>
            <div class="text-2xl font-bold {{ $stats['open_tickets'] > 0 ? 'text-rose-700' : 'text-stone-900' }}">{{ $stats['open_tickets'] }}</div>
            <div class="text-[11px] text-stone-500">{{ $stats['new_enquiries'] }} new enquiries</div>
        </a>
    </div>

    {{-- Charts Row --}}
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 bg-white rounded-2xl border border-stone-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="font-semibold text-sm text-stone-900">7-Day Revenue &amp; Enrollments</h2>
                    <p class="text-xs text-stone-500">Daily verified sales ({{ $currency }}) vs new enrollments</p>
                </div>
            </div>
            <div class="h-64">
                <canvas id="rdhTrendChart"></canvas>
            </div>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-stone-200 p-5 flex flex-col justify-between">
            <div>
                <h2 class="font-semibold text-sm text-stone-900">Enrollments by Category</h2>
                <p class="text-xs text-stone-500 mb-3">Distribution across Online, Offline &amp; Recorded</p>
            </div>
            <div class="h-48 flex items-center justify-center">
                <canvas id="rdhCategoryChart"></canvas>
            </div>
            <div class="grid grid-cols-4 gap-2 pt-4 border-t border-stone-100 text-center text-xs">
                <div class="p-2 rounded-lg bg-emerald-50 text-emerald-800"><div class="font-bold">{{ $orderStatusCounts['paid'] }}</div><div class="text-[10px]">Paid</div></div>
                <div class="p-2 rounded-lg bg-amber-50 text-amber-800"><div class="font-bold">{{ $orderStatusCounts['pending'] }}</div><div class="text-[10px]">Pending</div></div>
                <div class="p-2 rounded-lg bg-rose-50 text-rose-800"><div class="font-bold">{{ $orderStatusCounts['failed'] }}</div><div class="text-[10px]">Failed</div></div>
                <div class="p-2 rounded-lg bg-stone-100 text-stone-700"><div class="font-bold">{{ $orderStatusCounts['refunded'] }}</div><div class="text-[10px]">Refunded</div></div>
            </div>
        </div>
    </div>

    {{-- Operations & Activity Grid --}}
    <div class="grid lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 bg-white rounded-2xl border border-stone-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-semibold text-sm">Recent Orders</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-amber-700 hover:underline">All orders &rarr;</a>
            </div>
            <div class="divide-y divide-stone-100 text-sm">
                @forelse($recentOrders as $order)
                    <div class="py-2.5 flex justify-between items-center gap-2">
                        <div class="min-w-0">
                            <div class="font-mono text-xs font-bold truncate">{{ $order->order_number }}</div>
                            <div class="text-xs text-stone-500 truncate">{{ $order->student_name }}</div>
                        </div>
                        <div class="text-right flex-shrink-0">
                            <div class="font-semibold text-xs">{{ $currency }}{{ number_format($order->total_amount) }}</div>
                            <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $order->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : ($order->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-stone-100 text-stone-600') }}">
                                {{ ucfirst($order->status) }}
                            </span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-stone-500 py-4">No orders yet.</p>
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-4 bg-white rounded-2xl border border-stone-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-semibold text-sm">Top Courses</h2>
                <a href="{{ route('admin.courses.index') }}" class="text-xs font-semibold text-amber-700 hover:underline">Manage &rarr;</a>
            </div>
            <div class="divide-y divide-stone-100 text-xs">
                @foreach($topCourses as $tc)
                    <div class="py-2.5 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="font-semibold text-stone-900 truncate">{{ $tc->title }}</div>
                            <div class="text-[11px] text-stone-400">{{ $tc->category?->name }}</div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-stone-100 font-semibold text-stone-800 flex-shrink-0">
                            {{ $tc->enrollments_count }} enr.
                        </span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="lg:col-span-3 bg-white rounded-2xl border border-stone-200 p-5">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-semibold text-sm">Audit Activity</h2>
                <a href="{{ route('admin.logs') }}" class="text-xs font-semibold text-amber-700 hover:underline">Logs &rarr;</a>
            </div>
            <div class="divide-y divide-stone-100 text-xs">
                @forelse($recentLogs as $log)
                    <div class="py-2">
                        <div class="font-semibold text-stone-800 truncate">{{ $log->action }}</div>
                        <div class="text-[11px] text-stone-400 flex justify-between">
                            <span class="truncate">{{ $log->user?->email ?? 'System' }}</span>
                            <span class="flex-shrink-0 ml-1">{{ $log->created_at->diffForHumans(short: true) }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-stone-500 py-4">No audit events yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    const trendCtx = document.getElementById('rdhTrendChart');
    if (trendCtx) {
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: @json($trendLabels),
                datasets: [
                    {
                        label: 'Revenue ({{ $currency }})',
                        data: @json($trendRevenue),
                        borderColor: '#d97706',
                        backgroundColor: 'rgba(245, 158, 11, 0.14)',
                        fill: true,
                        tension: 0.35,
                        yAxisID: 'y',
                    },
                    {
                        label: 'Enrollments',
                        data: @json($trendEnrollments),
                        borderColor: '#0c0a09',
                        backgroundColor: 'rgba(12, 10, 9, 0.08)',
                        borderDash: [4, 4],
                        tension: 0.35,
                        yAxisID: 'y1',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: { type: 'linear', position: 'left', beginAtZero: true },
                    y1: { type: 'linear', position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, ticks: { stepSize: 1 } }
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
                    backgroundColor: ['#f59e0b', '#0c0a09', '#78716c', '#d97706'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
</script>
@endsection
