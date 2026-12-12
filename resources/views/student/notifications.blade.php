@extends('layouts.portal')

@section('title', 'Notifications — RDH Academy')

@section('content')

<div class="bg-[#0c0a09] text-stone-100 min-h-[75vh] py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="font-serif text-3xl font-bold text-white">Notifications</h1>
            <form method="POST" action="{{ route('student.notifications.read') }}">
                @csrf
                <button class="text-xs font-semibold text-amber-400 hover:underline">Mark all as read</button>
            </form>
        </div>

        <div class="rounded-2xl bg-stone-900/90 border border-stone-800 divide-y divide-stone-800">
            @forelse($notifications as $n)
                <div class="p-4 {{ $n->read_at ? '' : 'bg-amber-500/5' }}">
                    <div class="flex justify-between text-xs text-stone-400">
                        <span class="uppercase font-semibold text-amber-400">{{ $n->type }}</span>
                        <span>{{ $n->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="font-semibold text-sm text-white mt-1">{{ $n->title }}</div>
                    <p class="text-sm text-stone-300 mt-0.5">{{ $n->message }}</p>
                </div>
            @empty
                <div class="p-8 text-center text-stone-500 text-sm">No notifications yet.</div>
            @endforelse
        </div>
        {{ $notifications->links() }}
    </div>
</div>
@endsection
