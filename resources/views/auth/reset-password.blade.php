@extends('layouts.app')

@section('title', __('Set New Password — RDH Academy'))

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 space-y-5">
        <div>
            <span class="text-[11px] font-medium tracking-[0.2em] uppercase text-[#A8844A] block">{{ __('Account Recovery') }}</span>
            <h1 class="font-serif text-3xl font-medium text-[#2B2118] mt-1">{{ __('Set New Password') }}</h1>
        </div>

        @if(isset($tokenValid) && !$tokenValid)
            <div class="p-4 bg-rose-50 border border-rose-200 text-sm text-rose-900 space-y-3">
                <p>{{ $tokenError ?? __('This password reset link is invalid or has expired.') }}</p>
                <a href="{{ route('password.request') }}" class="rdh-btn-gold w-full text-center">
                    {{ __('Request New Reset Link') }}
                </a>
            </div>
        @else
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Email') }}</label>
                    <input type="email" name="email" value="{{ old('email', $email) }}" required readonly
                           class="w-full border border-[#E3D2B4] bg-[#F0E5D1]/50 px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none">
                </div>
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('New Password (min 8 chars)') }}</label>
                    <div class="relative">
                        <input type="password" name="password" required minlength="8"
                               class="w-full border border-[#E3D2B4] bg-[#FBF7F0] pl-3.5 pr-10 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                        <button type="button" aria-label="{{ __('Toggle password visibility') }}"
                                onclick="const i=this.previousElementSibling; i.type=i.type==='password'?'text':'password'; this.querySelector('.eye-open').classList.toggle('hidden'); this.querySelector('.eye-closed').classList.toggle('hidden');"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-[#7B6B58] hover:text-[#A8844A] cursor-pointer">
                            <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24M1 1l22 22"/></svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Confirm Password') }}</label>
                    <div class="relative">
                        <input type="password" name="password_confirmation" required minlength="8"
                               class="w-full border border-[#E3D2B4] bg-[#FBF7F0] pl-3.5 pr-10 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                        <button type="button" aria-label="{{ __('Toggle password visibility') }}"
                                onclick="const i=this.previousElementSibling; i.type=i.type==='password'?'text':'password'; this.querySelector('.eye-open').classList.toggle('hidden'); this.querySelector('.eye-closed').classList.toggle('hidden');"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-[#7B6B58] hover:text-[#A8844A] cursor-pointer">
                            <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24M1 1l22 22"/></svg>
                        </button>
                    </div>
                </div>
                <button class="rdh-btn-gold w-full cursor-pointer">{{ __('Update Password & Sign In') }}</button>
            </form>
        @endif

        <div class="pt-3 border-t border-[#E3D2B4] text-center text-xs text-[#7B6B58]">
            <a href="{{ route('login') }}" class="text-[#A8844A] font-medium hover:underline">{{ __('Back to Sign In') }}</a>
        </div>
    </div>
</div>
@endsection
