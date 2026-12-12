@extends('layouts.app')

@section('title', 'Forgot Password — RDH Academy')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-stone-200 p-8 space-y-4">
        <h1 class="font-serif text-2xl font-bold">Reset Your Password</h1>
        @if(session('demo_reset_url'))
            <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs">
                Local dev reset link: <a href="{{ session('demo_reset_url') }}" class="underline font-semibold text-amber-700">Click here to reset</a>
            </div>
        @endif
        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold mb-1">Email Address or Mobile Number</label>
                <input type="text" name="email" required placeholder="you@example.com or 01XXXXXXXXX" class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <button class="w-full py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold text-sm">Send Reset Link</button>
        </form>
    </div>
</div>
@endsection
