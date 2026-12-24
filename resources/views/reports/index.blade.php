@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    @php
        $filterKey = md5(json_encode(['q' => $search, 'category_id' => $selectedCategoryId]));
    @endphp

    <x-page-header
        title="Laporan Perhitungan"
        subtitle="Pilih seluruh atau sebagian data perhitungan aktif untuk diekspor ke PDF (DOMPDF) maupun Excel (.xlsx)."
    />

    <form method="GET" action="{{ route('reports.index') }}" class="tp-filter-bar">
        <div class="row g-2 align-items-center">
            <div class="col-12 col-md-5 col-lg-4">
                <label for="searchReports" class="visually-hidden">Cari produk laporan</label>
                <input
                    id="searchReports"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    class="form-control"
                    placeholder="Cari kode atau nama produk..."
                >
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <label for="filterReportCategory" class="visually-hidden">Filter kategori laporan</label>
                <select id="filterReportCategory" name="category_id" class="form-select">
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
                    <a href="{{ route('reports.index') }}" class="btn tp-btn-outline-navy">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @if ($calculations->isEmpty())
        <x-empty-state
            :title="($search !== '' || $selectedCategoryId !== null) ? 'Data laporan tidak ditemukan' : 'Belum ada data perhitungan aktif'"
            :description="($search !== '' || $selectedCategoryId !== null) ? 'Tidak ada perhitungan aktif yang cocok dengan pencarian atau filter kategori.' : 'Tambahkan perhitungan produk pada menu Perhitungan terlebih dahulu untuk membuat laporan PDF dan Excel.'"
        >
            @if ($search !== '' || $selectedCategoryId !== null)
                <a href="{{ route('reports.index') }}" class="btn tp-btn-outline-navy btn-sm">Tampilkan Semua</a>
            @else
                <a href="{{ route('calculations.create') }}" class="btn tp-btn-mustard btn-sm">+ Tambah Perhitungan</a>
            @endif
        </x-empty-state>
    @else
        <div data-report-root data-total-matching="{{ $totalMatchingCount }}" data-matching-ids="{{ json_encode($matchingIds) }}" data-filter-key="{{ $filterKey }}">
            <div class="alert tp-alert tp-alert-danger d-none mb-3" role="alert" data-report-client-alert></div>

            {{-- Toolbar Pemilihan Data & Tombol Ekspor --}}
            <div class="tp-report-selection-bar">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="tp-status-pill tp-status-pill-mustard tp-num">
                        Dipilih: <strong data-report-selected-count>0</strong>
                    </span>
                    <button type="button" class="btn tp-btn-outline-navy btn-sm" data-report-btn-select-all>
                        Pilih Semua ({{ $totalMatchingCount }})
                    </button>
                    <button type="button" class="btn tp-btn-outline-navy btn-sm" data-report-btn-clear disabled>
                        Batalkan Pilihan
                    </button>
                    <span class="small text-muted d-none d-xl-inline" data-report-mode-note>
                        Belum ada data dipilih. Centang baris atau klik Pilih Semua.
                    </span>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('reports.export.pdf') }}" data-report-export-form>
                        @csrf
                        <input type="hidden" name="q" value="{{ $search }}">
                        @if ($selectedCategoryId !== null)
                            <input type="hidden" name="category_id" value="{{ $selectedCategoryId }}">
                        @endif
                        <div data-report-dynamic-inputs></div>
                        <button type="submit" class="btn tp-btn-navy btn-sm">
                            Ekspor PDF
                        </button>
                    </form>

                    <form method="POST" action="{{ route('reports.export.excel') }}" data-report-export-form>
                        @csrf
                        <input type="hidden" name="q" value="{{ $search }}">
                        @if ($selectedCategoryId !== null)
                            <input type="hidden" name="category_id" value="{{ $selectedCategoryId }}">
                        @endif
                        <div data-report-dynamic-inputs></div>
                        <button type="submit" class="btn tp-btn-mustard btn-sm">
                            Ekspor Excel (.xlsx)
                        </button>
                    </form>
                </div>
            </div>

            {{-- Desktop Ledger Table --}}
            <div class="d-none d-lg-block table-responsive">
                <table class="tp-ledger-table tp-ledger-table-report">
                    <thead>
                        <tr>
                            <th style="width: 32px;">
                                <input type="checkbox" class="form-check-input tp-report-checkbox" data-report-select-all aria-label="Pilih semua data sesuai filter">
                            </th>
                            <th>Kode / Produk</th>
                            <th>Kategori</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Total Modal</th>
                            <th class="text-end">Biaya Tambahan</th>
                            <th class="text-end">Total HPP</th>
                            <th class="text-end">Keuntungan</th>
                            <th class="text-end">Harga Jual Dasar</th>
                            <th class="text-end">Estimasi PPN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($calculations as $calculation)
                            @php
                                $product = $calculation->product;
                                $unitLabel = $product?->unit?->symbol ?: ($product?->unit?->name ?? '');
                            @endphp
                            <tr>
                                <td>
                                    <input
                                        type="checkbox"
                                        class="form-check-input tp-report-checkbox"
                                        value="{{ $calculation->id }}"
                                        data-report-row-checkbox
                                        aria-label="Pilih {{ $product?->name }}"
                                    >
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $product?->name ?? '—' }}</div>
                                    <div class="small text-muted tp-num">{{ $product?->code ?: 'Tanpa kode' }}</div>
                                </td>
                                <td>{{ $product?->category?->name ?? '—' }}</td>
                                <td class="text-end tp-num text-nowrap">{{ $calculation->formattedQuantity() }} {{ $unitLabel }}</td>
                                <td class="text-end tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->total_cost) }}</td>
                                <td class="text-end tp-num">
                                    <div>{{ \App\Models\Calculation::formatRupiah($calculation->procurement_cost_total) }}</div>
                                    <div class="small text-muted">Op: {{ \App\Models\Calculation::formatRupiah($calculation->operational_cost_total) }}</div>
                                </td>
                                <td class="text-end tp-num fw-semibold">{{ \App\Models\Calculation::formatRupiah($calculation->total_hpp) }}</td>
                                <td class="text-end tp-num">
                                    <div>{{ \App\Models\Calculation::formatRupiah($calculation->profit_amount) }}</div>
                                    <div class="small text-muted">{{ \App\Models\Calculation::formatPercent($calculation->profit_margin_percent) }}</div>
                                </td>
                                <td class="text-end tp-num fw-bold">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</td>
                                <td class="text-end">
                                    @if ($calculation->hasValidatedTaxEstimation())
                                        <div class="tp-num fw-semibold">{{ \App\Models\Calculation::formatRupiah($calculation->tax_estimation_amount) }}</div>
                                        <div class="small text-muted tp-num">DPP: {{ \App\Models\Calculation::formatRupiah($calculation->tax_base_amount) }}</div>
                                        <div class="small text-muted tp-num">Simulasi: {{ \App\Models\Calculation::formatRupiah($calculation->resolvedSimulatedSellingPrice()) }}</div>
                                        <div class="small text-muted tp-num">Sim/unit: {{ \App\Models\Calculation::formatRupiah($calculation->resolvedSimulatedSellingPricePerUnit()) }}</div>
                                    @else
                                        <span class="tp-status-pill">{{ $calculation->taxStatusLabel() }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile & Tablet Responsive Ledger List --}}
            <div class="d-lg-none tp-ledger-mobile-list">
                @foreach ($calculations as $calculation)
                    @php
                        $product = $calculation->product;
                        $unitLabel = $product?->unit?->symbol ?: ($product?->unit?->name ?? '');
                    @endphp
                    <article class="tp-ledger-mobile-item">
                        <div class="d-flex align-items-start gap-2 mb-2">
                            <input
                                type="checkbox"
                                class="form-check-input tp-report-checkbox mt-1"
                                value="{{ $calculation->id }}"
                                data-report-row-checkbox
                                aria-label="Pilih {{ $product?->name }}"
                            >
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        @if ($product?->code)
                                            <div class="small text-muted tp-num">{{ $product->code }}</div>
                                        @endif
                                        <h2 class="h6 fw-bold mb-0">{{ $product?->name ?? '—' }}</h2>
                                        <div class="small text-muted">{{ $product?->category?->name ?? '—' }} &middot; {{ $calculation->formattedQuantity() }} {{ $unitLabel }}</div>
                                    </div>
                                    @if ($calculation->hasValidatedTaxEstimation())
                                        <span class="tp-status-pill tp-status-pill-mustard tp-num flex-shrink-0">
                                            Est. PPN: {{ \App\Models\Calculation::formatRupiah($calculation->tax_estimation_amount) }}
                                        </span>
                                    @else
                                        <span class="tp-status-pill flex-shrink-0">PPN: {{ $calculation->taxStatusLabel() }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="row g-2 small ps-4">
                            <div class="col-6">
                                <div class="text-muted" style="font-size: 0.72rem;">Total Modal</div>
                                <div class="tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->total_cost) }}</div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted" style="font-size: 0.72rem;">Pengadaan / Operasional</div>
                                <div class="tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->procurement_cost_total) }} / {{ \App\Models\Calculation::formatRupiah($calculation->operational_cost_total) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted" style="font-size: 0.72rem;">Total HPP</div>
                                <div class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->total_hpp) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted" style="font-size: 0.72rem;">Keuntungan ({{ \App\Models\Calculation::formatPercent($calculation->profit_margin_percent) }})</div>
                                <div class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->profit_amount) }}</div>
                            </div>
                            <div class="col-4">
                                <div class="text-muted" style="font-size: 0.72rem;">Harga Jual Dasar</div>
                                <div class="fw-bold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</div>
                            </div>
                            @if ($calculation->hasValidatedTaxEstimation())
                                <div class="col-4">
                                    <div class="text-muted" style="font-size: 0.72rem;">DPP (11/12)</div>
                                    <div class="tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->tax_base_amount) }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="text-muted" style="font-size: 0.72rem;">Simulasi Total</div>
                                    <div class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->resolvedSimulatedSellingPrice()) }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="text-muted" style="font-size: 0.72rem;">Simulasi / Unit</div>
                                    <div class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->resolvedSimulatedSellingPricePerUnit()) }}</div>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <p class="tp-sim-caption mt-3 mb-0">
                Catatan: {{ config('tax.ppn.disclaimer') }} Harga Jual Dasar merupakan harga jual aktual perusahaan.
            </p>

            @if ($calculations->hasPages())
                <div class="mt-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div class="small text-muted">
                        Menampilkan {{ $calculations->firstItem() }}–{{ $calculations->lastItem() }} dari {{ $calculations->total() }} perhitungan aktif
                    </div>
                    {{ $calculations->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
