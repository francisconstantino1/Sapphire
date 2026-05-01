<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DailyUsageImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryBalanceController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryMovementController;
use App\Http\Controllers\ItemRequestController;
use App\Http\Controllers\LoginLogsController;
use App\Http\Controllers\PrRecommendationController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/login-logs', LoginLogsController::class)->name('login-logs.index');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::get('/settings/users', [SettingsController::class, 'usersIndex'])->name('settings.users.index');
    Route::post('/settings/users', [SettingsController::class, 'storeUser'])->name('settings.users.store');
    Route::post('/settings/users/update', [SettingsController::class, 'updateUser'])->name('settings.users.update');
    Route::post('/settings/users/delete', [SettingsController::class, 'destroyUser'])->name('settings.users.destroy');
    Route::post('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/barcode', [InventoryController::class, 'barcode'])->name('inventory.barcode');
    Route::get('/inventory/adjustment-history', [InventoryController::class, 'adjustmentHistory'])->name('inventory.adjustment-history');
    Route::get('/pr/recommendations', [PrRecommendationController::class, 'computePrRecommendations'])->name('pr.recommendations');

    Route::get('/inventory-balance', [InventoryBalanceController::class, 'index'])->name('inventory_balance.index');
    Route::post('/inventory-balance/preview', [InventoryBalanceController::class, 'preview'])->name('inventory_balance.preview');
    Route::post('/inventory-balance/process', [InventoryBalanceController::class, 'process'])->name('inventory_balance.process');

    Route::get('/daily-usage', [DailyUsageImportController::class, 'index'])->name('daily_usage.index');
    Route::post('/daily-usage/preview', [DailyUsageImportController::class, 'preview'])->name('daily_usage.preview');
    Route::post('/daily-usage/process', [DailyUsageImportController::class, 'process'])->name('daily_usage.process');

    Route::get('/inventory-movement', [InventoryMovementController::class, 'index'])->name('inventory_movement.index');

    Route::get('/requests', [ItemRequestController::class, 'index'])->name('requests.index');
    Route::get('/requests/recent', [ItemRequestController::class, 'recent'])->name('requests.recent');
    Route::get('/requests/pending-data', [ItemRequestController::class, 'pendingData'])->name('requests.pending-data');
    Route::get('/requests/decision-data', [ItemRequestController::class, 'decisionData'])->name('requests.decision-data');
    Route::post('/requests/decision-seen', [ItemRequestController::class, 'markDecisionSeen'])->name('requests.decision-seen');
    Route::post('/requests', [ItemRequestController::class, 'store'])->name('requests.store');
    Route::post('/requests/{itemRequest}/approve', [ItemRequestController::class, 'approve'])->name('requests.approve');
    Route::post('/requests/{itemRequest}/reject', [ItemRequestController::class, 'reject'])->name('requests.reject');
    Route::post('/inventory/toggle-status', [InventoryController::class, 'toggleStatus'])->name('inventory.toggle-status');
    Route::post('/inventory/mechanical', [InventoryController::class, 'storeMechanical'])->name('inventory.mechanical.store');
    Route::post('/inventory/mechanical/update', [InventoryController::class, 'updateMechanical'])->name('inventory.mechanical.update');
    Route::post('/inventory/mechanical/delete', [InventoryController::class, 'destroyMechanical'])->name('inventory.mechanical.destroy');
    Route::post('/inventory/office-supplies', [InventoryController::class, 'storeOfficeSupply'])->name('inventory.office-supplies.store');
    Route::post('/inventory/office-supplies/update', [InventoryController::class, 'updateOfficeSupply'])->name('inventory.office-supplies.update');
    Route::post('/inventory/office-supplies/delete', [InventoryController::class, 'destroyOfficeSupply'])->name('inventory.office-supplies.destroy');
    Route::post('/inventory/equipment/{category}', [InventoryController::class, 'storeEquipmentByCategory'])->name('inventory.equipment.store')->where('category', 'electrical|chemical|safety|cleaning|power-plant|industrial-supplies|production-supplies|sanitation|tools');
    Route::post('/inventory/equipment/{category}/update', [InventoryController::class, 'updateEquipmentByCategory'])->name('inventory.equipment.update')->where('category', 'electrical|chemical|safety|cleaning|power-plant|industrial-supplies|production-supplies|sanitation|tools');
    Route::post('/inventory/equipment/{category}/delete', [InventoryController::class, 'destroyEquipmentByCategory'])->name('inventory.equipment.destroy')->where('category', 'electrical|chemical|safety|cleaning|power-plant|industrial-supplies|production-supplies|sanitation|tools');
});
