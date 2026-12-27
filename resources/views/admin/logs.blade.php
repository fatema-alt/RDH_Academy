@extends('layouts.admin')

@section('title', 'Audit & Playback Logs')
@section('heading', 'Security Audit & Video Playback Logs')

@section('content')
<div class="space-y-6 text-xs">
    {{-- System Health & Integration Status --}}
    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
        <div class="bg-white rounded-xl border border-stone-200 p-3.5"><div class="text-[10px] uppercase text-stone-500">Runtime</div><div class="font-semibold">PHP {{ $systemHealth['php_version'] }} / L{{ $systemHealth['laravel_version'] }}</div></div>
        <div class="bg-white rounded-xl border border-stone-200 p-3.5"><div class="text-[10px] uppercase text-stone-500">Database / Env</div><div class="font-semibold">{{ strtoupper($systemHealth['db_driver']) }} ({{ $systemHealth['environment'] }})</div></div>
        <div class="bg-white rounded-xl border border-stone-200 p-3.5"><div class="text-[10px] uppercase text-stone-500">Queue &amp; Jobs</div><div class="font-semibold">{{ strtoupper($systemHealth['queue_driver']) }} · {{ $systemHealth['pending_jobs'] }} pending</div></div>
        <div class="bg-white rounded-xl border border-stone-200 p-3.5"><div class="text-[10px] uppercase text-stone-500">Failed Jobs</div><div class="font-semibold {{ $systemHealth['failed_jobs'] > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $systemHealth['failed_jobs'] }} failed</div></div>
        <div class="bg-white rounded-xl border border-stone-200 p-3.5"><div class="text-[10px] uppercase text-stone-500">EPS Gateway</div><div class="font-semibold">{{ $systemHealth['eps_enabled'] ? 'Enabled (' . strtoupper($systemHealth['eps_mode']) . ')' : 'Disabled' }}</div></div>
    </div>

    {{-- Active Staff Sessions --}}
    <div class="bg-white rounded-xl border border-stone-200 p-4">
        <h2 class="font-semibold text-sm mb-2">Active Staff Sessions ({{ $staffSessions->count() }})</h2>
        <div class="divide-y divide-stone-100">
            @forelse($staffSessions as $ss)
                <div class="py-1.5 flex justify-between">
                    <span><strong>{{ $ss->user?->name }}</strong> ({{ $ss->user?->email }}) — {{ $ss->device_name }}</span>
                    <span class="text-stone-500">IP: {{ $ss->ip_address }} · {{ $ss->last_active_at?->diffForHumans() }}</span>
                </div>
            @empty
                <div class="text-stone-500">No active staff sessions recorded.</div>
            @endforelse
        </div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6 text-xs mt-6">
    <div class="bg-white rounded-xl border border-stone-200 p-5">
        <div class="flex items-center justify-between mb-3 gap-2">
            <h2 class="font-semibold text-sm">Administrative &amp; Security Audit Logs</h2>
            <form method="GET" action="{{ route('admin.logs') }}" class="flex gap-1">
                <input type="text" name="action" value="{{ $actionFilter }}" placeholder="Filter action..." class="rounded-lg border px-2 py-1 w-32">
                <button class="px-2.5 py-1 rounded-lg bg-amber-600 text-white font-semibold cursor-pointer">Filter</button>
            </form>
        </div>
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
