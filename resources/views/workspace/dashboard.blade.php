@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $formattedProgress = rtrim(rtrim(number_format($progressPercent, 1, ',', '.'), '0'), ',');
    @endphp

    <x-page-header title="Dashboard">
        <x-slot:actions>
            <a href="{{ route('calculations.create') }}" class="btn tp-btn-mustard">
                <span class="d-none d-sm-inline">+ Tambah Perhitungan</span>
                <span class="d-sm-none">+ Tambah</span>
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Main Financial Summary (Asimetris 2 area desktop, vertikal mobile) --}}
    <section aria-label="Ringkasan Keuangan Perhitungan Aktif">
        <div class="row g-4 align-items-start">
            <div class="col-12 col-lg-7 pe-lg-4">
                <div class="small fw-bold mb-2">Akumulasi HPP</div>
                <div class="tp-kpi-hero mb-2">{{ \App\Models\Calculation::formatRupiah($accumulatedHpp) }}</div>
                <div class="d-flex flex-wrap align-items-baseline gap-3">
                    <span class="text-muted">Total Keuntungan</span>
                    <span class="tp-kpi-number fs-4">{{ \App\Models\Calculation::formatRupiah($totalProfit) }}</span>
                </div>
            </div>

            <div class="col-12 col-lg-5 ps-lg-4 border-lg-start">
                <div class="small fw-bold mb-2">Perhitungan Produk</div>
                <div class="tp-kpi-hero mb-3">
                    <span>{{ number_format($activeCalculationsCount, 0, ',', '.') }}</span>
                    <span class="text-muted fw-normal mx-1">/</span>
                    <span>{{ number_format($totalProducts, 0, ',', '.') }}</span>
                </div>

                <div class="d-flex align-items-center gap-3 mb-2">
                    <div class="tp-progress-track" role="progressbar" aria-label="Progres perhitungan produk" aria-valuenow="{{ (int) round($progressPercent) }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="tp-progress-fill" style="width: {{ min(100, max(0, $progressPercent)) }}%;"></div>
                    </div>
                    <span class="fw-bold small tp-num">{{ $formattedProgress }}%</span>
                </div>

                <div class="small text-muted">
                    @if ($totalProducts === 0)
                        Belum ada produk terdaftar pada Master Produk.
                    @else
                        <span class="d-none d-sm-inline">{{ number_format($activeCalculationsCount, 0, ',', '.') }} produk sudah dihitung &middot; </span>{{ number_format($uncalculatedProductsCount, 0, ',', '.') }} produk belum dihitung
                    @endif
                </div>
            </div>
        </div>
    </section>

    <hr class="tp-divider">

    {{-- Analytics Section: Komposisi Biaya & HPP per Kategori --}}
    <section aria-label="Analitik Komposisi Biaya dan HPP per Kategori">
        <div class="row g-4 align-items-start">
            {{-- Area Kiri: Komposisi Biaya --}}
            <div class="col-12 col-lg-6 pe-lg-4">
                <h2 class="tp-section-title mb-3">Komposisi Biaya</h2>

                @if (! $costComposition['has_data'])
                    <x-empty-state
                        title="Belum ada komposisi biaya"
                        description="Visualisasi komposisi modal, biaya pengadaan, dan biaya operasional akan tampil otomatis setelah minimal satu perhitungan aktif disimpan."
                    />
                @else
                    @php
                        $modalPct = $costComposition['modal']['percent'];
                        $procPct = $costComposition['procurement']['percent'];
                        $operPct = $costComposition['operational']['percent'];
                        $fmtPct = fn (float $v) => rtrim(rtrim(number_format($v, 1, ',', '.'), '0'), ',') . '%';
                    @endphp

                    <div class="tp-stacked-bar mb-3" role="img" aria-label="Komposisi Biaya: Modal {{ $fmtPct($modalPct) }}, Pengadaan {{ $fmtPct($procPct) }}, Operasional {{ $fmtPct($operPct) }}">
                        @if ($modalPct > 0)
                            <div class="tp-stacked-segment tp-stacked-modal" style="width: {{ $modalPct }}%;" title="Modal: {{ \App\Models\Calculation::formatRupiah($costComposition['modal']['amount']) }}">
                                @if ($modalPct >= 10)
                                    {{ $fmtPct($modalPct) }}
                                @endif
                            </div>
                        @endif
                        @if ($procPct > 0)
                            <div class="tp-stacked-segment tp-stacked-procurement" style="width: {{ $procPct }}%;" title="Pengadaan: {{ \App\Models\Calculation::formatRupiah($costComposition['procurement']['amount']) }}">
                                @if ($procPct >= 10)
                                    {{ $fmtPct($procPct) }}
                                @endif
                            </div>
                        @endif
                        @if ($operPct > 0)
                            <div class="tp-stacked-segment tp-stacked-operational" style="width: {{ $operPct }}%;" title="Operasional: {{ \App\Models\Calculation::formatRupiah($costComposition['operational']['amount']) }}">
                                @if ($operPct >= 10)
                                    {{ $fmtPct($operPct) }}
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="d-flex flex-wrap gap-3 small">
                        <div class="d-flex align-items-center gap-2">
                            <span class="tp-legend-swatch" style="background-color: var(--tp-navy);"></span>
                            <span>Modal (<strong class="tp-num">{{ $fmtPct($modalPct) }}</strong>)</span>
                            <span class="text-muted tp-num d-none d-sm-inline">{{ \App\Models\Calculation::formatRupiah($costComposition['modal']['amount']) }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="tp-legend-swatch" style="background-color: var(--tp-mustard);"></span>
                            <span>Pengadaan (<strong class="tp-num">{{ $fmtPct($procPct) }}</strong>)</span>
                            <span class="text-muted tp-num d-none d-sm-inline">{{ \App\Models\Calculation::formatRupiah($costComposition['procurement']['amount']) }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="tp-legend-swatch" style="background-color: #D5DCE5;"></span>
                            <span>Operasional (<strong class="tp-num">{{ $fmtPct($operPct) }}</strong>)</span>
                            <span class="text-muted tp-num d-none d-sm-inline">{{ \App\Models\Calculation::formatRupiah($costComposition['operational']['amount']) }}</span>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Area Kanan: HPP per Kategori --}}
            <div class="col-12 col-lg-6 ps-lg-4 border-lg-start">
                <h2 class="tp-section-title mb-3">HPP per Kategori</h2>

                @if ($hppByCategory->isEmpty())
                    <x-empty-state
                        title="Belum ada HPP per kategori"
                        description="Distribusi total HPP per kategori produk akan tampil secara proporsional setelah perhitungan aktif tersedia."
                    />
                @else
                    <div class="tp-cat-bar-list">
                        @foreach ($hppByCategory as $catRow)
                            <div class="tp-cat-bar-row">
                                <div class="text-truncate fw-medium" title="{{ $catRow['name'] }}">{{ $catRow['name'] }}</div>
                                <div class="tp-cat-bar-track" aria-hidden="true">
                                    <div class="tp-cat-bar-fill" style="width: {{ max(4, min(100, $catRow['bar_percent'])) }}%;"></div>
                                </div>
                                <div class="text-end fw-semibold tp-num text-nowrap">
                                    {{ \App\Models\Calculation::formatRupiah($catRow['total_hpp']) }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

    <hr class="tp-divider">

    {{-- Perhitungan Terbaru --}}
    <section aria-label="Perhitungan Terbaru">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <h2 class="tp-section-title">Perhitungan Terbaru</h2>
            <a href="{{ route('calculations.index') }}" class="tp-link-mustard">
                <span>Lihat semua</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>

        @if ($recentCalculations->isEmpty())
            <x-empty-state
                title="Belum ada perhitungan aktif"
                description="Mulai dengan menambahkan produk di Master Data → Produk, lalu buat perhitungan HPP dan harga jual dasar pertama Anda."
            >
                <a href="{{ route('calculations.create') }}" class="btn tp-btn-mustard btn-sm">+ Tambah Perhitungan</a>
            </x-empty-state>
        @else
            {{-- Desktop Ledger Table --}}
            <div class="d-none d-md-block table-responsive">
                <table class="tp-ledger-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Kuantitas</th>
                            <th class="text-end">HPP</th>
                            <th class="text-end">Keuntungan</th>
                            <th class="text-end">Harga Jual Dasar</th>
                            <th class="text-end">Estimasi PPN</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentCalculations as $calculation)
                            @php
                                $product = $calculation->product;
                                $unitLabel = $product?->unit?->symbol ?: ($product?->unit?->name ?? '');
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $product?->name ?? '—' }}</td>
                                <td class="tp-num text-nowrap">{{ $calculation->formattedQuantity() }} {{ $unitLabel }}</td>
                                <td class="text-end tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->total_hpp) }}</td>
                                <td class="text-end tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->profit_amount) }}</td>
                                <td class="text-end tp-num fw-semibold">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</td>
                                <td class="text-end">
                                    @if ($calculation->hasValidatedTaxEstimation())
                                        <div class="tp-num fw-semibold">{{ \App\Models\Calculation::formatRupiah($calculation->tax_estimation_amount) }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">Simulasi</div>
                                    @else
                                        <span class="text-muted small">{{ $calculation->taxStatusLabel() }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('calculations.show', $calculation) }}"
                                       class="tp-eye-action"
                                       aria-label="Lihat detail perhitungan {{ $product?->name }}">
                                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/>
                                        </svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Responsive Ledger List --}}
            <div class="d-md-none tp-ledger-mobile-list">
                @foreach ($recentCalculations as $calculation)
                    @php
                        $product = $calculation->product;
                        $unitLabel = $product?->unit?->symbol ?: ($product?->unit?->name ?? '');
                    @endphp
                    <article class="tp-ledger-mobile-item">
                        <a href="{{ route('calculations.show', $calculation) }}" class="text-decoration-none d-block" style="color: inherit;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h3 class="h6 fw-bold mb-0">{{ $product?->name ?? '—' }}</h3>
                                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                                    <path d="M6 3.5L10.5 8L6 12.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                            <div class="row g-2 small mb-2">
                                <div class="col-6 col-sm-3">
                                    <div class="text-muted" style="font-size: 0.72rem;">Kuantitas</div>
                                    <div class="fw-semibold tp-num">{{ $calculation->formattedQuantity() }} {{ $unitLabel }}</div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="text-muted" style="font-size: 0.72rem;">HPP</div>
                                    <div class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->total_hpp) }}</div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="text-muted" style="font-size: 0.72rem;">Keuntungan</div>
                                    <div class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->profit_amount) }}</div>
                                </div>
                                <div class="col-6 col-sm-3">
                                    <div class="text-muted" style="font-size: 0.72rem;">Harga Jual Dasar</div>
                                    <div class="fw-bold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</div>
                                </div>
                            </div>
                            <div class="d-flex align-items-center justify-content-between gap-2 small">
                                <span class="text-muted">Estimasi PPN (Simulasi)</span>
                                @if ($calculation->hasValidatedTaxEstimation())
                                    <span class="fw-semibold tp-num">{{ \App\Models\Calculation::formatRupiah($calculation->tax_estimation_amount) }}</span>
                                @else
                                    <span class="text-muted">{{ $calculation->taxStatusLabel() }}</span>
                                @endif
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>

            <p class="tp-sim-caption mt-3 mb-0">
                Catatan: {{ config('tax.ppn.disclaimer') }}
            </p>
        @endif
    </section>
@endsection
