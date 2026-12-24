@php
    $isMasterActive = request()->routeIs('master.*');
    $adminUser = auth()->user();
    $adminName = $adminUser?->name ?? 'Admin';
    $adminEmail = $adminUser?->email ?? '';
    $initials = collect(explode(' ', trim($adminName)))
        ->filter()
        ->map(fn ($part) => strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('');
    $initials = $initials !== '' ? $initials : 'AD';
@endphp

<header class="tp-header-mobile d-flex d-lg-none" role="banner">
    <a href="{{ route('dashboard') }}" class="tp-brand-link" aria-label="TIHANI PRICE Dashboard">
        <img src="{{ asset('images/tihani-price-logo-compact.svg') }}" alt="TIHANI PRICE" class="tp-brand-logo-compact" style="height: 26px;">
    </a>

    <div class="dropdown">
        <button type="button"
                id="mobileAdminMenu"
                class="tp-avatar-btn"
                style="width: 34px; height: 34px; font-size: 0.75rem;"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="Profil Admin {{ $adminName }}">
            {{ $initials }}
        </button>

        <div class="dropdown-menu dropdown-menu-end tp-dropdown-menu" aria-labelledby="mobileAdminMenu">
            <div class="px-3 py-2 border-bottom mb-1">
                <div class="fw-bold small text-truncate">{{ $adminName }}</div>
                <div class="small text-muted text-truncate">{{ $adminEmail }} · Admin</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item tp-dropdown-item text-danger">
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </div>
</header>

<nav class="tp-bottom-nav d-lg-none" aria-label="Navigasi Mobile">
    <ul class="tp-bottom-nav-list">
        <li>
            <a href="{{ route('dashboard') }}"
               class="tp-bottom-nav-btn {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
               @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <rect x="3" y="3" width="7.5" height="7.5" rx="1.5" fill="currentColor"/>
                    <rect x="13.5" y="3" width="7.5" height="7.5" rx="1.5" fill="currentColor"/>
                    <rect x="3" y="13.5" width="7.5" height="7.5" rx="1.5" fill="currentColor"/>
                    <rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.5" fill="currentColor"/>
                </svg>
                <span>Dashboard</span>
            </a>
        </li>

        <li>
            <a href="{{ route('calculations.index') }}"
               class="tp-bottom-nav-btn {{ request()->routeIs('calculations.*') ? 'is-active' : '' }}"
               @if(request()->routeIs('calculations.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <rect x="4" y="3" width="16" height="18" rx="2" stroke="currentColor" stroke-width="1.9"/>
                    <path d="M8 7h8M8 12h2M14 12h2M8 16h2M14 16h2" stroke="currentColor" stroke-width="1.9" stroke-linecap="round"/>
                </svg>
                <span>Perhitungan</span>
            </a>
        </li>

        <li>
            <button type="button"
                    class="tp-bottom-nav-btn {{ $isMasterActive ? 'is-active' : '' }}"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#tpMasterDataSheet"
                    aria-controls="tpMasterDataSheet">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M12 3L3 8l9 5 9-5-9-5z" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"/>
                    <path d="M3 13l9 5 9-5M3 17.5l9 5 9-5" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span>Master Data</span>
            </button>
        </li>

        <li>
            <a href="{{ route('reports.index') }}"
               class="tp-bottom-nav-btn {{ request()->routeIs('reports.*') ? 'is-active' : '' }}"
               @if(request()->routeIs('reports.*')) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M5 19v-5M10 19v-9M15 19v-7M20 19V6" stroke="currentColor" stroke-width="2.1" stroke-linecap="round"/>
                </svg>
                <span>Laporan</span>
            </a>
        </li>
    </ul>
</nav>
