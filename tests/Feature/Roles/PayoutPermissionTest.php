<?php

namespace Tests\Feature\Roles;

use App\Models\PayoutRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PayoutPermissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_finance_with_view_can_list_payout_requests_but_not_approve(): void
    {
        $finance = $this->financeUser(['payouts.view']);
        $payout = PayoutRequest::factory()->pending()->create();

        $index = $this->actingAs($finance)->getJson('/api/v1/admin/payout-requests');

        $this->assertNotSame(403, $index->status());

        $this->actingAs($finance)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/approve")
            ->assertForbidden();
    }

    public function test_finance_with_manage_can_approve_pending_payout(): void
    {
        $finance = $this->financeUser(['payouts.view', 'payouts.manage']);
        $payout = PayoutRequest::factory()->pending()->create();

        $response = $this->actingAs($finance)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/approve");

        $this->assertNotSame(403, $response->status());
    }

    public function test_finance_cannot_list_admin_categories(): void
    {
        $finance = $this->financeUser(['payouts.view']);

        $this->actingAs($finance)
            ->getJson('/api/v1/admin/categories')
            ->assertForbidden();
    }

    public function test_super_admin_can_approve_payout(): void
    {
        $super = User::factory()->create(['role' => 'super_admin']);
        $payout = PayoutRequest::factory()->pending()->create();

        $response = $this->actingAs($super)
            ->postJson("/api/v1/admin/payouts/{$payout->id}/approve");

        $this->assertNotSame(403, $response->status());
    }

    /**
     * @param  list<string>  $keys
     */
    private function financeUser(array $keys): User
    {
        $role = Role::query()->create([
            'name' => 'Finance',
            'slug' => 'finance',
            'is_system' => false,
        ]);

        $role->permissions()->sync(
            Permission::query()->whereIn('key', $keys)->pluck('id')->all()
        );

        Role::forgetCaches('finance');
        Cache::flush();

        return User::factory()->create(['role' => 'finance']);
    }
}
