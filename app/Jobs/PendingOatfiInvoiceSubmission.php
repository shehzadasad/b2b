<?php

namespace App\Jobs;

use App\Models\QBDatabaseModels\QuickbookPayment;
use App\Models\User;
use App\Models\UserOatfiConnect;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Traits\OatfiConnect;

class PendingOatfiInvoiceSubmission implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, OatfiConnect;

    protected $userId;

    /**
     * Create a new job instance.
     */
    public function __construct($userId)
    {
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     */
    public function handle()
    {
        Log::info('Job started - PendingOatfiInvoiceSubmission for user: '.$this->userId);
        $user = User::where('id',$this->userId)->first();
        if (!$user) {
            Log::error('User not found with ID: ' . $this->userId);
            return true;
        }
        $company = $user->company();
        //$email = 'John@Melton.com';
        $emailToSearch = $user['email'];
        $invoicesExist = QuickbookInvoice::where(function($query) use ($emailToSearch) {
            $query->where('bill_email', $emailToSearch)  // Check if exactly matches single email
                  ->orWhereRaw("FIND_IN_SET(?, REPLACE(bill_email, ' ', ''))", [$emailToSearch]); // Check if present in comma-separated list
        })
        ->where('oatfi_sync_status', 0)
            ->where('merchant_company_id','<>',$company->id)
        ->get();
        if($invoicesExist){
            foreach($invoicesExist as $invoice){
                $invoiceId = \Illuminate\Support\Str::uuid();
                $oatfiConnect = UserOatfiConnect::where('company_id',$invoice['merchant_company_id'])->first();
                $oatfiConnectCustomer = UserOatfiConnect::where('company_id',$company->id)->first();
                if($oatfiConnect && $oatfiConnectCustomer) {

                    $data = json_decode($invoice['json_data'], true);

                    $paymentId = null;
                    $txn_date = null;
                    if (isset($data['LinkedTxn'])) {
                        if (is_array($data['LinkedTxn']) && isset($data['LinkedTxn'][0]) && is_array($data['LinkedTxn'][0])) {
                            // Handle array of transactions
                            foreach ($data['LinkedTxn'] as $txn) {
                                if (isset($txn['TxnType']) && $txn['TxnType'] === 'Payment') {
                                    $paymentId = $txn['TxnId'];
                                    // Process the paymentId or add additional logic here
                                }
                            }
                        } else if (is_array($data['LinkedTxn']) && isset($data['LinkedTxn']['TxnType'])) {
                            // Handle single transaction
                            if ($data['LinkedTxn']['TxnType'] === 'Payment') {
                                $paymentId = $data['LinkedTxn']['TxnId'];
                                // Process the paymentId or add additional logic here
                            }
                        }
                    }

                    if (!empty($paymentId)) {
                        /* fetch payment date from QBO */
                        $paymentObj = QuickbookPayment::where('merchant_company_id', $invoice->merchant_company_id)->where('qb_payment_id', $paymentId)->first();
                        if ($paymentObj) {
                            $txn_date = $paymentObj->txn_date;
                        }
                    } else {
                        Log::info('paymentId not found yet.');
                    }

                    if ($txn_date != null) {
                        $createOatfi = $this->createOatfiInvoiceHistory($invoiceId, $invoice, $oatfiConnect['oatfi_business_id'], $oatfiConnectCustomer['oatfi_business_id'],$txn_date);
                        if (isset($createOatfi->invoices)) {
                            if (isset($createOatfi->invoices[0]->externalId)) {
                                $invoice->oatfi_id = $createOatfi->invoices[0]->externalId;
                                $invoice->oatfi_json_response = json_encode($createOatfi);
                                $invoice->oatfi_sync_status = 1;
                                $invoice->customer_company_id = $company->id;
                                $invoice->save();
                            } else {
                                Log::error('There is some issue. Please try again later.');
                            }
                        } else {
                            if (isset($createOatfi->message)) {
                                Log::error('There is some issue. Please try again later - ' . $createOatfi->message[0]);
                            } else {
                                Log::error('There is some issue. Please try again later2.');
                            }
                        }
                    }
                }
            }
        }

        Log::info('Job completed - PendingOatfiInvoiceSubmission for user: '.$this->userId);
        return true;
    }
}
