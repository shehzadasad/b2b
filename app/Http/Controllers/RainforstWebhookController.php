<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\LoanRepaymentCustomerTransaction;
use App\Models\User;
use App\Models\UserRainForestConnect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use App\Traits\CustomerIo;

class RainforstWebhookController extends Controller
{
    use CustomerIo;

    public function rainforestWebhook(Request $request)
    {
        $request = $request->all();
        if (!isset($request['data']) || !isset($request['event_type'])) {
            return response()->json(['message' => 'Invalid request'], 400);
        } else {
            $data = $request['data'];
            Log::info("Data received here: " . json_encode($data));
            $eventType = $request['event_type'];

            $this->saveWebhookData($data, $eventType);

            switch ($eventType) {
                case 'merchant.pending':
                case 'merchant.onboarding':
                case 'merchant.active':
                    $this->handleMerchantStatus($data);
                    break;
                case 'merchant_application.created':
                case 'merchant_application.processing':
                case 'merchant_application.needs_information':
                case 'merchant_application.completed':
                case 'merchant_application.declined':
                    $this->handleMerchantApplicationStatus($data);
                    if ($eventType === 'merchant_application.processing') {
                        $this->handleRainforestApplicationSubmitted($data);
                    }
                    if ($eventType === 'merchant_application.needs_information') {
                        $this->handleRainforestApplicationUpdated($data);
                    }
                    if ($eventType === 'merchant_application.declined'){
                        $this->handleRainforestApplicationDeclined($data);
                    }
                    if ($eventType === 'merchant_application.completed') {
                        $this->handleRainforestApplicationApproved($data);
                    }
                    break;
                case 'payin.succeeded':
                case 'payin.failed':
                case 'payin.canceled':
                case 'payin.in_review':
                case 'payin.processing':
                case 'refund.processing':
                    $this->payinUpdate($data);
                    if ($eventType === 'payin.succeeded') {
                        $this->handleInvoicePaymentDeposited($data);
                    }
                    break;
                case 'deposit.succeeded':
                    Artisan::call('app:get-deposit-rain-forst-merchant-payment');
                    break;
                default:
                    return response()->json(['message' => 'Event type not handled'], 400);

            }


            Log::info(json_encode($request));
            return response()->json(['message' => 'Webhook handled'], 200);
        }
    }

    protected function saveWebhookData($data, $eventType)
    {
        $webhookData = new \App\Models\RainForestWebhook();
        $webhookData->event = $eventType;
        $webhookData->data = json_encode($data);
        $webhookData->save();
    }

    protected function payinUpdate($data)
    {
        $idempotency_keyId = $data['idempotency_key'];

        $customer_transactions = LoanRepaymentCustomerTransaction::where('rainforest_idempotency_key', $idempotency_keyId)->first();
        if ($customer_transactions && isset($data['status'])) {
            $customer_transactions->status = $data['status'];
            $customer_transactions->save();
            $invoice = $customer_transactions->invoice;
            if ($invoice) {
                if ($data['status'] == "SUCCEEDED") {
                    $invoice->customer_status = Invoice::CUSTOMER_STATUS['paid'];
                    $invoice->merchant_status = Invoice::MERCHANT_STATUS['paid_direct_payment'];
                    $invoice->save();

                } else {
                    $invoice->customer_status = Invoice::CUSTOMER_STATUS['open_viewed'];
                    $invoice->merchant_status = Invoice::MERCHANT_STATUS['open_viewed'];
                    $invoice->save();
                }
            }

        }



    }

protected function handleInvoicePaymentDeposited($data)
{
    $idempotencyKeyId = $data['idempotency_key'];

    $customerTransaction = LoanRepaymentCustomerTransaction::where('rainforest_idempotency_key', $idempotencyKeyId)->first();

    if ($customerTransaction && $data['status'] === 'SUCCEEDED') {
        $invoice = Invoice::find($customerTransaction->invoice_id);

        if (!$invoice) {
            Log::warning("Invoice not found for transaction with idempotency key: $idempotencyKeyId");
            return;
        }

        try {
            $bankName = 'Bank name not available';
            $accountLast4 = '****';
            if (isset($data['ach']) && !empty($data['ach'])) {
                $ach = $data['ach'];
                $bankName = $ach['bank_name'] ?? 'Unknown Bank';
                $accountLast4 = $ach['account_number_last_4'] ?? '****';
            } elseif (isset($data['plaid_ach']) && !empty($data['plaid_ach'])) {
                $plaidAch = $data['plaid_ach'];
                $bankName = $plaidAch['bank_name'] ?? 'Unknown Bank';
                $accountLast4 = $plaidAch['account_number_last_4'] ?? '****';
            } elseif (isset($data['card']) && !empty($data['card'])) {
                $card = $data['card'];
                $bankName = $card['brand_desc'] ?? 'Unknown brand';

                $accountLast4 = $card['last_4'] ?? '****';
            } else {
                $bankName = 'Bank name not available';
                $accountLast4 = '****';
            }

            $processingFees = $customerTransaction->trans_json['merchant_fees']['total_amount']['amount'] ?? 0;
            $netToMerchant = $customerTransaction->amount - $processingFees;

            $payload = [
                'seller_user_id' => $invoice->merchant_user_id ?? null,
                'seller_company_id' => $invoice->merchant_company_id ?? null,
                'seller_company_name' =>  $invoice->merchant_company()->first()->company_name ?? '',
                'buyer_user_id' => $invoice->customer_user_id ?? null,
                'buyer_company_id' => $invoice->customer_company_id ?? null,
                'buyer_company_name' => $invoice->customer_company()->first()->company_name ?? '',
                'invoice_id' => $invoice->id,
                'harvv_invoice_id' => $invoice->harvv_linked_id ?? null,
                'invoice_link' => $invoice->payment_link ?? null,
                'invoice_amount' => $invoice->total_amount ?? null,
                'paid_amount' => $customerTransaction->amount ?? null,
                'processing_fees' => $processingFees ?? null,
                'fees_covered_by' => $invoice->direct_payment_fee_by ?? null,
                'payment_type' => $data['method_type'] ?? null,
                'net_to_merchant' => $netToMerchant ?? null,
                'bank_name' => $bankName ?? null,
                'account_last4' => $accountLast4 ?? null,
                'timestamp' => now()->toDateTimeString(),
            ];

            $this->trackEvent($invoice->merchant_user_id, 'invoice_payment_deposited', $payload);
        } catch (\Exception $exception) {
            Log::error('Error while tracking invoice_payment_deposited in Customer.io - ' . $exception->getMessage(), [
                'file' => __FILE__,
                'line' => __LINE__
            ]);
        }
    } else {
        Log::info("No succeeded payin found for idempotency key: $idempotencyKeyId");
    }
}

    protected function handleMerchantStatus($data)
    {
        $merchantId = $data['merchant_id'];
        $applicationId = $data['latest_merchant_application']['merchant_application_id'] ?? null;

        $result = UserRainForestConnect::where('rain_forest_merchant_id', $merchantId)->first();
        if ($result) {
            $result->rain_forest_merchant_status = $data['status'];
            if (isset($data['billing_profile_id']) && isset($data['billing_type'])) {
                $result->rain_forest_billing_profile_id = $data['billing_profile_id'];
                $result->rain_forest_billing_profile_type = $data['billing_type'];
            }
            $result->save();
        } else {

            if ($data['email']) {
                $checkUser = User::where('email', $data['email'])->first();
                if ($checkUser) {
                    $rainforestConnect = new UserRainForestConnect();
                    $rainforestConnect->user_id = $checkUser->id;
                    $rainforestConnect->company_id = $checkUser->company()->id;
                    $rainforestConnect->rain_forest_merchant_id = $merchantId;

                    $rainforestConnect->rain_forest_merchant_status = $data['status'];
                    $rainforestConnect->rain_forest_merchant_application_id = $applicationId;
                    $rainforestConnect->rain_forest_merchant_application_status = $data['latest_merchant_application']['status'] ?? "CREATED";
                    $rainforestConnect->rain_forest_billing_profile_id = $data['billing_profile_id'] ?? '';
                    $rainforestConnect->rain_forest_billing_profile_type = $data['billing_type'] ?? '';
                    $rainforestConnect->save();
                }


            }

        }
    }

    protected function handleMerchantApplicationStatus($data)
    {
        $applicationId = $data['merchant_application_id'] ?? null;

        if (!$applicationId) {
            return;
        }
        $result = UserRainForestConnect::where('rain_forest_merchant_application_id', $applicationId)->first();
        if ($result) {
            $result->rain_forest_merchant_application_status = $data['status'];
            $result->save();
            if (
                $result->rain_forest_merchant_status == 'pending' &&
                $result->rain_forest_merchant_application_status == 'created'
            ){
                $payload = [
                    'user_id' => $result->user_id,
                    'company_id' => $result->company_id,
                    'company_name' => $result->company->company_name,
                    'timestamp' => now()->toDateTimeString(),
                ];
                try {
                    $this->trackEvent($result->user_id, 'rainforest_application_created', $payload);
                } catch (\Exception $exception) {
                    Log::error('Error while tracking Rainforest application created in webhook Customer.io - ' . $exception->getMessage(), [
                        'file' => __FILE__,
                        'line' => __LINE__
                    ]);
                }
            }
        }
    }

    protected function handleRainforestEvent($data, $eventName, $merchantStatusCondition, $applicationStatusCondition)
    {
        $applicationId = $data['merchant_application_id'] ?? null;

        if (!$applicationId) {
            return;
        }

        $result = UserRainForestConnect::where('rain_forest_merchant_application_id', $applicationId)->first();
        $applicationStatus = $data['status'] ?? '';
        if ($result && $result->rain_forest_merchant_status === $merchantStatusCondition && $result->rain_forest_merchant_application_status === $applicationStatusCondition) {
            $payload = [
                'user_id' => $result->user_id,
                'company_id' => $result->company_id,
                'company_name' => $result->company->company_name ?? '',
                'timestamp' => now()->toDateTimeString(),
            ];
            if ($eventName == 'rainforest_application_updated') {
                $payload['application_status'] = $applicationStatus;
            }
            try {
                $this->trackEvent($result->user_id, $eventName, $payload);
            } catch (\Exception $e) {
                Log::error("Error while sending {$eventName} event: " . $e->getMessage(), [
                    'file' => __FILE__,
                    'line' => __LINE__
                ]);
            }
        }
    }

    protected function handleRainforestApplicationSubmitted($data)
    {
        $this->handleRainforestEvent($data, 'rainforest_application_submitted', 'onboarding', 'processing');
    }

    protected function handleRainforestApplicationUpdated($data)
    {
        $this->handleRainforestEvent($data, 'rainforest_application_updated', 'onboarding', 'needs_information');
    }
    protected function handleRainforestApplicationDeclined($data)
    {
        $this->handleRainforestEvent($data, 'rainforest_application_updated', 'onboarding', 'declined');
    }
    protected function handleRainforestApplicationApproved($data)
    {
        $this->handleRainforestEvent($data, 'rainforest_application_approved', 'active', 'complete');
    }

}
