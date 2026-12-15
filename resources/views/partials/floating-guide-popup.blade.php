@php
    $popupId = $popupId ?? ('rdh-fg-' . uniqid());
    $heading = $heading ?? 'কোর্স কিনবেন কীভাবে?';
    $body = $body ?? 'কীভাবে কোর্স কিনবেন এবং Student Portal-এর মাধ্যমে ক্লাস করবেন, তা জানতে আমাদের ভিডিও গাইডটি দেখুন।';
    $ctaText = $ctaText ?? 'ভিডিও গাইড দেখুন ↓';
    $ctaUrl = trim((string) ($ctaUrl ?? '#course-guide-video'));
    $delayMs = max(0, (int) ($delayMs ?? 2000));
    $position = ($position ?? 'bottom-right') === 'bottom-left' ? 'bottom-left' : 'bottom-right';
    $bgStyle = $bgStyle ?? 'ivory';

    $posClass = $position === 'bottom-left'
        ? 'sm:left-6 sm:right-auto'
        : 'sm:left-auto sm:right-6';

    $surfaceClass = match ($bgStyle) {
        'champagne' => 'bg-[#F0E5D1]/95 border-[#A8844A]/45 text-[#2B2118]',
        'espresso' => 'bg-[#2B2118]/95 border-[#A8844A]/50 text-[#F3E8D4]',
        'marble' => 'rdh-marble-bg border-[#E3D2B4] text-[#2B2118]',
        default => 'bg-[#FFFDF9]/95 border-[#E3D2B4] text-[#2B2118]',
    };
    $titleClass = $bgStyle === 'espresso' ? 'text-[#FBF7F0]' : 'text-[#2B2118]';
    $bodyClass = $bgStyle === 'espresso' ? 'text-[#CDBB9C]' : 'text-[#7B6B58]';
    $closeBtnClass = $bgStyle === 'espresso'
        ? 'text-[#CDBB9C] hover:text-[#FBF7F0] hover:bg-[#3A2D21]'
        : 'text-[#7B6B58] hover:text-[#2B2118] hover:bg-[#F0E5D1]';
    $iconBadgeClass = $bgStyle === 'espresso'
        ? 'bg-[#3A2D21] border-[#DCC38B]/60 text-[#DCC38B]'
        : 'bg-[#2B2118] border-[#A8844A]/60 text-[#DCC38B]';
@endphp

@once
<style>
    @keyframes rdhPlayPulse {
        0%, 100% {
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(168, 132, 74, 0.4);
        }
        50% {
            transform: scale(1.04);
            box-shadow: 0 0 0 8px rgba(168, 132, 74, 0);
        }
    }
    .rdh-play-pulse {
        animation: rdhPlayPulse 2.8s ease-in-out infinite;
    }
</style>
@endonce

<aside id="{{ $popupId }}"
       role="status"
       aria-live="polite"
       class="fixed bottom-[max(1rem,env(safe-area-inset-bottom))] left-3 right-3 {{ $posClass }} sm:bottom-6 sm:w-[360px] z-30 opacity-0 translate-y-4 pointer-events-none transition-all duration-500 ease-out">
    <div class="relative backdrop-blur-md border rounded-2xl shadow-[0_18px_45px_-12px_rgba(43,33,24,0.28)] overflow-hidden {{ $surfaceClass }}">
        <div class="h-1 w-full bg-gradient-to-r from-[#A8844A] via-[#DCC38B] to-[#A8844A]"></div>

        <button type="button"
                data-rdh-fg-close="{{ $popupId }}"
                aria-label="নোটিফিকেশন বন্ধ করুন"
                class="absolute top-2.5 right-2.5 w-7 h-7 rounded-full inline-flex items-center justify-center transition cursor-pointer {{ $closeBtnClass }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M18 6 6 18M6 6l12 12"/>
            </svg>
        </button>

        <div class="p-3.5 sm:p-4 pr-9 flex items-start gap-3">
            <div class="shrink-0 mt-0.5">
                <div class="rdh-play-pulse w-10 h-10 sm:w-11 sm:h-11 rounded-full border flex items-center justify-center shadow-sm {{ $iconBadgeClass }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"/>
                        <polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none"/>
                    </svg>
                </div>
            </div>

            <div class="min-w-0 flex-1 space-y-1.5">
                @if($heading !== '')
                    <h3 class="font-sans text-[14px] sm:text-[15px] font-semibold leading-snug {{ $titleClass }}">
                        {{ $heading }}
                    </h3>
                @endif
                @if($body !== '')
                    <p class="text-[12px] sm:text-[12.5px] leading-relaxed {{ $bodyClass }}">
                        {{ $body }}
                    </p>
                @endif
                @if($ctaText !== '')
                    <div class="pt-1">
                        @if($ctaUrl !== '' && !str_starts_with($ctaUrl, '#'))
                            <a href="{{ $ctaUrl }}"
                               data-rdh-fg-cta="{{ $popupId }}"
                               class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-[#A8844A] hover:bg-[#8f6e3a] text-white text-[12px] font-medium tracking-wide shadow-sm transition cursor-pointer">
                                <span>{{ $ctaText }}</span>
                            </a>
                        @else
                            <button type="button"
                                    data-rdh-fg-cta="{{ $popupId }}"
                                    data-rdh-fg-target="{{ ltrim($ctaUrl ?: '#course-guide-video', '#') }}"
                                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-full bg-[#A8844A] hover:bg-[#8f6e3a] text-white text-[12px] font-medium tracking-wide shadow-sm transition cursor-pointer">
                                <span>{{ $ctaText }}</span>
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</aside>

<script>
(function () {
    const popupId = @json($popupId);
    const delayMs = @json($delayMs);

    const init = () => {
        const toast = document.getElementById(popupId);
        if (!toast || toast.dataset.rdhBound) return;
        toast.dataset.rdhBound = '1';

        const closeBtn = toast.querySelector(`[data-rdh-fg-close="${popupId}"]`);
        const ctaBtn = toast.querySelector(`[data-rdh-fg-cta="${popupId}"]`);
        let dismissed = false;

        const showToast = () => {
            if (dismissed) return;
            toast.classList.remove('opacity-0', 'translate-y-4', 'pointer-events-none');
            toast.classList.add('opacity-100', 'translate-y-0', 'pointer-events-auto');
        };

        const hideToast = () => {
            dismissed = true;
            toast.classList.remove('opacity-100', 'translate-y-0', 'pointer-events-auto');
            toast.classList.add('opacity-0', 'translate-y-4', 'pointer-events-none');
        };

        setTimeout(showToast, delayMs);

        if (closeBtn) {
            closeBtn.addEventListener('click', hideToast);
        }

        if (ctaBtn && ctaBtn.tagName === 'BUTTON') {
            ctaBtn.addEventListener('click', function () {
                const targetId = ctaBtn.getAttribute('data-rdh-fg-target') || 'course-guide-video';
                let target = document.getElementById(targetId);
                if (!target && targetId === 'course-guide-video') {
                    const mediaEl = document.querySelector('main section video, main section iframe');
                    target = mediaEl ? mediaEl.closest('section') : null;
                    if (target) {
                        target.id = 'course-guide-video';
                        target.classList.add('scroll-mt-24');
                    }
                }
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                hideToast();
            });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
