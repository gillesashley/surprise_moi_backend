<?php

namespace App\Support;

class PermissionCatalog
{
    public const ADMIN_EXCLUDED = [
        'treasury.view',
        'treasury.manage',
        'audit_log.view',
        'vendor_onboarding_settings.view',
        'vendor_onboarding_settings.manage',
    ];

    public const RESERVED_SLUGS = [
        'customer',
        'vendor',
        'influencer',
        'field_agent',
        'employee',
    ];

    /**
     * @return list<array{key: string, group: string, label: string, kind: string, sort: int}>
     */
    public static function definitions(): array
    {
        $rows = [
            ['dashboard.view', 'General', 'Dashboard', 'view'],
            ['notifications.view', 'General', 'Notifications', 'view'],
            ['users.view', 'People', 'Users', 'view'],
            ['users.manage', 'People', 'Users', 'manage'],
            ['vendor_applications.view', 'People', 'Vendor applications', 'view'],
            ['vendor_applications.manage', 'People', 'Vendor applications', 'manage'],
            ['field_agent_applications.view', 'People', 'Field agent applications', 'view'],
            ['field_agent_applications.manage', 'People', 'Field agent applications', 'manage'],
            ['vendor_visits.view', 'People', 'Vendor visits', 'view'],
            ['orders.view', 'Commerce', 'Orders', 'view'],
            ['orders.manage', 'Commerce', 'Orders', 'manage'],
            ['commission.view', 'Finance', 'Commission statistics', 'view'],
            ['payouts.view', 'Finance', 'Vendor payouts', 'view'],
            ['payouts.manage', 'Finance', 'Vendor payouts', 'manage'],
            ['transactions.view', 'Finance', 'Transactions', 'view'],
            ['payments.view', 'Finance', 'Payments', 'view'],
            ['payments.manage', 'Finance', 'Payments', 'manage'],
            ['vendor_onboarding_stats.view', 'Finance', 'Vendor onboarding stats', 'view'],
            ['advertisements.view', 'Marketing', 'Advertisements', 'view'],
            ['advertisements.manage', 'Marketing', 'Advertisements', 'manage'],
            ['targets.view', 'Marketing', 'Targets', 'view'],
            ['targets.manage', 'Marketing', 'Targets', 'manage'],
            ['referral_codes.view', 'Marketing', 'Referral codes', 'view'],
            ['referral_codes.manage', 'Marketing', 'Referral codes', 'manage'],
            ['referral_milestones.view', 'Marketing', 'Milestone rewards', 'view'],
            ['referral_milestones.manage', 'Marketing', 'Milestone rewards', 'manage'],
            ['coupons.view', 'Marketing', 'Coupons', 'view'],
            ['coupons.manage', 'Marketing', 'Coupons', 'manage'],
            ['reports.view', 'Support', 'Reports', 'view'],
            ['reports.manage', 'Support', 'Reports', 'manage'],
            ['support.view', 'Support', 'Customer support', 'view'],
            ['support.manage', 'Support', 'Customer support', 'manage'],
            ['content.view', 'Content', 'Content management', 'view'],
            ['content.manage', 'Content', 'Content management', 'manage'],
            ['treasury.view', 'System', 'Treasury', 'view'],
            ['treasury.manage', 'System', 'Treasury', 'manage'],
            ['audit_log.view', 'System', 'Audit log', 'view'],
            ['vendor_onboarding_settings.view', 'System', 'Vendor onboarding settings', 'view'],
            ['vendor_onboarding_settings.manage', 'System', 'Vendor onboarding settings', 'manage'],
        ];

        $definitions = [];

        foreach ($rows as $index => $row) {
            $definitions[] = [
                'key' => $row[0],
                'group' => $row[1],
                'label' => $row[2],
                'kind' => $row[3],
                'sort' => ($index + 1) * 10,
            ];
        }

        return $definitions;
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_column(self::definitions(), 'key');
    }

    public static function viewKeyFor(string $manageKey): ?string
    {
        if (! str_ends_with($manageKey, '.manage')) {
            return null;
        }

        $viewKey = substr($manageKey, 0, -strlen('.manage')).'.view';

        return in_array($viewKey, self::keys(), true) ? $viewKey : null;
    }
}
