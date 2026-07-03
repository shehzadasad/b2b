<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component {
    public $account_type;
    public $remember_me = false;
    public $id;

    public function mount($id)
    {
        try {
            $this->id = $id;
            $user = \App\Models\User::where('id', decrypt($this->id))->first();
            if (!$user) {
                notify()->error('User not found.Please try again');
                $this->redirect(route('login'));
            }
        } catch (\Exception $exception) {
            notify()->error('Please  try again to login.');
            $this->redirect(route('login'));
        }
    }

    public function login(): void
    {
        if (!empty($this->account_type)) {
            $user = \App\Models\User::where('id', decrypt($this->id))->first();
            if ($user) {
                $user->login_type = $this->account_type;
                $user->login_type_remember = $this->remember_me;
                $user->save();
                \Illuminate\Support\Facades\Session::regenerate();
                auth()->loginUsingId($user->id);
                $this->redirectIntended(url($this->account_type . '/dashboard'));
            } else {
                notify()->error('User not found.Please try again');
                $this->redirect(route('login'));
            }
        } else {
            $this->dispatch('alert_pop', 'error', 'Please select an option before login');
        }
    }
}; ?>
<div>


    @include('auth.includes.heading_and_support_text', [
        'heading' => ' Welcome to Harvv’s B2B Financing Portal',
        'supporting_text' => 'Please choose login type',
    ])
    <form wire:submit="login">
        <div class="text-center text-md-center mb-4 mt-md-0">
            <div class="row">

                <div class="col-12 d-flex justify-content-center mt-3">
                    <div class="custom-radio-slider">
                        <input type="radio" id="option2" wire:model="account_type" name="account_type" value="merchant"
                            class="custom-radio-input">
                        <label for="option2" class="custom-radio-label"> Login as
                            Seller/Merchant/Payee</label>

                    </div>
                </div>
                <div class="col-12 d-flex justify-content-center mt-3">
                    <div class="custom-radio-slider">
                        <input type="radio" id="option1" wire:model="account_type" name="account_type"
                            value="customer" class="custom-radio-input">
                        <label for="option1" class="custom-radio-label"> Login as
                            Buyer/Customer/Payor</label>
                    </div>
                </div>
                <div class="col-12">
                    <div class="mt-2">
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" name="rememberMe" id="rememberMe"
                                wire:model="remember_me" />
                            <label class="custom-control-label remember-me-label" for="rememberMe">Remember Me</label>
                        </div>
                    </div>
                </div>


                <div class="col-12 mt-4">

                    <div class="mt-1 d-flex gap-15 justify-content-between">

                        <button wire:click="login" wire:loading.attr="disabled"
                            class="w-100 btn text-center continue-btn">
                            <b wire:loading>
                                <span class="spinner-border spinner-border-sm mr-2" role="status"
                                    aria-hidden="true"></span>
                            </b>
                            <span>Login</span>
                        </button>
                    </div>
                    <p class="text-center mt-2">
                        Login with different account?
                        <a href="{{ route('login') }}" class="sign-in-text">Change Account</a>
                    </p>

                </div>

            </div>
        </div>
    </form>
</div>


@push('css')
    <style>
        .custom-radio-slider {
            display: inline-flex;
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
            overflow: hidden;
        }

        .custom-radio-input {
            display: none;
        }

        .custom-radio-label {
            padding: 0.5rem 1rem;
            margin: 0;
            cursor: pointer;
            background-color: #f8f9fa;
            border: none;
            word-break: break-all;
        }

        .custom-radio-input:checked+.custom-radio-label {
            background-color: #FF007A;
            color: white;
        }
    </style>
@endpush
