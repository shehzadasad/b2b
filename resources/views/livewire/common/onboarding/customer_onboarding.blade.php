<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Auth;
use Stripe\Exception\StripeException;
use App\Models\User;
use App\Models\UserSubscription;
use Stripe\Stripe;

use App\Traits\CustomerIo;

new #[Layout('layouts.app')] class extends Component {
    use CustomerIo;

    public $step = 1;
    public $stepCompleted = 0;
    public $total = 2;

    // public $subscription;
    public $plaid;
    public $quickbook;
    public $userStripeAccountDetail;


    // public $is_subscription = false;
    public $is_plaid = false;
    public $is_quickbook = false;
    public $is_odoo = false;

    public $user;

    public $login_type = 'merchant';

    public $add = false;
    public $company;
    public $show_banking_information = true;
    public $show_ai_information = true;

    public function show_banking_information_handler($val)
    {
        $this->show_banking_information = $val;
    }

    public function show_ai_information_handler($val)
    {
        $this->show_ai_information = $val;
    }

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();

        $this->login_type = $this->user->login_type;


        // $this->subscription = $this->company->activesubscription;
        // if ($this->subscription) {
        //     $this->stepCompleted++;
        //     $this->is_subscription = true;
        // }

        $this->plaid = $this->company->getPlaid;
        if ($this->plaid && @$this->plaid->access_token) {
            updateUserIntegrationConfig($this->company->id, 'plaid', 'completed', true);
            $this->stepCompleted++;
            $this->is_plaid = true;
            $this->show_banking_information = false;
        }

        $this->quickbook = $this->company->getQuickBook;
        if ($this->quickbook) {
            updateUserIntegrationConfig($this->company->id, 'quick_book', 'completed', true);
            $this->stepCompleted++;
            $this->is_quickbook = true;
            $this->show_ai_information = false;
        }


        $this->is_odoo = \App\Models\OdooUserConfiguration::where('company_id', $this->company->id)->exists();
        if ($this->is_odoo) {
            updateUserIntegrationConfig($this->company->id, 'odoo', 'completed', true);
            if (!$this->is_quickbook) {
                $this->stepCompleted++;
                $this->show_ai_information = false;
            }

        }
    }
}; ?>

<div>
    {!! generateBreadcrumb([['name' => 'Onboarding', 'url' => 'merchant.onboarding']], 1) !!}
    <div class="card w-100 border-0 p-0 m-0">
        <div class="card-header border-0 p-0 m-0">
            <div class="w-100 d-flex justify-content-center flex-col">
                <div class="w-100 d-flex gap-2 justify-content-between align-items-center flex-md-row flex-col">
                    <div class="co-heading w-100 text-lg-start text-center">
                        @if ($stepCompleted == $total)
                        Onboarding Completed
                        @else
                        Complete Your Onboarding to Unlock Net Payment Terms (30, 60, 90 Days)
                        @endif
                    </div>
                    @if ($stepCompleted == $total)
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-end align-items-center flex-md-row gap-2 flex-col">
                        <a href="{{ route('customer.invoices.index') }}"
                            class="col-md-auto d-flex justify-content-center align-items-center flex-row gap-2 text-center col-12 invoice-accept-button">
                            <div>
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="M9 10.5L11 12.5L15.5 8M20 21V7.8C20 6.11984 20 5.27976 19.673 4.63803C19.3854 4.07354 18.9265 3.6146 18.362 3.32698C17.7202 3 16.8802 3 15.2 3H8.8C7.11984 3 6.27976 3 5.63803 3.32698C5.07354 3.6146 4.6146 4.07354 4.32698 4.63803C4 5.27976 4 6.11984 4 7.8V21L6.75 19L9.25 21L12 19L14.75 21L17.25 19L20 21Z"
                                        stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                            </div>
                            <div>
                                View Invoices
                            </div>
                        </a>
                        <a href="{{ route('customer.setting.onboarding') }}"
                            class="col-md-auto d-flex justify-content-center align-items-center flex-row gap-2 text-center col-12 invoice-accept-button">
                            <div>
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                        d="M12 2.75C6.89137 2.75 2.75 6.89137 2.75 12C2.75 17.1086 6.89137 21.25 12 21.25C17.1086 21.25 21.25 17.1086 21.25 12C21.25 6.89137 17.1086 2.75 12 2.75ZM1.25 12C1.25 6.06294 6.06294 1.25 12 1.25C17.9371 1.25 22.75 6.06294 22.75 12C22.75 17.9371 17.9371 22.75 12 22.75C6.06294 22.75 1.25 17.9371 1.25 12ZM12 5.25C12.4142 5.25 12.75 5.58579 12.75 6V6.31673C14.3804 6.60867 15.75 7.83361 15.75 9.5C15.75 9.91421 15.4142 10.25 15 10.25C14.5858 10.25 14.25 9.91421 14.25 9.5C14.25 8.82154 13.6859 8.10339 12.75 7.84748V11.3167C14.3804 11.6087 15.75 12.8336 15.75 14.5C15.75 16.1664 14.3804 17.3913 12.75 17.6833V18C12.75 18.4142 12.4142 18.75 12 18.75C11.5858 18.75 11.25 18.4142 11.25 18V17.6833C9.61957 17.3913 8.25 16.1664 8.25 14.5C8.25 14.0858 8.58579 13.75 9 13.75C9.41421 13.75 9.75 14.0858 9.75 14.5C9.75 15.1785 10.3141 15.8966 11.25 16.1525V12.6833C9.61957 12.3913 8.25 11.1664 8.25 9.5C8.25 7.83361 9.61957 6.60867 11.25 6.31673V6C11.25 5.58579 11.5858 5.25 12 5.25ZM11.25 7.84748C10.3141 8.10339 9.75 8.82154 9.75 9.5C9.75 10.1785 10.3141 10.8966 11.25 11.1525V7.84748ZM12.75 12.8475V16.1525C13.6859 15.8966 14.25 15.1785 14.25 14.5C14.25 13.8215 13.6859 13.1034 12.75 12.8475Z"
                                        fill="currentColor" />
                                </svg>
                            </div>
                            <div>
                                View Credit Limit
                            </div>
                        </a>
                    </div>
                    @endif
                </div>

                @if ($stepCompleted != $total)
                <div class="w-100 text-center text-md-start mt-3 alert alert-info" role="alert">
                    You need to connect the following accounts to start your underwriting process, which will enable
                    payment using net terms. Until your underwriting is approved, your current financing limit
                    remains $0. You can still pay invoices using card or ACH, but net terms will be unavailable
                    until the steps below are completed.
                </div>
                @endif

                <div class="progress mt-2" style="height: 35px;">
                    @php
                    $percentage = ($stepCompleted) * 100 / $total;
                    @endphp
                    @if($stepCompleted >0)
                    <div class="progress-bar" role="progressbar" style="width: {{$percentage}}%; background:#17B26A"
                        aria-valuenow="90" aria-valuemin="0" aria-valuemax="100">
                        <span style="color: white; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            Progress - {{ $percentage }}%
                        </span>
                    </div>
                    @else
                    <div class="progress-bar" role="progressbar" style="width: 100%; background:#EEEEEE"
                        aria-valuenow="90" aria-valuemin="0" aria-valuemax="100">
                        <span style="color: black; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            Progress - {{ $percentage }}%
                        </span>
                    </div>
                    @endif

                </div>
            </div>
        </div>
        <div class="card-body px-0">
            <div class="row">
                <div class="col-12 text-center">

                    {{-- <div class="w-100 mb-4 co-main-wrapper">
                        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                            Subscription
                        </div>
                        <div class="w-100 co-main-content-wrapper">
                            <div class="col-12 d-flex justify-content-center align-items-center">
                                <div
                                    class="col-12 co-div-wrapper d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                    <div
                                        class="w-100 d-flex justify-content-start align-items-center flex-col flex-md-row">
                                        <div class="co-image-wrapper">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="70.666" height="60"
                                                viewBox="0 0 48 48" fill="none">
                                                <path
                                                    d="M37.3327 2.6665H10.666C6.24774 2.6665 2.66602 6.24823 2.66602 10.6665V37.3332C2.66602 41.7514 6.24775 45.3332 10.666 45.3332H37.3327C41.751 45.3332 45.3327 41.7514 45.3327 37.3332V10.6665C45.3327 6.24823 41.751 2.6665 37.3327 2.6665Z"
                                                    fill="#635BFF" />
                                                <path fill-rule="evenodd" clip-rule="evenodd"
                                                    d="M22.5873 19.3223C22.5873 18.3069 23.4205 17.9164 24.8004 17.9164C26.7792 17.9164 29.2787 18.5152 31.2575 19.5827V13.4643C29.0965 12.6051 26.9615 12.2666 24.8004 12.2666C19.515 12.2666 16 15.0264 16 19.6348C16 26.8207 25.894 25.6751 25.894 28.7734C25.894 29.971 24.8525 30.3616 23.3944 30.3616C21.2334 30.3616 18.4735 29.4763 16.2864 28.2787V34.4752C18.7078 35.5167 21.1553 35.9593 23.3944 35.9593C28.8101 35.9593 32.5333 33.2776 32.5333 28.6172C32.5073 20.8585 22.5873 22.2384 22.5873 19.3223Z"
                                                    fill="white" />
                                            </svg>
                                        </div>
                                        <div
                                            class="w-100 mt-3 mt-md-0 ms-md-3 d-flex justify-content-md-start justify-content-center align-items-center flex-col">
                                            <div
                                                class="w-100 d-flex justify-content-md-start justify-content-center align-items-center flex-md-row flex-col co-div-heading text-md-start text-center">
                                                <div>
                                                    Stripe
                                                </div>
                                                <div style="font-size: 12px;" class="ms-md-2 mt-2 mt-md-0">
                                                    {!! getSVStatusBadge('Required') !!}
                                                </div>
                                            </div>
                                            <div
                                                class="w-100 co-div-sub-heading mt-2 mt-md-0 text-md-start text-center">
                                                Please select a package to get started on inviting businesses and
                                                creating invoices.
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        class="col-12 col-md-auto mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center">
                                        @if(!$is_subscription)
                                        <a class="col-md-auto connect-button col-12"
                                            href="{{ route('customer.view-subscriptions') }}">
                                            Connect
                                        </a>
                                        @else
                                        <a class="col-md-auto connected-button col-12"
                                            href="{{ route('customer.view-subscriptions') }}">
                                            Connected
                                        </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div> --}}

                    <div class="w-100 mb-4 co-main-wrapper">
                        <div @if (!$show_banking_information) style="border-radius: 12px" @endif
                            class="w-100 d-flex justify-content-between align-items-center flex-row gap-2 co-main-wrapper-2">
                            <div
                                class="w-100 co-main-heading d-flex justify-content-start align-items-start flex-md-row flex-col gap-2">
                                <div class="text-start">
                                    1: Banking Information
                                </div>
                                <div style="font-size: 12px;" class="text-start">
                                    @if (!$is_plaid)
                                    {!! getSVStatusBadge('Required') !!}
                                    @else
                                    {!! getSVStatusBadge('Completed') !!}
                                    @endif
                                </div>
                            </div>
                            <div>
                                @if ($show_banking_information)
                                <svg style="cursor: pointer" wire:click="show_banking_information_handler(false)"
                                    xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M18 15L12 9L6 15" stroke="black" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                @else
                                <svg style="cursor: pointer" wire:click="show_banking_information_handler(true)"
                                    xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M6 9L12 15L18 9" stroke="black" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                @endif
                            </div>
                        </div>
                        @if ($show_banking_information)
                        <div class="w-100 co-main-content-wrapper">
                            <div class="col-12 d-flex justify-content-center align-items-center">
                                <div
                                    class="col-12 co-div-wrapper d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                    <a href="{{ route('integration.plaid') }}"
                                        class="w-100 d-flex justify-content-start align-items-center flex-col flex-md-row">
                                        <div class="co-image-wrapper">
                                            <img style="width: 53pt; height:45pt"
                                                src="{{ url('/assets/images/plaid_img.png') }}" />
                                        </div>
                                        <div
                                            class="w-100 mt-3 mt-md-0 ms-md-3 d-flex justify-content-md-start justify-content-center align-items-center flex-col">
                                            <div
                                                class="w-100 d-flex justify-content-md-start justify-content-center align-items-center flex-md-row flex-col co-div-heading text-md-start text-center">
                                                <div>
                                                    Plaid
                                                </div>
                                            </div>
                                            <div
                                                class="w-100 co-div-sub-heading mt-2 mt-md-0 text-md-start text-center">
                                                Please connect your business's bank account/s through PLAID for
                                                providing data for underwriting
                                            </div>
                                        </div>
                                    </a>
                                    <div
                                        class="col-md-auto col-12 mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center">
                                        @if (!$is_plaid)
                                        <a href="{{ route('integration.plaid') }}"
                                            class="col-md-auto connect-button col-12">
                                            Connect
                                        </a>
                                        @else
                                        <a href="{{ route('integration.plaid') }}"
                                            class="col-md-auto connected-button col-12">
                                            Connected
                                        </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>

                    <div class="w-100 mb-4 co-main-wrapper">
                        <div @if (!$show_ai_information) style="border-radius: 12px" @endif
                            class="w-100 d-flex justify-content-between align-items-center flex-row gap-2 co-main-wrapper-2">
                            <div
                                class="w-100 co-main-heading d-flex justify-content-start align-items-start flex-md-row flex-col gap-2">
                                <div class="text-start">
                                    2: Accounts and Invoices Information
                                </div>
                                <div style="font-size: 12px;" class="text-start">
                                    @if (isset($quickbook->access_token) || $is_odoo)
                                    {!! getSVStatusBadge('Completed') !!}
                                    @else
                                    {!! getSVStatusBadge('Only one required') !!}
                                    @endif
                                </div>
                            </div>
                            <div>
                                @if ($show_ai_information)
                                <svg style="cursor: pointer" wire:click="show_ai_information_handler(false)"
                                    xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M18 15L12 9L6 15" stroke="black" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                @else
                                <svg style="cursor: pointer" wire:click="show_ai_information_handler(true)"
                                    xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M6 9L12 15L18 9" stroke="black" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                @endif
                            </div>
                        </div>
                        @if ($show_ai_information)
                        <div class="w-100 co-main-content-wrapper">
                            <div class="col-12 d-flex justify-content-center flex-col gap-3 align-items-center">
                                <div style="border-bottom:1px solid #EAECF0"
                                    class="col-12 pb-3 co-div-wrapper d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                    <a href="{{ route('quickbook.invoices') }}"
                                        class="w-100 d-flex justify-content-start align-items-center flex-col flex-md-row">
                                        <div class="co-image-wrapper">
                                            <img style="width: 53pt; height:45pt"
                                                src="{{ url('/assets/images/quickBook_img.png') }}" />
                                        </div>
                                        <div
                                            class="w-100 mt-3 mt-md-0 ms-md-3 d-flex justify-content-md-start justify-content-center align-items-center flex-col">
                                            <div
                                                class="w-100 d-flex justify-content-md-start justify-content-center align-items-center flex-md-row flex-col co-div-heading text-md-start text-center">
                                                <div>
                                                    QuickBooks
                                                </div>
                                            </div>
                                            <div
                                                class="w-100 co-div-sub-heading mt-2 mt-md-0 text-md-start text-center">
                                                <span style="font-weight: bold">Increase Your Credit Limit:</span>
                                                Connect your
                                                QuickBooks account to automatically request us to increase your credit
                                                limit.
                                            </div>
                                        </div>
                                    </a>
                                    <div
                                        class="mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center">
                                        @if (!isset($quickbook->access_token))
                                        <a href="{{ route('quickbook.invoices') }}"
                                            class="col-md-auto connect-button col-12">
                                            Connect
                                        </a>
                                        @else
                                        <a href="{{ route('quickbook.invoices') }}"
                                            class="col-md-auto connected-button col-12">
                                            Connected
                                        </a>
                                        @endif

                                    </div>
                                </div>
                                <div
                                    class="col-12 co-div-wrapper d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                    <a href="{{ route('integration.odoo') }}"
                                        class="w-100 d-flex justify-content-start align-items-center flex-col flex-md-row">
                                        <div class="co-image-wrapper">
                                            <img style="width: 53pt; height:45pt"
                                                src="{{ url('/assets/images/odoo_logo.png') }}" />
                                        </div>
                                        <div
                                            class="w-100 mt-3 mt-md-0 ms-md-3 d-flex justify-content-md-start justify-content-center align-items-center flex-col">
                                            <div
                                                class="w-100 d-flex justify-content-md-start justify-content-center align-items-center flex-md-row flex-col co-div-heading text-md-start text-center">
                                                <div>
                                                    Odoo
                                                </div>
                                            </div>
                                            <div
                                                class="w-100 co-div-sub-heading mt-2 mt-md-0 text-md-start text-center">
                                                <span style="font-weight: bold">Increase Your Credit Limit:</span>
                                                Connect your
                                                Odoo account to automatically request us to increase your credit limit.
                                            </div>
                                        </div>
                                    </a>
                                    <div
                                        class="mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center">

                                        @if (!$is_odoo)
                                        <a href="{{ route('integration.odoo') }}"
                                            class="col-md-auto connect-button col-12">
                                            Connect
                                        </a>
                                        @else
                                        <a href="{{ route('integration.odoo') }}"
                                            class="col-md-auto connected-button col-12">
                                            Connected
                                        </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('css')
<style>
    #signUpForm .form-header {
        gap: 5px;
        text-align: center;
        font-size: .9em;
    }

    #signUpForm .form-header .stepIndicator {
        position: relative;
        flex: 1;
        padding-bottom: 30px;
    }

    #signUpForm .form-header .stepIndicator.active {
        font-weight: 600;
    }

    #signUpForm .form-header .stepIndicator.finish {
        font-weight: 600;
        color: #FF007A;
    }

    #signUpForm .form-header .stepIndicator::before {
        content: "";
        position: absolute;
        left: 50%;
        bottom: 0;
        transform: translateX(-50%);
        z-index: 9;
        width: 20px;
        height: 20px;
        background-color: #F2F2F2;
        border-radius: 50%;
        border: 3px solid #FF007A;
    }

    #signUpForm .form-header .stepIndicator.active::before {
        background-color: #F2F2F2;
        border: 3px solid #FF007A;
    }

    #signUpForm .form-header .stepIndicator.finish::before {
        background-color: #FF007A;
        border: 3px solid #FF007A;
    }

    #signUpForm .form-header .stepIndicator::after {
        content: "";
        position: absolute;
        left: 50%;
        bottom: 8px;
        width: 100%;
        height: 3px;
        background-color: #f3f3f3;
    }

    #signUpForm .form-header .stepIndicator.active::after {
        background-color: #a7ede8;
    }

    #signUpForm .form-header .stepIndicator.finish::after {
        background-color: #FF007A;
    }

    #signUpForm .form-header .stepIndicator:last-child:after {
        display: none;
    }
</style>
@endpush