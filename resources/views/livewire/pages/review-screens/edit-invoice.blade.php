<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\User;
use Illuminate\Support\Facades\Log;

new #[Layout('layouts.reviewBuyer')] class extends Component {
    public $is_check_30_days = false,
        $is_check_60_days = false,
        $is_check_90_days = false;
    public $is_merchant_fee_days = 30;
    public $invoice_description, $due_date;
    public $line_items = [];
    public $types = [];
    public $selected_type = '';
    public $invoice;
    public $invoiceJson;
};
?>

<div class="container-fluid col-12 col-md-9 col-lg-8 col-xl-7 mt-3">
    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
        <div class="rs1-heading w-100 text-center">
            Edit Invoice
        </div>
        <div class="rs1-subheading mt-1 col-md-9 col-12 text-center">
            Please review and update your registration information. This information will be used to create an account
            for you
        </div>

        <form
            style="border-radius: 12px;
                padding:24px;
                border: 1px solid #EAECF0;
                background: #FFF"
            wire:submit.prevent="save" action="#" method="POST" class="w-100 mt-4 p-3">
            <div>
                @include('layouts.includes.loader')
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <div class="form-group">
                            <label
                                style="font-size: 14px;
                                    font-weight: 600; color:#344054">Invoice
                                Description</label>
                            <textarea class="form-control" placeholder="Enter your invoice description..." name="description" rows="4"
                                wire:model="invoice_description"></textarea>
                            @error('invoice_description')
                                <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="w-100">
                        <div class="col-md-6 mb-3">
                            <div class="form-group">
                                <label
                                    style="font-size: 14px;
                                        font-weight: 600; color:#344054">
                                    Please Select the due date for your invoice:
                                </label>
                                <div class="input-group"><span class="input-group-text"><svg
                                            class="icon icon-xs text-gray-600" fill="currentColor" viewBox="0 0 20 20"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path fill-rule="evenodd"
                                                d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                                                clip-rule="evenodd"></path>
                                        </svg> </span><input class="form-control br-left-0" type="date"
                                        placeholder="dd/mm/yyyy" required="" wire:model="due_date">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label
                                style="font-size: 14px;
                                    font-weight: 600; color:#344054">
                                Please select preferred terms for seller's review:</label>
                            <ul class="list-unstyled list-inline d-sm-flex">
                                <li class="mx-3">
                                    <div class="form-check">
                                        <input id="30_days" style="cursor: pointer" class="form-check-input"
                                            type="checkbox" value="" wire:model.live="is_check_30_days">
                                        <label for="30_days"
                                            style="font-size: 14px;
                                                font-weight: 500; color:#344054; cursor: pointer"
                                            class="form-check-label">30 Days</label>
                                    </div>
                                </li>
                                <li class="mx-3">
                                    <div class="form-check">
                                        <input id="60_days" style="cursor: pointer" class="form-check-input"
                                            type="checkbox" value="" wire:model.live="is_check_60_days">
                                        <label for="60_days"
                                            style="cursor: pointer; font-size: 14px;
                                                font-weight: 500; color:#344054"
                                            class="form-check-label">60 Days</label>
                                    </div>
                                </li>
                                <li class="mx-3">
                                    <div class="form-check">
                                        <input id="90_days" style="cursor: pointer" class="form-check-input"
                                            type="checkbox" value="" wire:model.live="is_check_90_days">
                                        <label for="90_days"
                                            style="cursor: pointer; font-size: 14px;
                                                font-weight: 500; color:#344054"
                                            class="form-check-label">90 Days</label>
                                    </div>
                                </li>
                            </ul>


                        </div>
                        @if ($is_check_30_days || $is_check_60_days || $is_check_90_days)
                            <div class="col-md-6 mb-3">
                                <label
                                    style="font-size: 14px;
                                font-weight: 600; color:#344054">Please
                                    select your preferred fees you want seller to cover for
                                    their review:</label>
                                <ul class="list-unstyled list-inline d-sm-flex">
                                    @if ($is_check_30_days || $is_check_60_days || $is_check_90_days)
                                        <li class="mx-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" id="30_days_d" class="form-check-input"
                                                    type="radio" value="30" name="is_merchant_days"
                                                    wire:model="is_merchant_fee_days">
                                                <label for="30_days_d"
                                                    style="cursor: pointer; font-size: 14px;
                                                font-weight: 500; color:#344054"
                                                    class="form-check-label">30 Days</label>
                                            </div>
                                        </li>
                                    @endif
                                    @if ($is_check_60_days || $is_check_90_days)
                                        <li class="mx-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" id="60_days_d" class="form-check-input"
                                                    type="radio" value="60" name="is_merchant_days"
                                                    wire:model="is_merchant_fee_days">
                                                <label for="60_days_d"
                                                    style="cursor: pointer; font-size: 14px;
                                                font-weight: 500; color:#344054"
                                                    class="form-check-label">60 Days</label>
                                            </div>
                                        </li>
                                    @endif
                                    @if ($is_check_90_days)
                                        <li class="mx-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" id="90_days_d"
                                                    class="form-check-input" type="radio" value="90"
                                                    name="is_merchant_days" wire:model="is_merchant_fee_days">
                                                <label for="90_days_d"
                                                    style="cursor: pointer; font-size: 14px;
                                                font-weight: 500; color:#344054"
                                                    class="form-check-label">90 Days</label>
                                            </div>
                                        </li>
                                    @endif

                                    @if ($user->is_none_allowed)
                                        <li class="mx-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" class="form-check-input"
                                                    type="radio" value="0" name="is_merchant_days"
                                                    wire:model="is_merchant_fee_days">
                                                <label
                                                    style="cursor: pointer; font-size: 14px;
                                                font-weight: 500; color:#344054"
                                                    class="form-check-label">None</label>
                                            </div>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        @endif
                    </div>
                    <div style="margin-top: -1%" class="w-100">
                        @foreach ($line_items as $key => $row)
                            <div class="col-md-12 mb-4">
                                <div class="card border shadow mb-1">
                                    <div
                                        class="card-header p-3 d-flex justify-content-between align-items-center flex-row">
                                        <h1
                                            style="font-size: 20px;
                                            font-weight: 600;
                                            color:#101828
                                            ">
                                            Product # {{ $key + 1 }}</h1>
                                        <div>
                                            <button type="button"
                                                style="border-radius: 8px;
                                                    color:#fff;
                                                    font-weight:600;
                                                    font-size:14px;
                                                    border: 1px solid #FF007A;
                                                    background: #FF007A;
                                                    padding: 10px 14px;
                                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                                wire:click="removeRow({{ $key }})">
                                                Remove
                                            </button>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                    <label
                                                        style="font-size: 14px;
                                                        font-weight: 600; color:#344054">Name</label>
                                                    <input wire:model="line_items.{{ $key }}.name"
                                                        class="form-control" placeholder="Enter Product Name">
                                                </div>
                                                @error('line_items.' . $key . '.name')
                                                    <span class="invalid-feedback">This field required</span>
                                                @enderror

                                            </div>
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">

                                                    <label
                                                        style="font-size: 14px;
                                                        font-weight: 600; color:#344054"
                                                        for="annual_revenue">Price per Item</label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">
                                                            $
                                                        </span>
                                                        <input type="text" inputmode="numeric"
                                                            class="form-control br-left-0"
                                                            placeholder="Price per Item"
                                                            wire:model="line_items.{{ $key }}.price">
                                                    </div>
                                                </div>
                                                @error('line_items.' . $key . '.price')
                                                    <span class="invalid-feedback">This field required</span>
                                                @enderror

                                            </div>
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                    <label
                                                        style="font-size: 14px;
                                                        font-weight: 600; color:#344054">Quantity</label>
                                                    <input wire:model="line_items.{{ $key }}.qty"
                                                        class="form-control" min="1" type="text"
                                                        inputmode="numeric" placeholder="0" pattern="[0-9]+">
                                                </div>
                                                @error('line_items.' . $key . '.qty')
                                                    <span class="invalid-feedback">This field required</span>
                                                @enderror

                                            </div>
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                    <label
                                                        style="font-size: 14px;
                                                        font-weight: 600; color:#344054">Description</label>
                                                    <input wire:model="line_items.{{ $key }}.description"
                                                        class="form-control" type="text"
                                                        placeholder="Enter product description...">
                                                </div>
                                                @error('line_items.' . $key . '.description')
                                                    <span class="invalid-feedback">This field required</span>
                                                @enderror

                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        <div class="col-md-12 mb-3">
                            <button type="button"
                                style="border-radius: 8px;
                                border: 1px solid #FF007A;
                                background: #FF007A;
                                padding: 10px 14px;
                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                class="d-flex justify-content-center align-items-center flex-row" wire:click="addRow">
                                <div style="color: #fff;font-weight:600; font-size:14px"
                                    class="d-flex justify-content-center align-items-center">
                                    +
                                </div>
                                <div class="d-flex justify-content-center align-items-center"
                                    style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                                    Add Line Item
                                </div>
                            </button>
                        </div>

                    </div>
                </div>
            </div>

            <div
                class="w-100 mt-2 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
                <a href="{{ route('review-invoice') }}" class="rs1-back-button w-100 text-center" href="">
                    Back
                </a>
                <a href="{{ route('review-invoice') }}" class="rs1-next-button w-100 text-center" href="">
                    Save
                </a>
            </div>
        </form>
        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
            Steps add krny hein Muhammad Ullah bro :-p
        </div>
    </div>
</div>



@push('css')
    <link href="{{ asset('css/app.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">

    <style>
        p {
            margin: 0;
            padding: 0;
            margin-bottom: 5px !important;
        }

        .logo-qp {
            flex-shrink: 0;
            width: 125px;
            height: 36px;
            position: relative;
            object-fit: cover;
        }
    </style>
@endpush
