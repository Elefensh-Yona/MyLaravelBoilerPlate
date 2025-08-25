<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\StaffController;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\V1\PatientController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DateConversionController;

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toISOString(),
        'version' => config('app.version', '1.0.0'),
        'environment' => app()->environment(),
    ]);
});

Route::prefix('v1')->name('api.v1.')->group(function () {
    
    // Authentication routes (public)
    Route::prefix('auth')->name('auth.')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->name('login');
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password');
        
        // Protected auth routes
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout'])->name('logout');
            Route::post('logout-all', [AuthController::class, 'logoutAll'])->name('logout-all');
            Route::post('refresh', [AuthController::class, 'refresh'])->name('refresh');
            Route::get('tokens', [AuthController::class, 'tokens'])->name('tokens');
            Route::delete('tokens/{token}', [AuthController::class, 'revokeToken'])->name('revoke-token');
            Route::post('verify-email', [AuthController::class, 'verifyEmail'])->name('verify-email');
            Route::post('resend-verification', [AuthController::class, 'resendVerification'])->name('resend-verification');
        });
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::get('/user', function (Request $request) {
            return $request->user();
        });
        
        // User routes
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('profile', [UserController::class, 'profile'])->name('profile');
            Route::put('profile', [UserController::class, 'updateProfile'])->name('update-profile');
            Route::post('change-password', [UserController::class, 'changePassword'])->name('change-password');
            Route::get('permissions', [UserController::class, 'permissions'])->name('permissions');
            
            // Admin only user management
            Route::middleware('role:Super Admin|Admin')->group(function () {
                Route::get('/', [UserController::class, 'index'])->name('index');
                Route::post('/', [UserController::class, 'store'])->name('store');
                Route::get('/{user}', [UserController::class, 'show'])->name('show');
                Route::put('/{user}', [UserController::class, 'update'])->name('update');
                Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
                Route::post('bulk', [UserController::class, 'bulk'])->name('bulk');
                Route::get('search', [UserController::class, 'search'])->name('search');
                Route::get('export', [UserController::class, 'export'])->name('export');
            });
        });
        
        // Staff routes
        Route::prefix('staff')->name('staff.')->group(function () {
            // Public staff routes (all authenticated users)
            Route::get('dropdown', [StaffController::class, 'dropdown'])->name('dropdown');
            Route::get('available', [StaffController::class, 'available'])->name('available');
            Route::get('search', [StaffController::class, 'search'])->name('search');
            Route::get('stats', [StaffController::class, 'stats'])->name('stats')->middleware('role:Super Admin|Admin');
            Route::get('{staff}/schedule', [StaffController::class, 'schedule'])->name('schedule');
            
            // Admin/Manager staff management
            Route::middleware('role:Super Admin|Admin')->group(function () {
                Route::get('/', [StaffController::class, 'index'])->name('index');
                Route::post('/', [StaffController::class, 'store'])->name('store');
                Route::get('/{staff}', [StaffController::class, 'show'])->name('show');
                Route::put('/{staff}', [StaffController::class, 'update'])->name('update');
                Route::delete('/{staff}', [StaffController::class, 'destroy'])->name('destroy');
                Route::post('/{staff}/photo', [StaffController::class, 'uploadPhoto'])->name('upload-photo');
                Route::post('bulk', [StaffController::class, 'bulk'])->name('bulk');
                Route::get('export', [StaffController::class, 'export'])->name('export');
            });
        });

        Route::apiResource('patients', PatientController::class)->only(['index', 'show']);
    });
    
    // Date conversion routes (legacy - keep for backward compatibility)
    Route::post('/convert-to-ethiopian', [DateConversionController::class, 'convertToEthiopian']);
    Route::post('/convert-gregorian-to-ethiopian', [DateConversionController::class, 'convertGregorianToEthiopian']);
    Route::post('/convert-ethiopian-to-gregorian', [DateConversionController::class, 'convertEthiopianToGregorian']);
    
    // Fallback for undefined API routes
    Route::fallback(function () {
        return response()->json([
            'success' => false,
            'message' => 'API endpoint not found',
            'error' => 'The requested API endpoint does not exist'
        ], 404);
    });
});
