@extends('layouts.portal')

@section('title', 'Device & Security — RDH Academy')

@section('content')
<div class="bg-[#0c0a09] text-stone-100 min-h-[75vh] py-8">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div>
            <h1 class="font-serif text-3xl font-bold text-white">Device &amp; Security</h1>
            <p class="text-sm text-stone-400 mt-1">
                Up to <strong class="text-amber-400">{{ $maxDevices }}</strong> registered devices and <strong class="text-amber-400">1</strong> active video playback session are permitted. Normal Wi-Fi / mobile data IP changes never interrupt your access.
            </p>
        </div>

        {{-- Registered Devices --}}
        <section class="space-y-3">
            <h2 class="font-serif text-xl font-bold text-white">Registered Devices ({{ $registeredDevices->count() }}/{{ $maxDevices }})</h2>
            <div class="rounded-2xl bg-stone-900/90 border border-stone-800 divide-y divide-stone-800">
                @forelse($registeredDevices as $dev)
                    <div class="p-4 flex flex-wrap items-center justify-between gap-4 text-sm">
                        <div>
                            <div class="font-semibold text-white">
                                {{ $dev->device_name }}
                                @if($dev->id === $currentDeviceId)
                                    <span class="ml-2 px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-xs">This Device</span>
                                @endif
                            </div>
                            <div class="text-xs text-stone-400 mt-1">
                                Registered: {{ $dev->registered_at?->format('d M Y, H:i') }} • Last activity: {{ $dev->last_active_at?->diffForHumans() }}
                                @if($dev->last_ip) • Last IP (audit): {{ $dev->last_ip }} @endif
                            </div>
                        </div>
                        @if($removalAllowed)
                            <form method="POST" action="{{ route('student.devices.remove', $dev) }}" onsubmit="return rdhConfirmForm(event, 'Remove this registered device?');">
                                @csrf @method('DELETE')
                                <button class="px-3 py-1.5 rounded-lg bg-rose-500/20 border border-rose-500/30 text-rose-300 text-xs font-semibold hover:bg-rose-500/30">
                                    Remove Device
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="p-6 text-xs text-stone-400">No registered devices yet.</div>
                @endforelse
            </div>
        </section>

        {{-- Active Playback Sessions --}}
        <section class="space-y-3">
            <h2 class="font-serif text-xl font-bold text-white">Active Video Playback Sessions ({{ $activePlaybackSessions->count() }})</h2>
            <div class="rounded-2xl bg-stone-900/90 border border-stone-800 divide-y divide-stone-800">
                @forelse($activePlaybackSessions as $ps)
                    <div class="p-4 flex flex-wrap items-center justify-between gap-4 text-sm">
                        <div>
                            <div class="font-semibold text-amber-400">{{ $ps->lesson?->title ?? 'Lesson' }}</div>
                            <div class="text-xs text-stone-400 mt-0.5">
                                Device: {{ $ps->device?->device_name ?? 'Active browser' }} • Started: {{ $ps->started_at?->diffForHumans() }} • Expires: {{ $ps->expires_at?->diffForHumans() }}
                            </div>
                        </div>
                        <form method="POST" action="{{ route('student.playback.end', $ps) }}">
                            @csrf
                            <button class="px-3 py-1.5 rounded-lg bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400">
                                End Playback Session
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-6 text-xs text-stone-400">No active video playback sessions right now.</div>
                @endforelse
            </div>
        </section>

        {{-- Browser Login Sessions --}}
        <section class="space-y-3">
            <h2 class="font-serif text-xl font-bold text-white">Active Login Sessions</h2>
            <div class="rounded-2xl bg-stone-900/90 border border-stone-800 divide-y divide-stone-800">
                @foreach($sessions as $s)
                    <div class="p-4 flex items-center justify-between gap-4 text-sm">
                        <div>
                            <div class="font-semibold text-white">
                                {{ $s->device_name }}
                                @if($s->session_id === $currentSessionId)
                                    <span class="ml-2 px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-xs">Current Session</span>
                                @endif
                                @if(!$s->is_active)
                                    <span class="ml-2 px-2 py-0.5 rounded-full bg-stone-800 text-stone-400 text-xs">Signed Out</span>
                                @endif
                            </div>
                            <div class="text-xs text-stone-400 mt-0.5">IP (audit): {{ $s->ip_address }} • Last active: {{ $s->last_active_at?->diffForHumans() }}</div>
                        </div>
                        @if($s->is_active && $s->session_id !== $currentSessionId)
                            <form method="POST" action="{{ route('student.sessions.revoke', $s) }}">
                                @csrf @method('DELETE')
                                <button class="px-3 py-1.5 rounded-lg bg-rose-500/20 border border-rose-500/30 text-rose-300 text-xs font-semibold hover:bg-rose-500/30">Remote Logout</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
