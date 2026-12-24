@extends('layouts.app')

@section('title', 'Detail Perhitungan — ' . ($calculation->product?->name ?? 'Produk'))

@section('content')
    @php
        $product = $calculation->product;
        $unitName = $product?->unit?->name ?? '—';
        $unitSymbol = $product?->unit?->symbol;
        $unitLabel = $unitSymbol ?: ($product?->unit?->name ?? '');
        $taxRecord = $calculation->primaryTax();
        $hasValidatedTax = $calculation->hasValidatedTaxEstimation();
        $simulatedSellingPrice = $calculation->resolvedSimulatedSellingPrice();
        $simulatedSellingPricePerUnit = $calculation->resolvedSimulatedSellingPricePerUnit();
        $dppFactorDisplay = $taxRecord?->dppFactorLabel() !== '—'
            ? $taxRecord?->dppFactorLabel()
            : config('tax.ppn.dpp_factor_numerator', 11).'/'.config('tax.ppn.dpp_factor_denominator', 12);
        $taxRateDisplay = $taxRecord?->tax_rate !== null
            ? \App\Models\Calculation::formatPercent($taxRecord->tax_rate)
            : \App\Models\Calculation::formatPercent(config('tax.ppn.rate_percent', '12'));
        $regulationReference = $taxRecord?->regulation_reference ?: config('tax.ppn.regulation_reference');
        $taxDisclaimer = $taxRecord?->simulation_disclaimer ?: config('tax.ppn.disclaimer');
    @endphp

    <x-page-header
        :title="$product?->name ?? 'Detail Perhitungan'"
        subtitle="Rincian perhitungan aktif tersimpan di database (HPP, keuntungan atas modal, harga jual dasar, dan simulasi estimasi PPN)."
    >
        <x-slot:actions>
            <a href="{{ route('calculations.index') }}" class="btn tp-btn-outline-navy">Daftar</a>
            <a href="{{ route('calculations.edit', $calculation) }}" class="btn tp-btn-mustard">Edit / Hitung Ulang</a>
            <button
                type="button"
                class="btn btn-outline-danger"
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
        </x-slot:actions>
    </x-page-header>

    <hr class="tp-divider mt-0">

    {{-- Ringkasan Angka Utama (Editorial Financial Workspace) --}}
    <section class="mb-4" aria-label="Ringkasan Angka Utama">
        <div class="row g-4 align-items-start">
            <div class="col-12 col-md-4">
                <div class="tp-detail-grid-label">Total HPP</div>
                <div class="tp-kpi-number fs-2">{{ \App\Models\Calculation::formatRupiah($calculation->total_hpp) }}</div>
                <div class="small text-muted mt-1 tp-num">
                    HPP / unit: {{ \App\Models\Calculation::formatRupiah($calculation->hpp_per_unit) }}
                </div>
            </div>
            <div class="col-12 col-md-4 border-lg-start ps-lg-4">
                <div class="tp-detail-grid-label">Keuntungan ({{ \App\Models\Calculation::formatPercent($calculation->profit_margin_percent) }} dari Modal)</div>
                <div class="tp-kpi-number fs-2">{{ \App\Models\Calculation::formatRupiah($calculation->profit_amount) }}</div>
                <div class="small text-muted mt-1 tp-num">
                    Total Modal: {{ \App\Models\Calculation::formatRupiah($calculation->total_cost) }}
                </div>
            </div>
            <div class="col-12 col-md-4 border-lg-start ps-lg-4">
                <div class="tp-detail-grid-label">Harga Jual Dasar Total (Aktual)</div>
                <div class="tp-kpi-number fs-2">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</div>
                <div class="small text-muted mt-1 tp-num">
                    Harga Jual Dasar / unit: {{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price_per_unit) }}
                </div>
                @if ($hasValidatedTax && $simulatedSellingPrice !== null)
                    <div class="small text-muted mt-1 tp-num">
                        Simulasi + PPN: <strong>{{ \App\Models\Calculation::formatRupiah($simulatedSellingPrice) }}</strong>
                        @if ($simulatedSellingPricePerUnit !== null)
                            ({{ \App\Models\Calculation::formatRupiah($simulatedSellingPricePerUnit) }}/unit)
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    <hr class="tp-divider">

    {{-- A. IDENTITAS PRODUK & B. MODAL PEMBELIAN --}}
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="tp-calc-step-label">Bagian A</div>
            <h2 class="tp-section-title mb-3">Identitas Produk</h2>
            <div class="tp-product-readonly-strip">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="tp-detail-grid-label">Kode Produk</div>
                        <div class="tp-detail-grid-value tp-num">{{ $product?->code ?: '—' }}</div>
                    </div>
                    <div class="col-6">
                        <div class="tp-detail-grid-label">Nama Produk</div>
                        <div class="tp-detail-grid-value">{{ $product?->name ?? '—' }}</div>
                    </div>
                    <div class="col-6">
                        <div class="tp-detail-grid-label">Kategori</div>
                        <div class="tp-detail-grid-value">{{ $product?->category?->name ?? '—' }}</div>
                    </div>
                    <div class="col-6">
                        <div class="tp-detail-grid-label">Satuan</div>
                        <div class="tp-detail-grid-value">
                            {{ $unitName }}@if ($unitSymbol) ({{ $unitSymbol }})@endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="tp-calc-step-label">Bagian B</div>
            <h2 class="tp-section-title mb-3">Modal Pembelian</h2>
            <div class="tp-product-readonly-strip">
                <div class="row g-3">
                    <div class="col-6">
                        <div class="tp-detail-grid-label">Kuantitas</div>
                        <div class="tp-detail-grid-value tp-num">
                            {{ $calculation->formattedQuantity() }} {{ $unitLabel }}
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="tp-detail-grid-label">Harga Modal / Unit</div>
                        <div class="tp-detail-grid-value tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->unit_cost) }}</div>
                    </div>
                    <div class="col-12 pt-2 border-top d-flex justify-content-between align-items-baseline">
                        <span class="tp-detail-grid-label mb-0">Total Modal Pembelian</span>
                        <span class="fw-bold tp-num fs-5">{{ \App\Models\Calculation::formatRupiah($calculation->total_cost) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <hr class="tp-divider">

    {{-- C. RINCIAN BIAYA --}}
    <section aria-labelledby="detailCostsHeading">
        <div class="tp-calc-step-label">Bagian C</div>
        <h2 id="detailCostsHeading" class="tp-section-title mb-3">Rincian Biaya</h2>

        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <h3 class="h6 fw-bold mb-0">Biaya Pengadaan / Langsung</h3>
                    <span class="fw-bold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->procurement_cost_total) }}</span>
                </div>

                @if ($procurementDetails->isEmpty())
                    <p class="small text-muted mb-0 py-2 border-top">Tidak ada komponen biaya pengadaan.</p>
                @else
                    <table class="tp-ledger-table">
                        <thead>
                            <tr>
                                <th>Komponen</th>
                                <th>Keterangan</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($procurementDetails as $detail)
                                <tr>
                                    <td class="fw-semibold">{{ $detail->costComponent?->name ?? '—' }}</td>
                                    <td class="text-muted">{{ $detail->notes ?: '—' }}</td>
                                    <td class="text-end tp-num">{{ \App\Models\Calculation::formatRupiah($detail->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            <div class="col-12 col-lg-6">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <h3 class="h6 fw-bold mb-0">Biaya Operasional</h3>
                    <span class="fw-bold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->operational_cost_total) }}</span>
                </div>

                @if ($operationalDetails->isEmpty())
                    <p class="small text-muted mb-0 py-2 border-top">Tidak ada komponen biaya operasional.</p>
                @else
                    <table class="tp-ledger-table">
                        <thead>
                            <tr>
                                <th>Komponen</th>
                                <th>Keterangan</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($operationalDetails as $detail)
                                <tr>
                                    <td class="fw-semibold">{{ $detail->costComponent?->name ?? '—' }}</td>
                                    <td class="text-muted">{{ $detail->notes ?: '—' }}</td>
                                    <td class="text-end tp-num">{{ \App\Models\Calculation::formatRupiah($detail->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </section>

    <hr class="tp-divider">

    {{-- D. HASIL PERHITUNGAN & E. ESTIMASI PPN --}}
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="tp-calc-step-label">Bagian D</div>
            <h2 class="tp-section-title mb-3">Hasil Perhitungan</h2>
            <div class="tp-calc-summary">
                <div class="tp-summary-line">
                    <span class="text-muted">Total Modal Pembelian</span>
                    <span class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->total_cost) }}</span>
                </div>
                <div class="tp-summary-line">
                    <span class="text-muted">Total Biaya Pengadaan</span>
                    <span class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->procurement_cost_total) }}</span>
                </div>
                <div class="tp-summary-line">
                    <span class="text-muted">Total Biaya Operasional</span>
                    <span class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->operational_cost_total) }}</span>
                </div>
                <div class="tp-summary-line tp-summary-line-divider">
                    <span class="fw-bold">Total HPP</span>
                    <span class="fw-bold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->total_hpp) }}</span>
                </div>
                <div class="tp-summary-line pt-0">
                    <span class="small text-muted">HPP per Unit</span>
                    <span class="small fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->hpp_per_unit) }}</span>
                </div>
                <div class="tp-summary-line tp-summary-line-divider">
                    <span class="text-muted">Target Keuntungan (dari Modal)</span>
                    <span class="fw-semibold tp-num">{{ \App\Models\Calculation::formatPercent($calculation->profit_margin_percent) }}</span>
                </div>
                <div class="tp-summary-line pt-0">
                    <span class="text-muted">Nominal Keuntungan</span>
                    <span class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->profit_amount) }}</span>
                </div>
                <div class="tp-summary-line tp-summary-line-divider">
                    <span class="fw-bold">Harga Jual Dasar Total</span>
                    <span class="fw-bold tp-num fs-5">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</span>
                </div>
                <div class="tp-summary-line pt-0">
                    <span class="small text-muted">Harga Jual Dasar per Unit</span>
                    <span class="small fw-bold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price_per_unit) }}</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="tp-calc-step-label">Bagian E · Simulasi Non-PKP</div>
            <h2 class="tp-section-title mb-3">Estimasi PPN</h2>
            <div class="tp-calc-summary">
                <div class="tp-summary-line align-items-center">
                    <span class="text-muted">Status Simulasi</span>
                    <span class="tp-status-pill {{ $hasValidatedTax ? 'tp-status-pill-mustard' : '' }}">{{ $calculation->taxStatusLabel() }}</span>
                </div>

                @if ($hasValidatedTax)
                    <div class="tp-summary-line">
                        <span class="text-muted">Skenario Referensi</span>
                        <span class="fw-semibold text-end">{{ config('tax.ppn.scenario_label') }}</span>
                    </div>
                    <div class="tp-summary-line">
                        <span class="text-muted">Harga Jual Dasar (Dasar Simulasi)</span>
                        <span class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</span>
                    </div>
                    <div class="tp-summary-line">
                        <span class="text-muted">Faktor DPP Nilai Lain</span>
                        <span class="fw-semibold tp-num">{{ $dppFactorDisplay }}</span>
                    </div>
                    <div class="tp-summary-line">
                        <span class="text-muted">DPP Nilai Lain</span>
                        <span class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->tax_base_amount) }}</span>
                    </div>
                    <div class="tp-summary-line">
                        <span class="text-muted">Tarif PPN</span>
                        <span class="fw-semibold tp-num">{{ $taxRateDisplay }}</span>
                    </div>
                    <div class="tp-summary-line tp-summary-line-divider">
                        <span class="fw-bold">Nominal Estimasi PPN</span>
                        <span class="fw-bold tp-num fs-5">{{ \App\Models\Calculation::formatRupiah($calculation->tax_estimation_amount) }}</span>
                    </div>
                    <div class="tp-tax-sim-box mt-2 mb-2">
                        <div class="tp-summary-line py-0 align-items-baseline">
                            <div>
                                <span class="fw-bold d-block">Harga Jual Simulasi</span>
                                <span class="small text-muted" style="font-size: 0.72rem;">Harga Jual Dasar + Estimasi PPN (bukan tagihan aktual)</span>
                            </div>
                            <span class="tp-tax-sim-price fs-5">{{ \App\Models\Calculation::formatRupiah($simulatedSellingPrice) }}</span>
                        </div>
                        @if ($simulatedSellingPricePerUnit !== null)
                            <div class="tp-summary-line pt-1 pb-0 mt-1 border-top">
                                <span class="small text-muted">Harga Jual Simulasi / Unit</span>
                                <span class="small fw-bold tp-num text-secondary">{{ \App\Models\Calculation::formatRupiah($simulatedSellingPricePerUnit) }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="tp-summary-line pt-1">
                        <span class="small text-muted">Referensi Ketentuan</span>
                        <span class="small text-end">{{ $regulationReference }}</span>
                    </div>
                    <div class="tp-summary-line-divider">
                        <p class="small text-muted mb-0">
                            <strong>Status Perusahaan: Non-PKP (CV. Tihani Mafaza).</strong>
                            {{ $taxDisclaimer }} Simulasi ini bukan kewajiban pajak aktual, bukan penerbitan Faktur Pajak, dan tidak mengubah Harga Jual Dasar aktual perusahaan.
                        </p>
                    </div>
                @else
                    <div class="tp-summary-line">
                        <span class="text-muted">DPP Nilai Lain</span>
                        <span class="fw-semibold tp-num">Belum tersedia</span>
                    </div>
                    <div class="tp-summary-line">
                        <span class="text-muted">Nominal Estimasi PPN</span>
                        <span class="fw-semibold tp-num">Belum tersedia</span>
                    </div>
                    <div class="tp-summary-line-divider">
                        <p class="small text-muted mb-0">
                            CV. Tihani Mafaza berstatus <strong>Non-PKP</strong>. Data estimasi PPN belum terisi untuk perhitungan ini. Gunakan fitur <strong>Edit / Hitung Ulang</strong> atau mekanisme backfill untuk melengkapi simulasi PPN tanpa mengubah HPP, keuntungan, dan Harga Jual Dasar.
                        </p>
                    </div>
                @endif
            </div>

            @if ($calculation->notes)
                <div class="mt-4">
                    <div class="tp-detail-grid-label">Catatan Perhitungan</div>
                    <p class="small text-secondary mb-0">{{ $calculation->notes }}</p>
                </div>
            @endif
        </div>
    </div>
@endsection
