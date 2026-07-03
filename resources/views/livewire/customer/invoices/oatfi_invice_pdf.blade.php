<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Invoice</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
{{--    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap"--}}
{{--          rel="stylesheet">--}}
</head>
<body style="margin: 0; padding: 0; background-color: #fff;">

@php
    $invoice = \App\Models\Invoice::find($invoice_id);
    $oatfi_invoice_terms = \App\Models\OatfiInvoiceTermsAndCondition::where('invoice_id',$invoice->id)->orderby('id','desc')->first();

    $oatfi_invoice_detail = \App\Models\OatfiUserInvoiceDetail::where('invoice_id',$invoice->id)->orderby('id','desc')->first();

@endphp
<table width="100%" border="0" cellspacing="0" cellpadding="0"
       style="margin: 0 auto; max-width: 600px; background-color: #ffffff;">
    <tr>
        <td
            style="border-radius: 12px;
                        background: #FF007A;
                        padding: 12px">
            <table width="100%" border="0" cellspacing="0" cellpadding="0">
                <tr>
                    <td style="text-align: left;">
                        <h1
                            style="margin: 0;color: #FFF;
                                        font-size: 20px;
                                        font-weight: 700;">
                            <img src="{{url('assets/img/brand/qp.png')}}" class="img-fluid" style="height:40px; width:100px; ">
                        </h1>
                        <h1
                            style="margin: 0;color: #FFF;
                                        font-size: 20px;
                                        font-weight: 700;">
                            Invoice</h1>
                        <h1  style="margin: 0; color: #FFF;
                                        font-size: 14px;
                                        font-weight: 400;">
                        {{ $invoice->merchant->first_name ?? '' }} {{ $invoice->merchant->last_name ?? '' }}<br>
                        {{ $invoice->merchant->addressSingle->short_address }},
                        {{ $invoice->merchant->addressSingle->city }}
                        , {{ $invoice->merchant->addressSingle->state }}
                        ,<br>{{ $invoice->merchant->addressSingle->zip }}
                        , {{ $invoice->merchant->addressSingle->country }}
                        </h1>
                    </td>
                    <td style="text-align: right;">
                        <table style="text-align: right;" width="100%" border="0" cellspacing="0"
                               cellpadding="0">
                            <tr style="text-align: right;">
                                <td style="padding: 5px 0; text-align: right;">
                                        <span>
                                            <img src="{{url('assets/img/brand/qp.png')}}" class="img-fluid" style="height:40px; width:100px; ">
                                        </span>
                                </td>
                            </tr>
                            <tr style="text-align: right;">
                                <td style="padding: 5px 0; text-align: right;">
                                        <span
                                            style="border-radius:24px;
                                                color:#FF007A;
                                                font-size: 10px;
                                                font-weight: 600;
                                                background: #FFF;
                                                box-shadow: 0px -1px 4px 0px rgba(48, 95, 151, 0.20), 0px -4px 20px 0px rgba(48, 95, 151, 0.20);
                                                padding: 7px 9px;">
                                            Invoice ID: {{ pad_number_with_zeros($invoice->id) ?? '' }}
                                        </span>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="padding: 20px 0px">
            <table style="text-align: left;" width="100%" border="0" cellspacing="0" cellpadding="0">
                <tr style="text-align: left;">
                    <td style="padding: 5px 0; text-align: left;">
                            <h1
                                style="color:#19213D;
                                        font-size: 18px;
                                        padding-left:2%;
                                        width:80%;
                                        font-weight: 600;">
                                Buyer Information:
                            </h1>
                        <h1
                            style="color: #344054;
                                        font-size: 12px;
                                        padding-left:2%;
                                        width:80%;
                                        font-weight: 600;">
                                {{$invoice->customer_company->company_name??''}}
                            </h1>
                        <h1
                            style="color: #344054;
                                        padding-left:2%;
                                        width:80%;
                                        font-size: 12px;
                                        font-weight: 600;">
                               {{$invoice->customer->addressSingle->short_address}}
                            , {{$invoice->customer->addressSingle->city}}
                            , {{$invoice->customer->addressSingle->state}}
                            ,<br>{{$invoice->customer->addressSingle->zip}}
                            , {{$invoice->customer->addressSingle->country}}
                            </h1>
                    </td>
                    <td style="padding: 5px 0;  text-align: left;">
                            <h1
                                style="color:#19213D;
                                        font-size: 18px;
                                        margin-left:-20%;
                                        font-weight: 600;">
                                Date:
                            </h1>
                        <h1
                            style="color: #344054;
                                        font-size: 12px;
                                        margin-left:-20%;
                                        font-weight: 600;">
                                Creation Date: <span
                                style="color: #5D6481;
                                                        font-size: 12px;
                                                        font-weight: 500;">{{UsDateFormat(Carbon\Carbon::now())}}</span>
                            </h1>
                        <h1
                            style="color: #344054;
                                        font-size: 12px;
                                        padding-bottom:9%;
                                        margin-left:-20%;
                                        font-weight: 600;">
                                Due Date: <span
                                style="color: #5D6481;
                                font-size: 12px;
                                font-weight: 500;">{{UsDateFormat($oatfi_invoice_terms->dueDate)}}</span>
                            </h1>
                            <br>
                    </td>
                    <td style="padding: 5px 0; text-align: left;">
                            <span
                                style="color:#19213D;
                                        font-size: 18px;
                                        font-weight: 600;">
                                Terms Offered:
                            </span>
                        <div
                            style="
                                width:70%;
                                padding-top:5px;
                                text-align:center;">
                                <span
                                    style="
                                    width:auto;
                                    text-align:center;
                                    padding: 2px 8px 2px 6px;
                                    border-radius: 9999px;
                                    border: 1px solid #FCCEEE;
                                    background: #FDF2FA;
                                    color: #C11574;
                                    font-size: 16px;
                                    font-weight: 500;">
                                    {{$oatfi_invoice_detail->duration_days}}
                                </span>
                        </div>
                        <br>
                        <div style="width: 100%; padding-bottom:9%; text-align:center">
                            <a style="color: #FF007A;
                                font-size: 12px;
                                margin-left:-25%;
                                font-weight: 500;
                                text-decoration-line: underline;"
                               href="https://harvv.com/terms-and-conditions" target="_blank">Terms &
                                Conditions</a>
                        </div>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td>
            <div style="border:0.6px solid #EBEFF6; border-radius: 12px; padding: 10px">
                <table width="100%; border: none" border="0" cellspacing="0" cellpadding="5"
                       style="border-collapse: collapse; border-radius: 20px">
                    <thead>
                    <tr style="border-bottom: 0.6px solid #EBEFF6;">
                        <th
                            style="text-align: left; color:#19213D;
                                        font-size: 12px;
                                        font-weight: 500;">
                                    <span style="padding: 3px 5px; border-radius: 2px; background: #FEE4E2;">
                                        Item
                                    </span>
                        </th>
                        <th
                            style="text-align: left; color:#19213D;
                                        font-size: 12px;
                                        font-weight: 500;">
                                    <span style="padding: 3px 5px; border-radius: 2px; background: #FEE4E2;">
                                        Quantity
                                    </span>
                        </th>
                        <th
                            style="text-align: left; color:#19213D;
                                        font-size: 12px;
                                        font-weight: 500;">
                                    <span style="padding: 3px 5px; border-radius: 2px; background: #FEE4E2;">
                                        Taxable
                                    </span>
                        </th>
                        <th
                            style="text-align: left; color:#19213D;
                                        font-size: 12px;
                                        font-weight: 500;">
                                    <span style="padding: 3px 5px; border-radius: 2px; background: #FEE4E2;">
                                        Price
                                    </span>
                        </th>
                        <th
                            style="text-align: left; color:#19213D;
                                        font-size: 12px;
                                        font-weight: 500;">
                                    <span style="padding: 3px 5px; border-radius: 2px; background: #FEE4E2;">
                                        Total
                                    </span>
                        </th>
                    </tr>
                    </thead>
                    <tbody style="border: 0">
                    @php $sub_total=0; @endphp
                    @foreach($invoice->items as $item)
                    <tr style="border-bottom: 0.6px solid #EBEFF6;">
                        <td
                            style="text-align: left;color: #19213D;
                                            font-size: 10px;
                                            font-weight: 600;">
                                    <span>
                                        {{$item->name}}</span>
                        </td>
                        <td
                            style="text-align: left; color: #5D6481;
                                            font-size: 10px;
                                            font-weight: 400;">
                            {{$item->qty}}</td>
                        <td
                            style="text-align: left; color: #5D6481;
                                            font-size: 10px;
                                            font-weight: 400;">
                            {{ $item->is_taxable ? 'Yes' : 'No'}}</td>
                        <td
                            style="text-align: left; color: #5D6481;
                                            font-size: 10px;
                                            font-weight: 400;">
                            {{formatCurrency($item->price)}}</td>
                        <td
                            style="text-align: left; color: #19213D;
                                            font-size: 10px;
                                            font-weight: 600;">
                            {{formatCurrency($item->price*$item->qty)}}</td>
                    </tr>
                    @php
                        $sub_total = $sub_total + ($item->price * $item->qty);
                    @endphp

                    @endforeach
                    </tbody>

                </table>
            </div>
        </td>
    </tr>
    @php
        $actual_total = $sub_total;
    @endphp
    <tr>
        <td style="width: 100%; padding:50px 0px">
            <div
                style="width: 40%; display: inline-block;
                    padding: 17px 20px 18px 20px;
                    border-radius: 12px;
                    border: 1px solid #D0D5DD;
                    background: #FFF;">
                <div
                    style="color: #19213D;
                                font-size: 16px;
                                font-weight: 600;
                                line-height: 24px;
                                border-bottom: 1px solid #EAECF0;
                                padding-bottom: 10px">
                    Invoice Description
                </div>
                <div
                    style="color: #5D6481;
                            font-size: 12px;
                            padding-top:10px;
                            padding-bottom:13%;
                            font-weight: 400;">
                    {{ $invoice->description ?? 'No description available!' }}
                </div>
            </div>
            <div
                style="width: 40%; display: inline-block;
                    border-radius: 12px;
                    background: #FF007A;
                    box-shadow: 0px 3px 12px 0px rgba(255, 35, 35, 0.33);
                    margin-left:6%;
                    padding: 17px 20px 18px 20px;">
                <div
                    style="
                        width: 100%;
                        padding: 8px 0px;
                        border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);">
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:40%;
                        text-align:left;
                        font-size: 10px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 14px;
                        padding-left:10px;">
                        Subtotal
                    </div>
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:50%;
                        text-align:right;
                        font-size: 10px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 14px;">
                        {{ formatCurrency($sub_total) }}
                    </div>
                </div>
                @php
                    foreach ($invoice->invoice_fee_config as $inv_conf){
                        if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount']){

                            $actual_total = $actual_total - $inv_conf->amount;
                @endphp
                <div
                    style="
                        width: 100%;
                        padding: 8px 0px;
                        border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);">
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:40%;
                        text-align:left;
                        font-size: 10px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 14px;
                        padding-left:10px;">
                        Discount( {{ $inv_conf->value }}{{$inv_conf->applied_as}})
                    </div>
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:50%;
                        text-align:right;
                        font-size: 10px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 14px;">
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
                <div
                    style="
                        width: 100%;
                        padding: 8px 0px;
                        border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);">
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:40%;
                        text-align:left;
                        font-size: 10px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 14px;
                        padding-left:10px;">
                        Tax( {{ $inv_conf->value }}{{$inv_conf->applied_as}})
                    </div>
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:50%;
                        text-align:right;
                        font-size: 10px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 14px;">
                        {{ formatCurrency($inv_conf->amount) }}
                    </div>
                </div>

                @php
                    }
               }
                @endphp

                <div
                    style="
                        width: 100%;
                        padding: 8px 0px;
                        border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);">
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:40%;
                        text-align:left;
                        font-size: 10px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 14px;
                        padding-left:10px;">
                        Fee Amount
                    </div>
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:50%;
                        text-align:right;
                        font-size: 10px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 14px;">
                        {{ formatCurrency($oatfi_invoice_terms->feeAmount) }}
                    </div>
                </div>
                <div style="
                        width: 100%;
                        padding: 8px 0px;">
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:40%;
                        text-align:left;
                        font-size: 10px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 14px;
                        padding-left:10px;">
                        Invoice Total
                    </div>
                    <div
                        style="display: inline-block; vertical-align:middle;
                        color:#FFF;
                        width:50%;
                        text-align:right;
                        font-size: 18px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 22px;">
                        {{ formatCurrency($oatfi_invoice_terms->totalAmount) }}
                    </div>
                </div>
            </div>
        </td>
    </tr>
    <tr>
        <td>
            <table style="text-align: left;" width="100%" border="0" cellspacing="0" cellpadding="0">
                <tr style="text-align: left;">
                    <td style="padding: 5px 0; text-align: left;">
                        <div style="margin-top: -30%;">
                                <h1
                                    style="color: #19213D;
                                            font-size: 14px;
                                            padding-left:2%;
                                        width:80%;
                                            font-weight: 600;">
                                    Harvv
                                </h1>
                            <h1
                                style="color: #5D6481;
                                            font-size: 12px;
                                            padding-left:2%;
                                        width:80%;
                                            font-weight: 400;">
                                    www.harvv.com
                                </h1>
                            <h1
                                style="color: #5D6481;
                                        font-size: 12px;
                                        padding-left:2%;
                                        width:80%;
                                        font-weight: 400;">
                                     b2b@harvv.com
                                </h1>
                            <h1
                                style="color: #5D6481;
                                        font-size: 12px;
                                        padding-left:2%;
                                        width:80%;
                                        font-weight: 400;">
                                    +1 (844) 900-3096
                                </h1>
                            <h1
                                style="color: #5D6481;
                                        font-size: 12px;
                                        padding-left:2%;
                                        width:50%;
                                        font-weight: 400;">
                                    2451 W. Grapevine Circle Suite 565 Grapevine, TX 76051
                                </h1>
                        </div>
                    </td>
                    <td style="padding: 5px 0; text-align: left;">
                        <div style="margin-top: -43%;">
                                <h1
                                    style="color: #19213D;
                                     margin-left:-20%;
                                            font-size: 14px;
                                             width:80%;
                                            font-weight: 600;">
                                     {{$invoice->customer_company->company_name??''}}
                                </h1>
                            <h1
                                style="color: #5D6481;
                                            font-size: 12px;
                                             margin-left:-20%;
                                              width:50%;
                                            font-weight: 400;">
                                   {{$invoice->customer->addressSingle->short_address}}
                                    , {{$invoice->customer->addressSingle->city}}
                                    , {{$invoice->customer->addressSingle->state}}
                                    ,<br>{{$invoice->customer->addressSingle->zip}}
                                    , {{$invoice->customer->addressSingle->country}}
                                </h1>
                        </div>
                    </td>
                    <td style="padding: 5px 0; text-align: left;">
                        <div style="margin-top: -40%;">
                                <h1
                                    style="color: #19213D;
                                            font-size: 14px;
                                            margin-left:-80%;
                                            font-weight: 600;">
                                     <img src="{{url('assets/img/brand/qp.png')}}" class="img-fluid" style="height:40px; width:110px; ">
                                </h1>
                        </div>
                        <br>
                        <br>
                        <br>
                        <br>
                        <br>
                        <br>
                        <br>
                        <br>
                        <br>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>

</html>
