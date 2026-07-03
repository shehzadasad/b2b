@extends('layouts.registerNew')
@section('content')
<div style="overflow: auto" class="container-fluid p-0 m-0 vh-100 d-flex align-items-center">
    <div class="row w-100 h-100 p-0 m-0">
        <div style="background: #F9FAFB"
            class="col-12 col-md-5 d-flex align-items-center justify-content-center flex-col gap-4 p-4">
            <img class="logo-qp" src="{{url('/assets/img/brand/qp.png')}}" />

            <div class="w-100 d-flex pb-0 mb-0 justify-content-center align-items-center flex-col">
                <div class="w-100 pb-0 mb-0 d-flex justify-content-center align-items-center flex-col text-center">
                    <h1 class="w-100 sign-in-heading text-center">
                        Welcome to Harvv’s B2B Financing Portal
                    </h1>
                    <div class="col-md-9 col-12 choose-acc-text text-center">
                        Are you signing up as a Buyer or Seller? Choose one or sign up using a business integration
                        tool.
                    </div>
                </div>
            </div>

            <div class="tab-wrapper w-100 d-flex justify-content-center align-items-center flex-row gap-3">
                <button class="tab-active2 w-100 gap-2 d-flex justify-content-center align-items-center" id="sellerBtn">
                    <div>
                        Seller
                    </div>
                    <svg class="mt-1" data-bs-toggle="tooltip" data-bs-placement="bottom"
                        title="Create and manage invoices, accept payments, and access financing options for your business. Seller can behave as buyer by default."
                        xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 17 16" fill="none">
                        <path
                            d="M8.5 14C5.1862 14 2.5 11.3138 2.5 8C2.5 4.6862 5.1862 2 8.5 2C11.8138 2 14.5 4.6862 14.5 8C14.5 11.3138 11.8138 14 8.5 14ZM7.9 9.8V11H9.1V9.8H7.9ZM7.9 5V8.6H9.1V5H7.9Z"
                            fill="currentColor" />
                    </svg>
                </button>
                <button class="tab-non-active2 w-100 gap-2 d-flex justify-content-center align-items-center"
                    id="buyerBtn">
                    <div>
                        Buyer
                    </div>
                    <svg class="mt-1" data-bs-toggle="tooltip" data-bs-placement="bottom"
                        title="Pay your invoices on time and access financing options."
                        xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 17 16" fill="none">
                        <path
                            d="M8.5 14C5.1862 14 2.5 11.3138 2.5 8C2.5 4.6862 5.1862 2 8.5 2C11.8138 2 14.5 4.6862 14.5 8C14.5 11.3138 11.8138 14 8.5 14ZM7.9 9.8V11H9.1V9.8H7.9ZM7.9 5V8.6H9.1V5H7.9Z"
                            fill="currentColor" />
                    </svg>
                </button>
            </div>

            <p class="w-100 have-acc-text">
                Already have an account? <a href="{{ route('login') }}" class="sign-in-text">Sign in</a>
            </p>

            <div class="w-100">
                <?php
                    if (!isset($step)) {
                        $step = 1;
                    }

                    $tiksvg = ' <svg
                            width="25"
                            height="24"
                            viewBox="0 0 25 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <path
                                d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                                fill="#FF007A"
                            />
                            <path
                                d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                                stroke="#FF007A"
                                stroke-width="1.5"
                            />
                            <path
                                fill-rule="evenodd"
                                clip-rule="evenodd"
                                d="M17.8107 7.39016L10.6507 14.3002L8.75073 12.2702C8.40073 11.9402 7.85073 11.9202 7.45073 12.2002C7.06073 12.4902 6.95073 13.0002 7.19073 13.4102L9.44073 17.0702C9.66073 17.4102 10.0407 17.6202 10.4707 17.6202C10.8807 17.6202 11.2707 17.4102 11.4907 17.0702C11.8507 16.6002 18.7207 8.41016 18.7207 8.41016C19.6207 7.49016 18.5307 6.68016 17.8107 7.38016V7.39016Z"
                                fill="white"
                            />
                        </svg>';
                ?>

                <footer class="footer-wrapper m-0 p-0">
                    <div class="d-flex flex-row justify-content-between align-items-center">
                        <!-- Step 1 -->
                        <div
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                @if ($step > 1)
                                {!! $tiksvg !!}
                                @else
                                <p class="{{ $step == 1 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                                @endif
                                <p class="{{ $step >= 1 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                            </div>
                            <p
                                class="{{ $step >= 1 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                                STEP 1
                            </p>
                            <p
                                class="{{ $step >= 1 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text text-center">
                                Setup
                                <br>
                                Credentials
                            </p>
                        </div>

                        <!-- Step 2 -->
                        <div style="margin-left: 20pt"
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                @if ($step > 2)
                                {!! $tiksvg !!}
                                @else
                                <p class="{{ $step == 2 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                                @endif
                                <p class="{{ $step >= 2 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                            </div>
                            <p
                                class="{{ $step >= 2 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                                STEP 2
                            </p>
                            <p
                                class="text-center {{ $step >= 2 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                                Email
                                <br>
                                Verification
                            </p>
                        </div>

                        <!-- Step 3 -->
                        <div style="margin-left: 20pt"
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                @if ($step > 3)
                                {!! $tiksvg !!}
                                @else
                                <p class="{{ $step == 3 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                                @endif
                                <p class="{{ $step >= 3 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                            </div>
                            <p
                                class="{{ $step >= 3 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                                STEP 3
                            </p>
                            <p
                                class="text-center {{ $step >= 3 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                                Business
                                <br>
                                Information
                            </p>
                        </div>

                        <!-- Step 4 -->
                        <div style="margin-left: 20pt"
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                @if ($step > 4)
                                {!! $tiksvg !!}
                                @else
                                <p class="{{ $step == 4 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                                @endif
                                <p style="right: -80px !important; width:54px !important"
                                    class="{{ $step >= 4 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                            </div>
                            <p
                                class="{{ $step >= 4 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                                STEP 4
                            </p>
                            <p
                                class="text-center {{ $step >= 4 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                                Contact
                                <br>
                                Information
                            </p>
                        </div>

                        <!-- Step 5 -->
                        <div style="margin-left: 20pt"
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                @if ($step > 5)
                                {!! $tiksvg !!}
                                @else
                                <p class="{{ $step == 5 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                                @endif
                            </div>
                            <p
                                class="{{ $step >= 5 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                                STEP 5
                            </p>
                            <p
                                class="text-center {{ $step >= 5 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                                Review
                                <br>
                                Information
                            </p>
                        </div>
                    </div>
                </footer>
            </div>

        </div>

        <div
            class="col-12 col-md-7 d-flex align-items-center flex-col justify-content-center gap-2 py-4 px-4 py-md-4 px-md-5">
            <form class="col-12" id="registrationForm" action="{{ route('register.post') }}" id="registerForm"
                method="POST">
                @csrf
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <h3 class="w-100 sign-in-heading text-md-start text-center">Sign Up</h3>
                    <input type="hidden" name="account_type" value="" id="account_type">
                    <input type="hidden" name="merchant_token" value="{{ request()->get('token') }}">
                    <input type="hidden" name="ref_id" value="{{ request()->get('ref_id') }}">
                    <input type="hidden" name="pending_invoice_id" value="{{ request()->get('pending_invoice_id') }}">
                    <input type="hidden" id="apiResponseInput" name="apiResponse" value="">
                    <input type="hidden" id="customer_io_anonymous_id" name="customer_io_anonymous_id"
                        wire:model="customer_io_anonymous_id">
                        <input type="hidden" id="query_param" name="query_param" value="{{ request()->get('q') }}">
                        <input type="hidden" id="ignore_email" name="ignore_email" value="{{ request()->get('ignore_email') }}">
                    <input type="hidden" name="user_type" value="{{ $type }}">
                    <div class="w-100">
                        <label for="email" style="font-size: 14px; font-weight: 600; color:#344054">Email:</label>
                        {!! textInputWithoutlabel('Email', 'email', $required = true,
                        $placeholder = 'Enter your email...',
                        'email' , null,$email) !!}
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center align-items-start flex-md-row flex-col gap-md-3 gap-2">
                        <div class="w-100">
                            <label for="password"
                                style="font-size: 14px; font-weight: 600; color:#344054">Password:</label>
                            {!! textInputWithoutlabel(
                            'Password',
                            'password',
                            $required = true,
                            $placeholder = 'Enter password...',
                            'password',
                            ) !!}
                        </div>
                        <div class="w-100">
                            <label for="password_confirmation" style="font-size: 14px; font-weight: 600; color:#344054">
                                Confirm Password:
                            </label>
                            {!! textInputWithoutlabel(
                            'Confirm Password',
                            'password_confirmation',
                            $required = true,
                            $placeholder = 'Confirm password...',
                            'password',
                            ) !!}
                        </div>
                    </div>
                </div>
                @unless (isset($hideCaptcha) && $hideCaptcha)
                <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                    <div class="w-100 mt-2 text-start">
                        <img src="{{ captcha_src() }}" alt="captcha" style="height: 40pt">
                    </div>
                    <div class="w-100 mt-2">
                        <label style="font-size: 14px; font-weight: 600; color:#344054" class="w-100 text-start"
                            for="recaptcha">
                            Recaptcha Verification:
                        </label>
                        <input type="text" name="captcha" class="form-control @error('captcha') is-invalid @enderror"
                            placeholder="Please Insert Captcha">
                        @error('captcha')
                        <div class="invalid-feedback">Incorrect captcha</div>
                        @enderror
                    </div>
                </div>
                @endunless
                <div class="w-100 d-flex justify-content-start gap-2 align-items-center flex-row">
                    <input name="term-and_conditions" class="form-check-input" type="checkbox" checked>
                    <div style="margin-top: 7pt;" class="form-label">
                        By continuing you agree to our
                        <a class="sign-in-text" target="_blank" href="https://harvv.com/terms-and-conditions">
                            Terms of Service.
                        </a>
                    </div>
                </div>

                <button type="button" class="mt-2 w-100 invoice-accept-button" id="continue-btn">Continue</button>

                <div class="mb-2 mt-2 w-100 d-flex justify-content-between align-items-center flex-row gap-2">
                    <div class="w-100" style="background: #E2E4E9; height:1px">

                    </div>
                    <div class="or-heading">
                        Or
                    </div>
                    <div class="w-100" style="background: #E2E4E9; height:1px">

                    </div>

                </div>

                <div class="col-12 d-flex justify-content-center align-items-center">
                    <svg style="cursor: pointer" id="qbo-signup-btn" width="201" height="48" viewBox="0 0 201 48"
                        fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M0 4C0 1.79086 1.79086 0 4 0H197C199.209 0 201 1.79086 201 4V44C201 46.2091 199.209 48 197 48H4C1.79086 48 0 46.2091 0 44V4Z"
                            fill="#0077C5" />
                        <path
                            d="M30.4805 18C29.4005 16.98 27.7805 16.48 26.3605 16.48C23.8005 16.48 21.1805 17.76 21.1805 20.64C21.1805 23.28 23.0405 24.12 24.7605 24.66C26.5405 25.22 28.0205 25.64 28.0205 27.12C28.0205 28.64 26.6405 29.22 25.4605 29.22C24.3405 29.22 23.0605 28.62 22.3605 27.66L20.5605 29.34C21.6805 30.66 23.5805 31.36 25.4205 31.36C28.2005 31.36 30.5805 29.88 30.5805 26.84C30.5805 24.06 28.2605 23.26 26.4405 22.7C24.8405 22.2 23.7405 21.82 23.7405 20.52C23.7405 19.14 25.0805 18.58 26.2405 18.58C27.2405 18.58 28.3005 19.1 28.8405 19.8L30.4805 18ZM33.0249 31H35.4249V21.4H33.0249V31ZM32.6849 18.14C32.6849 18.9 33.3249 19.58 34.2049 19.58C35.0849 19.58 35.7649 18.96 35.7649 18.14C35.7649 17.32 35.0849 16.7 34.2049 16.7C33.3249 16.7 32.6849 17.38 32.6849 18.14ZM45.8165 21.4V22.84H45.7765C45.0765 21.68 43.8165 21.12 42.4765 21.12C39.5765 21.12 37.7765 23.38 37.7765 26.16C37.7765 28.88 39.6365 31.16 42.5165 31.16C43.8365 31.16 44.9565 30.66 45.6565 29.72H45.6965V30.42C45.6965 32.32 44.9765 33.72 42.6565 33.72C41.4565 33.72 40.2165 33.24 39.2965 32.36L37.9165 34.22C39.1565 35.24 41.1165 35.8 42.6765 35.8C46.4165 35.8 48.0965 33.6 48.0965 30.14V21.4H45.8165ZM42.9765 23.08C44.7165 23.08 45.8165 24.48 45.8165 26.14C45.8165 27.74 44.7365 29.18 42.9565 29.18C41.2365 29.18 40.2165 27.66 40.2165 26.14C40.2165 24.44 41.2365 23.08 42.9765 23.08ZM50.9732 31H53.3732V25.72C53.3732 24.44 54.0932 23.12 55.6132 23.12C57.1532 23.12 57.4132 24.54 57.4132 25.68V31H59.8132V25C59.8132 23.04 58.7732 21.12 56.2732 21.12C54.8532 21.12 53.7132 21.98 53.2932 22.94H53.2532V21.4H50.9732V31ZM67.6538 31H70.0538V21.4H67.6538V31ZM67.3138 18.14C67.3138 18.9 67.9538 19.58 68.8338 19.58C69.7138 19.58 70.3938 18.96 70.3938 18.14C70.3938 17.32 69.7138 16.7 68.8338 16.7C67.9538 16.7 67.3138 17.38 67.3138 18.14ZM72.9654 31H75.3654V25.72C75.3654 24.44 76.0854 23.12 77.6054 23.12C79.1454 23.12 79.4054 24.54 79.4054 25.68V31H81.8054V25C81.8054 23.04 80.7654 21.12 78.2654 21.12C76.8454 21.12 75.7054 21.98 75.2854 22.94H75.2454V21.4H72.9654V31ZM91.586 31H94.026L96.186 24.28H96.226L98.406 31H100.846L104.166 21.4H101.666L99.626 28.28H99.586L97.506 21.4H94.946L92.886 28.28H92.846L90.846 21.4H88.246L91.586 31ZM105.72 31H108.12V21.4H105.72V31ZM105.38 18.14C105.38 18.9 106.02 19.58 106.9 19.58C107.78 19.58 108.46 18.96 108.46 18.14C108.46 17.32 107.78 16.7 106.9 16.7C106.02 16.7 105.38 17.38 105.38 18.14ZM111.332 23.32V27.8C111.332 29.64 111.912 31.2 114.452 31.2C114.992 31.2 115.632 31.1 116.052 30.94L115.972 29.06C115.692 29.2 115.272 29.26 114.952 29.26C113.892 29.26 113.692 28.64 113.692 27.78V23.32H116.092V21.4H113.692V18.62H111.332V21.4H109.652V23.32H111.332ZM123.169 21.12C121.749 21.12 120.689 21.94 120.309 22.74H120.269V15.88H117.869V31H120.269V25.76C120.269 24.48 121.009 23.18 122.529 23.18C124.069 23.18 124.309 24.58 124.309 25.72V31H126.709V25C126.709 23.04 125.669 21.12 123.169 21.12ZM134.628 31H137.148V16.84H134.628V31ZM140.153 31H142.553V25.72C142.553 24.44 143.273 23.12 144.793 23.12C146.333 23.12 146.593 24.54 146.593 25.68V31H148.993V25C148.993 23.04 147.953 21.12 145.453 21.12C144.033 21.12 142.893 21.98 142.473 22.94H142.433V21.4H140.153V31ZM152.094 23.32V27.8C152.094 29.64 152.674 31.2 155.214 31.2C155.754 31.2 156.394 31.1 156.814 30.94L156.734 29.06C156.454 29.2 156.034 29.26 155.714 29.26C154.654 29.26 154.454 28.64 154.454 27.78V23.32H156.854V21.4H154.454V18.62H152.094V21.4H150.414V23.32H152.094ZM167.35 21.4H164.95V26.68C164.95 27.96 164.23 29.28 162.71 29.28C161.17 29.28 160.91 27.86 160.91 26.72V21.4H158.51V27.4C158.51 29.36 159.55 31.28 162.05 31.28C163.47 31.28 164.61 30.42 165.03 29.46H165.07V31H167.35V21.4ZM170.271 31H172.671V21.4H170.271V31ZM169.931 18.14C169.931 18.9 170.571 19.58 171.451 19.58C172.331 19.58 173.011 18.96 173.011 18.14C173.011 17.32 172.331 16.7 171.451 16.7C170.571 16.7 169.931 17.38 169.931 18.14ZM175.883 23.32V27.8C175.883 29.64 176.463 31.2 179.003 31.2C179.543 31.2 180.183 31.1 180.603 30.94L180.523 29.06C180.243 29.2 179.823 29.26 179.503 29.26C178.443 29.26 178.243 28.64 178.243 27.78V23.32H180.643V21.4H178.243V18.62H175.883V21.4H174.203V23.32H175.883Z"
                            fill="white" />
                    </svg>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
@include('auth.includes.customer_io_tracking')
@push('js')
<script>
    function setFormAction(actionUrl) {
        document.getElementById('registrationForm').action = actionUrl;
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('continue-btn').addEventListener('click', function(event) {
            setFormAction('{{ route('register.post') }}');
            document.getElementById('registrationForm').submit();
        });


        document.getElementById('qbo-signup-btn').addEventListener('click', function(event) {
            setFormAction('{{ route('onboarding.quickbooks') }}');
             document.getElementById('registrationForm').submit();
        });
    });


    document.addEventListener('DOMContentLoaded', function() {

 const sellerBtn = document.getElementById('sellerBtn');
    const buyerBtn = document.getElementById('buyerBtn');
    const accountTypeInput = document.getElementById('account_type');

    function toggleActiveButton(clickedBtn, otherBtn, value) {
        clickedBtn.classList.add('tab-active2');
        clickedBtn.classList.remove('tab-non-active2');
        otherBtn.classList.add('tab-non-active2');
        otherBtn.classList.remove('tab-active2');
        accountTypeInput.value = value;
    }

    @if (isset($type) && $type === 'customer')
        accountTypeInput.value = 'customer';
        toggleActiveButton(buyerBtn, sellerBtn, 'customer');
    @else
        accountTypeInput.value = 'merchant';
        toggleActiveButton(sellerBtn, buyerBtn, 'merchant');
    @endif

    sellerBtn.addEventListener('click', () => {
        toggleActiveButton(sellerBtn, buyerBtn, 'merchant');
    });

    buyerBtn.addEventListener('click', () => {
        toggleActiveButton(buyerBtn, sellerBtn, 'customer');
    });

let anonymousId = localStorage.getItem('anonymousId');
// Generate a new anonymous ID if it doesn't exist
if (!anonymousId) {
    anonymousId = generateUniqueId(); // Implement your unique ID generation logic
    localStorage.setItem('anonymousId', anonymousId);
}

const customerIoAnonymousIdInput = document.getElementById('customer_io_anonymous_id');
customerIoAnonymousIdInput.value = anonymousId;

let attributesArray = [];

let attributesArrayResult = pullDeviceIpInfo();
if (attributesArrayResult) {
    attributesArray = attributesArrayResult;
}


// Function to fetch IP location and handle form submission
fetch('https://api.geoapify.com/v1/ipinfo?apiKey=cbcf40f228ad46d7a71f2b746cb76bcc')
    .then(response => response.json())
    .then(data => {
        //console.log('IP DATA',data);
        // Convert the entire data object to a JSON string
        const apiResponseJson = JSON.stringify(data);
        const apiResponseInput = document.getElementById('apiResponseInput');
        apiResponseInput.value = apiResponseJson;
        // Extract country information from the response
        country = data.country.name;

        // Display IP location (optional)
        console.log(`User is located in ${country}`);

        let event_name = 'RegisterPageStep1';

        let flag = 'PageView';
        //if (country.toLowerCase() === 'united states') {
      //  trackCustomerEvent(event_name, attributesArray, flag);
        // }

        let attributesObject = {};


        let event_name2 = 'sign_up_started';

        let flag2 = 'AnonymousEvent';
        //if (country.toLowerCase() === 'united states') {
       // trackCustomerEvent(event_name2, attributesObject, flag2);
        //}


    })
    .catch(error => {
        console.error('Error fetching IP location:', error);
        // Handle error (e.g., fallback behavior or display message)
        alert('Error fetching IP location. Please try again later.');
    });

// Add click event listener to the button
document.getElementById('continue-btn').addEventListener('click', function(event) {
    event.preventDefault();

    let anonymousId = localStorage.getItem('anonymousId');
    // Generate a new anonymous ID if it doesn't exist
    if (!anonymousId) {
        anonymousId = generateUniqueId(); // Implement your unique ID generation logic
        localStorage.setItem('anonymousId', anonymousId);
    }


    if (country.toLowerCase() === 'united states') {

        document.getElementById('registerForm').submit();
    } else {
        document.getElementById('registerForm').submit();
    }
});

});

</script>
@endpush
