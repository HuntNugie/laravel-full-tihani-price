<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Perhitungan — TIHANI PRICE</title>
    <style>
        @page {
            margin: 14mm 12mm 16mm 12mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 8.5pt;
            color: #142B4F;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            border-bottom: 2px solid #142B4F;
            margin-bottom: 12px;
            padding-bottom: 8px;
        }

        .header-table td {
            vertical-align: middle;
            padding-bottom: 8px;
        }

        .brand-title {
            font-size: 14pt;
            font-weight: bold;
            color: #142B4F;
            letter-spacing: 0.4px;
            margin: 0;
        }

        .brand-tagline {
            font-size: 7.5pt;
            color: #5A6B82;
            margin: 2px 0 0 0;
        }

        .doc-title {
            font-size: 11pt;
            font-weight: bold;
            color: #142B4F;
            margin: 0;
            text-align: right;
        }

        .doc-meta {
            font-size: 7.5pt;
            color: #5A6B82;
            margin: 3px 0 0 0;
            text-align: right;
        }

        .meta-bar {
            font-size: 7.5pt;
            color: #334866;
            margin-bottom: 10px;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .data-table th {
            background-color: #142B4F;
            color: #FFFFFF;
            font-weight: bold;
            font-size: 7.3pt;
            padding: 6px 5px;
            border: 1px solid #142B4F;
            text-align: left;
        }

        .data-table td {
            font-size: 7.5pt;
            padding: 5px 5px;
            border: 1px solid #CBD5E1;
            vertical-align: top;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #F8FAFC;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .fw-bold {
            font-weight: bold;
        }

        .text-muted {
            color: #5A6B82;
        }

        .disclaimer {
            margin-top: 12px;
            padding: 7px 9px;
            background-color: #F8FAFC;
            border-left: 3px solid #D6A329;
            font-size: 7.3pt;
            color: #334866;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td style="width: 52px;">
                <img src="data:image/svg+xml;base64,{{ base64_encode(file_get_contents(public_path('images/tihani-price-mark.svg'))) }}" width="40" height="40" alt="TIHANI PRICE">
            </td>
            <td>
                <p class="brand-title">TIHANI PRICE</p>
                <p class="brand-tagline">Product Costing, Pricing &amp; Tax Estimation &middot; CV. Tihani Mafaza Bandung (Non-PKP)</p>
            </td>
            <td>
                <p class="doc-title">Laporan Perhitungan Harga Jual &amp; HPP</p>
                <p class="doc-meta">Dicetak: {{ $printedAt->format('d/m/Y H:i') }} WIB</p>
            </td>
        </tr>
    </table>

    <div class="meta-bar">
        <strong>Total Data Diekspor:</strong> {{ $calculations->count() }} produk
        @if ($filterSummary !== '')
            &nbsp;&middot;&nbsp; {{ $filterSummary }}
        @endif
    </div>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 24px;">No</th>
                <th style="width: 62px;">Kode</th>
                <th>Nama Produk</th>
                <th>Kategori</th>
                <th style="width: 46px;">Satuan</th>
                <th class="text-right" style="width: 38px;">Qty</th>
                <th class="text-right">Total Modal</th>
                <th class="text-right">Pengadaan</th>
                <th class="text-right">Operasional</th>
                <th class="text-right">Total HPP</th>
                <th class="text-right">Keuntungan</th>
                <th class="text-right">Harga Jual Dasar</th>
                <th class="text-right">DPP Nilai Lain</th>
                <th class="text-right">Estimasi PPN</th>
                <th class="text-right">Harga Jual Simulasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($calculations as $index => $calculation)
                @php
                    $product = $calculation->product;
                    $hasValidatedTax = $calculation->hasValidatedTaxEstimation();
                    $simulatedPrice = $calculation->resolvedSimulatedSellingPrice();
                    $simulatedPricePerUnit = $calculation->resolvedSimulatedSellingPricePerUnit();
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $product?->code ?: '-' }}</td>
                    <td class="fw-bold">{{ $product?->name ?? '-' }}</td>
                    <td>{{ $product?->category?->name ?? '-' }}</td>
                    <td>{{ $product?->unit?->symbol ?: ($product?->unit?->name ?? '-') }}</td>
                    <td class="text-right">{{ $calculation->formattedQuantity() }}</td>
                    <td class="text-right">{{ \App\Models\Calculation::formatRupiah($calculation->total_cost) }}</td>
                    <td class="text-right">{{ \App\Models\Calculation::formatRupiah($calculation->procurement_cost_total) }}</td>
                    <td class="text-right">{{ \App\Models\Calculation::formatRupiah($calculation->operational_cost_total) }}</td>
                    <td class="text-right fw-bold">{{ \App\Models\Calculation::formatRupiah($calculation->total_hpp) }}</td>
                    <td class="text-right">
                        {{ \App\Models\Calculation::formatRupiah($calculation->profit_amount) }}<br>
                        <span class="text-muted">({{ \App\Models\Calculation::formatPercent($calculation->profit_margin_percent) }})</span>
                    </td>
                    <td class="text-right fw-bold">{{ \App\Models\Calculation::formatRupiah($calculation->base_selling_price) }}</td>
                    <td class="text-right">
                        {{ $hasValidatedTax && $calculation->tax_base_amount !== null ? \App\Models\Calculation::formatRupiah($calculation->tax_base_amount) : 'Belum tersedia' }}
                    </td>
                    <td class="text-right">
                        {{ $hasValidatedTax ? \App\Models\Calculation::formatRupiah($calculation->tax_estimation_amount) : $calculation->taxStatusLabel() }}
                    </td>
                    <td class="text-right">
                        @if ($hasValidatedTax && $simulatedPrice !== null)
                            {{ \App\Models\Calculation::formatRupiah($simulatedPrice) }}
                            @if ($simulatedPricePerUnit !== null)
                                <br><span class="text-muted">({{ \App\Models\Calculation::formatRupiah($simulatedPricePerUnit) }}/unit)</span>
                            @endif
                        @else
                            {{ $calculation->taxStatusLabel() }}
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="disclaimer">
        <strong>Catatan Simulasi Non-PKP:</strong> Dokumen ini adalah laporan internal perhitungan HPP, target keuntungan atas modal pembelian, dan harga jual dasar dari aplikasi <strong>TIHANI PRICE</strong>. CV. Tihani Mafaza berstatus <strong>Non-PKP</strong>. {{ config('tax.ppn.disclaimer') }} Perhitungan simulasi menggunakan DPP Nilai Lain = Harga Jual Dasar &times; 11/12 dan tarif PPN 12% ({{ config('tax.ppn.regulation_reference') }}), bukan pungutan PPN keluaran dan bukan Faktur Pajak resmi. Harga jual aktual perusahaan tetap mengacu pada <strong>Harga Jual Dasar</strong>.
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
            $size = 7.5;
            $font = $fontMetrics->getFont("DejaVu Sans");
            $width = $fontMetrics->getTextWidth($text, $font, $size);
            $x = $pdf->get_width() - $width - 34;
            $y = $pdf->get_height() - 24;
            $pdf->page_text($x, $y, $text, $font, $size, [0.35, 0.42, 0.51]);
        }
    </script>
</body>
</html>
