<?php

use App\Http\Controllers\Web\Admin\PermissionAccessController as AdminPermissionAccessController;
use App\Http\Controllers\Web\Admin\PermissionFailController as AdminPermissionFailController;
use App\Http\Controllers\Web\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Web\Admin\UserController as AdminUserController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\OrderController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\ReportExportController;
use App\Http\Controllers\Web\StockMovementController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified', 'permission.check'])->group(function (): void {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('products', [ProductController::class, 'index'])->name('products.index');
    Route::get('products/create', [ProductController::class, 'create'])->name('products.create');
    Route::post('products', [ProductController::class, 'store'])->name('products.store');
    Route::get('products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
    Route::match(['put', 'patch'], 'products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    Route::post('products/{product}/stock-in', [ProductController::class, 'stockIn'])->name('products.stock-in');

    Route::get('stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');

    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{order}/edit', [OrderController::class, 'edit'])->name('orders.edit');
    Route::match(['put', 'patch'], 'orders/{order}', [OrderController::class, 'update'])->name('orders.update');
    Route::post('orders/{order}/confirm', [OrderController::class, 'confirm'])->name('orders.confirm');
    Route::post('orders/{order}/fulfil', [OrderController::class, 'fulfil'])->name('orders.fulfil');
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

    Route::post('reports/orders/export', [ReportExportController::class, 'store'])->name('reports.orders.export');
    Route::get('reports/orders/export/{exportLog}/download', [ReportExportController::class, 'download'])->name('reports.orders.export.download');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('users/create', [AdminUserController::class, 'create'])->name('users.create');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [AdminUserController::class, 'edit'])->name('users.edit');
        Route::match(['put', 'patch'], 'users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('roles', [AdminRoleController::class, 'index'])->name('roles.index');
        Route::get('roles/create', [AdminRoleController::class, 'create'])->name('roles.create');
        Route::post('roles', [AdminRoleController::class, 'store'])->name('roles.store');
        Route::get('roles/{role}/edit', [AdminRoleController::class, 'edit'])->name('roles.edit');
        Route::match(['put', 'patch'], 'roles/{role}', [AdminRoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [AdminRoleController::class, 'destroy'])->name('roles.destroy');

        Route::get('permission-access', [AdminPermissionAccessController::class, 'index'])->name('permission-access.index');
        Route::get('permission-access/create', [AdminPermissionAccessController::class, 'create'])->name('permission-access.create');
        Route::post('permission-access', [AdminPermissionAccessController::class, 'store'])->name('permission-access.store');
        Route::get('permission-access/{permissionAccess}/edit', [AdminPermissionAccessController::class, 'edit'])->name('permission-access.edit');
        Route::match(['put', 'patch'], 'permission-access/{permissionAccess}', [AdminPermissionAccessController::class, 'update'])->name('permission-access.update');
        Route::delete('permission-access/{permissionAccess}', [AdminPermissionAccessController::class, 'destroy'])->name('permission-access.destroy');

        Route::get('permission-fails', [AdminPermissionFailController::class, 'index'])->name('permission-fails.index');
        Route::delete('permission-fails/{permissionFail}', [AdminPermissionFailController::class, 'destroy'])->name('permission-fails.destroy');
    });
});

require __DIR__.'/settings.php';
