<?php

namespace App\Console\Commands;

use App\Models\Calculation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillTaxEstimationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tihani:backfill-tax-estimation
                            {--dry-run : Tampilkan preview perubahan tanpa menulis ke database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mengisi kembali simulasi estimasi PPN (D07) untuk perhitungan aktif lama secara non-destruktif dan idempotent tanpa mengubah HPP, keuntungan, atau Harga Jual Dasar.';

    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $taxType = (string) config('tax.ppn.tax_type', 'PPN');

        $calculations = Calculation::query()
            ->with(['product', 'taxes'])
            ->orderBy('id')
            ->get();

        if ($calculations->isEmpty()) {
            $this->info('Tidak ada data perhitungan aktif pada database.');

            return self::SUCCESS;
        }

        $eligible = [];
        $skippedValidated = 0;
        $skippedNotApplicable = 0;

        foreach ($calculations as $calculation) {
            if ($calculation->tax_status === Calculation::TAX_STATUS_NOT_APPLICABLE) {
                $skippedNotApplicable++;

                continue;
            }

            $existingTaxRow = $calculation->taxes->firstWhere('tax_type', $taxType);
            $alreadyComplete = $calculation->tax_status === Calculation::TAX_STATUS_AVAILABLE
                && $calculation->tax_base_amount !== null
                && $calculation->tax_estimation_amount !== null
                && $calculation->simulated_selling_price !== null
                && $calculation->simulated_selling_price_per_unit !== null
                && $existingTaxRow !== null
                && $existingTaxRow->status === Calculation::TAX_STATUS_AVAILABLE
                && $existingTaxRow->tax_amount !== null
                && $existingTaxRow->simulated_total_amount !== null;

            if ($alreadyComplete) {
                $skippedValidated++;

                continue;
            }

            // Hanya hitung ulang estimasi PPN dari Harga Jual Dasar yang sudah tersimpan.
            // Tidak pernah mengubah total_hpp, profit_amount, profit_margin_percent, atau base_selling_price.
            $taxData = Calculation::calculateTaxSimulation(
                (string) $calculation->base_selling_price,
                (string) $calculation->quantity
            );

            $eligible[] = [
                'calculation' => $calculation,
                'tax' => $taxData,
            ];
        }

        $this->line(sprintf(
            'Total perhitungan diperiksa: %d | Perlu backfill: %d | Sudah tervalidasi (dilewati): %d | Tidak berlaku (dilewati): %d',
            $calculations->count(),
            count($eligible),
            $skippedValidated,
            $skippedNotApplicable
        ));

        if ($eligible === []) {
            $this->info('Seluruh data perhitungan yang memenuhi ketentuan sudah memiliki simulasi estimasi PPN lengkap.');

            return self::SUCCESS;
        }

        $tableRows = array_map(fn (array $entry): array => [
            $entry['calculation']->id,
            $entry['calculation']->product?->code ?: '-',
            $entry['calculation']->product?->name ?? '-',
            Calculation::formatRupiah($entry['calculation']->base_selling_price),
            Calculation::formatRupiah($entry['tax']['tax_base_amount']),
            Calculation::formatRupiah($entry['tax']['tax_estimation_amount']),
            Calculation::formatRupiah($entry['tax']['simulated_selling_price']),
            Calculation::formatRupiah($entry['tax']['simulated_selling_price_per_unit']),
        ], $eligible);

        $this->table(
            ['Calc ID', 'Kode', 'Produk', 'Harga Jual Dasar (Tetap)', 'DPP Nilai Lain', 'Estimasi PPN', 'Harga Jual Simulasi', 'Simulasi / Unit'],
            $tableRows
        );

        if ($isDryRun) {
            $this->warn('Mode --dry-run aktif: tidak ada perubahan yang ditulis ke database.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($eligible): void {
            foreach ($eligible as $entry) {
                /** @var Calculation $calculation */
                $calculation = $entry['calculation'];
                $taxData = $entry['tax'];

                // Perbarui hanya field simulasi pajak tanpa menyentuh kolom HPP, keuntungan, atau Harga Jual Dasar.
                $calculation->forceFill([
                    'tax_status' => $taxData['tax_status'],
                    'tax_base_amount' => $taxData['tax_base_amount'],
                    'tax_estimation_amount' => $taxData['tax_estimation_amount'],
                    'simulated_selling_price' => $taxData['simulated_selling_price'],
                    'simulated_selling_price_per_unit' => $taxData['simulated_selling_price_per_unit'],
                ])->save();

                $calculation->syncTaxSimulation($taxData);
            }
        });

        $this->info(sprintf(
            'Backfill berhasil untuk %d perhitungan. HPP, keuntungan, dan Harga Jual Dasar historis tetap dipertahankan.',
            count($eligible)
        ));

        return self::SUCCESS;
    }
}
