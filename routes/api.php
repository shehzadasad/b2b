<?php

use App\Http\Controllers\MainController;
use App\Http\Controllers\Merchant\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/test1', [\App\Http\Controllers\OdooController::class, 'index']);

Route::post('/post-odoo-user-data', [\App\Http\Controllers\OdooController::class, 'postOdooUserData']);

Route::post('/create-odoo-invoice', [\App\Http\Controllers\OdooController::class, 'createOdooInvoice']);

Route::post('/create-payment-link', [\App\Http\Controllers\OdooController::class, 'createOdooPaymentLink']);

Route::post('/invoice-email-check', [\App\Http\Controllers\OdooController::class, 'invoiceEmailCheck']);

Route::get('/is-user-eligible', [\App\Http\Controllers\OdooController::class, 'isUserEligibleForNetTerms']);

Route::get('/get-payment-link', [\App\Http\Controllers\OdooController::class, 'getPaymentLink']);

Route::get('/get-quotation-info', [\App\Http\Controllers\OdooController::class, 'getQuotationInfo']);


Route::get('/test', [MainController::class, 'testEmail']);
Route::get('/check-job', [MainController::class, 'jobCheck']);

Route::get('/update-customerio-data', [MainController::class, 'updateCustomerIoData']);

Route::get('/quickbook-testing', [MainController::class, 'quickbookTesting']);

Route::post('/customer-io-events', [MainController::class, 'customerIoEvents']);

Route::get('/pull-invoices', [MainController::class, 'pullInvoices']);

Route::post('/webhooks/account-update', [WebhookController::class, 'accountUpdate']);
Route::post('/webhooks/direct-invoice-pay', [WebhookController::class, 'directInvoicePay']);

Route::any('webhook/oatfi', [\App\Http\Controllers\OatfiWebHookController::class, 'oatfiWebhook']);
Route::any('webhook/plaid', [\App\Http\Controllers\PlaidWebhookController::class, 'plaidWebhook'])->name('api.plaid.webhook');
Route::any('webhook/rainforest', [\App\Http\Controllers\RainforstWebhookController::class, 'rainforestWebhook'])->name('api.rainforest.webhook');
Route::any('webhooks/quickbook', [\App\Http\Controllers\QuickBooksController::class, 'QuickBooksWebhook']);
Route::any('webhooks/quickbooktesting/{mid}/{invoice_id}', [\App\Http\Controllers\QuickBooksController::class, 'QuickBooksWebhookTesting']);
Route::any('webhooks/quickbookpayments/{invoice_id}/{action}', [\App\Http\Controllers\QuickBooksController::class, 'QuickBooksWebhookPayments']);

Route::get('company/customer', [\App\Http\Controllers\Api\ApiController::class, 'getCompanyCustomer'])->name('api.get.company.customer');
Route::get('company/odoo/customer', [\App\Http\Controllers\Api\ApiController::class, 'getCompanyOdooCustomer'])->name('api.get.company.odoo.customer');
Route::get('company/quickbook/customer', [\App\Http\Controllers\Api\ApiController::class, 'getCompanyQuickBookCustomer'])->name('api.get.company.quickbook.customer');
Route::get('company/odoo/journal', [\App\Http\Controllers\Api\ApiController::class, 'getCompanyOdooJournal'])->name('api.get.company.odoo.journal');
Route::get('company/odoo/products', [\App\Http\Controllers\Api\ApiController::class, 'getCompanyOdooProducts'])->name('api.get.company.odoo.products');
Route::get('company/quickbook/products', [\App\Http\Controllers\Api\ApiController::class, 'getCompanyQuickBookProducts'])->name('api.get.company.quickbook.products');
Route::get('company/odoo/accounts', [\App\Http\Controllers\Api\ApiController::class, 'getCompanyOdooAccounts'])->name('api.get.company.odoo.accounts');
Route::get('company/odoo/taxes', [\App\Http\Controllers\Api\ApiController::class, 'getCompanyOdooTaxes'])->name('api.get.company.odoo.taxes');
Route::get('company/quickbook/taxes', [\App\Http\Controllers\Api\ApiController::class, 'getCompanyQuickBookTaxes'])->name('api.get.company.quickbook.taxes');


Route::prefix('v1')->group(function () {
    Route::middleware('CheckTokenForCustomApi')->group(function () {
        Route::post('refresh-token', [\App\Http\Controllers\CustomApi\GenerateSessionTokenController::class, 'generateToken'])->name('api.v1.refresh.token');
    });
    Route::middleware('SessionTokenForCustomApi')->group(function () {
        Route::prefix('customers')->group(function () {
            Route::post('onboarding/{id?}', [\App\Http\Controllers\CustomApi\CustomersController::class, 'onboarding'])->name('api.v1.onboarding');
            Route::post('onboarding/{id}/complete', [\App\Http\Controllers\CustomApi\CustomersController::class, 'onboardingComplete'])->name('api.v1.onboarding.complete');
            Route::post('login', [\App\Http\Controllers\CustomApi\CustomersController::class, 'login'])->name('api.v1.customer.login');
            Route::post('detail/{id?}', [\App\Http\Controllers\CustomApi\CustomersController::class, 'getCustomerDetail'])->name('api.v1.customer.detail');
            Route::post('list', [\App\Http\Controllers\CustomApi\CustomersController::class, 'getCustomerList'])->name('api.v1.customer.list');
        });

        Route::prefix('integration')->group(function () {
            Route::post('harvv-financing', [\App\Http\Controllers\CustomApi\IntegrationController::class, 'integrateOatfi'])->name('api.v1.integration.oatfi');
            Route::post('harvv-financing/detail', [\App\Http\Controllers\CustomApi\IntegrationController::class, 'integratedOatfiDetail'])->name('api.v1.integration.oatfi.detail');
            Route::post('harvv-financing/uw-business', [\App\Http\Controllers\CustomApi\IntegrationController::class, 'uwBusiness'])->name('api.v1.integration.oatfi.uw.business');
        });

        Route::prefix('merchant')->group(function () {
            Route::post('invoice/create', [\App\Http\Controllers\CustomApi\MerchantInvoiceController::class, 'createInvoice'])->name('api.v1.merchant.invoice.create');
            Route::post('invoice', [\App\Http\Controllers\CustomApi\MerchantInvoiceController::class, 'getInvoice'])->name('api.v1.merchant.invoice.get');
            Route::post('invoices', [\App\Http\Controllers\CustomApi\MerchantInvoiceController::class, 'invoicesList'])->name('api.v1.merchant.invoices.list');
        });
        Route::prefix('customer')->controller(\App\Http\Controllers\CustomApi\CustomerInvoiceController::class)->group(function () {
            Route::post('invoices', 'invoicesList')->name('api.v1.customer.invoices.list');
            Route::prefix('invoice')->group(function () {
                Route::post('/', 'getInvoice')->name('api.v1.customer.invoice.get');
                Route::post('reject', 'RejectInvoice')->name('api.v1.customer.invoice.reject');
                Route::post('accepted', 'AcceptedInvoice')->name('api.v1.customer.invoice.accepted');
                Route::post('get-payment-methods', 'getPaymentMethods')->name('api.v1.customer.invoice.getpaymentmethods');
                Route::post('direct/pay', 'directPay')->name('api.v1.customer.invoice.directPay');
                Route::post('net-term/terms-conditions', 'applyNetTerms')->name('api.v1.customer.invoice.net-terms.pay');
                Route::post('loan/apply', 'applyloan')->name('api.v1.customer.invoice.apply.loans');
            });
        });
    });

    /*
     *  FOR MERCHANT ONBOARDING/NEW FLOW
     * */

    Route::prefix('services')->group(function () {
        Route::get('get-services', [\App\Http\Controllers\Api\ServicesController::class, 'getServices'])->name('api.v1.services.get');
    });
    Route::prefix('signup/create-account')->controller(\App\Http\Controllers\Api\SignupController::class)->group(function () {
        Route::post('email-password', 'emailPasswordSignup')->name('api.v1.signup.create.account.email.password');
        Route::post('resend-email/{uuid}', 'resendVerificationEmail')->name('api.v1.signup.create.account.resend.email');
        Route::post('change-email/{uuid}', 'changeEmail')->name('api.v1.signup.create.account.change.email');
        Route::post('verify-otp/{uuid}', 'verifyOtp')->name('api.v1.signup.create.account.verify.otp');
        Route::get('get-onboarding/{uuid}', 'getOnboardingData')->name('api.v1.signup.create.account.get.onboarding');
        Route::post('docs-upload/{uuid}', 'fileOrImagesUpload')->name('api.v1.signup.create.account.docs.upload');
        Route::post('save-selected-service/{uuid}', 'saveSelectedService')->name('api.v1.signup.create.account.save.selected.service');
    });

    Route::prefix('third-party')->controller(\App\Http\Controllers\Api\ThirdPartyConfigurationController::class)->group(function () {
        Route::prefix('plaid')->group(function () {
            Route::get('generate-link-token/{uuid}','plaidGenerateLinkToken')->name('api.v1.third-party.plaid.generate-link-token');
            Route::post('plaid-get-access-token/{uuid}','plaidGetAccessToken')->name('api.v1.third-party.plaid.get-access-token');
        });
    });


});
