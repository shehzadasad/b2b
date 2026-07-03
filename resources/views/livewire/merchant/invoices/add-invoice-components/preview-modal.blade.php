{{-- Modal --}}
@if ($show_modal)
    <div class="modal fade" id="staticBackdrop"  tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header ps-4 pe-4 border-0">
                    <h5 style="color:#19213D;
                 font-size: 18px;
                 font-weight: 600;" class="d-flex justify-content-center align-items-center gap-3">
                        <div class="pip-eye-wrapper d-flex justify-content-center align-items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                 fill="none">
                                <path
                                    d="M2.42012 12.7132C2.28394 12.4975 2.21584 12.3897 2.17772 12.2234C2.14909 12.0985 2.14909 11.9015 2.17772 11.7766C2.21584 11.6103 2.28394 11.5025 2.42012 11.2868C3.54553 9.50484 6.8954 5 12.0004 5C17.1054 5 20.4553 9.50484 21.5807 11.2868C21.7169 11.5025 21.785 11.6103 21.8231 11.7766C21.8517 11.9015 21.8517 12.0985 21.8231 12.2234C21.785 12.3897 21.7169 12.4975 21.5807 12.7132C20.4553 14.4952 17.1054 19 12.0004 19C6.8954 19 3.54553 14.4952 2.42012 12.7132Z"
                                    stroke="#344054" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path
                                    d="M12.0004 15C13.6573 15 15.0004 13.6569 15.0004 12C15.0004 10.3431 13.6573 9 12.0004 9C10.3435 9 9.0004 10.3431 9.0004 12C9.0004 13.6569 10.3435 15 12.0004 15Z"
                                    stroke="#344054" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div>
                            Preview Invoice
                        </div>
                    </h5>
                    <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24" height="24"
                         viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                              stroke-linejoin="round"/>
                    </svg>
                </div>
                <div class="modal-body p-md-4 pt-md-0 p-0">
                    <div class="col-12 d-flex justify-content-center align-items-center">
                        <div class="col-12 d-flex justify-content-center align-items-center">
                            <div class="card border-0 p-0 col-12">
                                @include('layouts.includes.loader')
                                <div class="card-body p-2 p-md-0 border-0 col-12">
                                    <div class="w-100 p-md-3 p-2 border rounded">
                                        @php
                                            $preview_invoice_template_json = (object) $preview_invoice_template_json;
                                        @endphp
                                        {{-- Invoice Header --}}
                                        <div @if (isset($preview_invoice_template_json->accent_color) &&
                                        !empty($preview_invoice_template_json->accent_color) &&
                                        !property_exists($preview_invoice_template_json,'is_white_label'))
                                                 style="background: {{ $preview_invoice_template_json->accent_color }}"
                                             @else
                                                 style="background: #FF007A" @endif
                                             class="rounded p-3 d-flex justify-content-center
                                        flex-col flex-lg-row align-items-center w-100">
                                            <div
                                                class="col-lg-6 d-flex gap-3 justify-content-center justify-content-lg-start align-items-center flex-col flex-lg-row">
                                                <div style="width: 200pt; height:80pt"
                                                     class="cwl-wrapper d-flex flex-col justify-content-center align-items-center gap-2">
                                                    @if (isset($preview_invoice_template_json->logo_url) &&
                                                    !empty($preview_invoice_template_json->logo_url) &&
                                                    !property_exists($preview_invoice_template_json,'is_white_label'))
                                                        <img src="{{ $preview_invoice_template_json->logo_url }}" alt=""
                                                             style="height: 40px;">
                                                        <div
                                                            class="d-flex flex-row align-items-center justify-content-center gap-2">
                                                            <div class="cwl-powered-by">
                                                                Powered By
                                                            </div>
                                                            <img src="{{ url('/assets/img/brand/qp.png') }}"
                                                                 style="height: 20px; width:60px" alt="">
                                                        </div>
                                                    @elseif(isset($preview_invoice_template_json->logo_url) &&
                                                    !empty($preview_invoice_template_json->logo_url) &&
                                                    property_exists($preview_invoice_template_json,'is_white_label'))
                                                        <img src="{{ $preview_invoice_template_json->logo_url }}"
                                                             style="height: 30pt" alt="v">
                                                    @else
                                                        <img src="{{ url('/assets/img/brand/qp.png') }}"
                                                             style="height: 30pt"
                                                             alt="x">
                                                    @endif
                                                </div>
                                                <div
                                                    class="w-100 d-flex justify-content-center justify-content-lg-start align-items-center flex-col">
                                                    <div style="font-size: 20px;
                                         font-weight: 700;" class="w-100 text-white text-lg-start text-center">
                                                        INVOICE
                                                    </div>
                                                    <div style="font-size: 14px;
                             font-weight: 400;" class="text-white w-100 text-lg-start text-center">
                                                        {{ $this->company->company_name ?? '' }}
                                                    </div>
                                                    <div style="font-size: 14px;
                                         font-weight: 400;" class="text-white w-100 text-lg-start text-center">

                                                        {{ $this->company->addressSingle->short_address??'' }}<br>
                                                        {{ $this->company->addressSingle->address??'' }}
                                                        ,
                                                        {{ $this->company->addressSingle->city ?? '' }},
                                                        {{ $this->company->addressSingle->state ?? '' }}
                                                        ,<br>{{ $this->company->addressSingle->zip ?? '' }}
                                                        ,
                                                        {{ $this->company->addressSingle->country ?? '' }}
                                                    </div>
                                                    <div style="font-size: 14px;
                                         font-weight: 400;" class="text-white w-100 text-lg-start text-center">

                                                    </div>
                                                </div>
                                            </div>
                                            <div
                                                class="col-lg-6 mt-2 mt-lg-0 d-flex justify-content-center justify-content-lg-end align-items-center flex-col">
                                                <div
                                                    class="w-100 d-flex justify-content-center justify-content-lg-end align-items-center">

                                                    @if (isset($preview_invoice_template_json->logo_url) &&
                                                    !empty($preview_invoice_template_json->logo_url) &&
                                                    !property_exists($preview_invoice_template_json,'is_white_label'))
                                                        <img src="{{ $preview_invoice_template_json->logo_url }}" alt=""
                                                             class="invoice-custom-logo">
                                                    @else
                                                        <div style="background: #fff; width:min-content"
                                                             class="p-2 rounded-pill d-flex justify-content-center align-items-center">

                                                            <svg width="15" height="16" viewBox="0 0 132 260"
                                                                 fill="none"
                                                                 xmlns="http://www.w3.org/2000/svg">
                                                                <path
                                                                    d="M0 27.8721V160L40.3029 131.49L132 67.7661L131.992 63.6904L91.6892 35.6821V46.9487L40.3029 82.6592V0L0 27.8721Z"
                                                                    fill="url(#paint0_linear_61_3)"/>
                                                                <path
                                                                    d="M132 232.128V100L91.6971 128.51L0 192.234L0.00787167 196.31L40.3108 224.318V213.051L91.6971 177.341V260L132 232.128Z"
                                                                    fill="url(#paint1_linear_61_3)"/>
                                                                <defs>
                                                                    <linearGradient id="paint0_linear_61_3" x1="87.4243"
                                                                                    y1="289.769" x2="-27.4222"
                                                                                    y2="68.9572"
                                                                                    gradientUnits="userSpaceOnUse">
                                                                        <stop stop-color="#EC008C"/>
                                                                        <stop offset="1" stop-color="#FC6767"/>
                                                                    </linearGradient>
                                                                    <linearGradient id="paint1_linear_61_3" x1="87.4243"
                                                                                    y1="289.769" x2="-27.4222"
                                                                                    y2="68.9572"
                                                                                    gradientUnits="userSpaceOnUse">
                                                                        <stop stop-color="#EC008C"/>
                                                                        <stop offset="1" stop-color="#FC6767"/>
                                                                    </linearGradient>
                                                                </defs>
                                                            </svg>
                                                            <div style="color: #000;
                                               font-size: 10px;
                                               font-weight: 600;" class="">
                                                                Harvv
                                                            </div>

                                                        </div>
                                                    @endif
                                                </div>


                                            </div>
                                        </div>

                                        {{-- Bill Summary --}}

                                        <div
                                            class="col-12 mt-2 p-3 d-flex justify-content-lg-between justify-content-start flex-col flex-lg-row align-items-start">
                                            <div
                                                class="col-12 col-lg-4 d-flex justify-content-start align-items-start flex-col">
                                                <div
                                                    class="w-100 d-flex justify-content-start align-items-start flex-col">
                                                    <div style="font-size: 18px;
                                                     font-weight: 600;
                                                     color:#19213D" class="w-100 text-start">
                                                        Buyer Information:
                                                    </div>

                                                    <div style="font-size: 12px;
                                                 font-weight: 600;
                                                 color:#344054" class="w-100 mt-2 text-start">
                                                        @php
                                                        if(!empty($new_email)){
                                                             $email = $new_email;
                                                        }else{
                                                             if (@$createOdooInvoiceFlag) {
                                                                 $selectedCustomer = \App\Models\OdooDatabaseModels\OdooCustomer::where('id', $chosen_customer)->first();
                                                                 $email = $selectedCustomer['email'];
                                                             }elseif (@$is_quickbooks){
                                                                    $selectedCustomer = \App\Models\QBDatabaseModels\QuickbookCustomer::where('id', $chosen_customer)->first();
                                                                    $email = $selectedCustomer->email??'';
                                                             }else{
                                                                 if (is_numeric($chosen_customer) && $chosen_customer > 0){
                                                                  $selectedCustomer = \App\Models\User::where('id', $chosen_customer)->first();
                                                                    $email = $selectedCustomer->email;
                                                             }

                                                            }
                                                        }




                                                        $customer_info = \App\Models\User::where('email', $email)->first();
                                                        @endphp

                                                        @if($customer_info)
                                                          @php
                                                              $customer_info_with_company = $customer_info->company();
                                                          @endphp
                                                            @if (!$customer_info_with_company)
                                                                {{ $customer_info->first_name ?? '' }}<br>
                                                                {{ $customer_info->email??'' }}
                                                            @else
                                                                {{ $customer_info_with_company->company_name ?? '' }}<br>
                                                                {{ $customer_info_with_company->addressSingle->short_address??'' }}
                                                                , {{ $customer_info_with_company->addressSingle->city ?? '' }},
                                                                {{ $customer_info_with_company->addressSingle->state ?? '' }}
                                                                ,<br>{{ $customer_info_with_company->addressSingle->zip ?? '' }}
                                                                , {{ $customer_info_with_company->addressSingle->country ?? '' }}
                                                            @endif
                                                        @else
                                                            {{$email}}
                                                        @endif
                                                    </div>

                                                    </div>
                                                </div>

                                                <div
                                                    class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
                                                    <div
                                                        class="w-100 d-flex justify-content-start align-items-start flex-col">
                                                        <div style="font-size: 18px;
                                                     font-weight: 600;" class="w-100 text-start">
                                                            Details:
                                                        </div>
                                                        <div style="font-size: 12px;
                                                     font-weight: 600;
                                                     color:#344054" class="w-100 mt-2 text-start">
                                                            Creation Date :
                                                            {{ \Illuminate\Support\Carbon::now()->format('Y-m-d') }}
                                                        </div>
                                                        <div style="font-size: 12px;
                                                     font-weight: 600;
                                                     color:#344054" class="w-100 mt-1 text-start">
                                                            Due Date :
                                                            {{
                                                            \Illuminate\Support\Carbon::parse($this->due_date)->format('Y-m-d')
                                                            }}
                                                        </div>

                                                    </div>
                                                </div>

                                                <div
                                                    class="col-12 col-lg-4 mt-2 ms-lg-5 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
                                                    <div
                                                        class="w-100 d-flex justify-content-start align-items-start flex-col">
                                                        <div style="font-size: 18px;
                                                     font-weight: 600;
                                                     color:#19213D" class="w-100 text-start">
                                                            Terms Offered:
                                                        </div>
                                                        @if($payment_offer!='direct-payment')
                                                            <div
                                                                class="w-100 d-flex mt-2 justify-content-start align-items-center flex-row">
                                                                @if (@$this->is_check_30_days)
                                                                    <div
                                                                        class="rounded-full p-2 {{ $this->is_check_30_days ? 'selected-duration' : '' }}">
                                                                        30
                                                                    </div>
                                                                @endif
                                                                @if (@$this->is_check_60_days)
                                                                    <div style=""
                                                                         class="rounded-full p-2 {{ $this->is_check_60_days ? 'selected-duration' : '' }}">
                                                                        60
                                                                    </div>
                                                                @endif
                                                                @if (@$this->is_check_90_days)
                                                                    <div style=""
                                                                         class="rounded-full p-2 {{ $this->is_check_90_days ? 'selected-duration' : '' }}">
                                                                        90
                                                                    </div>
                                                                @endif
                                                            </div>

                                                            <div
                                                                class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                                                                <div style="font-size: 12px;
                                                font-style: normal;
                                                font-weight: 600;
                                                color:#182230" class="w-100 text-start">
                                                                    Merchant To Pay Finance Fee:
                                                                </div>
                                                                <div
                                                                    class="w-100 d-flex justify-content-start align-items-center flex-row">
                                                                    @if ($is_merchant_fee_days > 0)
                                                                        <div
                                                                            class="ms-2 rounded-full fs-12 selected-duration">
                                                                            {{ $is_merchant_fee_days
                                                                            }}
                                                                            Days
                                                                        </div>
                                                                    @else
                                                                        <div
                                                                            class="ms-2 rounded-full fs-12 selected-duration">
                                                                            None
                                                                        </div>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endif
                                                        @if($payment_offer=='direct-payment' || $payment_offer=='both')
                                                            <div style="font-size: 12px; font-weight: 600; color:#344054"
                                                                 class="w-100 text-start mt-2">
                                                                <p class="my-2"
                                                                   style="font-size: 12px;font-weight: 600;color:#344054">
                                                                    Direct payment fee will be paid by:
                                                                </p>
                                                                <span style="font-weight: 500;"
                                                                      class="selected-duration rounded-full px-3 py-1 my-3 mt-3 ms-1">
                                                            @if (isset($direct_payment_fee_by) && $direct_payment_fee_by
                                                            == 'merchant')
                                                                        Merchant
                                                                    @else
                                                                        Customer
                                                                    @endif
                                                        </span>
                                                            </div>
                                                        @endif

                                                    </div>
                                                </div>
                                            </div>


                                            <div
                                                class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col flex-md-row">
                                                <div style="
                                             border: 1px solid #ABEFC6;
                                             background: #ECFDF3;
                                             padding: 2px 8px 2px 6px;"
                                                     class="d-flex rounded-pill justify-content-center justify-content-md-start align-items-center flex-row">
                                                    <div style="color: #344054;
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
                                                 padding: 2px 8px 2px 6px;" class="ms-2 rounded-pill">
                                                        Pending
                                                    </div>
                                                </div>
                                                <div style="
                                             border: 1px solid #B9E6FE;
                                             background: #F0F9FF;
                                             padding: 2px 8px 2px 6px;"
                                                     class="d-flex mt-2 mt-md-0 rounded-pill justify-content-center justify-content-md-start align-items-center flex-row">
                                                    <div style="color: #344054;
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
                                                 padding: 2px 8px 2px 6px;" class="ms-2 rounded-pill">
                                                        --
                                                    </div>

                                                </div>
                                            </div>
                                            <div style="border-radius:12px;
                                         border: 0.6px solid #EBEFF6;
                                         background:  #FFF;
                                         box-shadow: 0px 2px 8px 0px rgba(25, 33, 61, 0.04), 0px 1px 3px 0px rgba(25, 33, 61, 0.05);"
                                                 class="w-100 p-3 mt-4 table-responsive">
                                                <table class="table border-0 table-borderless">
                                                    <thead>
                                                    <tr class="border-bottom">
                                                        <th>
                                                            <span style="border-radius: 2px;
                                                         @if (isset($preview_invoice_template_json->accent_color) && !empty($preview_invoice_template_json->accent_color) && !property_exists($preview_invoice_template_json,'is_white_label')) background: {{ $preview_invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif" class="p-2">
                                                                Item
                                                            </span>
                                                        </th>
                                                        <th>
                                                            <span style="border-radius: 2px;
                                                             @if (isset($preview_invoice_template_json->accent_color) && !empty($preview_invoice_template_json->accent_color) && !property_exists($preview_invoice_template_json,'is_white_label')) background: {{ $preview_invoice_template_json->accent_color }};
                                                                         color:#fff;
                                                                         @else
                                                                         background: #FEE4E2;
                                                                         color:#19213D; @endif" class="p-2">
                                                                Quantity
                                                            </span>
                                                        </th>
                                                        <th>
                                                            <span style="border-radius: 2px;
                                                             @if (isset($preview_invoice_template_json->accent_color) && !empty($preview_invoice_template_json->accent_color) && !property_exists($preview_invoice_template_json,'is_white_label')) background: {{ $preview_invoice_template_json->accent_color }};
                                                                         color:#fff;
                                                                         @else
                                                                         background: #FEE4E2;
                                                                         color:#19213D; @endif" class="p-2">
                                                                Taxable
                                                            </span>
                                                        </th>
                                                        <th>
                                                            <span style="border-radius: 2px;
                                                             @if (isset($preview_invoice_template_json->accent_color) && !empty($preview_invoice_template_json->accent_color) && !property_exists($preview_invoice_template_json,'is_white_label')) background: {{ $preview_invoice_template_json->accent_color }};
                                                                         color:#fff;
                                                                         @else
                                                                         background: #FEE4E2;
                                                                         color:#19213D; @endif" class="p-2">
                                                                Price
                                                            </span>
                                                        </th>
                                                        <th>
                                                            <span style="border-radius: 2px;
                                                                 @if (isset($preview_invoice_template_json->accent_color) && !empty($preview_invoice_template_json->accent_color) && !property_exists($preview_invoice_template_json,'is_white_label')) background: {{ $preview_invoice_template_json->accent_color }};
                                                                             color:#fff;
                                                                             @else
                                                                             background: #FEE4E2;
                                                                             color:#19213D; @endif" class="p-2">
                                                                Total
                                                            </span>
                                                        </th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>
                                                    @php
                                                    if (!isset($is_quickbooks)){
                                                        $is_quickbooks = false;
                                                    }
                                                        $sub_total = 0;
                                                        $total_tax = 0;

                                                @endphp
                                                @foreach ($line_items as $item)
                                                    @php
                                                        $name = null;
                                                        if (@$this->createOdooInvoiceFlag) {
                                                              $product = \App\Models\OdooDatabaseModels\OdooProduct::where('id', $item['product_id'])
                                                        ->where('company_id', $this->company->id)
                                                        ->first();
                                                                $name = $product['name'];
                                                        } else {
                                                            if ($is_quickbooks){
                                                                $product = \App\Models\QBDatabaseModels\QuickbookItem::where('id', $item['product_id'])->first();
                                                                $name = $product['name'];
                                                            }else{
                                                                 $name = $item['name'];
                                                            }

                                                        }
                                                    @endphp
                                                    <tr class="border-bottom">
                                                        <td style="color:#19213D;
                                                 font-size: 14px;
                                                 font-weight: 600;
                                                 width: 400pt" class="py-4">
                                                            {{ $name }}
                                                        </td>
                                                        <td style="color:#5D6481;
                                                 font-size: 14px;
                                                 font-weight: 400;" class="py-4">
                                                            {{ $item['qty'] }}
                                                        </td>
                                                        <td style="color:#5D6481;
                                                     font-size: 14px;
                                                     font-weight: 400;" class="py-4">
                                                            {{ @$item['include_tax'] ? 'Yes' : 'No' }}
                                                        </td>
                                                        <td style="color:#5D6481;
                                                     font-size: 14px;
                                                     font-weight: 400;" class="py-4">
                                                            {{ formatCurrency($item['price']) }}
                                                        </td>
                                                        <td style="color:#19213D;
                                                 font-size: 14px;
                                                 font-weight: 600;" class="py-4">
                                                            @php

                                                                if (@$createOdooInvoiceFlag){
                                                                        if ($item['include_tax']) {
                                                                            if ($item['tax_id'] == '') {
                                                                                $this->dispatch('alert_pop', 'error', 'Please select tax from the desired list.');
                                                                            }
                                                                            $odoo_tax_id = \App\Models\OdooDatabaseModels\OdooTax::where('id', $item['tax_id'])->first();
//                                                                            $innerItem['tax_id'] = $odoo_tax_id['odoo_id'];
//                                                                            $innerItem['tax_amount'] = $odoo_tax_id['amount'];
//                                                                            $innerItem['tax_amount_type'] = $odoo_tax_id['amount_type'];

                                                                            $item_total = $item['price'] * $item['qty'];

                                                                            if ($odoo_tax_id['amount_type'] != 'percent') {
                                                                                $total_tax += $odoo_tax_id['amount'] * $item['qty'];
                                                                            } else {
                                                                                $total_tax += ($item_total * $odoo_tax_id['amount']) / 100;
                                                                            }
                                                                        }else{
                                                                            $item_total = $item['price'] * $item['qty'];
                                                                        }

                                                                        $ptotal = $item['price'] * $item['qty'];
                                                                        $sub_total = $sub_total + $ptotal;
                                                                }else{
                                                                    if ($is_quickbooks){
                                                                        $item_total = $item['price'] * $item['qty'];
                                                                        if ($item['include_tax']) {
                                                                            if (isset($taxArray['tax_id']) && $taxArray['tax_rate'] >0){
                                                                              $total_tax = $total_tax + ($item_total * $taxArray['tax_rate']) / 100;
                                                                            }
                                                                        }

                                                                         $sub_total = $sub_total +  $item_total;
                                                                    }else{
                                                                        $item_total = floatval($item['price']) * intval($item['qty']);

                                                                        $sub_total = $sub_total + $item_total;

                                                                            if (@$item['include_tax']) {
                                                                                if ($taxType == '$') {
                                                                                     $total_tax = $total_tax + ($tax_amount * intval($item['qty']));
                                                                                } else {
                                                                                     $total_tax = $total_tax + ($item_total * $tax_amount) / 100;
                                                                                }
                                                                            }
                                                                        }
                                                                    }
                                                            @endphp
                                                            {{ formatCurrency(@$item_total) }}

                                                        </td>
                                                    </tr>
                                                @endforeach

                                                </tbody>
                                            </table>
                                        </div>

                                        {{-- Invoice Bill Summary --}}

                                        @php
                                            $actual_total = $sub_total;
                                        @endphp

                                        <div
                                            class="col-12 pt-3 pb-1 mt-2 d-flex justify-content-center justify-content-md-between align-items-start flex-md-row flex-col">
                                            <div style="border-radius: 12px;
                                         border: 1px solid #D0D5DD;
                                         background: #FFF;" class="col-12 py-3 px-4 col-md-6">
                                                <div
                                                    class="w-100 d-flex justify-content-start align-items-center flex-col">
                                                    <div
                                                        class="w-100 d-flex justify-content-start align-items-center flex-col">
                                                        <div style="font-size: 18px;
                                                     font-weight: 600;
                                                     color:#19213D" class="w-100 text-start">
                                                            Invoice Description:
                                                        </div>
                                                        <div style="font-size: 14px;
                                                     font-weight: 500;
                                                     color:#182230" class="w-100 mt-2 text-start">

                                                            {{ $invoice_description ??
                                                            'No
                                                            description available!' }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div style="border-radius: 12px;
                                         @if (isset($preview_invoice_template_json->accent_color) && !empty($preview_invoice_template_json->accent_color) && !property_exists($preview_invoice_template_json,'is_white_label')) background: {{ $preview_invoice_template_json->accent_color }};
                                         filter: drop-shadow(0px 0px 4px {{ $preview_invoice_template_json->accent_color }});
                                         @else
                                         background: #FF007A;
                                         filter: drop-shadow(0px 0px 4px #FF007A); @endif"
                                                 class="col-12 py-3 mt-4 mt-md-0 px-4 col-md-5">
                                                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                                     class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                                    <div style="font-size: 14px;
                                             font-weight: 600;
                                             color:#fff">
                                                        Sub-Total
                                                    </div>
                                                    <div style="font-size: 14px;
                                             font-weight: 400;
                                             color:#fff">
                                                        {{ formatCurrency($sub_total) }}
                                                    </div>
                                                </div>
                                                @php
                                                    $discountValue = 0;
                                                    if ($discount_amount > 0) {
                                                        if ($discountType == '$') {
                                                            $discountValue = $discount_amount;
                                                        } else {
                                                             $discountValue =($sub_total * $discount_amount) / 100;
                                                        }
                                                    }
                                                @endphp

                                                @if($discountValue >0)
                                                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                                     class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                                    <div style="font-size: 14px;
                                                 font-weight: 600;
                                                 color:#fff">
                                                        Discount


                                                    </div>
                                                    <div style="font-size: 14px;
                                             font-weight: 400;
                                             color:#fff">
                                                        {{ formatCurrency($discountValue) }}
                                                    </div>
                                                </div>
                                                @endif

                                                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                                     class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                                    <div style="font-size: 14px;
                                                 font-weight: 600;
                                                 color:#fff">
                                                        TAX
                                                    </div>
                                                    <div style="font-size: 14px;
                                                 font-weight: 400;
                                                 color:#fff">

                                                        {{ formatCurrency($total_tax) }}
                                                    </div>
                                                </div>


                                                <div
                                                    class="w-100 py-4 px-3 d-flex justify-content-between align-items-center flex-row">
                                                    <div style="font-size: 14px;
                                             font-weight: 600;
                                             color:#fff">
                                                        Total Amount
                                                    </div>
                                                    <div style="font-size: 14px;
                                                 font-weight: 400;
                                                 color:#fff">
                                                        @php
                                                            $total_amount =
                                                            $sub_total +
                                                            floatval($total_tax) -
                                                            floatval($discountValue);
                                                        @endphp

                                                        {{ formatCurrency($total_amount) }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>


                                        {{-- Invoice Footer --}}

                                        <div
                                            class="pt-3 pb-1 mt-2 col-12 d-flex justify-content-start align-items-start flex-md-row flex-col">
                                            <div class="col-12 col-md-4">
                                                <div
                                                    class="w-100 d-flex justify-content-start align-items-start flex-col">

                                                    @if($customer_info)
                                                        @php
                                                            $customer_info_with_company = $customer_info->company();
                                                        @endphp
                                                        <div style="font-size: 18px;
                            font-weight: 600;
                            color:#19213D" class="w-100 text-start">
                                                            {{ $customer_info_with_company->company_name ?? '' }}
                                                        </div>
                                                        <div style="font-size: 12px;
                            font-weight: 400;
                            color:#5D6481" class="w-100 mt-2 text-start">
                                                            {{ $customer_info_with_company->addressSingle->short_address??'' }}
                                                            , {{ $customer_info_with_company->addressSingle->city ?? '' }},
                                                            {{ $customer_info_with_company->addressSingle->state ?? '' }}
                                                            ,<br>{{ $customer_info_with_company->addressSingle->zip ?? '' }}
                                                            , {{ $customer_info_with_company->addressSingle->country ?? '' }}
                                                        </div>
                                                    @else
                                                        {{$email}}
                                                    @endif

                                                </div>
                                            </div>
                                            <div class="col-12 col-md-4 mt-3 mt-md-0">
                                                <div
                                                    class="w-100 d-flex justify-content-start align-items-start flex-col">
                                                    <div style="font-size: 18px;
                                         font-weight: 600;
                                         color:#19213D" class="w-100 text-start">
                                                        Harvv
                                                    </div>
                                                    <div style="font-size: 12px;
                                         font-weight: 400;
                                         color:#5D6481" class="w-100 mt-2 text-start">
                                                        www.harvv.com
                                                    </div>
                                                    <div style="font-size: 12px;
                                         font-weight: 400;
                                         color:#5D6481" class="w-100 mt-2 text-start">
                                                        b2b@harvv.com / +1 (844) 900-3096
                                                    </div>
                                                    <div style="font-size: 12px;
                                         font-weight: 400;
                                         color:#5D6481" class="w-100 mt-2 text-start">
                                                        2451 W. Grapevine Circle Suite 565
                                                        Grapevine, TX 76051
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-4 mt-3 mt-md-0">
                                                <div
                                                    class="w-100 d-flex justify-content-end align-items-center flex-col">
                                                    @if (isset($preview_invoice_template_json->logo_url) &&
                                                    !empty($preview_invoice_template_json->logo_url) &&
                                                    !property_exists($preview_invoice_template_json,'is_white_label'))

                                                        <img src="{{ $preview_invoice_template_json->logo_url }}"
                                                             style="height: 40px" alt="" class="invoice-custom-logo">
                                                    @else
                                                        <div style="font-size: 18px;
                                         font-weight: 600;
                                         color:#19213D"
                                                             class="d-flex justify-content-center align-items-center flex-row w-100 text-start">
                                                            <svg width="32" height="32" viewBox="0 0 132 260"
                                                                 fill="none"
                                                                 xmlns="http://www.w3.org/2000/svg">
                                                                <path
                                                                    d="M0 27.8721V160L40.3029 131.49L132 67.7661L131.992 63.6904L91.6892 35.6821V46.9487L40.3029 82.6592V0L0 27.8721Z"
                                                                    fill="url(#paint0_linear_61_3)"/>
                                                                <path
                                                                    d="M132 232.128V100L91.6971 128.51L0 192.234L0.00787167 196.31L40.3108 224.318V213.051L91.6971 177.341V260L132 232.128Z"
                                                                    fill="url(#paint1_linear_61_3)"/>
                                                                <defs>
                                                                    <linearGradient id="paint0_linear_61_3" x1="87.4243"
                                                                                    y1="289.769" x2="-27.4222"
                                                                                    y2="68.9572"
                                                                                    gradientUnits="userSpaceOnUse">
                                                                        <stop stop-color="#EC008C"/>
                                                                        <stop offset="1" stop-color="#FC6767"/>
                                                                    </linearGradient>
                                                                    <linearGradient id="paint1_linear_61_3" x1="87.4243"
                                                                                    y1="289.769" x2="-27.4222"
                                                                                    y2="68.9572"
                                                                                    gradientUnits="userSpaceOnUse">
                                                                        <stop stop-color="#EC008C"/>
                                                                        <stop offset="1" stop-color="#FC6767"/>
                                                                    </linearGradient>
                                                                </defs>
                                                            </svg>
                                                            <div style="font-size: 20px;
                                               font-weight: 600; color:#000" class="">
                                                                Harvv
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="invoice-reject-button" data-bs-dismiss="modal">Back
                    </button>
                    <button type="button" class="invoice-accept-button" wire:click="save_preview">Send
                        Invoice
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
