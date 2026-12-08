<?php

namespace Tests\Feature\Roles;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DashboardRoutePermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_every_dashboard_route_declares_a_gate(): void
    {
        $routes = collect(Route::getRoutes())->filter(function ($route) {
            $uri = $route->uri();

            return str_starts_with($uri, 'dashboard')
                || str_starts_with($uri, 'settings/vendor-onboarding');
        });
        $this->assertNotEmpty($routes);
        foreach ($routes as $route) {
            $middleware = $route->gatherMiddleware();
            $gated = collect($middleware)->contains(
                fn ($name) => str_starts_with((string) $name, 'permission:') || $name === 'super-admin'
            );
            $this->assertTrue($gated, implode('|', $route->methods()).' '.$route->uri());
        }
    }

    public function test_admin_can_view_orders(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/dashboard/orders')->assertOk();
    }
}
