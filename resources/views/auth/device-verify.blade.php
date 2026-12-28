@extends('layouts.app')

@section('title', __('Verify New Device — RDH Academy'))

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 space-y-6">
        <div class="bg-[#2B2118] p-5 flex justify-center border border-[#A8844A]/30">
            <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-10 w-auto object-contain">
        </div>

        <div>
            <span class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A]">{{ __('New Device Verification') }}</span>
            <h1 class="font-serif text-3xl font-medium text-[#2B2118] mt-1">{{ __('Enter 6-Digit Email Code') }}</h1>
            <p class="text-xs text-[#7B6B58] mt-1">
                {!! __('We noticed a login from an unregistered device. Enter the 6-digit verification code sent to :email.', ['email' => '<strong class="text-[#2B2118]">' . e($user->maskedEmail()) . '</strong>']) !!}
            </p>
        </div>

        @if(session('demo_device_otp'))
            <div class="p-3 bg-[#F0E5D1] border border-[#A8844A]/40 text-xs text-[#2B2118]">
                {{ __('Local dev OTP code:') }} <strong class="font-mono text-sm">{{ session('demo_device_otp') }}</strong>
            </div>
        @endif

        @if(!session('pending_device_otp_verified'))
            <form method="POST" action="{{ route('device.verify.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('6-Digit OTP Code') }}</label>
                    <input type="text" name="otp" maxlength="6" required autofocus placeholder="123456"
                           class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3 py-2.5 text-center font-mono text-lg tracking-widest text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                </div>
                <button class="rdh-btn-gold w-full cursor-pointer">
                    {{ __('Verify & Register Device') }}
                </button>
            </form>

            <form method="POST" action="{{ route('device.verify.resend') }}" class="text-center">
                @csrf
                <button class="text-xs text-[#A8844A] font-medium hover:underline cursor-pointer">{{ __('Resend Verification Code') }}</button>
            </form>
        @else
            <div class="space-y-3 border-t border-[#E3D2B4] pt-4">
                <div class="text-xs font-semibold text-rose-800">{{ __('Maximum registered device limit (:count) reached.', ['count' => $devices->count()]) }}</div>
                @if($removalAllowed && $devices->isNotEmpty())
                    <p class="text-xs text-[#7B6B58]">{{ __('Remove one of your existing devices below to register this device:') }}</p>
                    <div class="space-y-2">
                        @foreach($devices as $dev)
                            <div class="p-3 bg-[#FBF7F0] border border-[#E3D2B4] flex items-center justify-between gap-2 text-xs">
                                <div>
                                    <div class="font-medium text-[#2B2118]">{{ $dev->device_name }}</div>
                                    <div class="text-[#7B6B58]">{{ __('Registered:') }} {{ $dev->registered_at?->format('d M Y') }}</div>
                                </div>
                                <form method="POST" action="{{ route('device.verify.remove', $dev) }}">
                                    @csrf @method('DELETE')
                                    <button class="px-3 py-1.5 bg-rose-700 text-white font-medium hover:bg-rose-600 cursor-pointer">{{ __('Remove & Continue') }}</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('device.verify.assist') }}">
                    @csrf
                    <button class="rdh-btn-outline w-full cursor-pointer">
                        {{ __('Request Admin Assistance') }}
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
