@extends('layouts.portal')

@section('title', 'Order History — RDH Academy')

@section('content')
@php $currency = \App\Models\Setting::getValue('currency_symbol', '৳'); @endphp

<div class="bg-[#0c0a09] text-stone-100 min-h-[75vh] py-8">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <h1 class="font-serif text-3xl font-bold text-white">Order History &amp; Invoices</h1>

        <div class="rounded-2xl bg-stone-900/90 border border-stone-800 overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-950 border-b border-stone-800 text-xs uppercase text-stone-400">
                    <tr>
                        <th class="px-4 py-3">Order ID</th>
                        <th class="px-4 py-3">Courses</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3 text-right">Invoice</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse($orders as $order)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-bold text-amber-400">{{ $order->order_number }}</td>
                            <td class="px-4 py-3 text-stone-200">{{ $order->items->pluck('title')->join(', ') }}</td>
                            <td class="px-4 py-3 font-semibold text-white">{{ $currency }}{{ number_format($order->total_amount) }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $order->status === 'paid' ? 'bg-emerald-500/20 text-emerald-300' : ($order->status === 'pending' ? 'bg-amber-500/20 text-amber-300' : 'bg-rose-500/20 text-rose-300') }}">
                                    {{ ucfirst($order->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-stone-400">{{ $order->created_at->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('student.invoice', $order) }}" class="text-xs font-semibold text-amber-400 hover:underline">View Receipt &rarr;</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-stone-500">No orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    </div>
</div>
@endsection
