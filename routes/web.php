<?php

use App\Http\Controllers\AccountDeletionController;
use App\Http\Controllers\Admin\FieldAgentApplicationController;
use App\Http\Controllers\Admin\SupportTicketController;
use App\Http\Controllers\Admin\VendorPayoutActionController;
use App\Http\Controllers\Admin\VendorVisitsController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminNotificationFeedController;
use App\Http\Controllers\AdvertisementController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BespokeServiceController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContentManagementController;
use App\Http\Controllers\CouponManagementController;
use App\Http\Controllers\EmployeeDashboardController;
use App\Http\Controllers\FieldAgent\TeamMemberController;
use App\Http\Controllers\FieldAgentDashboardController;
use App\Http\Controllers\FieldAgentRegistrationController;
use App\Http\Controllers\FieldAgentVerificationController;
use App\Http\Controllers\InfluencerDashboardController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\MusicGenreController;
use App\Http\Controllers\OrderManagementController;
use App\Http\Controllers\PaymentManagementController;
use App\Http\Controllers\PersonalityTraitController;
use App\Http\Controllers\ProductShareController;
use App\Http\Controllers\ReferralCodeController;
use App\Http\Controllers\ReferralMilestoneRewardController;
use App\Http\Controllers\RegionLookupController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\TreasuryController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorApplicationController;
use App\Http\Controllers\WawVideoShareController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::prefix('field-agents')->name('field-agents.')->group(function () {
    Route::get('regions', [RegionLookupController::class, 'index'])
        ->middleware('throttle:30,1')
        ->name('regions');
    Route::get('register', [FieldAgentRegistrationController::class, 'create'])->name('register');
    Route::post('register', [FieldAgentRegistrationController::class, 'store'])
        ->middleware('throttle:20,60')
        ->name('register.store');
    Route::get('register/submitted', [FieldAgentRegistrationController::class, 'submitted'])->name('register.submitted');
    Route::get('terms', [FieldAgentRegistrationController::class, 'terms'])->name('terms');
});

$deepLinkRoutes = function () {
    Route::prefix('.well-known')->group(function () {
        Route::get('/assetlinks.json', [ProductShareController::class, 'assetLinks'])
            ->name('well-known.assetlinks');
        Route::get('/apple-app-site-association', [ProductShareController::class, 'appleAppSiteAssociation'])
            ->name('well-known.apple-app-site-association');
    });

    Route::get('/products/{id}', [ProductShareController::class, 'showById'])
        ->whereNumber('id')
        ->name('products.share.legacy');

    Route::get('/products/{slug}', [ProductShareController::class, 'show'])
        ->where('slug', '[A-Za-z0-9][A-Za-z0-9\-]*')
        ->name('products.share');
};

$deepLinkDomain = config('deep_links.domain');
if ($deepLinkDomain) {
    Route::domain($deepLinkDomain)->group($deepLinkRoutes);
} else {
    $deepLinkRoutes();
}

Route::get('/waw/{wawVideo}', WawVideoShareController::class)->name('waw.share');

// Admin Dashboard routes - only for admin and super_admin users
Route::middleware(['auth', 'dashboard'])->prefix('dashboard')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    // Admin Notifications Feed
    Route::get('notifications', [AdminNotificationFeedController::class, 'index'])
        ->middleware('permission:notifications.view')
        ->name('admin.notifications.index');

    // Commission Statistics
    Route::get('commission-statistics', [AdminDashboardController::class, 'commissionStatistics'])
        ->middleware('permission:commission.view')
        ->name('commission-statistics');

    // Vendor Payouts Management
    Route::get('vendor-payouts', [AdminDashboardController::class, 'vendorPayouts'])
        ->middleware('permission:payouts.view')
        ->name('vendor-payouts');
    Route::prefix('vendor-payouts')->name('vendor-payouts.')->middleware('permission:payouts.manage')->group(function () {
        Route::post('{payoutRequest}/approve', [VendorPayoutActionController::class, 'approve'])->name('approve');
        Route::post('{payoutRequest}/reject', [VendorPayoutActionController::class, 'reject'])->name('reject');
        Route::post('{payoutRequest}/mark-paid', [VendorPayoutActionController::class, 'markAsPaid'])->name('mark-paid');
    });

    // All Transactions
    Route::get('transactions', [AdminDashboardController::class, 'allTransactions'])
        ->middleware('permission:transactions.view')
        ->name('transactions');

    // Vendor Onboarding Stats
    Route::get('vendor-onboarding-stats', [AdminDashboardController::class, 'vendorOnboardingStats'])
        ->middleware('permission:vendor_onboarding_stats.view')
        ->name('vendor-onboarding-stats');

    Route::get('users/export-pdf', [UserController::class, 'exportPdf'])
        ->name('users.export-pdf')
        ->middleware('permission:users.manage');

    // create is registered before show so users/create is not captured by users/{user}.
    Route::resource('users', UserController::class)->only([
        'create', 'store', 'edit', 'update',
    ])->names([
        'index' => 'users.index',
        'create' => 'users.create',
        'store' => 'users.store',
        'show' => 'users.show',
        'edit' => 'users.edit',
        'update' => 'users.update',
        'destroy' => 'users.destroy',
    ])->middleware('permission:users.manage');

    Route::resource('users', UserController::class)->only([
        'index', 'show',
    ])->names([
        'index' => 'users.index',
        'create' => 'users.create',
        'store' => 'users.store',
        'show' => 'users.show',
        'edit' => 'users.edit',
        'update' => 'users.update',
        'destroy' => 'users.destroy',
    ])->middleware('permission:users.view');

    Route::resource('users', UserController::class)->only([
        'destroy',
    ])->names([
        'index' => 'users.index',
        'create' => 'users.create',
        'store' => 'users.store',
        'show' => 'users.show',
        'edit' => 'users.edit',
        'update' => 'users.update',
        'destroy' => 'users.destroy',
    ])->middleware('super-admin');

    Route::post('users/{user}/switch-field-agent-type', [UserController::class, 'switchFieldAgentType'])
        ->middleware('permission:users.manage')
        ->name('users.switch-field-agent-type');

    // Targets Management. create is registered before show.
    Route::resource('targets', TargetController::class)->only([
        'create', 'store', 'edit', 'update', 'destroy',
    ])->names([
        'index' => 'targets.index',
        'create' => 'targets.create',
        'store' => 'targets.store',
        'show' => 'targets.show',
        'edit' => 'targets.edit',
        'update' => 'targets.update',
        'destroy' => 'targets.destroy',
    ])->middleware('permission:targets.manage');

    Route::resource('targets', TargetController::class)->only([
        'index', 'show',
    ])->names([
        'index' => 'targets.index',
        'create' => 'targets.create',
        'store' => 'targets.store',
        'show' => 'targets.show',
        'edit' => 'targets.edit',
        'update' => 'targets.update',
        'destroy' => 'targets.destroy',
    ])->middleware('permission:targets.view');

    // Referral Codes Management
    // Cascading user-picker endpoint for referral code create form.
    // MUST be registered before Route::resource so Laravel doesn't
    // treat 'users-by-role' as a {referralCode} parameter.
    Route::get('referral-codes/users-by-role', [ReferralCodeController::class, 'usersByRole'])
        ->middleware('permission:referral_codes.view')
        ->name('referral-codes.users-by-role');
    Route::post('referral-codes/bulk-generate/preview', [ReferralCodeController::class, 'bulkGeneratePreview'])
        ->middleware('permission:referral_codes.manage')
        ->name('referral-codes.bulk-generate.preview');
    Route::post('referral-codes/bulk-generate', [ReferralCodeController::class, 'bulkGenerate'])
        ->middleware('permission:referral_codes.manage')
        ->name('referral-codes.bulk-generate');
    // create is registered before show so referral-codes/create is not captured by {referral_code}.
    Route::resource('referral-codes', ReferralCodeController::class)->only([
        'create', 'store', 'edit', 'update', 'destroy',
    ])->names([
        'index' => 'referral-codes.index',
        'create' => 'referral-codes.create',
        'store' => 'referral-codes.store',
        'show' => 'referral-codes.show',
        'edit' => 'referral-codes.edit',
        'update' => 'referral-codes.update',
        'destroy' => 'referral-codes.destroy',
    ])->middleware('permission:referral_codes.manage');
    Route::resource('referral-codes', ReferralCodeController::class)->only([
        'index', 'show',
    ])->names([
        'index' => 'referral-codes.index',
        'create' => 'referral-codes.create',
        'store' => 'referral-codes.store',
        'show' => 'referral-codes.show',
        'edit' => 'referral-codes.edit',
        'update' => 'referral-codes.update',
        'destroy' => 'referral-codes.destroy',
    ])->middleware('permission:referral_codes.view');
    Route::post('referral-codes/{referralCode}/toggle', [ReferralCodeController::class, 'toggle'])
        ->middleware('permission:referral_codes.manage')
        ->name('referral-codes.toggle');

    // Referral Milestone Rewards (admin fulfillment dashboard)
    Route::get('referral-milestones', [ReferralMilestoneRewardController::class, 'index'])
        ->middleware('permission:referral_milestones.view')
        ->name('referral-milestones.index');
    Route::patch('referral-milestones/{reward}/fulfill', [ReferralMilestoneRewardController::class, 'fulfill'])
        ->middleware('permission:referral_milestones.manage')
        ->name('referral-milestones.fulfill');

    // Vendor Application Management
    Route::prefix('vendor-applications')->name('vendor-applications.')->group(function () {
        Route::get('/', [VendorApplicationController::class, 'index'])->middleware('permission:vendor_applications.view')->name('index');
        Route::get('/{vendorApplication}', [VendorApplicationController::class, 'show'])->middleware('permission:vendor_applications.view')->name('show');
        Route::post('/{vendorApplication}/approve', [VendorApplicationController::class, 'approve'])->middleware('permission:vendor_applications.manage')->name('approve');
        Route::post('/{vendorApplication}/reject', [VendorApplicationController::class, 'reject'])->middleware('permission:vendor_applications.manage')->name('reject');
        Route::post('/{vendorApplication}/flag', [VendorApplicationController::class, 'flag'])->middleware('permission:vendor_applications.manage')->name('flag');
        Route::post('/{vendorApplication}/under-review', [VendorApplicationController::class, 'markUnderReview'])->middleware('permission:vendor_applications.manage')->name('under-review');
        Route::delete('/{vendorApplication}', [VendorApplicationController::class, 'destroy'])->middleware('super-admin')->name('destroy');
    });

    // Vendor Visit Review (Questionnaires)
    Route::prefix('vendor-visits')->name('vendor-visits.')->middleware('permission:vendor_visits.view')->group(function () {
        Route::get('/', [VendorVisitsController::class, 'index'])->name('index');
        Route::get('/{visit}', [VendorVisitsController::class, 'show'])->name('show');
    });

    // Field Agent Application Management (admin review)
    Route::prefix('field-agent-applications')->name('admin.field-agent-applications.')->group(function () {
        Route::get('/', [FieldAgentApplicationController::class, 'index'])->middleware('permission:field_agent_applications.view')->name('index');
        Route::get('/{fieldAgentApplication}', [FieldAgentApplicationController::class, 'show'])->middleware('permission:field_agent_applications.view')->name('show');
        Route::post('/{fieldAgentApplication}/approve', [FieldAgentApplicationController::class, 'approve'])->middleware('permission:field_agent_applications.manage')->name('approve');
        Route::post('/{fieldAgentApplication}/reject', [FieldAgentApplicationController::class, 'reject'])->middleware('permission:field_agent_applications.manage')->name('reject');
    });

    // Audit Log
    Route::get('audit-log', [AuditLogController::class, 'index'])
        ->middleware('permission:audit_log.view')
        ->name('audit-log.index');

    // Customer Support Tickets
    Route::prefix('customer-support')->name('dashboard.customer-support.')->group(function () {
        Route::get('/', [SupportTicketController::class, 'index'])->middleware('permission:support.view')->name('index');
        Route::post('/', [SupportTicketController::class, 'store'])->middleware('permission:support.manage')->name('store');
        Route::get('/{ticket}', [SupportTicketController::class, 'show'])->middleware('permission:support.view')->name('show');
        Route::post('/{ticket}/interactions', [SupportTicketController::class, 'storeInteraction'])->middleware('permission:support.manage')->name('interactions.store');
        Route::post('/{ticket}/messages', [SupportTicketController::class, 'sendMessage'])->middleware('permission:support.manage')->name('messages.store');
        Route::patch('/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->middleware('permission:support.manage')->name('status');
        Route::patch('/{ticket}/assign', [SupportTicketController::class, 'assign'])->middleware('permission:support.manage')->name('assign');
    });

    // Reports & Conflicts Management
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('index');
        Route::get('/{report}', [ReportController::class, 'show'])->middleware('permission:reports.view')->name('show');
        Route::post('/{report}/status', [ReportController::class, 'updateStatus'])->middleware('permission:reports.manage')->name('update-status');
        Route::post('/{report}/resolve', [ReportController::class, 'resolve'])->middleware('permission:reports.manage')->name('resolve');
    });

    // Consolidated content management page
    Route::get('content-management', [ContentManagementController::class, 'index'])
        ->middleware('permission:content.view')
        ->name('content-management');

    // Individual resource routes (for create/edit/delete operations).
    // Manage routes are registered before view routes so /create is not captured by show.
    Route::resource('categories', CategoryController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->names('dashboard.categories')->middleware('permission:content.manage');
    Route::resource('categories', CategoryController::class)->only(['index', 'show'])->names('dashboard.categories')->middleware('permission:content.view');
    Route::resource('interests', InterestController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->names('dashboard.interests')->middleware('permission:content.manage');
    Route::resource('interests', InterestController::class)->only(['index', 'show'])->names('dashboard.interests')->middleware('permission:content.view');
    Route::resource('personality-traits', PersonalityTraitController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->names('dashboard.personality-traits')->middleware('permission:content.manage');
    Route::resource('personality-traits', PersonalityTraitController::class)->only(['index', 'show'])->names('dashboard.personality-traits')->middleware('permission:content.view');
    Route::resource('music-genres', MusicGenreController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->names('dashboard.music-genres')->middleware('permission:content.manage');
    Route::resource('music-genres', MusicGenreController::class)->only(['index', 'show'])->names('dashboard.music-genres')->middleware('permission:content.view');
    Route::resource('bespoke-services', BespokeServiceController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->names('dashboard.bespoke-services')->middleware('permission:content.manage');
    Route::resource('bespoke-services', BespokeServiceController::class)->only(['index', 'show'])->names('dashboard.bespoke-services')->middleware('permission:content.view');
    Route::resource('advertisements', AdvertisementController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->names('dashboard.advertisements')->middleware('permission:advertisements.manage');
    Route::resource('advertisements', AdvertisementController::class)->only(['index', 'show'])->names('dashboard.advertisements')->middleware('permission:advertisements.view');
    Route::resource('coupons', CouponManagementController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])->names('dashboard.coupons')->middleware('permission:coupons.manage');
    Route::resource('coupons', CouponManagementController::class)->only(['index', 'show'])->names('dashboard.coupons')->middleware('permission:coupons.view');

    // Order Management
    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderManagementController::class, 'index'])->middleware('permission:orders.view')->name('index');
        Route::get('/{order}', [OrderManagementController::class, 'show'])->middleware('permission:orders.view')->name('show');
        Route::post('/{order}/status', [OrderManagementController::class, 'updateStatus'])->middleware('permission:orders.manage')->name('update-status');
    });

    // Payment Management
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/', [PaymentManagementController::class, 'index'])->middleware('permission:payments.view')->name('index');
        Route::get('/{type}/{id}', [PaymentManagementController::class, 'show'])->middleware('permission:payments.view')->name('show')
            ->whereIn('type', ['order', 'vendor-onboarding']);
        Route::post('/{type}/{id}/verify', [PaymentManagementController::class, 'verify'])->middleware('permission:payments.manage')->name('verify')
            ->whereIn('type', ['order', 'vendor-onboarding']);
        Route::post('/{type}/{id}/sync', [PaymentManagementController::class, 'sync'])->middleware('permission:payments.manage')->name('sync')
            ->whereIn('type', ['order', 'vendor-onboarding']);
    });

    // Treasury
    Route::prefix('treasury')->name('treasury.')->group(function () {
        Route::get('/', [TreasuryController::class, 'index'])->middleware('permission:treasury.view')->name('index');
        Route::get('/transactions', [TreasuryController::class, 'transactions'])->middleware('permission:treasury.view')->name('transactions');
        Route::get('/settlements', [TreasuryController::class, 'settlements'])->middleware('permission:treasury.view')->name('settlements');
        Route::get('/transfers', [TreasuryController::class, 'transfers'])->middleware('permission:treasury.view')->name('transfers');

        Route::post('/refresh', [TreasuryController::class, 'refresh'])->middleware('permission:treasury.manage')->name('refresh');

        Route::get('/bank-account', [TreasuryController::class, 'bankAccount'])->middleware('permission:treasury.view')->name('bank-account');
        Route::post('/bank-account', [TreasuryController::class, 'saveBankAccount'])->middleware('permission:treasury.manage')->name('bank-account.save');
        Route::post('/bank-account/verify', [TreasuryController::class, 'verifyBankAccount'])->middleware('permission:treasury.manage')->name('bank-account.verify');

        Route::post('/transfer', [TreasuryController::class, 'initiateTransfer'])
            ->middleware(['throttle:treasury-transfer', 'permission:treasury.manage'])
            ->name('transfer.initiate');
        Route::post('/transfer/finalize', [TreasuryController::class, 'finalizeTransfer'])->middleware('permission:treasury.manage')->name('transfer.finalize');
        Route::post('/transfer/resend-otp', [TreasuryController::class, 'resendTransferOtp'])->middleware('permission:treasury.manage')->name('transfer.resend-otp');
    });

    Route::get('roles', [RoleController::class, 'index'])->middleware('super-admin')->name('roles.index');
    Route::get('roles/create', [RoleController::class, 'create'])->middleware('super-admin')->name('roles.create');
    Route::post('roles', [RoleController::class, 'store'])->middleware('super-admin')->name('roles.store');
    Route::get('roles/{role}', [RoleController::class, 'edit'])->middleware('super-admin')->name('roles.edit');
    Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('super-admin')->name('roles.update');
    Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('super-admin')->name('roles.destroy');

    // SPA catch-all - must be LAST in the group
    Route::get('/{any?}', [AdminDashboardController::class, 'index'])
        ->where('any', '.*')
        ->middleware('permission:dashboard.view')
        ->name('dashboard.spa');
});

// Influencer Dashboard routes
Route::middleware(['auth', 'dashboard'])->prefix('influencer')->name('influencer.')->group(function () {
    Route::get('dashboard', [InfluencerDashboardController::class, 'index'])->name('dashboard');
    Route::get('referrals', [InfluencerDashboardController::class, 'referrals'])->name('referrals');
    Route::get('earnings', [InfluencerDashboardController::class, 'earnings'])->name('earnings');
    Route::get('payouts', [InfluencerDashboardController::class, 'payouts'])->name('payouts');

    // SPA catch-all - must be LAST in the group
    Route::get('/{any?}', [InfluencerDashboardController::class, 'index'])
        ->where('any', '.*')
        ->name('influencer.spa');
});

// Field Agent Dashboard routes
Route::middleware(['auth', 'dashboard'])->prefix('field-agent')->name('field-agent.')->group(function () {
    Route::get('dashboard', [FieldAgentDashboardController::class, 'index'])->name('dashboard');
    Route::get('targets', [FieldAgentDashboardController::class, 'targets'])->name('targets');
    Route::get('earnings', [FieldAgentDashboardController::class, 'earnings'])->name('earnings');
    Route::get('payouts', [FieldAgentDashboardController::class, 'payouts'])->name('payouts');
    Route::get('verification', [FieldAgentVerificationController::class, 'show'])->name('verification');

    Route::middleware('role:field_agent')->prefix('visits')->name('visits.')->group(function () {
        Route::get('/', [App\Http\Controllers\FieldAgent\VendorVisitsController::class, 'index'])->name('index');
        Route::post('/{application}/start', [App\Http\Controllers\FieldAgent\VendorVisitsController::class, 'start'])->name('start');
        Route::get('/forms/{visit}', [App\Http\Controllers\FieldAgent\VendorVisitsController::class, 'form'])->name('form');
        Route::post('/forms/{visit}/submit', [App\Http\Controllers\FieldAgent\VendorVisitsController::class, 'submit'])->name('submit');
    });

    Route::middleware('can:manageTeam')->prefix('team')->name('team.')->group(function () {
        Route::get('/', [TeamMemberController::class, 'index'])->name('index');
        Route::get('/new', [TeamMemberController::class, 'create'])->name('create');
        Route::post('/', [TeamMemberController::class, 'store'])->name('store');
        Route::get('/{member}', [TeamMemberController::class, 'show'])->name('show');
        Route::patch('/{member}', [TeamMemberController::class, 'update'])->name('update');
        Route::delete('/{member}', [TeamMemberController::class, 'destroy'])->name('destroy');
    });

    // SPA catch-all - must be LAST in the group
    Route::get('/{any?}', [FieldAgentDashboardController::class, 'index'])
        ->where('any', '.*')
        ->name('field-agent.spa');
});

// Employee Dashboard routes
Route::middleware(['auth', 'dashboard'])->prefix('employee')->name('employee.')->group(function () {
    Route::get('dashboard', [EmployeeDashboardController::class, 'index'])->name('dashboard');
    Route::get('targets', [EmployeeDashboardController::class, 'targets'])->name('targets');
    Route::get('earnings', [EmployeeDashboardController::class, 'earnings'])->name('earnings');
    Route::get('payouts', [EmployeeDashboardController::class, 'payouts'])->name('payouts');

    // SPA catch-all - must be LAST in the group
    Route::get('/{any?}', [EmployeeDashboardController::class, 'index'])
        ->where('any', '.*')
        ->name('employee.spa');
});

// Delivery Confirmation Page (Public - for delivery personnel)
Route::get('/delivery-confirm', function () {
    return view('delivery-confirm');
})->name('delivery.confirm');

// Account Deletion Request Page (Public - required by Google Play)
Route::get('/account-deletion', [AccountDeletionController::class, 'show'])
    ->name('account-deletion.show');
Route::post('/account-deletion', [AccountDeletionController::class, 'submit'])
    ->name('account-deletion.submit');
Route::get('/account-deletion/confirm/{user}', [AccountDeletionController::class, 'showConfirmation'])
    ->middleware('signed')
    ->name('account-deletion.confirm');
Route::post('/account-deletion/confirm/{user}', [AccountDeletionController::class, 'confirm'])
    ->middleware('signed')
    ->name('account-deletion.confirm.post');

require __DIR__.'/settings.php';
