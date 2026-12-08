<?php

use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\TwoFactorAuthenticationController;
use App\Http\Controllers\Settings\VendorOnboardingController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('user-password.edit');

    Route::put('settings/password', [PasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/appearance');
    })->name('appearance.edit');

    Route::get('settings/two-factor', [TwoFactorAuthenticationController::class, 'show'])
        ->name('two-factor.show');

    // Vendor Onboarding Settings (Admin/Super Admin only)
    Route::middleware('dashboard')->group(function () {
        Route::get('settings/vendor-onboarding', [VendorOnboardingController::class, 'index'])
            ->middleware('permission:vendor_onboarding_settings.view')
            ->name('settings.vendor-onboarding.index');
        Route::post('settings/vendor-onboarding', [VendorOnboardingController::class, 'update'])
            ->middleware('permission:vendor_onboarding_settings.manage')
            ->name('settings.vendor-onboarding.update');
    });
});
