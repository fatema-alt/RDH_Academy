@extends('layouts.admin')
@section('title', 'Financial Reports')
@section('heading', 'Financial Summary & Revenue Breakdown')

@section('content')
@php($currency = \App\Models\Setting::getValue('currency_symbol', '৳'))

<div class="space-y-6 text-xs">
    <div class="bg-white rounded-2xl border border-stone-200 p-4 flex flex-wrap items-center justify-between gap-2">
        <form method="GET" action="{{ route('admin.finance.reports') }}" class="flex flex-wrap items-center gap-2">
            <input type="date" name="from" value="{{ $from }}" class="rounded-xl border px-3 py-2">
            <input type="date" name="to" value="{{ $to }}" class="rounded-xl border px-3 py-2">
            <button class="px-4 py-2 rounded-xl bg-amber-600 text-white font-semibold cursor-pointer">Apply Range</button>
        </form>
        @if(auth()->user()->hasAnyPermission('reports.export|reports.view'))
            <a href="{{ route('admin.reports.export') }}" class="px-4 py-2 rounded-xl bg-stone-950 text-amber-300 font-semibold">Export Sales CSV</a>
        @endif
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-stone-200 p-4"><div class="text-[11px] uppercase text-stone-500">Gross Sales</div><div class="text-xl font-bold">{{ $currency }}{{ number_format($grossSales) }}</div></div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4"><div class="text-[11px] uppercase text-stone-500">Discounts</div><div class="text-xl font-bold text-amber-700">-{{ $currency }}{{ number_format($discounts) }}</div></div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4"><div class="text-[11px] uppercase text-stone-500">Net Collections</div><div class="text-xl font-bold text-emerald-700">{{ $currency }}{{ number_format($netCollections) }}</div></div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4"><div class="text-[11px] uppercase text-stone-500">Refunds</div><div class="text-xl font-bold text-rose-700">{{ $currency }}{{ number_format($refundTotal) }}</div></div>
        <div class="bg-white rounded-2xl border border-stone-200 p-4"><div class="text-[11px] uppercase text-stone-500">Pending Payments</div><div class="text-xl font-bold">{{ $currency }}{{ number_format($pendingAmount) }}</div></div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2">
            <h2 class="font-semibold text-base text-stone-900">Payment Method Breakdown</h2>
            @forelse($byMethod as $m)
                <div class="flex justify-between py-1.5 border-b border-stone-100">
                    <span class="uppercase font-semibold">{{ $m->gateway }} ({{ $m->count }} tx)</span>
                    <strong>{{ $currency }}{{ number_format($m->total) }}</strong>
                </div>
            @empty
                <div class="text-stone-500">No paid transactions in this range.</div>
            @endforelse
        </div>
        <div class="bg-white rounded-2xl border border-stone-200 p-5 space-y-2">
            <h2 class="font-semibold text-base text-stone-900">Course-Wise Revenue</h2>
            @forelse($byCourse as $c)
                <div class="flex justify-between py-1.5 border-b border-stone-100">
                    <span>{{ $c->title }} ({{ $c->sales_count }})</span>
                    <strong>{{ $currency }}{{ number_format($c->revenue) }}</strong>
                </div>
            @empty
                <div class="text-stone-500">No course sales in this range.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
