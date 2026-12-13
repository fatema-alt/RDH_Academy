@extends('layouts.app')

@section('title', 'Set New Password — RDH Academy')

@section('content')
<div class="max-w-md mx-auto px-4 py-16">
    <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 space-y-5">
        <h1 class="font-serif text-3xl font-medium text-[#2B2118]">Set New Password</h1>
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Email</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">New Password</label>
                <input type="password" name="password" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <div>
                <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">Confirm Password</label>
                <input type="password" name="password_confirmation" required
                       class="w-full border border-[#E3D2B4] bg-[#FBF7F0] px-3.5 py-2.5 text-sm text-[#2B2118] focus:outline-none focus:border-[#A8844A]">
            </div>
            <button class="rdh-btn-gold w-full cursor-pointer">Update Password</button>
        </form>
    </div>
</div>
@endsection
