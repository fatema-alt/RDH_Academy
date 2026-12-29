@php
    $popupId = $popupId ?? ('rdh-fg-' . uniqid());
    $heading = $heading ?? 'কোর্স কিনবেন কীভাবে?';
    $body = $body ?? 'কীভাবে কোর্স কিনবেন এবং Student Portal-এর মাধ্যমে ক্লাস করবেন, তা জানতে আমাদের ভিডিও গাইডটি দেখুন।';
    $ctaText = $ctaText ?? 'ভিডিও গাইড দেখুন ↓';
    $ctaUrl = trim((string) ($ctaUrl ?? '#course-guide-video'));
    $delayMs = max(0, (int) ($delayMs ?? 2000));
    $position = ($position ?? 'bottom-left') === 'bottom-right' ? 'bottom-right' : 'bottom-left';
    $bgStyle = $bgStyle ?? 'ivory';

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
    .rdh-fg-wrap {
        position: fixed;
        bottom: max(16px, env(safe-area-inset-bottom));
        left: 16px;
        right: auto;
        z-index: 35;
        max-width: min(360px, calc(100vw - 96px));
        opacity: 0;
        transform: translateX(-20px);
        pointer-events: none;
        transition: opacity .4s ease-out, transform .4s cubic-bezier(.2,.8,.2,1);
    }
    @media (min-width: 640px) {
        .rdh-fg-wrap {
            bottom: max(24px, env(safe-area-inset-bottom));
            left: 24px;
        }
    }
    .rdh-fg-wrap.is-visible {
        opacity: 1;
        transform: translateX(0);
        pointer-events: auto;
    }
</style>
@endonce

<aside id="{{ $popupId }}"
       role="status"
       aria-live="polite"
       class="rdh-fg-wrap">
    {{-- Expanded Card --}}
    <div data-rdh-fg-card="{{ $popupId }}"
         class="relative backdrop-blur-md border rounded-2xl shadow-[0_18px_45px_-12px_rgba(43,33,24,0.28)] overflow-hidden {{ $surfaceClass }}">
        <div class="h-1 w-full bg-gradient-to-r from-[#A8844A] via-[#DCC38B] to-[#A8844A]"></div>

        <button type="button"
                data-rdh-fg-min="{{ $popupId }}"
                aria-label="{{ __('Minimize') }}"
                title="{{ __('Minimize') }}"
                class="absolute top-2.5 right-2.5 w-7 h-7 rounded-full inline-flex items-center justify-center transition cursor-pointer {{ $closeBtnClass }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <path d="M5 12h14"/>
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

    {{-- Minimized Pill --}}
    <button type="button"
            data-rdh-fg-pill="{{ $popupId }}"
            aria-label="{{ $heading !== '' ? $heading : __('Open guide') }}"
            class="hidden items-center gap-2.5 pl-2 pr-3.5 py-2 rounded-full border backdrop-blur-md shadow-[0_12px_30px_-8px_rgba(43,33,24,0.32)] cursor-pointer transition hover:scale-[1.02] {{ $surfaceClass }}">
        <span class="rdh-play-pulse w-8 h-8 rounded-full border flex items-center justify-center shrink-0 {{ $iconBadgeClass }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="10"/>
                <polygon points="10 8 16 12 10 16 10 8" fill="currentColor" stroke="none"/>
            </svg>
        </span>
        <span class="text-xs font-semibold truncate max-w-[170px] {{ $titleClass }}">{{ $heading }}</span>
    </button>
</aside>

<script>
(function () {
    const popupId = @json($popupId);
    const delayMs = @json($delayMs);

    const init = () => {
        const toast = document.getElementById(popupId);
        if (!toast || toast.dataset.rdhBound) return;
        toast.dataset.rdhBound = '1';

        const card = toast.querySelector(`[data-rdh-fg-card="${popupId}"]`);
        const pill = toast.querySelector(`[data-rdh-fg-pill="${popupId}"]`);
        const minBtn = toast.querySelector(`[data-rdh-fg-min="${popupId}"]`);
        const ctaBtn = toast.querySelector(`[data-rdh-fg-cta="${popupId}"]`);

        const showToast = () => {
            toast.classList.add('is-visible');
        };

        const minimizeToast = () => {
            if (card) card.classList.add('hidden');
            if (pill) {
                pill.classList.remove('hidden');
                pill.classList.add('inline-flex');
            }
        };

        const expandToast = () => {
            if (pill) {
                pill.classList.add('hidden');
                pill.classList.remove('inline-flex');
            }
            if (card) card.classList.remove('hidden');
        };

        setTimeout(showToast, delayMs);

        if (minBtn) {
            minBtn.addEventListener('click', minimizeToast);
        }
        if (pill) {
            pill.addEventListener('click', expandToast);
        }

        if (ctaBtn && ctaBtn.tagName === 'BUTTON') {
            ctaBtn.addEventListener('click', function () {
                const targetId = ctaBtn.getAttribute('data-rdh-fg-target') || 'course-guide-video';
                let target = document.getElementById(targetId);
                if (!target) {
                    const mediaEl = document.querySelector('[data-rdh-video-section], section video, section iframe');
                    target = mediaEl ? (mediaEl.matches('section') ? mediaEl : mediaEl.closest('section')) : null;
                }
                if (target) {
                    target.classList.add('scroll-mt-24');
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
                minimizeToast();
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
