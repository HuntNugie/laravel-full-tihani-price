@extends('layouts.app')

@section('title', 'Kategori Produk')

@section('content')
    <x-page-header
        title="Kategori Produk"
        subtitle="Master referensi pengelompokan produk untuk katalog dan perhitungan HPP."
    >
        <x-slot:actions>
            <a href="{{ route('master.categories.create') }}" class="btn tp-btn-mustard">
                <span class="d-none d-sm-inline">+ Tambah Kategori</span>
                <span class="d-sm-none">+ Tambah</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('master.categories.index') }}" class="tp-filter-bar">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6 col-lg-5">
                <label for="searchCategories" class="visually-hidden">Cari kategori produk</label>
                <input
                    id="searchCategories"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Cari nama atau keterangan kategori..."
                >
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn tp-btn-navy">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('master.categories.index') }}" class="btn tp-btn-outline-navy">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if ($categories->isEmpty())
        <x-empty-state
            :title="$search !== '' ? 'Kategori tidak ditemukan' : 'Belum ada kategori produk'"
            :description="$search !== '' ? 'Tidak ada kategori yang cocok dengan kata kunci pencarian Anda.' : 'Tambahkan kategori produk terlebih dahulu sebelum mendaftarkan master Produk.'"
        >
            @if ($search !== '')
                <a href="{{ route('master.categories.index') }}" class="btn tp-btn-outline-navy btn-sm">Tampilkan Semua</a>
            @else
                <a href="{{ route('master.categories.create') }}" class="btn tp-btn-mustard btn-sm">+ Tambah Kategori</a>
            @endif
        </x-empty-state>
    @else
        {{-- Desktop Ledger Table --}}
        <div class="d-none d-md-block">
            <table class="tp-ledger-table">
                <thead>
                    <tr>
                        <th>Nama Kategori</th>
                        <th>Keterangan</th>
                        <th class="text-end">Digunakan</th>
                        <th class="text-end" style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->name }}</td>
                            <td class="text-muted">{{ $category->description ?: '—' }}</td>
                            <td class="text-end tp-num">
                                <span class="tp-status-pill">{{ $category->products_count }} produk</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('master.categories.edit', $category) }}" class="btn tp-btn-outline-navy tp-action-link me-1">
                                    Edit
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-outline-danger tp-action-link"
                                    data-bs-toggle="modal"
                                    data-bs-target="#tpConfirmModal"
                                    data-confirm-title="Hapus Kategori Produk"
                                    data-confirm-message="Apakah Anda yakin ingin menghapus kategori &quot;{{ $category->name }}&quot;?"
                                    data-confirm-action="{{ route('master.categories.destroy', $category) }}"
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
            @foreach ($categories as $category)
                <article class="tp-ledger-mobile-item">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <h2 class="h6 fw-bold mb-0">{{ $category->name }}</h2>
                        <span class="tp-status-pill tp-num flex-shrink-0">{{ $category->products_count }} produk</span>
                    </div>
                    @if ($category->description)
                        <p class="small text-muted mb-2">{{ $category->description }}</p>
                    @endif
                    <div class="d-flex gap-2 mt-2">
                        <a href="{{ route('master.categories.edit', $category) }}" class="btn tp-btn-outline-navy btn-sm flex-fill">Edit</a>
                        <button
                            type="button"
                            class="btn btn-outline-danger btn-sm flex-fill"
                            data-bs-toggle="modal"
                            data-bs-target="#tpConfirmModal"
                            data-confirm-title="Hapus Kategori Produk"
                            data-confirm-message="Apakah Anda yakin ingin menghapus kategori &quot;{{ $category->name }}&quot;?"
                            data-confirm-action="{{ route('master.categories.destroy', $category) }}"
                            data-confirm-method="DELETE"
                            data-confirm-button="Hapus"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($categories->hasPages())
            <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $categories->firstItem() }}–{{ $categories->lastItem() }} dari {{ $categories->total() }} kategori
                </div>
                {{ $categories->links() }}
            </div>
        @endif
    @endif
@endsection
