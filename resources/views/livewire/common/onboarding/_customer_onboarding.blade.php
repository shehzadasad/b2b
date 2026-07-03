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
    public $total = 4;

    public $subscription;
    public $plaid;
    public $quickbook;
    public $userStripeAccountDetail;

    public $user;
    public $hide_next = false;

    public $login_type = 'merchant';

    public $add = false;
    public $company;

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();

        $this->login_type = $this->user->login_type;
        $step = request()->get('step');
        if ($step > 0) {
            $this->step = $step;
        }
        if ($step == 1) {
            $this->subscription = $this->company->activesubscription;
            if (!$this->subscription && !$this->user->allow_user) {
                $this->hide_next = false;
            }
        } elseif ($step == 2) {
            $this->plaid = $this->company->getPlaid;
            if (!$this->plaid || !isset($this->company->getPlaid->access_token)) {
                $this->hide_next = true;
            }
            if ($this->plaid && @$this->plaid->access_token) {
                updateUserIntegrationConfig($this->company->id, 'plaid', 'completed', true);
                $this->hide_next = false;
            }
        } elseif ($step == 3) {
            $this->quickbook = $this->company->getQuickBook;
            if (!$this->quickbook) {
                $this->hide_next = true;
            }
            if ($this->quickbook) {
                updateUserIntegrationConfig($this->company->id, 'quick_book', 'completed', true);
                $this->hide_next = false;
            }
        }
    }

    public function nextStep()
    {
        if ($this->step < $this->total) {
            $this->step = $this->step + 1;
            $this->redirect(route('customer.onboarding', ['step' => $this->step]));
        }
    }

    public function backStep()
    {
        if ($this->step > 1) {
            $this->step = $this->step - 1;
            $this->redirect(route('customer.onboarding', ['step' => $this->step]));
        }
    }
}; ?>

<div>
    {!! generateBreadcrumb([['name' => 'Onboarding', 'url' => 'customer.onboarding']], 1) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0">
            <div class="w-100 d-flex justify-content-center flex-lg-row flex-col">
                <div style="font-size: 30px;
                    font-style: normal;
                    font-weight: 600;
                    color:#101828"
                    class="w-100 text-lg-start text-center">
                    @if ($step == 1)
                        Subscription
                    @elseif($step == 2)
                        Integrate Plaid Account
                    @elseif($step == 3)
                        Integrate QuickBook Account
                    @else
                        Onboarding Summary
                    @endif
                </div>
                <div
                    class="w-100 gap-2 mt-3 mt-lg-0 d-flex justify-content-lg-end justify-content-center align-items-center flex-lg-row flex-col">
                    @if ($step != 1)
                        <a style="border-radius: 8px;
                            padding: 10px 16px;
                            border: 1px solid #D0D5DD;
                            background:#FFF;
                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                            color:#344054;
                            font-size: 16px;
                            font-weight: 600;"
                            href="javscript:void(0)" wire:click="backStep"
                            class="col-12 col-lg-3 d-flex justify-content-center align-items-center flex-row">
                            <i class="fas fa-chevron-left me-1"></i>
                            Back
                        </a>
                    @endif
                    @if ($step < $total)
                        @if (!$hide_next || $user->allow_user)
                            <a style="border-radius: 8px;
                                padding: 10px 16px;
                                border: 1px solid #FF007A;
                                background:#FF007A;
                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                color:#fff;
                                font-size: 16px;
                                font-weight: 600;"
                                href="javscript:void(0)" wire:click="nextStep"
                                class="col-12 col-lg-3 d-flex justify-content-center align-items-center flex-row">
                                Next
                                <i class="fas fa-chevron-right ms-1"></i>
                            </a>
                        @endif
                    @endif
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-12 text-center">
                    @if ($step == 1)
                        @if (!$this->subscription)
                            <div class="mb-3 col-12 d-flex justify-content-center align-items-center flex-col">
                                <div style="border-radius: 8px;
                                                border: 1px solid #EAECF0;
                                                background: #FFF;
                                                padding: 16px"
                                    class="col-12 d-flex justify-content-center align-items-center flex-col">

                                    <div style="color:#475467;
                                                    font-size: 16px;
                                                    font-weight: 400;"
                                        class="col-12 text-center">
                                        You have to subscribe to our package, please click on the button
                                        below to view packages.
                                    </div>

                                    <a style="border-radius: 8px;
                                                padding: 10px 16px;
                                                border: 1px solid #FF007A;
                                                background:#FF007A;
                                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                                color:#fff;
                                                font-size: 16px;
                                                font-weight: 600;"
                                        class="col-md-auto mt-3 col-12"
                                        href="{{ route('customer.view-subscriptions') }}">
                                        Subscribe Now
                                    </a>
                                </div>
                            </div>
                        @else
                            <div class="mb-3 col-12 d-flex justify-content-center align-items-center flex-col">
                                <div style="border-radius: 8px;
                                                border: 1px solid #EAECF0;
                                                background: #FFF;
                                                padding: 16px"
                                    class="col-12 d-flex justify-content-center align-items-center flex-col">

                                    <div style="color:#475467;
                                                    font-size: 16px;
                                                    font-weight: 400;"
                                        class="col-12 text-center">
                                        You are already subscribed to our package, please click on the button
                                        below to view your subscription.
                                    </div>

                                    <a style="border-radius: 8px;
                                                padding: 10px 16px;
                                                border: 1px solid #FF007A;
                                                background:#FF007A;
                                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                                color:#fff;
                                                font-size: 16px;
                                                font-weight: 600;"
                                        class="col-md-auto mt-3 col-12"
                                        href="{{ route('customer.view-subscriptions') }}">
                                        View Subscription
                                    </a>
                                </div>
                            </div>
                        @endif
                    @elseif($step == 2)
                        @if (!$this->plaid)
                            <div class="col-12 mb-4 d-flex justify-content-center align-items-center">
                                <div style="padding: 16px 10px;
                                            border-radius: 8px;
                                            border: 1px solid #EAECF0;
                                            background: #FFF;"
                                    class="col-12 d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                    <div
                                        class="w-100 d-flex justify-content-start align-items-center flex-col flex-md-row">
                                        <div
                                            style="border-radius: 8px;
                                                    border: 1px solid #EAECF0;
                                                    background: #FFF;
                                                    padding: 2px;
                                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);">
                                            <img style="width: 50pt; height:45pt"
                                                src="{{ url('/assets/images/plaid_img.png') }}" />
                                        </div>
                                        <div
                                            class="w-100 mt-3 mt-md-0 ms-md-3 d-flex justify-content-md-start justify-content-center align-items-center flex-col">
                                            <div style="color: #344054;
                                                        font-size: 16px;
                                                        font-weight: 600;"
                                                class="w-100 text-md-start text-center">
                                                Plaid Account
                                            </div>
                                            <div style="overflow: hidden;
                                                        color:#475467;
                                                        font-size: 14px;
                                                        font-weight: 400;"
                                                class="w-100 text-md-start text-center">
                                                Streamline software projects, sprints, tasks, and bug tracking.
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        class="w-100 mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center">
                                        <a style="border-radius: 8px;
                                                border: 1px solid #FF007A;
                                                background: #FFF;
                                                padding: 8px 12px;
                                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                                color:#FF007A;
                                                font-size: 14px;
                                                font-weight: 600;"
                                            class="col-md-auto col-12" href="{{ route('integration.plaid') }}">
                                            Connect Now
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="mb-3 col-12 d-flex justify-content-center align-items-center flex-col">
                                <div style="border-radius: 8px;
                                        border: 1px solid #EAECF0;
                                        background: #FFF;
                                        padding: 16px"
                                    class="col-12 d-flex justify-content-center align-items-center flex-col">

                                    <div style="color:#475467;
                                            font-size: 16px;
                                            font-weight: 400;"
                                        class="col-12 text-center">
                                        You have already integrated Plaid Account, please click on the button
                                        below to view your integration.
                                    </div>

                                    <a style="border-radius: 8px;
                                        padding: 10px 16px;
                                        border: 1px solid #FF007A;
                                        background:#FF007A;
                                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                        color:#fff;
                                        font-size: 16px;
                                        font-weight: 600;"
                                        class="col-md-auto mt-3 col-12" href="{{ route('integration.plaid') }}">
                                        View Integration
                                    </a>
                                </div>
                            </div>
                        @endif
                    @elseif($step == 3)
                        @if (!$this->quickbook)
                            <div class="col-12 mb-4 d-flex justify-content-center align-items-center">
                                <div style="padding: 16px 10px;
                                        border-radius: 8px;
                                        border: 1px solid #EAECF0;
                                        background: #FFF;"
                                    class="col-12 d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                    <div
                                        class="w-100 d-flex justify-content-start align-items-center flex-col flex-md-row">
                                        <div
                                            style="border-radius: 8px;
                                                border: 1px solid #EAECF0;
                                                background: #FFF;
                                                padding: 2px;
                                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);">
                                            <img style="width: 50pt; height:45pt"
                                                src="{{ url('/assets/images/quickBook_img.png') }}" />
                                        </div>
                                        <div
                                            class="w-100 mt-3 mt-md-0 ms-md-3 d-flex justify-content-md-start justify-content-center align-items-center flex-col">
                                            <div style="color: #344054;
                                                    font-size: 16px;
                                                    font-weight: 600;"
                                                class="w-100 text-md-start text-center">
                                                QuickBook
                                            </div>
                                            <div style="overflow: hidden;
                                                    color:#475467;
                                                    font-size: 14px;
                                                    font-weight: 400;"
                                                class="w-100 text-md-start text-center">
                                                Link pull requests and automate workflows.
                                            </div>
                                        </div>
                                    </div>
                                    <div
                                        class="w-100 mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center">
                                        <a style="border-radius: 8px;
                                            border: 1px solid #FF007A;
                                            background: #FFF;
                                            padding: 8px 12px;
                                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                            color:#FF007A;
                                            font-size: 14px;
                                            font-weight: 600;"
                                            class="col-md-auto col-12" href="{{ route('quickbook.invoices') }}">
                                            Connect Now
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @else
                            <div class="mb-3 col-12 d-flex justify-content-center align-items-center flex-col">
                                <div style="border-radius: 8px;
                                    border: 1px solid #EAECF0;
                                    background: #FFF;
                                    padding: 16px"
                                    class="col-12 d-flex justify-content-center align-items-center flex-col">

                                    <div style="color:#475467;
                                        font-size: 16px;
                                        font-weight: 400;"
                                        class="col-12 text-center">
                                        You have already integrated QuickBook Account, please click on the button
                                        below to view your integration.
                                    </div>

                                    <a style="border-radius: 8px;
                                       padding: 10px 16px;
                                       border: 1px solid #FF007A;
                                       background:#FF007A;
                                       box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                       color:#fff;
                                       font-size: 16px;
                                       font-weight: 600;"
                                        class="col-md-auto mt-3 col-12" href="{{ route('quickbook.invoices') }}">
                                        View Integration
                                    </a>
                                </div>
                            </div>
                        @endif
                    @else
                        @foreach (json_decode($company->integration_json, true) as $key => $config)
                            <div class="col-12 mb-4 d-flex justify-content-center align-items-center flex-col">
                                <div style="padding: 16px 10px;
                                    border-radius: 8px;
                                    border: 1px solid #EAECF0;
                                    background: #FFF;"
                                    class="col-12 d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                    <div
                                        class="w-100 d-flex justify-content-md-start justify-content-center align-items-center flex-col flex-md-row">
                                        <div
                                            style="color: #344054;
                                        font-size: 16px;
                                        font-weight: 600;">
                                            {{ ucwords(str_replace('_', ' ', $key)) }}
                                        </div>
                                        <div class="mt-3 mt-md-0 ms-md-2">
                                            @if ($config['completed'])
                                                {!! getSVStatusBadge('completed') !!}
                                            @else
                                                {!! getSVStatusBadge('remaining') !!}
                                            @endif
                                        </div>
                                    </div>
                                    <div
                                        class="w-100 mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center">
                                        <a style="border-radius: 8px;
                                        border: 1px solid #FF007A;
                                        background: #FFF;
                                        padding: 8px 12px;
                                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                        color:#FF007A;
                                        font-size: 14px;
                                        font-weight: 600;"
                                            class="col-md-auto col-12"
                                            href="{{ route('customer.onboarding', ['step' => $config['step']]) }}">
                                            Go to Step
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        {{-- <div class="row">

                                <div class="col-sm-6 offset-3">
                                    <div class="card mt-3">
                                        <div class="card-header d-flex justify-content-between">
                                            <div>
                                                {{ ucwords(str_replace('_', ' ', $key)) }}
                                                @if ($config['completed'])
                                                    <i class="text-success fas fa-check-circle"></i>
                                                @else
                                                    <i class="text-danger fas fa-times-circle"></i>
                    @endif
                                            </div>
                                            <a class="btn btn-primary btn-xs"
                                                >Go
                                                To Step</a>
                                        </div>
                                    </div>
                                </div>

                        </div> --}}
                    @endif

                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <div id="signUpForm">
                        <!-- start step indicators -->
                        <div class="form-header d-flex justify-content-around mb-4">
                            <span
                                class="stepIndicator {{ $step >= 1 ? ($step == 1 ? 'active' : 'finish') : '' }}">Subscription</span>
                            <span
                                class="stepIndicator {{ $step >= 2 ? ($step == 2 ? 'active' : 'finish') : '' }}">Plaid
                                Connect</span>
                            <span
                                class="stepIndicator {{ $step >= 3 ? ($step == 3 ? 'active' : 'finish') : '' }}">QuickBook
                                Connect</span>
                            <span class="stepIndicator {{ $step == $total ? 'finish' : '' }}">Finish</span>
                        </div>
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
