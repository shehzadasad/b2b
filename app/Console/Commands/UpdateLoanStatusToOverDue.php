<?php

namespace App\Console\Commands;

use App\Models\OatfiInvoiceLoanDetail;
use App\Traits\OatfiConnect;
use Carbon\Carbon;
use App\Traits\CustomerIo;
use Illuminate\Support\Facades\Log;
use Illuminate\Console\Command;

class UpdateLoanStatusToOverDue extends Command
{
    use OatfiConnect,CustomerIo;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-loan-status-to-over-due';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command will check if the customer has overdue loan and update the status to overdue';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::now();

        OatfiInvoiceLoanDetail::whereNotNull('transferId')
            ->where('dueDate', '<=', $today)
            ->where('customer_repayment_status', '=', 0)
            ->whereIn('status', ['ACTIVE', 'DELINQUENT'])
            ->chunk(100, function ($loans) use ($today){
                // Process each chunk of loans here
                foreach ($loans as $loan) {
                    if ($loan->invoice) {

                        $dueDate = Carbon::parse($loan->dueDate);
                        $daysDifference = $dueDate->diffInDays($today);

                        $invoice = $loan->invoice;
                        $loanDetailoatfi = $this->getLoanOatfi($loan->loanId);
                        if (isset($loanDetailoatfi->loanId)) {
                            echo "Processing Loan ID: " . $loan->id . "\n";
                            $totalBalance = $loanDetailoatfi->outstandingBalance->totalBalance ?? 0;

                            if ($totalBalance > 0) {
                                $overdue = true;

                                if ($invoice->customerRepayment) {
                                    $repaymentStatus = $invoice->customerRepayment->status;
                                    if (in_array($repaymentStatus, ["processing", "verified"])) {
                                        $overdue = false;
                                    }
                                }

                                if ($overdue) {
                                    $invoice->customer_status = "Payment Overdue";

                                    if($daysDifference == 1){
                                        try{
                                            $late_fee_application_date = Carbon::parse($loan->dueDate)->addDays(4);
                                            $first_late_fee = (float)$invoice->total_amount * 0.02;

                                            $attributesArray = ['buyer_user_id' => $invoice->customer->id, 'buyer_email' => $invoice->customer->email, 'buyer_company_id' => $invoice->customer_company->id, 'buyer_company_name' => $invoice->customer_company->company_name,'seller_company_id' => $invoice->merchant_company->id,'seller_company_name' => $invoice->merchant_company->company_name,'seller_user_id' => $invoice->merchant->id, 'seller_email' => $invoice->merchant->email, 'invoice_id' => $invoice->id,'invoice_harvv_id' => $invoice->harvv_linked_id, 'late_fee_application_date' => $late_fee_application_date, 'first_late_fee' => $first_late_fee];
                                            $customerIoResponse = $this->trackEvent($invoice->customer->id, 'invoice_overdue', $attributesArray);
                                        }catch(\Exception $e){
                                            Log::error('Error while tracking customerio event for loan due_date overdue', [
                                                'loan_id' => $loan->id,
                                                'invoice_id' => $invoice->id,
                                                'error' => $e->getMessage(),
                                                'trace' => $e->getTraceAsString()
                                            ]);
                                        }
                                    }
                                }
                            } else {
                                $invoice->customer_status = "Paid";
                            }

                            $invoice->save();
                        }
                    }
                }
            });
    }
}
