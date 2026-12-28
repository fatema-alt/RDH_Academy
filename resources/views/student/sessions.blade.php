@extends('layouts.portal')

@section('title', __('Device & Security — RDH Academy'))

@section('content')
<div class="rdh-marble-bg min-h-[78vh] py-10">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
        <div>
            <span class="text-[11px] font-medium uppercase tracking-[0.2em] text-[#A8844A] block mb-1">{{ __('Security') }}</span>
            <h1 class="font-serif text-[clamp(28px,4vw,42px)] font-medium text-[#2B2118]">{{ __('Device & Security') }}</h1>
            <p class="text-sm text-[#7B6B58] mt-1">
                {!! __('Up to :max registered devices and :active active video playback session are permitted. Normal Wi-Fi / mobile data IP changes never interrupt your access.', ['max' => '<strong class="text-[#A8844A]">' . $maxDevices . '</strong>', 'active' => '<strong class="text-[#A8844A]">1</strong>']) !!}
            </p>
        </div>

        <section class="space-y-3">
            <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ __('Registered Devices') }} ({{ $registeredDevices->count() }}/{{ $maxDevices }})</h2>
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] divide-y divide-[#E3D2B4]">
                @forelse($registeredDevices as $dev)
                    <div class="p-4 flex flex-wrap items-center justify-between gap-4 text-sm">
                        <div>
                            <div class="font-medium text-[#2B2118]">
                                {{ $dev->device_name }}
                                @if($dev->id === $currentDeviceId)
                                    <span class="ml-2 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">{{ __('This Device') }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-[#7B6B58] mt-1">
                                {{ __('Registered:') }} {{ $dev->registered_at?->format('d M Y, H:i') }} &middot; {{ __('Last activity:') }} {{ $dev->last_active_at?->diffForHumans() }}
                                @if($dev->last_ip) &middot; {{ __('Last IP (audit):') }} {{ $dev->last_ip }} @endif
                            </div>
                        </div>
                        @if($removalAllowed)
                            <form method="POST" action="{{ route('student.devices.remove', $dev) }}" onsubmit="return rdhConfirmForm(event, @js(__('Remove this registered device?')));">
                                @csrf @method('DELETE')
                                <button class="px-3.5 py-1.5 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium hover:bg-rose-100 cursor-pointer">
                                    {{ __('Remove Device') }}
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="p-6 text-xs text-[#7B6B58]">{{ __('No registered devices yet.') }}</div>
                @endforelse
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ __('Active Video Playback Sessions') }} ({{ $activePlaybackSessions->count() }})</h2>
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] divide-y divide-[#E3D2B4]">
                @forelse($activePlaybackSessions as $ps)
                    <div class="p-4 flex flex-wrap items-center justify-between gap-4 text-sm">
                        <div>
                            <div class="font-medium text-[#A8844A]">{{ $ps->lesson?->title ?? __('Lesson') }}</div>
                            <div class="text-xs text-[#7B6B58] mt-0.5">
                                {{ __('Device:') }} {{ $ps->device?->device_name ?? __('Active browser') }} &middot; {{ __('Started:') }} {{ $ps->started_at?->diffForHumans() }} &middot; {{ __('Expires:') }} {{ $ps->expires_at?->diffForHumans() }}
                            </div>
                        </div>
                        <form method="POST" action="{{ route('student.playback.end', $ps) }}">
                            @csrf
                            <button class="rdh-btn-gold cursor-pointer">
                                {{ __('End Playback Session') }}
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-6 text-xs text-[#7B6B58]">{{ __('No active video playback sessions right now.') }}</div>
                @endforelse
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-serif text-2xl font-medium text-[#2B2118]">{{ __('Active Login Sessions') }}</h2>
            <div class="bg-[#FFFDF9] border border-[#E3D2B4] divide-y divide-[#E3D2B4]">
                @foreach($sessions as $s)
                    <div class="p-4 flex items-center justify-between gap-4 text-sm">
                        <div>
                            <div class="font-medium text-[#2B2118]">
                                {{ $s->device_name }}
                                @if($s->session_id === $currentSessionId)
                                    <span class="ml-2 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">{{ __('Current Session') }}</span>
                                @endif
                                @if(!$s->is_active)
                                    <span class="ml-2 px-2.5 py-0.5 rounded-full bg-[#F0E5D1] text-[#7B6B58] text-xs">{{ __('Signed Out') }}</span>
                                @endif
                            </div>
                            <div class="text-xs text-[#7B6B58] mt-0.5">{{ __('IP (audit):') }} {{ $s->ip_address }} &middot; {{ __('Last active:') }} {{ $s->last_active_at?->diffForHumans() }}</div>
                        </div>
                        @if($s->is_active && $s->session_id !== $currentSessionId)
                            <form method="POST" action="{{ route('student.sessions.revoke', $s) }}">
                                @csrf @method('DELETE')
                                <button class="px-3.5 py-1.5 bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium hover:bg-rose-100 cursor-pointer">{{ __('Remote Logout') }}</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
