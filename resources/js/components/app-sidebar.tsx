import { index as contentManagementIndex } from '@/actions/App/Http/Controllers/ContentManagementController';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as usersIndex } from '@/routes/users';
import { index as vendorApplicationsIndex } from '@/routes/vendor-applications';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import Box from '@mui/material/Box';
import Typography from '@mui/material/Typography';
import {
    AlertTriangle,
    BarChart3,
    Bell,
    CheckCircle,
    Code,
    CreditCard,
    DollarSign,
    Footprints,
    Gift,
    Headphones,
    Landmark,
    LayoutGrid,
    List,
    Megaphone,
    MonitorPlay,
    Receipt,
    Settings2,
    ShieldCheck,
    ShoppingBag,
    ShoppingCart,
    Star,
    Store,
    Target,
    Ticket,
    UserCheck,
    Users,
    Wallet,
} from 'lucide-react';
import AppLogoIcon from './app-logo-icon';

const getNavItemsForRole = (
    role: string,
    isLead: boolean,
    isMember: boolean,
    permissions: string[],
    isSuperAdmin: boolean,
): NavItem[] => {
    const allowed = (key: string): boolean => permissions.includes(key);

    // Influencer - referrals, earnings, payouts
    if (role === 'influencer') {
        return [
            {
                title: 'Dashboard',
                href: '/influencer/dashboard',
                icon: LayoutGrid,
            },
            {
                title: 'Performance',
                icon: DollarSign,
                items: [
                    {
                        title: 'My Referrals',
                        href: '/influencer/referrals',
                        icon: UserCheck,
                    },
                    {
                        title: 'My Earnings',
                        href: '/influencer/earnings',
                        icon: Wallet,
                    },
                    {
                        title: 'Payouts',
                        href: '/influencer/payouts',
                        icon: CheckCircle,
                    },
                ],
            },
        ];
    }

    // Field Agent - targets, earnings, payouts, onboarding
    if (role === 'field_agent') {
        const items: NavItem[] = [
            {
                title: 'Dashboard',
                href: '/field-agent/dashboard',
                icon: LayoutGrid,
            },
            {
                title: 'Vendor Onboarding',
                href: '/field-agent/visits',
                icon: UserCheck,
            },
        ];

        if (!isMember) {
            items.push({
                title: 'Work & Earnings',
                icon: DollarSign,
                items: [
                    { title: 'My Targets', href: '/field-agent/targets', icon: Target },
                    { title: 'My Earnings', href: '/field-agent/earnings', icon: Wallet },
                    { title: 'Payouts', href: '/field-agent/payouts', icon: CheckCircle },
                ],
            });
            items.push({
                title: 'My Verification',
                href: '/field-agent/verification',
                icon: ShieldCheck,
            });
        }

        if (isLead) {
            items.push({ title: 'My Team', href: '/field-agent/team', icon: Users });
        }

        return items;
    }

    // Employee - targets, earnings, payouts
    if (role === 'employee') {
        return [
            {
                title: 'Dashboard',
                href: '/employee/dashboard',
                icon: LayoutGrid,
            },
            {
                title: 'Work & Earnings',
                icon: DollarSign,
                items: [
                    {
                        title: 'My Targets',
                        href: '/employee/targets',
                        icon: Target,
                    },
                    {
                        title: 'My Earnings',
                        href: '/employee/earnings',
                        icon: Wallet,
                    },
                    {
                        title: 'Payouts',
                        href: '/employee/payouts',
                        icon: CheckCircle,
                    },
                ],
            },
        ];
    }

    // Staff (any role that is not influencer, field agent, or employee).
    const items: NavItem[] = [];

    if (allowed('dashboard.view')) {
        items.push({
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        });
    }

    if (allowed('notifications.view')) {
        items.push({
            title: 'Notifications',
            href: '/dashboard/notifications',
            icon: Bell,
        });
    }

    const userItems: NavItem[] = [];

    if (allowed('users.view')) {
        userItems.push(
            {
                title: 'Customers',
                href: usersIndex().url + '?role=customer',
                icon: ShoppingBag,
            },
            {
                title: 'Vendors',
                href: usersIndex().url + '?role=vendor',
                icon: Store,
            },
            {
                title: 'Influencers',
                href: usersIndex().url + '?role=influencer',
                icon: Star,
            },
            {
                title: 'Field Agents',
                href: usersIndex().url + '?role=field_agent',
                icon: Footprints,
            },
            {
                title: 'Employees',
                href: usersIndex().url + '?role=employee',
                icon: Megaphone,
            },
            {
                title: 'Administrators',
                href: usersIndex().url + '?role=staff',
                icon: ShieldCheck,
            },
        );
    }

    if (allowed('vendor_applications.view')) {
        userItems.push({
            title: 'Vendor Applications',
            href: vendorApplicationsIndex(),
            icon: CheckCircle,
        });
    }

    if (allowed('field_agent_applications.view')) {
        userItems.push({
            title: 'Field Agent Applications',
            href: '/dashboard/field-agent-applications',
            icon: UserCheck,
        });
    }

    if (allowed('vendor_visits.view')) {
        userItems.push({
            title: 'Vendor Visits',
            href: '/dashboard/vendor-visits',
            icon: Footprints,
        });
    }

    if (userItems.length > 0) {
        items.push({
            title: 'User Management',
            icon: Users,
            items: userItems,
        });
    }

    if (allowed('orders.view')) {
        items.push({
            title: 'Orders',
            href: '/dashboard/orders',
            icon: ShoppingCart,
        });
    }

    const financialItems: NavItem[] = [];

    if (allowed('commission.view')) {
        financialItems.push({
            title: 'Commission Statistics',
            href: '/dashboard/commission-statistics',
            icon: BarChart3,
        });
    }

    if (allowed('payouts.view')) {
        financialItems.push({
            title: 'Vendor Payouts',
            href: '/dashboard/vendor-payouts',
            icon: CreditCard,
        });
    }

    if (allowed('transactions.view')) {
        financialItems.push({
            title: 'All Transactions',
            href: '/dashboard/transactions',
            icon: List,
        });
    }

    if (allowed('payments.view')) {
        financialItems.push({
            title: 'Payments',
            href: '/dashboard/payments',
            icon: Receipt,
        });
    }

    if (allowed('vendor_onboarding_stats.view')) {
        financialItems.push({
            title: 'Vendor Onboarding',
            href: '/dashboard/vendor-onboarding-stats',
            icon: UserCheck,
        });
    }

    if (financialItems.length > 0) {
        items.push({
            title: 'Financial',
            icon: DollarSign,
            items: financialItems,
        });
    }

    const marketingItems: NavItem[] = [];

    if (allowed('advertisements.view')) {
        marketingItems.push({
            title: 'Advertisements',
            href: '/dashboard/advertisements',
            icon: MonitorPlay,
        });
    }

    if (allowed('targets.view')) {
        marketingItems.push({
            title: 'Targets',
            href: '/dashboard/targets',
            icon: Target,
        });
    }

    if (allowed('referral_codes.view')) {
        marketingItems.push({
            title: 'Referral Codes',
            href: '/dashboard/referral-codes',
            icon: Code,
        });
    }

    if (allowed('referral_milestones.view')) {
        marketingItems.push({
            title: 'Milestone Rewards',
            href: '/dashboard/referral-milestones',
            icon: Gift,
        });
    }

    if (allowed('coupons.view')) {
        marketingItems.push({
            title: 'Coupons',
            href: '/dashboard/coupons',
            icon: Ticket,
        });
    }

    if (marketingItems.length > 0) {
        items.push({
            title: 'Marketing',
            icon: Megaphone,
            items: marketingItems,
        });
    }

    const supportItems: NavItem[] = [];

    if (allowed('reports.view')) {
        supportItems.push({
            title: 'Reports & Conflicts',
            href: '/dashboard/reports',
            icon: AlertTriangle,
        });
    }

    if (allowed('support.view')) {
        supportItems.push({
            title: 'Customer Support',
            href: '/dashboard/customer-support',
            icon: Headphones,
        });
    }

    if (supportItems.length > 0) {
        items.push({
            title: 'Support',
            icon: AlertTriangle,
            items: supportItems,
        });
    }

    if (allowed('content.view')) {
        items.push({
            title: 'Content Management',
            href: contentManagementIndex.url(),
            icon: Settings2,
        });
    }

    if (isSuperAdmin) {
        items.push({
            title: 'Roles',
            href: '/dashboard/roles',
            icon: ShieldCheck,
        });
    }

    if (allowed('treasury.view')) {
        items.push({
            title: 'Treasury',
            href: '/dashboard/treasury',
            icon: Landmark,
        });
    }

    if (allowed('audit_log.view')) {
        items.push({
            title: 'Audit Log',
            href: '/dashboard/audit-log',
            icon: ShieldCheck,
        });
    }

    return items;
};

export function AppSidebar() {
    const { auth } = usePage<SharedData>().props;
    const user = auth?.user;
    const isLead = !!user?.is_team_field_agent && user?.parent_user_id == null;
    const isMember = user?.parent_user_id != null;
    const navItems = getNavItemsForRole(
        user?.role || 'customer',
        isLead,
        isMember,
        auth?.permissions ?? [],
        auth?.isSuperAdmin ?? false,
    );

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader style={{ paddingBottom: 4 }}>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild data-brand>
                            <Link href={dashboard()} prefetch>
                                <Box
                                    sx={{
                                        display: 'flex',
                                        width: 36,
                                        height: 36,
                                        flexShrink: 0,
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        borderRadius: '10px',
                                        border: '1px solid',
                                        borderColor: (theme) =>
                                            theme.palette.mode === 'dark'
                                                ? 'rgba(180, 77, 201, 0.35)'
                                                : 'rgba(131, 14, 152, 0.14)',
                                        bgcolor: (theme) =>
                                            theme.palette.mode === 'dark'
                                                ? 'rgba(250, 245, 252, 0.96)'
                                                : 'rgba(131, 14, 152, 0.06)',
                                    }}
                                >
                                    <AppLogoIcon
                                        src="/images/logo-purple.svg"
                                        style={{ width: 22, height: 22 }}
                                    />
                                </Box>
                                <Box
                                    sx={{
                                        display: 'grid',
                                        minWidth: 0,
                                        flex: 1,
                                        textAlign: 'left',
                                        lineHeight: 1.15,
                                    }}
                                >
                                    <Typography
                                        component="span"
                                        sx={{
                                            overflow: 'hidden',
                                            textOverflow: 'ellipsis',
                                            whiteSpace: 'nowrap',
                                            fontSize: '0.95rem',
                                            fontWeight: 600,
                                            letterSpacing: '-0.02em',
                                            color: 'text.primary',
                                        }}
                                    >
                                        SurpriseMoi
                                    </Typography>
                                    <Typography
                                        component="span"
                                        sx={{
                                            mt: 0.25,
                                            overflow: 'hidden',
                                            textOverflow: 'ellipsis',
                                            whiteSpace: 'nowrap',
                                            fontSize: '0.65rem',
                                            fontWeight: 600,
                                            letterSpacing: '0.14em',
                                            textTransform: 'uppercase',
                                            color: 'text.secondary',
                                        }}
                                    >
                                        Dashboard
                                    </Typography>
                                </Box>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <Box
                    sx={{
                        borderTop: 1,
                        borderColor: 'divider',
                        pt: 1,
                    }}
                >
                    <NavUser />
                </Box>
            </SidebarFooter>
        </Sidebar>
    );
}
