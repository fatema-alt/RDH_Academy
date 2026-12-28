@extends('layouts.app')

@section('title', __('Free Session Seat Confirmed — RDH Academy'))

@section('content')

@php
    $item = $order->items->first();
    $batch = $item?->batch;
@endphp

<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-12 outline outline-1 outline-[#A8844A]/50 -outline-offset-[10px] space-y-6 text-center">
        <div class="w-16 h-16 rounded-full bg-[#F0E5D1] border border-[#A8844A] text-[#A8844A] flex items-center justify-center text-2xl mx-auto">&checkmark;</div>

        <div>
            <span class="px-3.5 py-1 bg-[#F0E5D1] border border-[#A8844A]/40 text-[#2B2118] text-[11px] font-medium uppercase tracking-[0.16em]">
                {{ __('Registration & Booking Confirmed') }}
            </span>
            <h1 class="font-serif text-3xl sm:text-4xl font-medium text-[#2B2118] mt-4">{{ __('Congratulations, :name!', ['name' => $order->student_name]) }}</h1>
            <p class="text-sm text-[#7B6B58] mt-2">
                {!! __('Your :session seat has been successfully booked and the enrollment has been added to your RDH Academy account.', ['session' => '<strong class="text-[#2B2118]">' . __('Free Session') . '</strong>']) !!}
            </p>
        </div>

        <div class="bg-[#FBF7F0] border border-[#E3D2B4] p-6 text-left text-sm space-y-2.5">
            <div class="flex justify-between"><span class="text-[#7B6B58]">{{ __('Booking / Order ID:') }}</span><strong class="font-mono text-[#2B2118]">{{ $order->order_number }}</strong></div>
            <div class="flex justify-between"><span class="text-[#7B6B58]">{{ __('Session:') }}</span><strong class="text-[#2B2118]">{{ $item?->title }}</strong></div>
            <div class="flex justify-between"><span class="text-[#7B6B58]">{{ __('Mobile:') }}</span><span class="text-[#2B2118]">{{ $order->student_phone }}</span></div>
            <div class="flex justify-between"><span class="text-[#7B6B58]">{{ __('Fee:') }}</span><strong class="text-emerald-700">{{ __('৳0 (Free)') }}</strong></div>
            @if($batch)
                <div class="flex justify-between"><span class="text-[#7B6B58]">{{ __('Batch') }}:</span><span class="text-[#2B2118]">{{ $batch->name }} ({{ $batch->start_date?->format('d M Y') }})</span></div>
            @endif
        </div>

        @if(!empty($tempPassword))
            <div class="bg-[#F0E5D1] border border-[#A8844A]/40 p-6 text-left text-sm space-y-3">
                <div class="font-medium text-[#2B2118]">{{ __('Your Account Login Details (Save for Future Sign-In)') }}</div>
                <div class="grid sm:grid-cols-2 gap-2 text-xs bg-[#FFFDF9] p-3.5 border border-[#E3D2B4]">
                    <div><span class="text-[#7B6B58]">{{ __('Mobile / Login ID:') }}</span> <strong class="font-mono text-[#2B2118]">{{ $order->student_phone }}</strong></div>
                    <div><span class="text-[#7B6B58]">{{ __('Temporary Password:') }}</span> <strong class="font-mono text-[#A8844A]">{{ $tempPassword }}</strong></div>
                </div>
                <form method="POST" action="{{ route('student.profile.update') }}" class="flex flex-wrap items-center gap-2 pt-1">
                    @csrf @method('PUT')
                    <input type="hidden" name="name" value="{{ auth()->user()->name }}">
                    <input type="hidden" name="phone" value="{{ auth()->user()->phone }}">
                    <input type="password" name="password" placeholder="{{ __('Enter new password (min 8 chars)') }}" required minlength="8" class="flex-1 min-w-[180px] border border-[#E3D2B4] bg-[#FFFDF9] px-3 py-2 text-xs">
                    <input type="password" name="password_confirmation" placeholder="{{ __('Confirm Password') }}" required minlength="8" class="flex-1 min-w-[140px] border border-[#E3D2B4] bg-[#FFFDF9] px-3 py-2 text-xs">
                    <button class="rdh-btn-gold cursor-pointer">{{ __('Set Password') }}</button>
                </form>
            </div>
        @endif

        <div class="flex flex-wrap justify-center gap-3 pt-2">
            <a href="{{ route('student.dashboard') }}" class="rdh-btn-gold">
                {{ __('Go to My Student Dashboard') }} &rarr;
            </a>
            <a href="{{ route('student.courses') }}" class="rdh-btn-outline">
                {{ __('View My Free Session Enrollment') }}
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
