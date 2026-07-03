<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\CustomerInviteMerchant;

new #[Layout('layouts.app')] class extends Component {
    public $is_new_merchant = false;
    public $existing_merchant = false;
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
    public $company;
    public $subscription;
    public $user;

    public function mount()
    {
        $this->business_types = \App\Models\BusinessType::pluck('name', 'name');
        $this->user = loggedInUser();
        $this->company = auth()->user()->company();

        $this->subscription = \App\Models\UserSubscription::where('company_id', $this->company->id)
            ->where('status', 'ACTIVE')
            ->orderBy('id', 'desc')
            ->first();
    }

    public function checkEmail()
    {
        $this->validate([
            'email' => 'required|email',
        ]);

        $merchant = \App\Models\User::where('email', $this->email)->first();
        if (!$merchant) {
            $this->is_new_merchant = true;
            $this->existing_merchant = false;
        } else {
            $this->is_new_merchant = false;
            $this->existing_merchant = true;
        }
    }

    public function changeEmail()
    {
        $this->is_new_merchant = false;
        $this->existing_merchant = false;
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

        $validated = $this->validate(
            [
                'email' => 'required|email',
                'f_name' => 'required',
                'l_name' => 'required',
                'phone_number' => 'required',
                'company_name' => 'nullable',
                'start_month' => 'nullable',
                'start_year' => 'nullable',
                'business_type' => 'nullable',
                'avg_monthly_spend' => 'nullable',
                'annual_revenue' => 'nullable',
                'address' => 'nullable',
                'city' => 'nullable',
                'state' => 'nullable|max:3',
                'zip' => 'nullable',
                'country' => 'nullable',
                'tax_id' => 'nullable',
            ],
            [
                'f_name.required' => 'First Name is required',
                'l_name.required' => 'Last Name is required',
                'state.max' => 'State value must not exceed 3 characters.',
            ],
        );

        $validated['avg_monthly_spend'] = str_replace(['$', ','], '', @$validated['avg_monthly_spend']);
        $validated['annual_revenue'] = str_replace(['$', ','], '', @$validated['annual_revenue']);

        if (isset($this->address) && !empty($this->address)) {
            $validated['short_address'] = explode($this->address, ',')[0];
        } else {
            $validated['short_address'] = '';
        }

        $validated['full_phone_number'] = $this->phone_number2;

        try {
            $invite = CustomerInviteMerchant::where('email', $this->email)->first();
            if (!$invite) {
                $invite = new CustomerInviteMerchant();
            }

            $invite->invite_through = 'invoice';
            $invite->email = $this->email;
            $invite->first_name = $this->f_name;
            $invite->last_name = $this->l_name;
            $invite->customer_user_id = auth()->user()->id;
            $invite->customer_company_id = $this->company->id;
            $invite->invite_token = \Illuminate\Support\Str::uuid();
            $invite->json_data = json_encode($validated);
            $invite->save();
            /*
             * Send email to new merchant
             * */

            $this->redirect(route('customer.merchant.invoice.invite.create', $invite->invite_token));
        } catch (\Exception $e) {
            $this->dispatch('alert_pop', 'error', 'Something went wrong, please try again later.');
        }
    }

    public function sendInvitationToExisting()
    {
        try {
            $user = \App\Models\User::where('email', $this->email)->first();
            if (!$user) {
                $this->dispatch('alert_pop', 'error', 'Merchant not found.');
                return;
            } else {
                if (!$user->company()) {
                    $this->dispatch('alert_pop', 'error', 'Merchant doest not have a company.');
                    return;
                }
            }
            $invite = new CustomerInviteMerchant();
            $invite->invite_token = \Illuminate\Support\Str::uuid();
            $invite->email = $this->email;
            $invite->invite_through = 'invoice';
            $invite->customer_user_id = auth()->user()->id;
            $invite->customer_company_id = $this->company->id;
            $invite->merchant_user_id = $user->id;
            $invite->merchant_company_id = $user->company()->id;
            $invite->is_merchant_exist = 1;
            $invite->first_name = $user->first_name;
            $invite->last_name = $user->last_name;
            $invite->save();
            $this->redirect(route('customer.merchant.invoice.invite.create', $invite->invite_token));
        } catch (\Exception $e) {
            $this->dispatch('alert_pop', 'error', 'Something went wrong, please try again later.');
        }
    }
};
?>

<div>
    {!! generateBreadcrumb(
        [['name' => 'Invoices', 'url' => '#'], ['name' => 'Create Invoice', 'url' => '#']],
        2,
    ) !!}
    <div class="col-12 py-3 px-md-4 px-3 bg-white rounded-3">
        <div class="d-flex w-100 justify-content-center align-items-center flex-col">
            <h2 class="c-card-header w-100 text-md-start text-center">
                Add Seller & Create Invoice
            </h2>
            <div
                class="d-flex mt-md-4 mt-3 justify-content-center align-items-md-start align-items-center flex-md-row flex-col w-100">
                <div class="col-md-4 col-12">
                    <div
                        class="w-100 d-flex flex-col justify-content-md-start justify-content-center align-items-md-start align-items-center">
                        <div class="w-100 add-seller text-md-start text-center">
                            Add a New merchant
                        </div>
                        <div class="w-100 add-seller-p text-md-start text-center">
                            Please add as much correct information as available to speed up seller approval and
                            registration.
                        </div>
                    </div>
                </div>
                <div class="col-md-8 col-12 mt-3 mt-md-0">
                    <div class="w-100 add-seller-wrapper">
                        @if ($subscription || $user->allow_user)
                            <div class="add-seller-wrapper-down">
                                @if (empty($email) || !$is_new_merchant)
                                    <div class="row">
                                        <div class="col-12 mb-3">
                                            @if ($existing_merchant)
                                                {!! textInputWithoutlabel('Email', 'email', true, 'Enter email here', 'email', null, null, ['disabled=true']) !!}
                                            @else
                                                {!! textInputWithoutlabel('Email', 'email', true, 'Enter email here', 'email', 'email', null) !!}
                                            @endif
                                            @if ($existing_merchant)
                                                <a class="float-end mt-1 terms-add" href="javascript:void(0)"
                                                    wire:click="changeEmail">Change Email</a>
                                            @endif
                                        </div>
                                    </div>


                                    <div class="col-12 add-seller-form-footer">
                                        <div class="w-100 add-seller-form-footer-content">
                                            @if ($existing_merchant)
                                                <div class="alert alert-info">
                                                    This email is already registered as a merchant. You can still create
                                                    invoice for this account.
                                                </div>

                                                <div
                                                    class="w-100 d-flex justify-content-md-end justify-content-center align-items-center flex-md-row flex-col">
                                                    <a style="text-decoration: none"
                                                        class="col-md-auto col-12 add-seller-cancel-button"
                                                        href="{{ route('merchants.index') }}">
                                                        Cancel
                                                    </a>
                                                    <button wire:click="sendInvitationToExisting"
                                                        wire:loading.attr="disabled"
                                                        class="col-md-auto add-seller-save-button col-12 ms-md-3 mt-2 mt-md-0"
                                                        type="button">
                                                        <span wire:loading>
                                                            <span class="spinner-border spinner-border-sm" role="status"
                                                                aria-hidden="true"></span> Sending...
                                                        </span>
                                                        <span wire:loading.remove>
                                                            Create Invoice
                                                        </span>
                                                    </button>
                                                </div>
                                            @else
                                                <div
                                                    class="w-100 d-flex justify-content-md-end justify-content-center align-items-center flex-md-row flex-col">
                                                    <a style="text-decoration: none"
                                                        class="col-md-auto col-12 add-seller-cancel-button"
                                                        href="{{ route('merchants.index') }}">
                                                        Cancel
                                                    </a>
                                                    <button wire:click="checkEmail" wire:loading.attr="disabled"
                                                        class="col-md-auto add-seller-save-button col-12 ms-md-3 mt-2 mt-md-0"
                                                        type="button">
                                                        <span wire:loading>
                                                            <span class="spinner-border spinner-border-sm" role="status"
                                                                aria-hidden="true"></span> Searching...
                                                        </span>
                                                        <span wire:loading.remove>
                                                            Search
                                                        </span>
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                <div style="{{ !$is_new_merchant ? 'display: none; visibility: hidden;' : '' }}">
                                    <div class="row">
                                        <div class="col-md-12 col-xs-12 mt-3">
                                            {!! textInputWithoutlabel('Email', 'email', true, 'Enter email here', 'email', 'email', null, ['disabled=true']) !!}
                                            <a class="float-end mt-1 text-primary" href="javascript:void(0)"
                                                wire:click="changeEmail">Change Email</a>
                                        </div>
                                        <div class="col-md-6 col-xs-12 mt-3">
                                            {!! textInputWithoutlabel('First Name', 'f_name', true, 'Enter First Name', 'text', 'f_name', null, [
                                                'style' => '',
                                                'class' => 'col-12 w-100',
                                            ]) !!}
                                        </div>
                                        <div class="col-md-6 col-xs-12 mt-3">
                                            {!! textInputWithoutlabel('Last Name', 'l_name', true, 'Enter Last Name', 'text', 'l_name', null, [
                                                'style' => '',
                                                'class' => 'col-12 w-100',
                                            ]) !!}
                                        </div>
                                        <div class="col-md-6 col-xs-12 mt-3">
                                            <div wire:ignore>
                                                <input wire:model="phone_number" name="phone_number"
                                                    class="form-control @error('phone_number') is-invalid @enderror"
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

                                    <div class="row">
                                        <div class="col-12 mt-4">
                                            <b>Business Information</b>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 col-xs-12 mt-3">
                                            {!! textInputWithoutlabel(
                                                'Company Name',
                                                'company_name',
                                                true,
                                                'Enter Company Name',
                                                'text',
                                                'company_name',
                                                null,
                                                ['style' => '', 'class' => 'col-12 w-100'],
                                            ) !!}
                                        </div>
                                        <div class="col-sm-6 col-xs-12">

                                            @php
                                                $options = [];
                                                for ($i = 1; $i <= 12; $i++) {
                                                    $options[$i] = date('F', mktime(0, 0, 0, $i, 10, 2024));
                                                }
                                            @endphp
                                            <div class="form-group mt-3">
                                                <select wire:model="start_month"
                                                    class="form-control form-select select-with-icon" name="start_month"
                                                    id="month">
                                                    <option value="" disabled selected>Business Start Month</option>
                                                    @foreach ($options as $key => $option)
                                                        <option value="{{ $key }}"
                                                            {{ old('start_month') != null && old('start_month') == $key ? 'selected' : '' }}
                                                            id="{{ $option }}">{{ $option }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @error('start_month')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-sm-6 col-xs-12">
                                            @php
                                                $optionsYear = [];
                                                for ($i = date('Y'); $i >= 1990; $i--) {
                                                    $optionsYear[$i] = $i;
                                                }
                                            @endphp

                                            <div class="form-group mt-3">
                                                <select wire:model="start_year"
                                                    class="form-control form-select select-with-icon" name="start_year"
                                                    id="year">
                                                    <option value="" disabled selected>Business Start year</option>
                                                    @foreach ($optionsYear as $key => $option)
                                                        <option value="{{ $key }}"
                                                            {{ old('start_year') != null && old('start_year') == $key ? 'selected' : '' }}
                                                            id="{{ $option }}">{{ $option }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @error('start_year')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>


                                        <div class="col-md-6 col-xs-12 mt-3">
                                            {!! selectInputWithOutLabel(
                                                'Business Type',
                                                'business_type',
                                                true,
                                                $placeholder = null,
                                                $business_types,
                                                'business_type',
                                            ) !!}
                                        </div>
                                        <div class="col-md-6 col-xs-12 mt-3">
                                            {!! textInputWithoutlabel(
                                                'Tax ID <small>(9 digits only)</small> ',
                                                'tax_id',
                                                true,
                                                'Tax ID <small>(9 digits only)</small>',
                                                null,
                                                'tax_id',
                                                null,
                                                ['maxlength=10', 'minlength=9', 'pattern' => '\d*', 'inputmode' => 'numeric'],
                                            ) !!}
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

                                        <div class="col-md-6 col-xs-12">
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
                                    <div class="row">
                                        <div class="col-12 mt-4">
                                            <b>Address Information </b>
                                        </div>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-md-12 col-xs-12">
                                            <input wire:model="address" wire:ignore name="address"
                                                class="form-control @error('address') is-invalid @enderror" id="address1"
                                                type="text" placeholder="Enter Address" required>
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
                                        <input type="hidden" id="address2" />
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-6 col-xs-12">
                                            {!! textInputWithoutlabel('City', 'city', true, null, null, 'city') !!}
                                        </div>
                                        <div class="col-sm-6 col-xs-12 mt-3 mt-sm-0">
                                            {!! textInputWithoutlabel('State', 'state', true, null, null, 'state') !!}
                                            <div class="invalid-feedback mt-1">
                                                <div class="d-flex justify-content-between">
                                                    <p class="error-message state-error">
                                                        @error('state')
                                                            {{ $message }}
                                                        @enderror
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                       
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-sm-6 col-xs-12">
                                            {!! textInputWithoutlabel('Zip Code', 'zip', true, null, null, 'zip') !!}
                                        </div>
                                        <div class="col-sm-6 col-xs-12 mt-3 mt-sm-0">
                                            {!! textInputWithoutlabel('Country', 'country', true, null, null, 'country') !!}
                                        </div>
                                    </div>
                                    <div class="row mt-3">
                                        <div class="col-12 add-seller-form-footer">
                                            <div class="w-100 add-seller-form-footer-content">
                                                <div
                                                    class="w-100 d-flex justify-content-md-end justify-content-center align-items-center flex-md-row flex-col">
                                                    <a style="text-decoration: none"
                                                        class="col-md-auto col-12 add-seller-cancel-button"
                                                        href="{{ route('customer.pending.invoice.seller') }}">
                                                        Cancel
                                                    </a>

                                                    <button id="submitUser" wire:loading.attr="disabled"
                                                        class="col-md-auto add-seller-save-button col-12 ms-md-3 mt-2 mt-md-0"
                                                        type="button">
                                                        <span wire:loading>
                                                            <span class="spinner-border spinner-border-sm" role="status"
                                                                aria-hidden="true"></span> Saving...
                                                        </span>
                                                        <span wire:loading.remove>
                                                            Continute & Create Invoice
                                                        </span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>


                            </div>
                        @else
                            <div class="m-3 p-3"> <!-- Add 'text-right' here -->
                                <div class="alert alert-danger">
                                    You don't have any active subscription. Please subscribe to a plan to add a new seller.
                                </div>
                                <div class=" text-center">
                                    <a class="btn btn-primary" href="{{ route('customer.view-subscriptions') }}">View
                                        Subscription Plans</a>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@if ($subscription || $user->allow_user)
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
            avgMonthlySpend.addEventListener('input', function(e) {
                e.target.value = formatNumber(e.target.value);
            });

            annualRevenue.addEventListener('input', function(e) {
                e.target.value = formatNumber(e.target.value);
            });

            avgMonthlySpend.addEventListener('keypress', restrictInputToNumbers);
            annualRevenue.addEventListener('keypress', restrictInputToNumbers);


            var input = document.querySelector("#phone");
            var iti = window.intlTelInput(input, {
                utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
                onlyCountries: ['us'],
            });

            input.addEventListener('keyup', function() {
                if (iti.isValidNumber()) {
                    input.classList.remove('border-danger');
                    document.querySelector(".help-link").innerText = "";
                } else {
                    document.querySelector(".help-link").innerText = "Invalid Phone Number";
                    input.classList.add('border-danger');
                }
            });

            input.addEventListener('change', function() {
                if (iti.isValidNumber()) {
                    input.classList.remove('border-danger');
                } else {
                    input.classList.add('border-danger');
                }
            });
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
        </script>

        <script
            src="https://maps.googleapis.com/maps/api/js?key={{ env('GOOGLE_MAP_KEY') }}&callback=initAutocomplete&libraries=places&v=weekly"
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
                    componentRestrictions: {
                        country: ["us", "ca"]
                    },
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
                document.querySelector("#submitUser").addEventListener("click", function(e) {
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

                    var stateValue = document.querySelector("#state").value;
                    if (stateValue.length > 3) {
                    submitform = false;
                    document.querySelector("#state").classList.add('border-danger');
                    document.querySelector(".state-error").innerText = "State value must not exceed 3 characters.";
                    } else {
                    document.querySelector("#state").classList.remove('border-danger');
                    document.querySelector(".state-error").innerText = "";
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
                            'state': stateValue,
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
@endif
