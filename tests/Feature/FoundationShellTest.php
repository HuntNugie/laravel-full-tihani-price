<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_entry_redirects_guest_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    public function test_root_entry_redirects_authenticated_admin_to_dashboard(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get('/');

        $response->assertRedirect(route('dashboard'));
    }

    public function test_financial_workspace_shell_renders_desktop_and_mobile_navigation_without_sidebar(): void
    {
        $admin = User::factory()->create([
            'name' => 'Admin Tihani',
            'email' => 'admin@tihani.local',
        ]);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('TIHANI PRICE');
        $response->assertSee('Dashboard');
        $response->assertSee('Perhitungan');
        $response->assertSee('Master Data');
        $response->assertSee('Laporan');
        $response->assertSee('Produk');
        $response->assertSee('Kategori Produk');
        $response->assertSee('Satuan Produk');
        $response->assertSee('Komponen Biaya');
        $response->assertSee('tpMasterDataSheet');
        $response->assertSee('tp-header-desktop');
        $response->assertSee('tp-bottom-nav');
        $response->assertSee('tihani-price-logo-compact.svg');
        $response->assertDontSee('Register');
        $response->assertDontSee('Manajemen Pengguna');
        $response->assertDontSee('Pengaturan Pajak');
    }

    public function test_all_authenticated_navigation_routes_load_successfully(): void
    {
        $admin = User::factory()->create();

        foreach ([
            route('dashboard'),
            route('calculations.index'),
            route('reports.index'),
            route('master.products.index'),
            route('master.categories.index'),
            route('master.units.index'),
            route('master.cost-components.index'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
