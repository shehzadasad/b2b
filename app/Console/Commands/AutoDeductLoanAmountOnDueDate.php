<?php

namespace App\Console\Commands;

use App\Models\OatfiInvoiceLoanDetail;
use App\Models\TransactionLog;
use Illuminate\Console\Command;
use App\Models\Invoice;
use App\Models\StripeUserPaymentMethod;
use App\Models\UserOatfiConnect;
use App\Traits\OatfiConnect;
use Carbon\Carbon;
use Stripe\Stripe;
use \Illuminate\Support\Facades\Log;

class AutoDeductLoanAmountOnDueDate extends Command
{
    use OatfiConnect;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:auto-deduct-loan-amount-on-due-date';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is used to auto-deduct loan amount on due-date';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::now();



        OatfiInvoiceLoanDetail::whereNotNull('transferId')
            ->where('dueDate', '<=', $today)
            ->where('customer_repayment_status', '=', 0)
            ->chunk(100, function ($loans) {
                // Process each chunk of loans here
               $processLog=array();
                foreach ($loans as $loan) {
                   if ($loan->invoice){
                       $invoice = $loan->invoice;
                       $processLog[] = 'Star payment processing';
                       $loanDetailoatfi = $this->getLoanOatfi($loan->loanId);
                       if (isset($loanDetailoatfi->loanId)) {
                           $totalBalance = $loanDetailoatfi->outstandingBalance->totalBalance;
                           if ($totalBalance >0){
                                   $paymentMethod = StripeUserPaymentMethod::where('user_id', $invoice->customer_user_id)->where('is_default', 1)->first();
//                                   if (!$paymentMethod) {
//                                       $paymentMethod = StripeUserPaymentMethod::where('user_id', $invoice->customer_user_id)->orderby('id', 'desc')->first();
//                                   }
//                                   if (!$paymentMethod){
//                                       $processLog[] = "Payment method not found.Please add payment method";
//                                   }else {
//                                       $processLog[] = 'processing your payment method ending with:'.$paymentMethod->last4;
//                                       /* create a charge */
//                                       $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));
//
//                                       try {
//                                           $charge = $stripe->paymentIntents->create([
//                                               'amount' => $totalBalance, // Amount in cents
//                                               'currency' => 'usd',
//                                               'customer' => $paymentMethod->stripe_customer_id,
//                                               'payment_method' => $paymentMethod->stripe_payment_method,
//                                               'off_session' => true,
//                                               'confirm' => true,
//                                               'confirmation_method' => 'automatic',
//                                               'capture_method' => 'manual',
//                                           ]);
//
//                                           if (!isset($charge->id)) {
//                                               $processLog[] = "Cannot create payment token";
//                                           }else {
//                                               $processLog[] = 'Payment token Created';
//                                               // Assuming you have the Payment Intent ID stored, perhaps in your database
//                                               $paymentIntentId = $charge->id;
//
//                                               $capturedIntent = $stripe->paymentIntents->capture($paymentIntentId);
//
//
//                                               // You can check the capturedIntent status
//                                               if ($capturedIntent->status === 'succeeded') {
//                                                   $processLog[] = 'Payment received.';
//                                                   $repaymentCustomeNew = new RepaymentCustomerLoanQPStripeTransaction();
//                                                   $repaymentCustomeNew->customer_user_id = $invoice->customer_user_id;
//                                                   $repaymentCustomeNew->invoice_id = $invoice->id;
//                                                   $repaymentCustomeNew->oatfi_invoice_loan_detail_id = $loan->id;
//                                                   $repaymentCustomeNew->stripe_payment_id = $capturedIntent->id;
//                                                   $repaymentCustomeNew->amount = centsToDollars($capturedIntent->amount,false);
//                                                   $repaymentCustomeNew->currency = $capturedIntent->currency;
//                                                   $repaymentCustomeNew->payment_method = $capturedIntent->payment_method;
//                                                   $repaymentCustomeNew->status = $capturedIntent->status;
//                                                   $repaymentCustomeNew->json_data = json_encode($capturedIntent);
//                                                   $repaymentCustomeNew->save();
//
//                                                   $loan->customer_repayment_status=1;
//                                                   $loan->save();
//                                                   $invoice->customer_status = "PAID";
//                                                   $invoice->save();
//                                                   $this->payTooatfiTransaction($totalBalance,$loan->id);
//                                               } else {
//                                                   $repaymentCustomeNew = new RepaymentCustomerLoanQPStripeTransaction();
//                                                   $repaymentCustomeNew->customer_user_id = $invoice->customer_user_id;
//                                                   $repaymentCustomeNew->invoice_id = $invoice->id;
//                                                   $repaymentCustomeNew->oatfi_invoice_loan_detail_id = $loan->id;
//                                                   $repaymentCustomeNew->amount = centsToDollars($totalBalance,false);
//                                                   $repaymentCustomeNew->currency = 'usd';
//                                                   $repaymentCustomeNew->payment_method = $paymentMethod->stripe_payment_method;
//                                                   $repaymentCustomeNew->status = $capturedIntent->status;
//                                                   $repaymentCustomeNew->json_data = json_encode($capturedIntent);
//                                                   $repaymentCustomeNew->save();
//                                                   $processLog[] = "Payment failed :".@$capturedIntent->message;
//                                               }
//                                           }
//                                       } catch (\Stripe\Exception\ApiErrorException $e) {
//                                          $processLog[]= 'Error capturing payment: '.$e->getMessage();
//                                       }
//                                   }
                           }else{
                               if ($loanDetailoatfi->repaidAmount >0){
                                   $processLog[] = "Loan already paid";
                               }
                           }
                       }
                       else{
                           $processLog[] = "Loan not found from oatfi side";
                       }
                   }else{
                       $processLog[] = "Invoice not found against loan";
                   }

                    $log = new TransactionLog(['logs_data' => json_encode($processLog)]);
                    $invoice->trasactionLog()->save($log);
                }
            });
    }


    protected function payTooatfiTransaction($totalBalance,$loan_id)
    {
//        try {
//            $processLog = array();
//            $processLog[] = "Start process to send money to oatfi account";
//            $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));
//            /* initiate a transfer to oatfi's account */
//            $oatfi_accountId = env('OATFI_ACCOUNT_ID');
//            $processLog[] = "Oatfi account selected : " . $oatfi_accountId;
//            $loan = OatfiInvoiceLoanDetail::where('repayment_oatfi_status', 0)->where('id', $loan_id)->first();
//            if ($loan) {
//                $transfer = $stripe->transfers->create([
//                    'amount' => $totalBalance,
//                    'currency' => 'usd',
//                    'destination' => $oatfi_accountId,
//                    'transfer_group' => 'INVOICEQPID-' . $loan->invoice->id,
//                ]);
//
//                $newRepaymentOatfi = new RepaymentOatfiLoanQPStripeTransaction();
//                $newRepaymentOatfi->invoice_id = $loan->invoice->id;
//                $newRepaymentOatfi->oatfi_invoice_loan_detail_id = $loan->id;
//
//                if (isset($transfer->id)) {
//                    $newRepaymentOatfi->stripe_transfer_id = $transfer->id;
//                    $newRepaymentOatfi->object = $transfer->object;
//                    $newRepaymentOatfi->amount = centsToDollars($transfer->amount, false);
//                    $newRepaymentOatfi->currency = $transfer->currency;
//                    $newRepaymentOatfi->balance_transaction = $transfer->balance_transaction;
//                    $newRepaymentOatfi->destination = $transfer->destination;
//                    $newRepaymentOatfi->destination_payment = $transfer->destination_payment;
//                    $newRepaymentOatfi->transfer_group = $transfer->transfer_group;
//                    $newRepaymentOatfi->status = "success";
//                    $newRepaymentOatfi->json_data = json_encode($transfer);
//                    $newRepaymentOatfi->save();
//                    $loan->repayment_stripe_oatfi_status = 1;
//                    $loan->save();
//                    $processLog[] = "Transfer to oatfi stripe account completed";
//                    $oatfiConnect = UserOatfiConnect::where('user_id', $loan->invoice->customer_user_id)->first();
//                    $repaymentResponse = $this->repayment($transfer->id, $loan->invoice->oatfi_invoice->oatfi_id, $totalBalance, $oatfiConnect->oatfi_business_id);
//                    if (isset($repaymentResponse->paymentId)) {
//                        $loan->repay_oatfi_paymentId = $repaymentResponse->paymentId;
//                        $loan->repayment_oatfi_status = 1;
//                        $loan->save();
//                        $processLog[] = "Transfer received to oatfi";
//                    } else {
//                        $processLog[] = "Transfer fialed to oatfi : " . @$repaymentResponse->message;
//                    }
//                } else {
//                    $newRepaymentOatfi->stripe_transfer_id = $transfer->id;
//                    $newRepaymentOatfi->object = $transfer->object;
//                    $newRepaymentOatfi->amount = centsToDollars($totalBalance, false);
//                    $newRepaymentOatfi->status = "Failed";
//                    $newRepaymentOatfi->json_data = json_encode($transfer);
//                    $newRepaymentOatfi->save();
//                    $processLog[] = "Transfer to oatfi stripe failed";
//                }
//
//                $log = new TransactionLog(
//                    ['logs_data' => json_encode($processLog), 'type' => 'oatfi_repayment']
//                );
//                $loan->invoice->trasactionLog()->save($log);
//            } else {
//                $processLog[] = "Loan not found or already paid to oatfi";
//            }
//        }catch (\Exception $e){
//            $processLog[] = "Error : ".$e->getMessage();
//            $log = new TransactionLog(
//                ['logs_data' => json_encode($processLog), 'type' => 'oatfi_repayment']
//            );
//            $loan->invoice->trasactionLog()->save($log);
//        }


    }
}
