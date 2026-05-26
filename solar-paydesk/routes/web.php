<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\PaymentRequestController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::redirect('/', '/login');
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/payment-requests', [PaymentRequestController::class, 'index'])->name('payment-requests.index');
    Route::get('/payment-requests/create', [PaymentRequestController::class, 'create'])->name('payment-requests.create');
    Route::post('/payment-requests', [PaymentRequestController::class, 'store'])->name('payment-requests.store');
    Route::patch('/payment-requests/{paymentRequest}/status', [PaymentRequestController::class, 'updateStatus'])->name('payment-requests.status');
    Route::delete('/payment-requests/{paymentRequest}', [PaymentRequestController::class, 'destroy'])->name('payment-requests.destroy');

    Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::post('/receipts', [ReceiptController::class, 'store'])->name('receipts.store');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');

    Route::get('/master-data', [MasterDataController::class, 'index'])->name('master.index');
    Route::post('/master-data/{type}', [MasterDataController::class, 'store'])->name('master.store');
    Route::post('/master-data/import/{type}', [MasterDataController::class, 'import'])->name('master.import');
    Route::patch('/master-data/vendors/{vendor}', [MasterDataController::class, 'updateVendor'])->name('master.vendors.update');
    Route::delete('/master-data/vendors/{vendor}', [MasterDataController::class, 'destroyVendor'])->name('master.vendors.destroy');
    Route::patch('/master-data/employees/{employee}', [MasterDataController::class, 'updateEmployee'])->name('master.employees.update');
    Route::delete('/master-data/employees/{employee}', [MasterDataController::class, 'destroyEmployee'])->name('master.employees.destroy');
    Route::patch('/master-data/vendor-pos/{vendorPurchaseOrder}', [MasterDataController::class, 'updateVendorPo'])->name('master.vendor-pos.update');
    Route::delete('/master-data/vendor-pos/{vendorPurchaseOrder}', [MasterDataController::class, 'destroyVendorPo'])->name('master.vendor-pos.destroy');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');

    Route::get('/exports/payment-requests', [ExportController::class, 'requests'])->name('exports.requests');
    Route::get('/exports/projects/{project}', [ExportController::class, 'project'])->name('exports.project');
    Route::get('/exports/vouchers/{paymentRequest}', [ExportController::class, 'voucher'])->name('exports.voucher');
    Route::get('/exports/outstanding', [ExportController::class, 'outstanding'])->name('exports.outstanding');
    Route::get('/exports/vendors', [ExportController::class, 'vendors'])->name('exports.vendors');
});
