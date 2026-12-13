@extends('layouts.app')

@section('title', 'Sign In — RDH Academy')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 space-y-6">
        <div class="bg-[#2B2118] p-5 flex justify-center border border-[#A8844A]/30">
            <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-12 w-auto object-contain">
        </div>
        <div>
            <span class="text-[11px] font-medium tracking-[0.2em] uppercase text-[#A8844A] block">Welcome Back</span>
            <h1 class="font-serif text-3xl font-medium text-[#2B2118] mt-1">Sign In to RDH Academy</h1>
            <p class="text-xs text-[#7B6B58] mt-1">Access your student portal, courses, or staff dashboard.</p>
        </div>

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Username, Email, or Mobile Number</label>
                <input type="text" name="email" value="{{ old('email') }}" required placeholder="username, you@example.com, or 01XXXXXXXXX"
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                <p class="text-[11px] text-[#7B6B58] mt-1">Existing members can sign in with their WordPress username, email, or phone.</p>
            </div>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Password</label>
                <div class="relative">
                    <input type="password" name="password" required
                           class="w-full border border-[#E3D2B4] bg-[#FBF7F0] pl-3.5 pr-10 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
                    <button type="button" aria-label="Toggle password visibility"
                            onclick="const i=this.previousElementSibling; i.type=i.type==='password'?'text':'password'; this.querySelector('.eye-open').classList.toggle('hidden'); this.querySelector('.eye-closed').classList.toggle('hidden');"
                            class="absolute inset-y-0 right-0 px-3 flex items-center text-[#7B6B58] hover:text-[#A8844A] cursor-pointer">
                        <svg class="eye-open w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="eye-closed hidden w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24"><path d="M17.94 17.94A10.07 10.07 0 0112 20c-7 0-11-8-11-8a18.45 18.45 0 015.06-5.94M9.9 4.24A9.12 9.12 0 0112 4c7 0 11 8 11 8a18.5 18.5 0 01-2.16 3.19m-6.72-1.07a3 3 0 11-4.24-4.24M1 1l22 22"/></svg>
                    </button>
                </div>
            </div>
            <div class="flex items-center justify-between text-xs text-[#7B6B58]">
                <label class="flex items-center gap-2"><input type="checkbox" name="remember" class="accent-[#A8844A]"> Remember me</label>
                <a href="{{ route('password.request') }}" class="text-[#A8844A] hover:underline">Forgot password?</a>
            </div>
            <button class="rdh-btn-gold w-full cursor-pointer">Sign In</button>
        </form>

        <p class="text-xs text-center text-[#7B6B58] pt-2 border-t border-[#E3D2B4]">
            New student? <a href="{{ route('register') }}" class="text-[#A8844A] font-medium hover:underline">Create an account</a>
        </p>
    </div>
</div>
@endsection
