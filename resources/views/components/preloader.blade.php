@props(['festive' => false])

@php
    if ($festive) {
        $festiveLogo = 'images/holiday/logos/first-day-winter.svg';
        $preloaderLogo = asset($festiveLogo).'?v='.substr(hash_file('sha256', public_path($festiveLogo)), 0, 12);
    } else {
        $preloaderSettings = \App\Models\HomepageSetting::first();
        $preloaderLogo = \App\Support\BrandLogo::resolve($preloaderSettings?->logo);
    }
@endphp

<script>document.documentElement.classList.add('is-site-loading');</script>

<style>
    html.is-site-loading,
    html.is-site-loading body { overflow: hidden; }

    .site-preloader {
        position: fixed;
        inset: 0;
        z-index: 10000;
        display: grid;
        place-items: center;
        overflow: hidden;
        background: #fbfbff;
        opacity: 1;
        transition: opacity .55s ease, visibility .55s ease;
    }

    .site-preloader::before,
    .site-preloader::after {
        position: absolute;
        width: min(55vw, 680px);
        aspect-ratio: 1;
        border-radius: 50%;
        content: '';
        pointer-events: none;
    }

    .site-preloader::before {
        top: -34%;
        left: -16%;
        background: rgba(72, 67, 239, .11);
        animation: preloaderBlobOne 5s ease-in-out infinite alternate;
    }

    .site-preloader::after {
        right: -20%;
        bottom: -42%;
        background: rgba(99, 109, 255, .12);
        animation: preloaderBlobTwo 6s ease-in-out infinite alternate;
    }

    .site-preloader.is-leaving {
        visibility: hidden;
        opacity: 0;
    }

    .site-preloader-content {
        position: relative;
        z-index: 1;
        display: grid;
        justify-items: center;
    }

    .site-preloader-orbit {
        position: absolute;
        width: clamp(180px, 24vw, 250px);
        aspect-ratio: 1;
        border: 1px solid rgba(47, 42, 200, .2);
        border-radius: 50%;
        animation: preloaderOrbit 4.5s linear infinite;
    }

    .site-preloader-orbit::before,
    .site-preloader-orbit::after {
        position: absolute;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: #3430d2;
        content: '';
        box-shadow: 0 0 0 7px rgba(52, 48, 210, .1);
    }

    .site-preloader-orbit::before { top: 12%; left: 8%; }
    .site-preloader-orbit::after { right: 9%; bottom: 11%; background: #6e72ff; }

    .site-preloader-logo-wrap {
        position: relative;
        display: grid;
        width: min(420px, 78vw);
        min-height: 150px;
        place-items: center;
        padding: 24px 30px;
        border: 1px solid rgba(51, 48, 210, .09);
        border-radius: 26px;
        background: rgba(255, 255, 255, .92);
        box-shadow: 0 20px 60px rgba(44, 47, 170, .13);
        animation: preloaderLogoFloat 2.6s ease-in-out infinite;
    }

    .site-preloader-logo-wrap::before {
        position: absolute;
        inset: 8px;
        border: 1px solid rgba(52, 48, 210, .1);
        border-radius: 20px;
        content: '';
        pointer-events: none;
    }

    .site-preloader-logo {
        position: relative;
        z-index: 1;
        display: block;
        width: auto;
        max-width: 100%;
        height: auto;
        max-height: 104px;
        object-fit: contain;
        animation: preloaderLogoReveal 1.2s cubic-bezier(.22, 1, .36, 1) both;
    }

    .site-preloader-dots {
        display: flex;
        gap: 8px;
        margin-top: 28px;
    }

    .site-preloader-dots span {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: #3430d2;
        animation: preloaderDot 1.1s ease-in-out infinite;
    }

    .site-preloader-dots span:nth-child(2) { animation-delay: .15s; }
    .site-preloader-dots span:nth-child(3) { animation-delay: .3s; }

    @keyframes preloaderOrbit { to { transform: rotate(360deg); } }
    @keyframes preloaderLogoFloat { 50% { transform: translateY(-8px); } }
    @keyframes preloaderLogoReveal { from { opacity: 0; transform: scale(.88); } to { opacity: 1; transform: scale(1); } }
    @keyframes preloaderDot { 50% { opacity: .35; transform: translateY(-8px) scale(.85); } }
    @keyframes preloaderBlobOne { to { transform: translate(10%, 14%) scale(1.12); } }
    @keyframes preloaderBlobTwo { to { transform: translate(-12%, -8%) scale(.9); } }

    @media (max-width: 575px) {
        .site-preloader-logo-wrap { min-height: 124px; padding: 18px 22px; border-radius: 22px; }
        .site-preloader-logo { max-height: 78px; }
    }

    @if ($festive)
        .site-preloader--new-year {
            background:
                radial-gradient(ellipse at 14% 17%, #dceeff, transparent 54%),
                radial-gradient(ellipse at 86% 84%, #fff0ca, transparent 52%),
                #f7fbff;
        }

        .site-preloader--new-year::before {
            inset: 0;
            width: auto;
            aspect-ratio: auto;
            border-radius: 0;
            background:
                radial-gradient(circle at 12% 24%, #a9cbea 0 2px, transparent 3px),
                radial-gradient(circle at 83% 18%, #dfb756 0 2px, transparent 3px),
                radial-gradient(circle at 24% 75%, #e1ba62 0 3px, transparent 4px),
                radial-gradient(circle at 91% 66%, #b3d1ec 0 3px, transparent 4px),
                radial-gradient(circle at 64% 88%, #a9cbea 0 2px, transparent 3px);
            animation: none;
        }

        .site-preloader--new-year::after { display: none; }

        .site-preloader-garland {
            position: absolute;
            top: max(12px, env(safe-area-inset-top));
            left: 50%;
            width: min(94vw, 48rem);
            height: auto;
            transform: translateX(-50%);
            pointer-events: none;
        }

        .site-preloader--new-year .site-preloader-orbit {
            width: clamp(215px, 33vw, 290px);
            border-color: rgba(59, 102, 166, .25);
        }

        .site-preloader--new-year .site-preloader-orbit::before {
            background: #eab850;
            box-shadow: 0 0 0 5px rgba(234, 184, 80, .18);
        }

        .site-preloader--new-year .site-preloader-orbit::after {
            background: #8cc4f0;
            box-shadow: 0 0 0 5px rgba(140, 196, 240, .18);
        }

        .site-preloader--new-year .site-preloader-logo-wrap {
            box-sizing: border-box;
            min-height: auto;
            width: min(340px, 82vw);
            background: #fff;
            border-color: rgba(176, 128, 35, .26);
            box-shadow: 0 16px 42px rgba(37, 73, 139, .12);
        }

        .site-preloader--new-year .site-preloader-logo-wrap::before {
            border-color: rgba(176, 128, 35, .15);
        }

        .site-preloader--new-year .site-preloader-logo {
            max-height: min(29vh, 154px);
        }

        .site-preloader--new-year .site-preloader-dots span:nth-child(2) { background: #b88119; }
    @endif

    @media (prefers-reduced-motion: reduce) {
        .site-preloader *,
        .site-preloader::before,
        .site-preloader::after { animation: none !important; }
    }
</style>

<div id="sitePreloader" class="site-preloader{{ $festive ? ' site-preloader--new-year' : '' }}" role="status" aria-live="polite">
    @if ($festive)
        <svg class="site-preloader-garland" viewBox="0 0 648 86" aria-hidden="true" focusable="false">
            <defs>
                <g id="site-preloader-garland-sprig" fill="none" stroke-linecap="round">
                    <path d="M0 0Q20 2 44 12 M10 1Q9-8 2-13 M18 2Q16-10 9-15 M25 4Q25-6 18-12 M33 7Q32-2 25-7" stroke="#17624b" stroke-width="3" />
                    <path d="M10 1q1 9-8 15 M18 2q2 12-7 17 M26 5q2 12-7 17 M34 8q4 11-4 15 M41 11l-1 11" stroke="#298367" stroke-width="2.8" />
                </g>
            </defs>
            <path d="M8 13Q112 70 220 20Q324 76 428 20Q536 70 640 13" fill="none" stroke="#245743" stroke-width="3" />
            <g>
                <use href="#site-preloader-garland-sprig" transform="translate(12 15) rotate(15)" />
                <use href="#site-preloader-garland-sprig" transform="translate(51 30) rotate(7)" />
                <use href="#site-preloader-garland-sprig" transform="translate(94 40) rotate(-5)" />
                <use href="#site-preloader-garland-sprig" transform="translate(139 41) rotate(-18)" />
                <use href="#site-preloader-garland-sprig" transform="translate(181 31) rotate(-29)" />
                <use href="#site-preloader-garland-sprig" transform="translate(222 20) rotate(13)" />
                <use href="#site-preloader-garland-sprig" transform="translate(264 37) rotate(6)" />
                <use href="#site-preloader-garland-sprig" transform="translate(307 47) rotate(-11)" />
                <use href="#site-preloader-garland-sprig" transform="translate(352 43) rotate(-20)" />
                <use href="#site-preloader-garland-sprig" transform="translate(392 30) rotate(-30)" />
                <use href="#site-preloader-garland-sprig" transform="translate(431 20) rotate(13)" />
                <use href="#site-preloader-garland-sprig" transform="translate(472 35) rotate(3)" />
                <use href="#site-preloader-garland-sprig" transform="translate(515 43) rotate(-9)" />
                <use href="#site-preloader-garland-sprig" transform="translate(559 38) rotate(-22)" />
                <use href="#site-preloader-garland-sprig" transform="translate(600 27) rotate(-34)" />
            </g>
            <g fill="#f9d46e" stroke="#fff7dd" stroke-width="2">
                <circle cx="51" cy="36" r="5" /><circle cx="143" cy="51" r="5" />
                <circle cx="243" cy="38" r="5" /><circle cx="324" cy="59" r="5" />
                <circle cx="405" cy="38" r="5" /><circle cx="505" cy="51" r="5" />
                <circle cx="597" cy="36" r="5" />
            </g>
        </svg>
    @endif
    <div class="site-preloader-content">
        <div class="site-preloader-orbit" aria-hidden="true"></div>

        <div class="site-preloader-logo-wrap">
            <img class="site-preloader-logo" src="{{ $preloaderLogo }}" alt="Обласний молодіжний центр Полтавської обласної ради">
        </div>

        <div class="site-preloader-dots" aria-hidden="true"><span></span><span></span><span></span></div>
        <span class="visually-hidden">Завантаження сайту</span>
    </div>
</div>

<script>
    (() => {
        const preloader = document.getElementById('sitePreloader');

        if (!preloader) return;

        let isHidden = false;

        function hidePreloader() {
            if (isHidden) return;

            isHidden = true;
            preloader.classList.add('is-leaving');
            document.documentElement.classList.remove('is-site-loading');
            window.setTimeout(() => preloader.remove(), 600);
        }

        function waitForCriticalImage(image) {
            const waitForLoad = image.complete
                ? Promise.resolve()
                : new Promise(resolve => {
                    image.addEventListener('load', resolve, { once: true });
                    image.addEventListener('error', resolve, { once: true });
                });

            return waitForLoad.then(() => {
                if (!image.naturalWidth || typeof image.decode !== 'function') return;

                return image.decode().catch(() => undefined);
            });
        }

        function finishLoading() {
            const criticalImages = [...document.querySelectorAll('[data-site-preloader-image]')];

            Promise.allSettled(criticalImages.map(waitForCriticalImage)).then(() => {
                window.requestAnimationFrame(() => {
                    window.requestAnimationFrame(() => window.setTimeout(hidePreloader, 320));
                });
            });
        }

        if (document.readyState === 'complete') {
            finishLoading();
        } else {
            window.addEventListener('load', finishLoading, { once: true });
        }

        window.addEventListener('pageshow', event => {
            if (event.persisted) hidePreloader();
        });

        window.setTimeout(hidePreloader, 7000);
    })();
</script>
