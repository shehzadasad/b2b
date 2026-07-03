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
    public $total = 4;

    public $subscription;
    public $plaid;
    public $quickbook;
    public $userStripeAccountDetail;

    public $is_subscription = false;
    public $is_plaid = false;
    public $is_quickbook = false;
    public $is_odoo = false;
    public $is_rainforest = false;
    public $show_subscription = true;
    public $show_payment_method = true;
    public $show_banking_information = true;
    public $show_ai_information = true;

    public function show_subscription_handler($val)
    {
        $this->show_subscription = $val;
    }

    public function show_payment_method_handler($val)
    {
        $this->show_payment_method = $val;
    }

    public function show_banking_information_handler($val)
    {
        $this->show_banking_information = $val;
    }

    public function show_ai_information_handler($val)
    {
        $this->show_ai_information = $val;
    }

    public $user;

    public $login_type = 'merchant';

    public $add = false;
    public $company;

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();

        $this->login_type = $this->user->login_type;

        $this->subscription = $this->company->activesubscription;
        if ($this->subscription) {
            $this->stepCompleted++;
            $this->is_subscription = true;
            $this->show_subscription = false;
        }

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
        $this->rainforestConnect = \App\Models\UserRainForestConnect::where('company_id', $this->company->id)->first();
        if ($this->rainforestConnect) {
            if ($this->rainforestConnect->rain_forest_merchant_status == 'active' && $this->rainforestConnect->rain_forest_merchant_application_status == 'completed') {
                updateUserIntegrationConfig($this->company->id, 'rainforest', 'completed', true);
                $this->stepCompleted++;
                $this->is_rainforest = true;
                $this->show_payment_method = false;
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
                        Complete Your Onboarding to Start Invoicing and Unlock Net Payment Terms
                        @endif
                    </div>
                    @if ($stepCompleted == $total)
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-end align-items-center flex-md-row gap-2 flex-col">
                        <a href="{{ route('invoices.add') }}"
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
                                Create Invoice
                            </div>
                        </a>
                        <a href="{{ route('customers.index') }}"
                            class="col-md-auto text-center d-flex justify-content-center align-items-center flex-row gap-2 col-12 invoice-accept-button">
                            <div>
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="M22 21V19C22 17.1362 20.7252 15.5701 19 15.126M15.5 3.29076C16.9659 3.88415 18 5.32131 18 7C18 8.67869 16.9659 10.1159 15.5 10.7092M17 21C17 19.1362 17 18.2044 16.6955 17.4693C16.2895 16.4892 15.5108 15.7105 14.5307 15.3045C13.7956 15 12.8638 15 11 15H8C6.13623 15 5.20435 15 4.46927 15.3045C3.48915 15.7105 2.71046 16.4892 2.30448 17.4693C2 18.2044 2 19.1362 2 21M13.5 7C13.5 9.20914 11.7091 11 9.5 11C7.29086 11 5.5 9.20914 5.5 7C5.5 4.79086 7.29086 3 9.5 3C11.7091 3 13.5 4.79086 13.5 7Z"
                                        stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                            </div>
                            <div>
                                Invite Customer
                            </div>
                        </a>
                    </div>
                    @endif
                </div>

                @if ($stepCompleted != $total)
                <div class="w-100 text-center text-md-start mt-3 alert alert-info" role="alert">
                    To start invoicing and inviting buyers, please choose a subscription package. You can enable
                    card
                    and ACH payments by completing the Rainforest application. To offer net terms (30, 60, 90 days),
                    connect your banking and accounting tools (Plaid, QuickBooks, Odoo) to complete underwriting.
                    Until
                    approved, your financing limit remains $0, and net terms will not be available.
                </div>
                @endif

                <div class="progress mt-2" style="height: 35px;">
                    @php
                    $percentage = ($stepCompleted * 100) / $total;
                    @endphp
                    @if ($stepCompleted > 0)
                    <div class="progress-bar" role="progressbar" style="width: {{ $percentage }}%; background:#17B26A"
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

                    <div class="w-100 mb-4 co-main-wrapper">
                        <div @if (!$show_subscription) style="border-radius: 12px" @endif
                            class="w-100 d-flex justify-content-between align-items-center flex-row gap-2 co-main-wrapper-2">
                            <div
                                class="w-100 co-main-heading d-flex justify-content-start align-items-center flex-row gap-2">
                                <span>
                                    1: Subscription
                                </span>
                                <span style="font-size: 12px;">
                                    @if (!$is_subscription)
                                    {!! getSVStatusBadge('Required') !!}
                                    @else
                                    {!! getSVStatusBadge('Completed') !!}
                                    @endif
                                </span>
                            </div>
                            <div>
                                @if ($show_subscription)
                                <svg style="cursor: pointer" wire:click="show_subscription_handler(false)"
                                    xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M18 15L12 9L6 15" stroke="black" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                @else
                                <svg style="cursor: pointer" wire:click="show_subscription_handler(true)"
                                    xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M6 9L12 15L18 9" stroke="black" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                @endif
                            </div>
                        </div>
                        @if ($show_subscription)
                        <div class="w-100 co-main-content-wrapper">
                            <div class="col-12 d-flex justify-content-center align-items-center">
                                <div
                                    class="col-12 co-div-wrapper d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                    <a href="{{ route('view-subscriptions') }}"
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
                                            </div>
                                            <div
                                                class="w-100 co-div-sub-heading mt-2 mt-md-0 text-md-start text-center">
                                                Please select a package to get started on inviting businesses and
                                                creating invoices.
                                            </div>
                                        </div>
                                    </a>
                                    <div
                                        class="col-12 col-md-auto mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center">
                                        @if (!$is_subscription)
                                        <a class="col-md-auto connect-button col-12"
                                            href="{{ route('view-subscriptions') }}">
                                            Connect
                                        </a>
                                        @else
                                        <a class="col-md-auto connected-button col-12"
                                            href="{{ route('view-subscriptions') }}">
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
                        <div @if (!$show_payment_method) style="border-radius: 12px" @endif
                            class="w-100 d-flex justify-content-between align-items-center flex-row gap-2 co-main-wrapper-2">
                            <div
                                class="w-100 co-main-heading d-flex justify-content-start align-items-center flex-row gap-2">
                                <span>
                                    2: Payment Method
                                </span>
                                <span style="font-size: 12px;">
                                    @if (!$is_rainforest)
                                    {!! getSVStatusBadge('Required') !!}
                                    @else
                                    {!! getSVStatusBadge('Completed') !!}
                                    @endif
                                </span>
                            </div>
                            <div>
                                @if ($show_payment_method)
                                <svg style="cursor: pointer" wire:click="show_payment_method_handler(false)"
                                    xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M18 15L12 9L6 15" stroke="black" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                @else
                                <svg style="cursor: pointer" wire:click="show_payment_method_handler(true)"
                                    xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M6 9L12 15L18 9" stroke="black" stroke-width="2" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                @endif
                            </div>
                        </div>
                        @if ($show_payment_method)
                        <div class="w-100 co-main-content-wrapper">
                            <div class="col-12 d-flex justify-content-center align-items-center">
                                <div
                                    class="col-12 co-div-wrapper d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                    <a href="{{ route('integration.payment.accounts') }}"
                                        class="w-100 d-flex justify-content-start align-items-center flex-col flex-md-row">
                                        <div class="co-image-wrapper">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="70.666" height="60"
                                                viewBox="0 0 48 48" fill="none">
                                                <path
                                                    d="M37.3333 2.66699H10.6667C6.24841 2.66699 2.66669 6.24872 2.66669 10.667V37.3337C2.66669 41.7519 6.24842 45.3337 10.6667 45.3337H37.3334C41.7516 45.3337 45.3334 41.7519 45.3334 37.3337V10.667C45.3334 6.24871 41.7516 2.66699 37.3333 2.66699Z"
                                                    fill="#094D42" />
                                                <path fill-rule="evenodd" clip-rule="evenodd"
                                                    d="M36.5694 12.7374L25.7922 23.7611V23.7633C25.747 23.8026 25.7107 23.8512 25.6858 23.9058C25.661 23.9604 25.6482 24.0197 25.6482 24.0796V34.15C25.6482 34.1988 25.6578 34.2471 25.6765 34.2922C25.6953 34.3372 25.7227 34.3782 25.7572 34.4126C25.7918 34.4471 25.8328 34.4744 25.8779 34.4929C25.923 34.5115 25.9714 34.521 26.0202 34.5209H33.5217C33.6192 34.5204 33.7158 34.5392 33.806 34.5762C33.8963 34.6131 33.9783 34.6675 34.0475 34.7362C34.1167 34.8049 34.1717 34.8865 34.2093 34.9765C34.2469 35.0664 34.2664 35.1629 34.2667 35.2604C34.2664 35.3579 34.2469 35.4544 34.2093 35.5444C34.1717 35.6343 34.1167 35.716 34.0475 35.7847C33.9783 35.8534 33.8963 35.9077 33.806 35.9447C33.7158 35.9816 33.6192 36.0004 33.5217 36H15.1939C15.0964 36.0004 14.9998 35.9816 14.9095 35.9447C14.8193 35.9077 14.7372 35.8534 14.668 35.7847C14.5989 35.716 14.5439 35.6343 14.5063 35.5444C14.4687 35.4544 14.4492 35.3579 14.4489 35.2604C14.449 35.1628 14.4684 35.0662 14.506 34.9761C14.5435 34.8861 14.5985 34.8043 14.6677 34.7355C14.7369 34.6667 14.819 34.6122 14.9093 34.5752C14.9996 34.5382 15.0963 34.5193 15.1939 34.5198H23.4382C23.511 34.5198 23.5822 34.4984 23.643 34.4583C23.7037 34.4182 23.7513 34.361 23.7798 34.2941C23.8083 34.2271 23.8164 34.1532 23.8032 34.0816C23.79 34.01 23.756 33.9439 23.7055 33.8915L14.0071 23.9902C13.9618 23.9509 13.9255 23.9023 13.9006 23.8477C13.8758 23.7931 13.863 23.7338 13.8631 23.6738L12 12.8923C12 12.529 12.4309 12.3382 12.7047 12.5749L24.9894 23.2899C25.2402 23.508 25.6308 23.3324 25.6308 23.0008V12.6621C25.6308 12.2956 25.9285 12 26.2972 12H36.2901C36.6807 12 36.8639 12.48 36.5694 12.7374Z"
                                                    fill="white" />
                                            </svg>
                                        </div>
                                        <div
                                            class="w-100 mt-3 mt-md-0 ms-md-3 d-flex justify-content-md-start justify-content-center align-items-center flex-col">
                                            <div
                                                class="w-100 d-flex justify-content-md-start justify-content-center align-items-center flex-md-row flex-col co-div-heading text-md-start text-center">
                                                <div>
                                                    Rainforest Pay - Offer Card & ACH Payment Options
                                                </div>
                                            </div>
                                            <div
                                                class="w-100 co-div-sub-heading mt-2 mt-md-0 text-md-start text-center">
                                                Please complete your Rainforest application to be able to pass
                                                processing fees to the customer with a click of a button
                                            </div>
                                        </div>
                                    </a>
                                    <div
                                        class="col-md-auto col-12 mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center">
                                        @if (!$is_rainforest)
                                        <a href="{{ route('integration.payment.accounts') }}"
                                            class="col-md-auto connect-button col-12">
                                            Connect
                                        </a>
                                        @else
                                        <a href="{{ route('integration.payment.accounts') }}"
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
                        <div @if (!$show_banking_information) style="border-radius: 12px" @endif
                            class="w-100 d-flex justify-content-between align-items-center flex-row gap-2 co-main-wrapper-2">
                            <div
                                class="w-100 co-main-heading d-flex justify-content-start align-items-start flex-md-row flex-col gap-2">
                                <div class="text-start">
                                    3: Banking Information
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
                                    4: Accounts and Invoices Information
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
                                                <span style="font-weight: bold">Complete Your Underwriting:</span>
                                                In order to finish your underwriting and reconcile your payments
                                                automatically, please connect your QuickBooks account.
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
                                                <span style="font-weight: bold">Complete Your Underwriting:</span>
                                                In order to finish your underwriting and reconcile your payments
                                                automatically, please connect your Odoo account.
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