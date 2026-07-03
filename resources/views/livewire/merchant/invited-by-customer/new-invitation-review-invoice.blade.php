<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\InvoiceItem;

new #[Layout('layouts.invited_seller_layout')] class extends Component {
    use \App\Traits\OatfiConnect;

    public $invoice;
    public $invite;
    public $duration = 60;

    public $invite_json;
    public $invoice_json;

    public $invoice_template_json;

    public function mount($invite_token = null)
    {
        $this->invite = \App\Models\CustomerInviteMerchant::where('invite_token', $invite_token)->first();

        if ($this->invite) {
            $this->invite_through = $this->invite->invite_through;
            $this->invite_json = json_decode($this->invite->json_data);
            $this->invoice = \App\Models\PendingInvoice::where('customer_invite_merchant_id', $this->invite->id)->first();
            $this->invoice_json = json_decode($this->invoice->json_data);

            if ($this->invoice->invoice_template_json != null) {
                    $this->invoice_template_json = json_decode($this->invoice->invoice_template_json);
                }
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
                @php
                $invoice_template_json = (object)$invoice_template_json;
                @endphp
              

                {{-- Invoice Header --}}
                <div @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) style="background: {{ $invoice_template_json->accent_color }}"
                @else
                    style="background: #FF007A" @endif
                    class="rounded p-3 d-flex justify-content-center flex-col flex-lg-row align-items-center w-100">
                    <div
                        class="col-lg-6 gap-3 d-flex justify-content-center justify-content-lg-start align-items-center flex-col flex-lg-row">
                        <div style="width: 200pt; height:80pt" class="cwl-wrapper d-flex flex-col justify-content-center align-items-center gap-2">
                            @if (isset($invoice_template_json->logo_url) && !empty($invoice_template_json->logo_url) && !property_exists($invoice_template_json,'is_white_label'))
                                    <img src="{{ $invoice_template_json->logo_url }}" alt="" style="height: 40px;">
                                    <div class="d-flex flex-row align-items-center justify-content-center gap-2">
                                        <div class="cwl-powered-by">
                                          Powered By
                                        </div>
                                        <img src="{{ url('/assets/img/brand/qp.png') }}"
                                              style="height: 20px; width:60px" alt="">
                                    </div>
                                    @elseif(isset($invoice_template_json->logo_url) && !empty($invoice_template_json->logo_url) && property_exists($invoice_template_json,'is_white_label'))
                                    <img src="{{ $invoice_template_json->logo_url }}"
                                              style="height: 30pt" alt="">
                                    @else
                                    <img src="{{ url('/assets/img/brand/qp.png') }}"
                                              style="height: 30pt" alt="">
                                    @endif       
                    </div>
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
                                {{ $invite_json->company_name }}
                            </div>
                            <div style="font-size: 14px;
                                        font-weight: 400;"
                                class="text-white w-100 text-lg-start text-center">

                                @php

                                    $address = $invite_json->address;
                                    $address_short = explode(',', $address);

                                @endphp
                                {{ $address_short[0] ?? '' }}

                                ,<br>
                                {{ $invite_json->city ?? '' }},
                                {{ $invite_json->state ?? '' }},
                                {{ $invite_json->zip ?? '' }},
                                {{ $invite_json->country ?? '' }}
                            </div>
                        </div>
                    </div>
                    <div
                        class="col-lg-6 mt-2 mt-lg-0 d-flex justify-content-center justify-content-lg-end align-items-center flex-col">
                        <div class="w-100 d-flex justify-content-center justify-content-lg-end align-items-center">
                            @if (isset($invoice_template_json->logo_url) && !empty($invoice_template_json->logo_url) && !property_exists($invoice_template_json,'is_white_label') )
                            <img src="{{ $invoice_template_json->logo_url }}" alt="" 
                                class="invoice-custom-logo">
                        @else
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
                            @endif
                        </div>
                        <div class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                            <div style="background: #fff;"
                                class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                <div style="font-size: 10px;
                                              font-weight: 600;
                                              @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) color: {{ $invoice_template_json->accent_color }};
                            @else
                               color:#FF007A; @endif"
                                    class="w-100">
                                    Invoice ID: #{{ pad_number_with_zeros($invoice->id) }}
                                </div>
                            </div>
                        </div>
                        <div class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                            <div style="background: #fff;"
                                class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                <div
                                    style="font-size: 10px;
                                              font-weight: 600;
                                              @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) color: {{ $invoice_template_json->accent_color }};
                            @else
                               color:#FF007A; @endif">
                                    #{{ pad_number_with_zeros($invoice->id) }}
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
                                Buyer Information:
                            </div>
                            <div style="font-size: 12px;
                                            font-weight: 600;
                                            color:#344054"
                                class="w-100 mt-2 text-start">
                                {{ $invoice->customer_company->company_name ?? '' }}

                                <br>{{ $invoice->customer_company->addressSingle->short_address ?? '' }},
                                <br>
                                {{ $invoice->customer_company->addressSingle->city ?? '' }},
                                {{ $invoice->customer_company->addressSingle->state ?? '' }},
                                {{ $invoice->customer_company->addressSingle->zip ?? '' }},
                                {{ $invoice->customer_company->addressSingle->country ?? '' }}
                            </div>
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
                                {{ UsDateFormat($invoice->created_at) }}
                            </div>
                            <div style="font-size: 12px;
                                        font-weight: 600;
                                        color:#344054"
                                class="w-100 mt-2 text-start">
                                Due Date :
                                {{ UsDateFormat($invoice_json->due_date) }}
                            </div>
                            <div class="w-100 mt-2 d-flex justify-content-start align-items-center">
                                <button data-bs-toggle="modal" data-bs-target="#staticBackdrop" style="padding:8px 12px; border-radius: 8px;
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

                    <div class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
                        <div style="font-size: 18px;
                                            font-weight: 600;
                                            color:#19213D"
                            class="w-100 text-start">
                            Terms Offered:
                        </div>
                        <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                            <div style="font-size: 12px;
                                        font-style: normal;
                                        font-weight: 600;
                                        color:#182230"
                                class="w-100 text-start">
                                Terms Of payment:
                            </div>
                            <div class="w-100 d-flex justify-content-start align-items-center flex-row">
                                @php
                                    $duration_json = $invoice_json->durations;
                                @endphp
                                @if (@$duration_json->is_check_30_days)
                                    <div class="rounded-full mx-1 fs-12 selected-duration">
                                        30
                                    </div>
                                @endif
                                @if (@$duration_json->is_check_60_days)
                                    <div class="rounded-full mx-1 fs-12 selected-duration">
                                        60
                                    </div>
                                @endif
                                @if (@$duration_json->is_check_90_days)
                                    <div class="rounded-full mx-1 fs-12 selected-duration">
                                        90
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                            <div style="font-size: 12px;
                                        font-style: normal;
                                        font-weight: 600;
                                        color:#182230"
                                class="w-100 text-start">
                                Merchant To Pay Finance Fee:
                            </div>
                            <div class="w-100 d-flex justify-content-start align-items-center flex-row">
                                @if (isset($invoice_json->merchant_to_pay_finance_fee_duration) &&
                                        $invoice_json->merchant_to_pay_finance_fee_duration > 0)
                                    <div class="ms-2 rounded-full fs-12 selected-duration">
                                        {{ $invoice_json->merchant_to_pay_finance_fee_duration }} Days
                                    </div>
                                @else
                                    <div class="ms-2 rounded-full fs-12 selected-duration">
                                        None
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div style="font-size: 12px;
                                        font-style: normal;
                                        font-weight: 600;
                                        color:#182230"
                             class="w-100 text-start mt-3">
                            Direct payment fee will be paid by:
                        </div>
                        <div class="rounded-full mx-1 fs-12 selected-duration">
                            {{ $invoice_json->direct_payment_fee_by??'merchant' }}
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
                            {{ statusText($invoice->status) }}
                        </div>
                    </div>

                </div>


                <div style="border-radius:12px;
                               border: 0.6px solid #EBEFF6;
                               background:  #FFF;
                               box-shadow: 0px 2px 8px 0px rgba(25, 33, 61, 0.04), 0px 1px 3px 0px rgba(25, 33, 61, 0.05);"
                    class="w-100 p-3 mt-4 table-responsive">
                    <table class="table rounded table-borderless mb-0 pb-0">
                        <thead>
                            <tr style="border-bottom: 0.6px solid #EBEFF6;">
                                <th style="text-align:center;">
                                    <span
                                        style="border-radius: 2px;
                                                @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif"
                                        class="p-2">
                                        Item
                                    </span>
                                </th>
                                <th style="text-align:center;">
                                    <span
                                        style="border-radius: 2px;
                                                @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif"
                                        class="p-2">
                                        Quantity
                                    </span>
                                </th>
                                <th style="text-align:center;">
                                    <span
                                        style="border-radius: 2px;
                                                @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif"
                                        class="p-2">
                                        Taxable
                                    </span>
                                </th>
                                <th style="text-align:center;">
                                    <span
                                        style="border-radius: 2px;
                                                @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif"
                                        class="p-2">
                                        Price
                                    </span>
                                </th>
                                <th style="text-align:center;">
                                    <span
                                        style="border-radius: 2px;
                                                @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif"
                                        class="p-2">
                                        Total
                                    </span>
                                </th>
                            </tr>

                        </thead>
                        <tbody>
                            @php $total=0; @endphp
                            @foreach ($invoice_json->items as $item)
                                <tr style="border-bottom: 0.6px solid #EBEFF6;">
                                    <td
                                        style="color:#19213D;
                                                font-size: 10px;
                                                font-style: normal;
                                                text-align:center;
                                                font-weight: 600;
                                                line-height: 14px;">
                                        {{ $item->name }}
                                    </td>
                                    <td
                                        style="color:#5D6481;
                                            font-size: 10px;
                                            font-style: normal;
                                            text-align:center;
                                            font-weight: 400;
                                            line-height: 14px;">
                                        {{ $item->qty }} </td>
                                    <td
                                        style="color:#5D6481;
                                            font-size: 10px;
                                            font-style: normal;
                                            text-align:center;
                                            font-weight: 400;
                                            line-height: 14px;">
                                        {{ $item->include_tax ? 'Yes' : 'No' }}
                                    </td>
                                    <td
                                        style="color:#5D6481;
                                                font-size: 10px;
                                                font-style: normal;
                                                text-align:center;
                                                font-weight: 400;
                                                line-height: 14px;">
                                        {{ formatCurrency($item->price) }}
                                    </td>
                                    <td
                                        style="color:#19213D;
                                                font-size: 10px;
                                                font-style: normal;
                                                text-align:center;
                                                font-weight: 600;
                                                line-height: 14px;">
                                        {{ formatCurrency($item->price * $item->qty) }}
                                    </td>
                                </tr>
                                @php
                                    $total = $total + $item->price * $item->qty;
                                @endphp
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Invoice Bill Summary --}}

                @php

                    $actual_total = $total;

                @endphp

                <div
                    class="col-12 pt-3 pb-1 mt-2 d-flex justify-content-center justify-content-md-between align-items-start flex-md-row flex-col">
                    <div style="border-radius: 12px;
                                    border: 1px solid #D0D5DD;
                                    background: #FFF;"
                        class="col-12 py-3 px-4 col-md-6">
                        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                <div style="font-size: 16px;
                                                font-weight: 600;
                                                line-height:24px;
                                                border-bottom:1px solid #EAECF0;
                                                padding-bottom:16px;
                                                color:#19213D"
                                    class="w-100 text-start">
                                    Invoice Description:
                                </div>
                                <div style="font-size: 14px;
                                                padding-top:12px;
                                                font-weight: 500;
                                                line-height:18px;
                                                color:#182230"
                                    class="w-100 text-start">
                                    {{ $invoice_json->description ?? 'No description available!' }}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div style="border-radius: 12px;
                                        @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                             filter: drop-shadow(0px 0px 4px {{ $invoice_template_json->accent_color }});
                                             @else
                                             background: #FF007A;
                                             filter: drop-shadow(0px 0px 4px #FF007A); @endif"
                        class="col-12 py-3 mt-4 mt-md-0 px-4 col-md-5">
                        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                            <div
                                style="font-size: 10px;
                                            font-weight: 600;
                                            line-height:14px;
                                            color:#fff">
                                Subtotal
                            </div>
                            <div
                                style="font-size: 10px;
                                    line-height:14px;
                                    font-weight: 400;
                                    color:#fff">
                                {{ formatCurrency($total) }}
                            </div>
                        </div>

                        @if (isset($invoice_json->discount))
                            <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                <div
                                    style="font-size: 10px;
                                        font-weight: 600;
                                        line-height:14px;
                                        color:#fff">
                                    Discount (
                                    {{ $invoice_json->discount->value }}{{ $invoice_json->discount->type }})
                                </div>
                                <div
                                    style="font-size: 10px;
                                        line-height:14px;
                                        font-weight: 400;
                                        color:#fff">
                                    {{ formatCurrency($invoice_json->discount->amount ?? 0) }}
                                </div>
                            </div>
                        @endif
                        @if (isset($invoice_json->tax))
                            <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                <div
                                    style="font-size: 10px;
                                        font-weight: 600;
                                        line-height:14px;
                                        color:#fff">
                                    Tax ( {{ $invoice_json->tax->value }}{{ $invoice_json->tax->type }})
                                </div>
                                <div
                                    style="font-size: 10px;
                                        line-height:14px;
                                        font-weight: 400;
                                        color:#fff">
                                    {{ formatCurrency($invoice_json->tax->amount ?? 0) }}
                                </div>
                            </div>
                        @endif
                        <div class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                            <div
                                style="font-size: 10px;
                                    font-weight: 600;
                                    line-height:14px;
                                    color:#fff">
                                Invoice Total
                            </div>
                            <div
                                style="font-size: 18px;
                                        line-height:22px;
                                        font-weight: 600;
                                        color:#fff">
                                {{ formatCurrency($invoice_json->total) }}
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
                            @if (isset($invoice_template_json->logo_url) && !empty($invoice_template_json->logo_url) && !property_exists($invoice_template_json,'is_white_label'))
                                        <img src="{{ $invoice_template_json->logo_url }}" style="height: 40px"
                                            alt="" class="invoice-custom-logo">
                                    @else
                            <div style="font-size: 18px;
                                        font-weight: 600;
                                        color:#19213D"
                                class="w-100 text-start">
                                {{ $invoice->customer_company->company_name ?? '' }}
                            </div>
                            <div style="font-size: 12px;
                                        font-weight: 400;
                                        color:#5D6481"
                                class="w-100 mt-2 text-start">

                                {{ $invoice->customer_company->addressSingle->short_address ?? '' }},
                                <br>
                                {{ $invoice->customer_company->addressSingle->city ?? '' }},
                                {{ $invoice->customer_company->addressSingle->state ?? '' }},
                                {{ $invoice->customer_company->addressSingle->zip ?? '' }},
                                {{ $invoice->customer_company->addressSingle->country ?? '' }}
                            </div>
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
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <div
            class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
            <a class="rs1-back-button w-100 text-center"
                href="{{ route('customer.invite.new.merchant', $invite->invite_token) }}">
                Back
            </a>
            <a class="rs1-edit-button w-100 d-flex justify-content-center align-items-center flex-row"
                href="{{ route('customer.invite.new.merchant.edit.invoice', $invite->invite_token) }}">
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
            <a class="rs1-next-button w-100 text-center"
                href="{{ route('customer.invite.new.merchant.set.password', $invite->invite_token) }}">
                Next: Setup Password
            </a>
        </div>
        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
            @php
                if (!isset($step)) {
                    $step = 2;
                }

                $tiksvg = ' <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg">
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
                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            @if ($step == 1)
                                <p class="{{ $step == 1 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                            @else
                                {!! $tiksvg !!}
                            @endif
                            <p class="{{ $step >= 1 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                        </div>
                        <p
                            class="{{ $step >= 1 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                            STEP
                            1</p>
                        <p
                            class="{{ $step >= 1 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                            Review Information for Signup</p>
                    </div>


                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            @if ($step > 2)
                                {!! $tiksvg !!}
                            @else
                                <p class="{{ $step == 2 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                            @endif
                            <p class="{{ $step >= 2 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                        </div>
                        <p
                            class="{{ $step >= 2 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                            STEP
                            2</p>
                        <p
                            class="{{ $step >= 2 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                            Review Invoice Information
                        </p>
                    </div>



                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            <p class="upcoming-step m-0"></p>
                        </div>
                        <p class="number-steps-upcoming number-steps-text mt-3 mb-0">STEP 3</p>
                        <p class="description-steps-upcoming description-steps-text">Setup Password Approve/Submit</p>
                    </div>
                </div>
            </footer>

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
                            font-weight: 600;" class="">Detail Loan Offer</h5>
                <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24" height="24"
                     viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                          stroke-linejoin="round"/>
                </svg>
            </div>
            <div class="modal-body pt-0 pb-4 ps-4 pe-4">
                <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                    <div
                        style="border-radius: 12px; border: 1px solid #D0D5DD; background: #F9FAFB; box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                        class="w-100 d-flex justify-content-start align-items-center flex-col p-3">
                        <div class="w-100 d-flex justify-content-start align-items-center">
                            <div style="
                                        border-radius: 8px;
                                        border: 1px solid #EAECF0;
                                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05)" class="p-2">
                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                     xmlns="http://www.w3.org/2000/svg">
                                    <g clip-path="url(#clip0_2791_26186)">
                                        <path
                                            d="M9.99935 13.3327V9.99935M9.99935 6.66602H10.0077M18.3327 9.99935C18.3327 14.6017 14.6017 18.3327 9.99935 18.3327C5.39698 18.3327 1.66602 14.6017 1.66602 9.99935C1.66602 5.39698 5.39698 1.66602 9.99935 1.66602C14.6017 1.66602 18.3327 5.39698 18.3327 9.99935Z"
                                            stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                            stroke-linejoin="round"/>
                                    </g>
                                    <defs>
                                        <clipPath id="clip0_2791_26186">
                                            <rect width="20" height="20" fill="white"/>
                                        </clipPath>
                                    </defs>
                                </svg>
                            </div>
                        </div>
                        <div style="color:#19213D;
                                           font-size: 18px;
                                           font-weight: 600;" class="w-100 mt-3 text-start">
                            Invoice Terms And Conditions:
                        </div>
                        <div class="w-100 mt-3 d-flex justify-content-start align-items-center flex-col">
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                1. By offering terms in your invoice to buyer, you are agreeing that this
                                invoice will
                                be automatically applied for factoring and purchased by Oatfi through Harvv.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                2. Invoice terms, amount, and due-date is subject to change for buyer as per
                                selected
                                term by the buyer.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                3. You are agreeing to the general <a class="text-decoration-underline terms-add"
                                                                      href="https://dashboard.oatfi.com/receivables-purchase-general-terms"
                                                                      style="margin-left:2px; margin-right:2px;"
                                                                      target="_blank">Terms
                                    &
                                    Conditions</a> by Oatfi.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                4. Your settled amount, as a result of buyer opting for any term for payment of
                                invoice,
                                will vary depending on your financing fee configuration & buyer's selected term
                                and any
                                additional fees charged by Harvv as agreed in your contract.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                5. All the payments will be handled through Harvv <span
                                    style="font-style: italic;margin-left:2px; margin-right:2px;">(or their
                                        payment partner)</span> and you are agreeing to the general <a
                                    class="text-decoration-underline terms-add"
                                    style="margin-left:2px; margin-right:2px;"
                                    href="https://harvv.com/terms-and-conditions" target="_blank">Terms &
                                    Conditions</a> and <a class="text-decoration-underline terms-add"
                                                          style="margin-left:2px; margin-right:2px;" target="_blank"
                                                          href="https://harvv.com/payment-processing-agreement">Payment
                                    Processing Terms</a> by Harvv.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                6. If a line item is a deposit, it is considered "Shipped," and the Buyer is
                                responsible for
                                repayment. If the Seller materially breaches their contract or PO delivery date by
                                at least 30
                                days, the Seller must pay QisstPay/Harvv, and we will reimburse the Buyer.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                7. For unshipped items (excluding deposit line items), late payment fees are the
                                Buyer's
                                responsibility. However, the Seller is liable for the initial repayment amount until
                                the item is
                                shipped. If the contract is materially breached or more than 30 days late, the
                                Seller must repay
                                Harvv/QisstPay, which may be done via autodraft or deduction from payouts.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                8. A rollover of terms can only be approved at the sole discretion of QisstPay/Harvv
                                and must be
                                requested on or before the due date.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</div>



@push('css')
    <style>
        .logo-qp {
            flex-shrink: 0;
            width: 125px;
            height: 36px;
            position: relative;
            object-fit: cover;
        }
    </style>
@endpush
