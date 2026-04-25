<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TokenPackageController;
use App\Http\Controllers\Admin\TokenPackageStatusController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserPasswordResetController;
use App\Http\Controllers\Admin\UserRoleController;
use App\Http\Controllers\Admin\UserStatusController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'admin.active', 'admin.role'])->group(function () {
    Route::redirect('/dashboard', '/admin/dashboard')->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::redirect('/', '/admin/dashboard')->name('index');

        Route::get('/dashboard', DashboardController::class)
            ->middleware('permission:dashboard.read')
            ->name('dashboard');

        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.read')
            ->name('users.index');

        Route::get('/users/{user}', [UserController::class, 'show'])
            ->middleware('permission:users.read_detail')
            ->name('users.show');

        Route::get('/token-packages', [TokenPackageController::class, 'index'])
            ->middleware('permission:token_packages.read')
            ->name('token-packages.index');

        Route::get('/token-packages/create', [TokenPackageController::class, 'create'])
            ->middleware('permission:token_packages.create')
            ->name('token-packages.create');

        Route::post('/token-packages', [TokenPackageController::class, 'store'])
            ->middleware('permission:token_packages.create')
            ->name('token-packages.store');

        Route::get('/token-packages/{tokenPackage}', [TokenPackageController::class, 'show'])
            ->middleware('permission:token_packages.read_detail')
            ->name('token-packages.show');

        Route::patch('/token-packages/{tokenPackage}', [TokenPackageController::class, 'update'])
            ->middleware('permission:token_packages.update')
            ->name('token-packages.update');

        Route::patch('/token-packages/{tokenPackage}/status', [TokenPackageStatusController::class, 'update'])
            ->middleware('permission:token_packages.status_update')
            ->name('token-packages.status-update');

        Route::patch('/users/{user}/status', [UserStatusController::class, 'update'])
            ->middleware('permission:users.status_update')
            ->name('users.status-update');

        Route::patch('/users/{user}/role', [UserRoleController::class, 'update'])
            ->middleware('permission:users.role_update')
            ->name('users.role-update');

        Route::post('/users/{user}/reset-password', [UserPasswordResetController::class, 'store'])
            ->middleware('permission:users.password_reset')
            ->name('users.password-reset');
    });
});

Route::middleware(['auth', 'admin.active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
