@extends('layouts.app')

@section('title', 'Komponen Biaya')

@section('content')
    <x-page-header
        title="Komponen Biaya"
        subtitle="Master jenis komponen biaya pengadaan/langsung dan biaya operasional. Nominal biaya dimasukkan saat proses Perhitungan."
    >
        <x-slot:actions>
            <a href="{{ route('master.cost-components.create') }}" class="btn tp-btn-mustard">
                <span class="d-none d-sm-inline">+ Tambah Komponen</span>
                <span class="d-sm-none">+ Tambah</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" action="{{ route('master.cost-components.index') }}" class="tp-filter-bar">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5 col-lg-4">
                <label for="searchCostComponents" class="visually-hidden">Cari komponen biaya</label>
                <input
                    id="searchCostComponents"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Cari nama atau keterangan komponen..."
                >
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <label for="filterCostType" class="visually-hidden">Filter jenis biaya</label>
                <select id="filterCostType" name="type" class="form-select">
                    <option value="">Semua Jenis Biaya</option>
                    @foreach ($typeLabels as $typeValue => $typeLabel)
                        <option value="{{ $typeValue }}" @selected($selectedType === $typeValue)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn tp-btn-navy">Terapkan</button>
                @if ($search !== '' || $selectedType !== '')
                    <a href="{{ route('master.cost-components.index') }}" class="btn tp-btn-outline-navy">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if ($costComponents->isEmpty())
        <x-empty-state
            :title="($search !== '' || $selectedType !== '') ? 'Komponen biaya tidak ditemukan' : 'Belum ada komponen biaya'"
            :description="($search !== '' || $selectedType !== '') ? 'Tidak ada komponen biaya yang cocok dengan filter atau kata kunci pencarian.' : 'Tambahkan jenis komponen biaya pengadaan (mis. Ongkos Kirim, Packing, Parkir) atau operasional (mis. Administrasi, Transportasi).'"
        >
            @if ($search !== '' || $selectedType !== '')
                <a href="{{ route('master.cost-components.index') }}" class="btn tp-btn-outline-navy btn-sm">Tampilkan Semua</a>
            @else
                <a href="{{ route('master.cost-components.create') }}" class="btn tp-btn-mustard btn-sm">+ Tambah Komponen</a>
            @endif
        </x-empty-state>
    @else
        {{-- Desktop Ledger Table --}}
        <div class="d-none d-md-block">
            <table class="tp-ledger-table">
                <thead>
                    <tr>
                        <th>Nama Komponen</th>
                        <th>Jenis Biaya</th>
                        <th>Keterangan</th>
                        <th class="text-end">Digunakan</th>
                        <th class="text-end" style="width: 170px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($costComponents as $component)
                        <tr>
                            <td class="fw-semibold">{{ $component->name }}</td>
                            <td>
                                <span class="tp-status-pill {{ $component->type === \App\Models\CostComponent::TYPE_PROCUREMENT ? 'tp-badge-procurement' : 'tp-badge-operational' }}">
                                    {{ $component->typeLabel() }}
                                </span>
                            </td>
                            <td class="text-muted">{{ $component->description ?: '—' }}</td>
                            <td class="text-end tp-num">
                                <span class="tp-status-pill">{{ $component->calculation_details_count }} rincian</span>
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('master.cost-components.edit', $component) }}" class="btn tp-btn-outline-navy tp-action-link me-1">
                                    Edit
                                </a>
                                <button
                                    type="button"
                                    class="btn btn-outline-danger tp-action-link"
                                    data-bs-toggle="modal"
                                    data-bs-target="#tpConfirmModal"
                                    data-confirm-title="Hapus Komponen Biaya"
                                    data-confirm-message="Apakah Anda yakin ingin menghapus komponen biaya &quot;{{ $component->name }}&quot;?"
                                    data-confirm-action="{{ route('master.cost-components.destroy', $component) }}"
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
            @foreach ($costComponents as $component)
                <article class="tp-ledger-mobile-item">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                        <h2 class="h6 fw-bold mb-0">{{ $component->name }}</h2>
                        <span class="tp-status-pill flex-shrink-0 {{ $component->type === \App\Models\CostComponent::TYPE_PROCUREMENT ? 'tp-badge-procurement' : 'tp-badge-operational' }}">
                            {{ $component->typeLabel() }}
                        </span>
                    </div>
                    @if ($component->description)
                        <p class="small text-muted mb-1">{{ $component->description }}</p>
                    @endif
                    <div class="small text-muted mb-2 tp-num">Digunakan pada {{ $component->calculation_details_count }} rincian perhitungan</div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('master.cost-components.edit', $component) }}" class="btn tp-btn-outline-navy btn-sm flex-fill">Edit</a>
                        <button
                            type="button"
                            class="btn btn-outline-danger btn-sm flex-fill"
                            data-bs-toggle="modal"
                            data-bs-target="#tpConfirmModal"
                            data-confirm-title="Hapus Komponen Biaya"
                            data-confirm-message="Apakah Anda yakin ingin menghapus komponen biaya &quot;{{ $component->name }}&quot;?"
                            data-confirm-action="{{ route('master.cost-components.destroy', $component) }}"
                            data-confirm-method="DELETE"
                            data-confirm-button="Hapus"
                        >
                            Hapus
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($costComponents->hasPages())
            <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="small text-muted">
                    Menampilkan {{ $costComponents->firstItem() }}–{{ $costComponents->lastItem() }} dari {{ $costComponents->total() }} komponen
                </div>
                {{ $costComponents->links() }}
            </div>
        @endif
    @endif
@endsection
