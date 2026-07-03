<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.reviewBuyer')] class extends Component {
    public $business_types;

    public function mount()
    {
        $this->business_types = \App\Models\BusinessType::pluck('name', 'name');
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
            <div class="rs1-details-wrapper d-flex justify-content-center align-items-center flex-col gap-3 w-100">
                <div
                    class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                    <div class="w-100">
                        <label for="f_name" class="form-label">First Name</label>
                        <input placeholder="Enter First Name" type="text" class="form-control" id="f_name">
                    </div>
                    <div class="w-100 ms-md-3 mt-3 mt-md-0">
                        <label for="l_name" class="form-label">Last Name</label>
                        <input placeholder="Enter Last Name" type="text" class="form-control" id="l_name">
                    </div>
                </div>
                <div class="col-12">
                    <label for="email" class="form-label">Email Address</label>
                    <input placeholder="Enter Email" type="email" class="form-control" id="email">
                </div>
                <div class="col-12">
                    <label for="phone" class="form-label">Phone Number</label>
                    <input placeholder="Enter Phone Number" type="text" class="form-control" id="phone">
                </div>
                <div class="col-12">
                    <label for="c_name" class="form-label">Company Name</label>
                    <input placeholder="Enter Company Name" type="text" class="form-control" id="c_name">
                </div>
                <div class="col-12">
                    <label for="taxid" class="form-label">Tax ID</label>
                    <input placeholder="TaxID" type="text" class="form-control" id="taxid">
                </div>
                <div class="col-12">
                    <label for="b_type" class="form-label">Business Type</label>
                    <select id="b_type" class="form-select" aria-label="Buisness Type">
                        <option selected>Select Business Type</option>
                        <option value="1">One</option>
                        <option value="2">Two</option>
                        <option value="3">Three</option>
                    </select>
                </div>
                <div
                    class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                    <div class="w-100">
                        <label for="b_start" class="form-label">Business Start Month</label>
                        <select id="b_start" class="form-select" aria-label="Buisness Start Month">
                            <option selected>Business Start Month</option>
                            <option value="1">One</option>
                            <option value="2">Two</option>
                            <option value="3">Three</option>
                        </select>
                    </div>
                    <div class="w-100 ms-md-3 mt-3 mt-md-0">
                        <label for="b_start_year" class="form-label">Business Start Year</label>
                        <select id="b_start_year" class="form-select" aria-label="Buisness Start Year">
                            <option selected>Business Start Year</option>
                            <option value="1">One</option>
                            <option value="2">Two</option>
                            <option value="3">Three</option>
                        </select>
                    </div>
                </div>
                <div
                    class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                    <div class="w-100">
                        <label for="monthly_spend" class="form-label">Average Monthly Spend</label>
                        <div class="input-group">
                            <span class="input-group-text" id="monthly_spend">$</span>
                            <input type="text" class="form-control br-left-0" placeholder="6.000"
                                aria-label="Average Monthly Spend" aria-describedby="monthly_spend">
                        </div>
                    </div>
                    <div class="w-100 ms-md-3 mt-3 mt-md-0">
                        <label for="annual_revenue" class="form-label">Annual Revenue</label>
                        <div class="input-group">
                            <span class="input-group-text" id="annual_revenue">$</span>
                            <input type="text" class="form-control br-left-0" placeholder="300.000"
                                aria-label="Annual Revenue" aria-describedby="annual_revenue">
                        </div>
                    </div>
                </div>
                <div class="col-12">
                    <label for="address" class="form-label">Address</label>
                    <input placeholder="Enter Address" type="text" class="form-control" id="address">
                </div>
                <div class="col-12">
                    <label for="country" class="form-label">Country</label>
                    <select id="country" class="form-select" aria-label="Country">
                        <option selected>Select Country</option>
                        <option value="1">One</option>
                        <option value="2">Two</option>
                        <option value="3">Three</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="state" class="form-label">State</label>
                    <select id="state" class="form-select" aria-label="State">
                        <option selected>Select State</option>
                        <option value="1">One</option>
                        <option value="2">Two</option>
                        <option value="3">Three</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="city" class="form-label">City</label>
                    <select id="city" class="form-select" aria-label="City">
                        <option selected>Select City</option>
                        <option value="1">One</option>
                        <option value="2">Two</option>
                        <option value="3">Three</option>
                    </select>
                </div>
                <div class="col-12">
                    <label for="zip" class="form-label">Zip Code</label>
                    <input placeholder="Enter Zip Code" type="text" class="form-control" id="zip">
                </div>
            </div>
        </div>
        <div
            class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
            <a href="{{ route('review-details') }}" class="rs1-back-button w-100 text-center" href="">
                Back
            </a>
            <a href="{{ route('review-details') }}" class="rs1-next-button w-100 text-center" href="">
                Save
            </a>
        </div>
        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
            Steps add krny hein Muhammad Ullah bro :-p
        </div>
    </div>
</div>
