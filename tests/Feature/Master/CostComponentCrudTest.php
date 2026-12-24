<?php

namespace Tests\Feature\Master;

use App\Models\Calculation;
use App\Models\CalculationDetail;
use App\Models\CostComponent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CostComponentCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_guest_cannot_access_cost_component_routes(): void
    {
        $component = CostComponent::factory()->create();

        $this->get(route('master.cost-components.index'))->assertRedirect(route('login'));
        $this->get(route('master.cost-components.create'))->assertRedirect(route('login'));
        $this->post(route('master.cost-components.store'), [
            'name' => 'Ongkir',
            'type' => CostComponent::TYPE_PROCUREMENT,
        ])->assertRedirect(route('login'));
        $this->get(route('master.cost-components.edit', $component))->assertRedirect(route('login'));
        $this->put(route('master.cost-components.update', $component), [
            'name' => 'Ongkir 2',
            'type' => CostComponent::TYPE_PROCUREMENT,
        ])->assertRedirect(route('login'));
        $this->delete(route('master.cost-components.destroy', $component))->assertRedirect(route('login'));
    }

    public function test_admin_sees_empty_state_search_type_filter_and_pagination(): void
    {
        $this->actingAs($this->admin)
            ->get(route('master.cost-components.index'))
            ->assertOk()
            ->assertSee('Belum ada komponen biaya');

        CostComponent::factory()->procurement()->count(11)->create();
        CostComponent::factory()->operational()->create(['name' => 'Biaya Administrasi Sekolah']);

        $this->actingAs($this->admin)
            ->get(route('master.cost-components.index'))
            ->assertOk()
            ->assertSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('master.cost-components.index', ['type' => CostComponent::TYPE_OPERATIONAL]))
            ->assertOk()
            ->assertSee('Biaya Administrasi Sekolah')
            ->assertDontSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('master.cost-components.index', ['q' => 'Administrasi']))
            ->assertOk()
            ->assertSee('Biaya Administrasi Sekolah');
    }

    public function test_cost_component_form_does_not_store_nominal_cost_values(): void
    {
        $response = $this->actingAs($this->admin)->get(route('master.cost-components.create'));

        $response->assertOk();
        $response->assertSee('Biaya Pengadaan');
        $response->assertSee('Biaya Operasional');
        $response->assertDontSee('name="amount"', false);
        $response->assertDontSee('name="nominal"', false);
    }

    public function test_admin_can_create_edit_and_delete_unreferenced_cost_component(): void
    {
        $this->actingAs($this->admin)
            ->post(route('master.cost-components.store'), [
                'name' => 'Ongkos Kirim',
                'type' => CostComponent::TYPE_PROCUREMENT,
                'description' => 'Biaya pengiriman ke sekolah.',
            ])
            ->assertRedirect(route('master.cost-components.index'))
            ->assertSessionHas('success');

        $component = CostComponent::query()->where('name', 'Ongkos Kirim')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('master.cost-components.update', $component), [
                'name' => 'Transportasi Operasional',
                'type' => CostComponent::TYPE_OPERATIONAL,
                'description' => 'Biaya operasional kendaraan.',
            ])
            ->assertRedirect(route('master.cost-components.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('cost_components', [
            'id' => $component->id,
            'name' => 'Transportasi Operasional',
            'type' => CostComponent::TYPE_OPERATIONAL,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('master.cost-components.destroy', $component))
            ->assertRedirect(route('master.cost-components.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('cost_components', ['id' => $component->id]);
    }

    public function test_cost_component_validation_rejects_invalid_type_and_duplicates(): void
    {
        CostComponent::factory()->procurement()->create(['name' => 'Packing']);

        $this->actingAs($this->admin)
            ->from(route('master.cost-components.create'))
            ->post(route('master.cost-components.store'), [
                'name' => 'Biaya Tak Valid',
                'type' => 'marketing_unknown',
            ])
            ->assertRedirect(route('master.cost-components.create'))
            ->assertSessionHasErrors(['type']);

        $this->actingAs($this->admin)
            ->from(route('master.cost-components.create'))
            ->post(route('master.cost-components.store'), [
                'name' => 'Packing',
                'type' => CostComponent::TYPE_PROCUREMENT,
            ])
            ->assertRedirect(route('master.cost-components.create'))
            ->assertSessionHasErrors(['name']);
    }

    public function test_cost_component_referenced_by_calculation_detail_cannot_be_deleted(): void
    {
        $component = CostComponent::factory()->procurement()->create(['name' => 'Parkir']);
        $calculation = Calculation::factory()->create();
        $detail = CalculationDetail::factory()->create([
            'calculation_id' => $calculation->id,
            'cost_component_id' => $component->id,
        ]);

        $this->actingAs($this->admin)
            ->delete(route('master.cost-components.destroy', $component))
            ->assertRedirect(route('master.cost-components.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('cost_components', ['id' => $component->id]);
        $this->assertDatabaseHas('calculation_details', ['id' => $detail->id]);
    }
}
