<?php

namespace App\Console\Commands;

use App\Traits\OatfiConnect;
use Illuminate\Console\Command;

class CreateQpPaymentAccountOnOatfi extends Command
{

    use OatfiConnect;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'oatfi:create-qp-payment-account-on-oatfi';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will create QP payment method on oatfi for QP';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $uuid = \Illuminate\Support\Str::uuid();
        $payment = $this->createOatfiPaymentMethod($uuid);
        if (isset($payment->paymentMethodId)) {
            $new = new \App\Models\QpOatfiPaymentAccount();
            $new->oatfi_payment_method_id = $payment->paymentMethodId;
            $new->payment_type = "FUNDING";
            $new->account_Type = "STRIPE";
            $new->source = "Funding";
            $new->save();
        }
    }
}
