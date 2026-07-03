<?php

namespace App\Console\Commands;

use App\Models\InvoiceOatfiFeeConfiguration;
use App\Models\OatfiInvoiceLoanDetail;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Console\Command;
use App\Traits\OatfiConnect;
use App\Traits\CustomerIo;

use Illuminate\Support\Facades\Log;

class QPLateFeeForLoan extends Command
{
    use OatfiConnect,CustomerIo;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:q-p-late-fee-for-loan';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command will calculate QP the late fee for the loan';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        \Illuminate\Support\Facades\Log::info('Calculating QP late fee for the loan');
            
        $this->info('Calculating QP late fee for the loan');
        OatfiInvoiceLoanDetail::whereIn('status', ['ACTIVE', 'DELINQUENT'])
            ->where('dueDate', '<', Carbon::now())
            ->chunk(100, function ($loanDetails) {
                foreach ($loanDetails as $loanDetail) {
                    if ($loanDetail->loanId) {
                        $loanDetailoatfi = $this->getLoanOatfi($loanDetail->loanId);

                        if (isset($loanDetailoatfi->loanId)) {
                            if ($loanDetailoatfi->outstandingBalance->totalBalance > 0) {
                                if (Carbon::now() >= Carbon::parse($loanDetail->dueDate)->addDays(4)) {
                                    $this->addFourDaysFee($loanDetail, $loanDetailoatfi);
                                }

                            }

                        }
                    }
                }

            });
    }


    private function addFourDaysFee($loanDetail, $loanDetailoatfi)
    {
        // Add 4 days fee
        $checkLastLateFee = InvoiceOatfiFeeConfiguration::where('invoice_id', $loanDetail->invoice_id)
            ->where('type', InvoiceOatfiFeeConfiguration::TYPE['harvv_late_fee'])
            ->orderBy('id', 'desc')
            ->first();

        $principalBalance = round($loanDetailoatfi->outstandingBalance->principalBalance / 100, 2);
        $repaidAmount = round($loanDetailoatfi->repaidAmount / 100, 2);
        if ($repaidAmount > 0) {
            $principalBalance = $principalBalance - $repaidAmount;
        }

        if (!$checkLastLateFee) {
            $new = new InvoiceOatfiFeeConfiguration();
            $new->on_amount = $principalBalance;
            $new->invoice_id = $loanDetail->invoice_id;
            $new->title = 'Harvv 4th Day Late Fee';
            $new->applied_as = "%";
            $new->value = '2';
            $new->fee_date = Carbon::parse($loanDetail->dueDate)->addDays(4);

            $new->type = InvoiceOatfiFeeConfiguration::TYPE['harvv_late_fee'];
            $new->amount = round($new->on_amount * 2 / 100, 2);
            $new->repaid_amount = $repaidAmount;
            $new->save();

            /* customerio process */
            $invoice = Invoice::findOrFail((int)$loanDetail->invoice_id);
            try {
                $total = $invoice->harvvLateFees->total_amount;
                if($invoice->direct_payment_fee_by === 'customer'){
                    $total += (int)$loanDetail->outstandingBalance_totalBalance;
                }else{
                    $total += (int)$loanDetail->originalPrincipalBalance;
                }

                $future_expected_late_fee = $invoice->harvvLateFees->total_amount * 0.01;
                $future_expected_due_date = Carbon::parse($new->fee_date)->addDays(7);

                $customer_company_emails = $invoice->customer_company->users->filter()->pluck('email');
                $seller_company_emails = $invoice->merchant_company->users->filter()->pluck('email');

                $attributesArray = ['buyer_user_id' => $invoice->customer->id, 'buyer_email' => $invoice->customer->email, 'buyer_company_id' => $invoice->customer_company->id, 'buyer_company_name' => $invoice->customer_company->company_name,'seller_user_id' => $invoice->merchant->id,'seller_email' => $invoice->merchant->email, 'seller_company_id' => $invoice->merchant_company->id, 'seller_company_name' => $invoice->merchant_company->company_name, 'invoice_id' => $loanDetail->invoice_id, 'late_fee_amount' =>$new->amount, 'title' => $new->title, 'applied_as' => $new->applied_as, 'value' => $new->value, 'fee_date' => $new->fee_date, 'invoice_loan_details_total ' => $total, 'total_late_fee' => $invoice->harvvLateFees->total_amount, 'future_expected_late_fee' => $future_expected_late_fee, 'future_expected_due_date' => $future_expected_due_date, 'invoice_harvv_id' => $invoice->harvv_linked_id, 'buyer_company_emails' => $customer_company_emails, 'seller_company_emails' => $seller_company_emails];
    
                $customerIoResponse = $this->trackEvent($invoice->customer->id, 'late_fee_applied', $attributesArray);
            } catch (\Exception $exception) {
                \Illuminate\Support\Facades\Log::error('Error while tracking late_fee_applied  in customer.io - ' . $exception->getMessage());
            }

            $this->addFourDaysFee($loanDetail, $loanDetailoatfi);

        } else {
            $checkLastLateFeeDate = Carbon::parse($checkLastLateFee->fee_date);
            while ($checkLastLateFeeDate->addDays(7) < Carbon::now()) {
                $new = new InvoiceOatfiFeeConfiguration();
                $this->info('fee amount:' . $checkLastLateFee->amount + $checkLastLateFee->amount);
                $new->on_amount = round(($checkLastLateFee->on_amount - $repaidAmount) + $checkLastLateFee->amount, 2);
                $new->invoice_id = $loanDetail->invoice_id;
                $new->title = 'Harvv 7th Day Late Fee';
                $new->applied_as = "%";
                $new->value = '1';
                $new->fee_date = Carbon::parse($checkLastLateFeeDate);
                $new->type = InvoiceOatfiFeeConfiguration::TYPE['harvv_late_fee'];
                $new->amount = round($new->on_amount * 1 / 100, 2);
                $new->repaid_amount = $repaidAmount;
                $new->save();

                /* customerio process */
                $invoice = Invoice::findOrFail((int)$loanDetail->invoice_id);
                try {
                    $total = $invoice->harvvLateFees->total_amount;
                    if($invoice->direct_payment_fee_by === 'customer'){
                        $total += (int)$loanDetail->outstandingBalance_totalBalance;
                    }else{
                        $total += (int)$loanDetail->originalPrincipalBalance;
                    }

                    $future_expected_late_fee = $invoice->harvvLateFees->total_amount * 0.01;
                    $future_expected_due_date = Carbon::parse($new->fee_date)->addDays(7);

                    $customer_company_emails = $invoice->customer_company->users->filter()->pluck('email');
                    $seller_company_emails = $invoice->merchant_company->users->filter()->pluck('email');

                    $attributesArray = ['buyer_customer_id' => $invoice->customer->id, 'buyer_user_email' => $invoice->customer->email, 'buyer_company_id' => $invoice->customer_company->id, 'buyer_company_name' => $invoice->customer_company->company_name,'seller_user_id' => $invoice->merchant->id,'seller_email' => $invoice->merchant->email, 'seller_company_id' => $invoice->merchant_company->id, 'seller_company_name' => $invoice->merchant_company->company_name, 'invoice_id' => $loanDetail->invoice_id, 'late_fee_amount' =>$new->amount, 'title' => $new->title, 'applied_as' => $new->applied_as, 'value' => $new->value, 'fee_date' => $new->fee_date, 'invoice_loan_details_total ' => $total, 'total_late_fee' => $invoice->harvvLateFees->total_amount, 'future_expected_late_fee' => $future_expected_late_fee, 'future_expected_due_date' => $future_expected_due_date, 'invoice_harvv_id' => $invoice->harvv_linked_id, 'buyer_company_emails' => $customer_company_emails, 'seller_company_emails' => $seller_company_emails];
    
                    $customerIoResponse = $this->trackEvent($invoice->customer->id, 'late_fee_applied', $attributesArray);
                } catch (\Exception $exception) {
                    \Illuminate\Support\Facades\Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                }

                $checkLastLateFee = $new;
                $checkLastLateFeeDate = Carbon::parse($new->fee_date);
            }
        }
    }
}
