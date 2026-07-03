@extends('layouts.guest')
@section('content')

<div class="row justify-content-center">
    <div class="col-md-12">
        <h1 class="sign-in-heading text-center">
            Let's Verify Your Email
        </h1>
        <div class="choose-acc-text text-center">
            Please verify your email by clicking on the verification link sent to
        </div>
    </div>
</div>
<div class="col-12 d-flex justify-content-center align-items-center flex-col flex-md-row gap-2">
    <div class="choose-acc-text">{{$onboarding->email}}</div>
    <div>
        <a style="font-size: 16px" href="{{route('onboarding.account.info',array(encrypt($onboarding->id)))}}"
            class="sign-in-text underline" onclick="changeEmailBtnClick()">Change Email</a>
    </div>
</div>

<form action="{{route('onboarding.verify.email.code.pro',encrypt($onboarding->id))}}" id="basic_info_form"
    class="w-100 needs-validation" novalidate method="POST">
    @csrf

    <input type="hidden" id="customer_io_anonymous_id" name="customer_io_anonymous_id">

    <div class="row mt-4">
        <div class="col-md-12 col-xs-12">
            <div class="col-12 gap-3 flex-col align-items-center mt-2 d-flex justify-content-center">
                <a id="timer" href="{{ route('onboarding.email.verify.code', encrypt($onboarding->id)) }}"
                    onclick="resendCodeBtnClick()" class="w-100 text-center">
                    @if ($timeLeft > 0)
                    00:{{ str_pad($timeLeft, 2, '0', STR_PAD_LEFT) }}
                    @else
                    @if($onboarding->number_email_sends > 0)
                    Resend Email Verification
                    @endif
                    @endif
                </a>
                <a href="{{route('register')}}" {{--
                    href="{{route('onboarding.account.info',array(encrypt($onboarding->id)))}}" --}}
                    class="w-100 invoice-reject-button text-center" onclick="backBtnClick()">
                    Back
                </a>
                {{-- @if($onboarding->number_email_sends==0)
                <a class="col-12 invoice-accept-button"
                    href="{{ route('onboarding.email.verify.code', encrypt($onboarding->id)) }}">Send Code</a>
                @else --}}
                {{-- <button type="submit" class="w-50 btn text-center continue-btn">
                    Verify
                </button> --}}
                {{-- @endif --}}
            </div>
        </div>
    </div>
</form>

@endsection

@include('auth.includes.customer_io_tracking')
@push('js')
<script>
    document.querySelectorAll('.otp-input').forEach(input => {
            input.addEventListener('input', function() {
                // Allow only digits to be entered
                this.value = this.value.replace(/[^0-9]/g, '');

                // Move focus to next input if this one is filled
                if (this.value.length === 1 && this.nextElementSibling) {
                    this.nextElementSibling.focus();
                }
                if (document.querySelectorAll('.otp-input').length ===
                    Array.from(document.querySelectorAll('.otp-input')).filter(input => input.value !== '').length) {
                    // Submit the form if all fields are filled
                    document.getElementById('basic_info_form').submit();
                }
            });

            input.addEventListener('keydown', function(e) {
                // Move focus to previous input on backspace if the current input is empty
                if (e.key === "Backspace" && this.value === '' && this.previousElementSibling) {
                    this.previousElementSibling.focus();
                }
                if (document.querySelectorAll('.otp-input').length ===
                    Array.from(document.querySelectorAll('.otp-input')).filter(input => input.value !== '').length) {
                    // Submit the form if all fields are filled
                    document.getElementById('basic_info_form').submit();
                }
            });

        });

        document.addEventListener('DOMContentLoaded', function () {

            anonymousId = localStorage.getItem('anonymousId');
            // Generate a new anonymous ID if it doesn't exist
            if (!anonymousId) {
                anonymousId = generateUniqueId(); // Implement your unique ID generation logic
                localStorage.setItem('anonymousId', anonymousId);
            }

        document.getElementById('customer_io_anonymous_id').value = anonymousId;

            var timerElement = document.getElementById('timer');
            if (timerElement) {
                var timeLeft = parseInt(timerElement.textContent.trim().substr(3));
                timerElement.classList.add('disabled-button', 'invoice-accept-button');
                var countdown = setInterval(function () {
                    if (timeLeft > 0) {
                        timeLeft--;
                        
                        // Disable the a tag by preventing default and adding the disabled class
                        timerElement.classList.add('invoice-accept-button');
                        timerElement.style.pointerEvents = 'none'; // Disable click event
                        timerElement.textContent = 'Resend Email Verification 00:' + (timeLeft < 10 ? '0' + timeLeft : timeLeft);
                    } else {
                        clearInterval(countdown);
                        
                        // Re-enable the a tag after the countdown
                        timerElement.classList.remove('disabled-button');
                        timerElement.style.pointerEvents = 'auto'; // Re-enable click event
                        timerElement.textContent = 'Resend Email Verification';
                    }
                }, 1000);
            }


            /* customer io */
            let attributesArray = [];

            let attributesArrayResult = pullDeviceIpInfo();
            if(attributesArrayResult){
                attributesArray = attributesArrayResult;
            }

            let event_name = 'RegisterPageStep3VerifyEmailOTP';

            let flag = 'PageView';

            trackCustomerEvent(event_name,attributesArray,flag);
        });

        function changeEmailBtnClick(){
            /*let event_name = 'change_email_btn_click';

            let flag = 'AnonymousEvent';

            let attributesArray = {
                'page' : 'RegisterPageStep3VerifyEmailOTP'
            };

            trackCustomerEvent(event_name,attributesArray,flag);*/
        }

        function backBtnClick(){
            /*let event_name = 'back_btn_click';

            let flag = 'AnonymousEvent';

            let attributesArray = {
                'page' : 'RegisterPageStep3VerifyEmailOTP'
            };

            trackCustomerEvent(event_name,attributesArray,flag);*/
        }

        function resendCodeBtnClick(){
            /*let event_name = 'resend_btn_click';

            let flag = 'AnonymousEvent';

            let attributesArray = {
                'page' : 'RegisterPageStep3VerifyEmailOTP'
            };

            trackCustomerEvent(event_name,attributesArray,flag);*/
        }
</script>
<script>
    function initApollo(){var n=Math.random().toString(36).substring(7),o=document.createElement("script");
            o.src="https://assets.apollo.io/micro/website-tracker/tracker.iife.js?nocache="+n,o.async=!0,o.defer=!0,
                o.onload=function(){window.trackingFunctions.onLoad({appId:"663369ec3b5900043a7724e9"})},
                document.head.appendChild(o)}initApollo();
</script>
@endpush

@push('steps')
@include('auth.includes.steps',['step'=>2])
@endpush