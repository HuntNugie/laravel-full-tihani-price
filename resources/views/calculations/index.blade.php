@extends('layouts.app')

@section('title', 'Perhitungan')

@section('content')
    <x-page-header
        title="Perhitungan"
        subtitle="Daftar perhitungan aktif HPP, target keuntungan atas modal pembelian, harga jual dasar, dan simulasi estimasi PPN (Non-PKP)."
    >
        <x-slot:actions>
            <a href="{{ route('calculations.create') }}" class="btn tp-btn-mustard">
                <span class="d-none d-sm-inline">+ Tambah Perhitungan</span>
                <span class="d-sm-none">+ Tambah</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('calculations.index') }}" class="tp-filter-bar">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-4 col-lg-4">
                <label for="searchCalculations" class="visually-hidden">Cari produk perhitungan</label>
                <input
                    id="searchCalculations"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Cari kode atau nama produk..."
                >
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                <label for="filterCalcCategory" class="visually-hidden">Filter kategori</label>
                <select id="filterCalcCategory" name="category_id" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                <label for="sortCalculations" class="visually-hidden">Urutkan</label>
                <select id="sortCalculations" name="sort" class="form-select">
                    <option value="latest" @selected($selectedSort === 'latest')>Terbaru diperbarui</option>
                    <option value="name_asc" @selected($selectedSort === 'name_asc')>Nama Produk (A–Z)</option>
                    <option value="hpp_desc" @selected($selectedSort === 'hpp_desc')>Total HPP (Tertinggi)</option>
                    <option value="hpp_asc" @selected($selectedSort === 'hpp_asc')>Total HPP (Terendah)</option>
                    <option value="price_desc" @selected($selectedSort === 'price_desc')>Harga Jual Dasar (Tertinggi)</option>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn tp-btn-navy">Terapkan</button>
                @if ($search !== '' || $selectedCategoryId !== null || $selectedSort !== 'latest')
                    <a href="{{ route('calculations.index') }}" class="btn tp-btn-outline-navy">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if ($calculations->isEmpty())
        <x-empty-state
            :title="($search !== '' || $selectedCategoryId !== null) ? 'Perhitungan tidak ditemukan' : 'Belum ada perhitungan aktif'"
            :description="($search !== '' || $selectedCategoryId !== null) ? 'Tidak ada data perhitungan aktif yang cocok dengan pencarian atau filter kategori.' : 'Mulai dengan memilih produk terdaftar dari Master Produk untuk menghitung HPP, target keuntungan, dan harga jual dasar.'"
        >
            @if ($search !== '' || $selectedCategoryId !== null)
                <a href="{{ route('calculations.index') }}" class="btn tp-btn-outline-navy btn-sm">Tampilkan Semua</a>
            @else
                <a href="{{ route('calculations.create') }}" class="btn tp-btn-mustard btn-sm">+ Tambah Perhitungan</a>
            @endif
        </x-empty-state>
    @else
        {{-- Desktop Editorial Ledger Table (9 Mandatory Columns) --}}
        <div class="d-none d-lg-block table-responsive">
            <table class="tp-ledger-table tp-ledger-table-compact">
                <thead>
                    <tr>
                        <th>Kode Produk</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th class="text-end">Kuantitas</th>
                        <th class="text-end">Total HPP</th>
                        <th class="text-end">Keuntungan</th>
                        <th class="text-end">Harga Jual Dasar</th>
                        <th class="text-end">Estimasi PPN</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($calculations as $calculation)
                        @php
                            $product = $calculation->product;
                            $unitLabel = $product?->unit?->symbol ?: ($product?->unit?->name ?? '');
                        @endphp
                        <tr>
                            <td class="tp-num text-muted">{{ $product?->code ?: '—' }}</td>
                            <td class="fw-semibold">{{ $product?->name ?? '—' }}</td>
                            <td>{{ $product?->category?->name ?? '—' }}</td>
                            <td class="text-end tp-num text-nowrap">
                                {{ $calculation->formattedQuantity() }}
                                @if ($unitLabel !== '')
                                    <span class="text-muted small">{{ $unitLabel }}</span>
                                @endif
                            </td>
                            <td class="text-end tp-num fw-semibold">{{ \App\Models\Calculation::formatRupiah($calculation->total_hpp) }}</td>
                            <td class="text-end tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->profit_amount) }}</td>
                            <td class="text-end tp-num fw-bold">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</td>
                            <td class="text-end">
                                @if ($calculation->hasValidatedTaxEstimation())
                                    <div class="tp-num fw-semibold">{{ \App\Models\Calculation::formatRupiah($calculation->tax_estimation_amount) }}</div>
                                    <div class="small text-muted tp-num" style="font-size: 0.72rem;">
                                        Sim/unit: {{ \App\Models\Calculation::formatRupiah($calculation->resolvedSimulatedSellingPricePerUnit()) }}
                                    </div>
                                @else
                                    <span class="tp-status-pill">{{ $calculation->taxStatusLabel() }}</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('calculations.show', $calculation) }}" class="btn tp-btn-outline-navy tp-action-link me-1">
                                    Detail
                                </a>
                                <a href="{{ route('calculations.edit', $calculation) }}" class="btn tp-btn-outline-navy tp-action-link me-1">
                                    Edit
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-outline-danger tp-action-link"
                                    data-bs-toggle="modal"
                                    data-bs-target="#tpConfirmModal"
                                    data-confirm-title="Hapus Perhitungan Aktif"
                                    data-confirm-message="Apakah Anda yakin ingin menghapus perhitungan aktif untuk &quot;{{ $product?->name }}&quot;? Data master Produk tetap tersimpan."
                                    data-confirm-action="{{ route('calculations.destroy', $calculation) }}"
                                    data-confirm-method="DELETE"
                                    data-confirm-button="Hapus"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Tablet & Mobile Responsive Ledger List --}}
        <div class="d-lg-none tp-ledger-mobile-list">
            @foreach ($calculations as $calculation)
                @php
                    $product = $calculation->product;
                    $unitLabel = $product?->unit?->symbol ?: ($product?->unit?->name ?? '');
                @endphp
                <article class="tp-ledger-mobile-item">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            @if ($product?->code)
                                <div class="small text-muted tp-num">{{ $product->code }}</div>
                            @endif
                            <h2 class="h6 fw-bold mb-0">{{ $product?->name ?? '—' }}</h2>
                            <div class="small text-muted">
                                {{ $product?->category?->name ?? '—' }} · {{ $calculation->formattedQuantity() }} {{ $unitLabel }}
                            </div>
                        </div>
                        @if ($calculation->hasValidatedTaxEstimation())
                            <span class="tp-status-pill tp-status-pill-mustard tp-num flex-shrink-0">
                                Est. PPN: {{ \App\Models\Calculation::formatRupiah($calculation->tax_estimation_amount) }}
                            </span>
                        @else
                            <span class="tp-status-pill flex-shrink-0">PPN: {{ $calculation->taxStatusLabel() }}</span>
                        @endif
                    </div>

                    <div class="row g-2 small mb-2">
                        <div class="col-4">
                            <div class="text-muted" style="font-size: 0.72rem;">Total HPP</div>
                            <div class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->total_hpp) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted" style="font-size: 0.72rem;">Keuntungan</div>
                            <div class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->profit_amount) }}</div>
                        </div>
                        <div class="col-4">
                            <div class="text-muted" style="font-size: 0.72rem;">Harga Jual Dasar</div>
                            <div class="fw-bold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</div>
                        </div>
                        @if ($calculation->hasValidatedTaxEstimation())
                            <div class="col-12 d-flex justify-content-between align-items-baseline pt-1 border-top">
                                <span class="text-muted" style="font-size: 0.72rem;">Harga Jual Simulasi / Unit</span>
                                <span class="fw-semibold tp-num text-secondary">{{ \App\Models\Calculation::formatRupiah($calculation->resolvedSimulatedSellingPricePerUnit()) }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="d-flex gap-2 mt-2">
                        <a href="{{ route('calculations.show', $calculation) }}" class="btn tp-btn-outline-navy btn-sm flex-fill">Detail</a>
                        <a href="{{ route('calculations.edit', $calculation) }}" class="btn tp-btn-outline-navy btn-sm flex-fill">Edit</a>
                        <button
                            type="button"
                            class="btn btn-outline-danger btn-sm flex-fill"
                            data-bs-toggle="modal"
                            data-bs-target="#tpConfirmModal"
                            data-confirm-title="Hapus Perhitungan Aktif"
                            data-confirm-message="Apakah Anda yakin ingin menghapus perhitungan aktif untuk &quot;{{ $product?->name }}&quot;? Data master Produk tetap tersimpan."
                            data-confirm-action="{{ route('calculations.destroy', $calculation) }}"
                            data-confirm-method="DELETE"
                            data-confirm-button="Hapus"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($calculations->hasPages())
            <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $calculations->firstItem() }}–{{ $calculations->lastItem() }} dari {{ $calculations->total() }} perhitungan aktif
                </div>
                {{ $calculations->links() }}
            </div>
        @endif
    @endif
@endsection
