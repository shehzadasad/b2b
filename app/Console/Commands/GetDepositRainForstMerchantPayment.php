<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\LoanRepaymentCustomerTransaction;
use App\Models\MerchantTransfer;
use App\Models\RainForestWebhook;
use App\Traits\RainForest;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GetDepositRainForstMerchantPayment extends Command
{
    use RainForest;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:get-deposit-rain-forst-merchant-payment';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'this command will get deposit from rain forst merchant payment gateway and update the merchant payment in our system.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        RainForestWebhook::where('event', 'deposit.succeeded')
            ->where('run_by_cron',0)
            ->where('created_at', '>=', Carbon::now()->subDays(1))
            ->chunk(100, function ($webhooks) {
            $is_success = false;
            foreach ($webhooks as $webhook) {
                $data = json_decode($webhook->data);
                if (isset($data->deposit_id) && !empty($data->deposit_id)) {
                    // get deposit details from rain forst merchant payment gateway

//        $depositId = "dep_2q4SvTEX2dqWqcITrdos08dPIzc";
                    $depositId = $data->deposit_id;
                    $deposite = $this->getDepositTRT($depositId);

                    $activities = isset($deposite->activities)?$deposite->activities:[];
                    if (count($activities) > 0) {
                        foreach ($activities as $activity) {
                            if ($activity->type == 'PAYIN') {
                                $checkPayin = LoanRepaymentCustomerTransaction::where('rainforest_payin_id', $activity->id)->first();
                                if ($checkPayin) {
                                    $invoice = Invoice::find($checkPayin->invoice_id);
                                    if ($invoice && $activity->net_amount->amount > 0) {
                                        $merchatPayment = new MerchantTransfer();
                                        $merchatPayment->invoice_id = $checkPayin->invoice_id;
                                        $merchatPayment->merchant_user_id = $invoice->merchant_user_id;
                                        $merchatPayment->customer_user_id = $invoice->customer_user_id;
                                        $merchatPayment->amount = $activity->net_amount->amount / 100;
                                        $merchatPayment->json_data = json_encode($activity);
                                        $merchatPayment->merchant_company_id = $invoice->merchant_company_id;
                                        $merchatPayment->customer_company_id = $invoice->customer_company_id;
                                        $merchatPayment->transfer_through = "rainforest";
                                        $merchatPayment->transaction_id = $activity->id;
                                        $merchatPayment->transaction_date = Carbon::parse($activity->created_at);
                                        if ($activity->billing_fees_amount->amount > 0) {
                                            $merchatPayment->transaction_fee = ($activity->billing_fees_amount->amount) / 100;
                                        }

                                        $merchatPayment->transaction_total_amount = $activity->gross_amount->amount / 100;
                                        $merchatPayment->deposit_id = $depositId;
                                        $merchatPayment->save();

                                        $invoice->merchant_status = Invoice::MERCHANT_STATUS['settled'];
                                        $invoice->save();
                                        $is_success = true;

                                    }
                                }

                            }
                        }
                    }
                }
                if ($is_success){
                    $webhook->run_by_cron = 1;
                    $webhook->save();
                }
            }
        });
    }
}
