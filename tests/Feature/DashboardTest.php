<?php

namespace Tests\Feature;

use App\Models\Calculation;
use App\Models\Category;
use App\Models\CostComponent;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_scenario_1_empty_database_renders_zero_safe_states_without_dummy_mockup_figures(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Akumulasi HPP');
        $response->assertSee('Rp0');
        $response->assertSee('0%');
        $response->assertSee('Belum ada komposisi biaya');
        $response->assertSee('Belum ada HPP per kategori');
        $response->assertSee('Belum ada perhitungan aktif');
        // Pastikan tidak ada angka ilustratif mockup
        $response->assertDontSee('48.720.000');
        $response->assertDontSee('7.860.000');
        $response->assertDontSee('86 / 128');
    }

    public function test_scenarios_2_to_5_dashboard_updates_dynamically_across_crud_lifecycle(): void
    {
        $catFurniture = Category::factory()->create(['name' => 'Perabot Kelas']);
        $catStationery = Category::factory()->create(['name' => 'Alat Tulis']);
        $unit = Unit::factory()->create(['name' => 'Unit', 'symbol' => 'unit']);
        $shipping = CostComponent::factory()->procurement()->create(['name' => 'Ongkos Kirim']);
        $adminCost = CostComponent::factory()->operational()->create(['name' => 'Biaya Administrasi']);

        // Scenario 2: Tambah 2 master Produk tanpa perhitungan
        $product1 = Product::factory()->create([
            'code' => 'DSH-001',
            'name' => 'Meja Siswa',
            'category_id' => $catFurniture->id,
            'unit_id' => $unit->id,
        ]);
        Product::factory()->create([
            'code' => 'DSH-002',
            'name' => 'Spidol Papan',
            'category_id' => $catStationery->id,
            'unit_id' => $unit->id,
        ]);

        $afterProducts = $this->actingAs($this->admin)->get(route('dashboard'));
        $afterProducts->assertOk();
        $afterProducts->assertViewHas('totalProducts', 2);
        $afterProducts->assertViewHas('activeCalculationsCount', 0);
        $afterProducts->assertViewHas('uncalculatedProductsCount', 2);
        $afterProducts->assertViewHas('progressPercent', 0.0);
        $afterProducts->assertSee('2 produk belum dihitung');

        // Scenario 3: Tambah perhitungan aktif untuk Meja Siswa (Modal 500k, Pengadaan 60k, Operasional 40k => HPP 600k, Laba 50k)
        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product1->id,
            'quantity' => 10,
            'unit_cost' => 50000,
            'profit_margin_percent' => 10,
            'procurement_costs' => [
                ['cost_component_id' => $shipping->id, 'amount' => 60000],
            ],
            'operational_costs' => [
                ['cost_component_id' => $adminCost->id, 'amount' => 40000],
            ],
        ])->assertRedirect();

        $calculation = Calculation::query()->where('product_id', $product1->id)->firstOrFail();

        $afterCalc = $this->actingAs($this->admin)->get(route('dashboard'));
        $afterCalc->assertOk();
        $afterCalc->assertViewHas('totalProducts', 2);
        $afterCalc->assertViewHas('activeCalculationsCount', 1);
        $afterCalc->assertViewHas('uncalculatedProductsCount', 1);
        $afterCalc->assertViewHas('progressPercent', 50.0);
        $afterCalc->assertViewHas('accumulatedHpp', '600000.00');
        $afterCalc->assertViewHas('totalProfit', '50000.00');
        $afterCalc->assertSee('Rp600.000');
        $afterCalc->assertSee('Rp50.000');
        $afterCalc->assertSee('50%');
        $afterCalc->assertSee('Perabot Kelas');
        $afterCalc->assertSee('Meja Siswa');
        $afterCalc->assertSee('Rp71.500');

        // Scenario 4: Hitung ulang (update record yang sama) -> jumlah perhitungan tetap 1, nilai terbarui
        $this->actingAs($this->admin)->put(route('calculations.update', $calculation), [
            'quantity' => 20,
            'unit_cost' => 50000,
            'profit_margin_percent' => 15,
            'procurement_costs' => [
                ['cost_component_id' => $shipping->id, 'amount' => 100000],
            ],
            'operational_costs' => [
                ['cost_component_id' => $adminCost->id, 'amount' => 50000],
            ],
        ])->assertRedirect();

        $afterEdit = $this->actingAs($this->admin)->get(route('dashboard'));
        $afterEdit->assertOk();
        $afterEdit->assertViewHas('activeCalculationsCount', 1);
        $afterEdit->assertViewHas('accumulatedHpp', '1150000.00');
        $afterEdit->assertViewHas('totalProfit', '150000.00');
        $afterEdit->assertSee('Rp1.150.000');
        $afterEdit->assertSee('Rp150.000');

        // Scenario 5: Hapus perhitungan -> master Produk tetap 2, perhitungan aktif 0
        $this->actingAs($this->admin)->delete(route('calculations.destroy', $calculation))->assertRedirect();

        $afterDelete = $this->actingAs($this->admin)->get(route('dashboard'));
        $afterDelete->assertOk();
        $afterDelete->assertViewHas('totalProducts', 2);
        $afterDelete->assertViewHas('activeCalculationsCount', 0);
        $afterDelete->assertViewHas('uncalculatedProductsCount', 2);
        $afterDelete->assertViewHas('accumulatedHpp', '0.00');
        $afterDelete->assertSee('Belum ada komposisi biaya');
    }
}
