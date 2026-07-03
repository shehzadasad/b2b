@extends('layouts.guest')
@section('content')
@include('auth.includes.heading_and_support_text',
['heading'=>'Almost there ! Final step of the application',
'supporting_text'=>'Please provide the company’s registered address'])
<form action="{{route('onboarding.address.post',encrypt($onboarding->id))}}" id="basic_info_form"
    class="mt-4 needs-validation" novalidate method="POST">
    @csrf
    <input type="hidden" id="customer_io_anonymous_id" name="customer_io_anonymous_id">

    <div class="row mt-3">
        <div class="col-sm-6 col-xs-12">
            {!! textInputWithoutlabel('First Name', "first_name", $required = true, $placeholder = null , null , null ,
            isset($merchant->profile_info->first_name) ? $merchant->profile_info->first_name : null) !!}
        </div>
        <div class="col-sm-6 col-xs-12 mt-3 mt-sm-0">
            {!! textInputWithoutlabel('Last Name',"last_name", $required = true, $placeholder = null , null , null ,
            isset($merchant->profile_info->last_name) ? $merchant->profile_info->last_name : null) !!}
        </div>
    </div>

    <div class="row mt-3">
        <div class="col-md-12 col-xs-12">
            {!! textInputWithoutlabel('Phone Number',"phone_number", $required = true, $placeholder =
            null,'tel','phone-number',isset($merchant->profile_info->full_number) ? $merchant->profile_info->full_number
            : null) !!}
            <input type="hidden" name="full_number" value="" id="full_number">
            @error('full_number')
            <span class="text-danger">{{ $message }}</span>
            @enderror
        </div>
    </div>
    <div class="row mt-4">
        <div class="col-md-12 col-xs-12">
            <b>Company Address</b>
            <hr>
        </div>
    </div>

    <div class="row mt-0">
        <div class="col-md-12 col-xs-12">
            {!! textInputWithoutlabel('Address',"address",true,
            null,null,'address1',isset($merchant->address_info->address) ? $merchant->address_info->address : null) !!}
        </div>
        <input type="hidden" id="address2" />
    </div>
    <div class="row mt-3">
        <div class="col-sm-6 col-xs-12">
            {!! textInputWithoutlabel('City',"city", true, null,null,'city',isset($merchant->address_info->city) ?
            $merchant->address_info->city : null) !!}
        </div>
        <div class="col-sm-6 col-xs-12 mt-3 mt-sm-0">
            {!! textInputWithoutlabel('State',"state", true,null,null,'state',isset($merchant->address_info->state) ?
            $merchant->address_info->state : null) !!}
        </div>
    </div>
    <div class="row mt-3">
        <div class="col-sm-6 col-xs-12">
            {!! textInputWithoutlabel('Zip Code',"zip", true,null,null,'zip',isset($merchant->address_info->zip) ?
            $merchant->address_info->zip : null) !!}
        </div>
        <div class="col-sm-6 col-xs-12 mt-3 mt-sm-0">
            {!! textInputWithoutlabel('Country',"country",
            true,null,null,'country',isset($merchant->address_info->country) ? $merchant->address_info->country : null)
            !!}
        </div>
    </div>


    <div class="row mt-5">
        <div class="col-md-12 col-xs-12">
            <div class="col-12 d-flex gap-3 align-items-center justify-content-center flex-col flex-md-row">
                <a href="{{route('onboarding.business.info',encrypt($onboarding->id))}}"
                    class="w-100 invoice-reject-button text-center">
                    Back
                </a>
                <button type="submit" id="submit-btn" class="w-100 text-center invoice-accept-button">
                    Continue
                </button>
            </div>
        </div>
    </div>
</form>

@endsection
@push('steps')
@include('auth.includes.steps',['step'=>4])
@endpush
@include('auth.includes.customer_io_tracking')
@push('css')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css" />
<style>
    .iti {
        position: relative;
        display: block;
    }
</style>
@endpush

@push('js')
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
                componentRestrictions: { country: ["us", "ca"] },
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

<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
<script>
    var input = document.querySelector("#phone-number");
        var submitBtn = document.querySelector("#submit-btn");
        var iti = intlTelInput(input, {
            initialCountry: "us",
            utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
        });

        // Example form submission handler
        submitBtn.addEventListener('click', function () {
            if (iti.isValidNumber()) {
                input.classList.remove('border-danger');
                document.querySelector("#full_number").value = iti.getNumber();
                document.getElementById('basic_info_form').submit();

            } else {
                document.querySelector("#full_number").value = '';
                input.classList.add('border-danger');
            }
        });

        input.addEventListener('keyup', function () {
            console.log(iti.isValidNumber());
            if (iti.isValidNumber()) {
                input.classList.remove('border-danger');
            } else {
                input.classList.add('border-danger');
            }
        });
        input.addEventListener('change', function () {
            console.log(iti.isValidNumber());
            if (iti.isValidNumber()) {
                input.classList.remove('border-danger');
            } else {
                input.classList.add('border-danger');
            }
        });
</script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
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

            let event_name = 'RegisterPageStep5AddressInfo';

            let flag = 'PageView';

            trackCustomerEvent(event_name, attributesArray, flag);

        });
</script>
<script>
    function initApollo(){var n=Math.random().toString(36).substring(7),o=document.createElement("script");
            o.src="https://assets.apollo.io/micro/website-tracker/tracker.iife.js?nocache="+n,o.async=!0,o.defer=!0,
                o.onload=function(){window.trackingFunctions.onLoad({appId:"663369ec3b5900043a7724e9"})},
                document.head.appendChild(o)}initApollo();
</script>
@endpush