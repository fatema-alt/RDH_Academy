@extends('layouts.portal')

@section('title', $lesson->title . ' — ' . $course->title)

@section('content')

<div class="bg-[#0c0a09] text-stone-100 min-h-[75vh] py-6">
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-12 gap-6">
    <div class="lg:col-span-8 space-y-4">
        <div class="relative bg-black rounded-2xl overflow-hidden aspect-video select-none group" id="rdh-player-container" oncontextmenu="return false;">
            @php
                $isExternal = $lesson->video_provider !== 'local_private';
                $rawUrl = $lesson->video_path ?? '';
                $youtubeId = null;
                $embedUrl = null;
                if ($isExternal) {
                    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|live\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/', $rawUrl, $ym)) {
                        $youtubeId = $ym[1];
                    } elseif (preg_match('/vimeo\.com\/(\d+)/', $rawUrl, $vm)) {
                        $embedUrl = 'https://player.vimeo.com/video/' . $vm[1];
                    } elseif (in_array($lesson->video_provider, ['bunny', 'vimeo'], true) && str_contains($rawUrl, 'embed')) {
                        $embedUrl = $rawUrl;
                    }
                }
            @endphp

            @if($youtubeId)
                <div class="w-full h-full pointer-events-none" style="pointer-events: none;">
                    <div id="rdh-yt-player" class="w-full h-full"></div>
                </div>
                {{-- Transparent shield blocks YouTube native share/watch-later/logo clicks --}}
                <div id="rdh-yt-shield" class="absolute inset-0 z-10 cursor-pointer flex items-center justify-center" style="z-index: 10;">
                    <div id="rdh-yt-center-play" class="w-16 h-16 rounded-full bg-amber-500/90 text-stone-950 flex items-center justify-center shadow-2xl transition hover:scale-105">
                        <svg class="w-7 h-7 ml-1" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                    </div>
                </div>
                {{-- Custom RDH Controls (solid bar covers YouTube bottom-left Share/Clock & bottom-right logo) --}}
                <div id="rdh-yt-controls" class="absolute inset-x-0 bottom-0 z-30 bg-stone-950 border-t border-stone-800/80 px-4 py-2.5 space-y-2" style="z-index: 30; background-color: #0c0a09;">
                    <div id="rdh-yt-seek-track" class="relative h-2 bg-stone-700/80 rounded-full cursor-pointer overflow-hidden" title="You can rewind, forward skipping is disabled">
                        <div id="rdh-yt-watched-bar" class="absolute inset-y-0 left-0 bg-stone-500/50 rounded-full" style="width: 0%"></div>
                        <div id="rdh-yt-progress-bar" class="absolute inset-y-0 left-0 bg-amber-500 rounded-full" style="width: 0%"></div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-stone-200">
                        <div class="flex items-center gap-3">
                            <button type="button" id="rdh-yt-play-btn" class="p-1.5 rounded-lg hover:bg-white/10 transition" title="Play / Pause">
                                <svg id="rdh-icon-play" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                <svg id="rdh-icon-pause" class="w-4 h-4 hidden" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                            </button>
                            <button type="button" id="rdh-yt-rewind-btn" class="px-2 py-1 rounded-lg hover:bg-white/10 transition font-mono text-[11px]" title="Rewind 10s">-10s</button>
                            <span id="rdh-yt-time-label" class="font-mono text-[11px] text-stone-300">00:00 / 00:00</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" id="rdh-yt-mute-btn" class="p-1.5 rounded-lg hover:bg-white/10 transition" title="Mute / Unmute">
                                <svg id="rdh-icon-vol" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5zm4.54 3.46a5 5 0 0 1 0 7.07m2.83-9.9a9 9 0 0 1 0 12.73"/></svg>
                                <svg id="rdh-icon-mute" class="w-4 h-4 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5L6 9H2v6h4l5 4V5zm12 4l-6 6m0-6l6 6"/></svg>
                            </button>
                            <button type="button" id="rdh-yt-fs-btn" class="p-1.5 rounded-lg hover:bg-white/10 transition" title="Fullscreen">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4h4M20 8V4h-4M4 16v4h4m12-4v4h-4"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            @elseif($embedUrl)
                <iframe src="{{ $embedUrl }}" class="w-full h-full" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen></iframe>
            @else
                <video
                    id="rdh-video"
                    class="w-full h-full"
                    controls
                    controlsList="nodownload noplaybackrate"
                    disablePictureInPicture
                    oncontextmenu="return false;"
                    data-resume="{{ $currentProgress?->last_position_seconds ?? 0 }}"
                >
                    <source src="{{ $isExternal ? $rawUrl : $streamUrl }}" type="video/mp4">
                    Your browser does not support protected HTML5 video playback.
                </video>
            @endif

            {{-- Dynamic Moving Learner Watermark Overlay --}}
            <div id="rdh-watermark"
                 class="pointer-events-none absolute z-20 px-3 py-1 rounded bg-black/40 text-white/75 text-xs font-mono tracking-wide transition-all duration-1000"
                 style="top: 12%; left: 10%;">
                {{ $watermark['label'] }} • <span id="rdh-wm-time">{{ $watermark['timestamp'] }}</span>
            </div>
        </div>

        <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-5 flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-xs text-amber-400 font-semibold">{{ $course->title }}</div>
                <h1 class="font-serif text-2xl font-bold text-white">{{ $lesson->title }}</h1>
                <p class="text-sm text-stone-400 mt-1">{{ $lesson->description }}</p>
            </div>
            <button id="mark-complete-btn"
                    class="px-4 py-2 rounded-xl text-xs font-bold {{ $currentProgress?->is_completed ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-stone-950 hover:bg-amber-400' }}">
                {{ $currentProgress?->is_completed ? '✓ ' . __('Completed') : __('Mark Lesson Complete') }}
            </button>
            <form method="POST" action="{{ route('learn.session.end', $playbackSession) }}">
                @csrf
                <button class="px-3 py-2 rounded-xl border border-stone-700 text-stone-300 text-xs font-semibold hover:bg-stone-800">{{ __('End Playback') }}</button>
            </form>
        </div>

        @if($course->drive_link)
            <div class="rounded-2xl bg-stone-900/90 border border-amber-500/40 p-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] uppercase tracking-wider text-amber-400 font-semibold">{{ __('Course Resources') }}</div>
                    <div class="font-semibold text-sm text-white mt-0.5">{{ $course->drive_link_title ?: __('Course Product List & Drive Resources') }}</div>
                </div>
                <a href="{{ route('learn.course.drive', $course->slug) }}" target="_blank" rel="noopener noreferrer"
                   class="px-4 py-2 rounded-xl bg-amber-500 text-stone-950 text-xs font-bold hover:bg-amber-400 transition">
                    {{ __('Open Google Drive') }} &nearr;
                </a>
            </div>
        @endif

        @if($lesson->resources->isNotEmpty())
            <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-5">
                <h2 class="font-semibold text-sm text-white mb-3">{{ __('Controlled Lesson Resources') }}</h2>
                <div class="space-y-2">
                    @foreach($lesson->resources as $res)
                        @php($isExternalLink = in_array($res->file_type, ['drive', 'link'], true) || filter_var($res->file_path, FILTER_VALIDATE_URL))
                        <div class="flex items-center justify-between p-3 rounded-xl bg-stone-950 border border-stone-800 text-sm">
                            <span class="text-stone-200">{{ $res->title }} ({{ strtoupper($res->file_type) }})</span>
                            @if($isExternalLink)
                                <a href="{{ route('learn.resource.download', $res) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-amber-400 hover:underline">{{ __('Open Drive / Link') }} &nearr;</a>
                            @else
                                <a href="{{ route('learn.resource.download', $res) }}" class="text-xs font-semibold text-amber-400 hover:underline">{{ __('Download Licensed Copy') }}</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="rounded-xl bg-amber-500/10 border border-amber-500/30 p-4 text-xs text-amber-200">
            <strong>{{ __('Content Security Notice:') }}</strong> {{ __('Playback uses short-lived signed tokens (expires :time), concurrent session limits, and a dynamic learner watermark. While we actively deter unauthorized sharing, no website can guarantee screen recording is 100% impossible.', ['time' => $token->expires_at->format('H:i:s')]) }}
        </div>
    </div>

    <aside class="lg:col-span-4 space-y-4 h-fit">
        {{-- Video Completion Progress Card beside the video --}}
        <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-4 space-y-2.5">
            <div class="flex items-center justify-between">
                <span class="text-xs font-bold uppercase tracking-wider text-stone-400">{{ __('Video Completion') }}</span>
                <span id="rdh-video-pct" class="text-sm font-bold text-amber-400">{{ $currentProgress?->is_completed ? '100%' : '0%' }}</span>
            </div>
            <div class="h-2.5 w-full rounded-full bg-stone-800 overflow-hidden">
                <div id="rdh-video-bar" class="h-full bg-gradient-to-r from-amber-500 to-emerald-400 rounded-full transition-all duration-300"
                     style="width: {{ $currentProgress?->is_completed ? '100' : '0' }}%"></div>
            </div>
            <div class="flex items-center justify-between text-[11px] text-stone-400">
                <span id="rdh-video-time" class="font-mono">00:00 / {{ $lesson->formattedDuration() }}</span>
                <span class="text-stone-500">{{ __('Forward skip disabled') }}</span>
            </div>
        </div>

        <div class="rounded-2xl bg-stone-900/90 border border-stone-800 p-4 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-serif text-lg font-bold text-white">{{ __('Course Curriculum') }}</h2>
            @if($enrollment)
                <span class="text-xs font-semibold text-amber-400">{{ $enrollment->completionPercentage() }}%</span>
            @endif
        </div>

        <div class="space-y-3">
            @foreach($course->modules as $module)
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-stone-400 mb-1.5">{{ $module->title }}</div>
                    <ul class="space-y-1">
                        @foreach($module->lessons as $item)
                            @php($done = $progressMap->get($item->id)?->is_completed)
                            <li>
                                <a href="{{ route('learn.player', [$course->slug, $item->slug]) }}"
                                   class="flex items-center justify-between px-3 py-2 rounded-xl text-xs {{ $item->id === $lesson->id ? 'bg-amber-500 text-stone-950 font-bold' : 'hover:bg-stone-800 text-stone-300' }}">
                                    <span>{{ $done ? '✓ ' : '' }}{{ $item->title }}</span>
                                    <span>{{ $item->formattedDuration() }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
        </div>
    </aside>
</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('rdh-player-container');
    const video = document.getElementById('rdh-video');
    const watermark = document.getElementById('rdh-watermark');
    const wmTime = document.getElementById('rdh-wm-time');
    const completeBtn = document.getElementById('mark-complete-btn');
    const progressUrl = @json(route('learn.progress', $lesson));
    const csrf = @json(csrf_token());

    const sidePct = document.getElementById('rdh-video-pct');
    const sideBar = document.getElementById('rdh-video-bar');
    const sideTime = document.getElementById('rdh-video-time');
    const resumeAt = {{ (int) ($currentProgress?->last_position_seconds ?? 0) }};
    let maxWatched = resumeAt;
    let currentPos = resumeAt;

    const fmtTime = (sec) => {
        const s = Math.max(0, Math.floor(sec || 0));
        const m = Math.floor(s / 60);
        const r = s % 60;
        return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
    };

    const updateCompletionUI = (cur, dur) => {
        if (!dur || dur <= 0) return;
        const watchedPct = Math.min(100, Math.round((Math.max(maxWatched, cur) / dur) * 100));
        if (sidePct) sidePct.textContent = watchedPct + '%';
        if (sideBar) sideBar.style.width = watchedPct + '%';
        if (sideTime) sideTime.textContent = fmtTime(cur) + ' / ' + fmtTime(dur);
    };

    const sendProgress = async (completed = false, posOverride = null) => {
        const pos = posOverride !== null ? Math.floor(posOverride) : Math.floor(currentPos || 0);
        const res = await fetch(progressUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: JSON.stringify({
                position_seconds: pos,
                completed: completed
            })
        });
        if (res.ok) {
            const data = await res.json();
            if (data.is_completed) {
                completeBtn.textContent = @json('✓ ' . __('Completed'));
                completeBtn.classList.remove('bg-stone-900');
                completeBtn.classList.add('bg-emerald-700');
                if (sidePct) sidePct.textContent = '100%';
                if (sideBar) sideBar.style.width = '100%';
                if (completed && window.rdhToast) {
                    window.rdhToast(@json(__('Lesson marked as completed!')));
                }
            }
        }
    };

    // HTML5 Video: resume + no forward seeking + completion bar
    if (video) {
        video.addEventListener('loadedmetadata', () => {
            if (resumeAt > 0 && resumeAt < video.duration) {
                video.currentTime = resumeAt;
            }
            updateCompletionUI(video.currentTime, video.duration);
        }, { once: true });

        video.addEventListener('timeupdate', () => {
            if (!video.seeking && video.currentTime <= maxWatched + 1.5) {
                maxWatched = Math.max(maxWatched, video.currentTime);
            } else if (video.currentTime > maxWatched + 1.5) {
                video.currentTime = maxWatched;
            }
            currentPos = video.currentTime;
            updateCompletionUI(video.currentTime, video.duration);
        });

        video.addEventListener('seeking', () => {
            if (video.currentTime > maxWatched + 1.5) {
                video.currentTime = maxWatched;
            }
        });

        video.addEventListener('ended', () => {
            maxWatched = video.duration || maxWatched;
            updateCompletionUI(maxWatched, video.duration);
            sendProgress(true, maxWatched);
        });
    }

    // YouTube Chromeless Player (removes Share, Watch Later, YouTube logo, and blocks forward seeking)
    const ytId = @json($youtubeId);
    if (ytId) {
        const shield = document.getElementById('rdh-yt-shield');
        const centerPlay = document.getElementById('rdh-yt-center-play');
        const playBtn = document.getElementById('rdh-yt-play-btn');
        const iconPlay = document.getElementById('rdh-icon-play');
        const iconPause = document.getElementById('rdh-icon-pause');
        const rewindBtn = document.getElementById('rdh-yt-rewind-btn');
        const muteBtn = document.getElementById('rdh-yt-mute-btn');
        const iconVol = document.getElementById('rdh-icon-vol');
        const iconMute = document.getElementById('rdh-icon-mute');
        const fsBtn = document.getElementById('rdh-yt-fs-btn');
        const seekTrack = document.getElementById('rdh-yt-seek-track');
        const progBar = document.getElementById('rdh-yt-progress-bar');
        const watchedBar = document.getElementById('rdh-yt-watched-bar');
        const timeLabel = document.getElementById('rdh-yt-time-label');

        let ytPlayer = null;
        let lastSavedAt = 0;

        const setPlayingUI = (playing) => {
            iconPlay?.classList.toggle('hidden', playing);
            iconPause?.classList.toggle('hidden', !playing);
            centerPlay?.classList.toggle('hidden', playing);
        };

        const togglePlay = () => {
            if (!ytPlayer || typeof ytPlayer.getPlayerState !== 'function') return;
            const state = ytPlayer.getPlayerState();
            if (state === YT.PlayerState.PLAYING) {
                ytPlayer.pauseVideo();
            } else {
                ytPlayer.playVideo();
            }
        };

        shield?.addEventListener('click', togglePlay);
        playBtn?.addEventListener('click', togglePlay);

        rewindBtn?.addEventListener('click', () => {
            if (!ytPlayer) return;
            const t = Math.max(0, (ytPlayer.getCurrentTime() || 0) - 10);
            ytPlayer.seekTo(t, true);
        });

        muteBtn?.addEventListener('click', () => {
            if (!ytPlayer) return;
            if (ytPlayer.isMuted()) {
                ytPlayer.unMute();
                iconVol?.classList.remove('hidden');
                iconMute?.classList.add('hidden');
            } else {
                ytPlayer.mute();
                iconVol?.classList.add('hidden');
                iconMute?.classList.remove('hidden');
            }
        });

        fsBtn?.addEventListener('click', () => {
            if (!document.fullscreenElement) {
                container?.requestFullscreen?.();
            } else {
                document.exitFullscreen?.();
            }
        });

        seekTrack?.addEventListener('click', (e) => {
            if (!ytPlayer) return;
            const dur = ytPlayer.getDuration() || 0;
            if (dur <= 0) return;
            const rect = seekTrack.getBoundingClientRect();
            const ratio = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
            const target = ratio * dur;
            // Only allow seeking backward or within already-watched range
            if (target <= maxWatched) {
                ytPlayer.seekTo(target, true);
            } else {
                ytPlayer.seekTo(maxWatched, true);
            }
        });

        window.onYouTubeIframeAPIReady = () => {
            ytPlayer = new YT.Player('rdh-yt-player', {
                width: '100%',
                height: '100%',
                videoId: ytId,
                playerVars: {
                    controls: 0,
                    disablekb: 1,
                    fs: 0,
                    rel: 0,
                    iv_load_policy: 3,
                    modestbranding: 1,
                    playsinline: 1,
                    origin: window.location.origin,
                },
                events: {
                    onReady: (e) => {
                        const dur = e.target.getDuration() || 0;
                        if (resumeAt > 0 && dur > 0 && resumeAt < dur) {
                            e.target.seekTo(resumeAt, true);
                        }
                        updateCompletionUI(resumeAt, dur);
                        if (timeLabel) timeLabel.textContent = fmtTime(resumeAt) + ' / ' + fmtTime(dur);
                    },
                    onStateChange: (e) => {
                        setPlayingUI(e.data === YT.PlayerState.PLAYING);
                        if (e.data === YT.PlayerState.ENDED) {
                            const dur = ytPlayer.getDuration() || maxWatched;
                            maxWatched = dur;
                            updateCompletionUI(dur, dur);
                            sendProgress(true, dur);
                        }
                    }
                }
            });
        };

        const tag = document.createElement('script');
        tag.src = 'https://www.youtube.com/iframe_api';
        document.head.appendChild(tag);

        setInterval(() => {
            if (!ytPlayer || typeof ytPlayer.getCurrentTime !== 'function') return;
            const dur = ytPlayer.getDuration() || 0;
            if (dur <= 0) return;
            let cur = ytPlayer.getCurrentTime() || 0;

            // Block any forward jump beyond maxWatched
            if (cur > maxWatched + 1.5) {
                ytPlayer.seekTo(maxWatched, true);
                cur = maxWatched;
            } else if (ytPlayer.getPlayerState() === YT.PlayerState.PLAYING) {
                maxWatched = Math.max(maxWatched, cur);
            }

            currentPos = cur;
            const curPct = Math.min(100, (cur / dur) * 100);
            const maxPct = Math.min(100, (maxWatched / dur) * 100);
            if (progBar) progBar.style.width = curPct + '%';
            if (watchedBar) watchedBar.style.width = maxPct + '%';
            if (timeLabel) timeLabel.textContent = fmtTime(cur) + ' / ' + fmtTime(dur);
            updateCompletionUI(cur, dur);

            if (ytPlayer.getPlayerState() === YT.PlayerState.PLAYING && Date.now() - lastSavedAt > 15000) {
                lastSavedAt = Date.now();
                sendProgress(false, cur);
            }
        }, 500);
    }

    // Dynamic moving watermark every 6 seconds
    setInterval(() => {
        const top = 10 + Math.floor(Math.random() * 72);
        const left = 8 + Math.floor(Math.random() * 55);
        watermark.style.top = top + '%';
        watermark.style.left = left + '%';
        const now = new Date();
        wmTime.textContent = now.toISOString().slice(0, 16).replace('T', ' ');
    }, 6000);

    completeBtn.addEventListener('click', () => sendProgress(true));

    // Playback session heartbeat every 30s (IP-agnostic, handles abandoned session cleanup)
    const heartbeatUrl = @json(route('learn.session.heartbeat', $playbackSession));
    setInterval(() => {
        fetch(heartbeatUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
        });
    }, 30000);
});
</script>
@endsection
