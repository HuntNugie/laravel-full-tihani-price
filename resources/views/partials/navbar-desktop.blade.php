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

<header class="tp-header-desktop d-none d-lg-block" role="banner">
    <div class="tp-header-inner">
        <a href="{{ route('dashboard') }}" class="tp-brand-link" aria-label="TIHANI PRICE Dashboard">
            <img src="{{ asset('images/tihani-price-logo-compact.svg') }}" alt="TIHANI PRICE" class="tp-brand-logo-compact">
        </a>

        <nav aria-label="Navigasi Utama" class="h-100">
            <ul class="tp-nav-desktop">
                <li class="tp-nav-item">
                    <a href="{{ route('dashboard') }}"
                       class="tp-nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}"
                       @if(request()->routeIs('dashboard')) aria-current="page" @endif>
                        Dashboard
                    </a>
                </li>

                <li class="tp-nav-item">
                    <a href="{{ route('calculations.index') }}"
                       class="tp-nav-link {{ request()->routeIs('calculations.*') ? 'is-active' : '' }}"
                       @if(request()->routeIs('calculations.*')) aria-current="page" @endif>
                        Perhitungan
                    </a>
                </li>

                <li class="tp-nav-item dropdown">
                    <button type="button"
                            id="desktopMasterDataDropdown"
                            class="tp-nav-link {{ $isMasterActive ? 'is-active' : '' }}"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                        <span>Master Data</span>
                        <svg width="14" height="14" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M4 6L8 10L12 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <ul class="dropdown-menu tp-dropdown-menu" aria-labelledby="desktopMasterDataDropdown">
                        <li>
                            <a class="dropdown-item tp-dropdown-item {{ request()->routeIs('master.products.*') ? 'is-active' : '' }}"
                               href="{{ route('master.products.index') }}">
                                <span>Produk</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item tp-dropdown-item {{ request()->routeIs('master.categories.*') ? 'is-active' : '' }}"
                               href="{{ route('master.categories.index') }}">
                                <span>Kategori Produk</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item tp-dropdown-item {{ request()->routeIs('master.units.*') ? 'is-active' : '' }}"
                               href="{{ route('master.units.index') }}">
                                <span>Satuan Produk</span>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item tp-dropdown-item {{ request()->routeIs('master.cost-components.*') ? 'is-active' : '' }}"
                               href="{{ route('master.cost-components.index') }}">
                                <span>Komponen Biaya</span>
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="tp-nav-item">
                    <a href="{{ route('reports.index') }}"
                       class="tp-nav-link {{ request()->routeIs('reports.*') ? 'is-active' : '' }}"
                       @if(request()->routeIs('reports.*')) aria-current="page" @endif>
                        Laporan
                    </a>
                </li>
            </ul>
        </nav>

        <div class="dropdown">
            <button type="button"
                    id="desktopAdminMenu"
                    class="tp-avatar-btn"
                    data-bs-toggle="dropdown"
                    aria-expanded="false"
                    aria-label="Profil Admin {{ $adminName }}">
                {{ $initials }}
            </button>

            <div class="dropdown-menu dropdown-menu-end tp-dropdown-menu" aria-labelledby="desktopAdminMenu">
                <div class="px-3 py-2 border-bottom mb-1">
                    <div class="fw-bold small text-truncate">{{ $adminName }}</div>
                    <div class="small text-muted text-truncate">{{ $adminEmail }} · Admin</div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item tp-dropdown-item text-danger">
                        <span>Keluar</span>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
