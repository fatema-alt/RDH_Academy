@extends('layouts.portal')

@section('title', 'Active Playback Session — RDH Academy')

@section('content')
<div class="bg-[#0c0a09] text-stone-100 min-h-[75vh] py-14">
    <div class="max-w-xl mx-auto px-4">
        <div class="rounded-3xl bg-stone-900 border border-amber-500/40 p-8 space-y-5 text-center shadow-2xl">
            <div class="w-14 h-14 rounded-full bg-amber-500/15 border border-amber-400/30 text-amber-400 flex items-center justify-center text-2xl mx-auto">!</div>
            <h1 class="font-serif text-2xl font-bold text-white">Another Playback Session Is Active</h1>
            <p class="text-sm text-stone-300 leading-relaxed">
                Only <strong>1 simultaneous video playback session</strong> is allowed per student account.
                @if($activeSession)
                    <br>Currently playing <strong>{{ $activeSession->lesson?->title ?? 'a lesson' }}</strong>
                    on <strong>{{ $activeSession->device?->device_name ?? 'another device' }}</strong>
                    (started {{ $activeSession->started_at?->diffForHumans() }}).
                @endif
            </p>

            <div class="flex flex-wrap justify-center gap-3 pt-2">
                <a href="{{ route('learn.player', [$course->slug, $lesson->slug, 'takeover' => 1]) }}"
                   class="px-5 py-3 rounded-xl bg-amber-500 text-stone-950 font-bold text-sm hover:bg-amber-400 transition">
                    End Previous Session &amp; Play Here
                </a>
                <a href="{{ route('student.dashboard') }}"
                   class="px-5 py-3 rounded-xl border border-stone-700 text-stone-200 font-semibold text-sm hover:bg-stone-800 transition">
                    Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
