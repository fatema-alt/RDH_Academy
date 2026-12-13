@extends('layouts.app')

@section('title', 'Forgot Password — RDH Academy')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 space-y-5">
        <div>
            <span class="text-[11px] font-medium tracking-[0.2em] uppercase text-[#A8844A] block">Account Recovery</span>
            <h1 class="font-serif text-3xl font-medium text-[#2B2118] mt-1">Reset Your Password</h1>
        </div>
        @if(session('demo_reset_url'))
            <div class="p-3 bg-[#F0E5D1] border border-[#A8844A]/40 text-xs text-[#2B2118]">
                Local dev reset link: <a href="{{ session('demo_reset_url') }}" class="underline font-medium text-[#A8844A]">Click here to reset</a>
            </div>
        @endif
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Username, Email, or Mobile Number</label>
                <input type="text" name="email" required placeholder="username, you@example.com, or 01XXXXXXXXX"
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <button class="rdh-btn-gold w-full cursor-pointer">Send Reset Link</button>
        </form>
    </div>
</div>
@endsection
