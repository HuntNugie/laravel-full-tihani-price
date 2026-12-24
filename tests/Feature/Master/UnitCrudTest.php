<?php

namespace Tests\Feature\Master;

use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_guest_cannot_access_unit_routes(): void
    {
        $unit = Unit::factory()->create();

        $this->get(route('master.units.index'))->assertRedirect(route('login'));
        $this->get(route('master.units.create'))->assertRedirect(route('login'));
        $this->post(route('master.units.store'), ['name' => 'Box'])->assertRedirect(route('login'));
        $this->get(route('master.units.edit', $unit))->assertRedirect(route('login'));
        $this->put(route('master.units.update', $unit), ['name' => 'Rim'])->assertRedirect(route('login'));
        $this->delete(route('master.units.destroy', $unit))->assertRedirect(route('login'));
    }

    public function test_admin_sees_empty_state_search_and_pagination_on_units(): void
    {
        $this->actingAs($this->admin)
            ->get(route('master.units.index'))
            ->assertOk()
            ->assertSee('Belum ada satuan produk');

        Unit::factory()->count(12)->create();
        Unit::factory()->create(['name' => 'Rim Kertas', 'symbol' => 'rm']);

        $this->actingAs($this->admin)
            ->get(route('master.units.index'))
            ->assertOk()
            ->assertSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('master.units.index', ['q' => 'rm']))
            ->assertOk()
            ->assertSee('Rim Kertas');
    }

    public function test_admin_can_create_edit_and_delete_unreferenced_unit(): void
    {
        $this->actingAs($this->admin)
            ->post(route('master.units.store'), [
                'name' => 'Pack',
                'symbol' => 'pck',
            ])
            ->assertRedirect(route('master.units.index'))
            ->assertSessionHas('success');

        $unit = Unit::query()->where('name', 'Pack')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('master.units.update', $unit), [
                'name' => 'Pack',
                'symbol' => 'pack',
            ])
            ->assertRedirect(route('master.units.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('units', [
            'id' => $unit->id,
            'name' => 'Pack',
            'symbol' => 'pack',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('master.units.destroy', $unit))
            ->assertRedirect(route('master.units.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('units', ['id' => $unit->id]);
    }

    public function test_unit_validation_rejects_empty_and_duplicate_names(): void
    {
        Unit::factory()->create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->actingAs($this->admin)
            ->from(route('master.units.create'))
            ->post(route('master.units.store'), ['name' => ''])
            ->assertRedirect(route('master.units.create'))
            ->assertSessionHasErrors(['name']);

        $this->actingAs($this->admin)
            ->from(route('master.units.create'))
            ->post(route('master.units.store'), ['name' => 'Pcs'])
            ->assertRedirect(route('master.units.create'))
            ->assertSessionHasErrors(['name']);
    }

    public function test_unit_used_by_product_cannot_be_deleted(): void
    {
        $unit = Unit::factory()->create(['name' => 'Set', 'symbol' => 'set']);
        $product = Product::factory()->create(['unit_id' => $unit->id]);

        $this->actingAs($this->admin)
            ->delete(route('master.units.destroy', $unit))
            ->assertRedirect(route('master.units.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('units', ['id' => $unit->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
