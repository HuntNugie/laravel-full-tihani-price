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

class CalculationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_guest_cannot_access_any_calculation_routes(): void
    {
        $calculation = Calculation::factory()->create();

        $this->get(route('calculations.index'))->assertRedirect(route('login'));
        $this->get(route('calculations.create'))->assertRedirect(route('login'));
        $this->post(route('calculations.store'), [])->assertRedirect(route('login'));
        $this->get(route('calculations.show', $calculation))->assertRedirect(route('login'));
        $this->get(route('calculations.edit', $calculation))->assertRedirect(route('login'));
        $this->put(route('calculations.update', $calculation), [])->assertRedirect(route('login'));
        $this->delete(route('calculations.destroy', $calculation))->assertRedirect(route('login'));
    }

    public function test_full_end_to_end_calculation_lifecycle_preserves_single_active_record_and_master_product(): void
    {
        $category = Category::factory()->create(['name' => 'Perabot Kelas']);
        $unit = Unit::factory()->create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $product = Product::factory()->create([
            'code' => 'PRD-E2E',
            'name' => 'Meja Siswa E2E',
            'category_id' => $category->id,
            'unit_id' => $unit->id,
        ]);
        $shipping = CostComponent::factory()->procurement()->create(['name' => 'Ongkos Kirim']);
        $packing = CostComponent::factory()->procurement()->create(['name' => 'Packing']);
        $adminCost = CostComponent::factory()->operational()->create(['name' => 'Biaya Administrasi']);

        // 1. Produk tersedia pada Form Tambah
        $this->actingAs($this->admin)
            ->get(route('calculations.create'))
            ->assertOk()
            ->assertSee('Meja Siswa E2E')
            ->assertSee('Ongkos Kirim')
            ->assertSee('Biaya Administrasi');

        // 2. Simpan perhitungan baru
        $this->actingAs($this->admin)->post(route('calculations.store'), [
            'product_id' => $product->id,
            'quantity' => 10,
            'unit_cost' => 50000,
            'profit_margin_percent' => 10,
            'procurement_costs' => [
                ['cost_component_id' => $shipping->id, 'amount' => 40000, 'notes' => 'Kirim sekolah'],
                ['cost_component_id' => $packing->id, 'amount' => 20000, 'notes' => 'Packing aman'],
            ],
            'operational_costs' => [
                ['cost_component_id' => $adminCost->id, 'amount' => 40000, 'notes' => 'Admin'],
            ],
            'notes' => 'Pengadaan tahap 1',
        ])->assertRedirect();

        $calculation = Calculation::query()->where('product_id', $product->id)->firstOrFail();
        $originalId = $calculation->id;

        // 3. Cek daftar Perhitungan (9 kolom wajib & simulasi PPN D07 Rp71.500)
        $indexResponse = $this->actingAs($this->admin)->get(route('calculations.index'));
        $indexResponse->assertOk();
        $indexResponse->assertSee('Kode Produk');
        $indexResponse->assertSee('Nama Produk');
        $indexResponse->assertSee('Kategori');
        $indexResponse->assertSee('Kuantitas');
        $indexResponse->assertSee('Total HPP');
        $indexResponse->assertSee('Keuntungan');
        $indexResponse->assertSee('Harga Jual Dasar');
        $indexResponse->assertSee('Estimasi PPN');
        $indexResponse->assertSee('PRD-E2E');
        $indexResponse->assertSee('Meja Siswa E2E');
        $indexResponse->assertSee('Rp600.000');
        $indexResponse->assertSee('Rp50.000');
        $indexResponse->assertSee('Rp650.000');
        $indexResponse->assertSee('Rp71.500');

        // 4. Produk yang sudah aktif tidak lagi muncul di dropdown Form Tambah
        $this->actingAs($this->admin)
            ->get(route('calculations.create'))
            ->assertOk()
            ->assertDontSee('Meja Siswa E2E');

        // 5. Duplikasi perhitungan aktif pada produk yang sama ditolak
        $this->actingAs($this->admin)
            ->from(route('calculations.create'))
            ->post(route('calculations.store'), [
                'product_id' => $product->id,
                'quantity' => 5,
                'unit_cost' => 40000,
                'profit_margin_percent' => 10,
            ])
            ->assertRedirect(route('calculations.create'))
            ->assertSessionHasErrors(['product_id']);
        $this->assertSame(1, Calculation::query()->where('product_id', $product->id)->count());

        // 6. Halaman Detail menampilkan nilai tersimpan beserta rincian simulasi PPN D07
        $this->actingAs($this->admin)
            ->get(route('calculations.show', $calculation))
            ->assertOk()
            ->assertSee('Meja Siswa E2E')
            ->assertSee('Rp500.000')
            ->assertSee('Rp600.000')
            ->assertSee('Rp650.000')
            ->assertSee('Ongkos Kirim')
            ->assertSee('Biaya Administrasi')
            ->assertSee('Rp595.833,33')
            ->assertSee('Rp71.500')
            ->assertSee('Rp721.500');

        // 7. Produk tidak bisa dihapus dari Master Produk saat masih memiliki perhitungan aktif
        $this->actingAs($this->admin)
            ->delete(route('master.products.destroy', $product))
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        // 8. Edit / Hitung Ulang memperbarui record yang SAMA tanpa membuat record baru
        $this->actingAs($this->admin)
            ->get(route('calculations.edit', $calculation))
            ->assertOk()
            ->assertSee('Meja Siswa E2E');

        $this->actingAs($this->admin)
            ->put(route('calculations.update', $calculation), [
                'quantity' => 20,
                'unit_cost' => 50000,
                'profit_margin_percent' => 15,
                'procurement_costs' => [
                    ['cost_component_id' => $shipping->id, 'amount' => 100000, 'notes' => 'Kirim 20 unit'],
                ],
                'operational_costs' => [],
                'notes' => 'Revisi pengadaan',
            ])
            ->assertRedirect(route('calculations.show', $calculation))
            ->assertSessionHas('success');

        $this->assertSame(1, Calculation::query()->count());
        $calculation->refresh();
        $this->assertSame($originalId, $calculation->id);
        $this->assertSame('1000000.00', $calculation->total_cost);
        $this->assertSame('100000.00', $calculation->procurement_cost_total);
        $this->assertSame('0.00', $calculation->operational_cost_total);
        $this->assertSame('1100000.00', $calculation->total_hpp);
        $this->assertSame('55000.00', $calculation->hpp_per_unit);
        $this->assertSame('150000.00', $calculation->profit_amount);
        $this->assertSame('1250000.00', $calculation->base_selling_price);
        $this->assertSame('62500.00', $calculation->base_selling_price_per_unit);
        $this->assertCount(1, $calculation->details);

        // Master produk tetap utuh & tidak berubah
        $product->refresh();
        $this->assertSame('Meja Siswa E2E', $product->name);

        // 9. Hapus perhitungan -> detail terhapus, master Produk tetap ada & bisa dihitung ulang
        $this->actingAs($this->admin)
            ->delete(route('calculations.destroy', $calculation))
            ->assertRedirect(route('calculations.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('calculations', ['id' => $originalId]);
        $this->assertSame(0, \App\Models\CalculationDetail::query()->count());
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        // Produk muncul kembali di Form Tambah
        $this->actingAs($this->admin)
            ->get(route('calculations.create'))
            ->assertOk()
            ->assertSee('Meja Siswa E2E');
    }

    public function test_edit_rejects_attempt_to_switch_to_another_product(): void
    {
        $productA = Product::factory()->create();
        $productB = Product::factory()->create();
        $calculation = Calculation::factory()->create(['product_id' => $productA->id]);

        $this->actingAs($this->admin)
            ->from(route('calculations.edit', $calculation))
            ->put(route('calculations.update', $calculation), [
                'product_id' => $productB->id,
                'quantity' => 10,
                'unit_cost' => 50000,
                'profit_margin_percent' => 10,
            ])
            ->assertRedirect(route('calculations.edit', $calculation))
            ->assertSessionHasErrors(['product_id']);

        $this->assertSame($productA->id, $calculation->fresh()->product_id);
    }

    public function test_calculation_index_supports_search_category_filter_sort_and_pagination(): void
    {
        $catA = Category::factory()->create(['name' => 'Perabot Kelas']);
        $catB = Category::factory()->create(['name' => 'Alat Tulis']);
        $unit = Unit::factory()->create(['name' => 'Unit', 'symbol' => 'unit']);

        for ($i = 1; $i <= 11; $i++) {
            $product = Product::factory()->create([
                'code' => sprintf('PRB-%03d', $i),
                'name' => "Perabot {$i}",
                'category_id' => $catA->id,
                'unit_id' => $unit->id,
            ]);
            Calculation::factory()->create([
                'product_id' => $product->id,
                'total_hpp' => (string) ($i * 100000),
                'base_selling_price' => (string) ($i * 110000),
            ]);
        }

        $specialProduct = Product::factory()->create([
            'code' => 'ATK-777',
            'name' => 'Spidol Whiteboard',
            'category_id' => $catB->id,
            'unit_id' => $unit->id,
        ]);
        Calculation::factory()->create([
            'product_id' => $specialProduct->id,
            'total_hpp' => '250000.00',
            'base_selling_price' => '275000.00',
        ]);

        $this->actingAs($this->admin)
            ->get(route('calculations.index'))
            ->assertOk()
            ->assertSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('calculations.index', ['category_id' => $catB->id]))
            ->assertOk()
            ->assertSee('Spidol Whiteboard')
            ->assertDontSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('calculations.index', ['q' => 'ATK-777']))
            ->assertOk()
            ->assertSee('Spidol Whiteboard');

        $this->actingAs($this->admin)
            ->get(route('calculations.index', ['sort' => 'hpp_desc']))
            ->assertOk()
            ->assertSee('Perabot 11');
    }
}
