@extends('layouts.app')

@section('title', 'Set New Password — RDH Academy')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-stone-200 p-8 space-y-4">
        <h1 class="font-serif text-2xl font-bold">Set New Password</h1>
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="block text-xs font-semibold mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email', $email) }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">New Password</label>
                <input type="password" name="password" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Confirm Password</label>
                <input type="password" name="password_confirmation" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <button class="w-full py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold text-sm">Update Password</button>
        </form>
    </div>
</div>
@endsection
