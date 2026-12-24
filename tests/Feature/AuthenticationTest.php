<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_be_provisioned_via_artisan_command_with_email_and_hashed_password(): void
    {
        $rawPassword = 'TihaniSecurePassword#2026';

        $this->artisan('tihani:create-admin', [
            '--name' => 'Admin Tihani',
            '--email' => 'admin@tihani.local',
            '--password' => $rawPassword,
        ])->assertSuccessful();

        $admin = User::query()->where('email', 'admin@tihani.local')->first();

        $this->assertNotNull($admin);
        $this->assertNotSame($rawPassword, $admin->password);
        $this->assertTrue(Hash::check($rawPassword, $admin->password));

        // Duplicate email must fail
        $this->artisan('tihani:create-admin', [
            '--name' => 'Admin Duplikat',
            '--email' => 'admin@tihani.local',
            '--password' => $rawPassword,
        ])->assertFailed();

        // Invalid email format must fail
        $this->artisan('tihani:create-admin', [
            '--name' => 'Admin Invalid',
            '--email' => 'bukan-email',
            '--password' => $rawPassword,
        ])->assertFailed();
    }

    public function test_login_page_renders_official_branding_email_field_and_no_registration_link(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('tihani-price-logo.svg');
        $response->assertSee('Selamat Datang');
        $response->assertSee('Email');
        $response->assertSee('type="email"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('Kata Sandi');
        $response->assertSee('Masuk');
        $response->assertSee('data-password-toggle');
        $response->assertSee('tp-mesh-stage');
        $response->assertSee('data-login-grain');
        $response->assertSee('data-motion-toggle');
        $response->assertDontSee('name="username"', false);
        $response->assertDontSee('Register');
        $response->assertDontSee('Daftar Akun');
    }

    public function test_admin_can_login_with_valid_email_and_password_and_session_regenerates(): void
    {
        $password = 'StrongAdminPass#99';
        $admin = User::factory()->create([
            'email' => 'admin@tihani.local',
            'password' => $password,
        ]);

        $this->get(route('login'));
        $previousSessionId = session()->getId();

        $response = $this->post(route('login.store'), [
            'email' => 'ADMIN@tihani.local',
            'password' => $password,
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertNotSame($previousSessionId, session()->getId());
    }

    public function test_authenticated_admin_is_redirected_away_from_guest_login_route(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get(route('login'));

        $response->assertRedirect(route('dashboard'));
    }

    public function test_login_rejects_invalid_credentials_invalid_email_and_empty_inputs(): void
    {
        User::factory()->create([
            'email' => 'admin@tihani.local',
            'password' => 'CorrectPass#2026',
        ]);

        $emptyResponse = $this->from(route('login'))->post(route('login.store'), [
            'email' => '',
            'password' => '',
        ]);

        $emptyResponse->assertRedirect(route('login'));
        $emptyResponse->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();

        $invalidEmailResponse = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'tidak-valid',
            'password' => 'CorrectPass#2026',
        ]);

        $invalidEmailResponse->assertRedirect(route('login'));
        $invalidEmailResponse->assertSessionHasErrors(['email']);
        $this->assertGuest();

        $wrongResponse = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'admin@tihani.local',
            'password' => 'WrongPassword123',
        ]);

        $wrongResponse->assertRedirect(route('login'));
        $wrongResponse->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_login_rate_limiting_blocks_excessive_failed_attempts(): void
    {
        $password = 'CorrectPass#2026';
        User::factory()->create([
            'email' => 'limit@tihani.local',
            'password' => $password,
        ]);

        RateLimiter::clear('limit@tihani.local|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => 'limit@tihani.local',
                'password' => 'invalid-password',
            ])->assertRedirect(route('login'));
        }

        // Even with the right password, 6th attempt must be throttled
        $throttled = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'limit@tihani.local',
            'password' => $password,
        ]);

        $throttled->assertRedirect(route('login'));
        $throttled->assertSessionHasErrors(['email']);
        $this->assertGuest();

        RateLimiter::clear('limit@tihani.local|127.0.0.1');
    }

    public function test_admin_can_logout_and_session_is_invalidated(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->get(route('dashboard'));
        $sessionIdBeforeLogout = session()->getId();

        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($sessionIdBeforeLogout, session()->getId());
    }

    public function test_internal_routes_reject_unauthenticated_guests(): void
    {
        $protectedRoutes = [
            route('dashboard'),
            route('calculations.index'),
            route('reports.index'),
            route('master.products.index'),
            route('master.categories.index'),
            route('master.units.index'),
            route('master.cost-components.index'),
        ];

        foreach ($protectedRoutes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_csrf_protection_is_active_on_login_and_logout(): void
    {
        $router = app('router');
        $webMiddleware = app(\Illuminate\Contracts\Http\Kernel::class)->getMiddlewareGroups()['web'] ?? [];

        $this->assertContains(ValidateCsrfToken::class, $webMiddleware);
        $this->assertContains('web', $router->getRoutes()->getByName('login.store')->gatherMiddleware());
        $this->assertContains('web', $router->getRoutes()->getByName('logout')->gatherMiddleware());

        // Login form renders hidden CSRF token
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        // Logout form in authenticated shell renders hidden CSRF token
        $admin = User::factory()->create();
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('name="_token"', false);

        // Verify ValidateCsrfToken rejects missing/mismatched token and accepts matching token
        $middleware = app(ValidateCsrfToken::class);
        $session = app('session.store');
        $session->start();

        $invalidRequest = \Illuminate\Http\Request::create(route('login.store'), 'POST');
        $invalidRequest->setLaravelSession($session);

        $validRequest = \Illuminate\Http\Request::create(route('login.store'), 'POST', [
            '_token' => $session->token(),
        ]);
        $validRequest->setLaravelSession($session);

        $tokensMatch = new \ReflectionMethod($middleware, 'tokensMatch');
        $this->assertFalse($tokensMatch->invoke($middleware, $invalidRequest));
        $this->assertTrue($tokensMatch->invoke($middleware, $validRequest));
    }

    public function test_register_staff_and_user_management_routes_do_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get('/users')->assertNotFound();
        $this->get('/staff')->assertNotFound();
        $this->get('/settings')->assertNotFound();
    }
}
