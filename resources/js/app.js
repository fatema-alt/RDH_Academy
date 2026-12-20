import './bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const revealEls = document.querySelectorAll('.rdh-reveal');

    if (revealEls.length) {
        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            revealEls.forEach((el) => el.classList.add('is-visible'));
        } else {
            const revealObserver = new IntersectionObserver(
                (entries, observer) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting) return;
                        const el = entry.target;
                        if (el.dataset.delay) {
                            el.style.setProperty('--rdh-delay', `${el.dataset.delay}ms`);
                        }
                        el.classList.add('is-visible');
                        observer.unobserve(el);
                    });
                },
                { threshold: 0.12, rootMargin: '0px 0px -32px 0px' }
            );
            revealEls.forEach((el) => revealObserver.observe(el));
        }
    }

    const countEls = document.querySelectorAll('[data-rdh-count]');
    if (countEls.length && !prefersReducedMotion && 'IntersectionObserver' in window) {
        const animateCount = (el) => {
            const raw = el.textContent.trim();
            const match = raw.match(/^([^\d]*)([\d,]+)(.*)$/);
            if (!match) return;

            const prefix = match[1];
            const target = parseInt(match[2].replace(/,/g, ''), 10);
            const suffix = match[3];
            if (!target || Number.isNaN(target)) return;

            const hasCommas = match[2].includes(',');
            const duration = 1100;
            const start = performance.now();

            const step = (now) => {
                const progress = Math.min((now - start) / duration, 1);
                const eased = 1 - Math.pow(1 - progress, 3);
                const current = Math.round(target * eased);
                el.textContent = prefix + (hasCommas ? current.toLocaleString() : String(current)) + suffix;
                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    el.textContent = raw;
                }
            };
            requestAnimationFrame(step);
        };

        const countObserver = new IntersectionObserver(
            (entries, observer) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    animateCount(entry.target);
                    observer.unobserve(entry.target);
                });
            },
            { threshold: 0.35 }
        );
        countEls.forEach((el) => countObserver.observe(el));
    }
});
