<?php

namespace Tests\Feature\Master;

use App\Models\Calculation;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_guest_cannot_access_product_routes(): void
    {
        $product = Product::factory()->create();

        $this->get(route('master.products.index'))->assertRedirect(route('login'));
        $this->get(route('master.products.create'))->assertRedirect(route('login'));
        $this->post(route('master.products.store'), ['name' => 'Produk'])->assertRedirect(route('login'));
        $this->get(route('master.products.edit', $product))->assertRedirect(route('login'));
        $this->put(route('master.products.update', $product), ['name' => 'Produk Ubah'])->assertRedirect(route('login'));
        $this->delete(route('master.products.destroy', $product))->assertRedirect(route('login'));
    }

    public function test_product_form_shows_auto_code_preview_and_only_master_identity_fields(): void
    {
        Category::factory()->create(['name' => 'Perabot Kelas']);
        Unit::factory()->create(['name' => 'Unit', 'symbol' => 'unit']);

        $response = $this->actingAs($this->admin)->get(route('master.products.create'));

        $response->assertOk();
        $response->assertSee('PRD-0001');
        $response->assertSee('Otomatis');
        $response->assertDontSee('name="code"', false);
        $response->assertSee('name="name"', false);
        $response->assertSee('name="category_id"', false);
        $response->assertSee('name="unit_id"', false);
        $response->assertDontSee('name="quantity"', false);
        $response->assertDontSee('name="unit_cost"', false);
        $response->assertDontSee('name="total_hpp"', false);
        $response->assertDontSee('name="profit_margin_percent"', false);
    }

    public function test_product_code_is_auto_generated_sequentially_and_ignores_client_code(): void
    {
        $category = Category::factory()->create(['name' => 'Perabot Kelas']);
        $unit = Unit::factory()->create(['name' => 'Pcs', 'symbol' => 'pcs']);

        // Create #1 (even if client sends forged code, server generates PRD-0001)
        $this->actingAs($this->admin)
            ->post(route('master.products.store'), [
                'code' => 'MANUAL-HACK',
                'name' => 'Meja Siswa',
                'category_id' => $category->id,
                'unit_id' => $unit->id,
            ])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        $product1 = Product::query()->where('name', 'Meja Siswa')->firstOrFail();
        $this->assertSame('PRD-0001', $product1->code);
        $this->assertNull($product1->calculation);

        // Create #2 -> PRD-0002
        $this->actingAs($this->admin)
            ->post(route('master.products.store'), [
                'name' => 'Kursi Siswa',
                'category_id' => $category->id,
                'unit_id' => $unit->id,
            ])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        $product2 = Product::query()->where('name', 'Kursi Siswa')->firstOrFail();
        $this->assertSame('PRD-0002', $product2->code);

        // Delete PRD-0001, then Create #3 -> must generate PRD-0003 (no collision with PRD-0002)
        $product1->delete();

        $this->actingAs($this->admin)
            ->post(route('master.products.store'), [
                'name' => 'Papan Tulis',
                'category_id' => $category->id,
                'unit_id' => $unit->id,
            ])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        $product3 = Product::query()->where('name', 'Papan Tulis')->firstOrFail();
        $this->assertSame('PRD-0003', $product3->code);
    }

    public function test_product_validation_rejects_empty_fields_and_invalid_references(): void
    {
        // Empty required fields
        $this->actingAs($this->admin)
            ->from(route('master.products.create'))
            ->post(route('master.products.store'), [
                'name' => '',
                'category_id' => '',
                'unit_id' => '',
            ])
            ->assertRedirect(route('master.products.create'))
            ->assertSessionHasErrors(['name', 'category_id', 'unit_id']);

        // Non-existent master references
        $this->actingAs($this->admin)
            ->from(route('master.products.create'))
            ->post(route('master.products.store'), [
                'name' => 'Produk Invalid Ref',
                'category_id' => 999999,
                'unit_id' => 999999,
            ])
            ->assertRedirect(route('master.products.create'))
            ->assertSessionHasErrors(['category_id', 'unit_id']);
    }

    public function test_admin_can_search_filter_by_category_and_paginate_products(): void
    {
        $catFurniture = Category::factory()->create(['name' => 'Perabot Kelas']);
        $catStationery = Category::factory()->create(['name' => 'Alat Tulis']);
        $unit = Unit::factory()->create(['name' => 'Unit']);

        Product::factory()->count(11)->create([
            'category_id' => $catFurniture->id,
            'unit_id' => $unit->id,
        ]);

        Product::factory()->create([
            'code' => 'PRD-0900',
            'name' => 'Spidol Papan Tulis',
            'category_id' => $catStationery->id,
            'unit_id' => $unit->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('master.products.index'))
            ->assertOk()
            ->assertSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('master.products.index', ['category_id' => $catStationery->id]))
            ->assertOk()
            ->assertSee('Spidol Papan Tulis')
            ->assertDontSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('master.products.index', ['q' => 'PRD-0900']))
            ->assertOk()
            ->assertSee('Spidol Papan Tulis');
    }

    public function test_editing_product_keeps_auto_generated_code_and_does_not_alter_active_calculation(): void
    {
        $cat1 = Category::factory()->create(['name' => 'Kategori Lama']);
        $cat2 = Category::factory()->create(['name' => 'Kategori Baru']);
        $unit = Unit::factory()->create(['name' => 'Pcs']);

        $product = Product::factory()->create([
            'code' => 'PRD-0042',
            'name' => 'Nama Produk Lama',
            'category_id' => $cat1->id,
            'unit_id' => $unit->id,
        ]);

        $calculation = Calculation::factory()->create([
            'product_id' => $product->id,
            'total_hpp' => '600000.00',
            'base_selling_price' => '650000.00',
        ]);

        $this->actingAs($this->admin)
            ->put(route('master.products.update', $product), [
                'code' => 'SHOULD-BE-IGNORED',
                'name' => 'Nama Produk Baru',
                'category_id' => $cat2->id,
                'unit_id' => $unit->id,
            ])
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'code' => 'PRD-0042',
            'name' => 'Nama Produk Baru',
            'category_id' => $cat2->id,
        ]);

        $calculation->refresh();
        $this->assertSame('600000.00', $calculation->total_hpp);
        $this->assertSame('650000.00', $calculation->base_selling_price);
    }

    public function test_product_without_calculation_can_be_deleted_but_product_with_active_calculation_is_protected(): void
    {
        $freeProduct = Product::factory()->create(['name' => 'Produk Bebas']);

        $this->actingAs($this->admin)
            ->delete(route('master.products.destroy', $freeProduct))
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $freeProduct->id]);

        $calculatedProduct = Product::factory()->create(['name' => 'Produk Sudah Dihitung']);
        $calculation = Calculation::factory()->create(['product_id' => $calculatedProduct->id]);

        $this->actingAs($this->admin)
            ->delete(route('master.products.destroy', $calculatedProduct))
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $calculatedProduct->id]);
        $this->assertDatabaseHas('calculations', ['id' => $calculation->id]);
    }
}
