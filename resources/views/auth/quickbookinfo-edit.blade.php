@extends('layouts.reviewBuyer')

@section('content')
<!-- Form for editing company data -->
<form action="{{ route('onboarding.quickbookinfo.update') }}" class="w-100" method="POST">
    @csrf
    @method('PUT')
    <div class="d-flex justify-content-center align-items-center col-12">
        <div class="col-12 col-md-9 col-lg-8 col-xl-7 d-flex justify-content-center align-items-center flex-col">
            <div class="rs1-heading w-100 text-center">
                This information will be used to create an account for you.
            </div>

            <div class="rs1-wrapper w-100 mt-4">
                <div class="w-100 rs1-account-details text-center">
                    Edit Account Details
                </div>


                <input type="hidden" name="company_id"
                    value="{{ old('company_id', $company_data['company_id'] ?? '') }}">
                <input type="hidden" name="user_id"
                    value="{{ !empty($company_data['user_id']) ? $company_data['user_id'] : '' }}">
                <input type="hidden" id="customer_io_anonymous_id" name="customer_io_anonymous_id"
                    wire:model="customer_io_anonymous_id"
                    value="{{ !empty($company_data['customer_io_anonymous_id']) ? $company_data['customer_io_anonymous_id'] : '' }}">

                @php
                $options = [];
                for ($i = 1; $i <= 12; $i++) { $options[$i]=date('F', mktime(0, 0, 0, $i, 10, 2024)); } $optionsYear=[];
                    for ($i=date('Y'); $i>= 1990; $i--) {
                    $optionsYear[$i] = $i;
                    }
                    @endphp

                    <div
                        class="rs1-details-wrapper d-flex justify-content-center align-items-center flex-col gap-3 w-100">

                        <div
                            class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                            <div class="w-100">
                                <label for="f_name" class="form-label">First Name</label>
                                {!! textInputWithoutlabel('First Name', "first_name", $required = true, $placeholder =
                                null , null , null , isset($company_data['first_name']) ? $company_data['first_name'] :
                                null) !!}
                            </div>

                            <div class="w-100 ms-md-3 mt-3 mt-md-0">
                                <label for="l_name" class="form-label">Last Name</label>
                                {!! textInputWithoutlabel('Last Name',"last_name", $required = true, $placeholder = null
                                , null , null , isset($company_data['last_name']) ? $company_data['last_name'] : null)
                                !!}
                            </div>

                        </div>

                        <div class="col-12">
                            <label for="email" class="form-label">Email Address</label>
                            {!! textInputWithoutlabel('Email', 'email', $required = true, $placeholder = null,
                            'email',null, $company_data['email']) !!}
                        </div>

                        <div class="col-12">
                            <label for="phone" class="form-label">Phone Number</label>
                            <div wire:ignore class="w-100">
                                <input name="phone_number"
                                    class="form-control w-100 @error('phone_number') is-invalid @enderror" id="phone"
                                    type="text" placeholder="Enter Phone Number" required
                                    value="{{isset($company_data['phone_number']) ? $company_data['phone_number'] : ''}}">
                            </div>
                            <input type="hidden" name="full_number" value="" id="full_number">
                            <div class="invalid-feedback mt-1 help-link"></div>
                            @error('phone_number')
                            <div class="invalid-feedback mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="c_name" class="form-label">Company Name</label>
                            {!! textInputWithoutlabel('Company Name', 'company_name', true, null, 'text', null,
                            isset($company_data['company_name']) ? $company_data['company_name'] : null) !!}
                        </div>

                        <div class="col-12">
                            {{-- {!! textInput('Tax ID <small>(9 digits only)</small> ',"tax_id",true,'Tax ID <small>(9
                                digits
                                only)</small>',null,"tax_id",null,array("maxlength=10",'minlength=9',"pattern"=>"\d*","inputmode"=>"numeric"
                            )) !!} --}}
                            {!! textInput(
                            'Tax ID <small>(9 digits only)</small> ',
                            'tax_id',
                            true,
                            'Tax ID <small>(9 digits only)</small>',
                            null,
                            'tax_id',
                            isset($company_data['tax_id']) ? $company_data['tax_id'] : null,
                            ['maxlength=10', 'minlength=9', 'pattern' => '\d*', 'inputmode' => 'numeric'],
                            ) !!}
                        </div>


                        <div class="col-12">
                            <label for="b_type" class="form-label">Business Type</label>
                            {!! selectInputWithOutLabel('Business Type', 'business_type', true, $placeholder = null,
                            $company_data['business_types'] , '', isset($company_data['business_type']) ?
                            $company_data['business_type'] : null) !!}
                        </div>

                        <div
                            class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                            <div class="w-100">
                                <label for="b_start" class="form-label">Business Start Month</label>
                                <select class="form-select" name="start_month" id="month">
                                    <option value="" disabled selected>Business Start Month</option>
                                    @foreach ($options as $key => $option)
                                    <option value="{{ $key }}" {{ (( isset($company_data['start_month']) ?
                                        $company_data['start_month'] : null)==$option) ? 'selected' : '' }}
                                        id="{{ $option }}">
                                        {{ $option }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('start_month')
                                <div class="invalid-feedback mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="w-100 ms-md-3 mt-3 mt-md-0">
                                <label for="b_start_year" class="form-label">Business Start Year</label>
                                <select class="form-select" name="start_year" id="year">
                                    <option value="" disabled selected>Business Start year</option>
                                    @foreach ($optionsYear as $key => $option)
                                    <option value="{{ $key }}" {{ (( isset($company_data['start_year'] ) ?
                                        $company_data['start_year'] : null)==$option) ? 'selected' : '' }}
                                        id="{{ $option }}">{{ $option }}</option>
                                    @endforeach
                                </select>
                                @error('start_year')
                                <div class="invalid-feedback mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div
                            class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                            <div class="w-100">
                                <label for="monthly_spend" class="form-label">Average Monthly Spend</label>
                                <div class="input-group">
                                    <span class="input-group-text" id="monthly_spend">$</span>
                                    <input class="form-control br-left-0" type="text" name="avg_monthly_spend"
                                        id="avg_monthly_spend"
                                        value="{{  isset($company_data['avg_monthly_spend']) ? $company_data['avg_monthly_spend'] : '' }}"
                                        placeholder="Average Monthly Spend" />
                                    @error('avg_monthly_spend')
                                    <div class="invalid-feedback mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="w-100 ms-md-3 mt-3 mt-md-0">
                                <label for="annual_revenue" class="form-label">Annual Revenue</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input class="form-control br-left-0" type="text" name="annual_revenue"
                                        id="annual_revenue" placeholder="Annual Revenue"
                                        value="{{  isset($company_data['annual_revenue']) ? $company_data['annual_revenue'] : '' }}" />
                                    @error('annual_revenue')
                                    <div class="invalid-feedback mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="address" class="form-label">Address</label>
                            {!! textInputWithoutlabel('Address',"address",true,
                            null,null,'address1',isset($company_data['address']) ? $company_data['address'] : null)
                            !!}
                            <div class="invalid-feedback mt-1">
                                <div class="d-flex justify-content-between">
                                    <p class="error-message">
                                        @error('address')
                                        {{ $message }}
                                        @enderror

                                    </p>
                                </div>
                            </div>
                            <input type="hidden" id="address2" />
                        </div>

                        <div class="col-12">
                            <label for="city" class="form-label">City</label>
                            {!! textInputWithoutlabel('City',"city", true,
                            null,null,'city',isset($company_data['city']) ? $company_data['city'] : null) !!}
                        </div>
                        <div class="col-12">
                            <label for="state" class="form-label">State</label>
                            {!! textInputWithoutlabel('State',"state",
                            true,null,null,'state',isset($company_data['state']) ? $company_data['state'] : null)
                            !!}
                        </div>
                        <div class="col-12">
                            <label for="country" class="form-label">Country</label>
                            {!! textInputWithoutlabel('Country',"country",
                            true,null,null,'country',isset($company_data['country']) ? $company_data['country'] :
                            null) !!}
                        </div>
                        <div class="col-12">
                            <label for="zip" class="form-label">Zip Code</label>
                            {!! textInputWithoutlabel('Zip Code',"zip",
                            true,null,null,'zip',isset($company_data['zip']) ? $company_data['zip'] : null) !!}
                        </div>

                    </div>
            </div>
            <div
                class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
                <a href="{{route('onboarding.quickbookinfo',$company_data['onboarding_id'])}}" id="backButton"
                    class="rs1-back-button w-100 text-center">
                    Back
                </a>

                <button type="submit" class="rs1-next-button w-100 text-center">

                    Save Changes
                </button>
            </div>
            <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
                @php

                $tiksvg = ' <svg width="25" height="24" viewBox="0 0 25 24" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                        fill="#FF007A" />
                    <path
                        d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                        stroke="#FF007A" stroke-width="1.5" />
                    <path fill-rule="evenodd" clip-rule="evenodd"
                        d="M17.8107 7.39016L10.6507 14.3002L8.75073 12.2702C8.40073 11.9402 7.85073 11.9202 7.45073 12.2002C7.06073 12.4902 6.95073 13.0002 7.19073 13.4102L9.44073 17.0702C9.66073 17.4102 10.0407 17.6202 10.4707 17.6202C10.8807 17.6202 11.2707 17.4102 11.4907 17.0702C11.8507 16.6002 18.7207 8.41016 18.7207 8.41016C19.6207 7.49016 18.5307 6.68016 17.8107 7.38016V7.39016Z"
                        fill="white" />
                </svg>';

                @endphp
                <footer class="footer-wrapper">
                    <div class="process-steps-wrapper d-flex justify-content-between">
                        <div
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                {!! $tiksvg !!}
                                <p class="on-going-hr-line hr-line"></p>
                            </div>
                            <p class="number-steps-ongoing number-steps-text mt-3 mb-0">
                                STEP
                                1</p>
                            <p class="description-steps-ongoing description-steps-text">
                                QuickBooks Sign Up</p>
                        </div>


                        <div
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                <p class="ongoing-step m-0"></p>

                                <p class="on-going-hr-line hr-line"></p>
                            </div>
                            <p class="number-steps-ongoing number-steps-text mt-3 mb-0">
                                STEP
                                2</p>
                            <p class="description-steps-ongoing description-steps-text">
                                Review Information
                            </p>
                        </div>

                        <div style="margin-left: -5px"
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                <p class="upcoming-step m-0"></p>
                            </div>
                            <p class="number-steps-upcoming number-steps-text mt-3 mb-0">STEP 3</p>
                            <p class="description-steps-upcoming description-steps-text">Setup Password & Submit</p>
                        </div>
                    </div>
                </footer>

            </div>
        </div>
    </div>
</form>
@endsection

@push('js')
<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.13/js/intlTelInput.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const taxElement = document.getElementById('tax_id');
        let value = taxElement.value;
        let cleanedValue = value.replace(/\D/g, '');
        if (cleanedValue.length > 2) {
            cleanedValue = cleanedValue.slice(0, 2) + '-' + cleanedValue.slice(2);
        } 
        taxElement.value = cleanedValue;

        const avgMonthly = document.getElementById('avg_monthly_spend');
        const annualy = document.getElementById('annual_revenue');
        
        function formatNumber(n) {
            // format number 1000000 to $1,234,567
            return "$" + n.replace(/\D/g, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
        avgMonthly.value = formatNumber(avgMonthly.value) !== "$"? formatNumber(avgMonthly.value) : "";
        annualy.value = formatNumber(annualy.value) !== "$"? formatNumber(annualy.value) : "";

        var input2 = document.querySelector("#phone");
        document.getElementById('full_number').value= input2.value;
    });
    var avgMonthlySpend = document.getElementById('avg_monthly_spend');
        var annualRevenue = document.getElementById('annual_revenue');

        // Function to format number
        function formatNumber(n) {
            // format number 1000000 to $1,234,567
            return "$" + n.replace(/\D/g, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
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


        var input = document.querySelector("#phone");
        var iti = window.intlTelInput(input, {
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
            onlyCountries: ['us'],
            nationalMode: true,
        });

        input.addEventListener('keyup', function () {
            if (iti.isValidNumber()) {
                input.classList.remove('border-danger');
                document.querySelector(".help-link").innerText = "";
                document.getElementById('full_number').value= iti.getNumber(); 
            } else {
                document.querySelector(".help-link").innerText = "Invalid Phone Number";
                input.classList.add('border-danger');
            }
        });

        input.addEventListener('change', function () {
            if (iti.isValidNumber()) {
                input.classList.remove('border-danger');
                document.getElementById('full_number').value= iti.getNumber(); 
            } else {
                input.classList.add('border-danger');
            }
        });
     
        var taxIdInput = document.querySelector('#tax_id');

        // Attach input event listener to the tax ID input field
        taxIdInput.addEventListener('input', function (event) {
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
   

</script>

<script
    src="https://maps.googleapis.com/maps/api/js?key={{env('GOOGLE_MAP_KEY')}}&callback=initAutocomplete&libraries=places&v=weekly"
    defer></script>
<script>
    let autocomplete;
        let address1Field;
        let address2Field;
        let postalField;

        function initAutocomplete() {
            address1Field = document.querySelector("#address1");
            address2Field = document.querySelector("#address2");
            postalField = document.querySelector("#zip");
            // Create the autocomplete object, restricting the search predictions to
            // addresses in the US and Canada.
            autocomplete = new google.maps.places.Autocomplete(address1Field, {
                componentRestrictions: {country: ["us", "ca"]},
                fields: ["address_components", "geometry"],
                types: ["address"],
            });
           // address1Field.focus();
            // When the user selects an address from the drop-down, populate the
            // address fields in the form.
            autocomplete.addListener("place_changed", fillInAddress);
        }

        function fillInAddress() {
            // Get the place details from the autocomplete object.
            const place = autocomplete.getPlace();
            let address1 = "";
            let postcode = "";

            // Get each component of the address from the place details,
            // and then fill-in the corresponding field on the form.
            // place.address_components are google.maps.GeocoderAddressComponent objects
            // which are documented at http://goo.gle/3l5i5Mr
            for (const component of place.address_components) {
                // @ts-ignore remove once typings fixed

                const componentType = component.types[0];
                switch (componentType) {
                    case "street_number": {
                        address1 = `${component.long_name} ${address1}`;
                        break;
                    }

                    case "route": {
                        address1 += component.short_name;
                        break;
                    }

                    case "postal_code": {
                        postcode = `${component.long_name}${postcode}`;
                        break;
                    }

                    case "postal_code_suffix": {
                        postcode = `${postcode}-${component.long_name}`;
                        break;
                    }
                    case "locality":
                        document.querySelector("#city").value = component.long_name;
                        break;
                    case "administrative_area_level_1": {
                        document.querySelector("#state").value = component.short_name;
                        break;
                    }
                    case "country":
                        document.querySelector("#country").value = component.long_name;
                        break;
                }
            }

            // address2Field.value = address1;

            document.querySelector("#zip").value = postcode;
            document.querySelector("#address2").value = address1;
        }

        window.initAutocomplete = initAutocomplete;
</script>
@endpush

@push('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.13/css/intlTelInput.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flag-icon-css/3.4.6/css/flag-icon.min.css">
<style>
    .iti {
        position: relative;
        display: inline-block;
        width: 100%;
    }
</style>
@endpush