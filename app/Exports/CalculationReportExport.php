<?php

namespace App\Exports;

use App\Models\Calculation;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CalculationReportExport extends DefaultValueBinder implements FromCollection, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithMapping, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, Calculation>  $calculations
     */
    public function __construct(
        private readonly Collection $calculations
    ) {}

    /**
     * @return Collection<int, Calculation>
     */
    public function collection(): Collection
    {
        return $this->calculations;
    }

    public function title(): string
    {
        return 'Laporan Perhitungan';
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Kode Produk',
            'Nama Produk',
            'Kategori',
            'Satuan',
            'Kuantitas',
            'Total Modal',
            'Biaya Pengadaan',
            'Biaya Operasional',
            'Total HPP',
            'Target Keuntungan (%)',
            'Nominal Keuntungan',
            'Harga Jual Dasar',
            'DPP Nilai Lain',
            'Estimasi PPN',
            'Harga Jual Simulasi',
            'Harga Jual Simulasi / Unit',
            'Keterangan Simulasi PPN',
        ];
    }

    /**
     * @param  Calculation  $calculation
     * @return list<mixed>
     */
    public function map($calculation): array
    {
        $product = $calculation->product;
        $hasValidatedTax = $calculation->hasValidatedTaxEstimation();
        $simulatedSellingPrice = $calculation->resolvedSimulatedSellingPrice();
        $simulatedSellingPricePerUnit = $calculation->resolvedSimulatedSellingPricePerUnit();

        return [
            $this->safeText($product?->code ?: '-'),
            $this->safeText($product?->name ?? '-'),
            $this->safeText($product?->category?->name ?? '-'),
            $this->safeText($product?->unit?->name ?? '-'),
            (float) $calculation->quantity,
            (float) $calculation->total_cost,
            (float) $calculation->procurement_cost_total,
            (float) $calculation->operational_cost_total,
            (float) $calculation->total_hpp,
            round(((float) $calculation->profit_margin_percent) / 100, 6),
            (float) $calculation->profit_amount,
            (float) $calculation->base_selling_price,
            $hasValidatedTax && $calculation->tax_base_amount !== null
                ? (float) $calculation->tax_base_amount
                : $calculation->taxStatusLabel(),
            $hasValidatedTax && $calculation->tax_estimation_amount !== null
                ? (float) $calculation->tax_estimation_amount
                : $calculation->taxStatusLabel(),
            $hasValidatedTax && $simulatedSellingPrice !== null
                ? (float) $simulatedSellingPrice
                : $calculation->taxStatusLabel(),
            $hasValidatedTax && $simulatedSellingPricePerUnit !== null
                ? (float) $simulatedSellingPricePerUnit
                : $calculation->taxStatusLabel(),
            $this->safeText(
                $hasValidatedTax
                    ? 'Simulasi Non-PKP (BKP Non-Mewah, PMK 131/2024) — bukan pungutan PPN'
                    : $calculation->taxStatusLabel()
            ),
        ];
    }

    /**
     * Pastikan Kode Produk (kolom A) selalu bertipe STRING dan teks terhindar dari spreadsheet formula injection.
     */
    public function bindValue(Cell $cell, $value): bool
    {
        if ($cell->getColumn() === 'A' && $cell->getRow() > 1) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        $rupiahFormat = '"Rp"#,##0.00';

        return [
            'A' => '@',
            'E' => '#,##0.##',
            'F' => $rupiahFormat,
            'G' => $rupiahFormat,
            'H' => $rupiahFormat,
            'I' => $rupiahFormat,
            'J' => '0.00%',
            'K' => $rupiahFormat,
            'L' => $rupiahFormat,
            'M' => $rupiahFormat,
            'N' => $rupiahFormat,
            'O' => $rupiahFormat,
            'P' => $rupiahFormat,
        ];
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    public function styles(Worksheet $sheet): array
    {
        $lastRow = max(1, $this->calculations->count() + 1);

        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->freezePane('A2');

        $sheet->getStyle("A1:Q{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 10,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '142B4F'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    private function safeText(string $value): string
    {
        $trimmed = trim($value);

        if ($trimmed !== '' && preg_match('/^[=+\-@\t\r]/', $trimmed) === 1) {
            return "'".$trimmed;
        }

        return $trimmed;
    }
}
