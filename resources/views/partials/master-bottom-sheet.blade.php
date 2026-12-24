<div class="offcanvas offcanvas-bottom tp-master-sheet d-lg-none"
     tabindex="-1"
     id="tpMasterDataSheet"
     aria-labelledby="tpMasterDataSheetLabel">
    <div class="tp-sheet-handle" aria-hidden="true"></div>
    <div class="offcanvas-header pt-1 pb-2 px-3">
        <h2 class="offcanvas-title fs-6 fw-bold" id="tpMasterDataSheetLabel">Master Data</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu Master Data"></button>
    </div>
    <div class="offcanvas-body pt-1 px-3 pb-3">
        <nav aria-label="Submenu Master Data" class="d-flex flex-column gap-1">
            <a href="{{ route('master.products.index') }}"
               class="tp-sheet-link {{ request()->routeIs('master.products.*') ? 'is-active' : '' }}">
                <span>Produk</span>
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
            <a href="{{ route('master.categories.index') }}"
               class="tp-sheet-link {{ request()->routeIs('master.categories.*') ? 'is-active' : '' }}">
                <span>Kategori Produk</span>
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
            <a href="{{ route('master.units.index') }}"
               class="tp-sheet-link {{ request()->routeIs('master.units.*') ? 'is-active' : '' }}">
                <span>Satuan Produk</span>
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
            <a href="{{ route('master.cost-components.index') }}"
               class="tp-sheet-link {{ request()->routeIs('master.cost-components.*') ? 'is-active' : '' }}">
                <span>Komponen Biaya</span>
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
        </nav>
    </div>
</div>
