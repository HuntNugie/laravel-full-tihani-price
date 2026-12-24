<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — TIHANI PRICE</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    @include('partials.navbar-desktop')
    @include('partials.navbar-mobile')

    <main class="tp-main-canvas" id="mainContent">
        @include('partials.flash-messages')
        @yield('content')
    </main>

    @include('partials.master-bottom-sheet')
    <x-confirm-modal />

    @stack('scripts')
</body>
</html>
