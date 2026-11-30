<?php

use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseReturnController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\SupplierRefundController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});



Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::middleware(['auth', 'permission:dashboard.view'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

});

Route::middleware(['auth'])->prefix('inventory')->name('inventory.')->group(function () {

    Route::get('/', [InventoryController::class, 'index'])
        ->middleware('permission:stock.view')
        ->name('index');

    Route::get('/low-stock', [InventoryController::class, 'lowStock'])
        ->middleware('permission:stock.view')
        ->name('low-stock');

    Route::get('/transactions', [InventoryController::class, 'transactions'])
        ->middleware('permission:stock.view')
        ->name('transactions');

    Route::get('/stock-in', [InventoryController::class, 'stockInForm'])
        ->middleware('permission:stock.receive')
        ->name('stock-in');

    Route::post('/stock-in', [InventoryController::class, 'storeStockIn'])
        ->middleware('permission:stock.receive')
        ->name('stock-in.store');

    Route::get('/adjustment', [InventoryController::class, 'adjustmentForm'])
        ->middleware('permission:stock.adjust')
        ->name('adjustment');

    Route::post('/adjustment', [InventoryController::class, 'storeAdjustment'])
        ->middleware('permission:stock.adjust')
        ->name('adjustment.store');
});


Route::middleware(['auth'])->group(function () {
    Route::get('/products', [ProductController::class, 'index'])
        ->middleware('permission:products.view')
        ->name('products.index');

    Route::get('/products/create', [ProductController::class, 'create'])
        ->middleware('permission:products.create')
        ->name('products.create');

    Route::post('/products', [ProductController::class, 'store'])
        ->middleware('permission:products.create')
        ->name('products.store');

    Route::get('/products/{product}/edit', [ProductController::class, 'edit'])
        ->middleware('permission:products.edit')
        ->name('products.edit');

    Route::put('/products/{product}', [ProductController::class, 'update'])
        ->middleware('permission:products.edit')
        ->name('products.update');

    Route::post('/categories/quick-create', [
        ProductController::class,
        'storeCategory',
    ])->middleware('permission:categories.manage')
        ->name('categories.quick-create');

    Route::post('/suppliers/quick-create', [
        ProductController::class,
        'storeSupplier',
    ])->middleware('permission:suppliers.manage')
        ->name('suppliers.quick-create');
});


Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('users', UserManagementController::class)
            ->except(['show', 'destroy']);
    });



Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin/users', function () {
        return 'Admin user management';
    })->name('admin.users');
});

Route::middleware(['auth', 'permission:pos.access'])->group(function () {
    Route::get('/pos', function () {
        return 'POS screen';
    })->name('pos.index');
});

Route::middleware(['auth', 'permission:stock.receive'])->group(function () {
    Route::get('/inventory/receive', function () {
        return 'Receive stock';
    })->name('inventory.receive');
});

Route::middleware(['auth', 'permission:reports.financial'])->group(function () {
    Route::get('/reports/financial', function () {
        return 'Financial reports';
    })->name('reports.financial');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/pos', [PosController::class, 'index'])
        ->middleware('permission:pos.access')
        ->name('pos.index');

    Route::get('/pos/products/search', [PosController::class, 'searchProducts'])
        ->middleware('permission:pos.access')
        ->name('pos.products.search');

    Route::post('/pos/checkout', [PosController::class, 'checkout'])
        ->middleware(['permission:pos.access', 'permission:sales.create'])
        ->name('pos.checkout');
});


Route::middleware(['auth'])->group(function () {
//    Route::resource('invoices', InvoiceController::class);
    Route::get('/invoices', [InvoiceController::class, 'index'])
        ->name('invoices.index');

    Route::post('/invoices', [InvoiceController::class, 'store'])
        ->name('invoices.store');

    Route::get('/invoices/create', [InvoiceController::class, 'create'])
        ->name('invoices.create')->middleware('permission:invoices.create');

    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])
        ->middleware('permission:invoices.edit')
        ->name('invoices.edit');



    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])
        ->middleware('permission:invoices.view')
        ->name('invoices.show');

    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])
        ->middleware('permission:invoices.print')
        ->name('invoices.pdf');

    Route::post('/invoices/{invoice}/payments', [
        InvoiceController::class,
        'recordPayment'
    ])
        ->middleware('permission:payments.record')
        ->name('invoices.payments.store');


    Route::post(
        '/invoices/quick-create-customer',
        [InvoiceController::class, 'quickStoreCustomer']
    )->name('invoices.customers.quick-create');

    Route::get('/payments/{payment}/receipt',
        [InvoiceController::class, 'paymentReceipt']
    )->name('payments.receipt');

    Route::get('/payments/{payment}/receipt/pdf',
        [InvoiceController::class, 'paymentReceiptPdf']
    )->name('payments.receipt.pdf');

    Route::resource('suppliers',SupplierController::class);
    Route::resource('categories',CategoryController::class);

});

Route::middleware(['auth'])->group(function () {

    Route::get('/stock', [StockController::class, 'index'])
        ->middleware('permission:stock.view')
        ->name('stock.index');

    Route::get('/stock/create', [StockController::class, 'create'])
        ->middleware('permission:stock.receive')
        ->name('stock.create');

    Route::post('/stock', [StockController::class, 'store'])
        ->middleware('permission:stock.receive')
        ->name('stock.store');

});


// Supplier Purchase Management
Route::prefix('purchases')->name('purchases.')->group(function () {

    Route::get('/', [PurchaseController::class, 'index'])
        ->middleware('permission:purchases.view')
        ->name('index');

    Route::get('/create', [PurchaseController::class, 'create'])
        ->middleware('permission:purchases.create')
        ->name('create');

    Route::post('/', [PurchaseController::class, 'store'])
        ->middleware('permission:purchases.create')
        ->name('store');

    Route::get('/{purchase}', [PurchaseController::class, 'show'])
        ->middleware('permission:purchases.view')
        ->name('show');

    Route::post('/{purchase}/receive', [PurchaseController::class, 'receive'])
        ->middleware('permission:purchases.receive')
        ->name('receive');

    Route::post('/{purchase}/payments', [PurchaseController::class, 'recordPayment'])
        ->middleware('permission:purchases.payments.record')
        ->name('payments.store');


    Route::get('/{purchase}/edit', [PurchaseController::class, 'edit'])
        ->middleware('permission:purchases.edit')
        ->name('edit');

    Route::put('/{purchase}', [PurchaseController::class, 'update'])
        ->middleware('permission:purchases.edit')
        ->name('update');

    Route::post('/{purchase}/cancel', [PurchaseController::class, 'cancel'])
        ->middleware('permission:purchases.delete')
        ->name('cancel');
    Route::get('/supplier/{supplier}/statement', [
        PurchaseController::class,
        'supplierStatement'
    ])
        ->middleware('permission:purchases.view')
        ->name('supplier-statement');

    Route::get('/reports/summary', [PurchaseController::class, 'reports'])
        ->middleware('permission:purchases.view')
        ->name('reports');
});

Route::prefix('purchase-returns')
    ->name('purchase-returns.')
    ->middleware('auth')
    ->group(function () {

        Route::get('/', [PurchaseReturnController::class, 'index'])
            ->middleware('permission:purchases.returns.view')
            ->name('index');

        Route::get('/purchase/{purchase}/create', [PurchaseReturnController::class, 'create'])
            ->middleware('permission:purchases.returns.create')
            ->name('create');

        Route::post('/purchase/{purchase}', [PurchaseReturnController::class, 'store'])
            ->middleware('permission:purchases.returns.create')
            ->name('store');

        Route::get('/{purchaseReturn}', [PurchaseReturnController::class, 'show'])
            ->middleware('permission:purchases.returns.view')
            ->name('show');

        Route::post('/{purchaseReturn}/process', [PurchaseReturnController::class, 'process'])
            ->middleware('permission:purchases.returns.process')
            ->name('process');

        Route::get('/supplier-refunds', [SupplierRefundController::class, 'index'])
            ->middleware('permission:purchases.refunds.view')
            ->name('refunds.index');

        Route::post('/{purchase}/refunds', [SupplierRefundController::class, 'store'])
            ->middleware('permission:purchases.refunds.record')
            ->name('refunds.store');
    });




