<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\InvoiceItem;

new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\OatfiConnect;

    public $user;
    public $invoice;
    public $duration = 60;

    public $tax_amount = 0;
    public $discount_amount = 0;

    public $harvv_additional_merchant_fee = 0;

    public $oatfi_invoice;

    public $oatfi_invoice_loan;
    public $oatfi_invoice_terms;
    public $oatfi_invoice_detail;

    public $company;

    public $invoiceViewFlag = true;

    public $from_address;
    public $to_address;
    public $transaction;
    public $duration_json;
    public $invoice_template_json;
    public $is_paid = false;

    public function mount($id = null)
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        try {
            if ($id) {
                $invoice_id = decrypt($id);
                $this->invoice = Invoice::findorfail($invoice_id);
                $this->duration_json = json_decode($this->invoice->offered_package_json_data);

                if ($this->invoice->invoice_template_json != null) {
                    $this->invoice_template_json = json_decode($this->invoice->invoice_template_json);
                }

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
        $this->oatfi_invoice_detail = $this->invoice->oatfi_invoice;
        $this->harvv_additional_merchant_fee = $this->calculateHarvvAdditionalMerchantFee();

        if ($this->invoice->customerRepayment) {
            $status_array = array(
                'processing', 'verified', 'paid', 'SUCCEEDED', 'COMPLETED','PROCESSING'
            );
            $lowercaseArray = array_map('strtolower', $status_array);
            if (in_array(strtolower($this->invoice->customerRepayment->status), $lowercaseArray))
            {
                $this->is_paid = true;
            }
        }else{
            if($this->invoice->customer_status==Invoice::CUSTOMER_STATUS['paid']){
                $this->is_paid = true;
            }
        }
    }

    public function calculateHarvvAdditionalMerchantFee(){
        $harvv_additional_fee = 0;

        if($this->oatfi_invoice_loan){
            $fee_config = \App\Models\InvoiceOatfiFeeConfiguration::where('invoice_id',$this->invoice->id)->where('type','harvv_additional_fee_merchant')->first();
            if(isset($fee_config)){
                $harvv_additional_fee = $fee_config->amount;
            }
        }

        return $harvv_additional_fee;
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

    public function viewOriginalInvoice($invoiceViewFlag)
    {
        $this->invoiceViewFlag = !$invoiceViewFlag;
    }

    public function confirmReject()
    {
        if ($this->invoice->oatfi_invoice) {
            $this->dispatch('alert_pop', 'error', 'This invoice has been applied for financing. You cannot reject it.');
        } else {
            $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['rejected'];
            $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['rejected'];
            $this->invoice->save();

            $this->dispatch('alert_pop', 'success', 'Invoice Rejected Successfully');
        }
    }
}; ?>

<div>
    {!! generateBreadcrumb(
        [
            ['name' => 'Invoices', 'url' => 'invoices.index'],
            ['name' => 'Invoices', 'url' => 'invoices.index'],
            ['name' => 'Invoice Detail', 'url' => '#'],
        ],
        3,
    ) !!}
    <div class="col-12 d-flex justify-content-center align-items-center">
        <div class="col-lg-11 col-xl-9 col-12 d-flex justify-content-center align-items-center">
            <div style="border-radius: 12px; border: 1px solid #EAECF0; background: #FFF" class="card mt-4">
                @include('layouts.includes.loader')
                <div class="card-header border-0">
                    <div class="d-flex justify-content-md-start flex-md-row flex-col w-100 align-items-center">
                        <div class="w-100 text-md-start text-center">
                            <h2
                            class="d-flex justify-content-md-start justify-content-center align-items-center flex-row gap-2"
                                style="font-size: 30px;
                            font-style: normal;
                            font-weight: 600;
                            color:#101828">
                            <div>
                                Invoice#{{ pad_number_with_zeros($invoice->id) ?? '' }}
                            </div>
                            @if($invoice->payment_link !== null)
                            <div title="Copy Payment Link to Clipboard">
                                    <svg class="copyToClipboardSVG" style="cursor: pointer"
                                        onclick="copy(`{{ $invoice->payment_link }}`)" 
                                        width="25"
                                        height="25"
                                        viewBox="0 0 20 20" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_3096_64871)">
                                            <path
                                                d="M4.1665 12.5013C3.38993 12.5013 3.00165 12.5013 2.69536 12.3744C2.28698 12.2053 1.96253 11.8808 1.79337 11.4724C1.6665 11.1662 1.6665 10.7779 1.6665 10.0013V4.33464C1.6665 3.40121 1.6665 2.9345 1.84816 2.57798C2.00795 2.26438 2.26292 2.00941 2.57652 1.84962C2.93304 1.66797 3.39975 1.66797 4.33317 1.66797H9.99984C10.7764 1.66797 11.1647 1.66797 11.471 1.79484C11.8794 1.96399 12.2038 2.28845 12.373 2.69683C12.4998 3.00311 12.4998 3.3914 12.4998 4.16797M10.1665 18.3346H15.6665C16.5999 18.3346 17.0666 18.3346 17.4232 18.153C17.7368 17.9932 17.9917 17.7382 18.1515 17.4246C18.3332 17.0681 18.3332 16.6014 18.3332 15.668V10.168C18.3332 9.23455 18.3332 8.76784 18.1515 8.41132C17.9917 8.09771 17.7368 7.84275 17.4232 7.68296C17.0666 7.5013 16.5999 7.5013 15.6665 7.5013H10.1665C9.23308 7.5013 8.76637 7.5013 8.40985 7.68296C8.09625 7.84275 7.84128 8.09771 7.68149 8.41132C7.49984 8.76784 7.49984 9.23455 7.49984 10.168V15.668C7.49984 16.6014 7.49984 17.0681 7.68149 17.4246C7.84128 17.7382 8.09625 17.9932 8.40985 18.153C8.76637 18.3346 9.23308 18.3346 10.1665 18.3346Z"
                                                stroke="#FF007A" stroke-width="1.66667"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"/>
                                        </g>
                                        <defs>
                                            <clipPath id="clip0_3096_64871">
                                            <rect width="20" height="20" fill="white"/>
                                            </clipPath>
                                        </defs>
                                    </svg>
                            </div>
                            @endif
                            </h2>
                        </div>
                        <div
                            class="w-100 mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center flex-md-row flex-col">
                            @if ($invoice->merchant_status != Invoice::MERCHANT_STATUS['rejected'])
                                <button wire:click="confirmReject" wire:confirm="Are you sure?"
                                    style="padding: 13px 14px; border-radius: 8px;
                                border: 1px solid#D0D5DD;
                                background: #FFF;
                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                    class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row">

                                    <div style="color:#344054;
                                    font-size: 14px;
                                    font-style: normal;
                                    font-weight: 600;
                                    line-height: 20px;"
                                        class="ms-1">
                                        Reject Invoice
                                    </div>
                                </button>
                            @endif
                            <div style="padding: 5px 14px; border-radius: 8px;
                                    border: 1px solid#D0D5DD;
                                    background: #FFF;
                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                class="col-12 ms-md-2 mt-md-0 mt-2 col-md-auto d-flex justify-content-center align-items-center flex-row">
                                <div
                                    style="color:#344054;
                                    font-size: 14px;
                                    font-style: normal;
                                    font-weight: 600;
                                    line-height: 20px;">
                                    @if ($invoiceViewFlag === true)
                                        View Original Invoice
                                    @else
                                        View Updated Invoice
                                    @endif
                                </div>
                                <div class="ms-2 mt-2">
                                    <label class="switch">
                                        <input wire:click="viewOriginalInvoice('{{ $invoiceViewFlag }}')"
                                            type="checkbox">
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                            </div>

                                @if($invoice->uuid!=null)
                                <a href="{{route('invoice.pdf.generate',array($invoice->uuid,'is_original'=>!$invoiceViewFlag,'is_merchant'=>1))}}" style="padding: 13px 14px; border-radius: 8px;
                                    border: 1px solid#D0D5DD;
                                    background: #FFF;
                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                   class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row ms-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                        <path d="M10 3.33334V13.3333M10 13.3333L6.66667 10M10 13.3333L13.3333 10"
                                              stroke="#344054" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round"/>
                                        <path d="M3.33334 16.6667H16.6667"
                                              stroke="#344054" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>

                                    <div style="color:#344054;
                                        font-size: 14px;
                                        font-style: normal;
                                        font-weight: 600;
                                        line-height: 20px;" class="ms-1">
                                        Download PDF
                                    </div>
                                </a>
                                @endif
                        </div>
                    </div>
                </div>
                <div style="margin-top: -3%" class="card-body border-0">
                    <div class="w-100 p-3 border rounded">

                        {{-- Invoice Header --}}

                        @php
                        $invoice_template_json = (object)$invoice_template_json;
                        @endphp

                        <div @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) style="background: {{ $invoice_template_json->accent_color }}"
                        @else
                        style="background: #FF007A" @endif
                            class="rounded p-3 d-flex justify-content-center flex-col flex-lg-row align-items-center w-100">
                            <div
                                class="col-lg-6 d-flex gap-3 justify-content-center justify-content-lg-start align-items-center flex-col flex-lg-row">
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
                                        {{ $invoice->merchant_company->company_name ?? '' }}
                                    </div>
                                    <div style="font-size: 14px;
                                    font-weight: 400;"
                                        class="text-white w-100 text-lg-start text-center">
                                        {{ $invoice->merchant_company->addressSingle->short_address }}
                                        , {{ $invoice->merchant_company->addressSingle->city ?? '' }},
                                        {{ $invoice->merchant_company->addressSingle->state ?? '' }}
                                        ,<br>{{ $invoice->merchant_company->addressSingle->zip ?? '' }}
                                        , {{ $invoice->merchant_company->addressSingle->country ?? '' }}
                                    </div>
                                </div>
                            </div>
                            <div
                                class="col-lg-6 mt-2 mt-lg-0 d-flex justify-content-center justify-content-lg-end align-items-center flex-col">
                                <div
                                    class="w-100 d-flex justify-content-center justify-content-lg-end align-items-center">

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
                                            <div style="color: #000;
                                          font-size: 10px;
                                          font-weight: 600;"
                                                class="">
                                                Harvv
                                            </div>

                                        </div>
                                    @endif
                                </div>
                                <div
                                    class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                                    <div style="background: #fff;"
                                        class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                        <div style="font-size: 10px;
                                          font-weight: 600;
                                          @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) color: {{ $invoice_template_json->accent_color }};
                            @else
                               color:#FF007A; @endif"
                                            class="w-100">
                                            Invoice ID: #{{ pad_number_with_zeros($invoice->id) ?? '' }}
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                                    <div style="background: #fff;"
                                        class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                        <div
                                            style="font-size: 10px;
                                          font-weight: 600;
                                          @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) color: {{ $invoice_template_json->accent_color }};
                            @else
                               color:#FF007A; @endif">
                                            #{{ pad_number_with_zeros($invoice->id) ?? '' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if ($invoiceViewFlag === true)
                            @include('livewire.merchant.invoices.includes.new_invoice_details')
                        @else
                            @include('livewire.merchant.invoices.includes.original_invoice_details')
                        @endif

                        {{-- Invoice Footer --}}

                        <div
                            class="pt-3 pb-1 mt-2 col-12 d-flex justify-content-start align-items-start flex-md-row flex-col">
                            <div class="col-12 col-md-4">
                                <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                                    @if(!$invoice->customer->is_dummy)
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
                                        {{ $invoice->customer_company->addressSingle->short_address }}
                                        , {{ $invoice->customer_company->addressSingle->city ?? '' }},
                                        {{ $invoice->customer_company->addressSingle->state ?? '' }}
                                        ,<br>{{ $invoice->customer_company->addressSingle->zip ?? '' }}
                                        , {{ $invoice->customer_company->addressSingle->country ?? '' }}
                                    </div>
                                    @else
                                        <div style="font-size: 18px;
                                    font-weight: 600;
                                    color:#19213D"
                                             class="w-100 text-start">
                                            {{ $invoice->customer->email ?? '' }}
                                        </div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-12 col-md-4 mt-3 mt-md-0">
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

@push('js')

<script>
            const copy = (apiKey) => {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(apiKey)
                    .then(() => {
                        alert('Copied successfully!');
                    })
                    .catch(err => {
                        alert('Error: ' + err);
                    });
            } else {
                // Fallback for browsers that do not support the Clipboard API
                const textArea = document.createElement('textarea');
                textArea.value = apiKey;
                // Avoid scrolling to bottom
                textArea.style.position = 'fixed';
                textArea.style.top = '0';
                textArea.style.left = '0';
                textArea.style.width = '2em';
                textArea.style.height = '2em';
                textArea.style.padding = '0';
                textArea.style.border = 'none';
                textArea.style.outline = 'none';
                textArea.style.boxShadow = 'none';
                textArea.style.background = 'transparent';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();

                try {
                    const successful = document.execCommand('copy');
                    const msg = successful ? 'Copied successfully!' : 'Copy failed';
                    alert(msg);
                } catch (err) {
                    alert('Error: ' + err);
                }

                document.body.removeChild(textArea);
            }
        };
</script>

@endpush