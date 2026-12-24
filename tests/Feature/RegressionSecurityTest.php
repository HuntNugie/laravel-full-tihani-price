<?php

namespace Tests\Feature;

use App\Models\Calculation;
use App\Models\CalculationDetail;
use App\Models\Category;
use App\Models\CostComponent;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;
use Tests\TestCase;

class RegressionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_calculation_store_rolls_back_atomically_when_detail_persistence_fails(): void
    {
        $product = Product::factory()->create();
        $component = CostComponent::factory()->procurement()->create();

        CalculationDetail::creating(function (): void {
            throw new RuntimeException('Simulated detail insert failure');
        });

        try {
            $response = $this->actingAs($this->admin)->post(route('calculations.store'), [
                'product_id' => $product->id,
                'quantity' => 10,
                'unit_cost' => 50000,
                'profit_margin_percent' => 10,
                'procurement_costs' => [
                    ['cost_component_id' => $component->id, 'amount' => 25000],
                ],
            ]);

            $response->assertStatus(500);
        } finally {
            CalculationDetail::flushEventListeners();
        }

        // Atomic rollback: tidak boleh ada record calculation yatim di database
        $this->assertSame(0, Calculation::query()->count());
        $this->assertSame(0, CalculationDetail::query()->count());
    }

    public function test_report_pagination_and_cross_page_selection_export_exact_records(): void
    {
        $category = Category::factory()->create(['name' => 'Perabot Kelas']);
        $unit = Unit::factory()->create(['name' => 'Unit', 'symbol' => 'unit']);
        $calculations = [];

        for ($i = 1; $i <= 12; $i++) {
            $product = Product::factory()->create([
                'code' => sprintf('PAG-%03d', $i),
                'name' => sprintf('Produk Halaman %02d', $i),
                'category_id' => $category->id,
                'unit_id' => $unit->id,
            ]);
            $calculations[] = Calculation::factory()->create([
                'product_id' => $product->id,
                'total_hpp' => (string) ($i * 100000),
                'base_selling_price' => (string) ($i * 110000),
            ]);
        }

        $this->actingAs($this->admin)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Produk Halaman 01')
            ->assertSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('reports.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Produk Halaman 11')
            ->assertSee('Produk Halaman 12');

        // Pilih 1 dari halaman 1 (index 0) dan 1 dari halaman 2 (index 11)
        $selectedIds = [$calculations[0]->id, $calculations[11]->id];

        $excelResponse = $this->actingAs($this->admin)->post(route('reports.export.excel'), [
            'selection_mode' => 'selected',
            'selected_ids' => $selectedIds,
        ]);
        $excelResponse->assertOk();

        $sheet = IOFactory::load($excelResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame(3, $sheet->getHighestRow()); // 1 header + 2 rows
        $this->assertSame('PAG-001', $sheet->getCell('A2')->getValue());
        $this->assertSame('PAG-012', $sheet->getCell('A3')->getValue());

        $pdfResponse = $this->actingAs($this->admin)->post(route('reports.export.pdf'), [
            'selection_mode' => 'selected',
            'selected_ids' => $selectedIds,
        ]);
        $pdfResponse->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());
    }

    public function test_export_rejects_deleted_calculation_id(): void
    {
        $calculation = Calculation::factory()->create();
        $deletedId = $calculation->id;
        $calculation->delete();

        $this->actingAs($this->admin)
            ->post(route('reports.export.pdf'), [
                'selection_mode' => 'selected',
                'selected_ids' => [$deletedId],
            ])
            ->assertRedirect(route('reports.index'))
            ->assertSessionHas('error');

        $this->actingAs($this->admin)
            ->post(route('reports.export.excel'), [
                'selection_mode' => 'selected',
                'selected_ids' => [$deletedId],
            ])
            ->assertRedirect(route('reports.index'))
            ->assertSessionHas('error');
    }

    public function test_dashboard_updates_when_uncalculated_master_product_is_deleted(): void
    {
        $p1 = Product::factory()->create();
        $p2 = Product::factory()->create();

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalProducts', 2)
            ->assertViewHas('uncalculatedProductsCount', 2);

        $this->actingAs($this->admin)
            ->delete(route('master.products.destroy', $p2))
            ->assertRedirect(route('master.products.index'));

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalProducts', 1)
            ->assertViewHas('uncalculatedProductsCount', 1);

        $this->assertDatabaseHas('products', ['id' => $p1->id]);
    }

    public function test_blade_escapes_xss_payloads_in_master_and_calculation_views(): void
    {
        $xssPayload = '<script>alert("xss")</script>';
        $category = Category::factory()->create(['name' => $xssPayload]);
        $unit = Unit::factory()->create(['name' => 'Unit']);
        $product = Product::factory()->create([
            'name' => $xssPayload,
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);
        $calculation = Calculation::factory()->create(['product_id' => $product->id]);

        foreach ([
            route('master.categories.index'),
            route('master.products.index'),
            route('calculations.index'),
            route('calculations.show', $calculation),
            route('dashboard'),
            route('reports.index'),
        ] as $url) {
            $response = $this->actingAs($this->admin)->get($url);
            $response->assertOk();
            $response->assertDontSee($xssPayload, false);
            $response->assertSee('&lt;script&gt;', false);
        }
    }

    public function test_invalid_route_model_binding_ids_return_clean_404(): void
    {
        $this->actingAs($this->admin)->get('/perhitungan/999999')->assertNotFound();
        $this->actingAs($this->admin)->get('/perhitungan/999999/edit')->assertNotFound();
        $this->actingAs($this->admin)->get('/master/produk/999999/edit')->assertNotFound();
        $this->actingAs($this->admin)->get('/master/kategori/999999/edit')->assertNotFound();
        $this->actingAs($this->admin)->get('/master/satuan/999999/edit')->assertNotFound();
        $this->actingAs($this->admin)->get('/master/komponen-biaya/999999/edit')->assertNotFound();
    }
}
