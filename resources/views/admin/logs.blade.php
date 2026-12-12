@extends('layouts.admin')

@section('title', 'Audit & Playback Logs')
@section('heading', 'Security Audit & Video Playback Logs')

@section('content')
<div class="grid lg:grid-cols-2 gap-6 text-xs">
    <div class="bg-white rounded-xl border border-stone-200 p-5">
        <h2 class="font-semibold text-sm mb-3">Administrative & Security Audit Logs</h2>
        <div class="divide-y divide-stone-100">
            @foreach($auditLogs as $log)
                <div class="py-2">
                    <div class="flex justify-between font-semibold">
                        <span>{{ $log->action }}</span>
                        <span class="text-stone-400">{{ $log->created_at->format('d M H:i:s') }}</span>
                    </div>
                    <div class="text-stone-500">User: {{ $log->user?->email ?? 'Guest/System' }} • IP: {{ $log->ip_address }}</div>
                </div>
            @endforeach
        </div>
        <div class="mt-3">{{ $auditLogs->links() }}</div>
    </div>

    <div class="bg-white rounded-xl border border-stone-200 p-5">
        <h2 class="font-semibold text-sm mb-3">Video Playback & Access Logs</h2>
        <div class="divide-y divide-stone-100">
            @foreach($playbackLogs as $pl)
                <div class="py-2">
                    <div class="flex justify-between font-semibold">
                        <span class="{{ $pl->event === 'access_denied' ? 'text-rose-700' : 'text-stone-900' }}">{{ $pl->event }}</span>
                        <span class="text-stone-400">{{ $pl->created_at->format('d M H:i:s') }}</span>
                    </div>
                    <div class="text-stone-500">
                        {{ $pl->user?->email ?? 'Anonymous' }} • Lesson #{{ $pl->lesson_id }} • IP: {{ $pl->ip_address }}
                    </div>
                </div>
            @endforeach
        </div>
        <div class="mt-3">{{ $playbackLogs->links() }}</div>
    </div>

    <div class="bg-white rounded-xl border border-stone-200 p-5 lg:col-span-2">
        <h2 class="font-semibold text-sm mb-3">Soft IP Change Monitoring Logs (Non-Blocking)</h2>
        <div class="divide-y divide-stone-100">
            @forelse($ipChangeLogs as $ipLog)
                <div class="py-2 flex flex-wrap justify-between gap-2">
                    <div>
                        <span class="font-semibold">{{ $ipLog->event }}</span>
                        <span class="text-stone-500 ml-2">{{ $ipLog->user?->email }} • {{ $ipLog->previous_ip }} &rarr; {{ $ipLog->current_ip }}</span>
                        @if($ipLog->alert_generated)
                            <span class="ml-2 px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">Risk Alert</span>
                        @endif
                    </div>
                    <span class="text-stone-400">{{ $ipLog->created_at->format('d M H:i:s') }}</span>
                </div>
            @empty
                <p class="text-stone-500 py-3">No IP changes recorded yet.</p>
            @endforelse
        </div>
        <div class="mt-3">{{ $ipChangeLogs->links() }}</div>
    </div>
</div>
@endsection
