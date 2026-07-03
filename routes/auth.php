<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
//Route::middleware('guest')->group(function () {


Route::controller(\App\Http\Controllers\Auth\MerchantOnboardingController::class)->group(function () {
    Route::get('/register', 'register')->name('register');
    Route::get('/register/as/{type?}', 'register')->name('register.type');
    Route::post('/register', 'registerPost')->name('register.post');
    Route::get('{username}/{uuid}/signupreferral', 'handleReferral')->name('handleReferral');
    Route::get('onboarding/account-info/{id}', 'accountInfo')->name('onboarding.account.info');
    Route::post('onboarding/account-info/{id}', 'accountInfoPro')->name('onboarding.account.info.post');

    Route::get('onboarding/basic-info/{id}', 'basicInfo')->name('onboarding.basic.info');
    Route::post('onboarding/basic-info/{id}', 'basicInfoPost')->name('onboarding.basic.info.post');

    /*
     * Email verification for registration
     * */
    Route::get('onboarding/verify-email/{id}', 'verifyEmail')->name('onboarding.verify.email');
    Route::get('onboarding/send-code-email/{id}', 'verifyEmailSendPro')->name('onboarding.email.verify.code');
    Route::get('onboarding/verify-email-code/{token}', 'verifyEmailCode')->name('onboarding.verify.email.code.pro');


    /*
     * EOF EMail
     * */

    Route::get('onboarding/business-info/{id}', 'businessInfo')->name('onboarding.business.info');
    Route::post('onboarding/business-info/{id}', 'businessInfoPost')->name('onboarding.business.info.post');


    Route::get('onboarding/address/{id}', 'address')->name('onboarding.address');
    Route::post('onboarding/address/{id}', 'addressPost')->name('onboarding.address.post');

    Route::get('onboarding/apply/{id}', 'applyScreen')->name('onboarding.apply');
    Volt::route('onboarding/thank-you/{id}', 'signup.thank_you')->name('onboarding.thankyou');



    //Quickbooks signup routes
    Route::post('onboarding/connectquickbooks', 'connectQuickbooks')->name('onboarding.quickbooks');
    Route::post('onboarding/connect-quickbooks-from-link', 'connectQuickbooksFromLink')->name('onboarding.quickbooks.from.link');
    Route::get('onboarding/quickbookinfo/{id}', 'quickbookinfo')->name('onboarding.quickbookinfo');
    Route::any('onboarding/quickbookinfo/edit/{id}', 'editQuickbookInfo')->name('onboarding.quickbookinfo.edit');
    Route::put('onboarding/quickbookinfo/update', 'updateQuickbookInfo')->name('onboarding.quickbookinfo.update');
    Route::get('onboarding/set-password/{id}', 'QuickbooksetPassword')->name('onboarding.quickbooksetpassword');
    Route::post('onboarding/quickbookpassword/submit', 'quickbookpassword')->name('onboarding.quickbookpassword.submit');
    Route::get('call-quickbooks/{id}', 'callQuickbooks')->name('onboarding.callQuickbooks');
    Route::get('quickbookRedirect', 'quickbookRedirect')->name('onboarding.quickbookRedirect');






});


/*
 *  FOR LOGIN
 * */

Volt::route('/', 'pages.auth.login')
    ->name('login');
Volt::route('login', 'pages.auth.login')
    ->name('login');

// For Review Screens - Outside Portal

Volt::route('review-details', 'pages.review-screens.review-sign-up')
    ->name('review-details');
Volt::route('edit-details', 'pages.review-screens.edit-details')
    ->name('edit-details');
Volt::route('review-invoice', 'pages.review-screens.review-invoice')
    ->name('review-invoice');
Volt::route('edit-invoice', 'pages.review-screens.edit-invoice')
    ->name('edit-invoice');
Volt::route('setup-password', 'pages.review-screens.setup-password')
    ->name('setup-password');
Volt::route('success', 'pages.review-screens.success-screen')
    ->name('success-screen');

// Finish

Volt::route('login/type/{id}', 'pages.auth.login_type')
    ->name('login.type');

Volt::route('quickbook-disconnect', 'pages.auth.disconnect-quickbook')
    ->name('quickbook-disconnect');





Volt::route('forgot-password', 'pages.auth.forgot-password')
    ->name('password.request');
//
Volt::route('reset-password/{id}', 'pages.auth.reset-password')
    ->name('password.reset');

Volt::route('invite/{id}', 'common.user_join_signup')
    ->name('user.invite');

Route::prefix('invite/by/customer')->group(function () {
    Volt::route('{invite_token}', \App\Livewire\Merchant\InvitedByCustomer\NewInvitation::class)
        ->name('customer.invite.new.merchant');
    Volt::route('{invite_token}/edit', 'merchant.invited-by-customer.edit-new-invitation')
        ->name('customer.invite.new.merchant.edit');
    Volt::route('{invite_token}/invoice', 'merchant.invited-by-customer.new-invitation-review-invoice')
        ->name('customer.invite.new.merchant.review.invoice');
    Volt::route('{invite_token}/invoice/edit', 'merchant.invited-by-customer.new-invitation-edit-invoice')
        ->name('customer.invite.new.merchant.edit.invoice');

    Volt::route('{invite_token}/set-password', 'merchant.invited-by-customer.new-invitation-set-password')
        ->name('customer.invite.new.merchant.set.password');

    Volt::route('{invite_token}/thank-you', 'merchant.invited-by-customer.new-invitation-thank-you')
        ->name('customer.invite.new.merchant.thank.you');
});

Volt::route('invoice/payment/{uuid}', 'payment.index')
    ->name('invoice.payment.index');
Volt::route('invoice/payment/{uuid}/pending', 'payment.pending')->name('invoice.payment.pending');
Volt::route('invoice/payment/{uuid}/apply-for-financing', 'payment.apply_for_financing')->name('invoice.payment.invoice.financing');




//});

//Route::middleware('auth')->group(function () {
//    Volt::route('verify-email', 'pages.auth.verify-email')
//        ->name('verification.notice');
//
//    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
//        ->middleware(['signed', 'throttle:6,1'])
//        ->name('verification.verify');
//
//    Volt::route('confirm-password', 'pages.auth.confirm-password')
//        ->name('password.confirm');
//});
