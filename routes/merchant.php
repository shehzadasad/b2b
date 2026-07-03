<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::middleware(['auth', 'checkLoginUserType'])->prefix('merchant')->group(function () {
    //Route::middleware(['auth', 'CheckUserPackage'])->controller(\App\Http\Controllers\Merchant\DashboardController::class)->group(function () {
    Route::middleware('userIntegrationCheck')->group(function () {
        //        Volt::route('dashboard', 'merchant.dashboard')->name('dashboard');
        Volt::route('dashboard', 'common.onboarding.merchant_onboarding')->name('dashboard');

        Volt::route('setting/referral-link', 'merchant.setting.referral-link')->name('setting.api.key');
        Volt::route('setting/white-label', 'merchant.setting.white-label.index')->name('setting.white-label');
        Route::controller(\App\Http\Controllers\Merchant\DashboardController::class)->group(function () {
            Route::get('profile', 'profile')->name('profile');
        });

        Route::prefix('customers')->group(function () {
            Route::get('/', \App\Livewire\Merchant\Customers\Index::class)->name('customers.index');
        });


        Route::prefix('invoices')->group(function () {

            Route::get('/',\App\Livewire\Merchant\Invoices\Index::class)->name('invoices.index');
            Volt::route('detail/{id}', 'merchant.invoices.detail')->name('invoices.detail');
            Route::get('pending', \App\Livewire\Merchant\PendingInvoices\Index::class)->name('invoices.pending');
            Volt::route('add', 'merchant.invoices.add')->name('invoices.add');
            Volt::route('add-new-design', 'merchant.invoices.new_invice_design.add')->name('invoices.add.new.design');
        });
        Route::prefix('invitations')->group(function () {
            Route::get('/', \App\Livewire\Merchant\Invitations\Index::class)->name('merchant.invitations');
        });
    });

    Route::prefix('customers')->group(function () {
        Route::get('pending/invoices', \App\Livewire\Merchant\PendingInvoiceCustomer\Index::class)->name('merchant.customers.pending.invoices');
        Volt::route('pending/invoices/{id}', "merchant.pending-invoice-customer.detail")->name('merchant.customers.pending.invoices.detail');
        Volt::route('pending/invoices/{id}/edit', "merchant.pending-invoice-customer.edit")->name('merchant.customers.pending.invoices.edit');
    });

    Route::prefix('integration')->group(function () {
        volt::route('payment/accounts', 'merchant.integration.payment-accounts')->name('integration.payment.accounts');
        //        volt::route('payment/rainforest', 'merchant.integration.rainforest')->name('integration.payment.rainforest');
    });
    Route::get('invited/by/customers', \App\Livewire\Merchant\InvitedByCustomer\Index::class)->name('merchants.invited.by.customer');


    Volt::route('view-subscriptions', 'common.subscriptions.index')->name('view-subscriptions');
    Volt::route('onboarding', 'common.onboarding.merchant_onboarding')->name('merchant.onboarding');
    Volt::route('setting/onboarding', 'merchant.setting.onboarding')->name('setting.onboarding');
    Volt::route('invoices/link-qbo-invoices', 'merchant.draft-invoices.index')->name('invoices.draft-invoices');
    Volt::route('invoices/link-qbo-invoices/edit-invoice/{id}', 'merchant.draft-invoices.edit_draft_invoices')
    ->name('invoices.edit-draft-invoices');

    Route::prefix('setting')->group(function () {
        Volt::route('profile', 'merchant.setting.profile')->name('setting.profile');
        Volt::route('apikey', 'merchant.setting.api-key.index')->name('merchant.setting.api.key');

    });


});
