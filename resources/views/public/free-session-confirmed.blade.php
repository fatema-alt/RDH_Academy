@extends('layouts.app')

@section('title', 'Free Session Seat Confirmed — RDH Academy')

@section('content')
@include('partials.ads-tracking')

@php
    $item = $order->items->first();
    $batch = $item?->batch;
@endphp

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="bg-white rounded-3xl border border-emerald-200 p-8 sm:p-10 shadow-sm space-y-6 text-center">
        <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-3xl mx-auto">✓</div>

        <div>
            <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold uppercase tracking-wider">
                Registration &amp; Booking Confirmed
            </span>
            <h1 class="font-serif text-3xl font-bold text-stone-900 mt-3">অভিনন্দন, {{ $order->student_name }}!</h1>
            <p class="text-sm text-stone-600 mt-2">
                আপনার <strong>Free Session</strong> সিট সফলভাবে বুক হয়েছে এবং আপনার RDH Academy অ্যাকাউন্টে এনরোলমেন্ট যুক্ত করা হয়েছে।
            </p>
        </div>

        <div class="bg-stone-50 rounded-2xl border border-stone-200 p-5 text-left text-sm space-y-2">
            <div class="flex justify-between"><span class="text-stone-500">Booking / Order ID:</span><strong class="font-mono">{{ $order->order_number }}</strong></div>
            <div class="flex justify-between"><span class="text-stone-500">Session:</span><strong>{{ $item?->title }}</strong></div>
            <div class="flex justify-between"><span class="text-stone-500">Mobile:</span><span>{{ $order->student_phone }}</span></div>
            <div class="flex justify-between"><span class="text-stone-500">Fee:</span><strong class="text-emerald-700">৳0 (Free)</strong></div>
            @if($batch)
                <div class="flex justify-between"><span class="text-stone-500">Batch:</span><span>{{ $batch->name }} ({{ $batch->start_date?->format('d M Y') }})</span></div>
            @endif
        </div>

        @if(!empty($tempPassword))
            <div class="bg-amber-50 border border-amber-300 rounded-2xl p-5 text-left text-sm space-y-3">
                <div class="font-bold text-stone-950">আপনার অ্যাকাউন্ট লগইন তথ্য (Save for Future Sign-In)</div>
                <div class="grid sm:grid-cols-2 gap-2 text-xs bg-white p-3 rounded-xl border border-amber-200">
                    <div><span class="text-stone-500">Mobile / Login ID:</span> <strong class="font-mono">{{ $order->student_phone }}</strong></div>
                    <div><span class="text-stone-500">Temporary Password:</span> <strong class="font-mono text-amber-800">{{ $tempPassword }}</strong></div>
                </div>
                <form method="POST" action="{{ route('student.profile.update') }}" class="flex flex-wrap items-center gap-2 pt-1">
                    @csrf @method('PUT')
                    <input type="hidden" name="name" value="{{ auth()->user()->name }}">
                    <input type="hidden" name="phone" value="{{ auth()->user()->phone }}">
                    <input type="password" name="password" placeholder="নতুন পাসওয়ার্ড দিন (min 8 chars)" required minlength="8" class="flex-1 min-w-[180px] rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs">
                    <input type="password" name="password_confirmation" placeholder="Confirm password" required minlength="8" class="flex-1 min-w-[140px] rounded-xl border border-stone-300 bg-white px-3 py-2 text-xs">
                    <button class="px-4 py-2 rounded-xl bg-stone-950 text-amber-400 text-xs font-semibold hover:bg-stone-900">Set Password</button>
                </form>
            </div>
        @endif

        <div class="flex flex-wrap justify-center gap-3 pt-2">
            <a href="{{ route('student.dashboard') }}" class="px-6 py-3 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold text-sm hover:bg-stone-900">
                Go to My Student Dashboard &rarr;
            </a>
            <a href="{{ route('student.courses') }}" class="px-6 py-3 rounded-xl border border-stone-300 text-stone-800 font-semibold text-sm hover:bg-stone-50">
                View My Free Session Enrollment
            </a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const payload = {
        content_name: @json($item?->title ?? 'Free Session'),
        order_id: @json($order->order_number),
        value: 0,
        currency: 'BDT'
    };
    window.rdhTrackEvent('Lead', payload);
    window.rdhTrackEvent('CompleteRegistration', payload);
    window.rdhTrackEvent('Purchase', payload);
});
</script>
@endsection
