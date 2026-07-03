<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\StripeWebhookData;
use App\Models\UserStripeAccountLink;
use App\Models\UserStripeAccountDetail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function accountUpdate(Request $request){

        $data = $request->all();
        $onboarding_status = 0;
        $account = null;
        if (isset($data['data']['object']['details_submitted'])) {
            $detailsSubmitted = $data['data']['object']['details_submitted'];
            $onboarding_status = $detailsSubmitted ? 1 : 0;

            if (isset($data['account'])) {
                $account = $data['account'];
            }

            if($onboarding_status == 1){
                // update onboarding status
                $stripe_account_details = UserStripeAccountDetail::where('stripe_account_id',$account)->whereNull('deleted_at')->first();

                if($stripe_account_details){
                    $stripe_account_details->onboarding_status = 1;
                    $stripe_account_details->save();
                }
            }
        }

        $dataString = json_encode($data['data']);

        $webhook = new StripeWebhookData();
        $webhook->stripe_event_id = $data['id'];
        $webhook->stripe_account_id = $data['account'];
        $webhook->stripe_data_object = $data['object'];
        $webhook->webhook_type = $data['type'];
        $webhook->json_data = $dataString;
        $webhook->stripe_created_timestamp = Carbon::createFromTimestamp($data['created'])->toDateTimeString();
        $webhook->save();

        return 200;
    }

    public function directInvoicePay(Request $request){
        $data = $request->all();
        $invoice_id = null;

        if($data['type'] == 'payment_intent.succeeded'){

            $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));

            $stripeCustomerId = $data['data']['object']['customer'];

            Log::info('payment succeeded webhook - stripe customer id - '.$stripeCustomerId);

            $user = User::where('stripe_customer_id',$stripeCustomerId)->first();

            if($user) {
                $invoiceExist = Invoice::where('customer_user_id', $user['id'])->where('customer_status', 'PAID')->orderby('id', 'DESC')->first();

                if ($invoiceExist) {
                    $invoiceExist->merchant_status = 'SETTLED';
                    $invoiceExist->save();
                }
            }

        }else if($data['type'] == 'checkout.session.completed'){

            if(isset($data['data']['object']['metadata']['client_reference_id'])){
                if (strpos($data['data']['object']['metadata']['client_reference_id'], 'INV-') === 0) {
                    $invoice_id = str_replace('INV-', '', $data['data']['object']['metadata']['client_reference_id']);
                }

                Log::info('Client Reference ID Checkout session completed'.$invoice_id);

                $invoiceExist = Invoice::findOrFail((int)$invoice_id);

                if($invoiceExist){
                    $invoiceExist->customer_status = 'PAID';
                    if ($invoiceExist->merchant_status!="SETTLED") {
                        $invoiceExist->merchant_status = 'PAID_BY_CUSTOMER';
                    }

                    $invoiceExist->save();
                }

            }

        }

        $dataString = json_encode($data['data']);

        $webhook = new StripeWebhookData();
        $webhook->stripe_event_id = $data['id'];
        $webhook->stripe_account_id = null;
        $webhook->stripe_data_object = $data['object'];
        $webhook->webhook_type = $data['type'];
        $webhook->json_data = $dataString;
        $webhook->stripe_created_timestamp = Carbon::createFromTimestamp($data['created'])->toDateTimeString();
        $webhook->save();

        return 200;
    }
}
