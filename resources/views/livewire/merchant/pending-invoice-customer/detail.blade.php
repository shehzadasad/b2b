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

    public $oatfi_invoice;

    public $oatfi_invoice_loan;
    public $oatfi_invoice_terms;
    public $oatfi_invoice_detail;

    public $invoice_template_json;

    public $company;

    public $from_address;
    public $to_address;
    public $transaction;
    public $duration_json;
    public $invoice_json;

    public function mount($id = null)
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        try {
            if ($id) {
                $invoice_id = decrypt($id);
                $this->invoice = \App\Models\PendingInvoice::findorfail($invoice_id);
                $this->invoice_json = json_decode($this->invoice->json_data);
                $this->duration_json = $this->invoice_json->durations;
                if($this->invoice->invoice_template_json){
                    $this->invoice_template_json = json_decode($this->invoice->invoice_template_json);
                }
            }
        } catch (\Exception $exception) {
            return redirect()->back();
        }
    }

    public function rejectInvoice($id)
    {
        try {
            $id = decrypt($id);
            $pendingInvoice = \App\Models\PendingInvoice::find($id);
            if ($pendingInvoice) {
                $pendingInvoice->status = 'rejected';
                $pendingInvoice->save();
                $this->invoice = \App\Models\PendingInvoice::find($id);
                $this->dispatch('alert_pop', 'success', 'Invoice Rejected successfully');
            } else {
                $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
            }
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
        }
    }

    public function acceptInvoice($id)
    {
        try {



            $result = companyOnboarding($this->company->id);
            if (!$result){
                notify()->error('Please complete your onboarding to continue','Onboarding');
                return redirect(route('merchant.onboarding'));
            }

            $id = decrypt($id);
            $pendingInvoice = \App\Models\PendingInvoice::find($id);
            if ($pendingInvoice) {
                $json = json_decode($pendingInvoice->json_data);

                $new = new Invoice();
                $new->direct_payment_fee_by = $json->direct_payment_fee_by??'merchant';
                $new->merchant_user_id = $this->user->id;
                $new->customer_user_id = $pendingInvoice->customer_user_id;

                $new->merchant_company_id = $this->company->id;
                $new->customer_company_id = $pendingInvoice->customer_company_id;

                $new->description = $json->description;
                $new->due_date = $json->due_date;
                $new->type = $json->type;
                //                    $new->discount_amount = (float)$this->discount_amount;
                //                    $new->tax_amount = (float)$this->tax_amount;
                $new->offered_package_json_data = json_encode($json->durations);
                $new->created_by = 'customer';
                $new->pending_invoice_id = $pendingInvoice->id;
                $new->po_number = $pendingInvoice->po_number;
                $new->lead_time = $pendingInvoice->lead_time;
                $new->lead_time_unit = $pendingInvoice->lead_time_unit;
                if($this->invoice->invoice_template_json){
                    $new->invoice_template_json = $this->invoice->invoice_template_json;
                }
                $new->save();

                $total = 0;
                $total_with_out_tax = 0;
                $total_tax = 0;
                if (sizeof($json->items) > 0) {
                    foreach ($json->items as $item) {
                        $invoice_item = new InvoiceItem();
                        $invoice_item->merchant_user_id = $this->user->id;
                        $invoice_item->customer_user_id = $pendingInvoice->customer_user_id;

                        $invoice_item->merchant_company_id = $this->company->id;
                        $invoice_item->customer_company_id = $pendingInvoice->customer_company_id;

                        $invoice_item->invoice_id = $new->id;
                        $invoice_item->name = $item->name;
                        $invoice_item->price = $item->price;
                        $invoice_item->qty = $item->qty;
                        $invoice_item->is_taxable = $item->include_tax ?? 0;
                        $invoice_item->description = $item->description;
                        $invoice_item->save();
                        $ptotal = $item->price * $item->qty;

                        $total_with_out_tax = $total_with_out_tax + $ptotal;

                        if ($invoice_item->is_taxable) {
                            if (isset($json->tax)) {
                                if ($json->tax->type == '$') {
                                    $total_tax = $total_tax + ($json->tax->value * $item->qty);
                                } else {
                                    $total_tax = $total_tax + ($ptotal * $json->tax->value) / 100;
                                }
                            }
                        }
                    }
                }

                $total_discount = 0;
                if (isset($json->discount)) {
                    if ($json->discount->type == '$') {
                        $total_with_out_tax = $total_with_out_tax - $json->discount->value;
                        $total_discount = $json->discount->value;
                    } else {
                        $total_discount = ($total_with_out_tax * $json->discount->value) / 100;
                        $total_with_out_tax = $total_with_out_tax - ($total_with_out_tax * $json->discount->value) / 100;
                    }
                }

                $total = $total_with_out_tax + $total_tax;

                $new->total_amount = round($total, 2);

                if (isset($json->merchant_to_pay_finance_fee_duration) && $json->merchant_to_pay_finance_fee_duration > 0) {
                    $new->merchant_to_pay_finance_fee_duration = $json->merchant_to_pay_finance_fee_duration;
                }

                $new->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                $new->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];

                $new->save();

                /*
                 * save data in fee configuration
                 * */

                if ($total_tax > 0) {
                    $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newfeeConfig->invoice_id = $new->id;
                    $newfeeConfig->title = 'Product Tax';
                    $newfeeConfig->amount = $total_tax;
                    $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];
                    $newfeeConfig->applied_as = $json->tax->type ?? '';
                    $newfeeConfig->value = $json->tax->value ?? 0;
                    $newfeeConfig->save();
                }
                if ($total_discount > 0) {
                    $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newfeeConfig->invoice_id = $new->id;
                    $newfeeConfig->title = 'Discount';
                    $newfeeConfig->amount = $total_discount;

                    $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount'];
                    $newfeeConfig->applied_as = $json->discount->type ?? '';
                    $newfeeConfig->value = $json->discount->value;
                    $newfeeConfig->save();
                }

                $pendingInvoice->status = 'accepted';
                $pendingInvoice->save();

                $merchantCustomer = \App\Models\MerchantCustomer::where(['company_id' => $this->company->id, 'customer_company_id' => $pendingInvoice->customer_company_id])->first();
                if (!$merchantCustomer) {
                    $merchantCustomer = new \App\Models\MerchantCustomer();
                    $merchantCustomer->merchant_user_id = $this->user->id;
                    $merchantCustomer->customer_user_id = $pendingInvoice->customer_user_id;
                    $merchantCustomer->company_id = $this->company->id;
                    $merchantCustomer->customer_company_id = $pendingInvoice->customer_company_id;
                    $merchantCustomer->save();
                }
                notify()->success('Invoice accepted successfully. You can view it in the invoices section.');
                return redirect()->route('merchant.customers.pending.invoices');
            } else {
                $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
            }
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
        }
    }
}; ?>

<div>
    {!! generateBreadcrumb(
    [
    ['name' => 'Invoices', 'url' => 'merchant.customers.pending.invoices'],
    ['name' => 'Pending Invoices (Seller)', 'url' => 'merchant.customers.pending.invoices'],
    ['name' => 'Invoice Detail', 'url' => '#'],
    ],
    3,
    ) !!}
    <div class="col-12 d-flex justify-content-center align-items-center">
        <div class="col-md-9 col-lg-8 col-12 d-flex justify-content-center align-items-center">
            @include('layouts.includes.loader')
            <div class="card border-0 shadow">
                <div class="card-header border-0">
                    <div
                        class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                        <div class="w-100 text-md-start text-center">
                            <h2 style="font-size: 30px;
                                font-style: normal;
                                font-weight: 600;
                                color:#101828">
                                Invoice# {{ pad_number_with_zeros($invoice->id) ?? '' }}
                            </h2>
                        </div>
                        <div
                            class="d-flex w-100 justify-content-md-end justify-content-center align-items-center flex-md-row flex-col mt-3 mt-md-0">
                            <a href="{{ route('merchant.customers.pending.invoices') }}" style="padding: 13px 14px; border-radius: 8px;
                                                    border: 1px solid#D0D5DD;
                                                    background: #FFF;
                                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                    fill="none">
                                    <path d="M16.6667 10H3.33334M3.33334 10L8.33334 15M3.33334 10L8.33334 5"
                                        stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                <div style="color:#344054;
                                            font-size: 14px;
                                            font-style: normal;
                                            font-weight: 600;
                                            line-height: 20px;" class="ms-1">
                                    Back
                                </div>
                            </a>
                            @if ($invoice->status == 'pending')
                            <a href="{{ route('merchant.customers.pending.invoices.edit', encrypt($invoice->id)) }}"
                                style="padding: 13px 14px; border-radius: 8px;
                                        border: 1px solid#D0D5DD;
                                        background: #FFF;
                                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                class="ms-md-2 mt-2 mt-md-0 col-12 col-md-auto d-flex justify-content-center align-items-center flex-row">
                                <svg width="21" height="20" viewBox="0 0 21 20" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path
                                        d="M9.66602 3.33344H6.16602C4.76588 3.33344 4.06582 3.33344 3.53104 3.60593C3.06063 3.84561 2.67818 4.22806 2.4385 4.69847C2.16602 5.23324 2.16602 5.93331 2.16602 7.33344V14.3334C2.16602 15.7336 2.16602 16.4336 2.4385 16.9684C2.67818 17.4388 3.06063 17.8213 3.53104 18.061C4.06582 18.3334 4.76588 18.3334 6.16602 18.3334H13.166C14.5661 18.3334 15.2662 18.3334 15.801 18.061C16.2714 17.8213 16.6538 17.4388 16.8935 16.9684C17.166 16.4336 17.166 15.7336 17.166 14.3334V10.8334M7.16599 13.3334H8.56145C8.9691 13.3334 9.17292 13.3334 9.36474 13.2874C9.5348 13.2466 9.69737 13.1792 9.84649 13.0878C10.0147 12.9848 10.1588 12.8406 10.4471 12.5524L18.416 4.58344C19.1064 3.89309 19.1064 2.7738 18.416 2.08344C17.7257 1.39309 16.6064 1.39308 15.916 2.08344L7.94704 10.0524C7.65879 10.3406 7.51466 10.4848 7.41159 10.653C7.32021 10.8021 7.25287 10.9647 7.21204 11.1347C7.16599 11.3265 7.16599 11.5304 7.16599 11.938V13.3334Z"
                                        stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                <div style="color:#344054;
                                            font-size: 14px;
                                            font-style: normal;
                                            font-weight: 600;
                                            line-height: 20px;" class="ms-1">
                                    Edit Invoice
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

                        <div @if (isset($invoice_template_json->accent_color) &&
                            !empty($invoice_template_json->accent_color) &&
                            !property_exists($invoice_template_json,'is_white_label')) style="background: {{
                            $invoice_template_json->accent_color }}"
                            @else
                            style="background: #FF007A" @endif
                            class="rounded p-3 d-flex justify-content-center flex-col flex-lg-row align-items-center
                            w-100">
                            <div
                                class="col-lg-6 gap-3 d-flex justify-content-center justify-content-lg-start align-items-center flex-col flex-lg-row">
                                <div style="width: 200pt; height:80pt"
                                    class="cwl-wrapper d-flex flex-col justify-content-center align-items-center gap-2">

                                    @if (isset($invoice_template_json->logo_url) &&
                                    !empty($invoice_template_json->logo_url) &&
                                    !property_exists($invoice_template_json,'is_white_label'))
                                    <img src="{{ $invoice_template_json->logo_url }}" alt="" style="height: 40px;">
                                    <div class="d-flex flex-row align-items-center justify-content-center gap-2">
                                        <div class="cwl-powered-by">
                                            Powered By
                                        </div>
                                        <img src="{{ url('/assets/img/brand/qp.png') }}"
                                            style="height: 20px; width:60px" alt="">
                                    </div>
                                    @elseif (isset($invoice_template_json->logo_url) &&
                                    !empty($invoice_template_json->logo_url) &&
                                    property_exists($invoice_template_json,'is_white_label'))
                                    <img src="{{ $invoice_template_json->logo_url }}" style="height: 30pt" alt="">

                                    @else
                                    <img src="{{ url('/assets/img/brand/qp.png') }}" style="height: 30pt" alt="">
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
                                        {{ $invoice->customer_company->company_name ?? '' }}
                                    </div>
                                    <div style="font-size: 14px;
                                    font-weight: 400;" class="text-white w-100 text-lg-start text-center">
                                        {{ $invoice->customer_company->addressSingle->short_address }}
                                        , {{ $invoice->customer_company->addressSingle->city ?? '' }},
                                        {{ $invoice->customer_company->addressSingle->state ?? '' }}
                                        ,<br>{{ $invoice->customer_company->addressSingle->zip ?? '' }}
                                        , {{ $invoice->customer_company->addressSingle->country ?? '' }}
                                    </div>
                                </div>
                            </div>
                            <div
                                class="col-lg-6 mt-2 mt-lg-0 d-flex justify-content-center justify-content-lg-end align-items-center flex-col">
                                <div
                                    class="w-100 d-flex justify-content-center justify-content-lg-end align-items-center">
                                    @if (isset($invoice_template_json->logo_url) &&
                                    !empty($invoice_template_json->logo_url) &&
                                    !property_exists($invoice_template_json,'is_white_label') )
                                    <img src="{{ $invoice_template_json->logo_url }}" alt=""
                                        class="invoice-custom-logo">
                                    @else
                                    <div style="background: #fff; width:min-content"
                                        class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                        <svg width="15" height="16" viewBox="0 0 15 16" fill="none"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path
                                                d="M6.99167 15.428C7.562 15.4615 8.11956 15.4307 8.65756 15.3421C9.52083 15.2001 9.85768 14.1357 9.23906 13.5172C8.99121 13.2693 8.6396 13.1616 8.29397 13.2178C8.01658 13.2629 7.73162 13.2869 7.44186 13.2869C6.16391 13.2869 4.99292 12.8331 4.07896 12.0785C3.81555 11.8626 3.57368 11.6195 3.35657 11.3561C2.60584 10.4434 2.15445 9.27492 2.15445 7.99986C2.15445 7.52056 2.2187 7.05643 2.33684 6.61545C2.58229 5.71193 3.05923 4.90459 3.7034 4.26206C4.34596 3.61954 5.15456 3.14105 6.05855 2.89681C6.49956 2.77708 6.96333 2.71283 7.44186 2.71283C8.71822 2.71283 9.88801 3.16539 10.8008 3.91846C10.802 3.91846 10.8032 3.91965 10.8048 3.92085C11.0658 4.13556 11.3049 4.3758 11.5208 4.6368C11.522 4.638 11.5232 4.6392 11.5232 4.64079C12.2763 5.55349 12.7277 6.7232 12.7277 7.99946C12.7277 8.28959 12.7045 8.57453 12.6594 8.85229C12.6036 9.1979 12.7113 9.54909 12.9588 9.79652C13.5774 10.4151 14.6422 10.0791 14.7843 9.21586C14.8494 8.81997 14.8833 8.4137 14.8833 7.99986C14.8833 3.89052 11.5515 0.558594 7.44147 0.558594H7.44027C6.3487 0.558594 5.31141 0.793653 4.37829 1.21668C3.55413 1.58942 2.81138 2.10743 2.17999 2.73877C1.549 3.36972 1.03095 4.11281 0.658181 4.93691C0.177652 5.99887 -0.0606169 7.19371 0.0132186 8.45002C0.233129 12.1834 3.25759 15.2077 6.99167 15.428Z"
                                                fill="url(#paint0_linear_2960_13527)" />
                                            <path
                                                d="M13.0222 11.7206C12.9891 11.7206 12.9568 11.7218 12.9244 11.7238C12.8003 11.7318 12.6778 11.6911 12.59 11.6033L12.5824 11.5957C11.6365 10.6499 11.156 9.35684 11.1624 8.01952C11.1624 7.95607 11.1616 7.89222 11.1584 7.82836C11.0714 5.90838 9.48928 4.34678 7.56797 4.28333C5.41437 4.21229 3.65309 5.97304 3.72373 8.12608C3.78679 10.0473 5.34811 11.6296 7.26863 11.717C7.33329 11.7198 7.39715 11.7214 7.461 11.721C8.79842 11.7142 10.0915 12.1955 11.037 13.1409L11.0442 13.1481C11.1324 13.2363 11.1735 13.3592 11.1656 13.4841C11.1636 13.5169 11.1624 13.5496 11.1624 13.5827C11.1624 14.6095 11.9953 15.4428 13.0222 15.4428C14.0491 15.4428 14.8837 14.6099 14.8837 13.5827C14.8837 12.5555 14.0507 11.7214 13.0222 11.7214V11.7206ZM7.44185 9.74555C6.478 9.74555 5.69694 8.96455 5.69694 8.00077C5.69694 7.03699 6.478 6.25598 7.44185 6.25598C8.4057 6.25598 9.18676 7.03699 9.18676 8.00077C9.18676 8.96455 8.4057 9.74555 7.44185 9.74555Z"
                                                fill="url(#paint1_linear_2960_13527)" />
                                            <defs>
                                                <linearGradient id="paint0_linear_2960_13527" x1="9.85728" y1="17.1452"
                                                    x2="5.89347" y2="2.13322" gradientUnits="userSpaceOnUse">
                                                    <stop stop-color="#EC008C" />
                                                    <stop offset="1" stop-color="#FC6767" />
                                                </linearGradient>
                                                <linearGradient id="paint1_linear_2960_13527" x1="10.8782" y1="16.8763"
                                                    x2="6.91438" y2="1.86395" gradientUnits="userSpaceOnUse">
                                                    <stop stop-color="#EC008C" />
                                                    <stop offset="1" stop-color="#FC6767" />
                                                </linearGradient>
                                            </defs>
                                        </svg>
                                        <div style="color: #000;
                                          font-size: 10px;
                                          font-weight: 600;" class="ms-1">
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
                               color:#FF007A; @endif" class="w-100">
                                            Invoice ID: #{{ pad_number_with_zeros($invoice->id) ?? '' }}
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                                    <div style="background: #fff;"
                                        class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                        <div style="font-size: 10px;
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
                                        {{ $invoice->customer_company->company_name ?? '' }}<br>
                                        {{ $invoice->customer_company->addressSingle->short_address }}
                                        , {{ $invoice->customer_company->addressSingle->city ?? '' }},
                                        {{ $invoice->customer_company->addressSingle->state ?? '' }}
                                        ,<br>{{ $invoice->customer_company->addressSingle->zip ?? '' }}
                                        , {{ $invoice->customer_company->addressSingle->country ?? '' }}
                                    </div>

                                </div>
                            </div>

                            <div
                                class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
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


                                </div>
                            </div>

                            <div
                                class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
                                <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                                    <div style="font-size: 18px;
                                    font-weight: 600;
                                    color:#19213D" class="w-100 text-start">
                                        Terms to be offered:
                                    </div>
                                    <div class="w-100 d-flex mt-2 justify-content-start align-items-center flex-row">

                                        @if (@$duration_json->is_check_30_days)
                                        <div
                                            class="rounded-full p-2 {{ $this->oatfi_invoice_detail && isset($this->oatfi_invoice_detail->duration_days) && $this->oatfi_invoice_detail->duration_days == 30 ? 'selected-duration' : 'selected-duration' }}">
                                            30
                                        </div>
                                        @endif
                                        @if (@$duration_json->is_check_60_days)
                                        <div style=""
                                            class="rounded-full p-2 {{ $this->oatfi_invoice_detail && isset($this->oatfi_invoice_detail->duration_days) && $this->oatfi_invoice_detail->duration_days == 60 ? 'selected-duration' : 'selected-duration' }}">
                                            60
                                        </div>
                                        @endif
                                        @if (@$duration_json->is_check_90_days)
                                        <div style=""
                                            class="rounded-full p-2 {{ $this->oatfi_invoice_detail && isset($this->oatfi_invoice_detail->duration_days) && $this->oatfi_invoice_detail->duration_days == 90 ? 'selected-duration' : 'selected-duration' }}">
                                            90
                                        </div>
                                        @endif
                                    </div>
                                    <div class="mt-2 w-100">
                                        <div style="font-size: 12px;
                                                font-weight: 600;
                                                color:#344054" class="w-100 mt-1 text-start">
                                            Fee to be paid:
                                            <span style="font-weight: 500"
                                                class="selected-duration rounded-full px-3 py-1 ms-1">
                                                @if (isset($invoice_json->merchant_to_pay_finance_fee_duration) &&
                                                $invoice_json->merchant_to_pay_finance_fee_duration > 0)
                                                {{ $invoice_json->merchant_to_pay_finance_fee_duration }} Days
                                                @else
                                                None
                                                @endif
                                            </span>
                                        </div>
                                        <div style="font-size: 12px;
                                                font-weight: 600;
                                                color:#344054" class="w-100 text-start mt-3">
                                            <p class="my-2" style="font-size: 12px;
                                                font-weight: 600;
                                                color:#344054">
                                                Direct payment fee will be paid by :
                                            </p>

                                            <span style="font-weight: 500;"
                                                class="selected-duration rounded-full px-3 py-1 my-3 mt-3 ms-1">
                                                @if (isset($invoice_json->direct_payment_fee_by) &&
                                                $invoice_json->direct_payment_fee_by == 'merchant')
                                                Merchant
                                                @else
                                                Customer
                                                @endif
                                            </span>
                                        </div>

                                    </div>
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
                                      padding: 2px 8px 2px 6px;" class="ms-2 rounded-pill text-capitalize">
                                    {{ statusText(@$invoice->status) }}
                                </div>
                            </div>
                        </div>

                        {{-- Accept Invoice Section --}}

                        @if ($invoice->status == 'pending')
                        <div style="border-radius: 12px;
                                    padding: 24px;
                                    border: 1px solid #EAECF0;
                                    background: #FFF;
                                    box-shadow: 0px 2px 8px 0px rgba(25, 33, 61, 0.04), 0px 1px 3px 0px rgba(25, 33, 61, 0.05);"
                            class="w-100 mt-4">
                            <div class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
                                <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                    <div style="color:#000;
                                                    font-size: 16px;
                                                    font-weight: 600;
                                                    line-height: 24px;" class="w-100 text-md-start text-center">
                                        Please verify and accept/reject the invoice in order to move further
                                    </div>
                                </div>
                                <div
                                    class="w-100 d-flex mt-2 mt-md-0 justify-content-md-end justify-content-center flex-md-row flex-col align-items-center">
                                    <button wire:click="rejectInvoice('{{ encrypt($invoice->id) }}')" style="padding:10px 14px; border-radius: 8px;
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
                                    <button style="padding:10px 14px; border-radius: 8px;
                                                border: 1px solid #FF007A;
                                                background: #FF007A;
                                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                                color:#fff;
                                                font-size: 14px;
                                                font-weight: 600;"
                                        wire:click="acceptInvoice('{{ encrypt($invoice->id) }}')"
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
                        @endif

                        {{-- Invoice Table --}}

                        <div style="border-radius:12px;
                           border: 0.6px solid #EBEFF6;
                           background:  #FFF;
                           box-shadow: 0px 2px 8px 0px rgba(25, 33, 61, 0.04), 0px 1px 3px 0px rgba(25, 33, 61, 0.05);"
                            class="w-100 p-3 mt-4 table-responsive">
                            <table class="table border-0 table-borderless">
                                <thead>
                                    <tr class="border-bottom">
                                        <th class="text-center">
                                            <span style="border-radius: 2px;
                                            @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif" class="p-2">
                                                Item
                                            </span>
                                        </th>
                                        <th class="text-center">
                                            <span style="border-radius: 2px;
                                        @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif" class="p-2">
                                                Quantity
                                            </span>
                                        </th>
                                        <th class="text-center">
                                            <span style="border-radius: 2px;
                                    @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif" class="p-2">
                                                Taxable
                                            </span>
                                        </th>
                                        <th class="text-center">
                                            <span style="border-radius: 2px;
                                        @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
                                                                 color:#fff;
                                                                 @else
                                                                 background: #FEE4E2;
                                                                 color:#19213D; @endif" class="p-2">
                                                Price
                                            </span>
                                        </th>
                                        <th class="text-center">
                                            <span style="border-radius: 2px;
                                        @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) background: {{ $invoice_template_json->accent_color }};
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
                                    @php $subtotal=0; @endphp
                                    @foreach ($invoice_json->items as $item)
                                    <tr class="border-bottom">
                                        <td style="color:#19213D;
                                            font-size: 14px;
                                            font-weight: 600;" class="py-3 text-center">{{ $item->name }}</td>
                                        <td style="color:#5D6481;
                                            font-size: 14px;
                                            font-weight: 400;" class="py-3 text-center">{{ $item->qty }}</td>
                                        <td style="color:#5D6481;
                                            font-size: 14px;
                                            font-weight: 400;" class="py-3 text-center">{{ $item->include_tax ? 'Yes' :
                                            'No' }}
                                        </td>
                                        <td style="color:#5D6481;
                                            font-size: 14px;
                                            font-weight: 400;" class="py-3 text-center">{{ formatCurrency($item->price)
                                            }}</td>
                                        <td style="color:#19213D;
                                            font-size: 14px;
                                            font-weight: 600;" class="py-3 text-center">
                                            {{ formatCurrency($item->price * $item->qty) }}
                                        </td>
                                    </tr>
                                    @php
                                    $subtotal = $subtotal + $item->price * $item->qty;
                                    @endphp
                                    @endforeach

                                </tbody>
                            </table>
                        </div>

                        <div
                            class="col-12 pt-3 pb-1 mt-2 d-flex justify-content-center justify-content-md-between align-items-start flex-md-row flex-col">
                            <div style="border-radius: 12px;
                                border: 1px solid #D0D5DD;
                                background: #FFF;" class="col-12 py-3 px-4 col-md-6">
                                <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                    <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                        <div style="font-size: 16px;
                                            font-weight: 600;
                                            line-height: 24px;
                                            color:#19213D;
                                            border-bottom: 1px solid #EAECF0;" class="w-100 text-start pb-3">
                                            Invoice Description:
                                        </div>
                                        <div style="font-size: 12px;
                                            font-weight: 500;
                                            line-height: 18px;;
                                            color:#344054" class="w-100 pt-3 text-start">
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
                                    <div style="font-size: 10px;
                                            font-weight: 600;
                                            line-height:14px;
                                            color:#fff">
                                        Subtotal
                                    </div>
                                    <div style="font-size: 10px;
                                            font-weight: 400;
                                            line-height:14px;
                                            color:#fff">
                                        {{ formatCurrency($subtotal ?? 0) }}
                                    </div>
                                </div>

                                @if (isset($invoice_json->discount))
                                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                    class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                    <div style="font-size: 10px;
                                                font-weight: 600;
                                                line-height:14px;
                                                color:#fff">
                                        Discount (
                                        @if ($invoice_json->discount->type == '$')
                                        {{ $invoice_json->discount->type }}{{ $invoice_json->discount->value }}
                                        @else
                                        {{ $invoice_json->discount->value }}{{ $invoice_json->discount->type }}
                                        @endif
                                        )
                                    </div>
                                    <div style="font-size: 10px;
                                                font-weight: 400;
                                                line-height:14px;
                                                color:#fff">
                                        {{ formatCurrency($invoice_json->discount->amount ?? 0) }}
                                    </div>
                                </div>
                                @endif
                                @if (isset($invoice_json->tax))
                                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                    class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                    <div style="font-size: 10px;
                                                font-weight: 600;
                                                line-height:14px;
                                                color:#fff">
                                        TAX (
                                        @if ($invoice_json->tax->type == '$')
                                        {{ $invoice_json->tax->type }}{{ $invoice_json->tax->value }}
                                        @else
                                        {{ $invoice_json->tax->value }}{{ $invoice_json->tax->type }}
                                        @endif
                                        )
                                    </div>
                                    <div style="font-size: 10px;
                                                font-weight: 400;
                                                line-height:14px;
                                                color:#fff">
                                        {{ formatCurrency($invoice_json->tax->amount ?? 0) }}
                                    </div>
                                </div>
                                @endif

                                <div class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                    <div style="font-size: 10px;
                                                font-weight: 600;
                                                line-height:14px;
                                                color:#fff">
                                        Invoice Total
                                    </div>
                                    <div style="font-size: 18px;
                                                font-weight: 600;
                                                line-height:22px;
                                                color:#fff">
                                        {{ formatCurrency($invoice_json->total) }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Invoice Footer --}}

                        <div
                            class="pt-3 pb-1 mt-2 col-12 d-flex justify-content-start align-items-start flex-md-row flex-col">
                            <div class="col-12 col-md-4">
                                <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                                    <div style="font-size: 18px;
                                    font-weight: 600;
                                    color:#19213D" class="w-100 text-start">
                                        {{ $invoice->customer_company->company_name ?? '' }}
                                    </div>
                                    <div style="font-size: 12px;
                                    font-weight: 400;
                                    color:#5D6481" class="w-100 mt-2 text-start">
                                        {{ $invoice->customer_company->addressSingle->short_address }}
                                        , {{ $invoice->customer_company->addressSingle->city ?? '' }},
                                        {{ $invoice->customer_company->addressSingle->state ?? '' }}
                                        ,<br>{{ $invoice->customer_company->addressSingle->zip ?? '' }}
                                        , {{ $invoice->customer_company->addressSingle->country ?? '' }}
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
                                <div class="w-100 d-flex justify-content-end align-items-center flex-col">
                                    @if (isset($invoice_template_json->logo_url) &&
                                    !empty($invoice_template_json->logo_url) &&
                                    !property_exists($invoice_template_json,'is_white_label'))
                                    <img src="{{ $invoice_template_json->logo_url }}" style="height: 40px" alt=""
                                        class="invoice-custom-logo">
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