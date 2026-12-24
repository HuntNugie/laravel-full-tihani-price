<?php

namespace Tests\Feature;

use App\Models\Calculation;
use App\Models\CalculationTax;
use App\Models\Category;
use App\Models\CostComponent;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class TaxEstimationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    /**
     * Test 1 — Perhitungan normal (D07 Approved Fixture):
     * HPP Rp600.000, Keuntungan Rp50.000, Harga Jual Dasar Rp650.000
     * -> DPP Nilai Lain Rp595.833,33, Estimasi PPN Rp71.500, Harga Jual Simulasi Rp721.500
     * -> Harga jual aktual tetap Rp650.000 dan keuntungan tetap Rp50.000.
     */
    public function test_1_normal_calculation_computes_exact_d07_ppn_without_altering_hpp_profit_or_base_price(): void
    {
        $product = Product::factory()->create(['code' => 'PRD-T01', 'name' => 'Meja Uji D07']);
        $shipping = CostComponent::factory()->procurement()->create(['name' => 'Ongkos Kirim']);
        $packing = CostComponent::factory()->procurement()->create(['name' => 'Packing']);
        $operational = CostComponent::factory()->operational()->create(['name' => 'Operasional']);

        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_cost' => 50000,
            'profit_margin_percent' => 10,
            'procurement_costs' => [
                ['cost_component_id' => $shipping->id, 'amount' => 40000],
                ['cost_component_id' => $packing->id, 'amount' => 20000],
            ],
            'operational_costs' => [
                ['cost_component_id' => $operational->id, 'amount' => 40000],
            ],
        ])->assertRedirect();

        $calculation = Calculation::query()->with('taxes')->where('product_id', $product->id)->firstOrFail();

        // Nilai utama tidak berubah akibat simulasi PPN
        $this->assertSame('600000.00', $calculation->total_hpp);
        $this->assertSame('50000.00', $calculation->profit_amount);
        $this->assertSame('10.0000', $calculation->profit_margin_percent);
        $this->assertSame('650000.00', $calculation->base_selling_price);
        $this->assertSame('65000.00', $calculation->base_selling_price_per_unit);

        // Hasil simulasi PPN D07 (PMK 131/2024: DPP = 11/12 × 650.000; PPN = 12% × DPP = 71.500)
        $this->assertSame(Calculation::TAX_STATUS_AVAILABLE, $calculation->tax_status);
        $this->assertSame('595833.33', $calculation->tax_base_amount);
        $this->assertSame('71500.00', $calculation->tax_estimation_amount);
        $this->assertSame('721500.00', $calculation->simulated_selling_price);
        $this->assertSame('72150.00', $calculation->simulated_selling_price_per_unit);

        // Verifikasi record audit di calculation_taxes
        $this->assertCount(1, $calculation->taxes);
        $tax = $calculation->taxes->first();
        $this->assertSame('PPN', $tax->tax_type);
        $this->assertSame('bkp_non_mewah_umum', $tax->scenario);
        $this->assertSame(Calculation::TAX_STATUS_AVAILABLE, $tax->status);
        $this->assertSame(11, $tax->dpp_factor_numerator);
        $this->assertSame(12, $tax->dpp_factor_denominator);
        $this->assertSame('595833.33', $tax->tax_base_amount);
        $this->assertSame('12.0000', $tax->tax_rate);
        $this->assertSame('71500.00', $tax->tax_amount);
        $this->assertSame('721500.00', $tax->simulated_total_amount);
        $this->assertStringContainsString('PMK No. 131 Tahun 2024', (string) $tax->regulation_reference);
        $this->assertStringContainsString('simulasi', strtolower((string) $tax->simulation_disclaimer));
    }

    /**
     * Test 2 — Perhitungan dasar:
     * Harga Jual Dasar Rp100.000 -> DPP Nilai Lain Rp91.666,67, Estimasi PPN Rp11.000 (bukan Rp12.000),
     * Harga Jual Simulasi Rp111.000.
     */
    public function test_2_basic_calculation_uses_11_percent_effective_rate_not_direct_12_percent(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_cost' => 100000,
            'profit_margin_percent' => 0,
        ])->assertRedirect();

        $calculation = Calculation::query()->where('product_id', $product->id)->firstOrFail();

        $this->assertSame('100000.00', $calculation->base_selling_price);
        $this->assertSame('91666.67', $calculation->tax_base_amount);
        $this->assertSame('11000.00', $calculation->tax_estimation_amount);
        $this->assertNotSame('12000.00', $calculation->tax_estimation_amount);
        $this->assertSame('111000.00', $calculation->simulated_selling_price);
        $this->assertSame('111000.00', $calculation->simulated_selling_price_per_unit);
    }

    /**
     * Test 3 — Perubahan perhitungan (Edit / Hitung Ulang):
     * Memperbarui perhitungan yang sama dan sinkronisasi calculation_taxes secara atomik tanpa duplikasi.
     */
    public function test_3_updating_calculation_recalculates_ppn_atomically_without_duplicate_tax_rows(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_cost' => 100000,
            'profit_margin_percent' => 0,
        ])->assertRedirect();

        $calculation = Calculation::query()->where('product_id', $product->id)->firstOrFail();
        $originalTaxId = $calculation->primaryTax()->id;

        // Ubah parameter: Harga Jual Dasar menjadi Rp250.000 -> PPN = Rp27.500, Simulasi = Rp277.500
        $this->actingAs($this->admin)->put(route('calculations.update', $calculation), [
            'quantity' => 2,
            'unit_cost' => 100000,
            'profit_margin_percent' => 25,
        ])->assertRedirect(route('calculations.show', $calculation));

        $calculation->refresh()->load('taxes');

        $this->assertSame('250000.00', $calculation->base_selling_price);
        $this->assertSame('229166.67', $calculation->tax_base_amount);
        $this->assertSame('27500.00', $calculation->tax_estimation_amount);
        $this->assertSame('277500.00', $calculation->simulated_selling_price);
        $this->assertSame('138750.00', $calculation->simulated_selling_price_per_unit);
        $this->assertCount(1, $calculation->taxes);
        $this->assertSame($originalTaxId, $calculation->taxes->first()->id);
        $this->assertSame('27500.00', $calculation->taxes->first()->tax_amount);
        $this->assertSame('277500.00', $calculation->taxes->first()->simulated_total_amount);
    }

    /**
     * Test 4 — Validasi input & anti-manipulasi frontend:
     * Backend selalu menghitung ulang estimasi PPN dan mengabaikan manipulasi nilai pajak dari client.
     */
    public function test_4_backend_rejects_invalid_inputs_and_ignores_forged_frontend_tax_values(): void
    {
        $product = Product::factory()->create();

        // Input negatif ditolak
        $this->actingAs($this->admin)
            ->from(route('calculations.create'))
            ->post(route('calculations.store'), [
                'product_id' => $product->id,
                'quantity' => -2,
                'unit_cost' => -50000,
                'profit_margin_percent' => -5,
            ])
            ->assertRedirect(route('calculations.create'))
            ->assertSessionHasErrors(['quantity', 'unit_cost', 'profit_margin_percent']);

        // Manipulasi field pajak dari frontend diabaikan sepenuhnya oleh backend
        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_cost' => 100000,
            'profit_margin_percent' => 0,
            'tax_status' => Calculation::TAX_STATUS_NOT_AVAILABLE,
            'tax_base_amount' => 1.00,
            'tax_estimation_amount' => 999999.00,
            'simulated_selling_price' => 1.00,
        ])->assertRedirect();

        $calculation = Calculation::query()->where('product_id', $product->id)->firstOrFail();

        $this->assertSame(Calculation::TAX_STATUS_AVAILABLE, $calculation->tax_status);
        $this->assertSame('91666.67', $calculation->tax_base_amount);
        $this->assertSame('11000.00', $calculation->tax_estimation_amount);
        $this->assertSame('111000.00', $calculation->simulated_selling_price);
        $this->assertSame('111000.00', $calculation->simulated_selling_price_per_unit);
        $this->assertSame('11000.00', $calculation->primaryTax()->tax_amount);
    }

    /**
     * Test 5 — Data historis & backfill command:
     * --dry-run tidak menulis; eksekusi backfill mengisi estimasi PPN tanpa mengubah HPP, keuntungan,
     * dan Harga Jual Dasar; eksekusi berulang bersifat idempotent dan tidak menimpa record yang sudah tervalidasi.
     */
    public function test_5_historical_backfill_command_is_non_destructive_and_idempotent(): void
    {
        $legacyCalc = Calculation::factory()->create([
            'total_hpp' => '600000.00',
            'profit_margin_percent' => '10.0000',
            'profit_amount' => '50000.00',
            'base_selling_price' => '650000.00',
            'tax_status' => Calculation::TAX_STATUS_NOT_AVAILABLE,
            'tax_base_amount' => null,
            'tax_estimation_amount' => null,
            'simulated_selling_price' => null,
        ]);

        $notApplicableCalc = Calculation::factory()->create([
            'base_selling_price' => '100000.00',
            'tax_status' => Calculation::TAX_STATUS_NOT_APPLICABLE,
            'tax_base_amount' => null,
            'tax_estimation_amount' => null,
            'simulated_selling_price' => null,
        ]);

        // 1. Dry-run tidak mengubah database
        $this->artisan('tihani:backfill-tax-estimation', ['--dry-run' => true])
            ->expectsOutputToContain('Mode --dry-run aktif')
            ->assertExitCode(0);

        $legacyCalc->refresh();
        $this->assertSame(Calculation::TAX_STATUS_NOT_AVAILABLE, $legacyCalc->tax_status);
        $this->assertNull($legacyCalc->tax_estimation_amount);
        $this->assertSame(0, CalculationTax::query()->count());

        // 2. Eksekusi backfill nyata
        $this->artisan('tihani:backfill-tax-estimation')
            ->expectsOutputToContain('Backfill berhasil untuk 1 perhitungan')
            ->assertExitCode(0);

        $legacyCalc->refresh()->load('taxes');
        // Nilai finansial historis TIDAK berubah sama sekali
        $this->assertSame('600000.00', $legacyCalc->total_hpp);
        $this->assertSame('50000.00', $legacyCalc->profit_amount);
        $this->assertSame('10.0000', $legacyCalc->profit_margin_percent);
        $this->assertSame('650000.00', $legacyCalc->base_selling_price);
        // Estimasi PPN terisi akurat
        $this->assertSame(Calculation::TAX_STATUS_AVAILABLE, $legacyCalc->tax_status);
        $this->assertSame('595833.33', $legacyCalc->tax_base_amount);
        $this->assertSame('71500.00', $legacyCalc->tax_estimation_amount);
        $this->assertSame('721500.00', $legacyCalc->simulated_selling_price);
        $this->assertSame('72150.00', $legacyCalc->simulated_selling_price_per_unit);
        $this->assertCount(1, $legacyCalc->taxes);

        // Record not_applicable tetap dilewati
        $notApplicableCalc->refresh();
        $this->assertSame(Calculation::TAX_STATUS_NOT_APPLICABLE, $notApplicableCalc->tax_status);
        $this->assertNull($notApplicableCalc->tax_estimation_amount);

        // 3. Eksekusi kedua bersifat idempotent (0 ditulis, tidak ada duplikasi calculation_taxes)
        $this->artisan('tihani:backfill-tax-estimation')
            ->expectsOutputToContain('Perlu backfill: 0')
            ->assertExitCode(0);

        $this->assertSame(1, CalculationTax::query()->where('calculation_id', $legacyCalc->id)->count());
    }

    /**
     * Test 6 & Test 7 — Konsistensi lintas antarmuka (Form, Daftar, Detail, Dashboard, Laporan, PDF, Excel)
     * serta kepatuhan status Non-PKP tanpa faktur pajak / pungutan aktual.
     */
    public function test_6_and_7_consistent_ppn_display_and_non_pkp_disclaimer_across_all_pages_and_exports(): void
    {
        $category = Category::factory()->create(['name' => 'Perabot Kelas']);
        $unit = Unit::factory()->create(['name' => 'Unit', 'symbol' => 'unit']);
        $product = Product::factory()->create([
            'code' => 'PRD-CONS',
            'name' => 'Meja Konsistensi D07',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);
        $shipping = CostComponent::factory()->procurement()->create(['name' => 'Ongkos Kirim']);
        $operational = CostComponent::factory()->operational()->create(['name' => 'Operasional']);

        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_cost' => 50000,
            'profit_margin_percent' => 10,
            'procurement_costs' => [
                ['cost_component_id' => $shipping->id, 'amount' => 60000],
            ],
            'operational_costs' => [
                ['cost_component_id' => $operational->id, 'amount' => 40000],
            ],
        ])->assertRedirect();

        $calculation = Calculation::query()->where('product_id', $product->id)->firstOrFail();

        // 1. Form Edit menampilkan label resmi & disclaimer Non-PKP
        $this->actingAs($this->admin)
            ->get(route('calculations.edit', $calculation))
            ->assertOk()
            ->assertSee('Harga Pokok Produksi')
            ->assertSee('Estimasi Keuntungan')
            ->assertSee('Harga Jual Dasar')
            ->assertSee('Estimasi PPN')
            ->assertSee('Harga Jual Simulasi')
            ->assertSee('Estimasi PPN merupakan simulasi berdasarkan skema umum BKP non-mewah dan bukan pungutan PPN perusahaan.');

        // 2. Daftar Perhitungan menampilkan nominal Rp71.500 (bukan placeholder "Belum tersedia")
        $this->actingAs($this->admin)
            ->get(route('calculations.index'))
            ->assertOk()
            ->assertSee('Meja Konsistensi D07')
            ->assertSee('Rp600.000')
            ->assertSee('Rp50.000')
            ->assertSee('Rp650.000')
            ->assertSee('Rp71.500')
            ->assertDontSee('Belum tersedia');

        // 3. Detail Perhitungan menampilkan rincian transparan DPP 11/12, Tarif 12%, Rp71.500, Rp721.500, Non-PKP
        $this->actingAs($this->admin)
            ->get(route('calculations.show', $calculation))
            ->assertOk()
            ->assertSee('Rp650.000')
            ->assertSee('11/12')
            ->assertSee('Rp595.833,33')
            ->assertSee('12%')
            ->assertSee('Rp71.500')
            ->assertSee('Rp721.500')
            ->assertSee('Rp72.150')
            ->assertSee('PMK No. 131 Tahun 2024')
            ->assertSee('Non-PKP');

        // 4. Dashboard (Perhitungan Terbaru) menampilkan Rp71.500 & catatan simulasi Non-PKP
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Meja Konsistensi D07')
            ->assertSee('Rp650.000')
            ->assertSee('Rp71.500')
            ->assertSee('simulasi berdasarkan skema umum BKP non-mewah');

        // 5. Laporan index menampilkan DPP, Estimasi PPN, dan Harga Jual Simulasi
        $this->actingAs($this->admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Rp650.000')
            ->assertSee('Rp595.833,33')
            ->assertSee('Rp71.500')
            ->assertSee('Rp721.500')
            ->assertDontSee('Belum tersedia');

        // 6. Ekspor PDF menghasilkan biner PDF valid
        $pdfResponse = $this->actingAs($this->admin)->post(route('reports.export.pdf'), [
            'selection_mode' => 'selected',
            'selected_ids' => [$calculation->id],
        ]);
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // 7. Ekspor Excel menghasilkan angka numerik tepat untuk DPP, Estimasi PPN, dan Harga Jual Simulasi
        $excelResponse = $this->actingAs($this->admin)->post(route('reports.export.excel'), [
            'selection_mode' => 'selected',
            'selected_ids' => [$calculation->id],
        ]);
        $excelResponse->assertOk();

        $sheet = IOFactory::load($excelResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame('DPP Nilai Lain', $sheet->getCell('M1')->getValue());
        $this->assertSame('Estimasi PPN', $sheet->getCell('N1')->getValue());
        $this->assertSame('Harga Jual Simulasi', $sheet->getCell('O1')->getValue());
        $this->assertSame('Harga Jual Simulasi / Unit', $sheet->getCell('P1')->getValue());
        $this->assertSame('Keterangan Simulasi PPN', $sheet->getCell('Q1')->getValue());

        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('L2')->getDataType());
        $this->assertEquals(650000.0, $sheet->getCell('L2')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('M2')->getDataType());
        $this->assertEquals(595833.33, $sheet->getCell('M2')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('N2')->getDataType());
        $this->assertEquals(71500.0, $sheet->getCell('N2')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('O2')->getDataType());
        $this->assertEquals(721500.0, $sheet->getCell('O2')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('P2')->getDataType());
        $this->assertEquals(72150.0, $sheet->getCell('P2')->getValue());
        $this->assertStringContainsString('Simulasi Non-PKP', (string) $sheet->getCell('Q2')->getValue());
    }
}
