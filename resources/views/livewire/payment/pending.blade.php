<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Traits\RainForest;
use App\Services\OdooService;

new #[Layout('layouts.payment')] class extends Component {
    use RainForest;

    public $selected_payment_method = null;
    public $uuid = null;
    public $invoice = null;
    public $session_id = null;
    public $payin_conf_id = null;
    public $payment_details = [];
    public $rainforest_fee = 0;
    public $rainforest_fee_pay_by = null;
    public $run_odo_paymment = false;


    public function mount($uuid)
    {
//        $invoice = \App\Models\Invoice::where('uuid', $uuid)->first();
        $this->invoice = \App\Models\PendingInvoice::where('uuid', $uuid)->first();
        if (!$this->invoice) {
            abort(404);
        }else{
            if ($this->invoice->invoice_id >0) {
                $mainInvoicee = \App\Models\Invoice::find($this->invoice->invoice_id);
                if ($mainInvoicee) {
                    return redirect()->route('invoice.payment.index',array('uuid'=>$mainInvoicee->uuid));
                }else{
                    abort(404);
                }


            }
        }
        // $this->payment_details =  getInvoicePaymentDetail($this->invoice->id);
    }

    public function rejectInvoice()
    {
        $this->invoice->status = 'rejected';
        $this->invoice->save();
        $this->dispatch('alert_pop', 'success', 'Invoice rejected successfully');

    }


    public function acceptInvoiceFn()
    {
        $customerEmail = $this->invoice->customer_email;
        $checkIfExist = \App\Models\User::where('email', $customerEmail)->first();

        if ($checkIfExist) {
            $user = $checkIfExist;

            $business  = $user->company();
            if (!$business){
                $this->dispatch('alert_pop', 'error', "You dont have any business information. Please create/update a business first");
                return;
            } else {
                $this->invoice->customer_user_id = $user->id;
                $this->invoice->customer_company_id = $business->id;
                $this->invoice->save();
                \Illuminate\Support\Facades\DB::commit();
                $uuid = $this->insertInvoiceTableData($user, $business);
                \Illuminate\Support\Facades\DB::commit();
                notify()->success('Invoice accepted successfully.Now you can pay it.');
                return redirect()->route('invoice.payment.index', array('uuid' => $uuid));
            }
        } else {
            \Illuminate\Support\Facades\DB::beginTransaction();
            try {
                $explodeEmail = explode('@', $customerEmail);
                $name = $explodeEmail[0];
                $user = new \App\Models\User();
                $user->first_name = $name;
                $user->last_name = $name;
                $user->login_type = 'customer';
                $user->email = $customerEmail;
                $user->password = bcrypt('12345678');
                $user->is_dummy = 1;
                $user->save();

                $business = new \App\Models\Company();
                $business->company_name = 'Dummy Business';
                $business->start_month = 1;
                $business->start_year = date('Y');
                $business->tax_id = '123456789';
                $business->industry_type = 'Dummy Industry';
                $business->annual_revenue = formatCurrency(200, true);
                $business->avg_monthly_spend = formatCurrency(2400, true);
                $business->save();

                $newCompanyUser = new \App\Models\CompanyUser();
                $newCompanyUser->user_id = $user->id;
                $newCompanyUser->company_id = $business->id;
                $newCompanyUser->type = 'owner';
                $newCompanyUser->save();

                $address = new \App\Models\UserAddress();
                $address->address = 'dummy address';
                $address->short_address = 'dummy address';
                $address->city = 'dummy city';
                $address->state = 'dummy state';
                $address->zip = '123456';
                $address->country = 'US';
                $address->user_id = $user->id;
                $address->company_id = $business->id;
                $address->save();

                /*
                * Pending invoice update customer info
                */

                $this->invoice->customer_user_id = $user->id;
                $this->invoice->customer_company_id = $business->id;
                $this->invoice->save();
                \Illuminate\Support\Facades\DB::commit();
                $uuid = $this->insertInvoiceTableData($user, $business);




                \Illuminate\Support\Facades\DB::commit();
                notify()->success('Invoice accepted successfully.Now you can pay it.');
                return redirect()->route('invoice.payment.index',array('uuid'=>$uuid));



            } catch (\Exception $exception) {
                \Illuminate\Support\Facades\DB::rollBack();
                $this->dispatch('alert_pop', 'error', 'Something went wrong. Please try again later.');

            }
        }
    }

    protected function insertInvoiceTableData($user, $business)
    {
        /*
         * Create invoice for the user
         */

        $json = json_decode($this->invoice->json_data);

        $new = new \App\Models\Invoice();
        $new->direct_payment_fee_by = $json->direct_payment_fee_by??'merchant';
        $new->merchant_user_id = $this->invoice->merchant_user_id;
        $new->customer_user_id = $user->id;

        $new->merchant_company_id = $this->invoice->merchant_company_id;
        $new->customer_company_id = $business->id;

        $new->odoo_invoice_id = $this->invoice->odoo_invoice_id;
        $new->odoo_journal_id = $this->invoice->odoo_journal_id;
        $new->quickbook_invoice_id = $this->invoice->quickbook_invoice_id;

        $new->description = $json->description;
        $new->due_date = $json->due_date;
        $new->type = $json->type??$this->invoice->type;
        $new->offered_package_json_data = json_encode($json->durations);
        $new->created_by = 'merchant';
        $new->pending_invoice_id = $this->invoice->id;
        $new->po_number = $this->invoice->po_number;
        $new->lead_time = $this->invoice->lead_time;
        $new->lead_time_unit = $this->invoice->lead_time_unit;
        if($this->invoice->invoice_template_json){
            $new->invoice_template_json = $this->invoice->invoice_template_json;
        }
        $new->save();

        $total = 0;
        $total_with_out_tax = 0;
        $total_tax = 0;
        if (sizeof($json->items) > 0) {
            foreach ($json->items as $item) {
                $invoice_item = new \App\Models\InvoiceItem();
                $invoice_item->merchant_user_id = $this->invoice->merchant_user_id;
                $invoice_item->customer_user_id = $this->invoice->customer_user_id;

                $invoice_item->merchant_company_id = $this->invoice->merchant_company_id;
                $invoice_item->customer_company_id = $this->invoice->customer_company_id;

                $invoice_item->invoice_id = $new->id;
                $invoice_item->name = $item->name;
                $invoice_item->price = $item->price;
                $invoice_item->qty = $item->qty;
                $invoice_item->is_taxable = $item->include_tax ?? 0;
                $invoice_item->description = $item->description;
                $invoice_item->save();
                $ptotal = $item->price * $item->qty;

                $total_with_out_tax = $total_with_out_tax + $ptotal;


                if ($this->invoice->invoice_destination =='harvv' || $this->invoice->invoice_origin == 'harvv'){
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
        }

        $total_discount = 0;


        if (($this->invoice->invoice_destination =='odoo' || $this->invoice->invoice_origin == 'odoo') || ($this->invoice->invoice_destination =='quick_book' || $this->invoice->invoice_origin == 'quick_book')) {
            $total_tax = $json->tax->amount??0;

            $total_discount = $json->discount->amount??0;

            $total_with_out_tax = $total_with_out_tax  - $total_discount;
        }
        else{
            if (isset($json->discount)) {
                if ($json->discount->type == '$') {
                    $total_with_out_tax = $total_with_out_tax - $json->discount->value;
                    $total_discount = $json->discount->value;
                } else {
                    $total_discount = ($total_with_out_tax * $json->discount->value) / 100;
                    $total_with_out_tax = $total_with_out_tax - ($total_with_out_tax * $json->discount->value) / 100;
                }
            }
        }

        $total = $total_with_out_tax + $total_tax;

        $new->total_amount = round($total, 2);

        if (isset($json->merchant_to_pay_finance_fee_duration) && $json->merchant_to_pay_finance_fee_duration > 0) {
            $new->merchant_to_pay_finance_fee_duration = $json->merchant_to_pay_finance_fee_duration;
        }

        $new->merchant_status = \App\Models\Invoice::MERCHANT_STATUS['open_viewed'];
        $new->customer_status = \App\Models\Invoice::CUSTOMER_STATUS['open_viewed'];

        $new->save();

        $new->payment_link = $this->invoice->payment_link;
        $new->invoice_origin = $this->invoice->invoice_origin;
        $new->invoice_destination = $this->invoice->invoice_destination;
        $new->save();

        /*
         * for saving invoice id in pendinginvoice
         * */
        $this->invoice->invoice_id = $new->id;
        $this->invoice->save();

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

        $this->invoice->status = 'accepted';
        $this->invoice->save();

        $merchantCustomer = \App\Models\MerchantCustomer::where(['company_id' => $this->invoice->merchant_company_id, 'customer_company_id' => $this->invoice->customer_company_id])->first();
        if (!$merchantCustomer) {
            $merchantCustomer = new \App\Models\MerchantCustomer();
            $merchantCustomer->merchant_user_id = $this->invoice->merchant_user_id;
            $merchantCustomer->customer_user_id = $this->invoice->customer_user_id;
            $merchantCustomer->company_id = $this->invoice->merchant_company_id;
            $merchantCustomer->customer_company_id = $this->invoice->customer_company_id;
            $merchantCustomer->save();
        }

        return $new->uuid;
    }


    public function with()
    {
        $merchant = $this->invoice->merchant;

        if ($this->invoice->invoice_template_json != null) {
            $invoice_template_json = json_decode($this->invoice->invoice_template_json);
            $invoice_template_json->table_header_bg_color = $invoice_template_json->accent_color;
        } else {
            $json = json_encode(
                [
                    'accent_color' => '#FF007A',
                    'logo_url' => url('/assets/img/brand/qp.png'),
                    'is_white_label' => false
                ]
            );

            $invoice_template_json = json_decode($json);
        }

        $invoiceJson = json_decode($this->invoice->json_data);

        return [
            'invoice' => $this->invoice,
            'selected_payment_method' => $this->invoice->type,
            'merchant' => $merchant,
            'invoice_template_json' => $invoice_template_json,
            'invoice_payment' => $this->payment_details,
            'invoice_json' => $invoiceJson


        ];

    }

}; ?>

<div class="col-12 invoice-watermark-wrapper">
    <div class="col-12 d-flex justify-content-center align-items-center invoice-with-watermark">
        <div class="col-lg-10 col-12 d-flex justify-content-center align-items-center">
            <div class="w-100 d-flex mt-4 justify-content-center flex-col align-items-center">
                @include('layouts.includes.loader')
                <div style="border-radius: 12px; border: 1px solid #EAECF0; background:#FFF;" class="w-100 p-3">

                    {{-- Invoice Header --}}
                    <div
                        style="background: {{$invoice_template_json->accent_color}}; border-radius: 12px; padding: 24px;"
                        class="rounded p-3 d-flex justify-content-center flex-col flex-lg-row align-items-center w-100">

                        <div
                            class="col-lg-6 d-flex gap-3 justify-content-center justify-content-lg-start align-items-center flex-col flex-lg-row">
                            <div style="width: 200pt; height:80pt"
                                 class="cwl-wrapper d-flex flex-col justify-content-center align-items-center gap-2">
                                <img src="{{$invoice_template_json->logo_url}}" style="height: 30pt" alt="">
                                @if(isset($invoice_template_json->is_white_label) && $invoice_template_json->is_white_label)
                                    <div class="d-flex flex-row align-items-center justify-content-center gap-2">
                                        <div class="cwl-powered-by">
                                            Powered By
                                        </div>
                                        <img src="{{ url('/assets/img/brand/qp.png') }}"
                                             style="height: 20px; width:60px"
                                             alt="">
                                    </div>
                                @endif
                            </div>
                            <div
                                class="w-100 d-flex justify-content-center justify-content-lg-start align-items-center flex-col">
                                <div style="font-size: 20px; font-weight: 700;"
                                     class="w-100 text-white text-lg-start text-center">
                                    INVOICE
                                </div>
                                <div style="font-size: 14px; font-weight: 400;"
                                     class="text-white w-100 text-lg-start text-center">
                                    {{ $merchant->first_name ?? '' }}
                                    {{ $merchant->last_name ?? '' }}<br>
                                    {{ $invoice->merchant_company->addressSingle->short_address ??''}},
                                    {{ $invoice->merchant_company->addressSingle->city??'' }}
                                    , {{ $invoice->merchant_company->addressSingle->state??'' }}
                                    ,<br>{{ $invoice->merchant_company->addressSingle->zip??'' }}
                                    , {{ $invoice->merchant_company->addressSingle->country??'' }}
                                </div>
                            </div>
                        </div>
                        <div
                            class="col-lg-6 mt-2 mt-lg-0 d-flex justify-content-center justify-content-lg-end align-items-center flex-col">
                            <div class="w-100 d-flex justify-content-center justify-content-lg-end align-items-center">
                                <div style="background: #fff; height: 40px;"
                                     class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                    <img src="{{ $invoice_template_json->logo_url }}" style="padding: 5px;" alt=""
                                         class="invoice-custom-logo">
                                </div>
                            </div>
                            <div
                                class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                                <div style="background: #fff;"
                                     class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                    <div style="font-size: 10px; font-weight: 600; color:#FF007A;" class="w-100">
                                        Invoice ID: {{pad_number_with_zeros($invoice->id)}}
                                    </div>
                                </div>
                            </div>
                            <div
                                class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                                <div style="background: #fff;"
                                     class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                    <div style="font-size: 10px; font-weight: 600; color:#FF007A;">
                                        #{{pad_number_with_zeros($invoice->id)}}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Bill Summary --}}

                    <div
                        class="col-12 mt-2 p-3 d-flex justify-content-md-between justify-content-start flex-col flex-lg-row align-items-start">
                        <div class="col-12 col-lg-4 d-flex justify-content-start align-items-start flex-col">
                            <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                                <div style="font-size: 18px; font-weight: 600; color:#19213D" class="w-100 text-start">
                                    Buyer Information:
                                </div>
                                <div style="font-size: 12px; font-weight: 600; color:#344054"
                                     class="w-100 mt-2 text-start">
                                    <a href="mailto:{{$invoice->customer_email}}">
                                        {{$invoice->customer_email}}
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div
                            class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
                            <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                                <div style="font-size: 18px; font-weight: 600; color:#19213D" class="w-100 text-start">
                                    Date:
                                </div>
                                <div style="font-size: 12px; font-weight: 600; color:#344054"
                                     class="w-100 mt-2 text-start">
                                    Creation Date : {{ UsDateFormat($invoice->created_at) }}
                                </div>
                                <div style="font-size: 12px; font-weight: 600; color:#344054"
                                     class="w-100 mt-2 text-start">
                                    Due Date : {{UsDateFormat($invoice_json->due_date)}}
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Invoice Status --}}

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col flex-md-row">
                        <div style="border: 1px solid #ABEFC6; background: #ECFDF3; padding: 2px 8px 2px 6px;"
                             class="d-flex rounded-pill justify-content-center justify-content-md-start align-items-center flex-row">
                            <div style="color: #344054; font-size: 12px; font-weight: 500;">
                                Invoice Status:
                            </div>
                            <div
                                style=" border: 1px solid #ABEFC6; background: #ECFDF3; color:#067647; font-size: 12px; font-weight: 500; padding: 2px 8px 2px 6px;"
                                class="ms-2 rounded-pill">
                                {{statusText($invoice->status)}}
                            </div>
                        </div>
                    </div>

                    {{-- Pay by card or bank--}}
                    @if($invoice->status!='rejected')
                    <div style="border-radius: 12px; padding: 24px; border: 1px solid #EAECF0; background: #FFF;" class="w-100 mt-4">
                        <div class="w-100 d-flex gap-3 justify-content-center align-items-center flex-col">
                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                <div style="color:#000; font-size: 16px; font-weight: 600; line-height: 24px;"
                                     class="w-100 text-md-start text-center">
                                    Please verify and accept the invoice to enable payment options:
                                </div>
                            </div>
                            <div class=" gap-3 d-flex justify-content-center flex-md-row flex-col align-items-center">
                                <button wire:click="rejectInvoice"
                                        class="w-100 invoice-reject-button d-flex gap-2 justify-content-center align-items-center flex-row"
                                        type="submit">
                                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M15 5L5 15M5 5L15 15" stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                              stroke-linejoin="round" />
                                    </svg>
                                    <div>
                                        Reject
                                    </div>
                                </button>
                                <button wire:click="acceptInvoiceFn"
                                        class="invoice-accept-button w-100 d-flex gap-2 justify-content-center align-items-center flex-row"
                                        type="submit">
                                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M16.6663 5L7.49967 14.1667L3.33301 10" stroke="white" stroke-width="1.66667"
                                              stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <div class="ms-1">
                                        Accept
                                    </div>
                                </button>
                            </div>
                        </div>
                    </div>
                    @else
                        <div style="" class="alert alert-danger mt-4">
                            <div class="w-100 d-flex gap-3 justify-content-center align-items-center flex-col">
                                <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                    <div style="font-size: 16px; font-weight: bolder; line-height: 24px;"
                                         class="w-100 text-md-start text-center text-danger">
                                       Note : This invoice has been rejected.
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                    {{-- Invoice Table --}}
                    <div
                        style="border-radius:12px; border: 0.6px solid #EBEFF6; background:  #FFF; box-shadow: 0px 2px 8px 0px rgba(25, 33, 61, 0.04), 0px 1px 3px 0px rgba(25, 33, 61, 0.05);"
                        class="w-100 p-3 mt-4 table-responsive">
                        <table class="table rounded table-borderless mb-0 pb-0">
                            <thead>
                            <tr class="border-bottom-normal">
                                <th>
                    <span style="border-radius: 2px;
                           @if(isset($invoice_template_json->table_header_bg_color) && !empty($invoice_template_json->table_header_bg_color))
                                       background: {{ $invoice_template_json->table_header_bg_color }};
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
                       @if(isset($invoice_template_json->table_header_bg_color) && !empty($invoice_template_json->table_header_bg_color))
                               background: {{ $invoice_template_json->table_header_bg_color }};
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
            @if(isset($invoice_template_json->table_header_bg_color) && !empty($invoice_template_json->table_header_bg_color))
               background: {{ $invoice_template_json->table_header_bg_color }};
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
                        @if(isset($invoice_template_json->table_header_bg_color) && !empty($invoice_template_json->table_header_bg_color))
                               background: {{ $invoice_template_json->table_header_bg_color }};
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
                       @if(isset($invoice_template_json->table_header_bg_color) && !empty($invoice_template_json->table_header_bg_color))
                               background: {{ $invoice_template_json->table_header_bg_color }};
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
                            @php $sub_total = 0; @endphp
                            @foreach($invoice_json->items as $item)
                                <tr class="border-bottom-normal">


                                    <td style="color:#19213D;
                                                                                           font-size: 14px;
                                                                                           font-weight: 600;
                                                                                           width: 400pt" class="py-4">
                                        {{$item->name}}</td>
                                    <td style="color:#5D6481;
                                                                                           font-size: 14px;
                                                                                           font-weight: 400;"
                                        class="py-4">
                                        {{$item->qty}}
                                    </td>
                                    <td style="color:#5D6481;
                                                                                   font-size: 14px;
                                                                                   font-weight: 400;" class="py-4">
                                        {{ $item->include_tax ? 'Yes' : 'No'}}
                                    </td>
                                    <td style="color:#5D6481;
                                                                                           font-size: 14px;
                                                                                           font-weight: 400;"
                                        class="py-4">
                                        {{formatCurrency($item->price)}}
                                    </td>
                                    <td style="color:#19213D;
                                                                                           font-size: 14px;
                                                                                           font-weight: 600;"
                                        class="py-4">
                                        {{formatCurrency($item->price * $item->qty)}}
                                    </td>
                                </tr>
                                @php
                                    $sub_total = $sub_total + ($item->price * $item->qty);
                                @endphp

                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div
                        class="col-12 pt-3 pb-1 mt-2 d-flex justify-content-center justify-content-md-between align-items-start flex-md-row flex-col">
                        <div style="border-radius: 12px; border: 1px solid #D0D5DD; background: #FFF;"
                             class="col-12 py-3 px-4 col-md-6">
                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                    <div style="font-size: 18px; font-weight: 600; color:#19213D"
                                         class="w-100 text-start">
                                        Invoice Description:
                                    </div>
                                    <div style="font-size: 14px; font-weight: 500; color:#182230"
                                         class="w-100 mt-2 text-start">
                                        {{ $invoice_json->description ?? 'No description available!' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div style="border-radius: 12px; background: #FF007A; filter: drop-shadow(0px 0px 4px #FF007A);"
                             class="col-12 py-3 mt-4 mt-md-0 px-4 col-md-5">
                            <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                 class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                <div style="font-size: 14px; font-weight: 600; color:#fff">
                                    Subtotal
                                </div>
                                <div style="font-size: 14px; font-weight: 400; color:#fff">
                                    {{ formatCurrency($sub_total) }}
                                </div>
                            </div>
                            @if(isset($invoice_json->discount))
                                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                     class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                    <div style="font-size: 14px; font-weight: 600; color:#fff">
                                        Discount
                                        ({{$invoice_json->discount->type=='$'?'$':''}} {{$invoice_json->discount->value}} {{$invoice_json->discount->type=="%"?"%":""}}
                                        )
                                    </div>
                                    <div style="font-size: 14px; font-weight: 400; color:#fff">
                                        {{ formatCurrency($invoice_json->discount->amount) }}
                                    </div>
                                </div>
                            @endif
                            @if(isset($invoice_json->tax))
                                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                     class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                    <div style="font-size: 14px; font-weight: 600; color:#fff">
                                        TAX
                                        ({{$invoice_json->tax->type=='$'?'$':''}} {{$invoice_json->tax->value}} {{$invoice_json->tax->type=="%"?"%":""}}
                                        )
                                    </div>
                                    <div style="font-size: 14px; font-weight: 400; color:#fff">
                                        {{ formatCurrency($invoice_json->tax->amount) }}
                                    </div>
                                </div>
                            @endif

                            <div class="w-100 py-1 px-3 d-flex justify-content-between align-items-center flex-row">
                                <div style="font-size: 14px; font-weight: 600; color:#fff">
                                    Invoice Total
                                </div>
                                <div style="font-size: 14px; font-weight: 400; color:#fff">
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
                                <div style="font-size: 18px; font-weight: 600; color:#19213D" class="w-100 text-start">
                                    To
                                </div>
                                <div style="font-size: 12px; font-weight: 400; color:#5D6481"
                                     class="w-100 mt-2 text-start">
                                    <a href="mailto:{{$invoice->customer_email}}">
                                        {{$invoice->customer_email}}
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4 mt-3 mt-md-0">
                            <div class="w-100 d-flex justify-content-start align-items-start flex-col">
                                <div style="font-size: 18px; font-weight: 600; color:#19213D" class="w-100 text-start">
                                    Harvv
                                </div>
                                <div style="font-size: 12px; font-weight: 400; color:#5D6481"
                                     class="w-100 mt-2 text-start">
                                    www.harvv.com
                                </div>
                                <div style="font-size: 12px; font-weight: 400; color:#5D6481"
                                     class="w-100 mt-2 text-start">
                                    b2b@harvv.com / +1 (844) 900-3096
                                </div>
                                <div style="font-size: 12px; font-weight: 400; color:#5D6481"
                                     class="w-100 mt-2 text-start">
                                    2451 W. Grapevine Circle Suite 565 Grapevine, TX 76051
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4 mt-3 mt-md-0">
                            <div class="w-100 d-flex justify-content-end align-items-center flex-col">
                                <div style="font-size: 18px; font-weight: 600; color:#19213D"
                                     class="d-flex justify-content-center align-items-center flex-row w-100 text-start">
                                    <img src="{{ $invoice_template_json->logo_url }}" style="padding: 5px;" alt=""
                                         class="invoice-custom-logo">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Modal --}}

                </div>
            </div>
        </div>
    </div>
</div>
