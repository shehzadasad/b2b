<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\InvoiceItem;

new #[Layout('layouts.reviewBuyer')] class extends Component {
    use \App\Traits\OatfiConnect;

    public $user;
    public $invoice;
    public $duration = 60;

    public $tax_amount = 0;
    public $discount_amount = 0;

    public $oatfi_invoice;

    public $oatfi_invoice_loan;
    public $oatfi_invoice_terms;

    public $company;

    public $from_address;
    public $to_address;

    public function mount($id = null)
    {
        $this->user = loggedInUser();
        // $this->company = $this->user->company();
        try {
            if ($id) {
                $invoice_id = decrypt($id);
                $this->invoice = Invoice::findorfail($invoice_id);
                $this->reloadData();
            }
        } catch (\Exception $exception) {
            return redirect()->back(); // Redirect back on failure
        }
    }

    public function reloadData()
    {
        $this->oatfi_invoice = $this->invoice->oatfi_invoice;
        $this->oatfi_invoice_terms = $this->invoice->oatfi_invoice_terms_conditions_last;

        $this->oatfi_invoice_loan = $this->invoice->oatfi_invoice_loan;

        //        if ()
    }

    public function save()
    {
        try {
            $this->dispatch('alert_pop', 'success', 'Information added successfully');
            $this->addFn();
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
        }
    }
};
?>

<div class="container col-12 col-md-9 mt-3">
    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
        <div class="rs1-heading w-100 text-center">
            Review Invoice
        </div>
        <div class="rs1-subheading mt-1 col-md-6 col-12 text-center">
            Please review and update your registration information. This information will be used to create an account
            for you
        </div>
        <div style="border-radius: 12px;
                    padding:24px;
                    border: 1px solid #EAECF0;
                    background: #FFF"
            class="w-100 d-flex mt-4 justify-content-center align-items-center">
            <div class="w-100 p-3">

                {{-- Invoice Header --}}

                <div style="background: #FF007A"
                    class="rounded p-3 d-flex justify-content-center flex-col flex-lg-row align-items-center w-100">
                    <div
                        class="col-lg-6 d-flex justify-content-center justify-content-lg-start align-items-center flex-col flex-lg-row">
                        {{-- <div class="">
                                        <img src="{{ url('/assets/images/logo_capsule.png') }}"
                                            style="height: 100pt; width:250pt" class="img-fluid" alt="">
                                    </div> --}}
                        <div
                            class="w-100 d-flex justify-content-center justify-content-lg-start align-items-center flex-col">
                            <div style="font-size: 20px;
                                        font-weight: 700;"
                                class="w-100 text-white text-lg-start text-center">
                                INVOICE
                            </div>
                            <div style="font-size: 14px;
                                        font-weight: 400;"
                                class="text-white w-100 text-lg-start text-center">
                                Company Name
                            </div>
                            <div style="font-size: 14px;
                                        font-weight: 400;"
                                class="text-white w-100 text-lg-start text-center">
                                123 Main
                                , Islamabad,
                                Federal
                                ,<br>46000
                                , Pakistan
                            </div>
                        </div>
                    </div>
                    <div
                        class="col-lg-6 mt-2 mt-lg-0 d-flex justify-content-center justify-content-lg-end align-items-center flex-col">
                        <div class="w-100 d-flex justify-content-center justify-content-lg-end align-items-center">
                            <div style="background: #fff; width:min-content"
                                class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                <svg width="15" height="16" viewBox="0 0 132 260" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="M0 27.8721V160L40.3029 131.49L132 67.7661L131.992 63.6904L91.6892 35.6821V46.9487L40.3029 82.6592V0L0 27.8721Z"
                                        fill="url(#paint0_linear_61_3)" />
                                    <path
                                        d="M132 232.128V100L91.6971 128.51L0 192.234L0.00787167 196.31L40.3108 224.318V213.051L91.6971 177.341V260L132 232.128Z"
                                        fill="url(#paint1_linear_61_3)" />
                                    <defs>
                                        <linearGradient id="paint0_linear_61_3" x1="87.4243" y1="289.769"
                                            x2="-27.4222" y2="68.9572" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#EC008C" />
                                            <stop offset="1" stop-color="#FC6767" />
                                        </linearGradient>
                                        <linearGradient id="paint1_linear_61_3" x1="87.4243" y1="289.769"
                                            x2="-27.4222" y2="68.9572" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#EC008C" />
                                            <stop offset="1" stop-color="#FC6767" />
                                        </linearGradient>
                                    </defs>
                                </svg>
                                <div style="color: #000;
                                              font-size: 10px;
                                              font-weight: 600;"
                                    class="ms-1">
                                    Harvv
                                </div>
                            </div>
                        </div>
                        <div class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                            <div style="background: #fff;"
                                class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                <div style="font-size: 10px;
                                              font-weight: 600;
                                              color:#FF007A"
                                    class="w-100">
                                    Invoice ID: #0006
                                </div>
                            </div>
                        </div>
                        <div class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                            <div style="background: #fff;"
                                class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                <div
                                    style="font-size: 10px;
                                              font-weight: 600;
                                              color:#FF007A">
                                    #0006
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bill Summary --}}

                <div class="col-12 mt-2 p-3 d-flex justify-content-start flex-col flex-lg-row align-items-start">
                    <div class="col-12 col-lg-4 d-flex justify-content-start align-items-start flex-col">
                        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                            <div style="font-size: 18px;
                                            font-weight: 600;
                                            color:#19213D"
                                class="w-100 text-start">
                                Bill To:
                            </div>
                            <div style="font-size: 12px;
                                            font-weight: 600;
                                            color:#344054"
                                class="w-100 mt-2 text-start">
                                123 Main
                                , Islamabad,
                                Federal
                                ,<br>46000
                                , Pakistan
                            </div>
                            {{-- <div style="font-size: 12px;
                                            font-weight: 600;
                                            color:#344054"
                                            class="w-100 mt-2 text-start">
                                            jordanolivas@gmail.com
                                        </div>
                                        <div style="font-size: 12px;
                                            font-weight: 600;
                                            color:#344054"
                                            class="w-100 mt-2 text-start">
                                            2451 W. Grapevine Circle Suite 565 Grapevine, TX 76051
                                        </div> --}}
                        </div>
                    </div>

                    <div class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
                        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                            <div style="font-size: 18px;
                            font-weight: 600;
                            color:#19213D"
                                class="w-100 text-start">
                                Date:
                            </div>
                            <div style="font-size: 12px;
                                        font-weight: 600;
                                        color:#344054"
                                class="w-100 mt-2 text-start">
                                Creation Date :
                                20-6-2024
                            </div>
                            <div style="font-size: 12px;
                                        font-weight: 600;
                                        color:#344054"
                                class="w-100 mt-2 text-start">
                                Due Date :
                                20-6-2024
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
                        <div class="w-100 d-flex justify-content-start align-items-center flex-row">
                            <div style="font-size: 12px;
                                        font-style: normal;
                                        font-weight: 600; 
                                        color:#182230"
                                class="w-100 text-start">
                                Terms Of payment:
                            </div>
                            <div class="w-100 d-flex justify-content-start align-items-center flex-row">
                                <div style="font-size: 12px;
                                                font-weight: 400;
                                                color:#475467"
                                    class="rounded-full p-2">
                                    30
                                </div>

                                <div style="font-size: 12px;
                                                font-weight: 500;
                                                color:#C11574;
                                                padding:2px 8px 2px 6px;
                                                border: 1px solid #FCCEEE;
                                                background: #FDF2FA;"
                                    class="ms-2 rounded-full">
                                    60
                                </div>

                                <div style="font-size: 12px;
                                                font-weight: 400;
                                                color:#475467"
                                    class="ms-2 rounded-full p-2">
                                    90
                                </div>
                            </div>
                        </div>
                        <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                            <div style="font-size: 12px;
                                        font-style: normal;
                                        font-weight: 600; 
                                        color:#182230"
                                class="w-100 text-start">
                                Payment Fees:
                            </div>
                            <div class="w-100 d-flex justify-content-start align-items-center flex-row">
                                <div style="font-size: 12px;
                                                font-weight: 400;
                                                color:#475467"
                                    class="rounded-full p-2">
                                    30
                                </div>

                                <div style="font-size: 12px;
                                            font-weight: 500;
                                            color:#C11574;
                                            padding:2px 8px 2px 6px;
                                            border: 1px solid #FCCEEE;
                                            background: #FDF2FA;"
                                    class="ms-2 rounded-full">
                                    60
                                </div>

                                <div style="font-size: 12px;
                                                font-weight: 400;
                                                color:#475467"
                                    class="ms-2 rounded-full p-2">
                                    90
                                </div>
                            </div>
                        </div>
                        <div class="mt-2 w-100">
                            <span
                                style="color: #FF007A;
                                            font-size: 12px;
                                            font-weight: 500;"
                                class="text-decoration-underline">
                                Terms & Conditions Applied
                            </span>
                        </div>
                        <div class="w-100 mt-2 d-flex justify-content-start align-items-center">
                            <button data-bs-toggle="modal" data-bs-target="#staticBackdrop"
                                style="padding:8px 12px; border-radius: 8px;
                                                    border: 1px solid #D0D5DD;
                                                    background: #FFF;
                                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                                    color:#344054;
                                                    font-size: 14px;
                                                    font-weight: 600;"
                                class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row"
                                type="submit">
                                <div class="w-100 text-center">
                                    View More Details
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Invoice Status --}}

                <div
                    class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col flex-md-row">
                    <div style="
                                    border: 1px solid #ABEFC6;
                                    background: #ECFDF3;
                                    padding: 2px 8px 2px 6px;"
                        class="d-flex rounded-pill justify-content-center justify-content-md-start align-items-center flex-row">
                        <div
                            style="color: #344054;
                                        font-size: 12px;
                                        font-weight: 500;">
                            Invoice Status:
                        </div>
                        <div style="
                                        border: 1px solid #ABEFC6;
                                        background: #ECFDF3;
                                        color:#067647;
                                        font-size: 12px;
                                        font-weight: 500;
                                        padding: 2px 8px 2px 6px;"
                            class="ms-2 rounded-pill">
                            {{ statusText('pending') }}
                        </div>
                    </div>
                    <div style="
                                    border: 1px solid #B9E6FE;
                                    background: #F0F9FF;
                                    padding: 2px 8px 2px 6px;"
                        class="d-flex mt-2 mt-md-0 rounded-pill justify-content-center justify-content-md-start align-items-center flex-row">
                        <div
                            style="color: #344054;
                                        font-size: 12px;
                                        font-weight: 500;">
                            Funding Status:
                        </div>
                        <div style="
                                        border: 1px solid #B9E6FE;
                                        background: #F0F9FF;
                                        color:#026AA2;
                                        font-size: 12px;
                                        font-weight: 500;
                                        padding: 2px 8px 2px 6px;"
                            class="ms-2 rounded-pill">
                            {{ statusText('pending') }}
                        </div>
                    </div>
                </div>

                {{-- Apply for Net Terms --}}

                <div style="border-radius: 12px;
                                padding: 24px;
                                border: 1px solid #EAECF0;
                                background: #FFF;"
                    class="w-100 mt-4">
                    <div class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
                        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                            <div style="color:#868C98;
                                                font-size: 12px;
                                                font-weight: 500;
                                                letter-spacing: 0.48px;"
                                class="w-100">
                                SELECT DURATION
                            </div>
                            <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                                <ul
                                    class="list-unstyled m-0 p-0 w-100 list-inline d-flex justify-content-start align-items-center flex-md-row flex-col">
                                    <li class="w-100">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="30_days_d_D" class="form-check-input"
                                                type="radio" value="30" name="is_merchant_days_D"
                                                {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="30_days_d_D"
                                                style="cursor: pointer; color: #344054;
                                                                    font-size: 14px;
                                                                    font-weight: 500;"
                                                class="form-check-label">30 Days</label>
                                        </div>
                                    </li>
                                    <li class="ms-md-3 w-100">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="60_days_d_D" class="form-check-input"
                                                type="radio" value="60" name="is_merchant_days_D"
                                                {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="60_days_d_D"
                                                style="cursor: pointer; color: #344054;
                                                            font-size: 14px;
                                                            font-weight: 500;"
                                                class="form-check-label">60 Days</label>
                                        </div>
                                    </li>
                                    <li class="ms-md-3 w-100">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="90_days_d_D" class="form-check-input"
                                                type="radio" value="90" name="is_merchant_days_D"
                                                {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="90_days_d_D"
                                                style="cursor: pointer; color: #344054;
                                                            font-size: 14px;
                                                            font-weight: 500;"
                                                class="form-check-label">90 Days</label>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="w-100 d-flex justify-content-md-end justify-content-center align-items-center">
                            <button
                                style="border-radius: 8px;
                                            padding: 10px 14px;
                                            border: 1px solid #FF007A;
                                            background: #FF007A;
                                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                            color:#FFF;
                                            font-size: 14px;
                                            font-weight: 600;"
                                type="submit" class="col-12 col-md-auto mt-2 mt-md-0">
                                Apply for Net Terms
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Repay Screen --}}

                <div style="border-radius: 12px;
                                padding: 24px;
                                border: 1px solid #EAECF0;
                                background: #FFF;"
                    class="w-100 mt-4">
                    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                            <div style="color:#868C98;
                                                font-size: 12px;
                                                font-weight: 500;
                                                letter-spacing: 0.48px;"
                                class="w-100">
                                Please select one of the two options in order to repay pending amount:
                            </div>
                            <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                                <ul
                                    class="list-unstyled m-0 p-0 w-100 list-inline d-flex justify-content-start align-items-center flex-md-row flex-col">
                                    <li class="col-12 col-md-auto">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="Auto_Debit_by_QP"
                                                class="form-check-input" type="radio" value="30"
                                                name="check_123" {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="Auto_Debit_by_QP"
                                                style="cursor: pointer; color: #344054;
                                                                    font-size: 14px;
                                                                    font-weight: 500;"
                                                class="form-check-label">Auto-Debit by Harvv</label>
                                        </div>
                                    </li>
                                    <li class="col-12 col-md-auto ms-md-4">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="Manual_ACH" class="form-check-input"
                                                type="radio" value="60" name="check_123"
                                                {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="Manual_ACH"
                                                style="cursor: pointer; color: #344054;
                                                            font-size: 14px;
                                                            font-weight: 500;"
                                                class="form-check-label">Manual ACH</label>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        {{-- Auto Debit by QP Check --}}

                        <div
                            class="w-100 d-flex justify-content-md-between align-items-md-end align-items-center flex-md-row flex-col">
                            <div class="d-flex justify-start align-items-center flex-md-row flex-col">
                                <div>
                                    <label
                                        style="color: #344054;
                                                       font-size: 14px;
                                                       font-weight: 500;"
                                        for="basic-url" class="form-label">Transfer ID:</label>
                                    <input type="text" class="form-control" id="basic-url"
                                        aria-describedby="basic-addon3" placeholder="">
                                </div>
                            </div>
                            <div
                                class="d-flex justify-content-md-end justify-content-center align-items-md-end align-items-center flex-row">

                                <button
                                    style="border-radius: 8px;
                                                        border: 1px solid #FF007A;
                                                        background: #FF007A;
                                                        color:#fff;
                                                        padding: 10px 14px;
                                                        font-weight:600;
                                                        font-size:14px;
                                                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                    type="button" class="col-md-auto mt-2 mt-md-0">
                                    Repay
                                </button>

                            </div>
                        </div>

                        {{-- Manual ACH Check --}}

                        <div
                            class="w-100 d-flex justify-content-md-between align-items-md-end align-items-center flex-md-row flex-col">
                            <div class="d-flex justify-start align-items-center flex-md-row flex-col">
                                <div>
                                    <label
                                        style="color: #344054;
                                                     font-size: 14px;
                                                     font-weight: 500;"
                                        for="basic-url" class="form-label">Transfer ID:</label>
                                    <input type="text" class="form-control" id="basic-url"
                                        aria-describedby="basic-addon3" placeholder="123-000-TR">
                                </div>
                                <div class="ms-md-2 mt-2 mt-md-0">
                                    <label
                                        style="color: #344054;
                                                       font-size: 14px;
                                                       font-weight: 500;"
                                        for="basic-amount" class="form-label">Input Amount:</label>
                                    <div class="input-group">
                                        <span class="input-group-text" id="basic-addon1">$</span>
                                        <input id="basic-amount" type="text" class="form-control br-left-0"
                                            aria-label="Username" aria-describedby="basic-addon1"
                                            placeholder="1000.00">
                                    </div>
                                </div>
                            </div>
                            <div
                                class="d-flex justify-content-md-end justify-content-center align-items-md-end align-items-center flex-row">
                                <button
                                    style="border-radius: 8px;
                                                        border: 1px solid #FF007A;
                                                        background: #FF007A;
                                                        color:#fff;
                                                        padding: 10px 14px;
                                                        font-weight:600;
                                                        font-size:14px;
                                                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                    type="button" class="col-md-auto mt-2 mt-md-0">
                                    Repay
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Detail Financing Offer --}}

                <div style="border-radius: 12px;
                                padding: 24px;
                                border: 1px solid #EAECF0;
                                background: #FFF;"
                    class="w-100 mt-4">
                    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                        <div style="color: #19213D;
                                            font-size: 18px;
                                            font-weight: 600;"
                            class="w-100 text-start">
                            Detail Financing Offer
                        </div>
                        <div class="w-100 mt-3 d-flex justify-content-start align-items-center flex-col">
                            <div style="color:#868C98;
                                                font-size: 12px;
                                                font-weight: 500;
                                                letter-spacing: 0.48px;"
                                class="w-100">
                                SELECT DURATION
                            </div>
                            <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                                <ul
                                    class="list-unstyled m-0 p-0 w-100 list-inline d-flex justify-content-start align-items-center flex-md-row flex-col">
                                    <li class="col-12 col-md-auto">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="30_days_F" class="form-check-input"
                                                type="radio" value="30" name="is_merchant_days_F"
                                                {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="30_days_F"
                                                style="cursor: pointer; color: #344054;
                                                                    font-size: 14px;
                                                                    font-weight: 500;"
                                                class="form-check-label">30 Days</label>
                                        </div>
                                    </li>
                                    <li class="col-12 col-md-auto ms-md-4">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="60_days_F" class="form-check-input"
                                                type="radio" value="60" name="is_merchant_days_F"
                                                {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="60_days_F"
                                                style="cursor: pointer; color: #344054;
                                                            font-size: 14px;
                                                            font-weight: 500;"
                                                class="form-check-label">60 Days</label>
                                        </div>
                                    </li>
                                    <li class="col-12 col-md-auto ms-md-4">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="90_days_F" class="form-check-input"
                                                type="radio" value="90" name="is_merchant_days_F"
                                                {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="90_days_F"
                                                style="cursor: pointer; color: #344054;
                                                            font-size: 14px;
                                                            font-weight: 500;"
                                                class="form-check-label">90 Days</label>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div
                            class="w-100 d-flex mt-2 justify-content-md-between align-items-center flex-col flex-md-row">
                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                <div style="color:#868C98;
                                               font-size: 12px;
                                               font-weight: 500;
                                               letter-spacing: 0.48px;
                                               text-transform: uppercase;"
                                    class="w-100 text-start">
                                    new due date will be:
                                </div>
                                <div style="color: #0A0D14;
                                                font-size: 14px;
                                                font-weight: 500;
                                                letter-spacing: -0.084px;"
                                    class="w-100 text-start mt-1">
                                    July 5, 2024
                                </div>
                            </div>
                            <div class="w-100 mt-2 mt-md-0 d-flex justify-content-start align-items-center flex-col">
                                <div style="color:#868C98;
                                               font-size: 12px;
                                               font-weight: 500;
                                               letter-spacing: 0.48px;
                                               text-transform: uppercase;"
                                    class="w-100 text-start">
                                    FEE AMOUNT:
                                </div>
                                <div style="color: #0A0D14;
                                                font-size: 14px;
                                                font-weight: 500;
                                                letter-spacing: -0.084px;"
                                    class="w-100 text-start mt-1">
                                    $500.00
                                </div>
                            </div>
                            <div class="w-100 mt-2 mt-md-0 d-flex justify-content-start align-items-center flex-col">
                                <div style="color:#868C98;
                                               font-size: 12px;
                                               font-weight: 500;
                                               letter-spacing: 0.48px;
                                               text-transform: uppercase;"
                                    class="w-100 text-start">
                                    REPAYMENT AMOUNT:
                                </div>
                                <div style="color: #0A0D14;
                                                font-size: 14px;
                                                font-weight: 500;
                                                letter-spacing: -0.084px;"
                                    class="w-100 text-start mt-1">
                                    $19,736.00
                                </div>
                            </div>
                        </div>
                        <div style="border-radius: 12px; border: 1px solid #D0D5DD; background: #F9FAFB; box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                            class="w-100 mt-4 d-flex justify-content-start align-items-center flex-col p-3">
                            <div class="w-100 d-flex justify-content-start align-items-center">
                                <div style="
                                                border-radius: 8px;
                                                border: 1px solid #EAECF0;
                                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05)"
                                    class="p-2">
                                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_2791_26186)">
                                            <path
                                                d="M9.99935 13.3327V9.99935M9.99935 6.66602H10.0077M18.3327 9.99935C18.3327 14.6017 14.6017 18.3327 9.99935 18.3327C5.39698 18.3327 1.66602 14.6017 1.66602 9.99935C1.66602 5.39698 5.39698 1.66602 9.99935 1.66602C14.6017 1.66602 18.3327 5.39698 18.3327 9.99935Z"
                                                stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </g>
                                        <defs>
                                            <clipPath id="clip0_2791_26186">
                                                <rect width="20" height="20" fill="white" />
                                            </clipPath>
                                        </defs>
                                    </svg>
                                </div>
                            </div>
                            <div style="color:#19213D;
                                                   font-size: 18px;
                                                   font-weight: 600;"
                                class="w-100 mt-3 text-start">
                                Invoice Terms And Conditions:
                            </div>
                            <div class="w-100 mt-3 d-flex justify-content-start align-items-center flex-col">
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    1. On due-date, repayment amount will be deducted from your connected
                                    payment
                                    method/bank account with Harvv during your onboarding. The actual deducted
                                    amount
                                    may vary depending on the payment method to cover for the transfer fees.
                                    You
                                    will also have option to repay early but it will not impact the fees
                                    charged
                                    (other than late fees).
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    2. Failure to repay by the due date will lead to addition of late fees
                                    to the
                                    total repayment amount. There will be 7 days grace period after due date
                                    and
                                    from 8th day and onwards, 1% of total pending amount will be added to
                                    the total
                                    amount per week, and it can go up to maximum of 3% per month.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    3. All the payments will be handled through Harvv and you are agreeing to the
                                    general <a class="text-decoration-underline terms-add"
                                        href="https://harvv.com/terms-and-conditions" target="_blank">Terms &
                                        Conditions</a> by Harvv.
                                </p>
                                <div class="w-100 mt-3 text-start">
                                    <div class="form-check">
                                        <input id="terms" style="cursor: pointer" class="form-check-input"
                                            type="checkbox" value="">
                                        <label for="terms"
                                            style="color:#344054; font-size: 14px; font-weight: 500;cursor: pointer;"
                                            class="form-check-label">Accepting these terms will
                                            automatically
                                            update the invoice details shown above including the due-date
                                            and the
                                            total amount to be paid.</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            class="w-100 d-flex justify-content-md-end justify-content-center align-items-center flex-md-row flex-col mt-4">
                            <button
                                style="padding:10px 14px; border-radius: 8px;
                                                border: 1px solid #D0D5DD;
                                                background: #FFF;
                                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                                color:#344054;
                                                font-size: 14px;
                                                font-weight: 600;"
                                class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row"
                                type="submit">
                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path d="M15 5L5 15M5 5L15 15" stroke="#344054" stroke-width="1.66667"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="ms-1">
                                    Reject
                                </div>
                            </button>
                            <button
                                style="padding:10px 14px; border-radius: 8px;
                                            border: 1px solid #FF007A;
                                            background: #FF007A;
                                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                            color:#fff;
                                            font-size: 14px;
                                            font-weight: 600;"
                                class="ms-md-3 mt-2 mt-md-0 col-12 col-md-auto d-flex justify-content-center align-items-center flex-row"
                                type="submit">
                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path d="M16.6663 5L7.49967 14.1667L3.33301 10" stroke="white"
                                        stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <div class="ms-1">
                                    Accept
                                </div>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Invoice Table --}}

                <div style="border-radius:12px;
                               border: 0.6px solid #EBEFF6;
                               background:  #FFF;
                               box-shadow: 0px 2px 8px 0px rgba(25, 33, 61, 0.04), 0px 1px 3px 0px rgba(25, 33, 61, 0.05);"
                    class="w-100 p-3 mt-4 table-responsive">
                    <table class="table rounded table-borderless mb-0 pb-0">
                        <thead>
                            <tr class="border-bottom">
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                                background:#FEE4E2;"
                                        class="p-2">
                                        Item
                                    </span>
                                </th>
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                            background:#FEE4E2;"
                                        class="p-2">
                                        Quantity
                                    </span>
                                </th>
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                            background:#FEE4E2;"
                                        class="p-2">
                                        Price
                                    </span>
                                </th>
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                            background:#FEE4E2;"
                                        class="p-2">
                                        Total
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @php $total=0; @endphp
                            <tr class="border-bottom">
                                <td style="color:#19213D;
                                                font-size: 14px;
                                                font-weight: 600;
                                                width: 400pt"
                                    class="py-4">Item Name</td>
                                <td style="color:#5D6481;
                                                font-size: 14px;
                                                font-weight: 400;"
                                    class="py-4">Item Quantity</td>
                                <td style="color:#5D6481;
                                                font-size: 14px;
                                                font-weight: 400;"
                                    class="py-4">Item Price</td>
                                <td style="color:#19213D;
                                                font-size: 14px;
                                                font-weight: 600;"
                                    class="py-4">Total
                                </td>
                            </tr>
                            {{-- @php
                                            $total = $total + $item->price * $item->qty;
                                        @endphp --}}

                        </tbody>
                    </table>
                </div>

                {{-- Invoice Bill Summary --}}

                @php
                    $discountAmount = $invoice->discount_amount ?? 0;
                    $taxAmount = $invoice->tax_amount ?? 0;

                    $actual_total = $total;

                    // if ($discountAmount !== null && $discountAmount !== 0) {
                    //     $discountFactor = (100 - $discountAmount) / 100;
                    //     $actual_total *= $discountFactor;
                    // }

                    // if ($taxAmount !== null && $taxAmount !== 0) {
                    //     $taxFactor = (100 + $taxAmount) / 100;
                    //     $actual_total *= $taxFactor;
                    // }

                @endphp

                <div
                    class="col-12 pt-3 pb-1 mt-2 d-flex justify-content-center justify-content-md-between align-items-start flex-md-row flex-col">
                    <div style="border-radius: 12px;
                                    border: 1px solid #D0D5DD;
                                    background: #FFF;"
                        class="col-12 py-3 px-4 col-md-6">
                        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                <div style="font-size: 18px;
                                                font-weight: 600;
                                                color:#19213D"
                                    class="w-100 text-start">
                                    Invoice Description:
                                </div>
                                <div style="font-size: 14px;
                                                font-weight: 500;
                                                color:#182230"
                                    class="w-100 mt-2 text-start">
                                    {{ $invoice->description ?? 'No description available!' }}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div style="border-radius: 12px;
                                    background:#FF007A;
                                    box-shadow: 0px 3px 12px 0px rgba(255, 35, 35, 0.33);"
                        class="col-12 py-3 mt-4 mt-md-0 px-4 col-md-5">
                        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                            <div
                                style="font-size: 14px;
                                            font-weight: 600;
                                            color:#fff">
                                Subtotal
                            </div>
                            <div
                                style="font-size: 14px;
                                            font-weight: 400;
                                            color:#fff">
                                {{ formatCurrency($total) }}
                            </div>
                        </div>
                        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                            <div
                                style="font-size: 14px;
                                        font-weight: 600;
                                        color:#fff">
                                Discount
                            </div>
                            <div
                                style="font-size: 14px;
                                        font-weight: 400;
                                        color:#fff">
                                {{-- @if ($invoice->discount_amount !== null && $invoice->discount_amount !== 0)
                                                {{ number_format($invoice->discount_amount, 2) }}%
                                            @else
                                                $0
                                            @endif --}}
                                $0
                            </div>
                        </div>
                        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                            <div
                                style="font-size: 14px;
                                        font-weight: 600;
                                        color:#fff">
                                Tax Amount
                            </div>
                            <div
                                style="font-size: 14px;
                                        font-weight: 400;
                                        color:#fff">
                                @php
                                    $deduct = 0;
                                @endphp
                                {{-- @foreach ($invoice->invoice_fee_config as $inv_conf)
                                                @if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['tax'])
                                                    @php
                                                        $deduct = $deduct + $inv_conf->amount;
                                                        $actual_total = $actual_total + $deduct;
                                                    @endphp
                                                @endif
                                            @endforeach
                                            {{ formatCurrency($deduct) }} --}}
                                $0
                            </div>
                        </div>
                        @php
                            $deduct = 0;
                        @endphp
                        {{-- @foreach ($invoice->invoice_fee_config as $inv_conf)
                                        @if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['merchant_loan_fee']) --}}
                        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                            {{-- @php
                                            $deduct = $deduct + $inv_conf->amount;
                                            $actual_total = $actual_total - $deduct;
                                        @endphp --}}
                            <div
                                style="font-size: 14px;
                                                    font-weight: 600;
                                                    color:#fff">
                                Fee
                            </div>
                            <div
                                style="font-size: 14px;
                                                    font-weight: 400;
                                                    color:#fff">
                                {{-- {{ formatCurrency($inv_conf->amount) }} --}}
                                $0
                            </div>
                        </div>
                        {{-- @endif
                                    @endforeach --}}
                        <div class="w-100 py-4 px-3 d-flex justify-content-between align-items-center flex-row">
                            <div
                                style="font-size: 14px;
                                    font-weight: 600;
                                    color:#fff">
                                Invoice Total
                            </div>
                            <div
                                style="font-size: 14px;
                                    font-weight: 400;
                                    color:#fff">
                                {{-- {{ formatCurrency($actual_total) }} --}}
                                $0
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Invoice Footer --}}

                <div class="pt-3 pb-1 mt-2 col-12 d-flex justify-content-start align-items-start flex-md-row flex-col">
                    <div class="col-12 col-md-4">
                        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                            <div style="font-size: 18px;
                                        font-weight: 600;
                                        color:#19213D"
                                class="w-100 text-start">
                                Harvv
                            </div>
                            <div style="font-size: 12px;
                                        font-weight: 400;
                                        color:#5D6481"
                                class="w-100 mt-2 text-start">
                                www.harvv.com
                            </div>
                            <div style="font-size: 12px;
                                        font-weight: 400;
                                        color:#5D6481"
                                class="w-100 mt-2 text-start">
                                b2b@harvv.com / +1 (844) 900-3096
                            </div>
                            <div style="font-size: 12px;
                                        font-weight: 400;
                                        color:#5D6481"
                                class="w-100 mt-2 text-start">
                                2451 W. Grapevine Circle Suite 565 Grapevine, TX 76051
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4 mt-3 mt-md-0">
                        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                            <div style="font-size: 18px;
                                        font-weight: 600;
                                        color:#19213D"
                                class="w-100 text-start">
                                Company Name
                            </div>
                            <div style="font-size: 12px;
                                        font-weight: 400;
                                        color:#5D6481"
                                class="w-100 mt-2 text-start">
                                123 Main
                                , Islamabad,
                                Federal
                                ,<br>46000
                                , Pakistan
                            </div>
                            {{-- <div style="font-size: 12px;
                                        font-weight: 400;
                                        color:#5D6481"
                                            class="w-100 mt-2 text-start">
                                            founder@capsul.com / +1 (817) 123-xxxxx
                                        </div>
                                        <div style="font-size: 12px;
                                        font-weight: 400;
                                        color:#5D6481"
                                            class="w-100 mt-2 text-start">
                                            2451 W. Grapevine Capsule Suite 565 Grapevine, TX 76051
                                        </div> --}}
                        </div>
                    </div>
                    <div class="col-12 col-md-4 mt-3 mt-md-0">
                        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                            <div style="font-size: 18px;
                                        font-weight: 600;
                                        color:#19213D"
                                class="d-flex justify-content-center align-items-center flex-row w-100 text-start">
                                <svg width="32" height="32" viewBox="0 0 132 260" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="M0 27.8721V160L40.3029 131.49L132 67.7661L131.992 63.6904L91.6892 35.6821V46.9487L40.3029 82.6592V0L0 27.8721Z"
                                        fill="url(#paint0_linear_61_3)" />
                                    <path
                                        d="M132 232.128V100L91.6971 128.51L0 192.234L0.00787167 196.31L40.3108 224.318V213.051L91.6971 177.341V260L132 232.128Z"
                                        fill="url(#paint1_linear_61_3)" />
                                    <defs>
                                        <linearGradient id="paint0_linear_61_3" x1="87.4243" y1="289.769"
                                            x2="-27.4222" y2="68.9572" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#EC008C" />
                                            <stop offset="1" stop-color="#FC6767" />
                                        </linearGradient>
                                        <linearGradient id="paint1_linear_61_3" x1="87.4243" y1="289.769"
                                            x2="-27.4222" y2="68.9572" gradientUnits="userSpaceOnUse">
                                            <stop stop-color="#EC008C" />
                                            <stop offset="1" stop-color="#FC6767" />
                                        </linearGradient>
                                    </defs>
                                </svg>
                                <div style="font-size: 20px;
                                              font-weight: 600; color:#000"
                                    class="">
                                    Harvv
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <div
            class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
            <a href="{{ route('review-details') }}" class="rs1-back-button w-100 text-center" href="">
                Back
            </a>
            <a href="{{ route('edit-invoice') }}"
                class="rs1-edit-button w-100 d-flex justify-content-center align-items-center flex-row"
                href="">
                <svg width="21" height="20" viewBox="0 0 21 20" fill="none"
                    xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M9.66602 3.33344H6.16602C4.76588 3.33344 4.06582 3.33344 3.53104 3.60593C3.06063 3.84561 2.67818 4.22806 2.4385 4.69847C2.16602 5.23324 2.16602 5.93331 2.16602 7.33344V14.3334C2.16602 15.7336 2.16602 16.4336 2.4385 16.9684C2.67818 17.4388 3.06063 17.8213 3.53104 18.061C4.06582 18.3334 4.76588 18.3334 6.16602 18.3334H13.166C14.5661 18.3334 15.2662 18.3334 15.801 18.061C16.2714 17.8213 16.6538 17.4388 16.8935 16.9684C17.166 16.4336 17.166 15.7336 17.166 14.3334V10.8334M7.16599 13.3334H8.56145C8.9691 13.3334 9.17292 13.3334 9.36474 13.2874C9.5348 13.2466 9.69737 13.1792 9.84649 13.0878C10.0147 12.9848 10.1588 12.8406 10.4471 12.5524L18.416 4.58344C19.1064 3.89309 19.1064 2.7738 18.416 2.08344C17.7257 1.39309 16.6064 1.39308 15.916 2.08344L7.94704 10.0524C7.65879 10.3406 7.51466 10.4848 7.41159 10.653C7.32021 10.8021 7.25287 10.9647 7.21204 11.1347C7.16599 11.3265 7.16599 11.5304 7.16599 11.938V13.3334Z"
                        stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <div class="rs1-edit-button-inner">
                    Edit
                </div>
            </a>
            <a href="{{ route('setup-password') }}" class="rs1-next-button w-100 text-center" href="">
                Next: Setup Password
            </a>
        </div>
        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
            Steps add krny hein Muhammad Ullah bro :-p
        </div>
    </div>

    {{-- Modal --}}
    <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header ps-4 pe-4 border-0">
                    <h5 style="color:#19213D;
                                 font-size: 18px;
                                 font-weight: 600;"
                        class="">Detail Financing Offer</h5>
                    <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24"
                        height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>
                </div>
                <div class="modal-body pt-0 pb-4 ps-4 pe-4">
                    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                            <div style="color:#868C98;
                                             font-size: 12px;
                                             font-weight: 500;
                                             letter-spacing: 0.48px;"
                                class="w-100">
                                DURATION
                            </div>
                            <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                                <ul
                                    class="list-unstyled m-0 p-0 w-100 list-inline d-flex justify-content-start align-items-center flex-md-row flex-col">
                                    <li class="col-12 col-md-auto">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" checked id="30_days_d"
                                                class="form-check-input" type="radio" value="30"
                                                name="is_merchant_days" {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="30_days_d"
                                                style="cursor: pointer; color: #344054;
                                                                 font-size: 14px;
                                                                 font-weight: 500;"
                                                class="form-check-label">30
                                                Days</label>
                                        </div>
                                    </li>
                                    <li class="col-12 col-md-auto ms-md-4">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="60_days_d" class="form-check-input"
                                                type="radio" value="60" name="is_merchant_days"
                                                {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="60_days_d"
                                                style="cursor: pointer; color: #344054;
                                                         font-size: 14px;
                                                         font-weight: 500;"
                                                class="form-check-label">60
                                                Days</label>
                                        </div>
                                    </li>
                                    <li class="col-12 col-md-auto ms-md-4">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="90_days_d" class="form-check-input"
                                                type="radio" value="90" name="is_merchant_days"
                                                {{-- wire:model="is_merchant_fee_days" --}}>
                                            <label for="90_days_d"
                                                style="cursor: pointer; color: #344054;
                                                         font-size: 14px;
                                                         font-weight: 500;"
                                                class="form-check-label">90
                                                Days</label>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div
                            class="w-100 d-flex mt-2 justify-content-md-between align-items-center flex-col flex-md-row">
                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                <div style="color:#868C98;
                                            font-size: 12px;
                                            font-weight: 500;
                                            letter-spacing: 0.48px;
                                            text-transform: uppercase;"
                                    class="w-100 text-start">
                                    Previous Due-Date:
                                </div>
                                <div style="color: #0A0D14;
                                             font-size: 14px;
                                             font-weight: 500;
                                             letter-spacing: -0.084px;"
                                    class="w-100 text-start mt-1">
                                    July 5, 2024
                                </div>
                            </div>
                            <div class="w-100 mt-2 mt-md-0 d-flex justify-content-start align-items-center flex-col">
                                <div style="color:#868C98;
                                            font-size: 12px;
                                            font-weight: 500;
                                            letter-spacing: 0.48px;
                                            text-transform: uppercase;"
                                    class="w-100 text-start">
                                    Previous Amount:
                                </div>
                                <div style="color: #0A0D14;
                                             font-size: 14px;
                                             font-weight: 500;
                                             letter-spacing: -0.084px;"
                                    class="w-100 text-start mt-1">
                                    $500.00
                                </div>
                            </div>
                        </div>
                        <div style="border-radius: 12px; border: 1px solid #D0D5DD; background: #F9FAFB; box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                            class="w-100 mt-4 d-flex justify-content-start align-items-center flex-col p-3">
                            <div class="w-100 d-flex justify-content-start align-items-center">
                                <div style="
                                             border-radius: 8px;
                                             border: 1px solid #EAECF0;
                                             box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05)"
                                    class="p-2">
                                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_2791_26186)">
                                            <path
                                                d="M9.99935 13.3327V9.99935M9.99935 6.66602H10.0077M18.3327 9.99935C18.3327 14.6017 14.6017 18.3327 9.99935 18.3327C5.39698 18.3327 1.66602 14.6017 1.66602 9.99935C1.66602 5.39698 5.39698 1.66602 9.99935 1.66602C14.6017 1.66602 18.3327 5.39698 18.3327 9.99935Z"
                                                stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </g>
                                        <defs>
                                            <clipPath id="clip0_2791_26186">
                                                <rect width="20" height="20" fill="white" />
                                            </clipPath>
                                        </defs>
                                    </svg>
                                </div>
                            </div>
                            <div style="color:#19213D;
                                                font-size: 18px;
                                                font-weight: 600;"
                                class="w-100 mt-3 text-start">
                                Invoice Terms And Conditions:
                            </div>
                            <div class="w-100 mt-3 d-flex justify-content-start align-items-center flex-col">
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    1. On due-date, repayment amount will be
                                    deducted
                                    from your connected payment
                                    method/bank account with Harvv during your
                                    onboarding.
                                    The actual deducted amount
                                    may vary depending on the payment method to
                                    cover
                                    for the transfer fees. You
                                    will also have option to repay early but it
                                    will not
                                    impact the fees charged
                                    (other than late fees).
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    2. Failure to repay by the due date will
                                    lead to
                                    addition of late fees to the
                                    total repayment amount. There will be 7 days
                                    grace
                                    period after due date and
                                    from 8th day and onwards, 1% of total
                                    pending amount
                                    will be added to the total
                                    amount per week, and it can go up to maximum
                                    of 3%
                                    per month.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    3. All the payments will be handled through Harvv and you are agreeing to the
                                    general <a class="text-decoration-underline terms-add"
                                        href="https://harvv.com/terms-and-conditions" target="_blank">Terms &
                                        Conditions</a> by Harvv.
                                </p>
                                <div class="w-100 mt-3 text-start">
                                    <div class="form-check">
                                        <input checked id="terms" style="cursor: pointer"
                                            class="form-check-input" type="checkbox" value="">
                                        <label for="terms"
                                            style="color:#344054; font-size: 14px; font-weight: 500;cursor: pointer;"
                                            class="form-check-label">Accepting
                                            these
                                            terms will automatically
                                            update the invoice details shown
                                            above
                                            including the due-date and the
                                            total amount to be paid.</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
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
