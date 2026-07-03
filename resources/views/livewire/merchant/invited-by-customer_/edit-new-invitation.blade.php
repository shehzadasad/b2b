<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\CustomerInviteMerchant;


new #[Layout('layouts.guest')] class extends Component {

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

    public function mount($invite_token)
    {
        if ($invite_token) {
            $this->invite = CustomerInviteMerchant::where('invite_token', $invite_token)->first();
            $this->invite_json = json_decode($this->invite->json_data);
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

        if (isset($this->address) && !empty($this->address)){
            $validated['short_address'] = explode($this->address, ',')[0];
        }else{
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
            $this->redirect(route('customer.invite.new.merchant',$this->invite->invite_token));

        } catch (\Exception $e) {
            $this->dispatch('alert_pop', 'error', 'Something went wrong, please try again later.');
        }

    }


};
?>
<div>
    @include('auth.includes.heading_and_support_text',
       ['heading'=>'Yay ! You are done with the application.',
       'supporting_text'=>'Please update your information before submitting'])

    <div class="card  border-0">
        <div class="card-header p-1 m-0 d-flex justify-content-between">
            <b>Account Information Section </b>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12 col-xs-12 mt-3">
                    {!! textInputWithoutlabel('Email','email',true,"Enter email here",'email',"email",null,array('disabled=true')) !!}
                </div>
                <div class="col-md-6 col-xs-12 mt-3">
                    {!! textInputWithoutlabel('First Name','f_name',true,"Enter First Name",'text',"f_name",null,array('style'=>"",'class'=>'col-12 w-100')) !!}
                </div>
                <div class="col-md-6 col-xs-12 mt-3">
                    {!! textInputWithoutlabel('Last Name','l_name',true,"Enter Last Name",'text',"l_name",null,array('style'=>"",'class'=>'col-12 w-100')) !!}
                </div>
                <div class="col-md-12 col-xs-12 mt-3">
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
            </div>
        </div>
    </div>
    <div class="card  border-0">
        <div class="card-header p-1 m-0">
            <b>Business Information </b>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-12 col-xs-12 mt-3">
                    {!! textInputWithoutlabel('Company Name','company_name',true,"Enter Company Name",'text',"company_name",null,array('style'=>"",'class'=>'col-12 w-100')) !!}
                </div>
                <div class="col-sm-6 col-xs-12">

                    @php
                        $options = array();
                        for ($i = 1; $i <= 12; $i++) {
                            $options[$i] = date('F', mktime(0, 0, 0, $i, 10, 2024));
                        }
                    @endphp
                    <div class="form-group mt-3">
                        <select wire:model="start_month"
                                class="form-control form-select select-with-icon" name="start_month"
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
                <div class="col-sm-6 col-xs-12">
                    @php
                        $optionsYear = array();
                        for ($i = date('Y'); $i >= 1990; $i--) {
                            $optionsYear[$i] = $i;
                        }
                    @endphp

                    <div class="form-group mt-3">
                        <select wire:model="start_year"
                                class="form-control form-select select-with-icon" name="start_year"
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


                <div class="col-md-6 col-xs-12 mt-3">
                    {!! selectInputWithOutLabel("Business Type", "business_type", true, $placeholder = null, $business_types,'business_type') !!}
                </div>
                <div class="col-md-6 col-xs-12 mt-3">
                    {!! textInputWithoutlabel('Tax ID <small>(9 digits only)</small> ',"tax_id",true,'Tax ID <small>(9 digits only)</small>',null,"tax_id",null,array("maxlength=10",'minlength=9',"pattern"=>"\d*","inputmode"=>"numeric" )) !!}
                </div>

                <div class="col-md-6 col-xs-12 mt-3">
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

                <div class="col-md-6 col-xs-12 mt-3">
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
        </div>
    </div>
    <div class="card  border-0">
        <div class="card-header p-1 m-0">
            <b>Address Information </b>
        </div>
        <div class="card-body">
            <div class="row mt-3">
                <div class="col-md-12 col-xs-12">
                    <input wire:model="address" wire:ignore name="address"
                           class="form-control @error('address') is-invalid @enderror"
                           id="address1" type="text" placeholder="Enter Address" required>
                    <div class="invalid-feedback mt-1">
                        <div class="d-flex justify-content-between">
                            <p class="error-message help-link">
                                @error('address')
                                {{ $message }}
                                @enderror

                            </p>
                        </div>
                    </div>
                </div>
                <input type="hidden" id="address2"/>
            </div>
            <div class="row mt-3">
                <div class="col-sm-6 col-xs-12">
                    {!! textInputWithoutlabel('City',"city",  true, null,null,'city') !!}
                </div>
                <div class="col-sm-6 col-xs-12 mt-3 mt-sm-0">
                    {!! textInputWithoutlabel('State',"state", true,null,null,'state') !!}
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-sm-6 col-xs-12">
                    {!! textInputWithoutlabel('Zip Code',"zip", true,null,null,'zip') !!}
                </div>
                <div class="col-sm-6 col-xs-12 mt-3 mt-sm-0">
                    {!! textInputWithoutlabel('Country',"country", true,null,null,'country') !!}
                </div>
            </div>
        </div>
    </div>
    <div class="row mt-3">
        <div class="col-12 add-seller-form-footer">
            <div class="w-100 add-seller-form-footer-content">
                <div
                    class="w-100 d-flex justify-content-md-end justify-content-center align-items-center flex-md-row flex-col">
                    <a style="text-decoration: none"
                       class="btn btn-simple thankyou-back-btn text-center mx-3"
                       href="{{ route('customer.invite.new.merchant', $invite->invite_token) }}">
                        Cancel
                    </a>

                    <button id="submitUser" wire:loading.attr="disabled"
                            class="btn text-center continue-btn"
                            type="button">
                             <span wire:loading>
                                <span class="spinner-border spinner-border-sm" role="status"
                                      aria-hidden="true"></span> Updating...
                                    </span>
                                  <span wire:loading.remove>
                                Update
                            </span>
                    </button>
                </div>
            </div>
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
@endpush
