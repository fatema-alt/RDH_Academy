@extends('layouts.portal')

@section('title', __('Notifications — RDH Academy'))

@section('content')
<div class="rdh-marble-bg min-h-[78vh] py-10">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="flex items-center justify-between">
            <h1 class="font-serif text-[clamp(28px,4vw,42px)] font-medium text-[#2B2118]">{{ __('Notifications') }}</h1>
            <form method="POST" action="{{ route('student.notifications.read') }}">
                @csrf
                <button class="text-xs font-medium uppercase tracking-[0.12em] text-[#A8844A] hover:underline cursor-pointer">{{ __('Mark all as read') }}</button>
            </form>
        </div>

        <div class="bg-[#FFFDF9] border border-[#E3D2B4] divide-y divide-[#E3D2B4]">
            @forelse($notifications as $n)
                <div class="p-5 {{ $n->read_at ? '' : 'bg-[#F0E5D1]/35' }}">
                    <div class="flex justify-between text-xs text-[#7B6B58]">
                        <span class="uppercase font-medium tracking-[0.12em] text-[#A8844A]">{{ $n->type }}</span>
                        <span>{{ $n->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="font-medium text-sm text-[#2B2118] mt-1">{{ $n->title }}</div>
                    <p class="text-sm text-[#7B6B58] mt-0.5">{{ $n->message }}</p>
                    @if($n->action_url)
                        <div class="mt-2">
                            <a href="{{ $n->action_url }}" class="inline-flex items-center gap-1 text-xs font-medium text-[#A8844A] hover:underline">
                                {{ __('View details') }} &rarr;
                            </a>
                        </div>
                    @endif
                </div>
            @empty
                <div class="p-10 text-center text-[#7B6B58] text-sm">{{ __('No notifications yet.') }}</div>
            @endforelse
        </div>
        {{ $notifications->links() }}
    </div>
</div>
@endsection
