<?php

namespace Tests\Feature\Roles;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seed_matches_today_and_super_admin_bypasses(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $super = User::factory()->create(['role' => 'super_admin']);

        $this->assertTrue($admin->hasPermission('orders.view'));
        $this->assertTrue($admin->hasPermission('orders.manage'));
        $this->assertFalse($admin->hasPermission('treasury.view'));
        $this->assertFalse($admin->hasPermission('audit_log.view'));
        $this->assertFalse($admin->hasPermission('vendor_onboarding_settings.view'));
        $this->assertTrue($super->hasPermission('treasury.manage'));
        $this->assertTrue($admin->hasStaffRole());
        $this->assertFalse(User::factory()->create(['role' => 'vendor'])->hasStaffRole());
    }
}
