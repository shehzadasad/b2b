<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use \App\Models\Invoice;
use \App\Models\InvoiceItem;

new #[Layout('layouts.app')] class extends Component {

    use \App\Traits\OatfiConnect;

    public $user;
    public $invoice;
    public $duration=60;

    public $tax_amount = 0;
    public $discount_amount = 0;


    public $oatfi_invoice;

    public $oatfi_invoice_loan;
    public $oatfi_invoice_terms;


    public $company;

    public $from_address;
    public $to_address;
    public $transaction;

    public function mount($id = null){
        $this->user = loggedInUser();
        $this->company = $this->user->company();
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
        $this->transaction = $this->invoice->merchant_transfer;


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

}; ?>

<div>
    <div class="invoice-container-wrap">
        <div class="invoice-container">
            @include('layouts.includes.loader')
            <main>
                <div class="themeholy-invoice invoice_style11">
                    <div class="download-inner" id="download_section">
                        <header class="themeholy-header header-layout8">
                            <div class="row align-items-center justify-content-between">
                                <div class="col-auto">
                                    <div class="header-logo">
                                        <a href="javascript:void(0)"><img class="logo-qp" src="{{url('/assets/img/brand/qp.png')}}"  alt="Invar"></a>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <h1 class="big-title">Invoice</h1>
                                </div>
                            </div>
                            <div class="header-bottom">
                                <div class="row justify-content-between">
                                    <div class="col-auto">
                                        <p class="invoice-number me-4"><b>Invoice No: </b>#{{pad_number_with_zeros($invoice->id)??''}} <span class="badge bg-info">{{statusText($invoice->merchant_status)}}</span></p>
                                        <div class="shape-left"></div>
                                    </div>
                                    <div class="col-auto">
                                        <p class="invoice-date"><b>Invoice Date: </b>{{\Illuminate\Support\Carbon::parse($invoice->created_at)->format('Y-m-d')}}</p>
                                        <p class="invoice-date"><b>Due Date: </b>{{\Illuminate\Support\Carbon::parse($invoice->due_date)->format('Y-m-d')}}</p>
                                    </div>
                                </div>
                            </div>
                        </header>
                        <div class="row justify-content-between my-4">
                            <div class="col-auto">
                                <div class="invoice-left">
                                    <b>Invoice To:</b>
                                    <address>
                                        {{$invoice->customer_company->company_name??''}}<br>
                                        {{$invoice->customer->addressSingle->short_address}}
                            , {{$invoice->customer_company->addressSingle->city??''}}, {{$invoice->customer_company->addressSingle->state??''}}
                            ,<br>{{$invoice->customer_company->addressSingle->zip??""}}
                            , {{$invoice->customer_company->addressSingle->country??''}}
                                    </address>
                                </div>
                            </div>
                            <div class="col-auto">
                                <div class="invoice-right">
                                    <b>Invoice From:</b>
                                    <address>
                                        {{$company->company_name??''}}<br>
                                        {{$invoice->merchant_company->addressSingle->short_address??''}},
                            {{$invoice->merchant_company->addressSingle->city??''}}, {{$invoice->merchant_company->addressSingle->state??""}}
                            ,<br>{{$invoice->merchant_company->addressSingle->zip??''}}
                            , {{$invoice->merchant_company->addressSingle->country??''}}
                                    </address>
                                </div>
                            </div>
                        </div>

                        <table class="invoice-table table-stripe3">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php $total=0; @endphp
                                @foreach($invoice->items as $item)
                            <tr>
                                <td class="text-capitalize">{{$item->name}}</td>
                                <td>{{$item->qty}}</td>
                                <td>{{formatCurrency($item->price)}}</td>
                                <td class="text-end">{{formatCurrency($item->price*$item->qty)}}</td>
                            </tr>
                            @php
                                $total = $total+($item->price*$item->qty);
                            @endphp
                        @endforeach

                        @php
                        // Retrieve discount amount and tax amount from the invoice
                        $discountAmount = $invoice->discount_amount ?? 0;
                        $taxAmount = $invoice->tax_amount ?? 0;

                        $actual_total = $total;

                        // Apply discount if it's a valid percentage
//                        if ($discountAmount !== null && $discountAmount !== 0) {
//                            $discountFactor = (100 - $discountAmount) / 100;
//                            $actual_total *= $discountFactor;
//                        }
//
//                        // Apply tax if it's a valid percentage
//                        if ($taxAmount !== null && $taxAmount !== 0) {
//                            $taxFactor = (100 + $taxAmount) / 100;
//                            $actual_total *= $taxFactor;
//                        }
                        @endphp

                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3"><b>Sub-Total:</b></td>
                                    <td>{{formatCurrency($total)}}</td>
                                </tr>
                                <tr>
                                    <td colspan="3"><b>Tax Amount:</b></td>
                                    <td>
                                    @php
                                        $deduct=0;
                                    @endphp
                                     @foreach($invoice->invoice_fee_config as $inv_conf)
                                      @if($inv_conf->type==\App\Models\InvoiceOatfiFeeConfiguration::TYPE['tax'])
                                            @php
                                                $deduct= $deduct+$inv_conf->amount;
                                                $actual_total = $actual_total + $deduct;
                                            @endphp


                                        @endif
                                        @endforeach
                                        {{formatCurrency($deduct)}}
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="3"><b>Discount Amount:</b></td>
                                    <td>
                                        @if ($invoice->discount_amount !== null && $invoice->discount_amount !== 0)
                                            {{ number_format($invoice->discount_amount, 2) }}%
                                        @else
                                        -
                                        @endif
                                    </td>
                                </tr>
                                @php
                                 $deduct=0;
                                 @endphp
                                @foreach($invoice->invoice_fee_config as $inv_conf)
                                    @if($inv_conf->type==\App\Models\InvoiceOatfiFeeConfiguration::TYPE['merchant_loan_fee'])
                                    <tr>
                                        @php
                                            $deduct= $deduct+$inv_conf->amount;
                                            $actual_total = $actual_total - $deduct;
                                        @endphp
                                        <td colspan="3"><b>Fee:</b></td>
                                        <td>{{formatCurrency($inv_conf->amount)}}</td>
                                    </tr>
                                    @endif
                                @endforeach
                                <tr>

                                    <td colspan="3"><b>Total Amount:</b></td>
                                    <td>{{formatCurrency($actual_total)}}</td>
                                </tr>
                            </tfoot>
                        </table>
                        <div class="row justify-content-between align-items-center">
                            <div class="col-auto">
                                <!--<p class="mb-0">
                                    <button class="btn btn-primary mb-1 payNowBtn">Pay Now</button><br>
                                    <button class="btn qpFinancingBtn">QP Financing</button>
                                </p>-->
                                <p class="mb-0">
                                    Note: {{$invoice->description ?? 'No description available'}}
                                </p>
                            </div>
                        </div>
                        @if(!$this->oatfi_invoice_loan)
                            @if($this->oatfi_invoice_terms)
                                <div class="row">
                                    <hr>
                                    <div class="header-bottom">
                                        <div class="row justify-content-between">
                                            <div class="col-auto">
                                                <p class="invoice-number me-4"><b>Terms And Conditions</b></p>
                                                <div class="shape-left"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-6 col-xs-12">
                                        <ul class="list-unstyled">

                                            <li>Funds Status: <span
                                                    class="badge bg-info">{{$this->oatfi_invoice_terms->merchant_status}}</span></li>
                                        </ul>
                                    </div>
                                </div>

                            @endif
                        @endif
                        @if($this->oatfi_invoice_loan)
                            @if($this->oatfi_invoice_terms)
                                <div class="row">
                                    <hr>
                                    <div class="header-bottom">
                                        <div class="row justify-content-between">
                                            <div class="col-auto">
                                                <p class="invoice-number me-4"><b>Terms And Conditions</b></p>
                                                <div class="shape-left"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-sm-6 col-xs-12">
                                        <ul class="list-unstyled">

                                            <li>Funds Status: <span
                                                    class="badge bg-info">{{$this->oatfi_invoice_loan->merchant_status}}</span></li>
                                            <li>Terms and Conditions: <a href="{{$this->oatfi_invoice_terms->termsLink}}" target="_blank"> Click Here</a></li>

                                            @if($transaction)
                                                <li>Transfer ID : {{$transaction->transaction_id}}</li>
                                                <li>Total Settled Amount : {{formatCurrency($transaction->amount)}}</li>
                                                <li>Transfer Date : {{UsDateFormat($transaction->transaction_date,true)}} </li>
                                            @else
                                                <li>Transfer ID : </li>
                                                <li>Total Settled Amount : - </li>
                                                <li>Transfer Date : - </li>
                                            @endif

                                        </ul>
                                    </div>
                                </div>

                            @endif
                        @endif
                    </div>

                </div>
            </main>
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
            width:125px;
            height:36px;
            position: relative;
            object-fit: cover;
        }
    </style>
@endpush
