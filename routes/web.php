<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ServiceOrderController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceOrderItemController;
use Illuminate\Support\Facades\Route;

// Auth Routes (Guest only)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.post');
});

// Protected Routes (Auth required)
Route::middleware('auth')->group(function () {
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Customers CRUD & nested vehicles
    Route::resource('customers', CustomerController::class);
    Route::post('customers/{customer}/vehicles', [CustomerController::class, 'addVehicle'])->name('customers.vehicles.store');

    // Service Orders (Work Orders)
    Route::resource('service-orders', ServiceOrderController::class);
    Route::post('service-orders/{service_order}/add-part', [ServiceOrderController::class, 'addPart'])->name('service-orders.add-part');
    Route::post('service-orders/{service_order}/start', [ServiceOrderController::class, 'start'])->name('service-orders.start');
    Route::post('service-orders/{service_order}/complete', [ServiceOrderController::class, 'complete'])->name('service-orders.complete');
    Route::post('service-orders/{service_order}/feedback', [ServiceOrderController::class, 'submitFeedback'])->name('service-orders.feedback');
    Route::delete('service-order-items/{item}', [ServiceOrderItemController::class, 'destroy'])->name('service-order-items.destroy');

    // Inventory Management
    Route::resource('inventory', InventoryController::class);
    Route::post('inventory/{inventory}/restock', [InventoryController::class, 'restock'])->name('inventory.restock');

    // Payment Tracking
    Route::get('payments/{service_order}/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('payments/{service_order}', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('payments/{service_order}/download-invoice', [PaymentController::class, 'downloadInvoice'])->name('payments.download-invoice');
    Route::get('payments/{service_order}/history', [PaymentController::class, 'history'])->name('payments.history');

    // Reports & Analytics
    Route::get('reports/dashboard', [ReportController::class, 'dashboard'])->name('reports.dashboard');
    Route::get('reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
    Route::get('reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
    Route::get('reports/revenue/export', [ReportController::class, 'exportRevenue'])->name('reports.revenue.export');

    // Audit Logs viewing
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('/audit-logs/{id}', [AuditLogController::class, 'show'])->name('audit-logs.show');

    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
