@extends('layouts.portal')

@section('title', __('Profile & Verification — RDH Academy'))

@section('content')
<div class="rdh-marble-bg min-h-[78vh] py-10">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-12 gap-6 items-start">
        <div class="md:col-span-7 bg-[#FFFDF9] border border-[#E3D2B4] p-7 space-y-5">
            <div>
                <span class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A] block mb-1">{{ __('Account') }}</span>
                <h1 class="font-serif text-3xl font-medium text-[#2B2118]">{{ __('Profile Settings') }}</h1>
            </div>
            <form method="POST" action="{{ route('student.profile.update') }}" class="space-y-4">
                @csrf @method('PUT')
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Full Name') }}</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full border border-[#E3D2B4] bg-[#FBF7F0] text-[#2B2118] px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#A8844A]">
                </div>
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Phone') }}</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required
                           class="w-full border border-[#E3D2B4] bg-[#FBF7F0] text-[#2B2118] px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#A8844A]">
                </div>
                <div>
                    <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Bio') }}</label>
                    <textarea name="bio" rows="3"
                              class="w-full border border-[#E3D2B4] bg-[#FBF7F0] text-[#2B2118] px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#A8844A]">{{ old('bio', $user->bio) }}</textarea>
                </div>
                <div class="grid sm:grid-cols-2 gap-3 pt-3 border-t border-[#E3D2B4]">
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('New Password (optional)') }}</label>
                        <input type="password" name="password"
                               class="w-full border border-[#E3D2B4] bg-[#FBF7F0] text-[#2B2118] px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#A8844A]">
                    </div>
                    <div>
                        <label class="block text-[11px] tracking-[0.14em] uppercase font-medium text-[#2B2118] mb-1.5">{{ __('Confirm New Password') }}</label>
                        <input type="password" name="password_confirmation"
                               class="w-full border border-[#E3D2B4] bg-[#FBF7F0] text-[#2B2118] px-3.5 py-2.5 text-sm focus:outline-none focus:border-[#A8844A]">
                    </div>
                </div>
                <button class="rdh-btn-gold cursor-pointer">{{ __('Save Changes') }}</button>
            </form>
        </div>

        <div class="md:col-span-5 bg-[#FFFDF9] border border-[#E3D2B4] p-7 outline outline-1 outline-[#A8844A]/40 -outline-offset-[8px] space-y-4 h-fit">
            <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ __('Contact Verification') }}</h2>
            <div class="p-3.5 bg-[#FBF7F0] border border-[#E3D2B4] text-sm flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-medium text-[#2B2118]">{{ __('Email') }}</div>
                    <div class="text-xs text-[#7B6B58] truncate">{{ $user->email }}</div>
                </div>
                @if($user->email_verified_at)
                    <span class="text-xs font-medium text-emerald-700 shrink-0">&checkmark; {{ __('Verified') }}</span>
                @else
                    <form method="POST" action="{{ route('student.profile.verify') }}">
                        @csrf <input type="hidden" name="type" value="email">
                        <button class="px-3 py-1.5 border border-[#A8844A] text-xs font-medium text-[#A8844A] hover:bg-[#A8844A] hover:text-white transition cursor-pointer">{{ __('Verify Now') }}</button>
                    </form>
                @endif
            </div>
            <div class="p-3.5 bg-[#FBF7F0] border border-[#E3D2B4] text-sm flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="font-medium text-[#2B2118]">{{ __('Phone') }}</div>
                    <div class="text-xs text-[#7B6B58]">{{ $user->phone }}</div>
                </div>
                @if($user->phone_verified_at)
                    <span class="text-xs font-medium text-emerald-700 shrink-0">&checkmark; {{ __('Verified') }}</span>
                @else
                    <form method="POST" action="{{ route('student.profile.verify') }}">
                        @csrf <input type="hidden" name="type" value="phone">
                        <button class="px-3 py-1.5 border border-[#A8844A] text-xs font-medium text-[#A8844A] hover:bg-[#A8844A] hover:text-white transition cursor-pointer">{{ __('Verify Now') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
