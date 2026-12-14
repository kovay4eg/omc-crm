@props(['festive' => false])

@if ($festive)
    @php
        $tabIcon = 'images/holiday/new-year-favicon.svg';
        $tabIconPng = 'images/holiday/new-year-favicon-32.png';
        $touchIcon = 'images/holiday/new-year-favicon-180.png';
        $versionedIcon = fn (string $path) => asset($path).'?v='.filemtime(public_path($path));
    @endphp
    <link rel="icon" href="{{ $versionedIcon($tabIconPng) }}" type="image/png" sizes="32x32">
    <link rel="icon" href="{{ $versionedIcon($tabIcon) }}" type="image/svg+xml" sizes="any">
    <link rel="apple-touch-icon" href="{{ $versionedIcon($touchIcon) }}" sizes="180x180">
@else
    <link rel="icon" href="{{ asset('favicon-omc.png') }}" type="image/png" sizes="1024x1024">
    <link rel="apple-touch-icon" href="{{ asset('favicon-omc.png') }}">
@endif
