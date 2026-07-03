<?php

namespace App\Console\Commands;

use App\Models\OatfiInvoiceLoanDetail;
use App\Traits\OatfiConnect;
use Illuminate\Console\Command;

class UpdatePendingLoanStatusAndTransferId extends Command
{
    use OatfiConnect;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-pending-loan-status-and-transfer-id';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command will update transaction status and transfer id for pending loans';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        OatfiInvoiceLoanDetail::chunk(100, function ($loanDetails) {
            foreach ($loanDetails as $loanDetail) {
                if (empty($loanDetail->transferId)) {
                    $oatifiLoanDetail = $this->getLoanOatfi($loanDetail->loanId);
                   if (isset($oatifiLoanDetail->transferId)){
                       $loanDetail->status = @$oatifiLoanDetail->status;
                       $loanDetail->transferId = $oatifiLoanDetail->transferId;
                       $loanDetail->save();
                   }
                }
            }
        });
    }
}
