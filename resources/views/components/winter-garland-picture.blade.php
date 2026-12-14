@props(['lazy' => false])

<picture>
    <source type="image/webp" media="(max-width: 640px)" srcset="{{ asset('images/holiday/winter-garland-v2.webp') }}" />
    <source type="image/webp" media="(max-width: 1200px)" srcset="{{ asset('images/holiday/winter-garland-tablet.webp') }}" />
    <source type="image/webp" srcset="{{ asset('images/holiday/winter-garland-wide.webp') }}" />
    <source media="(max-width: 640px)" srcset="{{ asset('images/holiday/winter-garland-v2.png') }}" />
    <source media="(max-width: 1200px)" srcset="{{ asset('images/holiday/winter-garland-tablet.png') }}" />
    <img src="{{ asset('images/holiday/winter-garland-wide.png') }}" alt="" decoding="async" @if ($lazy) loading="lazy" @endif />
</picture>
