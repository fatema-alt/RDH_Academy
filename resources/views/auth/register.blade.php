@extends('layouts.app')

@section('title', 'Student Registration — RDH Academy')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 space-y-6">
        <div>
            <span class="text-[11px] font-medium tracking-[0.2em] uppercase text-[#A8844A] block">Join RDH Academy</span>
            <h1 class="font-serif text-3xl font-medium text-[#2B2118] mt-1">Create Student Account</h1>
        </div>
        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Full Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Username (Optional)</label>
                <input type="text" name="username" value="{{ old('username') }}" placeholder="e.g. tasnim_akter"
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Password (min 8 chars)</label>
                <input type="password" name="password" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Confirm Password</label>
                <input type="password" name="password_confirmation" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <button class="rdh-btn-gold w-full cursor-pointer">Register</button>
        </form>
        <p class="text-xs text-center text-[#7B6B58] pt-2 border-t border-[#E3D2B4]">
            Already registered? <a href="{{ route('login') }}" class="text-[#A8844A] font-medium hover:underline">Sign In</a>
        </p>
    </div>
</div>
@endsection
