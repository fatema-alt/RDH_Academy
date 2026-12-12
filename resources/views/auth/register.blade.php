@extends('layouts.app')

@section('title', 'Student Registration — RDH Academy')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-stone-200 p-8 space-y-5">
        <h1 class="font-serif text-2xl font-bold">Create Student Account</h1>
        <form method="POST" action="{{ route('register.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-semibold mb-1">Full Name</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Phone Number</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Password (min 8 chars)</label>
                <input type="password" name="password" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Confirm Password</label>
                <input type="password" name="password_confirmation" required class="w-full rounded-xl border border-stone-300 px-3 py-2 text-sm">
            </div>
            <button class="w-full py-2.5 rounded-xl bg-stone-950 text-amber-400 border border-amber-500/30 font-semibold text-sm hover:bg-stone-900">Register</button>
        </form>
    </div>
</div>
@endsection
