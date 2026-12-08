<?php

namespace Tests\Feature\Roles;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RoleCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->superAdmin = User::factory()->create(['role' => 'super_admin']);
    }

    public function test_store_creates_finance_role_with_view_permission_only(): void
    {
        $response = $this->actingAs($this->superAdmin)->post('/dashboard/roles', [
            'name' => 'Finance',
            'description' => 'Pays vendors',
            'permissions' => ['payouts.view'],
        ]);

        $role = Role::query()->where('slug', 'finance')->first();

        $this->assertNotNull($role);
        $response->assertRedirect(route('roles.edit', $role));
        $this->assertSame('Finance', $role->name);
        $this->assertSame('Pays vendors', $role->description);
        $this->assertFalse($role->is_system);

        $keys = $role->permissions()->pluck('key')->all();
        $this->assertContains('payouts.view', $keys);
        $this->assertNotContains('payouts.manage', $keys);
        $this->assertCount(1, $keys);
    }

    public function test_store_manage_permission_also_stores_view(): void
    {
        $this->actingAs($this->superAdmin)->post('/dashboard/roles', [
            'name' => 'Finance',
            'description' => 'Pays vendors',
            'permissions' => ['payouts.manage'],
        ])->assertRedirect();

        $role = Role::query()->where('slug', 'finance')->firstOrFail();
        $keys = $role->permissions()->pluck('key')->all();

        $this->assertContains('payouts.manage', $keys);
        $this->assertContains('payouts.view', $keys);
        $this->assertCount(2, $keys);
    }

    public function test_store_rejects_reserved_customer_slug(): void
    {
        $this->actingAs($this->superAdmin)->post('/dashboard/roles', [
            'name' => 'Customer',
            'description' => 'Reserved',
            'permissions' => ['payouts.view'],
        ])->assertSessionHasErrors('name');

        $this->assertDatabaseMissing('roles', ['slug' => 'customer']);
        $this->assertDatabaseMissing('roles', ['name' => 'Customer']);
    }

    public function test_update_renames_role_without_changing_slug(): void
    {
        $role = Role::query()->create([
            'name' => 'Finance',
            'slug' => 'finance',
            'description' => 'Pays vendors',
            'is_system' => false,
        ]);

        $this->actingAs($this->superAdmin)->put("/dashboard/roles/{$role->id}", [
            'name' => 'Finance team',
            'description' => 'Pays vendors',
            'permissions' => ['payouts.view'],
        ])->assertRedirect();

        $role->refresh();

        $this->assertSame('Finance team', $role->name);
        $this->assertSame('finance', $role->slug);
    }

    public function test_delete_super_admin_role_is_forbidden(): void
    {
        $role = Role::query()->where('slug', 'super_admin')->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->delete("/dashboard/roles/{$role->id}")
            ->assertForbidden();

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'slug' => 'super_admin',
        ]);
    }

    public function test_delete_role_assigned_to_a_user_is_rejected(): void
    {
        $role = Role::query()->create([
            'name' => 'Finance',
            'slug' => 'finance',
            'is_system' => false,
        ]);
        Role::forgetCaches($role->slug);

        User::factory()->create(['role' => 'finance']);

        $this->actingAs($this->superAdmin)
            ->from('/dashboard/roles')
            ->delete("/dashboard/roles/{$role->id}")
            ->assertRedirect('/dashboard/roles')
            ->assertSessionHas('error', 'This role is still assigned to users.');

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'slug' => 'finance',
        ]);
    }

    public function test_admin_cannot_view_roles_index(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/dashboard/roles')->assertForbidden();
    }

    public function test_update_system_role_is_forbidden(): void
    {
        $role = Role::query()->where('slug', 'super_admin')->firstOrFail();

        $this->actingAs($this->superAdmin)->put("/dashboard/roles/{$role->id}", [
            'name' => 'Not Super',
            'description' => 'Nope',
            'permissions' => ['orders.view'],
        ])->assertForbidden();

        $this->assertSame('Super Admin', $role->fresh()->name);
    }

    public function test_update_forgets_permission_cache(): void
    {
        $role = Role::query()->create([
            'name' => 'Finance',
            'slug' => 'finance',
            'is_system' => false,
        ]);
        $role->permissions()->sync(
            Permission::query()->where('key', 'payouts.view')->pluck('id')->all()
        );
        Role::forgetCaches($role->slug);

        $user = User::factory()->create(['role' => 'finance']);

        $this->assertFalse($user->hasPermission('orders.view'));

        $this->actingAs($this->superAdmin)->put("/dashboard/roles/{$role->id}", [
            'name' => 'Finance',
            'description' => 'Pays vendors',
            'permissions' => ['payouts.view', 'orders.view'],
        ])->assertRedirect();

        $this->assertTrue($user->hasPermission('orders.view'));
        $this->assertTrue(
            $role->permissions()->where('key', 'orders.view')->exists()
        );
    }
}
