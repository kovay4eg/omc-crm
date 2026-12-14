<link rel="stylesheet" href="{{ asset('css/team-departments.css') }}?v=20261214-1">
@php
    $teamBannerUrl = $teamBannerUrl
        ?? \App\Support\MediaUrl::storageVersioned($settings?->team_banner);
@endphp
<section id="team-section" class="team-section">
<div class="team-hero">

    <div class="container">

        <div class="team-title-block" data-scroll-heading-region>

            <div class="team-hero-bg" id="heroBg" data-scroll-heading aria-hidden="true">
                КОМАНДА КОМАНДА КОМАНДА КОМАНДА КОМАНДА
            </div>

            <h1 class="team-title">
                КОМАНДА
            </h1>

            <div class="team-desc">
                Команда ПОМЦ – люди, які перетворюють твої сміливі ідеї на реальні можливості 💙
            </div>

        </div>

    </div>

</div>

<div class="container">

    <!-- TEAM PHOTO -->

    <div class="team-banner">

       @if ($teamBannerUrl)

            <img
                src="{{ $teamBannerUrl }}"
                class="team-banner-image"
                alt="Team Photo"
                loading="eager"
                fetchpriority="high"
                decoding="async"
                data-site-preloader-image
            >

        @else

            <div class="team-banner-placeholder">
                Team Photo
            </div>

        @endif

    </div>

    @include('team.departments')
</div>
<script src="{{ asset('js/team-departments.js') }}?v=20261214-1" defer></script>
</section>
