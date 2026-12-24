<?php

namespace Tests\Feature\Master;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_guest_cannot_access_category_routes(): void
    {
        $category = Category::factory()->create();

        $this->get(route('master.categories.index'))->assertRedirect(route('login'));
        $this->get(route('master.categories.create'))->assertRedirect(route('login'));
        $this->post(route('master.categories.store'), ['name' => 'Baru'])->assertRedirect(route('login'));
        $this->get(route('master.categories.edit', $category))->assertRedirect(route('login'));
        $this->put(route('master.categories.update', $category), ['name' => 'Ubah'])->assertRedirect(route('login'));
        $this->delete(route('master.categories.destroy', $category))->assertRedirect(route('login'));
    }

    public function test_admin_sees_empty_state_search_and_pagination_on_categories(): void
    {
        $this->actingAs($this->admin)
            ->get(route('master.categories.index'))
            ->assertOk()
            ->assertSee('Belum ada kategori produk');

        Category::factory()->count(12)->create();
        Category::factory()->create(['name' => 'Perabot Kelas Khusus']);

        $this->actingAs($this->admin)
            ->get(route('master.categories.index'))
            ->assertOk()
            ->assertSee('page=2');

        $this->actingAs($this->admin)
            ->get(route('master.categories.index', ['q' => 'Khusus']))
            ->assertOk()
            ->assertSee('Perabot Kelas Khusus');
    }

    public function test_admin_can_create_edit_and_delete_unreferenced_category(): void
    {
        $this->actingAs($this->admin)
            ->post(route('master.categories.store'), [
                'name' => 'Alat Tulis Kantor',
                'description' => 'Perlengkapan tulis sekolah.',
            ])
            ->assertRedirect(route('master.categories.index'))
            ->assertSessionHas('success');

        $category = Category::query()->where('name', 'Alat Tulis Kantor')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('master.categories.update', $category), [
                'name' => 'Alat Tulis Kantor',
                'description' => 'Keterangan diperbarui.',
            ])
            ->assertRedirect(route('master.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Alat Tulis Kantor',
            'description' => 'Keterangan diperbarui.',
        ]);

        $this->actingAs($this->admin)
            ->delete(route('master.categories.destroy', $category))
            ->assertRedirect(route('master.categories.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_validation_rejects_empty_and_duplicate_names(): void
    {
        Category::factory()->create(['name' => 'Elektronik']);

        $this->actingAs($this->admin)
            ->from(route('master.categories.create'))
            ->post(route('master.categories.store'), ['name' => ''])
            ->assertRedirect(route('master.categories.create'))
            ->assertSessionHasErrors(['name']);

        $this->actingAs($this->admin)
            ->from(route('master.categories.create'))
            ->post(route('master.categories.store'), ['name' => 'Elektronik'])
            ->assertRedirect(route('master.categories.create'))
            ->assertSessionHasErrors(['name']);
    }

    public function test_category_used_by_product_cannot_be_deleted(): void
    {
        $category = Category::factory()->create(['name' => 'Perabot Kelas']);
        $product = Product::factory()->create(['category_id' => $category->id]);

        $this->actingAs($this->admin)
            ->delete(route('master.categories.destroy', $category))
            ->assertRedirect(route('master.categories.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
