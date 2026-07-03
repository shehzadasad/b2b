<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Traits\RainForest;
use App\Services\OdooService;
use App\Traits\QuickbookConnect;

new #[Layout('layouts.payment')] class extends Component {
    use RainForest, QuickbookConnect;
    use \App\Traits\CustomerIo;

    public $selected_payment_method = null;
    public $uuid = null;
    public $invoice = null;
    public $session_id = null;
    public $payin_conf_id = null;
    public $payment_details = [];
    public $rainforest_fee = 0;
    public $rainforest_fee_pay_by = null;
    public $run_odo_paymment = false;
    public $run_qb_paymment = false;

    public $paywithrainforst = false;
    public $apply_for_financing = false;
    public $is_paid = false;


    public function mount($uuid)
    {
//        $invoice = \App\Models\Invoice::where('uuid', $uuid)->first();
        $this->invoice = \App\Models\Invoice::where('uuid', $uuid)->first();
        if (!$this->invoice) {
            abort(404);
        }
        $this->payment_details = getInvoicePaymentDetail($this->invoice->id);
        if ($this->invoice->customer_status == \App\Models\Invoice::CUSTOMER_STATUS['open_not_viewed']) {
            $this->invoice->customer_status = \App\Models\Invoice::CUSTOMER_STATUS['open_viewed'];
            $this->invoice->save();
        }


        if ($this->invoice->customerRepayment) {
            $status_array = array(
                'processing', 'verified', 'paid', 'SUCCEEDED', 'COMPLETED', 'PROCESSING'
            );
            $lowercaseArray = array_map('strtolower', $status_array);

            if (in_array(strtolower($this->invoice->customerRepayment->status), $lowercaseArray)) {
                $this->is_paid = true;
                if ($this->invoice->customer_status != \App\Models\Invoice::CUSTOMER_STATUS['paid']) {
                    $this->invoice->customer_status = \App\Models\Invoice::CUSTOMER_STATUS['paid'];
                    $this->invoice->save();
                }
            }
            if ($this->invoice->customerRepayment->payment_method == "rainforest") {
                $session = $this->rain_forest_payin_receipt_session($this->invoice->customerRepayment->rainforest_payin_id);
                if (isset($session->data) && isset($session->data->session_key)) {
                    $this->session_id = $session->data->session_key;
                }
            }
        } else {
            if ($this->invoice->customer_status == \App\Models\Invoice::CUSTOMER_STATUS['paid']) {
                $this->is_paid = true;
            }
        }
    }

    public function setPaymentMethod($method, $is_amax = false, $is_card_change = false)
    {
        $this->selected_payment_method = $method;

        $oatfiMerchant = $this->invoice->merchant_company;

        $rainforestMerchant = $oatfiMerchant->getrainforestconnect;


        $existing = false;
        if ($rainforestMerchant) {
            if (strtolower($rainforestMerchant->rain_forest_merchant_status) == "active" && strtolower($rainforestMerchant->rain_forest_merchant_application_status) == "completed") {

                $amount = $this->payment_details['total_balance'];


                if ($this->invoice->direct_payment_fee_by != "merchant") {
                    $billing_profile = $this->rain_for∂est_get_billing_profile($rainforestMerchant->rain_forest_billing_profile_id);

                    if (isset($billing_profile->data) && isset($billing_profile->data->billing_profile_id)) {
                        if ($this->selected_payment_method == "card") {
                            // For card payments
                            $RateValue = $billing_profile->data->card_rate / 100000; // Convert basis points to fraction


                            $amaxcharges = 0;
                            if ($is_amax && isset($billing_profile->data->card_amex_rate_surcharge) && $billing_profile->data->card_amex_rate_surcharge > 0) {
                                $amaxcharges = $billing_profile->data->card_amex_rate_surcharge / 100000;
                            }

                            $RateValue = $RateValue + $amaxcharges;

                            $FlatValue = $billing_profile->data->card_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;
                            $amount = ($amount + $FlatValue) / (1 - $RateValue);
                        } else {

                            // For ACH payments
                            $RateValue = $billing_profile->data->ach_rate / 100000; // Convert basis points to fraction
                            $FlatValue = $billing_profile->data->ach_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;

                            // Apply ACH fee cap if exceeded


                            if ($billing_profile->data->ach_rate_cap > 0) {
                                $achCap = $billing_profile->data->ach_rate_cap / 100;
                                if ($fee > $achCap) {
                                    $fee = $achCap;
                                    $amount = $amount + $fee;
                                }else {
                                    $amount = $amount + $fee;
                                }
                            } else {
                                $amount = ($amount + $FlatValue) / (1 - $RateValue);
                            }
                        }
                        $this->rainforest_fee = $fee;
                        $this->rainforest_fee_pay_by = "customer";
                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account (billing profile).Please try again later');
                        return;
                    }

                } else {
                    $this->rainforest_fee_pay_by = "merchant";
                    $billing_profile = $this->rain_for∂est_get_billing_profile($rainforestMerchant->rain_forest_billing_profile_id);

                    if (isset($billing_profile->data) && isset($billing_profile->data->billing_profile_id)) {
                        if ($this->selected_payment_method == "card") {
                            // For card payments
                            $RateValue = $billing_profile->data->card_rate / 100000; // Convert basis points to fraction
                            $FlatValue = $billing_profile->data->card_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;
                        } else {
                            // For ACH payments
                            $RateValue = $billing_profile->data->ach_rate / 100000; // Convert basis points to fraction
                            $FlatValue = $billing_profile->data->ach_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;

                            // Apply ACH fee cap if exceeded
                            if ($billing_profile->data->ach_rate_cap > 0 && $fee > ($billing_profile->data->ach_rate_cap / 100)) {
                                $fee = $billing_profile->data->ach_rate_cap / 100;
                            }
                        }
                        $this->rainforest_fee = $fee;
                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account (billing profile).Please try again later');
                        return;
                    }
                }


                $rainforest_idempotency_key = generateUniqueKey();

                $amount = round($amount, 2);
                $this->rainforest_fee = round($amount - $this->payment_details['total_balance'], 2);


                $payinConfig = $this->rain_forest_create_payin_config($rainforestMerchant->rain_forest_merchant_id, $amount, $rainforest_idempotency_key);

                if (isset($payinConfig->data)) {
                    if (isset($payinConfig->data->payin_config_id)) {
                        $newrepay = new \App\Models\LoanRepaymentCustomerTransaction();
                        $newrepay->invoice_id = $this->invoice->id;
                        // $newrepay->oatfi_loan_id = $this->oatfi_invoice_loan->loanId;
                        $newrepay->amount = $amount;
                        $newrepay->customer_company_id = $this->invoice->customer_company_id;
                        $newrepay->customer_user_id = $this->invoice->customer_user_id;
                        $newrepay->rainforest_config_id = $payinConfig->data->payin_config_id;
                        $newrepay->rainforest_idempotency_key = $rainforest_idempotency_key;
                        $newrepay->payment_method = 'rainforest';
                        $newrepay->status = 'created';
                        $newrepay->save();
                        $checkExisting = $newrepay;

                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                        \Illuminate\Support\Facades\Log::info('error for payin config. ' . json_encode($payinConfig));
                        return;
                    }
                } else {
                    $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                    \Illuminate\Support\Facades\Log::info('error for payin config. ' . json_encode($payinConfig));
                    return;
                }


                if (isset($checkExisting) && $checkExisting) {
                    $session = $this->rain_forest_payin_session($rainforestMerchant->rain_forest_merchant_id);
                    if (isset($session->data) && isset($session->data->session_key)) {
                        $checkExisting->rainforest_session_id = $session->data->session_key;
                        $checkExisting->save();
                        $this->session_id = $session->data->session_key;
                        $this->payin_conf_id = $checkExisting->rainforest_config_id;
                        if (!$is_card_change) {
                            $this->dispatch('payinshow');
                        } else {
                            $this->dispatch('update_payin_config', $this->payin_conf_id);
                        }

                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                        return;
                    }
                } else {
                    $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later ');
                    return;
                }

            } else {
                $this->dispatch('alert_pop', 'error', 'Your merchant onboarding is not completed yet.Please contact with merchant.');
                return;
            }
        } else {
            $this->dispatch('alert_pop', 'error', 'Your merchant onboarding is not completed yet.Please contact with merchant');
        }
    }


    public function calculateCardPayment($type = "OTHER")
    {

        if ($type == 'AMEX') {
            $this->setPaymentMethod("card", true, true);
        } else {
            $this->setPaymentMethod("card", false, true);
        }

    }

    public
    function directPaid($detail)
    {
        $json = json_encode($detail);
        $detail = json_decode($json);

        if (isset($detail->data)) {
            $checkExisting = \App\Models\LoanRepaymentCustomerTransaction::where('rainforest_idempotency_key', $detail->data->idempotency_key)->first();
            if ($checkExisting) {
                $checkExisting->rainforest_payin_id = $detail->data->payin_id;
                $checkExisting->status = $detail->data->status;
                $checkExisting->trans_json = json_encode($detail->data);
                $checkExisting->save();

                if (strtolower($checkExisting->status) == "processing" || strtolower($checkExisting->status) == "succeeded") {
                    $this->invoice->customer_status = \App\Models\Invoice::CUSTOMER_STATUS['paid'];
                    $this->invoice->merchant_status = \App\Models\Invoice::MERCHANT_STATUS['paid_direct_payment'];
                    $this->invoice->save();
                }

                if (strtolower($checkExisting->status) == "processing" || strtolower($checkExisting->status) == "succeeded") {

                    if ($this->invoice->odoo_invoice_id > 0) {
                        $this->run_odo_paymment = true;
                    }

                    if ($this->invoice->odoo_invoice_id > 0) {
                        $this->run_odo_paymment = true;
                    }
                    if ($this->invoice->quickbook_invoice_id > 0) {
                        try {
                            $this->createPaymentForInvoice($this->invoice->id);
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::info('error for qb payment for invoice. ' . $this->invoice->id . '-' . $e->getMessage());
                        }

                    }
                } else {
                    $this->invoice->customer_status = \App\Models\Invoice::CUSTOMER_STATUS['open_viewed'];
                }
                $this->invoice->save();

                if ((strtolower($checkExisting->status) == "processing" || strtolower($checkExisting->status) == "succeeded") && $this->rainforest_fee > 0) {
                    $newInvoiceoatfifee = new \App\Models\InvoiceOatfiFeeConfiguration();
                    if ($this->invoice->direct_payment_fee_by != "merchant") {
                        $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['rainforest_fee_customer'];
                    } else {
                        $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['rainforest_fee_merchant'];

                    }

                    $newInvoiceoatfifee->invoice_id = $this->invoice->id;
                    $newInvoiceoatfifee->title = 'rain forest fee';
                    $newInvoiceoatfifee->amount = round(floatval($this->rainforest_fee), 2);

                    $newInvoiceoatfifee->save();
                }

                if ($this->run_odo_paymment) {
                    $this->odooPayment();
                }

                notify()->success('Invoice paid successfully.');
                return redirect()->route('invoice.payment.index', ['uuid' => $this->invoice->uuid]);


            } else {
                $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
            }

        } else {
            $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
        }

    }

    public function odooPayment()
    {
        $odooConnect = \App\Models\OdooUserConfiguration::where('company_id', $this->invoice->merchant_company_id)->first();
        if ($odooConnect) {
            $odooservice = new OdooService();
            $odooservice->createPaymentForInvoice($odooConnect->db_name, $odooConnect->company_url, $odooConnect->user_email, $odooConnect->api_token, $this->invoice->odoo_invoice_id, $this->payment_details['odoo_invoicee_total']);
        }
    }

    public
    function setrainforstoption()
    {
        $this->paywithrainforst = true;
        $this->apply_for_financing = false;
    }

    public function setApplyForFinancing()
    {
        $this->paywithrainforst = false;
        $this->apply_for_financing = true;
        if ($this->invoice->customer->is_dummy) {
            return redirect()->route('invoice.payment.invoice.financing', ['uuid' => $this->invoice->uuid]);
        } else {
            if (auth()->check()) {
                $user = auth()->user();
                $company = $user->company();
                if ($company && isset($company->id) && $company->id == $this->invoice->customer_company_id) {
                    return redirect()->route('customer.invoices.detail', [encrypt($this->invoice->id)]);
                } else {
                    notify()->success('Please login to apply for financing.');
                    return redirect()->route('login');
                }
            } else {
                notify()->success('Please login to apply for financing.');
                return redirect()->route('login');
            }
        }
    }

    public function IOEvent()
    {
        try {
            $payload = [
                'seller_user_id' => $this->invoice->merchant_user_id ?? null,
                'seller_company_id' => $this->invoice->merchant_company_id ?? null,
                'seller_company_name' =>  $this->invoice->merchant_company()->first()->company_name ?? '',
                'buyer_user_id' => $this->invoice->customer_user_id ?? null,
                'buyer_company_id' => $this->invoice->customer_company_id ?? null,
                'buyer_company_name' => $this->invoice->customer_company()->first()->company_name ?? '',
                'invoice_id' => $this->invoice->id,
                'harvv_invoice_id' => $this->invoice->harvv_linked_id ?? null,
                'invoice_link' => $this->invoice->payment_link ?? null,
                'invoice_amount' => $this->invoice->total_amount,
                'paid_amount' => $this->payment_details['total_paid'] ?? null,
                'processing_fees' =>  $this->payment_details['total_fee'] ?? null,
                'fees_covered_by' => $this->invoice->direct_payment_fee_by ?? null,
                'payment_type' => $this->selected_payment_method ?? null,
                'timestamp' =>  now()->toISOString(),
            ];
            \Illuminate\Support\Facades\Log::info(json_encode($payload));

            $this->trackEvent($this->invoice->merchant_user_id, 'invoice_payment_initiated', $payload);
        } catch (\Exception $exception) {
            \Illuminate\Support\Facades\Log::error('Error while tracking invoice_payment_initiated in Customer.io - ' . $exception->getMessage());
        }

    }



    public function with()
    {
        $customer = $this->invoice->customer;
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


        return [
            'invoice' => $this->invoice,
            'selected_payment_method' => $this->selected_payment_method,
            'customer' => $customer,
            'merchant' => $merchant,
            'invoice_template_json' => $invoice_template_json,
            'invoice_payment' => $this->payment_details


        ];

    }


}; ?>

<div class="col-12 invoice-watermark-wrapper">
    @if($invoice->customer_status==\App\Models\Invoice::CUSTOMER_STATUS['paid'])
        <div class="watermark">PAID</div>
    @endif
    <div class="col-12 d-flex justify-content-center align-items-center invoice-with-watermark">
        <div class="col-lg-11 col-xl-9 col-12 d-flex justify-content-center align-items-center">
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
                                    {{ $invoice->merchant_company->addressSingle->short_address??'' }},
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
                                    <a href="mailto:{{$customer->email}}">
                                        {{$customer->email}}
                                    </a>
                                    <br>
                                    @if(!empty($invoice->customer_company->company_name) && !$invoice->customer->is_dummy)
                                        {{ $invoice->customer_company->company_name ?? '' }}<br>
                                        {{ $invoice->customer_company->addressSingle->short_address }}
                                        , {{ $invoice->customer_company->addressSingle->city ?? '' }},
                                        {{ $invoice->customer_company->addressSingle->state ?? '' }}
                                        ,<br>{{ $invoice->customer_company->addressSingle->zip ?? '' }}
                                        , {{ $invoice->customer_company->addressSingle->country ?? '' }}
                                    @endif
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
                                    Due Date : {{UsDateFormat($invoice->due_date)}}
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
                                {{statusText($invoice->customer_status)}}
                            </div>
                        </div>
                    </div>

                    {{-- Pay by card or bank--}}

                    @if($invoice->customer_status!=\App\Models\Invoice::CUSTOMER_STATUS['paid'])

                        <div style="border-radius: 12px;
                                   padding: 24px;
                                   border: 1px solid #EAECF0;
                                   background: #FFF;" class="w-100 mt-4">
                            <div class="w-100 d-flex justify-content-center align-items-center flex-col gap-3">
                                <div style="color:#000; font-size: 16px; font-weight: 600; line-height: 24px;"
                                     class="w-100 text-md-start text-center">
                                    Please select a method:
                                </div>
                                <div
                                    class="w-100 d-flex justify-content-center flex-md-row flex-col align-items-center">
                                    @if($invoice->type=="both" || $invoice->type=="direct-payment")
                                        <button
                                            class="invoice-reject-button d-flex justify-content-center align-items-center flex-row w-100 mt-2 mt-md-0"
                                            wire:click="setrainforstoption">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                                 viewBox="0 0 20 20" fill="none">
                                                <path
                                                    d="M18.3332 8.33341H1.6665M9.1665 11.6667H4.99984M1.6665 6.83341L1.6665 13.1667C1.6665 14.1002 1.6665 14.5669 1.84816 14.9234C2.00795 15.237 2.26292 15.492 2.57652 15.6518C2.93304 15.8334 3.39975 15.8334 4.33317 15.8334L15.6665 15.8334C16.5999 15.8334 17.0666 15.8334 17.4232 15.6518C17.7368 15.492 17.9917 15.237 18.1515 14.9234C18.3332 14.5669 18.3332 14.1002 18.3332 13.1667V6.83342C18.3332 5.89999 18.3332 5.43328 18.1515 5.07677C17.9917 4.76316 17.7368 4.50819 17.4232 4.34841C17.0666 4.16675 16.5999 4.16675 15.6665 4.16675L4.33317 4.16675C3.39975 4.16675 2.93304 4.16675 2.57652 4.3484C2.26292 4.50819 2.00795 4.76316 1.84816 5.07676C1.6665 5.43328 1.6665 5.89999 1.6665 6.83341Z"
                                                    stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                                    stroke-linejoin="round"/>
                                            </svg>
                                            <div
                                                style="font-size: 14px; font-style: normal; font-weight: 600; line-height: 20px;"
                                                class="ms-1">
                                                Pay by Card or Bank
                                            </div>
                                        </button>
                                    @endif
                                    @if($invoice->type=="both" || $invoice->type=="net-terms")
                                        <button wire:click="setApplyForFinancing" type="button"
                                                class="invoice-accept-button ms-md-2 w-100 d-flex justify-content-center align-items-center flex-row mt-2 mt-md-0">
                                            <img style="height: 20px"
                                                 src="{{url('/assets/images/logo_qp_invoice.png')}}" alt="Image">
                                            <div
                                                style="font-size: 14px; font-style: normal; font-weight: 600; line-height: 20px;"
                                                class="ms-1">
                                                Apply for Net Terms
                                            </div>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if($paywithrainforst)
                            <div
                                style="border-radius: 12px; padding: 24px; border: 1px solid #EAECF0; background: #FFF;"
                                class="w-100 mt-4">
                                <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                                    <div class="w-100 pcb-heading text-center text-md-start">
                                        Pay by Card or Bank
                                    </div>
                                    <div class="w-100 d-flex justify-content-center mt-4 align-items-center flex-col">
                                        <div class="w-100 text-center pcb-option text-md-start">
                                            OPTION
                                        </div>
                                        <div
                                            class="col-12 mt-3 gap-3 d-flex justify-content-md-start justify-content-center align-items-md-start align-items-center flex-md-row flex-col">
                                            <div
                                                class="d-flex gap-3 justify-content-center justify-content-md-start align-items-center flex-wrap">
                                                <div wire:click="setPaymentMethod('card')" style="cursor: pointer"
                                                     class="{{$selected_payment_method === 'card'? 'pcb-pay-by-selected':'pcb-pay-by'}} d-flex justify-content-center justify-content-md-start align-items-center flex-col col-md-auto col-12">
                                                    <div
                                                        class="w-100 d-flex justify-content-center justify-content-md-start align-items-center">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                                             viewBox="0 0 24 24"
                                                             fill="none">
                                                            <path
                                                                d="M22 10H2M11 14H6M2 8.2L2 15.8C2 16.9201 2 17.4802 2.21799 17.908C2.40973 18.2843 2.71569 18.5903 3.09202 18.782C3.51984 19 4.07989 19 5.2 19L18.8 19C19.9201 19 20.4802 19 20.908 18.782C21.2843 18.5903 21.5903 18.2843 21.782 17.908C22 17.4802 22 16.9201 22 15.8V8.2C22 7.0799 22 6.51984 21.782 6.09202C21.5903 5.7157 21.2843 5.40974 20.908 5.21799C20.4802 5 19.9201 5 18.8 5L5.2 5C4.0799 5 3.51984 5 3.09202 5.21799C2.7157 5.40973 2.40973 5.71569 2.21799 6.09202C2 6.51984 2 7.07989 2 8.2Z"
                                                                stroke="{{$selected_payment_method === 'card'? '#FF007A':'#475467'}}"
                                                                stroke-width="1.6" stroke-linecap="round"
                                                                stroke-linejoin="round"/>
                                                        </svg>
                                                    </div>
                                                    <div class="w-100 text-center text-md-start mt-2">
                                                        Card
                                                    </div>
                                                </div>
                                                <div style="cursor: pointer" wire:click="setPaymentMethod('bank')"
                                                     class="{{$selected_payment_method === 'bank'? 'pcb-pay-by-selected':'pcb-pay-by'}} d-flex justify-content-center justify-content-md-start align-items-center flex-col col-md-auto col-12">
                                                    <div
                                                        class="w-100 d-flex justify-content-center justify-content-md-start align-items-center">
                                                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                                             viewBox="0 0 24 24"
                                                             fill="none">
                                                            <path
                                                                d="M5 9.00002V17M9.5 9.00002V17M14.5 9.00002V17M19 9.00002V17M3 18.6L3 19.4C3 19.9601 3 20.2401 3.10899 20.454C3.20487 20.6422 3.35785 20.7952 3.54601 20.891C3.75992 21 4.03995 21 4.6 21H19.4C19.9601 21 20.2401 21 20.454 20.891C20.6422 20.7952 20.7951 20.6422 20.891 20.454C21 20.2401 21 19.9601 21 19.4V18.6C21 18.04 21 17.7599 20.891 17.546C20.7951 17.3579 20.6422 17.2049 20.454 17.109C20.2401 17 19.9601 17 19.4 17H4.6C4.03995 17 3.75992 17 3.54601 17.109C3.35785 17.2049 3.20487 17.3579 3.10899 17.546C3 17.7599 3 18.04 3 18.6ZM11.6529 3.07715L4.25291 4.7216C3.80585 4.82094 3.58232 4.87062 3.41546 4.99082C3.26829 5.09685 3.15273 5.24092 3.08115 5.40759C3 5.59654 3 5.82553 3 6.28349L3 7.40002C3 7.96007 3 8.2401 3.10899 8.45401C3.20487 8.64217 3.35785 8.79515 3.54601 8.89103C3.75992 9.00002 4.03995 9.00002 4.6 9.00002H19.4C19.9601 9.00002 20.2401 9.00002 20.454 8.89103C20.6422 8.79515 20.7951 8.64217 20.891 8.45401C21 8.2401 21 7.96007 21 7.40002V6.2835C21 5.82553 21 5.59655 20.9188 5.40759C20.8473 5.24092 20.7317 5.09685 20.5845 4.99082C20.4177 4.87062 20.1942 4.82094 19.7471 4.7216L12.3471 3.07715C12.2176 3.04837 12.1528 3.03398 12.0874 3.02824C12.0292 3.02314 11.9708 3.02314 11.9126 3.02824C11.8472 3.03398 11.7824 3.04837 11.6529 3.07715Z"
                                                                stroke="{{$selected_payment_method === 'bank'? '#FF007A':'#475467'}}"
                                                                stroke-width="1.6" stroke-linecap="round"
                                                                stroke-linejoin="round"/>
                                                        </svg>
                                                    </div>
                                                    <div class="w-100 text-center text-md-start mt-2">
                                                        Bank
                                                    </div>
                                                </div>
                                            </div>

                                            @if($session_id && $payin_conf_id)
                                                <div
                                                    class="w-100 d-flex justify-content-start align-items-start flex-col flex-md-row">
                                                    <div
                                                        style="border-radius: 12px; border: 1px solid #EAECF0; background: #FFF;"
                                                        class="w-100">
                                                        <div
                                                            class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
                                                            @if($selected_payment_method === 'bank')
                                                                <livewire:customer.invoices.repay.rainforest_bank
                                                                    :session_id="$session_id"
                                                                    :payin_conf_id="$payin_conf_id"/>
                                                            @else
                                                                <livewire:customer.invoices.repay.rainforest_card
                                                                    :session_id="$session_id"
                                                                    :payin_conf_id="$payin_conf_id"/>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                        {{-- @if($paywithrainforst)
                            <div style="border-radius: 12px;
                                   padding: 24px;
                                   border: 1px solid #EAECF0;
                                   background: #FFF;" class="w-100 mt-4">
                                <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                                    <div class="w-100 pcb-heading text-center text-md-start">
                                        Pay by Card or Bank
                                    </div>
                                    <div class="w-100 d-flex justify-content-center mt-4 align-items-center flex-col">
                                        <div class="w-100 text-center pcb-option text-md-start">
                                            OPTION
                                        </div>
                                        <div
                                            class="w-100 d-flex gap-3 justify-content-center justify-content-md-start align-items-center flex-col flex-md-row mt-3">
                                            <div wire:click="setPaymentMethod('card')" style="cursor: pointer"
                                                 class="{{$selected_payment_method === 'card'? 'pcb-pay-by-selected':'pcb-pay-by'}} d-flex justify-content-center justify-content-md-start align-items-center flex-col col-md-auto col-12">
                                                <div
                                                    class="w-100 d-flex justify-content-center justify-content-md-start align-items-center">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                                         viewBox="0 0 24 24" fill="none">
                                                        <path
                                                            d="M22 10H2M11 14H6M2 8.2L2 15.8C2 16.9201 2 17.4802 2.21799 17.908C2.40973 18.2843 2.71569 18.5903 3.09202 18.782C3.51984 19 4.07989 19 5.2 19L18.8 19C19.9201 19 20.4802 19 20.908 18.782C21.2843 18.5903 21.5903 18.2843 21.782 17.908C22 17.4802 22 16.9201 22 15.8V8.2C22 7.0799 22 6.51984 21.782 6.09202C21.5903 5.7157 21.2843 5.40974 20.908 5.21799C20.4802 5 19.9201 5 18.8 5L5.2 5C4.0799 5 3.51984 5 3.09202 5.21799C2.7157 5.40973 2.40973 5.71569 2.21799 6.09202C2 6.51984 2 7.07989 2 8.2Z"
                                                            stroke="{{$selected_payment_method === 'card'? '#FF007A':'#475467'}}"
                                                            stroke-width="1.6"
                                                            stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </div>
                                                <div class="w-100 text-center text-md-start mt-2">
                                                    Card
                                                </div>
                                            </div>
                                            <div style="cursor: pointer" wire:click="setPaymentMethod('bank')"
                                                 class="{{$selected_payment_method === 'bank'? 'pcb-pay-by-selected':'pcb-pay-by'}} d-flex justify-content-center justify-content-md-start align-items-center flex-col col-md-auto col-12">
                                                <div
                                                    class="w-100 d-flex justify-content-center justify-content-md-start align-items-center">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                                         viewBox="0 0 24 24" fill="none">
                                                        <path
                                                            d="M5 9.00002V17M9.5 9.00002V17M14.5 9.00002V17M19 9.00002V17M3 18.6L3 19.4C3 19.9601 3 20.2401 3.10899 20.454C3.20487 20.6422 3.35785 20.7952 3.54601 20.891C3.75992 21 4.03995 21 4.6 21H19.4C19.9601 21 20.2401 21 20.454 20.891C20.6422 20.7952 20.7951 20.6422 20.891 20.454C21 20.2401 21 19.9601 21 19.4V18.6C21 18.04 21 17.7599 20.891 17.546C20.7951 17.3579 20.6422 17.2049 20.454 17.109C20.2401 17 19.9601 17 19.4 17H4.6C4.03995 17 3.75992 17 3.54601 17.109C3.35785 17.2049 3.20487 17.3579 3.10899 17.546C3 17.7599 3 18.04 3 18.6ZM11.6529 3.07715L4.25291 4.7216C3.80585 4.82094 3.58232 4.87062 3.41546 4.99082C3.26829 5.09685 3.15273 5.24092 3.08115 5.40759C3 5.59654 3 5.82553 3 6.28349L3 7.40002C3 7.96007 3 8.2401 3.10899 8.45401C3.20487 8.64217 3.35785 8.79515 3.54601 8.89103C3.75992 9.00002 4.03995 9.00002 4.6 9.00002H19.4C19.9601 9.00002 20.2401 9.00002 20.454 8.89103C20.6422 8.79515 20.7951 8.64217 20.891 8.45401C21 8.2401 21 7.96007 21 7.40002V6.2835C21 5.82553 21 5.59655 20.9188 5.40759C20.8473 5.24092 20.7317 5.09685 20.5845 4.99082C20.4177 4.87062 20.1942 4.82094 19.7471 4.7216L12.3471 3.07715C12.2176 3.04837 12.1528 3.03398 12.0874 3.02824C12.0292 3.02314 11.9708 3.02314 11.9126 3.02824C11.8472 3.03398 11.7824 3.04837 11.6529 3.07715Z"
                                                            stroke="{{$selected_payment_method === 'bank'? '#FF007A':'#475467'}}"
                                                            stroke-width="1.6"
                                                            stroke-linecap="round" stroke-linejoin="round"/>
                                                    </svg>
                                                </div>
                                                <div class="w-100 text-center text-md-start mt-2">
                                                    Bank
                                                </div>
                                            </div>
                                        </div>

                                        <div
                                            class="w-100 d-flex justify-content-start align-items-start flex-col flex-md-row mt-3">

                                            @if($session_id && $payin_conf_id)
                                                <div style="border-radius: 12px;
                                                   padding: 24px;
                                                   border: 1px solid #EAECF0;
                                                   background: #FFF;" class="w-100 mt-4">
                                                    <div
                                                        class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
                                                        <div>
                                                            @if($selected_payment_method === 'bank')
                                <livewire:customer.invoices.repay.rainforest_bank
                                    :session_id="$session_id"
                                    :payin_conf_id="$payin_conf_id"/>
                                @else
                                <livewire:customer.invoices.repay.rainforest_card
                                    :session_id="$session_id"
                                    :payin_conf_id="$payin_conf_id"/>
                                @endif

                                                        </div>

                                                    </div>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif --}}

                    @else
                        {{--                        <div style="border-radius: 12px;--}}
                        {{--                               padding: 24px;--}}
                        {{--                               border: 1px solid #EAECF0;--}}
                        {{--                               background: #FFF;" class="w-100 mt-4">--}}
                        {{--                            <div class="w-100 d-flex justify-content-center align-items-center flex-col">--}}
                        {{--                                <div class="w-100 pcb-heading text-center text-md-start">--}}
                        {{--                                    Invoice has been paid successfully--}}
                        {{--                                </div>--}}
                        {{--                            </div>--}}
                        {{--                        </div>--}}

                        <div style="border-radius: 12px;
                                                        padding: 24px;
                                                        border: 1px solid #EAECF0;
                                                        background: #FFF;" class="w-100 mt-4">
                            <div class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
                                <div
                                    class="w-100 d-flex justify-content-center flex-md-row flex-col align-items-center">


                                    <div style="background: #FFF;" class="w-100">
                                        <div
                                            class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
                                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                                <div
                                                    style="color:#000; font-size: 16px; font-weight: 600; line-height: 24px;"
                                                    class="w-100 text-md-start text-center">
                                                    Please click on the button to view payment receipt
                                                </div>
                                            </div>
                                            @if($invoice->customerRepayment && $invoice->customerRepayment->payment_method=="rainforest")
                                                <div
                                                    class="col-md-auto col-12 d-flex mt-2 mt-md-0 justify-content-md-end justify-content-center flex-md-row flex-col align-items-center">
                                                    <button data-bs-toggle="modal"
                                                            data-bs-target="#staticBackdropPayment"
                                                            class="invoice-reject-button col-12 col-md-auto mt-2 mt-md-0">
                                                        View Receipt
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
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
                            @foreach($invoice->items as $item)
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
                                        {{ $item->is_taxable ? 'Yes' : 'No'}}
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
                                        {{ $invoice->description ?? 'No description available!' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div
                            style="border-radius: 12px; background: {{$invoice_template_json->accent_color}}; filter: drop-shadow(0px 0px 4px {{$invoice_template_json->accent_color}})"
                            class="col-12 py-3 mt-4 mt-md-0 px-4 col-md-5">
                            <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                 class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                <div style="font-size: 14px; font-weight: 600; color:#fff">
                                    Subtotal
                                </div>
                                <div style="font-size: 14px; font-weight: 400; color:#fff">
                                    {{ formatCurrency($invoice_payment['subtotals']) }}
                                </div>
                            </div>

                            <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                 class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                <div style="font-size: 14px; font-weight: 600; color:#fff">
                                    Discount ($)
                                </div>
                                <div style="font-size: 14px; font-weight: 400; color:#fff">
                                    {{ formatCurrency($invoice_payment['total_discount']) }}
                                </div>
                            </div>
                            <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                 class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                <div style="font-size: 14px; font-weight: 600; color:#fff">
                                    TAX
                                </div>
                                <div style="font-size: 14px; font-weight: 400; color:#fff">
                                    {{ formatCurrency($invoice_payment['total_tax']) }}
                                </div>
                            </div>
                            @if($invoice_payment['rain_forst_customer_fee']>0)
                                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                     class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                    <div style="font-size: 14px; font-weight: 600; color:#fff">
                                        Payment Processing Fee
                                    </div>
                                    <div style="font-size: 14px; font-weight: 400; color:#fff">
                                        {{ formatCurrency($invoice_payment['rain_forst_customer_fee']) }}
                                    </div>
                                </div>
                            @endif
                            <div class="w-100 py-1 px-3 d-flex justify-content-between align-items-center flex-row">
                                <div style="font-size: 14px; font-weight: 600; color:#fff">
                                    Invoice Total
                                </div>
                                <div style="font-size: 14px; font-weight: 400; color:#fff">
                                    {{ formatCurrency($invoice_payment['total']) }}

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
                                    <a href="mailto:{{$customer->email}}">
                                        {{$customer->email}}
                                    </a>
                                    <br>
                                    @if(!empty($invoice->customer_company->company_name) && !$invoice->customer->is_dummy)
                                        {{ $invoice->customer_company->company_name ?? '' }}<br>
                                        {{ $invoice->customer_company->addressSingle->short_address }}
                                        , {{ $invoice->customer_company->addressSingle->city ?? '' }},
                                        {{ $invoice->customer_company->addressSingle->state ?? '' }}
                                        ,<br>{{ $invoice->customer_company->addressSingle->zip ?? '' }}
                                        , {{ $invoice->customer_company->addressSingle->country ?? '' }}
                                    @endif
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
    @if($invoice->customer_status==\App\Models\Invoice::CUSTOMER_STATUS['paid'])
        @if($invoice->customerRepayment && $invoice->customerRepayment->payment_method=="rainforest")
            <div class="modal fade" id="staticBackdropPayment" data-bs-backdrop="static" data-bs-keyboard="false"
                 tabindex="-1"
                 aria-labelledby="staticBackdropLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header ps-4 pe-4 border-0">
                            <h5 style="color:#19213D; font-size: 18px; font-weight: 600;" class="">Payment Receipt</h5>
                            <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24"
                                 height="24"
                                 viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                                      stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div class="modal-body pt-0 pb-4 ps-4 pe-4">
                            <rainforest-payin-receipt session-key="{{$session_id}}"
                                                      payin-id="{{$this->invoice->customerRepayment->rainforest_payin_id}}">
                            </rainforest-payin-receipt>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
@push('css')
    <script type="module" src="{{env('RAINFOREST_URL_BUNDLE')}}"></script>
@endpush
<script>
    document.addEventListener('livewire:initialized', () => {
        Livewire.on('payinshow', () => {

            setTimeout(() => {
                var component = document.querySelector('rainforest-payment');

                component.addEventListener('card-brand-updated', (e) => {
                    // get payload value
                    var brand = e.detail[0];
                    if (brand == 'AMERICAN_EXPRESS') {
                    @this.call('calculateCardPayment', 'AMEX');
                        // component.removeAttribute('payin-config-id');
                        // component.setAttribute('payin-config-id', newPayinConfigId);
                    } else {
                    @this.call('calculateCardPayment', 'OTHER');
                    }
                });
                component.addEventListener('attempted', function (data) {
                    console.log('attend');
                   @this.call('IOEvent');
                });
                component.addEventListener('declined', function (data) {
                    console.log('error');
                    console.log(data);
                });
                component.addEventListener('error', function (data) {
                    console.log('error');
                    console.log(data);
                });
                component.addEventListener('approved', function (data) {
                @this.call('directPaid', data.detail[0]);
                });

                Livewire.on('update_payin_config', ($newId) => {
                    component.removeAttribute('payin-config-id');
                    component.setAttribute('payin-config-id', $newId);
                });
            }, 2000);

        })
    });
</script>
