@extends('layouts.app')

@section('title', __('Forgot Password — RDH Academy'))

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 space-y-5">
        <div>
            <span class="text-[11px] font-medium tracking-[0.2em] uppercase text-[#A8844A] block">{{ __('Account Recovery') }}</span>
            <h1 class="font-serif text-3xl font-medium text-[#2B2118] mt-1">{{ __('Reset Your Password') }}</h1>
            <p class="text-xs text-[#7B6B58] mt-1.5 leading-relaxed">
                {{ __('Enter your username, email, or mobile number and we will send a password reset link to your registered email address.') }}
            </p>
        </div>

        @if(app()->environment('local', 'testing') && session('demo_reset_url'))
            <div class="p-3.5 bg-[#F0E5D1] border border-[#A8844A]/40 text-xs text-[#2B2118]">
                {{ __('Local dev reset link:') }} <a href="{{ session('demo_reset_url') }}" class="underline font-medium text-[#A8844A]">{{ __('Click here to reset') }}</a>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Username, Email, or Mobile Number') }}</label>
                <input type="text" name="email" value="{{ old('email') }}" required placeholder="{{ __('username, you@example.com, or 01XXXXXXXXX') }}"
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <button class="rdh-btn-gold w-full cursor-pointer">{{ __('Send Reset Link') }}</button>
        </form>

        <div class="pt-3 border-t border-[#E3D2B4] text-center text-xs text-[#7B6B58]">
            {{ __('Remembered your password?') }} <a href="{{ route('login') }}" class="text-[#A8844A] font-medium hover:underline">{{ __('Back to Sign In') }}</a>
        </div>
    </div>
</div>
@endsection
