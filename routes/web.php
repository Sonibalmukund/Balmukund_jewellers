<?php

use App\Http\Controllers\Admin\CatalogItemController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\CustomerOrderController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GalleryController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\KarigarController;
use App\Http\Controllers\Admin\KarigarJobController;
use App\Http\Controllers\Admin\MetalRateController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\RepairJobController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\VendorBillController;
use App\Http\Controllers\Admin\VendorController;
use App\Http\Controllers\Admin\VendorPaymentController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\GalleryController as CustomerGalleryController;
use App\Http\Controllers\Customer\InvoiceController as CustomerInvoiceController;
use App\Http\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Http\Controllers\PublicInvoiceController;
use App\Http\Controllers\PublicPaymentController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): RedirectResponse {
    if (auth()->user()?->role === 'admin') {
        return redirect()->route('admin.dashboard');
    }
    if (auth()->user()?->role === 'customer') {
        return redirect()->route('customer.dashboard');
    }

    return redirect()->route('admin.login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'createAdmin'])->name('admin.login');
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'storeAdmin'])->name('admin.login.store');
    Route::get('/customer/login', [AuthenticatedSessionController::class, 'createCustomer'])->name('customer.login');
    Route::post('/customer/login', [AuthenticatedSessionController::class, 'storeCustomer'])->name('customer.login.store');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/customers/check-duplicate', [CustomerController::class, 'duplicates'])->name('customers.duplicates');
    Route::get('/customers/search', [CustomerController::class, 'search'])->name('customers.search');
    Route::post('/customers/inline', [CustomerController::class, 'storeInline'])->name('customers.inline.store');
    Route::resource('customers', CustomerController::class)->except('destroy');
    Route::get('/items/{item}/preview', [CatalogItemController::class, 'preview'])->name('items.preview');
    Route::resource('items', CatalogItemController::class)->except('show');
    Route::get('/vendors/search', [VendorController::class, 'search'])->name('vendors.search');
    Route::post('/vendors/inline', [VendorController::class, 'storeInline'])->name('vendors.inline.store');
    Route::resource('vendors', VendorController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('purchases', PurchaseController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/customer-orders/{customerOrder}/photo', [CustomerOrderController::class, 'photo'])->name('customer-orders.photo');
    Route::patch('/customer-orders/{customerOrder}/status', [CustomerOrderController::class, 'updateStatus'])->name('customer-orders.status');
    Route::resource('customer-orders', CustomerOrderController::class)->parameters(['customer-orders' => 'customerOrder'])->only(['index', 'create', 'store', 'show']);
    Route::get('/karigars/search', [KarigarController::class, 'search'])->name('karigars.search');
    Route::post('/karigars/inline', [KarigarController::class, 'storeInline'])->name('karigars.inline.store');
    Route::resource('karigars', KarigarController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/karigar-jobs/{karigarJob}/photo', [KarigarJobController::class, 'photo'])->name('karigar-jobs.photo');
    Route::patch('/karigar-jobs/{karigarJob}', [KarigarJobController::class, 'update'])->name('karigar-jobs.update');
    Route::resource('karigar-jobs', KarigarJobController::class)->parameters(['karigar-jobs' => 'karigarJob'])->only(['index', 'create', 'store', 'show']);
    Route::get('/repairs/{repair}/{type}/photo', [RepairJobController::class, 'photo'])->name('repairs.photo');
    Route::patch('/repairs/{repair}', [RepairJobController::class, 'update'])->name('repairs.update');
    Route::resource('repairs', RepairJobController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/vendor-bills/{vendorBill}/preview', [VendorBillController::class, 'preview'])->name('vendor-bills.preview');
    Route::patch('/vendor-bills/{vendorBill}/review', [VendorBillController::class, 'review'])->name('vendor-bills.review');
    Route::resource('vendor-bills', VendorBillController::class)->parameters(['vendor-bills' => 'vendorBill'])->only(['index', 'create', 'store', 'show']);
    Route::post('/purchases/{purchase}/payments', [VendorPaymentController::class, 'store'])->name('vendor-payments.store');
    Route::get('/metal-rates', [MetalRateController::class, 'index'])->name('metal-rates.index');
    Route::post('/metal-rates', [MetalRateController::class, 'store'])->name('metal-rates.store');
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/payments/pending', [PaymentController::class, 'pending'])->name('payments.pending');
    Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}/print', [PaymentController::class, 'print'])->name('payments.print');
    Route::get('/payments/{payment}/pdf', [PaymentController::class, 'pdf'])->name('payments.pdf');
    Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/payments/{payment}/allocations', [PaymentController::class, 'allocate'])->name('payments.allocate');
    Route::post('/payments/{payment}/reverse', [PaymentController::class, 'reverse'])->name('payments.reverse');
    Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.index');
    Route::post('/gallery/folders', [GalleryController::class, 'storeFolder'])->name('gallery.folders.store');
    Route::patch('/gallery/folders/{folder}', [GalleryController::class, 'updateFolder'])->name('gallery.folders.update');
    Route::delete('/gallery/folders/{folder}', [GalleryController::class, 'destroyFolder'])->name('gallery.folders.destroy');
    Route::post('/gallery/images', [GalleryController::class, 'storeImages'])->name('gallery.images.store');
    Route::get('/gallery/images/{image}/preview', [GalleryController::class, 'preview'])->name('gallery.images.preview');
    Route::patch('/gallery/images/{image}', [GalleryController::class, 'updateImage'])->name('gallery.images.update');
    Route::delete('/gallery/images/{image}', [GalleryController::class, 'destroyImage'])->name('gallery.images.destroy');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/{type}', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
});

Route::middleware(['auth', 'role:customer', 'customer.profile'])->prefix('customer')->name('customer.')->group(function (): void {
    Route::get('/dashboard', CustomerDashboardController::class)->name('dashboard');
    Route::get('/invoices', [CustomerInvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/{invoice}/print', [CustomerInvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/pdf', [CustomerInvoiceController::class, 'pdf'])->name('invoices.pdf');
    Route::get('/invoices/{invoice}', [CustomerInvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/payments', [CustomerPaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}/print', [CustomerPaymentController::class, 'print'])->name('payments.print');
    Route::get('/payments/{payment}/pdf', [CustomerPaymentController::class, 'pdf'])->name('payments.pdf');
    Route::get('/payments/{payment}', [CustomerPaymentController::class, 'show'])->name('payments.show');
    Route::get('/gallery', [CustomerGalleryController::class, 'index'])->name('gallery.index');
    Route::get('/gallery/images/{image}/preview', [CustomerGalleryController::class, 'preview'])->name('gallery.images.preview');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('signed')->group(function (): void {
    Route::get('/verify/invoice/{invoice}', [PublicInvoiceController::class, 'verify'])->name('public.invoices.verify');
    Route::get('/shared/invoice/{invoice}/pdf', [PublicInvoiceController::class, 'pdf'])->name('public.invoices.pdf');
    Route::get('/shared/payment/{payment}/pdf', [PublicPaymentController::class, 'pdf'])->name('public.payments.pdf');
});
