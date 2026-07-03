{{-- Bill Summary --}}

<div class="col-12 mt-2 p-3 d-flex justify-content-md-between justify-content-start flex-col flex-lg-row align-items-start">
    <div class="col-12 col-lg-4 d-flex justify-content-start align-items-start flex-col">
        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
            <div style="font-size: 18px;
                                            font-weight: 600;
                                            color:#19213D" class="w-100 text-start">
                Buyer Information:
            </div>
            <div style="font-size: 12px;
                                            font-weight: 600;
                                            color:#344054" class="w-100 mt-2 text-start">
                @if(!$invoice->customer->is_dummy)
                {{ $invoice->customer_company->company_name ?? '' }}<br>
                {{ $invoice->customer_company->addressSingle->short_address }}
                , {{ $invoice->customer_company->addressSingle->city ?? '' }},
                {{ $invoice->customer_company->addressSingle->state ?? '' }}
                ,<br>{{ $invoice->customer_company->addressSingle->zip ?? '' }}
                , {{ $invoice->customer_company->addressSingle->country ?? '' }}
                @else
                {{ $invoice->customer->email ?? '' }}
                @endif

            </div>
            {{-- <div style="font-size: 12px;
                            font-weight: 600;
                            color:#344054" class="w-100 mt-2 text-start">
                jordanolivas@gmail.com
            </div>
            <div style="font-size: 12px;
                            font-weight: 600;
                            color:#344054" class="w-100 mt-2 text-start">
                2451 W. Grapevine Circle Suite 565 Grapevine, TX 76051
            </div> --}}
        </div>
    </div>

    <div class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
            <div style="font-size: 18px;
                            font-weight: 600;
                            color:#19213D" class="w-100 text-start">
                Date:
            </div>
            <div style="font-size: 12px;
                                        font-weight: 600;
                                        color:#344054" class="w-100 mt-2 text-start">
                Creation Date :
                {{ UsDateFormat($invoice->created_at) }}
            </div>
            <div style="font-size: 12px;
                                        font-weight: 600;
                                        color:#344054" class="w-100 mt-2 text-start">
                Due Date :

                {{UsDateFormat($invoice->due_date)}}

            </div>
        </div>
    </div>
</div>

{{-- Invoice Status --}}

<div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col flex-md-row">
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
            {{statusText($invoice->customer_status)}}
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
            @if(@$this->oatfi_invoice_loan)
            {{statusText($this->oatfi_invoice_loan->customer_status)}}
            @elseif(@$this->oatfi_invoice_terms->customer_status)
            {{statusText($this->oatfi_invoice_terms->customer_status)}}
            @else
            -
            @endif
        </div>
    </div>
</div>

{{-- Apply for Net Terms --}}

{{-- <div style="border-radius: 12px;
                                padding: 24px;
                                border: 1px solid #EAECF0;
                                background: #FFF;" class="w-100 mt-4">
    <div class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
            <div style="color:#868C98;
                                                font-size: 12px;
                                                font-weight: 500;
                                                letter-spacing: 0.48px;" class="w-100">
                SELECT DURATION
            </div>
            <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                <ul
                    class="list-unstyled m-0 p-0 w-100 list-inline d-flex justify-content-start align-items-center flex-md-row flex-col">
                    @if(@$duration_json->is_check_30_days)
                    <li class="w-100">
                        <div class="form-check">
                            <input style="cursor: pointer;" id="30_days_d_D" class="form-check-input" type="radio"
                                value="30" name="is_merchant_days_D" wire:model="duration" disabled
                                wire:click="calculateFee">
                            <label for="30_days_d_D" style="cursor: pointer; color: #344054;
                                                                    font-size: 14px;
                                                                    font-weight: 500;" class="form-check-label">30
                                Days</label>
                        </div>
                    </li>
                    @endif
                    @if(@$duration_json->is_check_60_days)
                    <li class="ms-md-3 w-100">
                        <div class="form-check">
                            <input style="cursor: pointer;" id="60_days_d_D" class="form-check-input" type="radio"
                                value="60" name="is_merchant_days_D" wire:model="duration" disabled
                                wire:click="calculateFee">
                            <label for="60_days_d_D" style="cursor: pointer; color: #344054;
                                                            font-size: 14px;
                                                            font-weight: 500;" class="form-check-label">60 Days</label>
                        </div>
                    </li>
                    @endif
                    @if(@$duration_json->is_check_90_days)
                    <li class="ms-md-3 w-100">
                        <div class="form-check">
                            <input style="cursor: pointer;" id="90_days_d_D" class="form-check-input" type="radio"
                                value="90" name="is_merchant_days_D" wire:model="duration" disabled
                                wire:click="calculateFee">
                            <label for="90_days_d_D" style="cursor: pointer; color: #344054;
                                                            font-size: 14px;
                                                            font-weight: 500;" class="form-check-label">90 Days</label>
                        </div>
                    </li>
                    @endif
                </ul>
            </div>
        </div>
    </div>
</div> --}}


<div style="border-radius:12px;
                               border: 0.6px solid #EBEFF6;
                               background:  #FFF;
                               box-shadow: 0px 2px 8px 0px rgba(25, 33, 61, 0.04), 0px 1px 3px 0px rgba(25, 33, 61, 0.05);"
    class="w-100 p-3 mt-4 table-responsive">
    <table class="table rounded table-borderless mb-0 pb-0">
        <thead>
            <tr class="border-bottom">
                <th>
                    <span style="border-radius: 2px;
                            @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label'))
                        background: {{ $invoice_template_json->accent_color }};
                        color:#fff;
                        @else
                        background: #FEE4E2;
                        color:#19213D;
                            @endif" class="p-2">
                        Item
                    </span>
                </th>
                <th>
                    <span style="border-radius: 2px;
                           @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label'))
                        background: {{ $invoice_template_json->accent_color }};
                        color:#fff;
                        @else
                        background: #FEE4E2;
                        color:#19213D;
                            @endif" class="p-2">
                        Quantity
                    </span>
                </th>
                <th>
                <span
                    style="border-radius: 2px;
             @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label'))
                        background: {{ $invoice_template_json->accent_color }};
                        color:#fff;
                        @else
                        background: #FEE4E2;
                        color:#19213D;
                            @endif"
                    class="p-2">
                    Taxable
                </span>
                </th>
                <th>
                    <span style="border-radius: 2px;
                                            @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label'))
                        background: {{ $invoice_template_json->accent_color }};
                        color:#fff;
                        @else
                        background: #FEE4E2;
                        color:#19213D;
                            @endif" class="p-2">
                        Price
                    </span>
                </th>

                <th>
                    <span style="border-radius: 2px;
                                             @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label'))
                        background: {{ $invoice_template_json->accent_color }};
                        color:#fff;
                        @else
                        background: #FEE4E2;
                        color:#19213D;
                            @endif" class="p-2">
                        Total
                    </span>
                </th>
            </tr>
        </thead>
        <tbody>
            @php $sub_total=0; @endphp
            @foreach($invoice->items as $item)
            <tr class="border-bottom">

                <td style="color:#19213D;
                                                font-size: 14px;
                                                font-weight: 600;
                                                width: 400pt" class="py-4">{{$item->name}}</td>
                <td style="color:#5D6481;
                                                font-size: 14px;
                                                font-weight: 400;" class="py-4">{{$item->qty}}</td>
                <td style="color:#5D6481;
                                        font-size: 14px;
                                        font-weight: 400;" class="py-4">{{ $item->is_taxable ? 'Yes' : 'No'}}
                </td>
                <td style="color:#5D6481;
                                                font-size: 14px;
                                                font-weight: 400;" class="py-4">{{formatCurrency($item->price)}}</td>
                <td style="color:#19213D;
                                                font-size: 14px;
                                                font-weight: 600;" class="py-4">
                    {{formatCurrency($item->price*$item->qty)}}
                </td>
            </tr>
            @php
            $sub_total = $sub_total + ($item->price * $item->qty);
            @endphp


            @endforeach

        </tbody>
    </table>
</div>
@php
$actual_total = $sub_total;
@endphp
<div
    class="col-12 pt-3 pb-1 mt-2 d-flex justify-content-center justify-content-md-between align-items-start flex-md-row flex-col">
    <div style="border-radius: 12px;
                                    border: 1px solid #D0D5DD;
                                    background: #FFF;" class="col-12 py-3 px-4 col-md-6">
        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                <div style="font-size: 18px;
                                                font-weight: 600;
                                                color:#19213D" class="w-100 text-start">
                    Invoice Description:
                </div>
                <div style="font-size: 14px;
                                                font-weight: 500;
                                                color:#182230" class="w-100 mt-2 text-start">
                    {{ $invoice->description ?? 'No description available!' }}
                </div>
            </div>
        </div>
    </div>
    <div style="border-radius: 12px;
                                    @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label'))
                        background: {{ $invoice_template_json->accent_color }};
                        filter: drop-shadow(0px 0px 4px {{ $invoice_template_json->accent_color }});
                            @else
                               background: #FF007A;
                               filter: drop-shadow(0px 0px 4px #FF007A);
                            @endif"
        class="col-12 py-3 mt-4 mt-md-0 px-4 col-md-5">
        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
            <div style="font-size: 14px;
                                            font-weight: 600;
                                            color:#fff">
                Subtotal
            </div>
            <div style="font-size: 14px;
                                            font-weight: 400;
                                            color:#fff">
                {{ formatCurrency($sub_total) }}
            </div>
        </div>
        @php
            foreach ($invoice->invoice_fee_config as $inv_conf){
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount']){

                    $actual_total = $actual_total - $inv_conf->amount;
        @endphp
        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
             class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
            <div
                style="font-size: 14px;
                                font-weight: 600;
                                color:#fff">
                                @if($inv_conf->applied_as == '$')
    Discount ( {{ $inv_conf->applied_as }}{{ $inv_conf->value }} )
@else
    Discount ( {{ $inv_conf->value }}{{ $inv_conf->applied_as }} )
@endif
            </div>
            <div
                style="font-size: 14px;
                                font-weight: 400;
                                color:#fff">

                {{ formatCurrency($inv_conf->amount) }}
            </div>
        </div>
        @php
            }
       }

        foreach ($invoice->invoice_fee_config as $inv_conf){
        if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['tax'] || $inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax']){
        $actual_total = $actual_total + $inv_conf->amount;
        @endphp
        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
             class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
            <div
                style="font-size: 14px;
                                font-weight: 600;
                                color:#fff">
                                @if($inv_conf->applied_as == '$')
    TAX ( {{ $inv_conf->applied_as }}{{ $inv_conf->value }} )
@else
    TAX ( {{ $inv_conf->value }}{{ $inv_conf->applied_as }} )
@endif
            </div>
            <div
                style="font-size: 14px;
                                font-weight: 400;
                                color:#fff">

                {{ formatCurrency($inv_conf->amount) }}
            </div>
        </div>
        @php
            }
       }
        @endphp




        <div class="w-100 py-4 px-3 d-flex justify-content-between align-items-center flex-row">
            <div style="font-size: 14px;
                                    font-weight: 600;
                                    color:#fff">
                Invoice Total
            </div>
            <div style="font-size: 14px;
                                    font-weight: 400;
                                    color:#fff">

                {{ formatCurrency($actual_total) }}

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
                                        color:#19213D" class="w-100 text-start">
                {{$invoice->customer_company->company_name ?? ''}}

            </div>
            <div style="font-size: 12px;
                                        font-weight: 400;
                                        color:#5D6481" class="w-100 mt-2 text-start">
                {{$invoice->customer->addressSingle->short_address}}
                , {{$invoice->customer->addressSingle->city}}
                , {{$invoice->customer->addressSingle->state}}
                ,<br>{{$invoice->customer->addressSingle->zip}}
                , {{$invoice->customer->addressSingle->country}}

            </div>
        </div>
    </div>
    <div class="col-12 col-md-4 mt-3 mt-md-0">
        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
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
               2451 W. Grapevine Circle Suite 565 Grapevine, TX 76051
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4 mt-3 mt-md-0">
        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
            <div class="w-100 d-flex justify-content-end align-items-center flex-col">
                @if (isset($invoice_template_json->logo_url) && !empty($invoice_template_json->logo_url) && !property_exists($invoice_template_json,'is_white_label'))
                    <img src="{{ $invoice_template_json->logo_url }}" style="height: 40px"
                        alt="" class="invoice-custom-logo">
                @else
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
                                <linearGradient id="paint0_linear_61_3" x1="87.4243"
                                    y1="289.769" x2="-27.4222" y2="68.9572"
                                    gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#EC008C" />
                                    <stop offset="1" stop-color="#FC6767" />
                                </linearGradient>
                                <linearGradient id="paint1_linear_61_3" x1="87.4243"
                                    y1="289.769" x2="-27.4222" y2="68.9572"
                                    gradientUnits="userSpaceOnUse">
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
