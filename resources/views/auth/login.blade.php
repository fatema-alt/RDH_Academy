@extends('layouts.app')

@section('title', 'Sign In — RDH Academy')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-stone-200 p-8 space-y-5">
        <div class="bg-stone-950 rounded-xl p-4 flex justify-center">
            <img src="{{ asset('images/rdh-logo.webp') }}" alt="RDH Academy" class="h-12 w-auto object-contain">
        </div>
        <div>
            <h1 class="font-serif text-2xl font-bold">Sign In to RDH Academy</h1>
            <p class="text-xs text-stone-500 mt-1">Access your student portal, courses, or staff dashboard.</p>
        </div>

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold mb-1">Email or Mobile Number</label>
                <input type="text" name="email" value="{{ old('email') }}" required placeholder="you@example.com or 01XXXXXXXXX" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Password</label>
                <input type="password" name="password" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center gap-2"><input type="checkbox" name="remember"> Remember me</label>
                <a href="{{ route('password.request') }}" class="text-amber-700 hover:underline">Forgot password?</a>
            </div>
            <button class="w-full py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold text-sm hover:bg-stone-900">Sign In</button>
        </form>

        <p class="text-xs text-center text-stone-600">
            New student? <a href="{{ route('register') }}" class="text-amber-700 font-semibold hover:underline">Create an account</a>
        </p>

        <div class="p-3 rounded-xl bg-stone-50 border border-stone-200 text-xs text-stone-600 space-y-1">
            <div class="font-semibold text-stone-800">Demo Accounts (password: <code>password</code>)</div>
            <div>Admin: <code>admin@rdhacademy.com</code></div>
            <div>Student: <code>student@rdhacademy.com</code></div>
        </div>
    </div>
</div>
@endsection
