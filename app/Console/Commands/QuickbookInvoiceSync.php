<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\EmailLog;
use App\Models\User;
use App\Models\UserOatfiConnect;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use QuickBooksOnline\API\Core\OAuth\OAuth2\OAuth2AccessToken;
use QuickBooksOnline\API\DataService\DataService;
use App\Models\UserQuickbookConnect;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\Report;
use App\Models\MerchantApiKey;
use App\Traits\OatfiConnect;
use App\Traits\QuickbookConnect;

use App\Mail\CustomerOnboardingInvitationEmail;
use Illuminate\Support\Facades\Mail;
use QuickBooksOnline\API\ReportService\ReportName;
use QuickBooksOnline\API\ReportService\ReportService;
use App\Traits\SlackNotification;

class QuickbookInvoiceSync extends Command
{

    use OatfiConnect, QuickbookConnect, SlackNotification;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:quickbook-invoice-sync {--company_id=} {--mID=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command is used to sync quickbooks invoicing data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $companyId = $this->option('company_id');
        $mId = $this->option('mID');

        $startDate = '2015-01-01';

        $allInvoices = null;
        Log::info('QuickbookInvoiceSync command started with companyId: ' . $companyId . ' and mID: ' . $mId);
        // check for token and update as per refresh token
        $response = $this->quickbookInitialization($companyId, $mId);
        $dataServiceObj = null;
        $quickbook_connect_obj = null;
        if ($response) {
            $dataServiceObj = $response[1];
            $quickbook_connect_obj = $response[0];
        } else {
            exit();
        }
        $userId = $quickbook_connect_obj->user_id;
        if ($dataServiceObj) {
            // sync data in chunks

            $pullReport = $this->processReport($dataServiceObj, $companyId, $userId);




            $invoices = $this->pullQuickbookInvoices($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($invoices)) {
                foreach ($invoices as $invoice) {
                    $response = $this->addQuickbookInvoiceToQBODatabase($companyId, $userId, $invoice);
                    Log::info('200 ok invoice created in QB database having quickbook id - ' . $invoice->Id . ' having association with userId - ' . $userId);
                }
            }*/



            $customers = $this->pullQuickbookCustomers($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($customers)) {
                foreach ($customers as $customer) {
                    $response = $this->addCustomerToQBODatabase($companyId, $userId, $customer);
                    Log::info('200 ok customer created in QB database having quickbook id - ' . $customer->Id . ' having association with userId - ' . $userId);
                }
            }*/


           $vendors = $this->pullQuickbookVendors($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($vendors)) {
                foreach ($vendors as $vendor) {
                    $response = $this->addVendorToQBODatabase($companyId, $userId, $vendor);
                    Log::info('200 ok vendor created in QB database having quickbook id - ' . $vendor->Id . ' having association with userId - ' . $userId);
                }
            }*/

           $journals = $this->pullQuickbookJournals($dataServiceObj, $startDate);

            if (!empty($journals)) {
                foreach ($journals as $journal) {
                    $response = $this->addJournalToQBODatabase($companyId, $userId, $journal);
                    Log::info('200 ok journal created in QB database having quickbook id - ' . $journal->Id . ' having association with userId - ' . $userId);
                }
            }

            $bills = $this->pullQuickbookBills($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($bills)) {
                foreach ($bills as $bill) {
                    $response = $this->addBillToQBODatabase($companyId, $userId, $bill);
                    Log::info('200 ok bill created in QB database having quickbook id - ' . $bill->Id . ' having association with userId - ' . $userId);
                }
            }*/

            $payments = $this->pullQuickbookPayments($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($payments)) {
                foreach ($payments as $payment) {
                    $response = $this->addQuickbookPaymentToQBODatabase($companyId, $userId, $payment);
                    Log::info('200 ok payment created in QB database having quickbook id - ' . $payment->Id . ' having association with userId - ' . $userId);
                }
            }*/

           $sales_receipt = $this->pullQuickbookSalesReceipt($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($sales_receipt)) {
                foreach ($sales_receipt as $sr) {
                    $response = $this->addQuickbookSaleReceiptToQBODatabase($companyId, $userId, $sr);
                    Log::info('200 ok sales receipt created in QB database having quickbook id - ' . $sr->Id . ' having association with userId - ' . $userId);
                }
            }*/

           $credit_memos = $this->pullQuickbookCreditMemos($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($credit_memos)) {
                foreach ($credit_memos as $memo) {
                    $response = $this->addQuickbookCreditMemoToQBODatabase($companyId, $userId, $memo);
                    Log::info('200 ok credit memo created in QB database having quickbook id - ' . $memo->Id . ' having association with userId - ' . $userId);
                }
            }*/

            $accounts = $this->pullQuickbookAccounts($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($accounts)) {
                foreach ($accounts as $account) {
                    $response = $this->addQuickbookAccountToQBODatabase($companyId, $userId, $account);
                    Log::info('200 ok account created in QB database having quickbook id - ' . $account->Id . ' having association with userId - ' . $userId);
                }
            }*/

            $taxes = $this->pullQuickbookTaxes($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($taxes)) {
                foreach ($taxes as $tax) {
                    $response = $this->addQuickbookTaxCodeToQBODatabase($companyId, $userId, $tax);
                    Log::info('200 ok tax created in QB database having quickbook id - ' . $tax->Id . ' having association with userId - ' . $userId);
                }
            }*/

           $items = $this->pullQuickbookItems($dataServiceObj,20,$userId,$quickbook_connect_obj);

            /*if (!empty($items) && is_array($items)) {
                foreach ($items as $item) {
                    $response = $this->addQuickbookItemToQBODatabase($companyId, $userId, $item);
                    Log::info('200 ok item created in QB database having quickbook id - ' . $item->Id . ' having association with userId - ' . $userId);
                }
            }*/


            $notificationMessage = 'QBO sync job executed for Company ID ' . $companyId . '. ' .
                'Total reports processed: ' . $pullReport . '. ' .
                'Total invoices processed: ' . sizeof(@$invoices) . '. ' .
                'Total customers processed: ' . sizeof(@$customers) . '. ' .
                'Total vendors processed: ' . sizeof(@$vendors) . '. ' .
                'Total journals processed: ' . sizeof(@$journals) . '. ' .
                'Total bills processed: ' . sizeof(@$bills) . '. ' .
                'Total payments processed: ' . sizeof(@$payments) . '. ' .
                'Total sales receipts processed: ' . sizeof(@$sales_receipt) . '. ' .
                'Total credit memos processed: ' . sizeof(@$credit_memos) . '. ' .
                'Total accounts processed: ' . sizeof(@$accounts) . '. ' .
                'Total taxes processed: ' . sizeof(@$taxes) . '. ' .
                'Total items processed: ' . sizeof(@$items) . '.';
                Log::info($notificationMessage);
          $this->customslackNotification($notificationMessage);


            try {
                $quickbook_connect_obj->status = 2;
                $quickbook_connect_obj->save();
             //   $this->customslackNotification('QuickbookInvoiceSync job executed successfully for Company ID ' . $companyId);
                Log::info('QuickbookInvoiceSync job executed successfully.');
            } catch (\Exception $e) {
              //  $this->customslackNotification('Error updating status for Company ID ' . $companyId);
                Log::error('Error updating status: ' . $e->getMessage());
            }
        }
    }

    public function processReport($dataObject, $companyId, $userId, $offset = 0, $limit = 20)
    {
        $total = $limit;
        $reportNames = [
            'GeneralLedger',
            'ProfitAndLoss',
            'BalanceSheet',
            'SalesByCustomerSummary',
            'TaxLiability',
            'InventoryValuationSummary'
        ];

        $startDate = '2015-01-01';
        $accountingMethod = 'Accrual';

        $accrual_values = ['GeneralLedger', 'ProfitAndLoss', 'BalanceSheet', 'SalesByCustomerSummary', 'InventoryValuationSummary'];
        while (true) {

            $reportNamesToProcess = array_slice($reportNames, $offset, $limit);
            if (empty($reportNamesToProcess)) {
                Log::info('All reports processed for companyId - ' . $companyId);
                return $total;
            }
            foreach ($reportNamesToProcess as $reportName) {
                if (in_array($reportName, $accrual_values)) {
                    $accountingMethod = 'Accrual';
                } else if ($reportName === 'TaxLiability') {
                    $accountingMethod = 'Cash';
                }
                $report = $this->pullQuickbookReports($dataObject, $reportName, $startDate, $accountingMethod);
                if (!empty($report)) {
                    $response = $this->addQuickbookReportToQBODatabase($companyId, $userId, $report, $accountingMethod, $reportName, $startDate);
                    /* post supplemental data file to oatfi */
                    if ($reportName == 'ProfitAndLoss' || $reportName == 'BalanceSheet') {
                        $json_response = json_encode($report, true);
                        $companyObject = Company::find($companyId);
                        $report_type = $reportName;
                        $response2 = $this->passSupplementalFilesData($companyObject->oatfi_info->oatfi_business_id, $report_type, $json_response);
                    }
                    Log::info('200 ok report created in QB database having quickbook id - ' . $reportName . ' having association with companyId - ' . $companyId);
                } else {
                    Log::info('Report - ' . $reportName . ' couldn\'t be fetched for companyId - ' . $companyId);
                }
            }
            $total += $limit;
            $offset += $limit;
            sleep(0.5);
        }
    }
    public function submitToOatfiInvoiceHistoryCheck($record, $object, $companyId, $userId)
    {
        $selectedEmails = explode(',', $record->BillEmail->Address);
        $userEmail = @$selectedEmails;
        $userFind = User::whereIn('email', $userEmail)->where('id', '<>', $userId)->first();
        if (!$userFind) {
            $apiKey = MerchantApiKey::where('company_id', $companyId)->where('status', 1)->first();
            $apiToken = null;
            if (!$apiKey) {
                /* CREATE API KEY */
                $new = new MerchantApiKey();
                $new->user_id = $userId;
                $new->company_id = $companyId;
                $new->api_key = generateUniqueKey();
                $new->save();

                $apiToken = $new->api_key;
            } else {
                $apiToken = $apiKey['api_key'];
            }

            //$userEmail = $record->BillEmail->Address;
            $selectedEmails = explode(',', $record->BillEmail->Address);

            $userEmail = @$selectedEmails[0]; //first will get email
            //$userEmail = 'saad@qisstpay.com';
            $registerUrl = url('register') . '?token=' . $apiToken;

            $emailLogExist = EmailLog::where('recipient_email', $userEmail)->first();
            if (!$emailLogExist) {
                //Mail::to($userEmail)->send(new CustomerOnboardingInvitationEmail($userEmail, $registerUrl)); //comment out as per instructions from Product
            }
        } else {

            /* submit to oatfi */
            $invoiceId = \Illuminate\Support\Str::uuid();
            $oatfiConnect = UserOatfiConnect::where('company_id', $companyId)->first();
            $oatfiConnectCustomer = UserOatfiConnect::where('company_id', $userFind->company()->id)->first();

            if ($oatfiConnect && $oatfiConnectCustomer) {

                $data = json_decode($object['json_data'], true);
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
                    $user = UserQuickbookConnect::where('company_id', $object['merchant_company_id'])->orderBy('id', 'DESC')->first();
                    if ($user) {
                        $response = $this->quickbookInitialization($object['merchant_company_id'], $user['mID']);
                        $result = $response[1];
                        if ($result) {
                            $quickbookPaymentResponse = $this->pullQuickbookPayment($result, $paymentId);
                            if ($quickbookPaymentResponse) {
                                $txn_date = $quickbookPaymentResponse->TxnDate;
                            }
                        }
                    }
                }
                if ($txn_date != null) {
                    $createOatfi = $this->createOatfiInvoiceHistory($invoiceId, $object, $oatfiConnect['oatfi_business_id'], $oatfiConnectCustomer['oatfi_business_id'], $txn_date);
                    if (isset($createOatfi->invoices)) {
                        if (isset($createOatfi->invoices[0]->externalId)) {
                            $object->oatfi_id = $createOatfi->invoices[0]->externalId;
                            $object->oatfi_json_response = json_encode($createOatfi);
                            $object->oatfi_sync_status = 1;
                            $object->save();
                        } else {
                            Log::error('There is some issue. Please try again later.');
                        }
                    } else {
                        if (isset($createOatfi->message)) {
                            Log::error('There is some issue. Please try again later - ' . $createOatfi->message);
                        } else {
                            Log::error('There is some issue. Please try again later2.');
                        }
                    }
                }
            }
        }
    }
}