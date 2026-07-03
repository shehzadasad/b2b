<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Traits\RainForest;
use App\Services\OdooService;
use App\Traits\QuickbookConnect;

new #[Layout('layouts.payment')] class extends Component {
    use RainForest, QuickbookConnect;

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

    private function sendWebhook($status, $data)
    {
        try {
            if ($this->invoice && $this->invoice->webhook_url) {
                $payload = [
                    'status' => $status,
                    'invoice_id' => $this->invoice->id,
                    'payment_method' => $this->selected_payment_method,
                    'timestamp' => now(),
                    'data' => $data
                ];

                $ch = curl_init($this->invoice->webhook_url);
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
                curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                // Log webhook attempt
                \Illuminate\Support\Facades\Log::info('Payment Webhook sent', [
                    'url' => $this->invoice->webhook_url,
                    'status' => $status,
                    'response_code' => $httpCode,
                    'invoice_id' => $this->invoice->id
                ]);
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Payment Webhook Error', [
                'error' => $e->getMessage(),
                'invoice_id' => $this->invoice->id
            ]);
        }
    }

    public function mount($uuid, $method)
    {
        $this->invoice = \App\Models\Invoice::where('uuid', $uuid)->first();
        if (!$this->invoice) {
            abort(404);
        }
        $this->payment_details = getInvoicePaymentDetail($this->invoice->id);
        if ($method == "card" || $method == "bank") {
            $this->setPaymentMethod($method);
        } else {
            $this->setPaymentMethod("card");
        }
    }

    public function setPaymentMethod($method)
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
                            $FlatValue = $billing_profile->data->card_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;
                            $amount = ($amount + $FlatValue) / (1 - $RateValue);
                        } else {

                            // For ACH payments
                            $RateValue = $billing_profile->data->ach_rate / 100000; // Convert basis points to fraction
                            $FlatValue = $billing_profile->data->ach_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;

                            if ($billing_profile->data->ach_rate_cap > 0) {
                                $achCap = $billing_profile->data->ach_rate_cap / 100;
                                if ($fee > $achCap) {
                                    $fee = $achCap;
                                    $amount = $amount + $fee;
                                }
                            } else {
                                $amount = ($amount + $FlatValue) / (1 - $RateValue);
                            }
                        }
                        $this->rainforest_fee = $fee;
                        $this->rainforest_fee_pay_by = "customer";
                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                        return;
                    }

                } else {
                    $this->rainforest_fee_pay_by = "merchant";
                    $billing_profile = $this->rain_for∂est_get_billing_profile($rainforestMerchant->rain_forest_billing_profile_id);

                    if (isset($billing_profile->data) && isset($billing_profile->data->billing_profile_id)) {
                        if ($this->selected_payment_method == "card") {
                            // For card payments
                            $RateValue = $billing_profile->data->card_rate / 100000;
                            $FlatValue = $billing_profile->data->card_fee / 100;
                            $fee = ($amount * $RateValue) + $FlatValue;
                        } else {
                            // For ACH payments
                            $RateValue = $billing_profile->data->ach_rate / 100000;
                            $FlatValue = $billing_profile->data->ach_fee / 100;
                            $fee = ($amount * $RateValue) + $FlatValue;

                            if ($billing_profile->data->ach_rate_cap > 0 && $fee > ($billing_profile->data->ach_rate_cap / 100)) {
                                $fee = $billing_profile->data->ach_rate_cap / 100;
                            }
                        }
                        $this->rainforest_fee = $fee;
                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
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
                        return;
                    }
                } else {
                    $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                    return;
                }

                if (isset($checkExisting) && $checkExisting) {
                    $session = $this->rain_forest_payin_session($rainforestMerchant->rain_forest_merchant_id);
                    if (isset($session->data) && isset($session->data->session_key)) {
                        $checkExisting->rainforest_session_id = $session->data->session_key;
                        $checkExisting->save();
                        $this->session_id = $session->data->session_key;
                        $this->payin_conf_id = $checkExisting->rainforest_config_id;
                        $this->dispatch('payinshow');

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

    public function directPaid($detail)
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

                if ((strtolower($checkExisting->status) == "processing" || strtolower($checkExisting->status) == "succeeded")) {
                    $this->invoice->customer_status = \App\Models\Invoice::CUSTOMER_STATUS['paid'];
                    $this->invoice->save();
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

                    if ($this->rainforest_fee > 0) {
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

                    $url = $this->invoice->custom_api_webhook_url;
                    $url = filter_var($url, FILTER_VALIDATE_URL);
                    if ($url) {
                        // Send success webhook
                        $this->sendWebhook('success', [
                            'invoice_id' => $this->invoice->uuid,
                            'transaction_id' => $detail->data->payin_id,
                            'amount' => $checkExisting->amount,
                            'status' => 'success'
                        ]);
                    }

                    $url = $this->invoice->custom_api_redirect_url;
                    $url = filter_var($url, FILTER_VALIDATE_URL);
                    if ($url) {
                        $this->redirectAfterPaymentHook($url, ['status' => 'success', 'transaction_id' => $detail->data->payin_id, 'message' => 'Transaction successfull']);
                    }
                } else {
                    $this->invoice->customer_status = \App\Models\Invoice::CUSTOMER_STATUS['open_viewed'];
                    $this->invoice->save();
                    $url = $this->invoice->custom_api_webhook_url;
                    $url = filter_var($url, FILTER_VALIDATE_URL);
                    if ($url) {
                        // Send success webhook
                        $this->sendWebhook('failed', [
                            'invoice_id' => $this->invoice->uuid,
                            'status' => 'failed',
                            'message' => 'Transaction failed '
                        ]);
                    }
                    $url = $this->invoice->custom_api_redirect_url;
                    $url = filter_var($url, FILTER_VALIDATE_URL);
                    if ($url) {
                        $this->redirectAfterPaymentHook($url, ['status' => 'failed', 'message' => 'Transaction verification failed']);
                    }

                }




            } else {
                $this->sendWebhook('error', ['message' => 'Transaction verification failed']);
                $url = $this->invoice->custom_api_redirect_url;
                $url = filter_var($url, FILTER_VALIDATE_URL);
                if ($url) {
                    $this->redirectAfterPaymentHook($url, ['status' => 'failed', 'message' => 'Transaction verification failed']);
                }
            }
        } else {
            $this->sendWebhook('error', ['message' => 'Invalid payment response']);
            $url = $this->invoice->custom_api_redirect_url;
            $url = filter_var($url, FILTER_VALIDATE_URL);
            if ($url) {
               $this->redirectAfterPaymentHook($url, ['status' => 'failed', 'message' => 'Invalid payment response']);
            }
        }
    }

    public function redirectAfterPaymentHook($url,$customParams)
    {
        if ($url) {
            // Parse the URL to separate its components
            $urlParts = parse_url($url);

            // Extract the existing query parameters if any
            parse_str($urlParts['query'] ?? '', $queryParams);

            // Add or update custom parameters

            $queryParams = array_merge($queryParams, $customParams);

            // Rebuild the query string with the new parameters
            $urlParts['query'] = http_build_query($queryParams);

            // Reconstruct the URL
            $url = (isset($urlParts['scheme']) ? $urlParts['scheme'] . '://' : '') .
                (isset($urlParts['host']) ? $urlParts['host'] : '') .
                (isset($urlParts['path']) ? $urlParts['path'] : '') .
                (isset($urlParts['query']) ? '?' . $urlParts['query'] : '');

            // Redirect to the new URL
            return redirect($url);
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
            'invoice_payment' => $this->payment_details
        ];
    }
}; ?>

<style>
    .invoice-watermark-wrapper {
        min-height: 100vh;
        display: flex;
        justify-content: center;
        align-items: center;
        background: #f8f9fa;
        padding: 2rem;
    }

    .invoice-with-watermark {
        max-width: 800px;
        width: 100%;
        margin: 0 auto;
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        padding: 2.5rem;
    }

    .header-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2.5rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid #EAECF0;
    }

    .header-section h1 {
        font-size: 1.75rem;
        font-weight: 600;
        color: #1a1f36;
        margin: 0;
    }

    .payment-success-container {
        border-radius: 12px;
        padding: 2rem;
        border: 1px solid #EAECF0;
        background: #FFF;
        text-align: center;
        margin-top: 1.5rem;
    }

    .payment-success-message {
        font-size: 1.25rem;
        color: #0A2540;
        font-weight: 500;
    }

    rainforest-payment {
        display: block;
        margin-top: 1.5rem;
    }
</style>

<div class="invoice-watermark-wrapper">
    @include('layouts.includes.loader')
    <div class="invoice-with-watermark">
        <div class="header-section">
            <h1>Pay with Harvv</h1>
            @include('auth.includes.qp_logo')
        </div>

        @if($invoice->customer_status!=\App\Models\Invoice::CUSTOMER_STATUS['paid'])
            @if($session_id && $payin_conf_id)
                @if($selected_payment_method === 'bank')
                    <livewire:customer.invoices.repay.rainforest_bank
                        :session_id="$session_id"
                        :payin_conf_id="$payin_conf_id"/>
                @else
                    <livewire:customer.invoices.repay.rainforest_card
                        :session_id="$session_id"
                        :payin_conf_id="$payin_conf_id"/>
                @endif
            @endif
        @else
            <div class="payment-success-container">
                <div class="payment-success-message">
                    Invoice has been paid successfully
                </div>
            </div>
        @endif
    </div>
</div>

@push('css')
    <script type="module" src="{{env('RAINFOREST_URL_BUNDLE')}}"></script>
@endpush

<script>
    document.addEventListener('livewire:initialized', () => {
        // Livewire.on('payinshow', () => {

            setTimeout(() => {
                var component = document.querySelector('rainforest-payment');
                // component.addEventListener('attempted', function (data) {
                //     console.log('attend');
                //     console.log(data);
                // @this.call('directPaid', ['attempted', data.detail[0]]);
                // });
                component.addEventListener('declined', function (data) {
                    console.log('error');
                    console.log(data);
                   @this.call('directPaid', ['declined', data.detail[0]]);
                });
                component.addEventListener('error', function (data) {
                    console.log('error');
                    console.log(data);
                @this.call('directPaid', ['error', data.detail[0]]);
                });
                component.addEventListener('approved', function (data) {
                @this.call('directPaid', data.detail[0]);
                });
            }, 2000);
        // })
    });
</script>
