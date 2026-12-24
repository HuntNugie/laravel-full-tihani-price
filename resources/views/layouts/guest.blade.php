<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') — TIHANI PRICE</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="tp-login-body">
    {{-- Layer 1: Base Navy + Layer 2: Fluid Mesh Gradients + Layer 3: Organic Procedural Grain --}}
    <div class="tp-login-backdrop" aria-hidden="true">
        <div class="tp-mesh-stage">
            <div class="tp-mesh-layer tp-mesh-layer-1"></div>
            <div class="tp-mesh-layer tp-mesh-layer-2"></div>
            <div class="tp-mesh-layer tp-mesh-layer-3"></div>
            <div class="tp-mesh-layer tp-mesh-layer-4"></div>
            <div class="tp-mesh-layer tp-mesh-layer-5"></div>
        </div>
        <canvas class="tp-login-grain" data-login-grain></canvas>
    </div>

    {{-- Layer 4: Static Login Card Existing --}}
    @yield('content')

    {{-- Accessibility Control: Pause / Resume Background Motion --}}
    <button
        type="button"
        class="tp-motion-toggle"
        data-motion-toggle
        aria-pressed="false"
        aria-label="Jeda animasi latar belakang"
    >
        <svg data-motion-icon-pause width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <rect x="3.5" y="2.5" width="3" height="11" rx="1" fill="currentColor"/>
            <rect x="9.5" y="2.5" width="3" height="11" rx="1" fill="currentColor"/>
        </svg>
        <svg data-motion-icon-play class="d-none" width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
            <path d="M4.5 2.75L13 8L4.5 13.25V2.75Z" fill="currentColor"/>
        </svg>
        <span data-motion-label>Jeda Animasi</span>
    </button>

    @stack('scripts')
</body>
</html>
