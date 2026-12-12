@extends('layouts.app')

@section('title', 'Verify New Device — RDH Academy')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-stone-200 p-8 space-y-5">
        <div class="bg-stone-950 rounded-xl p-4 flex justify-center">
            <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-10 w-auto object-contain">
        </div>

        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-amber-700">New Device Verification</span>
            <h1 class="font-serif text-2xl font-bold mt-1">Enter 6-Digit Email Code</h1>
            <p class="text-xs text-stone-600 mt-1">
                We noticed a login from an unregistered device. Enter the 6-digit verification code sent to <strong>{{ $user->maskedEmail() }}</strong>.
            </p>
        </div>

        @if(session('demo_device_otp'))
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                Local dev OTP code: <strong class="font-mono text-sm">{{ session('demo_device_otp') }}</strong>
            </div>
        @endif

        @if(!session('pending_device_otp_verified'))
            <form method="POST" action="{{ route('device.verify.submit') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">6-Digit OTP Code</label>
                    <input type="text" name="otp" maxlength="6" required autofocus placeholder="123456"
                           class="w-full rounded-xl border border-stone-300 px-3 py-2.5 text-center font-mono text-lg tracking-widest">
                </div>
                <button class="w-full py-2.5 rounded-xl bg-stone-950 text-amber-400 font-semibold text-sm hover:bg-stone-900">
                    Verify &amp; Register Device
                </button>
            </form>

            <form method="POST" action="{{ route('device.verify.resend') }}" class="text-center">
                @csrf
                <button class="text-xs text-amber-700 font-semibold hover:underline">Resend Verification Code</button>
            </form>
        @else
            <div class="space-y-3 border-t border-stone-200 pt-4">
                <div class="text-xs font-semibold text-rose-800">Maximum registered device limit ({{ $devices->count() }}) reached.</div>
                @if($removalAllowed && $devices->isNotEmpty())
                    <p class="text-xs text-stone-600">Remove one of your existing devices below to register this device:</p>
                    <div class="space-y-2">
                        @foreach($devices as $dev)
                            <div class="p-3 rounded-xl bg-stone-50 border border-stone-200 flex items-center justify-between gap-2 text-xs">
                                <div>
                                    <div class="font-semibold">{{ $dev->device_name }}</div>
                                    <div class="text-stone-500">Registered: {{ $dev->registered_at?->format('d M Y') }}</div>
                                </div>
                                <form method="POST" action="{{ route('device.verify.remove', $dev) }}">
                                    @csrf @method('DELETE')
                                    <button class="px-3 py-1.5 rounded-lg bg-rose-700 text-white font-semibold hover:bg-rose-600">Remove &amp; Continue</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('device.verify.assist') }}">
                    @csrf
                    <button class="w-full py-2.5 rounded-xl border border-stone-300 text-xs font-semibold text-stone-800 hover:bg-stone-50">
                        Request Admin Assistance
                    </button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection
