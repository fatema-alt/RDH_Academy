@php
    $rdhSoundEnabled = \App\Models\Setting::getValue('notification_sound_enabled', '1') === '1';
    $rdhSoundPath = \App\Models\Setting::getValue('notification_sound_path');
    $rdhSoundUrl = ($rdhSoundPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($rdhSoundPath))
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($rdhSoundPath)
        : null;
@endphp
<script>
(() => {
    const soundEnabled = @json($rdhSoundEnabled);
    const soundUrl = @json($rdhSoundUrl);
    const pollUrl = @json($pollUrl);
    const userId = @json($userId);
    const maxBadge = @json($maxBadge ?? 99);
    const storageKey = 'rdh_notif_state_' + userId;

    let audioCtx = null;
    let currentLatestId = Number(@json((int) $initialLatestId));
    let currentAlertsCount = Number(@json((int) $initialAlertsCount));

    const getAudioContext = () => {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return null;
        if (!audioCtx) audioCtx = new Ctx();
        if (audioCtx.state === 'suspended') {
            audioCtx.resume().catch(() => {});
        }
        return audioCtx;
    };

    const playDefaultChime = () => {
        const ctx = getAudioContext();
        if (!ctx) return;
        const now = ctx.currentTime;
        const notes = [880, 1174.66];
        notes.forEach((freq, idx) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, now + idx * 0.11);
            gain.gain.setValueAtTime(0.0001, now + idx * 0.11);
            gain.gain.exponentialRampToValueAtTime(0.14, now + idx * 0.11 + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + idx * 0.11 + 0.28);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + idx * 0.11);
            osc.stop(now + idx * 0.11 + 0.3);
        });
    };

    window.rdhPlayNotificationSound = (force = false) => {
        if (!force && !soundEnabled) return;
        if (soundUrl) {
            try {
                const audio = new Audio(soundUrl);
                audio.volume = 0.85;
                const p = audio.play();
                if (p && typeof p.catch === 'function') {
                    p.catch(() => playDefaultChime());
                }
                return;
            } catch (e) {
                playDefaultChime();
                return;
            }
        }
        playDefaultChime();
    };

    const unlockAudio = () => {
        getAudioContext();
        document.removeEventListener('pointerdown', unlockAudio);
        document.removeEventListener('keydown', unlockAudio);
    };
    document.addEventListener('pointerdown', unlockAudio, { once: true });
    document.addEventListener('keydown', unlockAudio, { once: true });

    const saveState = () => {
        try {
            localStorage.setItem(storageKey, JSON.stringify({
                latestId: currentLatestId,
                alertsCount: currentAlertsCount,
            }));
        } catch (e) {}
    };

    const updateBadge = (count) => {
        const badge = document.getElementById('rdh-notif-badge');
        if (!badge) return;
        if (count > 0) {
            badge.textContent = count > maxBadge ? (maxBadge + '+') : String(count);
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    };

    try {
        const prev = JSON.parse(localStorage.getItem(storageKey) || 'null');
        if (prev && ((currentLatestId > Number(prev.latestId || 0)) || (currentAlertsCount > Number(prev.alertsCount || 0))) && currentAlertsCount > 0) {
            window.rdhPlayNotificationSound(false);
        }
    } catch (e) {}
    saveState();

    const poll = () => {
        if (document.visibilityState !== 'visible') return;
        fetch(pollUrl, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then((res) => res.ok ? res.json() : null)
            .then((data) => {
                if (!data) return;
                const nextLatestId = Number(data.latest_id || 0);
                const nextAlertsCount = Number(data.alerts_count ?? data.unread_count ?? 0);
                const hasNew = (nextLatestId > currentLatestId) || (nextAlertsCount > currentAlertsCount);

                currentLatestId = Math.max(currentLatestId, nextLatestId);
                currentAlertsCount = nextAlertsCount;
                updateBadge(nextAlertsCount);
                saveState();

                if (hasNew && nextAlertsCount > 0) {
                    window.rdhPlayNotificationSound(false);
                }
            })
            .catch(() => {});
    };

    setInterval(poll, 15000);
})();
</script>
