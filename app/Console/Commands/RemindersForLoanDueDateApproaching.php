<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OatfiInvoiceLoanDetail;
use App\Traits\OatfiConnect;
use App\Traits\CustomerIo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class RemindersForLoanDueDateApproaching extends Command
{
    use OatfiConnect,CustomerIo;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:reminders-for-loan-due-date-approaching';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is used to send events to customerio for loan due date reminders';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $today = Carbon::now();

        OatfiInvoiceLoanDetail::whereNotNull('transferId')
            ->where('dueDate', '>=', $today)
            ->where('customer_repayment_status', '=', 0)
            ->whereIn('status', ['ACTIVE', 'DELINQUENT'])
            ->chunk(100, function ($loans) use ($today) {
                // Process each chunk of loans here
                foreach ($loans as $loan) {
                    if ($loan->invoice) {
                        $dueDate = Carbon::parse($loan->dueDate);
                        $daysDifference = $dueDate->diffInDays($today);
                        if ($dueDate->isSameDay($today) || ($dueDate->isAfter($today) && $daysDifference <= 7)) {
                        if (in_array($daysDifference, [0, 1, 4, 7])) {
                            $invoice = $loan->invoice;
                                try{
                                    $attributesArray = ['buyer_user_id' => $invoice->customer->id, 'buyer_email' => $invoice->customer->email, 'buyer_company_id' => $invoice->customer_company->id, 'buyer_company_name' => $invoice->customer_company->company_name,'seller_company_id' => $invoice->merchant_company->id,'seller_company_name' => $invoice->merchant_company->company_name,'seller_user_id' => $invoice->merchant->id, 'seller_email' => $invoice->merchant->email, 'invoice_id' => $invoice->id,'invoice_harvv_id' => $invoice->harvv_linked_id, 'original_principal_balance' => $loan->originalPrincipalBalance, 'fee_balance' => $loan->outstandingBalance_feeBalance, 'total_balance' => $loan->outstandingBalance_totalBalance,'payment_link' => $invoice->payment_link, 'due_date' => $loan->dueDate, 'merchant_to_cover_fees'=>$invoice->merchant_to_cover_fees,'duration_days' => $invoice->oatfi_invoice->duration_days, 'days_difference' => $daysDifference];
                                    $customerIoResponse = $this->trackEvent($invoice->customer->id, 'due_date_approaching', $attributesArray);
                                }catch(\Exception $e){
                                    Log::error('Error while tracking customerio event for loan due_date reminders', [
                                        'loan_id' => $loan->id,
                                        'invoice_id' => $invoice->id,
                                        'error' => $e->getMessage(),
                                        'trace' => $e->getTraceAsString()
                                    ]);
                                }
                        }
                    }
                    }
                }
            });
    }
}
