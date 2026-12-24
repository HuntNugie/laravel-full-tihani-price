@extends('layouts.app')

@section('title', 'Produk')

@section('content')
    <x-page-header
        title="Produk"
        subtitle="Master identitas produk mandiri yang menjadi referensi pada modul Perhitungan."
    >
        <x-slot:actions>
            <a href="{{ route('master.products.create') }}" class="btn tp-btn-mustard">
                <span class="d-none d-sm-inline">+ Tambah Produk</span>
                <span class="d-sm-none">+ Tambah</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('master.products.index') }}" class="tp-filter-bar">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5 col-lg-4">
                <label for="searchProducts" class="visually-hidden">Cari produk</label>
                <input
                    id="searchProducts"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Cari kode atau nama produk..."
                >
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <label for="filterCategory" class="visually-hidden">Filter kategori produk</label>
                <select id="filterCategory" name="category_id" class="form-select">
                    <option value="">Semua Kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn tp-btn-navy">Terapkan</button>
                @if ($search !== '' || $selectedCategoryId !== null)
                    <a href="{{ route('master.products.index') }}" class="btn tp-btn-outline-navy">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if ($products->isEmpty())
        <x-empty-state
            :title="($search !== '' || $selectedCategoryId !== null) ? 'Produk tidak ditemukan' : 'Belum ada data produk'"
            :description="($search !== '' || $selectedCategoryId !== null) ? 'Tidak ada produk yang cocok dengan filter kategori atau kata kunci pencarian.' : 'Daftarkan identitas produk terlebih dahulu di Master Produk. Harga modal, kuantitas, HPP, keuntungan, dan estimasi PPN dimasukkan pada menu Perhitungan.'"
        >
            @if ($search !== '' || $selectedCategoryId !== null)
                <a href="{{ route('master.products.index') }}" class="btn tp-btn-outline-navy btn-sm">Tampilkan Semua</a>
            @else
                <a href="{{ route('master.products.create') }}" class="btn tp-btn-mustard btn-sm">+ Tambah Produk</a>
            @endif
        </x-empty-state>
    @else
        {{-- Desktop Ledger Table --}}
        <div class="d-none d-md-block">
            <table class="tp-ledger-table">
                <thead>
                    <tr>
                        <th style="width: 140px;">Kode</th>
                        <th>Nama Produk</th>
                        <th>Kategori</th>
                        <th>Satuan</th>
                        <th>Status Perhitungan</th>
                        <th class="text-end" style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        <tr>
                            <td class="tp-num text-muted">{{ $product->code ?: '—' }}</td>
                            <td class="fw-semibold">{{ $product->name }}</td>
                            <td>{{ $product->category?->name ?? '—' }}</td>
                            <td>
                                {{ $product->unit?->name ?? '—' }}
                                @if ($product->unit?->symbol)
                                    <span class="text-muted small">({{ $product->unit->symbol }})</span>
                                @endif
                            </td>
                            <td>
                                @if ($product->calculation_exists)
                                    <span class="tp-status-pill tp-status-pill-mustard">Perhitungan aktif</span>
                                @else
                                    <span class="tp-status-pill">Belum dihitung</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('master.products.edit', $product) }}" class="btn tp-btn-outline-navy tp-action-link me-1">
                                    Edit
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-outline-danger tp-action-link"
                                    data-bs-toggle="modal"
                                    data-bs-target="#tpConfirmModal"
                                    data-confirm-title="Hapus Master Produk"
                                    data-confirm-message="Apakah Anda yakin ingin menghapus produk &quot;{{ $product->name }}&quot;?"
                                    data-confirm-action="{{ route('master.products.destroy', $product) }}"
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

        {{-- Mobile Responsive Ledger List --}}
        <div class="d-md-none tp-ledger-mobile-list">
            @foreach ($products as $product)
                <article class="tp-ledger-mobile-item">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            @if ($product->code)
                                <div class="small text-muted tp-num">{{ $product->code }}</div>
                            @endif
                            <h2 class="h6 fw-bold mb-0">{{ $product->name }}</h2>
                        </div>
                        @if ($product->calculation_exists)
                            <span class="tp-status-pill tp-status-pill-mustard flex-shrink-0">Perhitungan aktif</span>
                        @else
                            <span class="tp-status-pill flex-shrink-0">Belum dihitung</span>
                        @endif
                    </div>
                    <div class="small text-muted mb-2">
                        {{ $product->category?->name ?? '—' }} · {{ $product->unit?->name ?? '—' }}@if ($product->unit?->symbol) ({{ $product->unit->symbol }})@endif
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('master.products.edit', $product) }}" class="btn tp-btn-outline-navy btn-sm flex-fill">Edit</a>
                        <button
                            type="button"
                            class="btn btn-outline-danger btn-sm flex-fill"
                            data-bs-toggle="modal"
                            data-bs-target="#tpConfirmModal"
                            data-confirm-title="Hapus Master Produk"
                            data-confirm-message="Apakah Anda yakin ingin menghapus produk &quot;{{ $product->name }}&quot;?"
                            data-confirm-action="{{ route('master.products.destroy', $product) }}"
                            data-confirm-method="DELETE"
                            data-confirm-button="Hapus"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($products->hasPages())
            <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $products->firstItem() }}–{{ $products->lastItem() }} dari {{ $products->total() }} produk
                </div>
                {{ $products->links() }}
            </div>
        @endif
    @endif
@endsection
