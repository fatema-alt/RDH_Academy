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
                <input type="password" name="password" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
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
