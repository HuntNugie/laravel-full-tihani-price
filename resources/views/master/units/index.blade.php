@extends('layouts.app')

@section('title', 'Satuan Produk')

@section('content')
    <x-page-header
        title="Satuan Produk"
        subtitle="Master referensi satuan ukuran atau kemasan produk (mis. Unit, Pcs, Pack, Box, Set, Rim)."
    >
        <x-slot:actions>
            <a href="{{ route('master.units.create') }}" class="btn tp-btn-mustard">
                <span class="d-none d-sm-inline">+ Tambah Satuan</span>
                <span class="d-sm-none">+ Tambah</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('master.units.index') }}" class="tp-filter-bar">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-6 col-lg-5">
                <label for="searchUnits" class="visually-hidden">Cari satuan produk</label>
                <input
                    id="searchUnits"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Cari nama atau simbol satuan..."
                >
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn tp-btn-navy">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('master.units.index') }}" class="btn tp-btn-outline-navy">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if ($units->isEmpty())
        <x-empty-state
            :title="$search !== '' ? 'Satuan tidak ditemukan' : 'Belum ada satuan produk'"
            :description="$search !== '' ? 'Tidak ada satuan yang cocok dengan kata kunci pencarian Anda.' : 'Tambahkan satuan produk terlebih dahulu sebelum mendaftarkan master Produk.'"
        >
            @if ($search !== '')
                <a href="{{ route('master.units.index') }}" class="btn tp-btn-outline-navy btn-sm">Tampilkan Semua</a>
            @else
                <a href="{{ route('master.units.create') }}" class="btn tp-btn-mustard btn-sm">+ Tambah Satuan</a>
            @endif
        </x-empty-state>
    @else
        {{-- Desktop Ledger Table --}}
        <div class="d-none d-md-block">
            <table class="tp-ledger-table">
                <thead>
                    <tr>
                        <th>Nama Satuan</th>
                        <th>Simbol</th>
                        <th class="text-end">Digunakan</th>
                        <th class="text-end" style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($units as $unit)
                        <tr>
                            <td class="fw-semibold">{{ $unit->name }}</td>
                            <td class="text-muted">{{ $unit->symbol ?: '—' }}</td>
                            <td class="text-end tp-num">
                                <span class="tp-status-pill">{{ $unit->products_count }} produk</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('master.units.edit', $unit) }}" class="btn tp-btn-outline-navy tp-action-link me-1">
                                    Edit
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-outline-danger tp-action-link"
                                    data-bs-toggle="modal"
                                    data-bs-target="#tpConfirmModal"
                                    data-confirm-title="Hapus Satuan Produk"
                                    data-confirm-message="Apakah Anda yakin ingin menghapus satuan &quot;{{ $unit->name }}&quot;?"
                                    data-confirm-action="{{ route('master.units.destroy', $unit) }}"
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
            @foreach ($units as $unit)
                <article class="tp-ledger-mobile-item">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <div>
                            <h2 class="h6 fw-bold mb-0">{{ $unit->name }}</h2>
                            <div class="small text-muted">Simbol: {{ $unit->symbol ?: '—' }}</div>
                        </div>
                        <span class="tp-status-pill tp-num flex-shrink-0">{{ $unit->products_count }} produk</span>
                    </div>
                    <div class="d-flex gap-2 mt-2">
                        <a href="{{ route('master.units.edit', $unit) }}" class="btn tp-btn-outline-navy btn-sm flex-fill">Edit</a>
                        <button
                            type="button"
                            class="btn btn-outline-danger btn-sm flex-fill"
                            data-bs-toggle="modal"
                            data-bs-target="#tpConfirmModal"
                            data-confirm-title="Hapus Satuan Produk"
                            data-confirm-message="Apakah Anda yakin ingin menghapus satuan &quot;{{ $unit->name }}&quot;?"
                            data-confirm-action="{{ route('master.units.destroy', $unit) }}"
                            data-confirm-method="DELETE"
                            data-confirm-button="Hapus"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($units->hasPages())
            <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $units->firstItem() }}–{{ $units->lastItem() }} dari {{ $units->total() }} satuan
                </div>
                {{ $units->links() }}
            </div>
        @endif
    @endif
@endsection
