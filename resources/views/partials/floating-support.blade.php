@php
    $rawContactPhone = trim((string) (\App\Models\Setting::getValue('support_phone') ?: \App\Models\Setting::getValue('contact_phone', '01816692116')));
    $firstPhoneSegment = trim((string) (preg_split('/[|·,]/', $rawContactPhone)[0] ?? $rawContactPhone));
    $telHref = preg_replace('/[^0-9+]/', '', $firstPhoneSegment) ?: '01816692116';

    $rawWhatsapp = trim((string) (\App\Models\Setting::getValue('whatsapp_number') ?: $telHref));
    $waDigits = preg_replace('/[^0-9]/', '', $rawWhatsapp);
    if (str_starts_with($waDigits, '0') && strlen($waDigits) === 11) {
        $waDigits = '88' . $waDigits;
    }
    $whatsappHref = $waDigits !== '' ? 'https://wa.me/' . $waDigits : '#';

    $rawMessenger = trim((string) \App\Models\Setting::getValue('messenger_url', ''));
    if ($rawMessenger !== '') {
        $messengerHref = $rawMessenger;
    } else {
        $fbUrl = trim((string) \App\Models\Setting::getValue('facebook_url', 'https://www.facebook.com/rdhacademyofbeautification'));
        if (preg_match('#facebook\.com/([^/?\#]+)#i', $fbUrl, $m)) {
            $messengerHref = 'https://m.me/' . $m[1];
        } else {
            $messengerHref = 'https://m.me/rdhacademyofbeautification';
        }
    }
@endphp

@once
<style>
    @keyframes rdhSupportRing {
        from { transform: scale(1); opacity: .8; }
        to { transform: scale(1.7); opacity: 0; }
    }
    .rdh-sup-m {
        transition: all .35s cubic-bezier(.2,.8,.2,1);
    }
    .rdh-sup-ring {
        animation: rdhSupportRing 1.2s ease-out 2;
    }
    #rdh-floating-support {
        position: fixed;
        right: 24px;
        bottom: max(24px, env(safe-area-inset-bottom));
        z-index: 50;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 12px;
    }
    @media (max-width: 639px) {
        #rdh-floating-support {
            right: 16px;
            bottom: max(16px, env(safe-area-inset-bottom));
        }
    }
    #rdh-floating-support #rdh-support-menu {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 12px;
    }
    #rdh-floating-support .rdh-sup-pill {
        visibility: hidden;
        opacity: 0;
        transform: translateY(16px);
        pointer-events: none;
        padding: 12px 22px;
        border-radius: 99px;
        background: #1F1712;
        border: 1px solid #A8834A;
        color: #F5E9D3;
        font-family: 'Hind Siliguri', sans-serif;
        font-size: 14px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 9px;
        box-shadow: 0 10px 25px rgba(0,0,0,.32);
        white-space: nowrap;
        text-decoration: none;
    }
    #rdh-floating-support .rdh-sup-pill:hover {
        color: #fff;
        border-color: #DCC28C;
    }
    #rdh-floating-support.is-open .rdh-sup-pill {
        visibility: visible;
        opacity: 1;
        transform: translateY(0);
        pointer-events: auto;
    }
    #rdh-floating-support #rdh-support-toggle {
        position: relative;
        height: 64px;
        width: 64px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding: 0;
        border: 0;
        border-radius: 99px;
        cursor: pointer;
        background: #D3B176;
        color: #1F1712;
        box-shadow: 0 10px 30px rgba(0,0,0,.45);
        font: 600 18px 'Hind Siliguri', sans-serif;
        overflow: hidden;
    }
    #rdh-floating-support #rdh-support-toggle:focus-visible,
    #rdh-floating-support .rdh-sup-pill:focus-visible {
        outline: 2px solid #fff;
        outline-offset: 3px;
    }
    #rdh-floating-support.is-hover:not(.is-open) #rdh-support-toggle {
        width: 156px;
    }
    #rdh-floating-support #rdh-support-label {
        white-space: nowrap;
        opacity: 0;
    }
    #rdh-floating-support.is-hover:not(.is-open) #rdh-support-label {
        opacity: 1;
    }
    #rdh-floating-support #rdh-support-icon-wrap {
        width: 64px;
        flex: none;
        display: flex;
        justify-content: center;
        transform: rotate(0deg);
    }
    #rdh-floating-support.is-open #rdh-support-icon-wrap {
        transform: rotate(90deg);
    }
    @media (prefers-reduced-motion: reduce) {
        .rdh-sup-m { transition: none; }
        .rdh-sup-ring { animation: none !important; }
    }
</style>
@endonce

<div id="rdh-floating-support">
    <div id="rdh-support-menu" role="menu" aria-label="{{ __('Customer Support Channels') }}">
        <a href="{{ $whatsappHref }}"
           target="_blank"
           rel="noopener noreferrer"
           role="menuitem"
           class="rdh-sup-m rdh-sup-pill"
           style="transition-delay:.12s">
            <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true" style="color:#25D366;flex:none">
                <path d="M20.52 3.48A11.86 11.86 0 0012.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.96L0 24l6.31-1.65a11.86 11.86 0 005.75 1.47h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.44zm-8.46 18.33h-.01a9.87 9.87 0 01-5.03-1.38l-.36-.21-3.74.98 1-3.65-.24-.37a9.85 9.85 0 01-1.51-5.28c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 012.9 6.99c0 5.45-4.44 9.91-9.9 9.91zm5.43-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.21 5.08 4.5.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35z"/>
            </svg>
            <span>{{ __('WhatsApp') }}</span>
        </a>

        <a href="tel:{{ $telHref }}"
           role="menuitem"
           class="rdh-sup-m rdh-sup-pill"
           style="transition-delay:.06s">
            <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true" style="color:#DCC28C;flex:none">
                <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72 12.84 12.84 0 00.7 2.81 2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45 12.84 12.84 0 002.81.7A2 2 0 0122 16.92z"/>
            </svg>
            <span>{{ __('Call') }} {{ $firstPhoneSegment }}</span>
        </a>

        <a href="{{ $messengerHref }}"
           target="_blank"
           rel="noopener noreferrer"
           role="menuitem"
           class="rdh-sup-m rdh-sup-pill"
           style="transition-delay:0s">
            <svg width="16" height="16" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true" style="color:#3897FF;flex:none">
                <path d="M12 0C5.373 0 0 4.975 0 11.111c0 3.497 1.745 6.616 4.472 8.652V24l4.086-2.242c1.09.301 2.246.464 3.442.464 6.627 0 12-4.974 12-11.111C24 4.975 18.627 0 12 0zm1.191 14.963l-3.055-3.26-5.963 3.26L10.732 8l3.131 3.259L19.752 8l-6.561 6.963z"/>
            </svg>
            <span>{{ __('Messenger') }}</span>
        </a>
    </div>

    <div style="position:relative">
        <span class="rdh-sup-ring" aria-hidden="true" style="position:absolute;right:0;top:0;width:64px;height:64px;border-radius:50%;border:2px solid #DCC28C;opacity:0;pointer-events:none"></span>
        <button class="rdh-sup-m"
                type="button"
                id="rdh-support-toggle"
                aria-label="{{ __('Ask us') }}"
                aria-expanded="false"
                aria-controls="rdh-support-menu">
            <span id="rdh-support-label" class="rdh-sup-m">{{ __('Ask us') }}</span>
            <span id="rdh-support-icon-wrap" class="rdh-sup-m">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path id="rdh-support-icon-path" d="M21 11.5a8.5 8.5 0 0 1-12.4 7.6L3 21l1.9-5.6A8.5 8.5 0 1 1 21 11.5z"></path>
                </svg>
            </span>
        </button>
    </div>
</div>

<script>
(() => {
    const root = document.getElementById('rdh-floating-support');
    const toggle = document.getElementById('rdh-support-toggle');
    const iconPath = document.getElementById('rdh-support-icon-path');
    if (!root || !toggle || !iconPath) return;

    const chatPath = 'M21 11.5a8.5 8.5 0 0 1-12.4 7.6L3 21l1.9-5.6A8.5 8.5 0 1 1 21 11.5z';
    const closePath = 'M6 6l12 12M18 6L6 18';

    const setOpen = (open) => {
        root.classList.toggle('is-open', open);
        if (open) root.classList.remove('is-hover');
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        iconPath.setAttribute('d', open ? closePath : chatPath);
    };

    toggle.addEventListener('mouseenter', () => {
        if (!root.classList.contains('is-open')) {
            root.classList.add('is-hover');
        }
    });

    toggle.addEventListener('mouseleave', () => {
        root.classList.remove('is-hover');
    });

    toggle.addEventListener('click', (e) => {
        e.stopPropagation();
        setOpen(!root.classList.contains('is-open'));
    });

    document.addEventListener('click', (e) => {
        if (!root.contains(e.target)) {
            setOpen(false);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            setOpen(false);
        }
    });
})();
</script>
