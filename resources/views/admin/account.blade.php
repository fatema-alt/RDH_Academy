@extends('layouts.admin')

@section('title', 'Account & Password')
@section('heading', 'Account & Password')

@section('content')
<div class="max-w-xl space-y-6">
    <div class="bg-white rounded-xl border border-stone-200 p-5 space-y-2 text-sm">
        <div class="text-xs uppercase tracking-wider text-stone-400 font-semibold">Signed-in Staff Account</div>
        <div class="font-semibold text-stone-900">{{ $user->name }}</div>
        <div class="text-xs text-stone-600">{{ $user->email }}</div>
    </div>

    <div class="bg-white rounded-xl border border-stone-200 p-6 space-y-4">
        <div>
            <h2 class="font-serif text-lg font-bold text-stone-900">Change Password</h2>
            <p class="text-xs text-stone-500 mt-0.5">Update your admin login password. Minimum 8 characters.</p>
        </div>

        <form method="POST" action="{{ route('admin.account.password.update') }}" class="space-y-4 text-sm">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Current Password</label>
                <input type="password" name="current_password" required autocomplete="current-password"
                       class="w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">New Password</label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password"
                       class="w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-stone-700 mb-1">Confirm New Password</label>
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                       class="w-full rounded-xl border border-stone-300 px-3.5 py-2 text-sm focus:border-amber-600 focus:outline-none">
            </div>

            <button type="submit" class="px-5 py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 text-xs font-semibold hover:bg-stone-900">
                Update Password
            </button>
        </form>
    </div>
</div>
@endsection
