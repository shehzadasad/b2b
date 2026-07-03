@extends('layouts.guest')
@section('content')
@include('auth.includes.heading_and_support_text', [
'heading' => "Welcome to Harvv's B2B Financing Portal",
'supporting_text' => 'Thanks for verification. Please provide the following business information',
])


<form action="{{ route('onboarding.business.info.post', encrypt($onboarding->id)) }}" id="basic_info_form"
    class="mt-4 needs-validation" novalidate method="POST">
    @csrf

    <input type="hidden" id="customer_io_anonymous_id" name="customer_io_anonymous_id">


    <div class="row mt-3">
        <div class="col-md-12 col-xs-12">
            {!! textInputWithoutlabel('Company Name', 'company_name', true, null, 'text', null,
            isset($merchant->business_info->company_name) ? $merchant->business_info->company_name : null) !!}
        </div>
    </div>


    <div class="col-12 mt-3 d-flex justify-content-center align-items-center flex-md-row flex-col">
        <div class="w-100">

            <?php
                
                $options = [];
                for ($i = 1; $i <= 12; $i++) {
                    $options[$i] = date('F', mktime(0, 0, 0, $i, 10, 2024));
                }
                ?>

            <div class="form-group">
                <div class="input-group">
                    <span class="input-group-text">
                        <svg width="18" height="20" viewBox="0 0 18 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M16.5 8.33342H1.5M12.3333 1.66675V5.00008M5.66667 1.66675V5.00008M5.5 18.3334H12.5C13.9001 18.3334 14.6002 18.3334 15.135 18.0609C15.6054 17.8212 15.9878 17.4388 16.2275 16.9684C16.5 16.4336 16.5 15.7335 16.5 14.3334V7.33342C16.5 5.93328 16.5 5.23322 16.2275 4.69844C15.9878 4.22803 15.6054 3.84558 15.135 3.6059C14.6002 3.33341 13.9001 3.33341 12.5 3.33341H5.5C4.09987 3.33341 3.3998 3.33341 2.86502 3.6059C2.39462 3.84558 2.01217 4.22803 1.77248 4.69844C1.5 5.23322 1.5 5.93328 1.5 7.33341V14.3334C1.5 15.7335 1.5 16.4336 1.77248 16.9684C2.01217 17.4388 2.39462 17.8212 2.86502 18.0609C3.3998 18.3334 4.09987 18.3334 5.5 18.3334Z"
                                stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </span>
                    <select class="br-left-0 form-select select-with-icon" name="start_month" id="month">
                        <option value="" disabled selected>Business Start Month</option>
                        @foreach ($options as $key => $option)
                        <option value="{{ $key }}" {{ (( isset($merchant->business_info->start_month) ?
                            $merchant->business_info->start_month : null) == $key) ? 'selected' : '' }} id="{{ $option
                            }}">
                            {{ $option }}
                        </option>
                        {{-- <option value="{{ $key }}" {{ old('start_month') !=null && old('start_month')==$key
                            ? 'selected' : '' }}>{{ $option }}</option> --}}
                        @endforeach
                    </select>
                </div>
            </div>
            @error('start_month')
            <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        <div class="w-100 mt-3 ms-md-2 mt-md-0">
            <?php
            $optionsYear = [];
            for ($i = date('Y'); $i >= 1990; $i--) {
                $optionsYear[$i] = $i;
            }
            ?>

            <div class="form-group">
                <div class="input-group">
                    <span class="input-group-text">
                        <svg width="18" height="20" viewBox="0 0 18 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M16.5 8.33342H1.5M12.3333 1.66675V5.00008M5.66667 1.66675V5.00008M5.5 18.3334H12.5C13.9001 18.3334 14.6002 18.3334 15.135 18.0609C15.6054 17.8212 15.9878 17.4388 16.2275 16.9684C16.5 16.4336 16.5 15.7335 16.5 14.3334V7.33342C16.5 5.93328 16.5 5.23322 16.2275 4.69844C15.9878 4.22803 15.6054 3.84558 15.135 3.6059C14.6002 3.33341 13.9001 3.33341 12.5 3.33341H5.5C4.09987 3.33341 3.3998 3.33341 2.86502 3.6059C2.39462 3.84558 2.01217 4.22803 1.77248 4.69844C1.5 5.23322 1.5 5.93328 1.5 7.33341V14.3334C1.5 15.7335 1.5 16.4336 1.77248 16.9684C2.01217 17.4388 2.39462 17.8212 2.86502 18.0609C3.3998 18.3334 4.09987 18.3334 5.5 18.3334Z"
                                stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </span>
                    <select class="br-left-0 form-select select-with-icon" name="start_year" id="year">
                        <option value="" disabled selected>Business Start year</option>
                        @foreach ($optionsYear as $key => $option)
                        <option value="{{ $key }}" {{ (( isset($merchant->business_info->start_year) ?
                            $merchant->business_info->start_year : null) == $key) ? 'selected' : '' }}
                            id="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @error('start_year')
            <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-12 col-xs-12">
            {!! selectInputWithOutLabel('Business Type', 'business_type', true, $placeholder = null, $business_types ,
            '', isset($merchant->business_info->business_type) ? $merchant->business_info->business_type : null) !!}
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-12 col-xs-12">
            {!! textInputWithoutlabel(
            'Tax ID <small>(9 digits only)</small> ',
            'tax_id',
            true,
            'Tax ID <small>(9 digits only)</small>',
            null,
            'tax_id',
            isset($merchant->business_info->tax_id) ? $merchant->business_info->tax_id : null,
            ['maxlength=10', 'minlength=9', 'pattern' => '\d*', 'inputmode' => 'numeric'],
            ) !!}
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-12 col-xs-12">
            <div class="form-group">
                <div class="input-group">
                    <span class="input-group-text">
                        $
                    </span>
                    <input class="form-control br-left-0 input-with-icon" type="text" name="avg_monthly_spend"
                        id="avg_monthly_spend"
                        value="{{  isset($merchant->business_info->avg_monthly_spend) ? $merchant->business_info->avg_monthly_spend : null }}"
                        placeholder="Average Monthly Spend" />
                </div>
            </div>
            @error('avg_monthly_spend')
            <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-12 col-xs-12">
            <div class="form-group">
                <div class="input-group">
                    <span class="input-group-text">
                        $
                    </span>
                    <input class="form-control br-left-0 input-with-icon" type="text" name="annual_revenue"
                        id="annual_revenue" placeholder="Annual Revenue"
                        value="{{  isset($merchant->business_info->annual_revenue) ? $merchant->business_info->annual_revenue : null }}" />
                </div>
            </div>
            @error('annual_revenue')
            <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-12 col-xs-12 text-center">
            <div class="col-12 mt-4 d-flex gap-3 justify-content-center align-items-center flex-col flex-md-row">
                <a href="{{ route('onboarding.basic.info', encrypt($onboarding->id)) }}"
                    class="w-100 invoice-reject-button text-center" onclick="backBtnClick()">
                    Back
                </a>
                <button type="submit" id="submit-btn" class="w-100 invoice-accept-button">
                    Continue
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('steps')
@include('auth.includes.steps', ['step' => 3])
@endpush
@include('auth.includes.customer_io_tracking')

@push('js')
<script>
    var avgMonthlySpend = document.getElementById('avg_monthly_spend');
        var annualRevenue = document.getElementById('annual_revenue');

        // Function to format number
        function formatNumber(n) {
            // format number 1000000 to $1,234,567
            return n.replace(/\D/g, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }

        // Function to restrict input to only numbers
        function restrictInputToNumbers(e) {
            var charCode = (e.which) ? e.which : e.keyCode;
            if (charCode > 31 && (charCode < 48 || charCode > 57)) {
                e.preventDefault();
            }
        }

        // Add event listeners
        avgMonthlySpend.addEventListener('input', function (e) {
            e.target.value = formatNumber(e.target.value);
        });

        annualRevenue.addEventListener('input', function (e) {
            e.target.value = formatNumber(e.target.value);
        });

        avgMonthlySpend.addEventListener('keypress', restrictInputToNumbers);
        annualRevenue.addEventListener('keypress', restrictInputToNumbers);


    function debounce(func, wait = 2000) { // milliseconds
            let timeout;
            return function(...args) {
                clearTimeout(timeout);
                timeout = setTimeout(() => func.apply(this, args), wait);
            };
        }

        const formattedInput = debounce((field, newValue) => {
            // Validate input, allowing only numbers and decimal point
            newValue = newValue.replace(/[^0-9\.]/g, '');

            // Check if the new value is a valid number or a single decimal point
            if (!isNaN(newValue) || newValue.includes('.') && newValue.length === 1) {
                field.formattedValue = newValue; // Store formatted value for each field
            } else {
                // If invalid, keep the previous formatted value (prevents clearing)
                field.value = field.formattedValue || ""; // Handle initial state
                return; // Exit the function to prevent further processing
            }

            // Parse and format the formatted value
            if (field.formattedValue.length > 0) {
                var number = parseFloat(field.formattedValue);
                number = Math.round(number * 100) / 100; // Round to two decimal places
                field.formattedValue = number.toLocaleString('en-US', {
                    style: 'decimal',
                });
            }

            field.value = field.formattedValue; // Update input field value
        });

        // Select all number fields with the class "formatted-number"
        var inputFields = document.querySelectorAll('.formatted-number');

        for (let i = 0; i < inputFields.length; i++) {
            var field = inputFields[i];
            field.formattedValue = ""; // Initialize formattedValue for each field

            // Handle input events (considering compatibility for older browsers)
            if (field.addEventListener) { // Modern browsers
                field.addEventListener('keydown', function(e) {
                    // Allow backspace, delete, decimal point, and numbers only
                    if ([8, 9, 27, 46].indexOf(e.keyCode) !== -1) {
                        return;
                    }
                    if (isNaN(e.key)) {
                        e.preventDefault(); // Prevent non-numeric input
                    }
                });
                field.addEventListener('input', function(e) {
                    formattedInput(this, this.value);
                });
            } else if (field.attachEvent) { // Older IE browsers
                field.attachEvent('onkeypress', function(e) {
                    var char = String.fromCharCode(e.keyCode || e.charCode);
                    if (!isNaN(char) || char === '.') { // Allow numbers and decimal point
                        formattedInput(this, this.value + char);
                    } else {
                        e.preventDefault(); // Prevent non-numeric input for older browsers
                    }
                });
            }
        }
        document.getElementById('tax_id').addEventListener('input', function() {
            // Remove any non-digit characters
            this.value = this.value.replace(/\D/g, '');
            // Limit to 9 characters
            this.value = this.value.slice(0, 9);
        });

        document.addEventListener('DOMContentLoaded', function() {

            anonymousId = localStorage.getItem('anonymousId');
            // Generate a new anonymous ID if it doesn't exist
            if (!anonymousId) {
                anonymousId = generateUniqueId(); // Implement your unique ID generation logic
                localStorage.setItem('anonymousId', anonymousId);
            }

            document.getElementById('customer_io_anonymous_id').value = anonymousId;

            let attributesArray = [];

            let attributesArrayResult = pullDeviceIpInfo();
            if (attributesArrayResult) {
                attributesArray = attributesArrayResult;
            }

            let event_name = 'RegisterPageStep4BusinessInfo';

            let flag = 'PageView';

            trackCustomerEvent(event_name, attributesArray, flag);


            // Select the element with the class 'tax_id'
            var taxIdInput = document.querySelector('#tax_id');

            // Attach input event listener to the tax ID input field
            taxIdInput.addEventListener('input', function(event) {
                var inputValue = event.target.value;

                // Remove all non-digit characters
                var cleanedValue = inputValue.replace(/\D/g, '');

                // Check if cleaned value has more than 2 characters
                if (cleanedValue.length > 2) {
                    // Insert hyphen after the second digit
                    cleanedValue = cleanedValue.slice(0, 2) + '-' + cleanedValue.slice(2);
                }

                // Set the formatted value back to the input field
                event.target.value = cleanedValue;
            });





        });

        function backBtnClick() {
            /*let event_name = 'back_btn_click';

            let flag = 'AnonymousEvent';

            let attributesArray = {
                'page' : 'RegisterPageStep4BusinessInfo'
            };

            trackCustomerEvent(event_name,attributesArray,flag);*/
        }
</script>
<script>
    function initApollo() {
            var n = Math.random().toString(36).substring(7),
                o = document.createElement("script");
            o.src = "https://assets.apollo.io/micro/website-tracker/tracker.iife.js?nocache=" + n, o.async = !0, o.defer = !
                0,
                o.onload = function() {
                    window.trackingFunctions.onLoad({
                        appId: "663369ec3b5900043a7724e9"
                    })
                },
                document.head.appendChild(o)
        }
        initApollo();
</script>
@endpush