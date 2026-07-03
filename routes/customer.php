<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::middleware(['auth', 'checkLoginUserType'])->prefix('customer')->group(function () {
    Route::middleware('userIntegrationCheck')->group(function () {

//        Volt::route('dashboard', 'customer.dashboard')->name('customer.dashboard');
        Volt::route('dashboard', 'common.onboarding.customer_onboarding')->name('customer.dashboard');

        Volt::route('setting/white-label', 'merchant.setting.white-label.index')->name('customer.setting.white-label');

        Route::controller(\App\Http\Controllers\Merchant\DashboardController::class)->group(function () {
            Route::get('profile', 'profile')->name('customer.profile');
        });

        Route::get('merchants', \App\Livewire\Customer\Merchants\Index::class)->name('merchants.index');
        Route::get('merchants/invited', \App\Livewire\Customer\Merchants\InvitedByCustomer\Index::class)->name('customer.merchants.invited');
        Volt::route('merchants/add', 'customer.merchants.new_merchant')->name('merchants.add');

        Route::prefix('invoices')->group(function () {
            Route::get('/', \App\Livewire\Customer\Invoices\Index::class)->name('customer.invoices.index');
            Volt::route('detail/{id}', 'customer.invoices.detail')->name('customer.invoices.detail');
            Volt::route('add', 'customer.invoices.add')->name('customer.invoices.add');
            Volt::route('pending', \App\Livewire\Customer\PendingInvoices\Index::class)->name('customer.invoices.pending');
            Volt::route('pending/seller', \App\Livewire\Customer\PendingInvoiceSeller\Index::class)->name('customer.pending.invoice.seller');
            Volt::route('create/for-seller', 'customer.invoices.create')->name('customer.create.invoice.for.seller');
            Volt::route('invite/seller', 'customer.invoices.merchant.new_merchant_with_invoice')->name('customer.merchant.invoice.invite');
            Volt::route('invite/seller/{invite_token}', 'customer.invoices.merchant.create_invoice_existing_merchant')->name('customer.merchant.invoice.invite.create');
        });
        Route::prefix('invitations')->group(function () {
            Route::get('/', \App\Livewire\Customer\Invitations\Index::class)->name('customer.invitations');
        });


    });
    Volt::route('onboarding', 'common.onboarding.customer_onboarding')->name('customer.onboarding');
    Volt::route('subscription', 'common.subscriptions.index')->name('customer.view-subscriptions');
    Volt::route('setting/onboarding', 'merchant.setting.onboarding')->name('customer.setting.onboarding');


});
