<?php

use App\Enums\RoleEnum;

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\GlobalSearchController;

use App\Http\Controllers\Admin\RoleController;

use App\Http\Controllers\Admin\StaffController;

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Staff\DashboardController as StaffDashboardController;

use Illuminate\Support\Facades\Auth;
// Common Controllers
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
 */

// Public & General
Route::get('/', fn() => Inertia::render('Welcome'))->name('home');

// Backward-compatible redirect: /admin -> /dashboard
Route::get('/admin', function () {
    return redirect()->route('dashboard');
})->name('admin.legacy_redirect');


// Shared Dashboard
Route::get('dashboard', function (Request $request) {
    $user = Auth::user();
    if ($user->hasAnyRole([RoleEnum::SUPER_ADMIN->value, RoleEnum::ADMIN->value])) {
        return app(AdminDashboardController::class)->index($request);
    } elseif ($user->hasRole(RoleEnum::STAFF->value)) {
        return app(StaffDashboardController::class)->index();
    }

    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Debug Route for Permissions

// Messaging & Notifications
Route::middleware(['auth', 'verified'])->group(function () {
    // Route::get('/messages/data', [MessageController::class, 'getData'])->name('messages.data');
    Route::get('/messages/data/{recipient?}', [MessageController::class, 'getData'])->name('messages.data');
    Route::post('/messages', [MessageController::class, 'store'])->name('messages.store');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.markAsRead');
});

// Admin & Super Admin
Route::middleware(['auth', 'verified', 'role:' . RoleEnum::SUPER_ADMIN->value . '|' . RoleEnum::ADMIN->value])
    ->prefix('dashboard')
    ->name('admin.')
    ->group(function () {
      
            // Optimized Staff Controller
            Route::get('staff/export', [\App\Http\Controllers\Admin\OptimizedStaffController::class, 'export'])->name('staff.export');
            Route::get('staff/print-all', [\App\Http\Controllers\Admin\OptimizedStaffController::class, 'printAll'])->name('staff.printAll');
            Route::get('staff/print-current', [\App\Http\Controllers\Admin\OptimizedStaffController::class, 'printCurrent'])->name('staff.printCurrent');
            Route::get('staff/{staff}/print', [\App\Http\Controllers\Admin\OptimizedStaffController::class, 'printSingle'])->name('staff.printSingle');
            Route::get('staff/quick-search', [\App\Http\Controllers\Admin\OptimizedStaffController::class, 'quickSearch'])->name('staff.quickSearch');
            Route::get('staff/available', [\App\Http\Controllers\Admin\OptimizedStaffController::class, 'availableStaff'])->name('staff.available');
            Route::post('staff/bulk-update', [\App\Http\Controllers\Admin\OptimizedStaffController::class, 'bulkUpdate'])->name('staff.bulkUpdate');
            Route::resource('staff', \App\Http\Controllers\Admin\OptimizedStaffController::class);

        // Global Search
        Route::get('global-search', [GlobalSearchController::class, 'search'])->name('global-search');

        // System Management (Super Admin only)
        Route::middleware('role:' . RoleEnum::SUPER_ADMIN->value)->group(function () {
            Route::resource('roles', RoleController::class);
            Route::resource('users', UserController::class);
        });
    });

// Staff-Specific Routes
Route::middleware(['auth', 'verified', 'role:' . RoleEnum::STAFF->value])
    ->prefix('dashboard')
    ->name('staff.')
    ->group(function () {
        // Add staff-specific routes here
    });

// Auth & Settings
require __DIR__ . '/auth.php';
require __DIR__ . '/settings.php';

// Test Routes (remove in production)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('test/ui', function () {
        return Inertia::render('Test/UITest');
    })->name('test.ui');

    Route::post('test/flash-message', function () {
        return redirect()->route('test.ui')->with([
            'banner' => 'This is a test toast notification! Your UI implementations are working correctly.',
            'bannerStyle' => 'success'
        ]);
    })->name('test.flash-message');
});

// Cache Performance Test Routes (remove in production)  
if (file_exists(__DIR__ . '/cache-test.php')) {
    require __DIR__ . '/cache-test.php';
}

// Performance Comparison Test Routes (remove in production)
if (file_exists(__DIR__ . '/performance-test.php')) {
    require __DIR__ . '/performance-test.php';
}