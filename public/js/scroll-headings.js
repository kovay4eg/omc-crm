(() => {
    'use strict';

    const regions = new Map();
    for (const element of document.querySelectorAll('[data-scroll-heading]')) {
        const region = element.closest('[data-scroll-heading-region]');
        if (!region) continue;
        if (!regions.has(region)) regions.set(region, []);
        regions.get(region).push({ element, offset: '0px' });
    }
    if (!regions.size) return;

    const proximity = 120;
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const nearby = new Set(regions.keys());
    let pending = null;

    const render = () => {
        pending = null;
        if (document.hidden) return;

        const width = document.documentElement.clientWidth || window.innerWidth;
        const height = document.documentElement.clientHeight || window.innerHeight;
        if (!width || !height) return;

        // Read all geometry before writing to the DOM. Each heading starts
        // at the middle of the viewport when its text enters at the bottom.
        const changes = [];
        for (const region of nearby) {
            const rect = region.getBoundingClientRect();
            if (!rect.width || !rect.height || rect.bottom < -proximity || rect.top > height + proximity) continue;

            const centerCorrection = width / 2 - (rect.left + rect.width / 2);
            for (const track of regions.get(region)) {
                const progress = motion.matches ? 0 : Math.min(1, Math.max(0,
                    (height - track.element.getBoundingClientRect().top) / height));
                const pixels = centerCorrection - width * .65 * progress;
                const offset = Math.abs(pixels) < .005 ? '0px' : `${pixels.toFixed(2)}px`;
                if (offset !== track.offset) changes.push([track, offset]);
            }
        }

        for (const [track, offset] of changes) {
            track.element.style.setProperty('--scroll-heading-x', offset);
            track.offset = offset;
        }
    };

    const schedule = () => {
        if (pending === null && !document.hidden) pending = window.requestAnimationFrame(render);
    };

    if (typeof window.IntersectionObserver === 'function') {
        const observer = new window.IntersectionObserver(entries => {
            for (const entry of entries) {
                if (entry.isIntersecting) nearby.add(entry.target);
                else nearby.delete(entry.target);
            }
            schedule();
        }, { rootMargin: `${proximity}px 0px` });
        for (const region of regions.keys()) observer.observe(region);
    }

    if (typeof window.ResizeObserver === 'function' && document.body) {
        const observer = new window.ResizeObserver(schedule);
        observer.observe(document.body);
    }

    window.addEventListener('scroll', () => {
        if (!motion.matches && nearby.size) schedule();
    }, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    window.addEventListener('load', schedule, { once: true });
    window.addEventListener('pageshow', schedule);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && pending !== null) {
            window.cancelAnimationFrame(pending);
            pending = null;
        } else {
            schedule();
        }
    });
    if (motion.addEventListener) motion.addEventListener('change', schedule);
    else motion.addListener?.(schedule);

    schedule();
})();
