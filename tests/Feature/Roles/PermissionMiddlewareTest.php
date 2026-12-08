<?php

namespace Tests\Feature\Roles;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        Route::middleware('permission:orders.view')->get('/_test/orders', fn () => 'ok');
        Route::middleware('super-admin')->get('/_test/super', fn () => 'ok');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/_test/orders')->assertRedirect(route('login'));
    }

    public function test_admin_with_seeded_orders_view_is_allowed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/_test/orders')->assertOk();
    }

    public function test_staff_role_without_permissions_is_forbidden(): void
    {
        Role::create([
            'name' => 'Clerk',
            'slug' => 'clerk',
            'is_system' => false,
        ]);
        Role::forgetCaches();

        $clerk = User::factory()->create(['role' => 'clerk']);

        $this->actingAs($clerk)->get('/_test/orders')->assertForbidden();
    }

    public function test_admin_cannot_access_super_admin_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/_test/super')->assertForbidden();
    }

    public function test_super_admin_can_access_super_admin_route(): void
    {
        $super = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($super)->get('/_test/super')->assertOk();
    }
}
