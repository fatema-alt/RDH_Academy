@extends('layouts.portal')

@section('title', 'Active Playback Session — RDH Academy')

@section('content')
<div class="rdh-marble-bg min-h-[78vh] py-16">
    <div class="max-w-xl mx-auto px-4">
        <div class="bg-[#FFFDF9] border border-[#E3D2B4] p-8 sm:p-10 outline outline-1 outline-[#A8844A]/45 -outline-offset-[8px] space-y-5 text-center shadow-lg">
            <div class="w-14 h-14 rounded-full bg-[#F0E5D1] border border-[#A8844A] text-[#A8844A] flex items-center justify-center text-2xl font-serif mx-auto">!</div>
            <h1 class="font-serif text-3xl font-medium text-[#2B2118]">Another Playback Session Is Active</h1>
            <p class="text-sm text-[#7B6B58] leading-relaxed">
                Only <strong class="text-[#2B2118]">1 simultaneous video playback session</strong> is allowed per student account.
                @if($activeSession)
                    <br>Currently playing <strong class="text-[#2B2118]">{{ $activeSession->lesson?->title ?? 'a lesson' }}</strong>
                    on <strong class="text-[#2B2118]">{{ $activeSession->device?->device_name ?? 'another device' }}</strong>
                    (started {{ $activeSession->started_at?->diffForHumans() }}).
                @endif
            </p>

            <div class="flex flex-wrap justify-center gap-3 pt-2">
                <a href="{{ route('learn.player', [$course->slug, $lesson->slug, 'takeover' => 1]) }}" class="rdh-btn-gold">
                    End Previous Session &amp; Play Here
                </a>
                <a href="{{ route('student.dashboard') }}" class="rdh-btn-outline">
                    Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
