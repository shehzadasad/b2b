<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\CustomerInviteMerchant;


new #[Layout('layouts.invited_seller_layout')] class extends Component {

    public $invite;
    public $invite_json;
    public $email;
    public $f_name;
    public $l_name;
    public $phone_number;
    public $phone_number2;
    public $company_name;
    public $start_month;
    public $start_year;
    public $business_type;
    public $avg_monthly_spend;
    public $annual_revenue;

    public $address;
    public $address2;
    public $city;
    public $state;
    public $zip;
    public $country;
    public $tax_id;
    public $business_types;
    public $invite_through="direct";
    public function mount($invite_token)
    {

        if ($invite_token) {
            $this->invite = CustomerInviteMerchant::where('invite_token', $invite_token)->first();
            $this->invite_json = json_decode($this->invite->json_data);
            $this->invite_through = $this->invite->invite_through;
            $this->business_types = \App\Models\BusinessType::pluck('name', 'name');
            $this->setvalues();
        }
    }

    public function setvalues()
    {
        $this->email = $this->invite->email;
        $this->f_name = $this->invite_json->f_name;
        $this->l_name = $this->invite_json->l_name;
        $this->phone_number = $this->invite_json->phone_number;
        $this->phone_number2 = $this->invite_json->full_phone_number;
        $this->company_name = $this->invite_json->company_name;
        $this->start_month = $this->invite_json->start_month;
        $this->start_year = $this->invite_json->start_year;
        $this->business_type = $this->invite_json->business_type;
        $this->avg_monthly_spend = $this->invite_json->avg_monthly_spend;
        $this->annual_revenue = $this->invite_json->annual_revenue;
        $this->address = $this->invite_json->address;
        $this->address2 = $this->invite_json->short_address;
        $this->city = $this->invite_json->city;
        $this->state = $this->invite_json->state;
        $this->zip = $this->invite_json->zip;
        $this->country = $this->invite_json->country;
        $this->tax_id = $this->invite_json->tax_id;

    }

    public function submitForm($values)
    {

        $this->f_name = $values['f_name'];
        $this->l_name = $values['l_name'];
        $this->phone_number = $values['phone_number'];
        $this->phone_number2 = $values['phone_number2'];
        $this->company_name = @$values['company_name'];
        $this->start_month = @$values['start_month'];
        $this->start_year = @$values['start_year'];
        $this->business_type = @$values['business_type'];
        $this->avg_monthly_spend = @str_replace(['$', ','], '', @$values['avg_monthly_spend']);
        $this->annual_revenue = str_replace(['$', ','], '', @$values['annual_revenue']);
        $this->address = @$values['address'];
//        $this->address2 = $values['address2'];
        $this->city = @$values['city'];
        $this->state = @$values['state'];
        $this->zip = @$values['zip'];
        $this->country = @$values['country'];
        $this->tax_id = @$values['tax_id'];


        $validated = $this->validate([
            'email' => 'required|email',
            'f_name' => 'required',
            'l_name' => 'required',
            'phone_number' => 'required',
            'company_name' => 'required',
            'start_month' => 'required',
            'start_year' => 'required',
            'business_type' => 'required',
            'avg_monthly_spend' => 'required',
            'annual_revenue' => 'required',
            'address' => 'required',
            'city' => 'required',
            'state' => 'required',
            'zip' => 'required',
            'country' => 'required',
            'tax_id' => 'required',
        ], [
            'f_name.required' => 'First Name is required',
            'l_name.required' => 'Last Name is required',
            'phone_number.required' => 'Phone Number is required',
            'company_name.required' => 'Company Name is required',
            'start_month.required' => 'Start Month is required',
            'start_year.required' => 'Start Year is required',
            'business_type.required' => 'Business Type is required',
            'avg_monthly_spend.required' => 'Average Monthly Spend is required',
            'annual_revenue.required' => 'Annual Revenue is required',
            'address.required' => 'Address is required',
            'city.required' => 'City is required',
            'state.required' => 'State is required',
            'zip.required' => 'Zip is required',
            'country.required' => 'Country is required',
            'tax_id.required' => 'Tax ID is required'

        ]);

        $validated['avg_monthly_spend'] = str_replace(['$', ','], '', @$validated['avg_monthly_spend']);
        $validated['annual_revenue'] = str_replace(['$', ','], '', @$validated['annual_revenue']);

        if (isset($this->address) && !empty($this->address)) {
            $validated['short_address'] = explode($this->address, ',')[0];
        } else {
            $validated['short_address'] = '';
        }


        $validated['full_phone_number'] = $this->phone_number2;

        try {

            $invite = $this->invite;
//            $invite->email = $this->email;
            $invite->first_name = $this->f_name;
            $invite->last_name = $this->l_name;
            $invite->json_data = json_encode($validated);
            $invite->save();

            $this->dispatch('alert_pop', 'success', 'Information has been updated successfully.');
            $this->redirect(route('customer.invite.new.merchant', $this->invite->invite_token));

        } catch (\Exception $e) {
            $this->dispatch('alert_pop', 'error', 'Something went wrong, please try again later.');
        }

    }


};
?>
<div class="container col-12 col-md-9 col-lg-8 col-xl-7 mt-3">
    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
        <div class="rs1-heading w-100 text-center">
            This information will be used to create an account for you.
        </div>
        <div class="rs1-wrapper w-100 mt-4">
            <div class="w-100 rs1-account-details text-center">
                Account Details
            </div>
            <div class="rs1-details-wrapper">
                <div class="row">
                    <div class="col-md-6 col-xs-12 mt-3">
                        {!! textInput('First Name','f_name',true,"Enter First Name",'text',"f_name",null,array('style'=>"",'class'=>'col-12 w-100')) !!}
                    </div>
                    <div class="col-md-6 col-xs-12 mt-3">
                        {!! textInput('Last Name','l_name',true,"Enter Last Name",'text',"l_name",null,array('style'=>"",'class'=>'col-12 w-100')) !!}
                    </div>
                </div>
                <div class="col-12 mt-3">
                    {!! textInput('Email','email',true,"Enter email here",'email',"email",null,array('disabled=true')) !!}
                </div>
                <div class="col-12 mt-3">
                    <label for="phone" class="form-label">Phone Number</label>
                    <div wire:ignore>
                        <input wire:model="phone_number" name="phone_number"
                               class="form-control w-100 @error('phone_number') is-invalid @enderror"
                               id="phone" type="text" placeholder="Enter Phone Number" required>
                    </div>

                    <div class="invalid-feedback mt-1">
                        <div class="d-flex justify-content-between">
                            <p class="error-message help-link">
                                @error('phone_number')
                                {{ $message }}
                                @enderror

                            </p>
                        </div>
                    </div>
                </div>
                <div class="col-12 mt-3">
                    {!! textInput('Company Name','company_name',true,"Enter Company Name",'text',"company_name",null,array('style'=>"",'class'=>'col-12 w-100')) !!}

                </div>
                <div class="col-12 mt-3">
                    {!! textInput('Tax ID <small>(9 digits only)</small> ',"tax_id",true,'Tax ID <small>(9 digits only)</small>',null,"tax_id",null,array("maxlength=10",'minlength=9',"pattern"=>"\d*","inputmode"=>"numeric" )) !!}

                </div>
                <div class="col-12 mt-3">
                    <label for="b_type" class="form-label">Business Type</label>
                    {!! selectInputWithOutLabel("Business Type", "business_type", true, $placeholder = null, $business_types,'business_type') !!}

                </div>

                <div class="row">
                    <div class="col-sm-6 col-xs-12 mt-3">

                        @php
                            $options = array();
                            for ($i = 1; $i <= 12; $i++) {
                                $options[$i] = date('F', mktime(0, 0, 0, $i, 10, 2024));
                            }
                        @endphp
                        <div class="form-group">
                            <label for="b_start" class="form-label">Business Start Month</label>
                            <select wire:model="start_month"
                                    class="form-select " name="start_month"
                                    id="month">
                                <option value="" disabled selected>Business Start Month</option>
                                @foreach($options as $key=>$option)
                                    <option value="{{$key}}"
                                            {{(old('start_month')!=null && old('start_month')==$key)?'selected':''}} id="{{$option}}">{{$option}}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('start_month')
                        <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-sm-6 col-xs-12 mt-3">
                        @php
                            $optionsYear = array();
                            for ($i = date('Y'); $i >= 1990; $i--) {
                                $optionsYear[$i] = $i;
                            }
                        @endphp

                        <div class="form-group">
                            <label for="b_start_year" class="form-label">Business Start Year</label>
                            <select wire:model="start_year"
                                    class="form-select " name="start_year"
                                    id="year">
                                <option value="" disabled selected>Business Start year</option>
                                @foreach($optionsYear as $key=>$option)
                                    <option value="{{$key}}"
                                            {{(old('start_year')!=null && old('start_year')==$key)?'selected':''}} id="{{$option}}">{{$option}}</option>
                                @endforeach
                            </select>
                        </div>
                        @error('start_year')
                        <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>


                <div
                    class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                    <div class="w-100 mt-3">
                        <label for="monthly_spend" class="form-label">Average Monthly Spend</label>
                        <input wire:model="avg_monthly_spend" wire:ignore name="avg_monthly_spend"
                               class="form-control @error('avg_monthly_spend') is-invalid @enderror"
                               id="avg_monthly_spend" maxlength="10" minlength="1" type="text"
                               placeholder="Enter Average Monthly Spend" required>
                        <div class="invalid-feedback mt-1">
                            <div class="d-flex justify-content-between">
                                <p class="error-message help-link">
                                    @error('avg_monthly_spend')
                                    {{ $message }}
                                    @enderror
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="w-100 ms-md-3 mt-3">
                        <label for="annual_revenue" class="form-label">Annual Revenue</label>
                        <input wire:model="annual_revenue" wire:ignore name="annual_revenue"
                               class="form-control @error('annual_revenue') is-invalid @enderror"
                               id="annual_revenue" maxlength="10" minlength="1" type="text"
                               placeholder="Enter Annual Revenue" required>
                        <div class="invalid-feedback mt-1">
                            <div class="d-flex justify-content-between">
                                <p class="error-message help-link">
                                    @error('annual_revenue')
                                    {{ $message }}
                                    @enderror
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 mt-3">
                    <label for="address" class="form-label">Address</label>
                    <input wire:model="address" wire:ignore name="address"
                           class="form-control @error('address') is-invalid @enderror"
                           id="address1" type="text" placeholder="Enter Address" required/>
                    <div class="invalid-feedback mt-1">
                        <div class="d-flex justify-content-between">
                            <p class="error-message help-link">
                                @error('address')
                                {{ $message }}
                                @enderror

                            </p>
                        </div>
                    </div>
                    <input type="hidden" id="address2"/>
                </div>


            <div class="col-12 mt-3">
                <label for="country" class="form-label">Country</label>
                {!! textInputWithoutlabel('Country',"country", true,null,null,'country') !!}
            </div>
            <div class="col-12 mt-3">
                <label for="state" class="form-label">State</label>
                {!! textInputWithoutlabel('State',"state", true,null,null,'state') !!}
            </div>
            <div class="col-12 mt-3">
                <label for="city" class="form-label">City</label>
                {!! textInputWithoutlabel('City',"city",  true, null,null,'city') !!}
            </div>
            <div class="col-12 mt-3">
                <label for="zip" class="form-label">Zip Code</label>
                {!! textInputWithoutlabel('Zip Code',"zip", true,null,null,'zip') !!}
            </div>
        </div>
    </div>
    <div
        class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
        <a href="{{ route('customer.invite.new.merchant', $invite->invite_token) }}" class="rs1-back-button w-100 text-center">
            Back
        </a>
        <a href="javascript:void(0)" class="rs1-next-button w-100 text-center" id="submitUser" wire:loading.attr="disabled">
            <span wire:loading>
              <span class="spinner-border spinner-border-sm" role="status"
                  aria-hidden="true">
              </span>
                Updating...
            </span>
             <span wire:loading.remove>
                    Save
             </span>
        </a>
    </div>
    <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
        @php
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

        @endphp
        <footer class="footer-wrapper">
            <div class="process-steps-wrapper d-flex justify-content-between">
                <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                    <div class="position-relative d-flex align-items-end">
                        @if($step==1)
                            <p class="{{($step==1)?'ongoing-step':'upcoming-step'}} m-0"></p>
                        @else
                            {!! $tiksvg !!}
                        @endif
                        <p class="{{($step>=1)?'on-going-hr-line':'upcoming-hr-line'}} hr-line"></p>
                    </div>
                    <p class="{{($step>=1)?'number-steps-ongoing':'number-steps-upcoming'}} number-steps-text mt-3 mb-0">STEP
                        1</p>
                    <p class="{{($step>=1)?'description-steps-ongoing':'description-steps-upcoming'}} description-steps-text">
                        Review Information for Signup</p>
                </div>

                @if($invite_through =="invoice")
                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            @if($step > 2)
                                {!! $tiksvg !!}
                            @else
                                <p class="{{($step==2)?'ongoing-step':'upcoming-step'}} m-0"></p>
                            @endif
                            <p class="{{($step>=2)?'on-going-hr-line':'upcoming-hr-line'}} hr-line"></p>
                        </div>
                        <p class="{{($step>=2)?'number-steps-ongoing':'number-steps-upcoming'}} number-steps-text mt-3 mb-0">STEP
                            2</p>
                        <p class="{{($step>=2)?'description-steps-ongoing':'description-steps-upcoming'}} description-steps-text">
                            Review Invoice Information
                        </p>
                    </div>
                @endif


                <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                    <div class="position-relative d-flex align-items-end">
                        <p class="upcoming-step m-0"></p>
                    </div>
                    <p class="number-steps-upcoming number-steps-text mt-3 mb-0">STEP {{$invite_through =="invoice"?3:2}}</p>
                    <p class="description-steps-upcoming description-steps-text">Setup Password Approve/Submit</p>
                </div>
            </div>
        </footer>

    </div>
</div>
</div>
@push('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.13/js/intlTelInput.min.js"></script>
    <script>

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
            } else {
                document.querySelector(".help-link").innerText = "Invalid Phone Number";
                input.classList.add('border-danger');
            }
        });

        input.addEventListener('change', function () {
            if (iti.isValidNumber()) {
                input.classList.remove('border-danger');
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
        defer
    ></script>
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
            address1Field.focus();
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


@script
<script>
    document.addEventListener('livewire:initialized', (wire) => {
        document.querySelector("#submitUser").addEventListener("click", function (e) {
            e.preventDefault();
            var submitform = true;
            if (iti.isValidNumber()) {
                console.log(document.querySelector("#phone").value);
                console.log(iti.getNumber());

                input.classList.remove('border-danger');
                document.querySelector(".help-link").innerText = "";
            } else {
                submitform = false;
                input.classList.add('border-danger');
                document.querySelector(".help-link").innerText = "Invalid Phone Number";
            }


            if (submitform) {
                var arrv = {
                    'f_name': document.querySelector("#f_name").value,
                    'l_name': document.querySelector("#l_name").value,
                    'phone_number': document.querySelector("#phone").value,
                    'phone_number2': iti.getNumber(),
                    'company_name': document.querySelector("#company_name").value,
                    'start_month': document.querySelector("#month").value,
                    'start_year': document.querySelector("#year").value,
                    'business_type': document.querySelector("#business_type").value,
                    'avg_monthly_spend': document.querySelector("#avg_monthly_spend").value,
                    'annual_revenue': document.querySelector("#annual_revenue").value,
                    'address': document.querySelector("#address1").value,
                    'address2': document.querySelector("#address2").value,
                    'city': document.querySelector("#city").value,
                    'state': document.querySelector("#state").value,
                    'zip': document.querySelector("#zip").value,
                    'country': document.querySelector("#country").value,
                    'tax_id': document.querySelector("#tax_id").value,

                }
                $wire.call('submitForm', arrv);

            }
        });
    });
</script>
@endscript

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
