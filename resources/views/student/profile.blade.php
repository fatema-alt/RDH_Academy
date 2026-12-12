@extends('layouts.portal')

@section('title', 'Profile & Verification — RDH Academy')

@section('content')

<div class="bg-[#0c0a09] text-stone-100 min-h-[75vh] py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-12 gap-6">
        <div class="md:col-span-7 rounded-2xl bg-stone-900/90 border border-stone-800 p-6 space-y-4">
            <h1 class="font-serif text-2xl font-bold text-white">Profile Settings</h1>
            <form method="POST" action="{{ route('student.profile.update') }}" class="space-y-4">
                @csrf @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-stone-300 mb-1">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-stone-700 bg-stone-950 text-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-300 mb-1">Phone</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required class="w-full rounded-xl border border-stone-700 bg-stone-950 text-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-stone-300 mb-1">Bio</label>
                    <textarea name="bio" rows="3" class="w-full rounded-xl border border-stone-700 bg-stone-950 text-white px-3 py-2 text-sm">{{ old('bio', $user->bio) }}</textarea>
                </div>
                <div class="grid sm:grid-cols-2 gap-3 pt-2 border-t border-stone-800">
                    <div>
                        <label class="block text-xs font-semibold text-stone-300 mb-1">New Password (optional)</label>
                        <input type="password" name="password" class="w-full rounded-xl border border-stone-700 bg-stone-950 text-white px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-stone-300 mb-1">Confirm New Password</label>
                        <input type="password" name="password_confirmation" class="w-full rounded-xl border border-stone-700 bg-stone-950 text-white px-3 py-2 text-sm">
                    </div>
                </div>
                <button class="px-5 py-2.5 rounded-xl bg-amber-500 text-stone-950 text-sm font-bold hover:bg-amber-400">Save Changes</button>
            </form>
        </div>

        <div class="md:col-span-5 rounded-2xl bg-stone-900/90 border border-amber-500/30 p-6 space-y-4 h-fit">
            <h2 class="font-serif text-xl font-bold text-white">Contact Verification</h2>
            <div class="p-3 rounded-xl bg-stone-950 border border-stone-800 text-sm flex items-center justify-between">
                <div>
                    <div class="font-semibold text-white">Email</div>
                    <div class="text-xs text-stone-400">{{ $user->email }}</div>
                </div>
                @if($user->email_verified_at)
                    <span class="text-xs font-semibold text-emerald-400">✓ Verified</span>
                @else
                    <form method="POST" action="{{ route('student.profile.verify') }}">
                        @csrf <input type="hidden" name="type" value="email">
                        <button class="px-3 py-1 rounded-lg border border-amber-500/40 text-xs font-semibold text-amber-400 hover:bg-amber-500/10">Verify Now</button>
                    </form>
                @endif
            </div>
            <div class="p-3 rounded-xl bg-stone-950 border border-stone-800 text-sm flex items-center justify-between">
                <div>
                    <div class="font-semibold text-white">Phone</div>
                    <div class="text-xs text-stone-400">{{ $user->phone }}</div>
                </div>
                @if($user->phone_verified_at)
                    <span class="text-xs font-semibold text-emerald-400">✓ Verified</span>
                @else
                    <form method="POST" action="{{ route('student.profile.verify') }}">
                        @csrf <input type="hidden" name="type" value="phone">
                        <button class="px-3 py-1 rounded-lg border border-amber-500/40 text-xs font-semibold text-amber-400 hover:bg-amber-500/10">Verify Now</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
