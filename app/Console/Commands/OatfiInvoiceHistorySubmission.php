<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\EmailLog;
use App\Models\MerchantApiKey;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\QBDatabaseModels\QuickbookPayment;
use App\Models\User;
use App\Models\UserOatfiConnect;
use App\Traits\OatfiConnect;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Models\QBDatabaseModels\QuickbookCustomer;

class OatfiInvoiceHistorySubmission extends Command
{
    use OatfiConnect;

    protected $signature = 'app:oatfi-invoice-history-submission {--company_id=}';
    protected $description = 'This command is used to submit invoice history to Oatfi for paid invoices only';

    public function handle()
    {
        $companyId = $this->option('company_id');
       
        $isCallUnderwritingFunction = false;
        $userId = null;

        // Retrieve QuickBooks customers based on company ID
        try {
            $quickbookCustomers = QuickbookCustomer::where('merchant_company_id', $companyId)->get();
          //  Log::info("Total customers found: " . $quickbookCustomers->count() . ' (Line: ' . __LINE__ . ')');
        } catch (\Exception $e) {
            Log::error('Error fetching customers for company ID: ' . $companyId . ' (Line: ' . __LINE__ . ') - ' . $e->getMessage());
            return;
        }

        foreach ($quickbookCustomers as $customer) { 
            if (empty($customer->email)) {
                Log::warning("Skipping customer ID {$customer->qb_customer_id} due to missing email (Line: " . __LINE__ . ")");
                continue;
            }
            $customerId = $customer->qb_customer_id; 
          //  Log::info("Processing customer ID: {$customerId} (Line: " . __LINE__ . ")");
            
            // Fetch HARVV invoices based on CustomerRef ID
            try {
                $harvvInvoices = QuickbookInvoice::where('customer_ref', $customer['email'])
                                                 ->where('merchant_company_id', $companyId)
                                                 ->get(); 
               // Log::info("Total invoices found for customer ID {$customerId}: " . $harvvInvoices->count() . ' (Line: ' . __LINE__ . ')');
            } catch (\Exception $e) {
                Log::error('Error fetching invoices for customer ID: ' . $customerId . ' (Line: ' . __LINE__ . ') - ' . $e->getMessage());
                continue;
            }
                       
            foreach ($harvvInvoices as $harvvInvoice) {
              //  Log::info("Processing invoice ID: {$harvvInvoice->id} (Line: " . __LINE__ . ")");
                $data = json_decode($harvvInvoice->json_data, true);
                
                if (!is_array($data)) {
                    Log::error("Invalid JSON data for invoice ID: {$harvvInvoice->id} (Line: " . __LINE__ . ")");
                    continue;
                }

                $isPaid = (isset($data['EInvoiceStatus']) && $data['EInvoiceStatus'] == 'Paid') ||
                          (isset($data['LinkedTxn']) && collect($data['LinkedTxn'])->contains('TxnType', 'Payment'));

                if ($isPaid) {
                  //  Log::info("Invoice ID {$harvvInvoice->id} payment status: " . ($isPaid ? 'Paid' : 'Unpaid') . ' (Line: ' . __LINE__ . ')');

                    $txn_date = null;

                    // Find payment date from LinkedTxn if available
                    if (isset($data['LinkedTxn']) && is_array($data['LinkedTxn'])) {
                        foreach ($data['LinkedTxn'] as $txn) {
                            if (isset($txn['TxnType'])) {
                            if ($txn['TxnType'] == 'Payment') { 
                                try {
                                    $paymentObj = QuickbookPayment::where('merchant_company_id', $companyId)
                                                                  ->where('qb_payment_id', $txn['TxnId'])
                                                                  ->first();  
                                    
                                    if ($paymentObj) {
                                        $txn_date = $paymentObj->txn_date;
                                      //  Log::info("Payment date found for invoice ID {$harvvInvoice->id}: {$txn_date} (Line: " . __LINE__ . ")");
                                        break;
                                    } else {
                                        Log::warning("No payment object found for Txn ID: {$txn['TxnId']} (Line: " . __LINE__ . ")");
                                    }
                                } catch (\Exception $e) {
                                    Log::error("Error processing payment for invoice ID {$harvvInvoice->id} - " . $e->getMessage() . ' (Line: ' . __LINE__ . ')');
                                }
                            }else {
                                Log::warning("Invalid transaction type: " . $txn['TxnType'] . ' (Line: ' . __LINE__ . ')');
                            }
                         } 
                        }
                    }

                    // Submit to Oatfi if txn_date is available
                    if ($txn_date) {
                        try {
                            $invoiceId = \Illuminate\Support\Str::uuid();
                            $oatfiConnect = UserOatfiConnect::where('company_id', $companyId)->first();
                            $oatfiConnectCustomer = UserOatfiConnect::where('company_id', $customer->customer_company_id)->first();

                            $userId = $oatfiConnect['user_id'];

                            if ($oatfiConnect && $oatfiConnectCustomer) {
                                $createOatfi = $this->createOatfiInvoiceHistory(
                                    $invoiceId,
                                    $harvvInvoice,
                                    $oatfiConnect['oatfi_business_id'],
                                    $oatfiConnectCustomer['oatfi_business_id'],
                                    $txn_date
                                );
                                
                                if (isset($createOatfi->invoices[0]->externalId)) {
                                    $harvvInvoice->oatfi_id = $createOatfi->invoices[0]->externalId;
                                    $harvvInvoice->oatfi_json_response = json_encode($createOatfi);
                                    $harvvInvoice->oatfi_sync_status = 1;
                                    $harvvInvoice->save();
                                   // Log::info("Oatfi sync successful for invoice ID {$harvvInvoice->id} (Line: " . __LINE__ . ")");
                                } else {
                                    Log::error('Error submitting to Oatfi for invoice ID: ' . $harvvInvoice->id . ' (Line: ' . __LINE__ . ')');
                                }
                            } else {
                                Log::warning("Oatfi connection missing for company ID: {$companyId} or customer company ID: {$customer->customer_company_id} (Line: " . __LINE__ . ")");
                            }
                        } catch (\Exception $e) {
                            Log::error("Error submitting to Oatfi for invoice ID {$harvvInvoice->id} - " . $e->getMessage() . ' (Line: ' . __LINE__ . ')');
                        }
                    } else {
                       // Log::info('Payment not found for invoice ID: ' . $harvvInvoice->id . ' (Line: ' . __LINE__ . ')');
                    }

                    $isCallUnderwritingFunction = true;
                }
            }
        }

        // Call underwriting function if needed
        if ($isCallUnderwritingFunction) {
            try {
                $company = Company::findOrFail($companyId);
               // Log::info("Calling underwriting function for company ID: {$companyId} (Line: " . __LINE__ . ")");
                $result = $this->checkUnderwritingStatus($company->oatfi_info->oatfi_business_id);
               // Log::info("Underwriting API response: " . json_encode($result) . ' (Line: ' . __LINE__ . ')');

                if (isset($result->status)) {
                    $oatfi_underwriting = $company->oatfi_underwriting ?: new \App\Models\UnderWritingStatus();
                    $oatfi_underwriting->user_id = $userId;
                    $oatfi_underwriting->company_id = $company->id;
                    $oatfi_underwriting->creditLimit_cents = $result->creditLimit ?? 0;
                    $oatfi_underwriting->status = $result->status ?? '';
                    $oatfi_underwriting->save();

                  //  Log::info('Underwriting hit for company - ' . $companyId . ' (Line: ' . __LINE__ . ')');
                }
            } catch (\Exception $e) {
                Log::error('Error calling underwriting function for company ID: ' . $companyId . ' - ' . $e->getMessage() . ' (Line: ' . __LINE__ . ')');
            }
        }

      //  Log::info("Completed OatfiInvoiceHistorySubmission for Company ID: {$companyId} (Line: " . __LINE__ . ")");
    }
}
