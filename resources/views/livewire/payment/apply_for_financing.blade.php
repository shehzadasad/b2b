<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Log;
use App\Traits\CustomerIo;
new #[Layout('layouts.payment')] class extends Component {

    use CustomerIo;
    public $uuid = null;
    public $invoice = null;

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
    public $password;
    public $confirm_password;
    public $customer_account_json;
    public $accinfovalidated=false;


    public function mount($uuid)
    {
//        $invoice = \App\Models\Invoice::where('uuid', $uuid)->first();
        $this->invoice = \App\Models\Invoice::where('uuid', $uuid)->first();
        if (!$this->invoice) {
            abort(404);
        }

        $this->business_types = \App\Models\BusinessType::pluck('name', 'name');
        $this->setvalues();
    }

    public function setvalues()
    {
        $customer = $this->invoice->customer;
//        $company = $this->invoice->customer_company;
        if (!$customer) {
            abort(404);
        }

        $this->email = $customer->email;

//        if ($customer->is_dummy!=1) {
//            $this->f_name =  $customer->first_name;
//            $this->l_name =  $customer->last_name;
//            $this->phone_number =  $customer->phone_number;
//            $this->phone_number2 =  $customer->phone_number;
//            $this->company_name =  $customer->company_name;
//            $this->start_month =  $customer->start_month;
//            $this->start_year =  $customer->start_year;
//            $this->business_type =  $customer->business_type;
//            $this->avg_monthly_spend =  $customer->avg_monthly_spend;
//            $this->annual_revenue =  $customer->annual_revenue;
//            $this->address =  $customer->address;
//            $this->address2 =  $customer->short_address;
//            $this->city =  $customer->city;
//            $this->state =  $customer->state;
//            $this->zip =  $customer->zip;
//            $this->country =  $customer->country;
//            $this->tax_id =  $customer->tax_id;
//        }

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

        $this->customer_account_json = json_encode($validated);

        $this->accinfovalidated=true;

    }

    public function updateCustomerInfomartion()
    {

        $validated = $this->validate([
            'password' => 'required|min:8',
            'confirm_password' => 'required|same:password',
        ], [
            'password.required' => 'Password is required',
            'password.min' => 'Password must be at least 8 characters',
            'confirm_password.required' => 'Confirm Password is required',
            'confirm_password.same' => 'Password and Confirm Password must match',
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {

            $user = $this->invoice->customer;
            $user->password = \Illuminate\Support\Facades\Hash::make($this->password);
            $user->email_verified_at = \Carbon\Carbon::now();
            $user->type = 'customer';
            $user->login_type = 'customer';

            $json = json_decode($this->customer_account_json);

            $user->first_name = $json->f_name;
            $user->last_name = $json->l_name;
            $user->phone_number = $json->full_phone_number;
            $user->is_dummy = 0;
            $user->save();

            /*
             * FOR BUSINESS
             * */
            $business = $user->company();
            $business->company_name = $json->company_name;
            $business->start_month = $json->start_month;
            $business->start_year = $json->start_year;
            $business->tax_id = str_replace('-', '', $json->tax_id);
            $business->industry_type = $json->business_type;
            $business->annual_revenue = formatCurrency($json->annual_revenue, true);
            $business->avg_monthly_spend = formatCurrency($json->avg_monthly_spend, true);
            $business->save();


            /*
             * FOR ADDRESS
             * */

               $address = \App\Models\UserAddress::where('company_id', $business->id)->first();
               if (!$address) {
                   $address = new \App\Models\UserAddress();
                   $address->user_id = $user->id;
                   $address->company_id = $business->id;
               }

                $addressArry = explode(',', $json->address);
                $address->address = $json->address;

                $address->short_address = isset($addressArry[0]) ? $addressArry[0] : '';

                $address->city = $json->city;
                $address->state = $json->state;
                $address->zip = $json->zip;
                $address->country = $json->country;
                $address->save();


                \Illuminate\Support\Facades\DB::commit();

                try {
                    $anonymousId = $this->generateUniqueId();

                    $type = $user->type == 'merchant' ? 'seller' : 'buyer';

                    $createCompany = $this->trackAnonymousPageEvent($anonymousId,'payment_page_apply_for_net_terms',array());

                    $createCompany = $this->createCompany($business, $type);
                    Log::info('company created response having userId - ' . $user->id . ' Response: ' . json_encode($createCompany));
                    $createUser = $this->createUser($user, $anonymousId, $business->company_name);
                    Log::info('user created response having userId - ' . $user->id . ' Response: ' . json_encode($createUser));
                    $this->associateAnonymousIdToUser($user->id, $anonymousId);
                    $role = 'owner';
                    $associateToCompany = $this->associateToCompany($user, $role, $business);

                    Log::info('associationToCompany created response having userId - ' . $user->id . ' Response: ' . json_encode($associateToCompany));

                    $attributesArray = ['anonymousId' => $anonymousId, 'userId' => $user->id, 'user_email' => $user->email, 'company_id' => $business->id, 'company_name' => $business->company_name, 'type' => $user->type];

                    $customerIoResponse = $this->trackEvent($user->id, 'sign_up_completed_through_payment_page', $attributesArray);
                } catch (\Exception $exception) {
                    Log::error('Error while logging customerio event - sign_up_completed having anonymousId - ' .$anonymousId . ' with exception - ' . $exception->getMessage());
                }


                auth()->loginUsingId($user->id);
                $this->dispatch('alert_pop', 'success', 'Account created successfully.');
                return redirect()->route('customer.dashboard');



        } catch (\Exception $e) {
            \Illuminate\Support\Facades\DB::rollBack();
            $this->dispatch('alert_pop', 'error', 'Something went wrong, please try again later.');
        }

    }

    public function with()
    {
        $customer = $this->invoice->customer;


        return [
            'invoice' => $this->invoice,
            'customer' => $customer

        ];

    }


}; ?>
<div class="container col-12 col-md-9 col-lg-8 col-xl-7 mt-3">
    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
        <div class="rs1-heading w-100 text-center">
            This information will be used to create an account for you.
        </div>
        @if(!$accinfovalidated)
        <div class="rs1-wrapper  w-100 mt-4">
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
            <a href="{{ route('invoice.payment.index', $invoice->uuid) }}" class="rs1-back-button w-100 text-center">
                Back
            </a>
            <a href="javascript:void(0)" class="rs1-next-button w-100 text-center" id="submitUser"
               wire:loading.attr="disabled">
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
        @else
            <div class="rs1-wrapper  w-100 mt-4">
                <div class="rs1-account-details text-center">
                    Set Password
                </div>
                <div class="rs1-details-wrapper">
                    <div class="col-12 mt-3">
                        {!! textInput('Password','password',true,"Enter Password",'password',"password",null,array('style'=>"",'class'=>'col-12 w-100')) !!}
                    </div>
                    <div class="col-12 mt-3">
                        {!! textInput('Confirm Password','confirm_password',true,"Enter Confirm Password",'password',"confirm_password",null,array('style'=>"",'class'=>'col-12 w-100')) !!}
                    </div>
                </div>
            </div>
            <div
                class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
                <a href="{{ route('invoice.payment.index', $invoice->uuid) }}" class="rs1-back-button w-100 text-center">
                    Back
                </a>
                <a href="javascript:void(0)" class="rs1-next-button w-100 text-center" wire:click="updateCustomerInfomartion"
                   wire:loading.attr="disabled">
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
        @endif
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

