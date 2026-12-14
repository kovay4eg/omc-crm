(() => {
    'use strict';

    const canvas = document.getElementById('omcSnowfall');
    if (!canvas) return;

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const touchScreen = window.matchMedia('(pointer: coarse)');
    const presets = new Map([
        ['light', [18, 35]],
        ['medium', [32, 65]],
        ['heavy', [48, 95]],
    ]);
    const counts = presets.get(canvas.dataset.snowIntensity) ?? presets.get('medium');
    const spriteSize = 24;
    const flakes = [];
    let sprites = null;
    let context = null;
    let pageActive = true;
    let needsResize = true;
    let frame = null;
    let lastDraw = null;
    let width = 0;
    let height = 0;
    let minimumFrameTime = 1000 / 30;

    // Paint four very small sprites once. The fullscreen canvas only blits
    // them, instead of tracing paths and computing shadows for every flake.
    const createSprites = () => {
        const atlas = document.createElement('canvas');
        atlas.width = spriteSize * 4;
        atlas.height = spriteSize;
        const paint = atlas.getContext('2d');
        if (!paint) return null;

        const center = spriteSize / 2;
        paint.shadowColor = 'rgba(255, 255, 255, .9)';
        paint.shadowBlur = 3;
        paint.fillStyle = '#97bfff';
        paint.beginPath();
        paint.arc(center, center, 5, 0, Math.PI * 2);
        paint.fill();
        paint.strokeStyle = '#8bb5ff';
        paint.lineWidth = 1.1;
        paint.lineCap = 'round';

        for (let sprite = 1; sprite < 4; sprite += 1) {
            const left = spriteSize * sprite;
            const x = left + center;
            paint.save();
            paint.beginPath();
            paint.rect(left, 0, spriteSize, spriteSize);
            paint.clip();
            paint.beginPath();
            for (let arm = 0; arm < 6; arm += 1) {
                const angle = arm * Math.PI / 3 + (sprite - 1) * Math.PI / 9;
                paint.moveTo(x, center);
                paint.lineTo(x + Math.cos(angle) * 8.5, center + Math.sin(angle) * 8.5);
            }
            paint.stroke();
            paint.restore();
        }

        return atlas;
    };

    const resetFlake = (flake, randomY = false) => {
        const radius = 1.2 + Math.random() * 3.8;
        flake.size = radius * 4.8;
        flake.x = Math.random() * width;
        flake.y = randomY ? Math.random() * height : -12;
        flake.speed = 8.4 + Math.random() * 24.6;
        flake.drift = -9 + Math.random() * 18;
        flake.alpha = .2 + Math.random() * .48;
        flake.spriteX = radius > 2.4 && Math.random() > .67
            ? spriteSize * (1 + Math.floor(Math.random() * 3))
            : 0;
    };

    const resize = () => {
        const nextWidth = Math.max(1, window.innerWidth);
        const nextHeight = Math.max(1, window.innerHeight);
        const mobile = nextWidth < 768 || touchScreen.matches;
        const pixelBudget = mobile ? 600_000 : 1_800_000;
        const count = counts[mobile ? 0 : 1];
        const maxDpr = mobile ? 1 : 1.25;
        const pixelLimitedDpr = Math.sqrt(pixelBudget / (nextWidth * nextHeight));
        const ratio = Math.min(window.devicePixelRatio || 1, maxDpr, pixelLimitedDpr);
        const bufferWidth = Math.max(1, Math.floor(nextWidth * ratio));
        const bufferHeight = Math.max(1, Math.floor(nextHeight * ratio));
        needsResize = false;
        minimumFrameTime = 1000 / (mobile ? 24 : 30);

        if (nextWidth === width && nextHeight === height && bufferWidth === canvas.width
            && bufferHeight === canvas.height && count === flakes.length) return;

        width = nextWidth;
        height = nextHeight;
        if (bufferWidth !== canvas.width) canvas.width = bufferWidth;
        if (bufferHeight !== canvas.height) canvas.height = bufferHeight;
        context.setTransform(bufferWidth / width, 0, 0, bufferHeight / height, 0, 0);

        flakes.length = count;
        for (let index = 0; index < count; index += 1) {
            flakes[index] ??= {};
            resetFlake(flakes[index], true);
        }
    };

    const canDraw = () => pageActive && !document.hidden && !reducedMotion.matches;

    const draw = timestamp => {
        frame = null;
        if (!canDraw()) {
            lastDraw = null;
            return;
        }

        if (lastDraw === null || timestamp - lastDraw >= minimumFrameTime - .25) {
            if (needsResize) resize();
            const seconds = lastDraw === null ? 0 : Math.min((timestamp - lastDraw) / 1000, .1);
            lastDraw = timestamp;
            context.clearRect(0, 0, width, height);

            for (const flake of flakes) {
                flake.y += flake.speed * seconds;
                flake.x += (flake.drift + Math.sin(flake.y * .018) * 3.6) * seconds;
                if (flake.y > height + 12 || flake.x < -15 || flake.x > width + 15) resetFlake(flake);

                const half = flake.size / 2;
                context.globalAlpha = flake.alpha;
                context.drawImage(sprites, flake.spriteX, 0, spriteSize, spriteSize,
                    flake.x - half, flake.y - half, flake.size, flake.size);
            }
        }

        frame = window.requestAnimationFrame(draw);
    };

    const syncActivity = () => {
        if (!canDraw()) {
            if (frame !== null) window.cancelAnimationFrame(frame);
            frame = null;
            lastDraw = null;
            return;
        }

        if (frame !== null) return;
        context ??= canvas.getContext('2d', { alpha: true });
        if (!context) return;
        sprites ??= createSprites();
        if (!sprites) return;

        needsResize = true;
        frame = window.requestAnimationFrame(draw);
    };

    window.addEventListener('resize', () => { needsResize = true; }, { passive: true });
    document.addEventListener('visibilitychange', syncActivity);
    if (reducedMotion.addEventListener) {
        reducedMotion.addEventListener('change', syncActivity);
    } else {
        reducedMotion.addListener(syncActivity);
    }
    window.addEventListener('pagehide', () => {
        pageActive = false;
        syncActivity();
    });
    window.addEventListener('pageshow', () => {
        pageActive = true;
        syncActivity();
    });

    syncActivity();
})();
