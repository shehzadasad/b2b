<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Models\UserStripeAccountDetail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\MerchantTransfer;
use App\Models\OatfiInvoiceLoanDetail;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;

class MerchantFundTransfer implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $invoice_id;

    protected $oatfi_invoice_loan_details_id;

    /**
     * Create a new job instance.
     */
    public function __construct($invoice_id,$oatfi_invoice_loan_details_id)
    {
        $this->invoice_id = $invoice_id;
        $this->oatfi_invoice_loan_details_id = $oatfi_invoice_loan_details_id;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $oatfiLoanDetailObj = OatfiInvoiceLoanDetail::where('id',$this->oatfi_invoice_loan_details_id)->where('transferId','<>',null)->where('merchant_transfer_fund_status',0)->first();
        if($oatfiLoanDetailObj){
            $invoice = Invoice::find($this->invoice_id);
             /* send funds to seller */
             $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));
             try{
              $stripeAccountDetails = UserStripeAccountDetail::where('user_id',$invoice->merchant_user_id)->first();

              if(!$stripeAccountDetails){
                  Log::error('No record found for Stripe Connect Account - User Id: '.$invoice->merchant_user_id);
                 return;
              }

              $transfer = $stripe->transfers->create([
                  'amount' => $oatfiLoanDetailObj['oustandingBalance_principalBalance']*100,
                  'currency' => 'usd',
                  'destination' => $stripeAccountDetails['stripe_account_id'],
                  "metadata" => [
                      'oatfi_id' => $invoice->oatfi_invoice->oatfi_id,
                      'qp_invoice_id' => $this->invoice_id,
                      'oatfi_transfer_id' => $oatfiLoanDetailObj['transferId']
                  ],
                  'transfer_group' => 'QP_INV-'.$this->invoice_id,
              ]);


              /* create transfer obj */
              $merchantTransfer = new MerchantTransfer();
              $merchantTransfer->invoice_id = $this->invoice_id;
              $merchantTransfer->oatfi_invoice_loan_details_id = $oatfiLoanDetailObj['id'];
              $merchantTransfer->merchant_user_id = $invoice->merchant_user_id;
              $merchantTransfer->customer_user_id = $invoice->customer_user_id;
              $merchantTransfer->stripe_transfer_id = $transfer['id'];
              $merchantTransfer->amount = centsToDollars($oatfiLoanDetailObj['oustandingBalance_principalBalance'], false);
              $merchantTransfer->created = $transfer['created'];
              $merchantTransfer->json_data = json_encode($transfer);
              $merchantTransfer->save();

              //bank:




              $oatfiLoanDetailObj->merchant_transfer_fund_status = 1;
              $oatfiLoanDetailObj->save();

              $invoice->merchant_status = 'SETTLED';
              $invoice->save();


             }catch(\Exception $e){
                 Log::error('There was some error transfering funds to merchant - '.$e->getMessage());
             }
        }
    }
}
