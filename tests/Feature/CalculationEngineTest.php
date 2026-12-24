<?php

namespace Tests\Feature;

use App\Models\Calculation;
use App\Models\CostComponent;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalculationEngineTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_manual_fixture_matches_exact_backend_hpp_profit_and_base_selling_price(): void
    {
        $product = Product::factory()->create();
        $shipping = CostComponent::factory()->procurement()->create(['name' => 'Ongkos Kirim']);
        $packing = CostComponent::factory()->procurement()->create(['name' => 'Packing']);
        $operational = CostComponent::factory()->operational()->create(['name' => 'Biaya Operasional']);

        $response = $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_cost' => 50000,
            'profit_margin_percent' => 10,
            'procurement_costs' => [
                ['cost_component_id' => $shipping->id, 'amount' => 40000, 'notes' => 'Ekspedisi'],
                ['cost_component_id' => $packing->id, 'amount' => 20000, 'notes' => 'Kardus'],
            ],
            'operational_costs' => [
                ['cost_component_id' => $operational->id, 'amount' => 40000, 'notes' => 'Operasional langsung'],
            ],
        ]);

        $calculation = Calculation::query()->where('product_id', $product->id)->firstOrFail();

        $response->assertRedirect(route('calculations.show', $calculation));

        // Verifikasi kecocokan 100% dengan Manual Test Fixture (koreksi D06: Total HPP = 600.000, bukan 650.000)
        $this->assertSame('10.00', $calculation->quantity);
        $this->assertSame('50000.00', $calculation->unit_cost);
        $this->assertSame('500000.00', $calculation->total_cost);
        $this->assertSame('60000.00', $calculation->procurement_cost_total);
        $this->assertSame('40000.00', $calculation->operational_cost_total);
        $this->assertSame('600000.00', $calculation->total_hpp);
        $this->assertSame('60000.00', $calculation->hpp_per_unit);
        $this->assertSame('10.0000', $calculation->profit_margin_percent);
        // Keuntungan 10% dihitung dari Total Modal (500.000), BUKAN dari HPP (600.000)
        $this->assertSame('50000.00', $calculation->profit_amount);
        $this->assertSame('650000.00', $calculation->base_selling_price);
        $this->assertSame('65000.00', $calculation->base_selling_price_per_unit);
        // PPN disahkan (D07 Approved — PMK 131/2024): DPP 11/12 = 595.833,33; Estimasi PPN = 71.500; Simulasi = 721.500
        $this->assertSame(Calculation::TAX_STATUS_AVAILABLE, $calculation->tax_status);
        $this->assertSame('595833.33', $calculation->tax_base_amount);
        $this->assertSame('71500.00', $calculation->tax_estimation_amount);
        $this->assertSame('721500.00', $calculation->simulated_selling_price);
        $this->assertCount(3, $calculation->details);
        $this->assertCount(1, $calculation->taxes);
    }

    public function test_decimal_precision_and_half_up_rounding_without_binary_float_drift(): void
    {
        $product = Product::factory()->create();
        $shipping = CostComponent::factory()->procurement()->create();

        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => '3',
            'unit_cost' => '10000.33',
            'profit_margin_percent' => '12.5',
            'procurement_costs' => [
                ['cost_component_id' => $shipping->id, 'amount' => '5000.00', 'notes' => null],
            ],
            'operational_costs' => [],
        ])->assertRedirect();

        $calculation = Calculation::query()->where('product_id', $product->id)->firstOrFail();

        $this->assertSame('30000.99', $calculation->total_cost);
        $this->assertSame('5000.00', $calculation->procurement_cost_total);
        $this->assertSame('0.00', $calculation->operational_cost_total);
        $this->assertSame('35000.99', $calculation->total_hpp);
        $this->assertSame('11667.00', $calculation->hpp_per_unit);
        $this->assertSame('3750.12', $calculation->profit_amount);
        $this->assertSame('38751.11', $calculation->base_selling_price);
        $this->assertSame('12917.04', $calculation->base_selling_price_per_unit);
    }

    public function test_calculation_succeeds_with_empty_costs_and_zero_profit_margin(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_cost' => 20000,
            'profit_margin_percent' => 0,
            'procurement_costs' => [
                ['cost_component_id' => '', 'amount' => '', 'notes' => ''],
            ],
            'operational_costs' => [],
        ])->assertRedirect();

        $calculation = Calculation::query()->where('product_id', $product->id)->firstOrFail();

        $this->assertSame('100000.00', $calculation->total_cost);
        $this->assertSame('0.00', $calculation->procurement_cost_total);
        $this->assertSame('0.00', $calculation->operational_cost_total);
        $this->assertSame('100000.00', $calculation->total_hpp);
        $this->assertSame('20000.00', $calculation->hpp_per_unit);
        $this->assertSame('0.00', $calculation->profit_amount);
        $this->assertSame('100000.00', $calculation->base_selling_price);
        $this->assertSame('20000.00', $calculation->base_selling_price_per_unit);
        $this->assertCount(0, $calculation->details);
    }

    public function test_backend_ignores_forged_client_totals_and_tax_values(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_cost' => 100000,
            'profit_margin_percent' => 15,
            // Client berusaha memanipulasi hasil total & pajak
            'total_cost' => 1,
            'total_hpp' => 1,
            'profit_amount' => 9999999,
            'base_selling_price' => 1,
            'tax_status' => Calculation::TAX_STATUS_AVAILABLE,
            'tax_estimation_amount' => 77000,
        ])->assertRedirect();

        $calculation = Calculation::query()->where('product_id', $product->id)->firstOrFail();

        $this->assertSame('200000.00', $calculation->total_cost);
        $this->assertSame('200000.00', $calculation->total_hpp);
        $this->assertSame('30000.00', $calculation->profit_amount);
        $this->assertSame('230000.00', $calculation->base_selling_price);
        // Backend menghitung ulang estimasi PPN 11% dari 230.000 = 25.300 (mengabaikan angka manipulasi 77.000 dari client)
        $this->assertSame(Calculation::TAX_STATUS_AVAILABLE, $calculation->tax_status);
        $this->assertSame('210833.33', $calculation->tax_base_amount);
        $this->assertSame('25300.00', $calculation->tax_estimation_amount);
        $this->assertSame('255300.00', $calculation->simulated_selling_price);
    }

    public function test_validation_rejects_invalid_quantities_costs_margins_and_mismatched_component_types(): void
    {
        $product = Product::factory()->create();
        $procurementComponent = CostComponent::factory()->procurement()->create();
        $operationalComponent = CostComponent::factory()->operational()->create();

        // Kuantitas kosong, nol, negatif
        foreach (['', 0, -5] as $invalidQty) {
            $this->actingAs($this->admin)
                ->from(route('calculations.create'))
                ->post(route('calculations.store'), [
                    'product_id' => $product->id,
                    'quantity' => $invalidQty,
                    'unit_cost' => 50000,
                    'profit_margin_percent' => 10,
                ])
                ->assertRedirect(route('calculations.create'))
                ->assertSessionHasErrors(['quantity']);
        }

        // Harga modal invalid & margin negatif / terlalu besar
        $this->actingAs($this->admin)
            ->from(route('calculations.create'))
            ->post(route('calculations.store'), [
                'product_id' => $product->id,
                'quantity' => 5,
                'unit_cost' => 0,
                'profit_margin_percent' => -10,
            ])
            ->assertRedirect(route('calculations.create'))
            ->assertSessionHasErrors(['unit_cost', 'profit_margin_percent']);

        $this->actingAs($this->admin)
            ->from(route('calculations.create'))
            ->post(route('calculations.store'), [
                'product_id' => $product->id,
                'quantity' => 5,
                'unit_cost' => 50000,
                'profit_margin_percent' => 1500,
            ])
            ->assertRedirect(route('calculations.create'))
            ->assertSessionHasErrors(['profit_margin_percent']);

        // Nominal biaya negatif & tipe komponen salah (operasional di pengadaan, pengadaan di operasional)
        $this->actingAs($this->admin)
            ->from(route('calculations.create'))
            ->post(route('calculations.store'), [
                'product_id' => $product->id,
                'quantity' => 5,
                'unit_cost' => 50000,
                'profit_margin_percent' => 10,
                'procurement_costs' => [
                    ['cost_component_id' => $operationalComponent->id, 'amount' => -1000],
                ],
                'operational_costs' => [
                    ['cost_component_id' => $procurementComponent->id, 'amount' => 5000],
                ],
            ])
            ->assertRedirect(route('calculations.create'))
            ->assertSessionHasErrors([
                'procurement_costs.0.cost_component_id',
                'procurement_costs.0.amount',
                'operational_costs.0.cost_component_id',
            ]);

        $this->assertSame(0, Calculation::query()->count());
    }
}
