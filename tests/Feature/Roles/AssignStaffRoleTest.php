<?php

namespace Tests\Feature\Roles;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AssignStaffRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        $this->withoutMiddleware(ValidateCsrfToken::class);

        Role::query()->create([
            'name' => 'Finance',
            'slug' => 'finance',
        ]);
        Role::forgetCaches('finance');
    }

    public function test_super_admin_can_assign_finance_role_to_a_customer(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($superAdmin)
            ->put("/dashboard/users/{$customer->id}", $this->payload($customer, [
                'role' => 'finance',
            ]))
            ->assertRedirect("/dashboard/users/{$customer->id}");

        $this->assertSame('finance', $customer->fresh()->role);
    }

    public function test_super_admin_cannot_change_the_only_super_admin(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->put("/dashboard/users/{$superAdmin->id}", $this->payload($superAdmin, [
                'role' => 'admin',
            ]))
            ->assertSessionHas('error', 'You cannot remove the last super admin.');

        $this->assertSame('super_admin', $superAdmin->fresh()->role);
    }

    public function test_admin_can_update_customer_name_but_not_assign_staff_roles(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Old Name',
        ]);

        $this->actingAs($admin)
            ->put("/dashboard/users/{$customer->id}", $this->payload($customer, [
                'name' => 'New Name',
            ]))
            ->assertRedirect("/dashboard/users/{$customer->id}");

        $customer->refresh();
        $this->assertSame('New Name', $customer->name);
        $this->assertSame('customer', $customer->role);

        $this->actingAs($admin)
            ->put("/dashboard/users/{$customer->id}", $this->payload($customer, [
                'role' => 'finance',
            ]))
            ->assertSessionHasErrors('role');

        $this->assertSame('customer', $customer->fresh()->role);

        $this->actingAs($admin)
            ->put("/dashboard/users/{$customer->id}", $this->payload($customer, [
                'role' => 'admin',
            ]))
            ->assertSessionHasErrors('role');

        $this->assertSame('customer', $customer->fresh()->role);
    }

    public function test_admin_cannot_change_finance_user_role_to_customer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($admin)
            ->put("/dashboard/users/{$finance->id}", $this->payload($finance, [
                'role' => 'customer',
            ]))
            ->assertSessionHasErrors('role');

        $this->assertSame('finance', $finance->fresh()->role);
    }

    public function test_super_admin_cannot_demote_themselves(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($superAdmin)
            ->put("/dashboard/users/{$superAdmin->id}", $this->payload($superAdmin, [
                'role' => 'admin',
            ]))
            ->assertSessionHas('error', 'You cannot demote yourself from super admin.');

        $this->assertSame('super_admin', $superAdmin->fresh()->role);
    }

    public function test_super_admin_can_demote_another_super_admin_when_one_remains(): void
    {
        $actor = User::factory()->create(['role' => 'super_admin']);
        $other = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($actor)
            ->put("/dashboard/users/{$other->id}", $this->payload($other, [
                'role' => 'admin',
            ]))
            ->assertRedirect("/dashboard/users/{$other->id}");

        $this->assertSame('admin', $other->fresh()->role);
        $this->assertSame('super_admin', $actor->fresh()->role);
    }

    public function test_edit_page_hides_other_staff_slugs_from_non_super_admins(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $finance = User::factory()->create(['role' => 'finance']);

        $this->actingAs($admin)
            ->get("/dashboard/users/{$customer->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('users/edit')
                ->where('roles', function ($roles) {
                    $roles = $this->roleList($roles);

                    return $roles === ['customer', 'vendor'];
                }));

        $this->actingAs($admin)
            ->get("/dashboard/users/{$finance->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('users/edit')
                ->where('roles', function ($roles) {
                    $roles = $this->roleList($roles);

                    return $roles === ['finance'];
                }));
    }

    public function test_edit_page_lists_staff_slugs_for_super_admin(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($superAdmin)
            ->get("/dashboard/users/{$customer->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('users/edit')
                ->where('roles', function ($roles) {
                    $roles = $this->roleList($roles);

                    foreach (['customer', 'vendor', 'influencer', 'field_agent', 'employee', 'admin', 'super_admin', 'finance'] as $role) {
                        if (! in_array($role, $roles, true)) {
                            return false;
                        }
                    }

                    return true;
                }));
    }

    public function test_staff_filter_lists_every_staff_slug(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'finance']);
        User::factory()->count(2)->create(['role' => 'customer']);

        $this->actingAs($superAdmin)
            ->get('/dashboard/users?role=staff')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('users/index')
                ->where('activeRole', 'staff')
                ->has('users.data', 3));
    }

    public function test_super_admin_can_filter_by_a_custom_staff_slug(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        User::factory()->create(['role' => 'finance']);
        User::factory()->create(['role' => 'customer']);

        $this->actingAs($superAdmin)
            ->get('/dashboard/users?role=finance')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('users/index')
                ->where('activeRole', 'finance')
                ->has('users.data', 1)
                ->where('users.data.0.role', 'finance'));
    }

    public function test_staff_token_inside_a_comma_list_is_not_every_staff_slug(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        User::factory()->create(['role' => 'finance']);
        User::factory()->count(2)->create(['role' => 'customer']);

        $this->actingAs($superAdmin)
            ->get('/dashboard/users?role=customer,staff')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('users/index')
                ->has('users.data', 2));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
        ], $overrides);
    }

    /**
     * @return list<string>
     */
    private function roleList(mixed $roles): array
    {
        if ($roles instanceof Collection) {
            return $roles->values()->all();
        }

        return array_values((array) $roles);
    }
}
