<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


Route::controller(\App\Http\Controllers\Merchant\DashboardController::class)->group(function () {
    Route::get('/logout', 'logout')->name('logout');
    Route::get('/switch-account', 'switchAccount')->name('switch.account');
});
Route::controller(\App\Http\Controllers\PDFController::class)->group(function () {
    Route::get('invoice/{uuid}', 'generatePDFInvoice')->name('invoice.pdf.generate');
});

//
Route::middleware(['auth'])->group(function () {
    Volt::route('setting/users', 'common.users.index')->name('setting.users');
});


Route::any('stripe-response', function () {
    dd(request()->all());
})->name('stripe-response');


Route::any('plaid', function () {
    \Illuminate\Support\Facades\Log::info(json_encode(request()->all()));
});

/*
 * COMMAN ROUTES
 * */
Route::middleware(['auth'])->prefix('integration')->group(function () {
    Volt::route('plaid', 'common.integrations.plaid')->name('integration.plaid');
    Volt::route('odoo', 'common.integrations.odoo')->name('integration.odoo');
    Volt::route('odoo-invoices', 'common.integrations.odoo-components.invoices')->name('integration.odoo-invoices');
    Volt::route('odoo-products', 'common.integrations.odoo-components.products')->name('integration.odoo-products');
    Volt::route('odoo-customers', 'common.integrations.odoo-components.customer')->name('integration.odoo-customers');
    Volt::route('odoo-accounts', 'common.integrations.odoo-components.accounts')->name('integration.odoo-accounts');
    Volt::route('odoo-journals', 'common.integrations.odoo-components.journals')->name('integration.odoo-journals');


    Volt::route('qisstpay-oatfi', 'common.integrations.oatfi')->name('integration.oatfi');
    Volt::route('payment-settings', 'common.integrations.payment-settings.index')->name('setting.payment.settings');
    Volt::route('quickbook/invoice', 'common.integrations.quickbook.index')->name('quickbook.invoices');
    Route::prefix('payment-methods')->group(function () {
        Route::get('/', \App\Livewire\Customer\PaymentMethods\Index::class)->name('payment-methods.index');
    });

});


Route::get('choor-rasta/{id}', [\App\Http\Controllers\Auth\MerchantOnboardingController::class, 'choorRasta']);
Route::get('invoicePDF', [\App\Http\Controllers\MainController::class, 'invoicePDF']);

Volt::route('invoice/checkout/process/{uuid}/{method}', 'payment.custom-api.direct_pay_api')->name('custom.api.invoice.checkout.process');

require __DIR__ . '/auth.php';
require __DIR__ . '/merchant.php';
require __DIR__ . '/customer.php';


