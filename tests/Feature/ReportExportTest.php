<?php

namespace Tests\Feature;

use App\Models\Calculation;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_guest_cannot_access_reports_or_export_endpoints(): void
    {
        $this->get(route('reports.index'))->assertRedirect(route('login'));
        $this->post(route('reports.export.pdf'), ['selection_mode' => 'all'])->assertRedirect(route('login'));
        $this->post(route('reports.export.excel'), ['selection_mode' => 'all'])->assertRedirect(route('login'));
    }

    public function test_empty_selection_and_invalid_ids_are_rejected_by_backend(): void
    {
        Calculation::factory()->create();

        // Empty selection
        $this->actingAs($this->admin)
            ->post(route('reports.export.pdf'), [
                'selection_mode' => 'selected',
                'selected_ids' => [],
            ])
            ->assertRedirect(route('reports.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->post(route('reports.export.excel'), [
                'selection_mode' => 'selected',
                'selected_ids' => [],
            ])
            ->assertRedirect(route('reports.index'))
            ->assertSessionHas('error');

        // Non-existent ID
        $this->actingAs($this->admin)
            ->post(route('reports.export.pdf'), [
                'selection_mode' => 'selected',
                'selected_ids' => [999999],
            ])
            ->assertRedirect(route('reports.index'))
            ->assertSessionHas('error');

        // Invalid selection mode
        $this->actingAs($this->admin)
            ->from(route('reports.index'))
            ->post(route('reports.export.excel'), [
                'selection_mode' => 'hacked',
            ])
            ->assertRedirect(route('reports.index'))
            ->assertSessionHasErrors(['selection_mode']);
    }

    public function test_pdf_and_excel_export_all_and_partial_selections_with_exact_parity_and_types(): void
    {
        $catFurniture = Category::factory()->create(['name' => 'Perabot Kelas']);
        $catStationery = Category::factory()->create(['name' => 'Alat Tulis']);
        $unitPcs = Unit::factory()->create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $prod1 = Product::factory()->create([
            'code' => '00123',
            'name' => 'Meja Siswa',
            'category_id' => $catFurniture->id,
            'unit_id' => $unitPcs->id,
        ]);
        $calc1 = Calculation::factory()->create([
            'product_id' => $prod1->id,
            'quantity' => '10.00',
            'unit_cost' => '50000.00',
            'total_cost' => '500000.00',
            'procurement_cost_total' => '60000.00',
            'operational_cost_total' => '40000.00',
            'total_hpp' => '600000.00',
            'hpp_per_unit' => '60000.00',
            'profit_margin_percent' => '10.0000',
            'profit_amount' => '50000.00',
            'base_selling_price' => '650000.00',
            'base_selling_price_per_unit' => '65000.00',
            'tax_status' => Calculation::TAX_STATUS_NOT_AVAILABLE,
            'tax_base_amount' => null,
            'tax_estimation_amount' => null,
        ]);

        $prod2 = Product::factory()->create([
            'code' => 'ATK-002',
            'name' => '=SUM(1+1) Spidol Formula Test',
            'category_id' => $catStationery->id,
            'unit_id' => $unitPcs->id,
        ]);
        $calc2 = Calculation::factory()->create([
            'product_id' => $prod2->id,
            'quantity' => '20.00',
            'unit_cost' => '10000.00',
            'total_cost' => '200000.00',
            'procurement_cost_total' => '15000.00',
            'operational_cost_total' => '5000.00',
            'total_hpp' => '220000.00',
            'hpp_per_unit' => '11000.00',
            'profit_margin_percent' => '20.0000',
            'profit_amount' => '40000.00',
            'base_selling_price' => '260000.00',
            'base_selling_price_per_unit' => '13000.00',
            'tax_status' => Calculation::TAX_STATUS_NOT_AVAILABLE,
            'tax_base_amount' => null,
            'tax_estimation_amount' => null,
        ]);

        // 1. Report index renders both rows
        $this->actingAs($this->admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Meja Siswa')
            ->assertSee('Spidol Formula Test')
            ->assertSee('Belum tersedia');

        // 2. Export ALL to PDF -> valid PDF binary & expected filename
        $expectedDate = now()->format('Y-m-d');
        $pdfResponse = $this->actingAs($this->admin)->post(route('reports.export.pdf'), [
            'selection_mode' => 'all',
        ]);
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString(
            "laporan-perhitungan-tihani-price-{$expectedDate}.pdf",
            (string) $pdfResponse->headers->get('content-disposition')
        );
        $pdfContent = $pdfResponse->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfContent);
        $this->assertGreaterThan(1500, strlen($pdfContent));

        // 3. Export ALL to Excel (.xlsx) -> parse actual workbook via PhpSpreadsheet
        $excelAllResponse = $this->actingAs($this->admin)->post(route('reports.export.excel'), [
            'selection_mode' => 'all',
        ]);
        $excelAllResponse->assertOk();
        $this->assertStringContainsString(
            "laporan-perhitungan-tihani-price-{$expectedDate}.xlsx",
            (string) $excelAllResponse->headers->get('content-disposition')
        );

        $tempFileAll = $excelAllResponse->getFile()->getPathname();
        $spreadsheetAll = IOFactory::load($tempFileAll);
        $sheetAll = $spreadsheetAll->getActiveSheet();

        // 1 header row + 2 data rows = 3 rows total
        $this->assertSame(3, $sheetAll->getHighestRow());
        $this->assertSame('Kode Produk', $sheetAll->getCell('A1')->getValue());
        $this->assertSame('Harga Jual Dasar', $sheetAll->getCell('L1')->getValue());

        // Row 2 is '=SUM(1+1) Spidol Formula Test' (sorted alphabetically before 'Meja Siswa')
        $this->assertSame(DataType::TYPE_STRING, $sheetAll->getCell('B2')->getDataType());
        $this->assertSame("'=SUM(1+1) Spidol Formula Test", $sheetAll->getCell('B2')->getValue());

        // Row 3 is 'Meja Siswa' (code '00123' preserved as string, numbers stored as numeric)
        $this->assertSame(DataType::TYPE_STRING, $sheetAll->getCell('A3')->getDataType());
        $this->assertSame('00123', $sheetAll->getCell('A3')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheetAll->getCell('E3')->getDataType());
        $this->assertEquals(10.0, $sheetAll->getCell('E3')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheetAll->getCell('F3')->getDataType());
        $this->assertEquals(500000.0, $sheetAll->getCell('F3')->getValue());
        $this->assertEquals(60000.0, $sheetAll->getCell('G3')->getValue());
        $this->assertEquals(40000.0, $sheetAll->getCell('H3')->getValue());
        $this->assertEquals(600000.0, $sheetAll->getCell('I3')->getValue());
        $this->assertEquals(0.1, $sheetAll->getCell('J3')->getValue());
        $this->assertEquals(50000.0, $sheetAll->getCell('K3')->getValue());
        $this->assertEquals(650000.0, $sheetAll->getCell('L3')->getValue());
        // Unvalidated PPN MUST be status string 'Belum tersedia', NOT 0
        $this->assertSame('Belum tersedia', $sheetAll->getCell('M3')->getValue());
        $this->assertSame('Belum tersedia', $sheetAll->getCell('N3')->getValue());
        $this->assertSame('Belum tersedia', $sheetAll->getCell('O3')->getValue());
        $this->assertSame('Belum tersedia', $sheetAll->getCell('P3')->getValue());
        $this->assertSame('Belum tersedia', $sheetAll->getCell('Q3')->getValue());

        // 4. Export PARTIAL (only $calc1) to Excel -> exact 1 data row (2 rows total)
        $excelPartialResponse = $this->actingAs($this->admin)->post(route('reports.export.excel'), [
            'selection_mode' => 'selected',
            'selected_ids' => [$calc1->id],
        ]);
        $excelPartialResponse->assertOk();
        $sheetPartial = IOFactory::load($excelPartialResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame(2, $sheetPartial->getHighestRow());
        $this->assertSame('Meja Siswa', $sheetPartial->getCell('B2')->getValue());

        // 5. Export FILTERED (category = Alat Tulis, selection_mode = all) -> exact 1 data row ($calc2)
        $excelFilteredResponse = $this->actingAs($this->admin)->post(route('reports.export.excel'), [
            'selection_mode' => 'all',
            'category_id' => $catStationery->id,
        ]);
        $excelFilteredResponse->assertOk();
        $sheetFiltered = IOFactory::load($excelFilteredResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame(2, $sheetFiltered->getHighestRow());
        $this->assertSame('ATK-002', $sheetFiltered->getCell('A2')->getValue());

        // 6. Export ALL with excluded_ids ($calc2 excluded) -> exact 1 data row ($calc1)
        $excelExcludedResponse = $this->actingAs($this->admin)->post(route('reports.export.excel'), [
            'selection_mode' => 'all',
            'excluded_ids' => [$calc2->id],
        ]);
        $excelExcludedResponse->assertOk();
        $sheetExcluded = IOFactory::load($excelExcludedResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame(2, $sheetExcluded->getHighestRow());
        $this->assertSame('Meja Siswa', $sheetExcluded->getCell('B2')->getValue());
    }
}
