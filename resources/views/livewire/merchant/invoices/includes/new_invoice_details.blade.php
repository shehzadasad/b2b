{{-- Bill Summary --}}

<div
    class="col-12 mt-2 p-3 d-flex justify-content-lg-between justify-content-start flex-col flex-lg-row align-items-start">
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
                    {{ $invoice->customer->email ?? '' }}<br>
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
                                font-weight: 600;" class="w-100 text-start">
                Details:
            </div>
            <div style="font-size: 12px;
                                font-weight: 600;
                                color:#344054" class="w-100 mt-2 text-start">
                Creation Date :
                {{ \Illuminate\Support\Carbon::parse($invoice->created_at)->format('Y-m-d') }}
            </div>
            <div style="font-size: 12px;
                                font-weight: 600;
                                color:#344054" class="w-100 mt-1 text-start">
                Due Date :
                {{ \Illuminate\Support\Carbon::parse($invoice->due_date)->format('Y-m-d') }}
            </div>
            <div style="font-size: 12px;
                                font-weight: 600;
                                color:#344054" class="w-100 mt-1 text-start">
                Payout Date :
                @if ($transaction)
                    {{ UsDateFormat($transaction->transaction_date, true) }}
                @else
                    -
                @endif

            </div>
            <div style="font-size: 12px;
                                font-weight: 600;
                                color:#344054" class="w-100 mt-1 text-start">
                Payout Amount :
                @if ($transaction)
                    {{ formatCurrency($transaction->amount) }}
                @else
                    -
                @endif
            </div>
            <div style="font-size: 12px;
                                font-weight: 600;
                                color:#344054" class="w-100 mt-1 text-start">
                Transfer ID :
                @if ($transaction)
                    {{ $transaction->transaction_id }}
                @else
                    -
                @endif
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4 mt-2 ms-lg-5 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
            <div style="font-size: 18px;
                                font-weight: 600;
                                color:#19213D" class="w-100 text-start">
                Terms Offered:
            </div>
            <div class="w-100 d-flex mt-2 justify-content-start align-items-center flex-row">

                @if (@$duration_json->is_check_30_days)
                    <div class="rounded-full p-2 {{ $duration_json->is_check_30_days ? 'selected-duration' : '' }}">
                        30
                    </div>
                @endif
                @if (@$duration_json->is_check_60_days)
                    <div style=""
                         class="rounded-full p-2 {{ $duration_json->is_check_60_days ? 'selected-duration' : '' }}">
                        60
                    </div>
                @endif
                @if (@$duration_json->is_check_90_days)
                    <div style=""
                         class="rounded-full p-2 {{ $duration_json->is_check_90_days ? 'selected-duration' : '' }}">
                        90
                    </div>
                @endif


            </div>
            @if(!@$this->oatfi_invoice_loan && !@$this->oatfi_invoice_terms)
                <div style="font-size: 12px;
                                                font-weight: 600;
                                                color:#344054" class="w-100 text-start mt-2">
                    <p class="my-2" style="font-size: 12px;
                                                font-weight: 600;
                                                color:#344054">
                        Direct payment fee will be paid by:
                    </p>
                    <span style="font-weight: 500;" class="selected-duration rounded-full px-3 py-1 my-3 mt-3 ms-1">
                    @if (isset($invoice->direct_payment_fee_by) &&
                    $invoice->direct_payment_fee_by == 'merchant')
                            Merchant
                        @else
                            Customer
                        @endif
                </span>
                </div>
            @endif
            @if (@$this->oatfi_invoice_terms->termsLink)
                <div class="mt-2 w-100">
                    <a href="{{ $this->oatfi_invoice_terms->termsLink ?? '' }}" target="_blank"
                       class="text-decoration-underline terms-add">
                        Terms & Conditions Applied
                    </a>
                </div>
            @endif
            {{-- <div class="w-100 mt-2 d-flex justify-content-start align-items-center">
                <button data-bs-toggle="modal" data-bs-target="#staticBackdrop" style="padding:8px 12px; border-radius: 8px;
                            border: 1px solid #D0D5DD;
                            background: #FFF;
                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                            color:#344054;
                            font-size: 14px;
                            font-weight: 600;"
                    class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row" type="submit">
                    <div class="w-100 text-center">
                        View Detail Loan Offer
                    </div>
                </button>
            </div> --}}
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
            {{ statusText(@$invoice->merchant_status) }}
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
            @if (@$this->oatfi_invoice_loan->merchant_status)
                {{ statusText($this->oatfi_invoice_loan->merchant_status) }}
            @else
                @if($is_paid)
                    {{$this->invoice->customerRepayment->status}}
                @endif
            @endif
        </div>

    </div>
</div>

{{-- Invoice Table --}}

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
                 @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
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
            @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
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
                    <span style="border-radius: 2px;
             @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                        background: {{ $invoice_template_json->accent_color }};
                        color:#fff;
                        @else
                        background: #FEE4E2;
                        color:#19213D;
                            @endif" class="p-2">
                        Taxable
                    </span>
            </th>
            <th>
                    <span style="border-radius: 2px;
              @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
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
             @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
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
        @foreach ($invoice->items as $item)
            <tr class="border-bottom">
                <td style="color:#19213D;
                                        font-size: 14px;
                                        font-weight: 600;
                                        width: 400pt" class="py-4">{{ $item->name }}</td>
                <td style="color:#5D6481;
                                        font-size: 14px;
                                        font-weight: 400;" class="py-4">{{ $item->qty }}</td>
                <td style="color:#5D6481;
                                        font-size: 14px;
                                        font-weight: 400;" class="py-4">{{ $item->is_taxable ? 'Yes' : 'No'}}
                </td>
                <td style="color:#5D6481;
                                        font-size: 14px;
                                        font-weight: 400;" class="py-4">{{ formatCurrency($item->price) }}</td>
                <td style="color:#19213D;
                                        font-size: 14px;
                                        font-weight: 600;" class="py-4">{{ formatCurrency($item->price * $item->qty) }}
                </td>
            </tr>
            @php
                $sub_total = $sub_total + $item->price * $item->qty;
            @endphp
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
                           @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                        background: {{ $invoice_template_json->accent_color }};
                        filter: drop-shadow(0px 0px 4px {{ $invoice_template_json->accent_color }});
                            @else
                               background: #FF007A;
                               filter: drop-shadow(0px 0px 4px #FF007A);
                            @endif" class="col-12 py-3 mt-4 mt-md-0 px-4 col-md-5">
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
            foreach ($invoice->invoice_fee_config as $inv_conf){
            if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount']){

            $actual_total = $actual_total - $inv_conf->amount;
        @endphp
        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
             class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
            <div style="font-size: 14px;
                                font-weight: 600;
                                color:#fff">
                @if($inv_conf->applied_as == '$')
                    Discount ( {{ $inv_conf->applied_as }}{{ $inv_conf->value }} )
                @else
                    Discount ( {{ $inv_conf->value }}{{ $inv_conf->applied_as }} )
                @endif
            </div>
            <div style="font-size: 14px;
                                font-weight: 400;
                                color:#fff">

                {{ formatCurrency($inv_conf->amount) }}
            </div>
        </div>
        @php
            }
            }
        @endphp

        @php
            foreach ($invoice->invoice_fee_config as $inv_conf){
            if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['tax'] || $inv_conf->type ==
            \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax']){
            $actual_total = $actual_total + $inv_conf->amount;
        @endphp
        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
             class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
            <div style="font-size: 14px;
                                font-weight: 600;
                                color:#fff">
                @if($inv_conf->applied_as == '$')
                    TAX ( {{ $inv_conf->applied_as }}{{ $inv_conf->value }} )
                @else
                    TAX ( {{ $inv_conf->value }}{{ $inv_conf->applied_as }} )
                @endif
            </div>
            <div style="font-size: 14px;
                                font-weight: 400;
                                color:#fff">

                {{ formatCurrency($inv_conf->amount) }}
            </div>
        </div>
        @php
            }
            }
        @endphp


        @foreach ($invoice->invoice_fee_config as $inv_conf)
            @if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['merchant_loan_fee'])
                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                     class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                    @php
                        $loan_fee = $inv_conf->amount;


                        if($this->harvv_additional_merchant_fee!=0){
                            $loan_fee += $this->harvv_additional_merchant_fee;
                        }

                        $actual_total = $actual_total - $loan_fee;

                    @endphp
                    <div style="font-size: 14px;
                                            font-weight: 600;
                                            color:#fff">
                        Fee Amount
                    </div>
                    <div style="font-size: 14px;
                                            font-weight: 400;
                                            color:#fff">

                        {{ formatCurrency($loan_fee) }}
                    </div>
                </div>
            @endif
            @if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['rainforest_fee_merchant'])
                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                     class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                    @php
                        $actual_total = $actual_total - $inv_conf->amount;


                    @endphp
                    <div style="font-size: 14px;
                                            font-weight: 600;
                                            color:#fff">
                        Payment Processing Fee
                    </div>
                    <div style="font-size: 14px;
                                            font-weight: 400;
                                            color:#fff">
                        {{ formatCurrency($inv_conf->amount) }}
                    </div>
                </div>
            @endif
        @endforeach


        <div class="w-100 py-4 px-3 d-flex justify-content-between align-items-center flex-row">
            <div style="font-size: 14px;
                            font-weight: 600;
                            color:#fff">
                Total Amount
            </div>
            <div style="font-size: 14px;
                            font-weight: 400;
                            color:#fff">
                {{ formatCurrency($actual_total) }}
            </div>
        </div>
    </div>
</div>
