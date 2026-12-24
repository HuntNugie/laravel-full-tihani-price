@php
    $isEdit = isset($calculation);
    $taxDppNum = (int) config('tax.ppn.dpp_factor_numerator', 11);
    $taxDppDen = (int) config('tax.ppn.dpp_factor_denominator', 12);
    $taxRatePercent = (float) config('tax.ppn.rate_percent', 12);
    $taxDisclaimer = (string) config('tax.ppn.disclaimer', 'Estimasi PPN merupakan simulasi berdasarkan skema umum BKP non-mewah dan bukan pungutan PPN perusahaan.');

    $procurementRows = old('procurement_costs', $existingProcurementRows ?? []);
    if (! is_array($procurementRows)) {
        $procurementRows = [];
    }

    $operationalRows = old('operational_costs', $existingOperationalRows ?? []);
    if (! is_array($operationalRows)) {
        $operationalRows = [];
    }
@endphp

@if ($errors->any())
    <div class="alert tp-alert tp-alert-danger mb-4" role="alert">
        <div class="fw-bold mb-1">Periksa kembali input perhitungan Anda:</div>
        <ul class="mb-0 ps-3 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div
    class="row g-4 align-items-start"
    data-calculation-form
    data-tax-dpp-num="{{ $taxDppNum }}"
    data-tax-dpp-den="{{ $taxDppDen }}"
    data-tax-rate="{{ $taxRatePercent }}"
>
    {{-- Area Utama: Input Parameter Perhitungan (Bagian A–E) --}}
    <div class="col-12 col-lg-8">
        {{-- BAGIAN A — PEMILIHAN PRODUK --}}
        <section class="tp-calc-section" aria-labelledby="sectionProductHeading">
            <div class="tp-calc-step-label">Bagian A</div>
            <h2 id="sectionProductHeading" class="tp-section-title mb-3">Pemilihan Produk</h2>

            @if (! $isEdit)
                @if ($availableProducts->isEmpty())
                    <div class="alert tp-alert mb-3" role="alert">
                        <div class="fw-semibold mb-1">Tidak ada produk yang tersedia untuk perhitungan baru</div>
                        <div class="small text-muted">
                            Semua produk di Master Produk sudah memiliki perhitungan aktif atau belum ada produk terdaftar.
                            Tambahkan produk baru terlebih dahulu melalui
                            <a href="{{ route('master.products.create') }}" class="fw-semibold">Master Data → Produk</a>.
                        </div>
                    </div>
                @endif

                <div class="mb-3">
                    <label for="product_id" class="form-label">Pilih Produk dari Master <span class="text-danger">*</span></label>
                    <select
                        id="product_id"
                        name="product_id"
                        class="form-select @error('product_id') is-invalid @enderror"
                        data-product-select
                        required
                    >
                        <option value="">-- Pilih Produk (belum memiliki perhitungan aktif) --</option>
                        @foreach ($availableProducts as $product)
                            @php
                                $unitDisplay = $product->unit?->name . ($product->unit?->symbol ? " ({$product->unit->symbol})" : '');
                            @endphp
                            <option
                                value="{{ $product->id }}"
                                data-code="{{ $product->code ?: '—' }}"
                                data-name="{{ $product->name }}"
                                data-category="{{ $product->category?->name ?? '—' }}"
                                data-unit="{{ $unitDisplay ?: '—' }}"
                                @selected((string) old('product_id') === (string) $product->id)
                            >
                                {{ $product->code ? "[{$product->code}] " : '' }}{{ $product->name }} — {{ $product->category?->name ?? 'Tanpa Kategori' }}
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">
                        Produk baru tidak dibuat di sini. Bila belum terdaftar, tambahkan melalui
                        <a href="{{ route('master.products.create') }}">Master Data → Produk</a>.
                    </div>
                </div>
            @else
                <div class="small text-muted mb-3">
                    Mode <strong>Edit / Hitung Ulang</strong> memperbarui record perhitungan aktif yang sama untuk produk berikut (identitas Master Produk tidak berubah).
                </div>
            @endif

            @php
                $lockedProduct = $isEdit ? $calculation->product : null;
                $lockedUnitDisplay = $lockedProduct
                    ? ($lockedProduct->unit?->name . ($lockedProduct->unit?->symbol ? " ({$lockedProduct->unit->symbol})" : ''))
                    : '—';
            @endphp

            <div class="tp-product-readonly-strip">
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="tp-detail-grid-label">Kode Produk</div>
                        <div class="tp-detail-grid-value tp-num" data-product-code>{{ $lockedProduct?->code ?: '—' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="tp-detail-grid-label">Nama Produk</div>
                        <div class="tp-detail-grid-value" data-product-name>{{ $lockedProduct?->name ?? 'Belum dipilih' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="tp-detail-grid-label">Kategori</div>
                        <div class="tp-detail-grid-value" data-product-category>{{ $lockedProduct?->category?->name ?? '—' }}</div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="tp-detail-grid-label">Satuan</div>
                        <div class="tp-detail-grid-value" data-product-unit>{{ $lockedUnitDisplay }}</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- BAGIAN B — MODAL PEMBELIAN --}}
        <section class="tp-calc-section" aria-labelledby="sectionCapitalHeading">
            <div class="tp-calc-step-label">Bagian B</div>
            <h2 id="sectionCapitalHeading" class="tp-section-title mb-3">Modal Pembelian</h2>

            <div class="row g-3">
                <div class="col-12 col-sm-6">
                    <label for="quantity" class="form-label">Kuantitas <span class="text-danger">*</span></label>
                    <input
                        id="quantity"
                        name="quantity"
                        type="number"
                        step="0.01"
                        min="0.01"
                        value="{{ old('quantity', $isEdit ? rtrim(rtrim((string) $calculation->quantity, '0'), '.') : '') }}"
                        class="form-control tp-num @error('quantity') is-invalid @enderror"
                        placeholder="Contoh: 10"
                        data-calc-quantity
                        required
                    >
                    @error('quantity')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-sm-6">
                    <label for="unit_cost" class="form-label">Harga Modal per Unit (Rp) <span class="text-danger">*</span></label>
                    <input
                        id="unit_cost"
                        name="unit_cost"
                        type="number"
                        step="0.01"
                        min="0.01"
                        value="{{ old('unit_cost', $isEdit ? rtrim(rtrim((string) $calculation->unit_cost, '0'), '.') : '') }}"
                        class="form-control tp-num @error('unit_cost') is-invalid @enderror"
                        placeholder="Contoh: 50000"
                        data-calc-unit-cost
                        required
                    >
                    @error('unit_cost')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                <span class="small text-muted">Total Modal (Kuantitas × Modal per Unit)</span>
                <span class="fw-bold tp-num" data-preview-total-modal>Rp0</span>
            </div>
        </section>

        {{-- BAGIAN C — BIAYA PENGADAAN --}}
        <section class="tp-calc-section" aria-labelledby="sectionProcurementHeading">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <div class="tp-calc-step-label">Bagian C</div>
                    <h2 id="sectionProcurementHeading" class="tp-section-title">Biaya Pengadaan / Langsung</h2>
                </div>
                <button type="button" class="btn tp-btn-outline-navy btn-sm" data-add-cost-row="procurement">
                    + Tambah Komponen Biaya
                </button>
            </div>

            @if ($procurementComponents->isEmpty())
                <div class="small text-muted mb-2">
                    Belum ada master komponen bertipe Biaya Pengadaan.
                    <a href="{{ route('master.cost-components.create') }}">Tambah Komponen Biaya</a>.
                </div>
            @endif

            <div class="small text-muted py-2 {{ count($procurementRows) > 0 ? 'd-none' : '' }}" data-cost-empty="procurement">
                Belum ada rincian biaya pengadaan ditambahkan (opsional — bernilai Rp0 bila dikosongkan).
            </div>

            <div data-cost-rows="procurement">
                @foreach ($procurementRows as $index => $row)
                    <div class="tp-cost-row" data-cost-row>
                        <div class="row g-2 align-items-start">
                            <div class="col-12 col-md-4">
                                <label class="form-label small mb-1">Komponen Biaya</label>
                                <select
                                    name="procurement_costs[{{ $index }}][cost_component_id]"
                                    class="form-select form-select-sm @error("procurement_costs.{$index}.cost_component_id") is-invalid @enderror"
                                >
                                    <option value="">-- Pilih Komponen --</option>
                                    @foreach ($procurementComponents as $component)
                                        <option value="{{ $component->id }}" @selected((string) ($row['cost_component_id'] ?? '') === (string) $component->id)>
                                            {{ $component->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error("procurement_costs.{$index}.cost_component_id")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small mb-1">Nominal (Rp)</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    name="procurement_costs[{{ $index }}][amount]"
                                    value="{{ $row['amount'] ?? '' }}"
                                    class="form-control form-control-sm tp-num @error("procurement_costs.{$index}.amount") is-invalid @enderror"
                                    placeholder="0"
                                    data-cost-amount
                                >
                                @error("procurement_costs.{$index}.amount")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="form-label small mb-1">Keterangan (Opsional)</label>
                                <input
                                    type="text"
                                    name="procurement_costs[{{ $index }}][notes]"
                                    value="{{ $row['notes'] ?? '' }}"
                                    class="form-control form-control-sm"
                                    placeholder="Catatan singkat"
                                    maxlength="500"
                                >
                            </div>
                            <div class="col-12 col-md-1 d-flex align-items-end justify-content-end pt-md-4">
                                <button type="button" class="btn btn-outline-danger btn-sm w-100" data-remove-cost-row aria-label="Hapus baris biaya pengadaan">
                                    &times;
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                <span class="small text-muted">Total Biaya Pengadaan</span>
                <span class="fw-bold tp-num" data-preview-procurement-total>Rp0</span>
            </div>
        </section>

        {{-- BAGIAN D — BIAYA OPERASIONAL --}}
        <section class="tp-calc-section" aria-labelledby="sectionOperationalHeading">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <div class="tp-calc-step-label">Bagian D</div>
                    <h2 id="sectionOperationalHeading" class="tp-section-title">Biaya Operasional</h2>
                </div>
                <button type="button" class="btn tp-btn-outline-navy btn-sm" data-add-cost-row="operational">
                    + Tambah Komponen Biaya
                </button>
            </div>

            @if ($operationalComponents->isEmpty())
                <div class="small text-muted mb-2">
                    Belum ada master komponen bertipe Biaya Operasional.
                    <a href="{{ route('master.cost-components.create') }}">Tambah Komponen Biaya</a>.
                </div>
            @endif

            <div class="small text-muted py-2 {{ count($operationalRows) > 0 ? 'd-none' : '' }}" data-cost-empty="operational">
                Belum ada rincian biaya operasional ditambahkan (input langsung per produk sesuai keputusan D05).
            </div>

            <div data-cost-rows="operational">
                @foreach ($operationalRows as $index => $row)
                    <div class="tp-cost-row" data-cost-row>
                        <div class="row g-2 align-items-start">
                            <div class="col-12 col-md-4">
                                <label class="form-label small mb-1">Komponen Biaya</label>
                                <select
                                    name="operational_costs[{{ $index }}][cost_component_id]"
                                    class="form-select form-select-sm @error("operational_costs.{$index}.cost_component_id") is-invalid @enderror"
                                >
                                    <option value="">-- Pilih Komponen --</option>
                                    @foreach ($operationalComponents as $component)
                                        <option value="{{ $component->id }}" @selected((string) ($row['cost_component_id'] ?? '') === (string) $component->id)>
                                            {{ $component->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error("operational_costs.{$index}.cost_component_id")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6 col-md-3">
                                <label class="form-label small mb-1">Nominal (Rp)</label>
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    name="operational_costs[{{ $index }}][amount]"
                                    value="{{ $row['amount'] ?? '' }}"
                                    class="form-control form-control-sm tp-num @error("operational_costs.{$index}.amount") is-invalid @enderror"
                                    placeholder="0"
                                    data-cost-amount
                                >
                                @error("operational_costs.{$index}.amount")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12 col-sm-6 col-md-4">
                                <label class="form-label small mb-1">Keterangan (Opsional)</label>
                                <input
                                    type="text"
                                    name="operational_costs[{{ $index }}][notes]"
                                    value="{{ $row['notes'] ?? '' }}"
                                    class="form-control form-control-sm"
                                    placeholder="Catatan singkat"
                                    maxlength="500"
                                >
                            </div>
                            <div class="col-12 col-md-1 d-flex align-items-end justify-content-end pt-md-4">
                                <button type="button" class="btn btn-outline-danger btn-sm w-100" data-remove-cost-row aria-label="Hapus baris biaya operasional">
                                    &times;
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                <span class="small text-muted">Total Biaya Operasional</span>
                <span class="fw-bold tp-num" data-preview-operational-total>Rp0</span>
            </div>
        </section>

        {{-- BAGIAN E — TARGET KEUNTUNGAN & CATATAN --}}
        <section class="tp-calc-section" aria-labelledby="sectionProfitHeading">
            <div class="tp-calc-step-label">Bagian E</div>
            <h2 id="sectionProfitHeading" class="tp-section-title mb-3">Target Keuntungan</h2>

            <div class="row g-3 align-items-start">
                <div class="col-12 col-sm-6">
                    <label for="profit_margin_percent" class="form-label">Target Keuntungan (%) <span class="text-danger">*</span></label>
                    <input
                        id="profit_margin_percent"
                        name="profit_margin_percent"
                        type="number"
                        step="0.01"
                        min="0"
                        max="999.9999"
                        value="{{ old('profit_margin_percent', $isEdit ? rtrim(rtrim((string) $calculation->profit_margin_percent, '0'), '.') : '0') }}"
                        class="form-control tp-num @error('profit_margin_percent') is-invalid @enderror"
                        placeholder="Contoh: 10"
                        data-calc-margin
                        required
                    >
                    @error('profit_margin_percent')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">
                        Dihitung dari <strong>Total Modal Pembelian</strong> (bukan dari Total HPP).
                    </div>
                </div>

                <div class="col-12 col-sm-6">
                    <div class="tp-product-readonly-strip h-100">
                        <div class="tp-detail-grid-label">Dasar Keuntungan (Total Modal)</div>
                        <div class="fw-semibold tp-num mb-2" data-preview-total-modal>Rp0</div>
                        <div class="tp-detail-grid-label">Nominal Keuntungan</div>
                        <div class="fw-bold tp-num fs-5" data-preview-profit-amount>Rp0</div>
                    </div>
                </div>
            </div>

            <div class="mt-3">
                <label for="notes" class="form-label">Catatan Perhitungan <span class="text-muted fw-normal">(Opsional)</span></label>
                <textarea
                    id="notes"
                    name="notes"
                    rows="2"
                    class="form-control @error('notes') is-invalid @enderror"
                    placeholder="Catatan internal pengadaan atau referensi harga"
                    maxlength="1000"
                >{{ old('notes', $isEdit ? $calculation->notes : '') }}</textarea>
                @error('notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </section>
    </div>

    {{-- Area Ringkasan Hasil (Bagian F — Sticky di Desktop) --}}
    <div class="col-12 col-lg-4">
        <aside class="tp-calc-summary tp-calc-summary-sticky" aria-label="Ringkasan Hasil Perhitungan">
            <div class="tp-calc-step-label">Bagian F · Preview Otomatis</div>
            <h2 class="tp-section-title mb-3">Ringkasan Hasil</h2>

            <div class="tp-summary-line">
                <span class="text-muted">Total Modal</span>
                <span class="fw-semibold tp-num" data-preview-total-modal>Rp0</span>
            </div>
            <div class="tp-summary-line">
                <span class="text-muted">Total Biaya Pengadaan</span>
                <span class="fw-semibold tp-num" data-preview-procurement-total>Rp0</span>
            </div>
            <div class="tp-summary-line">
                <span class="text-muted">Total Biaya Operasional</span>
                <span class="fw-semibold tp-num" data-preview-operational-total>Rp0</span>
            </div>

            <div class="tp-summary-line tp-summary-line-divider">
                <span class="fw-bold">Harga Pokok Produksi</span>
                <span class="tp-kpi-number fs-5" data-preview-total-hpp>Rp0</span>
            </div>
            <div class="tp-summary-line pt-0">
                <span class="small text-muted">HPP per Unit</span>
                <span class="small fw-semibold tp-num" data-preview-hpp-per-unit>—</span>
            </div>

            <div class="tp-summary-line tp-summary-line-divider">
                <span class="text-muted">Target Keuntungan</span>
                <span class="fw-semibold tp-num" data-preview-margin-percent>0%</span>
            </div>
            <div class="tp-summary-line pt-0">
                <span class="text-muted">Estimasi Keuntungan</span>
                <span class="fw-semibold tp-num" data-preview-profit-amount>Rp0</span>
            </div>

            <div class="tp-summary-line tp-summary-line-divider">
                <div>
                    <span class="fw-bold d-block">Harga Jual Dasar</span>
                    <span class="small text-muted" style="font-size: 0.72rem;">Harga jual aktual perusahaan (Non-PKP)</span>
                </div>
                <span class="tp-kpi-number fs-4" data-preview-base-selling-price>Rp0</span>
            </div>
            <div class="tp-summary-line pt-0">
                <span class="small text-muted">Harga Jual Dasar / Unit</span>
                <span class="small fw-bold tp-num" data-preview-base-selling-price-per-unit>—</span>
            </div>

            <div class="tp-tax-sim-box mb-3" aria-label="Simulasi Estimasi PPN">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-uppercase" style="letter-spacing: 0.05em; font-size: 0.7rem;">Simulasi PPN (PMK 131/2024)</span>
                    <span class="tp-status-pill tp-status-pill-mustard">Non-PKP</span>
                </div>

                <div class="tp-summary-line py-1">
                    <span class="small text-muted">DPP Nilai Lain ({{ $taxDppNum }}/{{ $taxDppDen }})</span>
                    <span class="small fw-semibold tp-num" data-preview-dpp-nilai-lain>Rp0</span>
                </div>
                <div class="tp-summary-line py-1">
                    <span class="small text-muted">Estimasi PPN ({{ \App\Models\Calculation::formatPercent($taxRatePercent) }} &times; DPP)</span>
                    <span class="fw-semibold tp-num" data-preview-tax-estimation>Rp0</span>
                </div>
                <div class="tp-summary-line tp-summary-line-divider py-1 pb-0">
                    <span class="small fw-bold">Harga Jual Simulasi</span>
                    <span class="tp-tax-sim-price fs-6" data-preview-simulated-selling-price>Rp0</span>
                </div>
                <div class="tp-summary-line pt-0 pb-1">
                    <span class="small text-muted">Harga Jual Simulasi / Unit</span>
                    <span class="small fw-bold tp-num text-secondary" data-preview-simulated-selling-price-per-unit>—</span>
                </div>

                <p class="tp-sim-caption mt-2 mb-0">
                    {{ $taxDisclaimer }} Hasil final dihitung ulang di server saat disimpan.
                </p>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn tp-btn-mustard py-2">
                    {{ $submitLabel }}
                </button>
                <a href="{{ $isEdit ? route('calculations.show', $calculation) : route('calculations.index') }}" class="btn tp-btn-outline-navy py-2">
                    Batal
                </a>
            </div>
        </aside>
    </div>
</div>

{{-- Templates untuk Dynamic Rows Biaya Pengadaan & Operasional --}}
<template id="tpl-cost-row-procurement">
    <div class="tp-cost-row" data-cost-row>
        <div class="row g-2 align-items-start">
            <div class="col-12 col-md-4">
                <label class="form-label small mb-1">Komponen Biaya</label>
                <select name="procurement_costs[__INDEX__][cost_component_id]" class="form-select form-select-sm">
                    <option value="">-- Pilih Komponen --</option>
                    @foreach ($procurementComponents as $component)
                        <option value="{{ $component->id }}">{{ $component->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small mb-1">Nominal (Rp)</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    name="procurement_costs[__INDEX__][amount]"
                    class="form-control form-control-sm tp-num"
                    placeholder="0"
                    data-cost-amount
                >
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label small mb-1">Keterangan (Opsional)</label>
                <input
                    type="text"
                    name="procurement_costs[__INDEX__][notes]"
                    class="form-control form-control-sm"
                    placeholder="Catatan singkat"
                    maxlength="500"
                >
            </div>
            <div class="col-12 col-md-1 d-flex align-items-end justify-content-end pt-md-4">
                <button type="button" class="btn btn-outline-danger btn-sm w-100" data-remove-cost-row aria-label="Hapus baris biaya pengadaan">
                    &times;
                </button>
            </div>
        </div>
    </div>
</template>

<template id="tpl-cost-row-operational">
    <div class="tp-cost-row" data-cost-row>
        <div class="row g-2 align-items-start">
            <div class="col-12 col-md-4">
                <label class="form-label small mb-1">Komponen Biaya</label>
                <select name="operational_costs[__INDEX__][cost_component_id]" class="form-select form-select-sm">
                    <option value="">-- Pilih Komponen --</option>
                    @foreach ($operationalComponents as $component)
                        <option value="{{ $component->id }}">{{ $component->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small mb-1">Nominal (Rp)</label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    name="operational_costs[__INDEX__][amount]"
                    class="form-control form-control-sm tp-num"
                    placeholder="0"
                    data-cost-amount
                >
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label small mb-1">Keterangan (Opsional)</label>
                <input
                    type="text"
                    name="operational_costs[__INDEX__][notes]"
                    class="form-control form-control-sm"
                    placeholder="Catatan singkat"
                    maxlength="500"
                >
            </div>
            <div class="col-12 col-md-1 d-flex align-items-end justify-content-end pt-md-4">
                <button type="button" class="btn btn-outline-danger btn-sm w-100" data-remove-cost-row aria-label="Hapus baris biaya operasional">
                    &times;
                </button>
            </div>
        </div>
    </div>
</template>
