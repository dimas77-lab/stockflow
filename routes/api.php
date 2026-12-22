<?php

use App\Http\Controllers\Api\Admin\PermissionAccessController as AdminPermissionAccessController;
use App\Http\Controllers\Api\Admin\PermissionFailController as AdminPermissionFailController;
use App\Http\Controllers\Api\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Api\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ReportExportController;
use App\Http\Controllers\Api\StockMovementController;
use Illuminate\Support\Facades\Route;

Route::name('api.')->group(function (): void {
    Route::post('login', [AuthController::class, 'login'])->name('login');
    Route::post('register', [AuthController::class, 'register'])
        ->middleware('fortify.feature:registration')
        ->name('register');

    Route::middleware(['auth:sanctum', 'permission.check'])->group(function (): void {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('products', [ProductController::class, 'index'])->name('products.index');
        Route::post('products', [ProductController::class, 'store'])->name('products.store');
        Route::get('products/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::match(['put', 'patch'], 'products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::post('products/{product}/stock-in', [ProductController::class, 'stockIn'])->name('products.stock-in');

        Route::get('stock-movements', [StockMovementController::class, 'index'])->name('stock-movements.index');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::match(['put', 'patch'], 'orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::post('orders/{order}/confirm', [OrderController::class, 'confirm'])->name('orders.confirm');
        Route::post('orders/{order}/fulfil', [OrderController::class, 'fulfil'])->name('orders.fulfil');
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');

        Route::get('reports/orders/exports', [ReportExportController::class, 'index'])->name('reports.orders.exports.index');
        Route::post('reports/orders/export', [ReportExportController::class, 'store'])->name('reports.orders.export');
        Route::get('reports/orders/export/{exportLog}/download', [ReportExportController::class, 'download'])->name('reports.orders.export.download');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');

        Route::prefix('admin')->name('admin.')->group(function (): void {
            Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
            Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
            Route::get('users/{user}', [AdminUserController::class, 'show'])->name('users.show');
            Route::match(['put', 'patch'], 'users/{user}', [AdminUserController::class, 'update'])->name('users.update');
            Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

            Route::get('roles', [AdminRoleController::class, 'index'])->name('roles.index');
            Route::post('roles', [AdminRoleController::class, 'store'])->name('roles.store');
            Route::get('roles/{role}', [AdminRoleController::class, 'show'])->name('roles.show');
            Route::match(['put', 'patch'], 'roles/{role}', [AdminRoleController::class, 'update'])->name('roles.update');
            Route::delete('roles/{role}', [AdminRoleController::class, 'destroy'])->name('roles.destroy');

            Route::get('permission-access', [AdminPermissionAccessController::class, 'index'])->name('permission-access.index');
            Route::post('permission-access', [AdminPermissionAccessController::class, 'store'])->name('permission-access.store');
            Route::get('permission-access/{permissionAccess}', [AdminPermissionAccessController::class, 'show'])->name('permission-access.show');
            Route::match(['put', 'patch'], 'permission-access/{permissionAccess}', [AdminPermissionAccessController::class, 'update'])->name('permission-access.update');
            Route::delete('permission-access/{permissionAccess}', [AdminPermissionAccessController::class, 'destroy'])->name('permission-access.destroy');
            Route::post('permission-access/{permissionAccess}/toggle-role', [AdminPermissionAccessController::class, 'toggleRole'])->name('permission-access.toggle-role');
            Route::post('permission-access/{permissionAccess}/toggle-user', [AdminPermissionAccessController::class, 'toggleUser'])->name('permission-access.toggle-user');

            Route::get('permission-fails', [AdminPermissionFailController::class, 'index'])->name('permission-fails.index');
            Route::get('permission-fails/{permissionFail}', [AdminPermissionFailController::class, 'show'])->name('permission-fails.show');
            Route::delete('permission-fails/{permissionFail}', [AdminPermissionFailController::class, 'destroy'])->name('permission-fails.destroy');
        });
    });
});
