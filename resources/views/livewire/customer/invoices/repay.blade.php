<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\UserStripeAccountDetail;
use App\Traits\OatfiConnect;
use Stripe\Stripe;
use App\Jobs\MerchantFundTransfer;

new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\OatfiConnect;

    public $user;
    public $oatfi_invoice_loan;
    public $invoice_id;
    public $loanId;
    public $paymentMethods = [];
    public $selected_pm;

    public function mount($loanId)
    {
        $this->loanId = $loanId;
        $this->user = loggedInUser();
        $this->oatfi_invoice_loan = \App\Models\OatfiInvoiceLoanDetail::where('id', $loanId)->first();
    }

    public function repayNow()
    {
        $this->paymentMethods = \App\Models\StripeUserPaymentMethod::where('user_id', $this->user->id)->get();
    }
    //    public function repayNowprocess()
    //    {
    //        if (!empty($this->selected_pm)){
    //            $loan = $this->oatfi_invoice_loan;
    //            if ($loan->invoice){
    //                $invoice = $loan->invoice;
    //                $processLog[] = 'Star payment processing';
    //                $loanDetailoatfi = $this->getLoanOatfi($loan->loanId);
    //                if (isset($loanDetailoatfi->loanId)) {
    //                    $totalBalance = $loanDetailoatfi->outstandingBalance->totalBalance;
    //                    if ($totalBalance >0){
    //                        $paymentMethod = \App\Models\StripeUserPaymentMethod::where('user_id', $this->user->id)
    //                            ->where('id',$this->selected_pm)
    //                            ->first();
    //
    //                        if (!$paymentMethod){
    //                            $processLog[] = "Payment method not found.Please add payment method";
    //                        }else {
    //                            $processLog[] = 'processing your payment method ending with:'.$paymentMethod->last4;
    //                            /* create a charge */
    //                            $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));
    //
    //                            try {
    //                                $charge = $stripe->paymentIntents->create([
    //                                    'amount' => $totalBalance, // Amount in cents
    //                                    'currency' => 'usd',
    //                                    'customer' => $paymentMethod->stripe_customer_id,
    //                                    'payment_method' => $paymentMethod->stripe_payment_method,
    //                                    'off_session' => true,
    //                                    'confirm' => true,
    //                                    'confirmation_method' => 'automatic',
    //                                    'capture_method' => 'manual',
    //                                ]);
    //
    //                                if (!isset($charge->id)) {
    //                                    $processLog[] = "Cannot create payment token";
    //                                }else {
    //                                    $processLog[] = 'Payment token Created';
    //                                    // Assuming you have the Payment Intent ID stored, perhaps in your database
    //                                    $paymentIntentId = $charge->id;
    //
    //                                    $capturedIntent = $stripe->paymentIntents->capture($paymentIntentId);
    //
    //
    //                                    // You can check the capturedIntent status
    //                                    if ($capturedIntent->status === 'succeeded') {
    //                                        $processLog[] = 'Payment received.';
    //                                        $repaymentCustomeNew = new \App\Models\RepaymentCustomerLoanQPStripeTransaction();
    //                                        $repaymentCustomeNew->customer_user_id = $invoice->customer_user_id;
    //                                        $repaymentCustomeNew->invoice_id = $invoice->id;
    //                                        $repaymentCustomeNew->oatfi_invoice_loan_detail_id = $loan->id;
    //                                        $repaymentCustomeNew->stripe_payment_id = $capturedIntent->id;
    //                                        $repaymentCustomeNew->amount = centsToDollars($capturedIntent->amount,false);
    //                                        $repaymentCustomeNew->currency = $capturedIntent->currency;
    //                                        $repaymentCustomeNew->payment_method = $capturedIntent->payment_method;
    //                                        $repaymentCustomeNew->status = $capturedIntent->status;
    //                                        $repaymentCustomeNew->json_data = json_encode($capturedIntent);
    //                                        $repaymentCustomeNew->save();
    //
    //                                        $loan->customer_repayment_status=1;
    //                                        $loan->save();
    //                                        $invoice->customer_status = "PAID";
    //                                        $invoice->save();
    //                                        //$this->payTooatfiTransaction($totalBalance,$loan->id);
    //                                        $this->dispatch('alert_pop', 'success', 'You Financing has been paid successfully');
    //                                    } else {
    //                                        $repaymentCustomeNew = new \App\Models\RepaymentCustomerLoanQPStripeTransaction();
    //                                        $repaymentCustomeNew->customer_user_id = $invoice->customer_user_id;
    //                                        $repaymentCustomeNew->invoice_id = $invoice->id;
    //                                        $repaymentCustomeNew->oatfi_invoice_loan_detail_id = $loan->id;
    //                                        $repaymentCustomeNew->amount = centsToDollars($totalBalance,false);
    //                                        $repaymentCustomeNew->currency = 'usd';
    //                                        $repaymentCustomeNew->payment_method = $paymentMethod->stripe_payment_method;
    //                                        $repaymentCustomeNew->status = $capturedIntent->status;
    //                                        $repaymentCustomeNew->json_data = json_encode($capturedIntent);
    //                                        $repaymentCustomeNew->save();
    //                                        $processLog[] = "Payment failed :".@$capturedIntent->message;
    //                                        $this->dispatch('alert_pop', 'error', 'There was some issue.please check the log');
    //                                    }
    //                                }
    //                            } catch (\Stripe\Exception\ApiErrorException $e) {
    //                                $processLog[]= 'Error capturing payment: '.$e->getMessage();
    //                                $this->dispatch('alert_pop', 'error', 'There was some issue.please check the log');
    //                            }
    //                        }
    //                    }else{
    //                        if ($loanDetailoatfi->repaidAmount >0){
    //                            $processLog[] = "Loan already paid";
    //                            $this->dispatch('alert_pop', 'error', 'There was some issue.please check the log');
    //
    //                        }
    //                    }
    //                }
    //                else{
    //                    $processLog[] = "Loan not found from oatfi side";
    //                    $this->dispatch('alert_pop', 'error', 'There was some issue.please check the log');
    //                }
    //            }else{
    //                $processLog[] = "Invoice not found against loan";
    //                $this->dispatch('alert_pop', 'error', 'There was some issue.please check the log');
    //            }
    //
    //            $log = new \App\Models\TransactionLog(['logs_data' => json_encode($processLog)]);
    //            $invoice->trasactionLog()->save($log);
    //        }else{
    //            $this->dispatch('alert_pop', 'error', 'Please select a payment method to pay.');
    //        }
    //    }

    public function reloadData()
    {
        $this->invoice = Invoice::find($this->invoice_id);
        if (!$this->invoice) {
            $this->dispatch('alert_pop', 'error', 'No invoice found');
            $this->redirect(route('customer.invoices.index'));
        } else {
            $this->oatfi_invoice = $this->invoice->oatfi_invoice;
            if ($this->oatfi_invoice) {
                $this->duration = $this->oatfi_invoice->duration_days;
                $this->oatfi_invoice_terms = $this->invoice->oatfi_invoice_terms_conditions_last;
                $this->oatfi_invoice_loan = $this->invoice->oatfi_invoice_loan;
            }
        }
    }
}; ?>
<div>

    @include('layouts.includes.loader')
    @if ($this->oatfi_invoice_loan->repaidAmount < 1 && !empty(@$this->oatfi_invoice_loan->transferId))
        <div class="row">
            <hr>
            {{--            @foreach ($paymentMethods as $pm) --}}
            {{--                <div class="col-4"> --}}
            {{--                    <input type="radio" name="selected_pm" wire:model="selected_pm" value="{{$pm->id}}" id=""> --}}
            {{--                    {{$pm->card_brand}}<span>{{$pm->last4}}</span> --}}
            {{--                </div> --}}
            {{--            @endforeach --}}
        </div>
        <div class="row">
            <div class="col d-flex justify-content-end">
                @if (count($paymentMethods) < 1)
                    <a href="javascript:void(0)" wire:click="repayNow" class="btn btn-primary">Repay</a>
                @else
                    {{--                    <a href="javascript:void(0)" wire:click="repayNowprocess" class="btn btn-primary">Pay Now</a> --}}
                @endif
            </div>
        </div>
    @endif
</div>
