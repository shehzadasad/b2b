<?php

namespace App\Traits;

use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\PendingInvoice;
use App\Models\QBDatabaseModels\QuickbookAccount;
use App\Models\QBDatabaseModels\QuickbookBill;
use App\Models\QBDatabaseModels\QuickbookBillLine;
use App\Models\QBDatabaseModels\QuickbookCreditMemo;
use App\Models\QBDatabaseModels\QuickbookItem;
use App\Models\QBDatabaseModels\QuickbookJournal;
use App\Models\QBDatabaseModels\QuickbookJournalEntryLineDetail;
use App\Models\QBDatabaseModels\QuickbookPayment;
use App\Models\QBDatabaseModels\QuickbookReport;
use App\Models\QBDatabaseModels\QuickbookSaleReceipt;
use App\Models\QBDatabaseModels\QuickbookTaxCode;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\Report;
use App\Models\User;
use App\Models\UserQuickbookConnect;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use QuickBooksOnline\API\DataService\DataService;
use QuickBooksOnline\API\ReportService\ReportName;
use QuickBooksOnline\API\ReportService\ReportService;
use QuickBooksOnline\API\Core\OAuth\OAuth2\OAuth2AccessToken;
use Illuminate\Support\Facades\Http;
use App\Models\QBDatabaseModels\QuickbookCustomer;
use App\Models\QBDatabaseModels\QuickbookVendor;
use Exception;
use App\Models\UserAddress;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use QuickBooksOnline\API\Facades\Payment;
use App\Models\InvoiceOatfiFeeConfiguration;
use App\Models\MerchantConfiguration;
use QuickBooksOnline\API\Facades\SalesTerm;

trait QuickbookConnect
{

    public function quickbookInitialization($companyId, $mID)
    {
        $quickbook_connect_obj = UserQuickbookConnect::where('company_id', $companyId)->orderBy('id', 'DESC')->first();
        if ($quickbook_connect_obj) {
            $timestamp = strtotime($quickbook_connect_obj['updated_at']);

            // Get the current Unix timestamp
            $currentTime = time();

            // Calculate the time difference in seconds
            $timeDifference = $currentTime - $timestamp;

            // Check if the time difference is greater than 50 minutes
            if ($timeDifference > 3000) {
                $dataServiceObj = $this->quickbookConfiguration($quickbook_connect_obj, true);
                $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
                try {
                    $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();

                    $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);
                    $quickbook_connect_obj->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                    $quickbook_connect_obj->access_token = $refreshedAccessTokenObj->getAccessToken();
                    $quickbook_connect_obj->save();

                    return array($quickbook_connect_obj, $dataServiceObj);
                } catch (\Exception $e) {
                    $errorMessage = $e->getMessage();
                    Log::error('Time is near less than 1 hour or greater than 50 minutes ERROR: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                    return null;
                }
            } else {
                $dataServiceObj = $this->quickbookConfiguration($quickbook_connect_obj);
                Log::info('Use same tokens');
                return array($quickbook_connect_obj, $dataServiceObj);
            }
            Log::info('all good.');
        } else {
            Log::info('user data not found in qp connect table');
        }
    }

    public function disconnectQuickbook($companyId, $mID)
    {
        $quickbook_connect_obj = UserQuickbookConnect::where('company_id', $companyId)->orderBy('id', 'DESC')->first();
        if ($quickbook_connect_obj) {
            try {
                $dataServiceObj = $this->quickbookConfiguration($quickbook_connect_obj, true);
                $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
                $revokeResult = $OAuth2LoginHelper->revokeToken($quickbook_connect_obj['refresh_token']);

                if (!$revokeResult) {
                    // Checking if there is a method to get detailed error information
                    if (method_exists($OAuth2LoginHelper, 'getLastError')) {
                        $lastError = $OAuth2LoginHelper->getLastError();
                        Log::error('quickbooks error - ' . $lastError);
                    }
                }
                return true;
            } catch (\Exception $exception) {
                Log::error('Error while disconnecting quickbooks account with company Id - ' . $quickbook_connect_obj['company_id'] . ' having exception - ' . $exception->getMessage());
                return false;
            }
        }
    }

    public function pullQuickbookCustomers($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allCustomers = [];

        while (true) {
            try {

                $query = "SELECT * FROM Customer STARTPOSITION $offset MAXRESULTS $limit";
                $customers = $dataServiceObj->Query($query);

                if (empty($customers)) {
                    Log::info('No more customers to fetch.');
                    break;
                } else {
                    foreach ($customers as $customer) {
                        $response = $this->addCustomerToQBODatabase($quickbook_connect['company_id'], $userId, $customer);
                        Log::info('200 ok customer created in QB database having quickbook id - ' . $customer->Id . ' having association with userId - ' . $userId);
                    }
                }

                $allCustomers = array_merge($allCustomers, $customers);

                $offset += $limit;
                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Customers: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }
        Log::info('All customers pulled successfully.');

        return $allCustomers;
    }

    public function pullQuickbookVendors($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allVendors = [];

        while (true) {
            try {
                $query = "SELECT * FROM Vendor STARTPOSITION $offset MAXRESULTS $limit";
                $vendors = $dataServiceObj->Query($query);
                if (empty($vendors)) {
                    Log::info('No more vendors to fetch.');
                    break;
                } else {
                    foreach ($vendors as $vendor) {
                        $response = $this->addVendorToQBODatabase($quickbook_connect['company_id'], $userId, $vendor);
                        Log::info('200 ok vendor created in QB database having quickbook id - ' . $vendor->Id . ' having association with userId - ' . $userId);
                    }
                }
                $allVendors = array_merge($allVendors, $vendors);

                $offset += $limit;
                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Vendors: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }

        Log::info('All vendors pulled successfully.');
        return $allVendors;
    }

    public function pullQuickbookItems($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allItems = [];

        while (true) {
            try {
                $query = "SELECT * FROM Item STARTPOSITION $offset MAXRESULTS $limit";
                $items = $dataServiceObj->Query($query);
                if (empty($items)) {
                    Log::info('No more items to fetch.');
                    break;
                } else {
                    foreach ($items as $item) {
                        $response = $this->addQuickbookItemToQBODatabase($quickbook_connect['company_id'], $userId, $item);
                        Log::info('200 ok item created in QB database having quickbook id - ' . $item->Id . ' having association with userId - ' . $userId);
                    }
                }
                $allItems = array_merge($allItems, $items);
                $offset += $limit;
                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Items: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }

        Log::info('All items pulled successfully.');
        return $allItems;
    }
    // public function pullQuickbookTaxes($dataServiceObj, $limit = 20)
    // {
    //     $offset = 1;
    //     $allTaxes = [];

    //     while (true) {
    //         try {
    //             $query = "SELECT * FROM TaxCode STARTPOSITION $offset MAXRESULTS $limit";
    //             $taxes = $dataServiceObj->Query($query);

    //             if (empty($taxes)) {
    //                 Log::info('No more taxes to fetch.');
    //                 break;
    //             }
    //             $allTaxes = array_merge($allTaxes, $taxes);
    //             $offset += $limit;
    //             sleep(0.5);
    //         } catch (\Exception $e) {
    //             Log::error('Error while pulling QBO Taxes: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
    //             break;
    //         }
    //     }

    //     Log::info('All taxes pulled successfully.');
    //     return $allTaxes;
    // }

    public function pullQuickbookTaxes($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allTaxes = [];

        while (true) {
            try {
                $query = "SELECT * FROM TaxCode STARTPOSITION $offset MAXRESULTS $limit";
                $taxes = $dataServiceObj->Query($query);

                if (empty($taxes)) {
                    Log::info('No more taxes to fetch.');
                    break;
                }

                foreach ($taxes as $tax) {
                    $taxSum = 0;

                    if (isset($tax->SalesTaxRateList) && !empty($tax->SalesTaxRateList->TaxRateDetail)) {
                        $taxRateDetails = $tax->SalesTaxRateList->TaxRateDetail;

                        $taxRateDetails = is_array($taxRateDetails) ? $taxRateDetails : [$taxRateDetails];

                        foreach ($taxRateDetails as $taxRate) {
                            $taxRateRef = $taxRate->TaxRateRef;
                            $taxRateQuery = "SELECT RateValue FROM TaxRate WHERE Id = '{$taxRateRef}'";
                            $taxRateResponse = $dataServiceObj->Query($taxRateQuery);
                            if (!empty($taxRateResponse) && isset($taxRateResponse[0]->RateValue)) {
                                $taxSum += (float)$taxRateResponse[0]->RateValue;
                            }
                        }

                        $tax->TaxRates = $taxSum;
                    } else {
                        Log::info('SalesTaxRateList is not set or empty for Tax ID: ' . $tax->Id);
                        $tax->TaxRates = null;
                    }
                    $response = $this->addQuickbookTaxCodeToQBODatabase($quickbook_connect['company_id'], $userId, $tax);
                    Log::info('200 ok tax created in QB database having quickbook id - ' . $tax->Id . ' having association with userId - ' . $userId);
                }

                $allTaxes = array_merge($allTaxes, $taxes);
                $offset += $limit;
                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Taxes: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }

        Log::info('All taxes pulled successfully.');
        return $allTaxes;
    }

    public function pullQuickbookAccounts($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allAccounts = [];

        while (true) {
            try {
                $query = "SELECT * FROM Account STARTPOSITION $offset MAXRESULTS $limit";
                $accounts = $dataServiceObj->Query($query);

                if (empty($accounts)) {
                    Log::info('No more accounts to fetch.');
                    break;
                } else {
                    foreach ($accounts as $account) {
                        $response = $this->addQuickbookAccountToQBODatabase($quickbook_connect['company_id'], $userId, $account);
                        Log::info('200 ok account created in QB database having quickbook id - ' . $account->Id . ' having association with userId - ' . $userId);
                    }
                }
                $allAccounts = array_merge($allAccounts, $accounts);
                $offset += $limit;
                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Accounts: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }

        Log::info('All accounts pulled successfully.');
        return $allAccounts;
    }

    public function pullQuickbookJournals($dataServiceObj, $startDate, $limit = 20)
    {
        $offset = 1;
        $allJournals = [];

        while (true) {
            try {
                $query = "SELECT * FROM JournalEntry WHERE Metadata.CreateTime >= '{$startDate}' STARTPOSITION $offset MAXRESULTS $limit";
                $journals = $dataServiceObj->Query($query);

                if (empty($journals)) {
                    Log::info('No more journals to fetch.');
                    break;
                }

                $allJournals = array_merge($allJournals, $journals);
                $offset += $limit;
                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Journals: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }

        Log::info('All journals pulled successfully.');
        return $allJournals;
    }

    public function pullQuickbookBills($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allBills = [];

        while (true) {
            try {
                $query = "SELECT * FROM Bill STARTPOSITION $offset MAXRESULTS $limit";
                $bills = $dataServiceObj->Query($query);
                if (empty($bills)) {
                    Log::info('No more bills to fetch.');
                    break;
                } else {
                    foreach ($bills as $bill) {
                        $response = $this->addBillToQBODatabase($quickbook_connect['company_id'], $userId, $bill);
                        Log::info('200 ok bill created in QB database having quickbook id - ' . $bill->Id . ' having association with userId - ' . $userId);
                    }
                }
                $allBills = array_merge($allBills, $bills);
                $offset += $limit;

                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Bills: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }

        Log::info('All bills pulled successfully.');
        return $allBills;
    }

    public function pullQuickbookPayments($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allPayments = [];

        while (true) {
            try {
                $query = "SELECT * FROM Payment STARTPOSITION $offset MAXRESULTS $limit";
                $payments = $dataServiceObj->Query($query);

                if (empty($payments)) {
                    Log::info('No more payments to fetch.');
                    break;
                } else {
                    foreach ($payments as $payment) {
                        $response = $this->addQuickbookPaymentToQBODatabase($quickbook_connect['company_id'], $userId, $payment);
                        Log::info('200 ok payment created in QB database having quickbook id - ' . $payment->Id . ' having association with userId - ' . $userId);
                    }
                }
                $allPayments = array_merge($allPayments, $payments);
                $offset += $limit;
                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Payments: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }

        Log::info('All payments pulled successfully.');
        return $allPayments;
    }

    public function pullQuickbookPayment($dataServiceObj, $paymentId)
    {
        try {
            /* retrieve specific payment */
            $payment = $dataServiceObj->FindById('Payment', $paymentId);
            return $payment;
        } catch (\Exception $e) {
            Log::error('Error while pulling QBO payment having ID: ' . $paymentId . ' having exception - ' . $e->getMessage() . ' Line No: ' . $e->getLine());
        }
    }

    public function pullQuickbookSalesReceipt($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allSalesReceipts = [];

        while (true) {
            try {
                $query = "SELECT * FROM SalesReceipt STARTPOSITION $offset MAXRESULTS $limit";
                $salesReceipts = $dataServiceObj->Query($query);

                if (empty($salesReceipts)) {
                    Log::info('No more sales receipts to fetch.');
                    break;
                } else {
                    foreach ($salesReceipts as $sr) {
                        $response = $this->addQuickbookSaleReceiptToQBODatabase($quickbook_connect['company_id'], $userId, $sr);
                        Log::info('200 ok sales receipt created in QB database having quickbook id - ' . $sr->Id . ' having association with userId - ' . $userId);
                    }
                }

                $allSalesReceipts = array_merge($allSalesReceipts, $salesReceipts);

                $offset += $limit;
                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Sales Receipt: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }

        Log::info('All sales receipts pulled successfully.');

        return $allSalesReceipts;
    }

    public function pullQuickbookCreditMemos($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allCreditMemos = [];

        while (true) {
            try {
                $query = "SELECT * FROM CreditMemo STARTPOSITION $offset MAXRESULTS $limit";
                $creditMemos = $dataServiceObj->Query($query);

                if (empty($creditMemos)) {
                    Log::info('No more credit memos to fetch.');
                    break;
                } else {
                    foreach ($creditMemos as $memo) {
                        $response = $this->addQuickbookCreditMemoToQBODatabase($quickbook_connect['company_id'], $userId, $memo);
                        Log::info('200 ok credit memo created in QB database having quickbook id - ' . $memo->Id . ' having association with userId - ' . $userId);
                    }
                }

                $allCreditMemos = array_merge($allCreditMemos, $creditMemos);

                $offset += $limit;
                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Credit Memos: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break;
            }
        }

        Log::info('All credit memos pulled successfully.');
        return $allCreditMemos;
    }

    public function pullQuickbookInvoices($dataServiceObj, $limit = 20, $userId, $quickbook_connect)
    {
        $offset = 1;
        $allInvoices = []; // Array to hold all fetched invoices
        while (true) {
            try {
                $query = "SELECT * FROM Invoice STARTPOSITION $offset MAXRESULTS $limit";
                $invoices = $dataServiceObj->Query($query);
                if (empty($invoices)) {
                    Log::info('No more invoices to fetch.');
                    break;
                } else {
                    foreach ($invoices as $invoice) {
                        $response = $this->addQuickbookInvoiceToQBODatabase($quickbook_connect['company_id'], $userId, $invoice);
                        Log::info('200 ok invoice created in QB database having quickbook id - ' . $invoice->Id . ' having association with userId - ' . $userId);
                    }
                }
                $allInvoices = array_merge($allInvoices, $invoices);
                $offset += $limit;

                sleep(0.5);
            } catch (\Exception $e) {
                Log::error('Error while pulling QBO Invoices: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                break; // Exit loop on error
            }
        }

        Log::info('All invoices pulled successfully.');

        return $allInvoices;
    }

    public function pullQuickbookReports($dataServiceObj, $reportName, $startDate, $accountingMethod)
    {
        $serviceContext = $dataServiceObj->getServiceContext();
        // Prep Data Services
        $reportService = new ReportService($serviceContext);
        if (!$reportService) {
            exit("Problem while initializing ReportService.\n");
        }
        $reportService->setStartDate($startDate);
        $reportService->setAccountingMethod($accountingMethod);

        $report = $reportService->executeReport($reportName);

        // Process and display report data
        if ($report) {
            echo "Report Name: " . $report->Header->ReportName . "\n";
            echo "Report Start Date: " . $report->Header->StartPeriod . "\n";
            echo "Report End Date: " . $report->Header->EndPeriod . "\n";

            return $report;

            // Display rows of the report
            /*foreach ($report->Rows as $row) {
                echo "Row: " . $row->RowType . "\n";
                echo "Row Name: " . $row->Name . "\n";
                echo "Row Value: " . $row->Value . "\n";
                // Access more properties as needed
            }*/
        } else {
            echo "Failed to fetch report data for $reportName.\n";
            Log::error('Error while pulling QBO Report: ' . $reportName);
            Log::error('Response received from QBO for report - ' . json_encode($report));
            return null;
        }
    }

    public function quickbookConfiguration($quickbook_connect_obj, $is_refresh = false)
    {
        $config = config('quickbook');
        $dataService = null;
        try {
            $config_array['auth_mode'] = 'oauth2';
            $config_array['ClientID'] = $config['client_id'];
            $config_array['ClientSecret'] = $config['client_secret'];
            if (!$is_refresh) {
                $config_array['accessTokenKey'] = $quickbook_connect_obj['access_token'];
            }

            $config_array['refreshTokenKey'] = $quickbook_connect_obj['refresh_token'];
            $config_array['QBORealmID'] = $quickbook_connect_obj['mID'];
            $config_array['baseUrl'] = $config['base_url'];

            $dataService = DataService::Configure($config_array);
        } catch (\Exception $e) {
            Log::error('Error creating dataservice configuration: ' . $e->getMessage());
        }

        return $dataService;
    }

    public function addCustomerToQBODatabase($companyId, $userId, $customer)
    {
        try {
            $isExist = QuickbookCustomer::where('merchant_company_id', $companyId)->where('qb_customer_id', $customer->Id)->first();
            if (!$isExist) {
                $new = new QuickbookCustomer();
            } else {
                $new = $isExist;
            }
            // Combine non-null name components into an array
            $nameComponents = array_filter([$customer->GivenName, $customer->MiddleName, $customer->FamilyName]);
            // Join the name components into a full name string
            $fullName = implode(' ', $nameComponents);

            $user = User::where('email', $customer->PrimaryEmailAddr?->Address)->first();
            $customerCompanyId = $user ? $user->company()->id : null;

            $new->user_id = $userId;
            $new->merchant_company_id = $companyId;
            $new->qb_customer_id = $customer->Id;
            $new->full_name = $fullName;
            $new->qb_status = $customer->Active;
            $new->phone = $customer->PrimaryPhone?->FreeFormNumber;
            $new->email = $customer->PrimaryEmailAddr?->Address;
            $new->balance = $customer->Balance;
            $new->qb_created_time = $customer->MetaData->CreateTime;
            $new->company_name = @$customer->CompanyName;
            $new->json_response = json_encode($customer, true);
            $new->customer_company_id = $customerCompanyId;
            $new->save();
        } catch (\Exception $e) {
            Log::error('Error while storing customer in QBDatabase - ' . $e->getMessage());
            return null;
        }
    }

    public function addVendorToQBODatabase($companyId, $userId, $vendor)
    {
        try {
            $isExist = QuickbookVendor::where('merchant_company_id', $companyId)->where('qb_vendor_id', $vendor->Id)->first();

            $vendorRecord = $isExist ? $isExist : new QuickbookVendor();
            // Combine non-null name components into an array
            $nameComponents = array_filter([$vendor->GivenName, $vendor->MiddleName, $vendor->FamilyName]);

            // Join the name components into a full name string
            $fullName = implode(' ', $nameComponents);

            $vendorRecord->user_id = $userId;
            $vendorRecord->merchant_company_id = $companyId;
            $vendorRecord->qb_vendor_id = $vendor->Id;
            $vendorRecord->full_name = $fullName;
            $vendorRecord->qb_status = $vendor->Active;
            $vendorRecord->phone = $vendor->PrimaryPhone?->FreeFormNumber;
            $vendorRecord->email = $vendor->PrimaryEmailAddr?->Address;
            $vendorRecord->balance = $vendor->Balance;
            $vendorRecord->currency_ref = $vendor->CurrencyRef;
            $vendorRecord->acct_num = $vendor->AcctNum;
            $vendorRecord->qb_created_time = $vendor->MetaData->CreateTime;
            $vendorRecord->company_name = @$vendor->CompanyName;
            $vendorRecord->json_response = json_encode($vendor, true);
            $vendorRecord->save();
        } catch (\Exception $e) {
            Log::error('Error while storing vendor in QBDatabase - ' . $e->getMessage());
        }
    }

    public function addJournalToQBODatabase($companyId, $userId, $journal)
    {
        try {
            $isExist = QuickbookJournal::where('merchant_company_id', $companyId)
                ->where('qb_journal_id', $journal->Id)
                ->first();

            $journalRecord = $isExist ? $isExist : new QuickbookJournal();

            $journalRecord->user_id = $userId;
            $journalRecord->merchant_company_id = $companyId;
            $journalRecord->qb_journal_id = $journal->Id;
            $journalRecord->doc_number = $journal->DocNumber;
            $journalRecord->txn_date = $journal->TxnDate;
            $journalRecord->private_note = $journal->PrivateNote;
            $journalRecord->currency_ref = $journal->CurrencyRef;
            $journalRecord->total_amount = $journal->TotalAmt;
            $journalRecord->qb_created_time = $journal->MetaData->CreateTime;
            $journalRecord->json_response = json_encode($journal, true);
            $journalRecord->save();

            if (sizeof($journal->Line) != 0) {
                foreach ($journal->Line as $qbline) {
                    $line = QuickbookJournalEntryLineDetail::where('qb_journal_id', $journal->Id)
                        ->where('qb_journal_line_id', $qbline->Id)
                        ->first() ?? new QuickbookJournalEntryLineDetail();

                    $line->user_id = $userId;
                    $line->merchant_company_id = $companyId;
                    $line->qb_journal_id = $journal->Id;
                    $line->qb_journal_line_id = $qbline->Id;
                    $line->line_num = $qbline->LineNum;
                    $line->description = $qbline->Description;
                    $line->amount = $qbline->Amount;
                    $line->posting_type = $qbline->JournalEntryLineDetail?->PostingType;
                    $line->account_ref = $qbline->JournalEntryLineDetail?->AccountRef;
                    $line->json_response = json_encode($qbline, true);
                    $line->save();
                }
            }
        } catch (\Exception $e) {
            Log::error('Error while storing journal in QBDatabase - ' . $e->getMessage());
        }
    }

    public function addBillToQBODatabase($companyId, $userId, $bill)
    {
        try {
            $isExist = QuickbookBill::where('merchant_company_id', $companyId)
                ->where('qb_bill_id', $bill->Id)
                ->first();

            $billRecord = $isExist ? $isExist : new QuickbookBill();

            $billRecord->user_id = $userId;
            $billRecord->merchant_company_id = $companyId;
            $billRecord->qb_bill_id = $bill->Id;
            $billRecord->txn_date = $bill->TxnDate;
            $billRecord->currency_ref = $bill->CurrencyRef;
            $billRecord->vendor_ref = $bill->VendorRef;
            $billRecord->private_note = $bill->PrivateNote;
            $billRecord->ap_account_ref = $bill->APAccountRef;
            $billRecord->total_amount = $bill->TotalAmt;
            $billRecord->sales_term_ref = $bill->SalesTermRef;
            $billRecord->due_date = $bill->DueDate;
            $billRecord->balance = $bill->Balance;
            $billRecord->json_response = json_encode($bill, true);
            $billRecord->save();
        } catch (\Exception $e) {
            Log::error('Error while storing bill in QBDatabase - ' . $e->getMessage());
        }
    }


    public function addQuickbookPaymentToQBODatabase($companyId, $userId, $payment)
    {
        try {
            $isExist = QuickbookPayment::where('merchant_company_id', $companyId)
                ->where('qb_payment_id', $payment->Id)
                ->first();

            $paymentRecord = $isExist ? $isExist : new QuickbookPayment();

            $paymentRecord->user_id = $userId;
            $paymentRecord->merchant_company_id = $companyId;
            $paymentRecord->qb_payment_id = $payment->Id;
            $paymentRecord->doc_number = $payment->DocNumber;
            $paymentRecord->txn_date = $payment->TxnDate;
            $paymentRecord->currency_ref = $payment->CurrencyRef;
            $paymentRecord->customer_ref = $payment->CustomerRef;
            $paymentRecord->deposit_to_account_ref = $payment->DepositToAccountRef;
            $paymentRecord->payment_method_ref = $payment->PaymentMethodRef;
            $paymentRecord->payment_ref_number = $payment->PaymentRefNum;
            $paymentRecord->total_amount = $payment->TotalAmt;
            $paymentRecord->process_payment = $payment->ProcessPayment == 'false' ? 0 : 1;
            $paymentRecord->qb_created_time = $payment->MetaData->CreateTime;
            $paymentRecord->json_response = json_encode($payment, true);
            $paymentRecord->save();
        } catch (\Exception $e) {
            Log::error('Error while storing payment in QBDatabase - ' . $e->getMessage());
        }
    }


    public function addQuickbookSaleReceiptToQBODatabase($companyId, $userId, $sr)
    {
        try {
            $isExist = QuickbookSaleReceipt::where('merchant_company_id', $companyId)
                ->where('qb_sr_id', $sr->Id)
                ->first();

            $saleReceipt = $isExist ? $isExist : new QuickbookSaleReceipt();

            $saleReceipt->user_id = $userId;
            $saleReceipt->merchant_company_id = $companyId;
            $saleReceipt->qb_sr_id = $sr->Id;
            $saleReceipt->doc_number = $sr->DocNumber;
            $saleReceipt->txn_date = $sr->TxnDate;
            $saleReceipt->currency_ref = $sr->CurrencyRef;
            $saleReceipt->customer_ref = $sr->CustomerRef;
            $saleReceipt->deposit_to_account_ref = $sr->DepositToAccountRef;
            $saleReceipt->payment_method_ref = $sr->PaymentMethodRef;
            $saleReceipt->payment_ref_number = $sr->PaymentRefNum;
            $saleReceipt->total_amount = $sr->TotalAmt;
            $saleReceipt->customer_memo = $sr->CustomerMemo;
            $saleReceipt->qb_created_time = $sr->MetaData->CreateTime;
            $saleReceipt->json_response = json_encode($sr, true);
            $saleReceipt->save();
        } catch (\Exception $e) {
            Log::error('Error while storing sale receipt in QBDatabase - ' . $e->getMessage());
        }
    }


    public function addQuickbookCreditMemoToQBODatabase($companyId, $userId, $memo)
    {
        try {
            $isExist = QuickbookCreditMemo::where('merchant_company_id', $companyId)
                ->where('qb_cm_id', $memo->Id)
                ->first();

            $creditMemo = $isExist ? $isExist : new QuickbookCreditMemo();

            $creditMemo->user_id = $userId;
            $creditMemo->merchant_company_id = $companyId;
            $creditMemo->qb_cm_id = $memo->Id;
            $creditMemo->doc_number = $memo->DocNumber;
            $creditMemo->txn_date = $memo->TxnDate;
            $creditMemo->currency_ref = $memo->CurrencyRef;
            $creditMemo->customer_ref = $memo->CustomerRef;
            $creditMemo->bill_email = $memo->BillEmail?->Address;
            $creditMemo->payment_method_ref = $memo->PaymentMethodRef;
            $creditMemo->payment_ref_number = $memo->PaymentRefNum;
            $creditMemo->remaining_credit = $memo->RemainingCredit;
            $creditMemo->total_amount = $memo->TotalAmt;
            $creditMemo->customer_memo = $memo->CustomerMemo;
            $creditMemo->qb_created_time = $memo->MetaData->CreateTime;
            $creditMemo->json_response = json_encode($memo, true);
            $creditMemo->save();
        } catch (\Exception $e) {
            Log::error('Error while storing credit memo in QBDatabase - ' . $e->getMessage());
        }
    }


    public function addQuickbookAccountToQBODatabase($companyId, $userId, $account)
    {
        try {
            $isExist = QuickbookAccount::where('merchant_company_id', $companyId)
                ->where('qb_account_id', $account->Id)
                ->first();

            $quickbookAccount = $isExist ? $isExist : new QuickbookAccount();

            $quickbookAccount->user_id = $userId;
            $quickbookAccount->merchant_company_id = $companyId;
            $quickbookAccount->qb_account_id = $account->Id;
            $quickbookAccount->name = $account->Name;
            $quickbookAccount->sub_account = $account->SubAccount;
            $quickbookAccount->fully_qualified_name = $account->FullyQualifiedName;
            $quickbookAccount->status = $account->Active;
            $quickbookAccount->classification = $account->Classification;
            $quickbookAccount->account_type = $account->AccountType;
            $quickbookAccount->account_sub_type = $account->AccountSubType;
            $quickbookAccount->currency_ref = $account->CurrencyRef;
            $quickbookAccount->current_balance = $account->CurrentBalance;
            $quickbookAccount->current_balance_with_sub_accounts = $account->CurrentBalanceWithSubAccounts;
            $quickbookAccount->qb_created_time = $account->MetaData->CreateTime;
            $quickbookAccount->json_response = json_encode($account, true);
            $quickbookAccount->save();
        } catch (\Exception $e) {
            Log::error('Error while storing account in QBDatabase - ' . $e->getMessage());
        }
    }


    public function addQuickbookReportToQBODatabase($companyId, $userId, $report, $accountingMethod, $reportName, $startDate)
    {
        try {
            $isExist = QuickbookReport::where('merchant_company_id', $companyId)->where('report_type', $reportName)->first();
            if (!$isExist) {
                $new = new QuickbookReport();
                $new->merchant_company_id = $companyId;
                $new->user_id = $userId;
                $new->accounting_method = $accountingMethod;
                $new->report_type = $reportName;
                $new->start_date = $startDate;
                $new->json_response = json_encode($report, true);
                $new->save();
            } else {
                $isExist->user_id = $userId;
                $isExist->accounting_method = $accountingMethod;
                $isExist->start_date = $startDate;
                $isExist->json_response = json_encode($report, true);
                $isExist->save();
            }
        } catch (\Exception $e) {
            Log::error('Error while storing report in QBDatabase - ' . $e->getMessage());
        }
    }

    public function addQuickbookTaxCodeToQBODatabase($companyId, $userId, $tax_code)
    {
        try {
            $isExist = QuickbookTaxCode::where('merchant_company_id', $companyId)
                ->where('qb_tax_id', $tax_code->Id)
                ->first();

            $quickbookTaxCode = $isExist ? $isExist : new QuickbookTaxCode();

            $quickbookTaxCode->user_id = $userId;
            $quickbookTaxCode->merchant_company_id = $companyId;
            $quickbookTaxCode->qb_tax_id = $tax_code->Id;
            $quickbookTaxCode->name = $tax_code->Name;
            $quickbookTaxCode->description = $tax_code->Description;
            $quickbookTaxCode->taxable = $tax_code->Taxable == 'false' ? 0 : 1;
            $quickbookTaxCode->tax_group = $tax_code->TaxGroup == 'false' ? 0 : 1;
            $quickbookTaxCode->qb_created_time = $tax_code->MetaData->CreateTime;
            $quickbookTaxCode->json_response = json_encode($tax_code, true);
            if (isset($tax_code->TaxRates)) {
                $quickbookTaxCode->tax_percentage = $tax_code->TaxRates;
            } else {
                $quickbookTaxCode->tax_percentage = null;
            }
            $quickbookTaxCode->tax_active_state = $tax_code->Active == 'false' ? 0 : 1;
            $quickbookTaxCode->tax_hidden_state = $tax_code->Hidden == 'false' ? 0 : 1;
            $quickbookTaxCode->save();
        } catch (\Exception $e) {
            Log::error('Error while storing tax code in QBDatabase - ' . $e->getMessage());
        }
    }


    public function addQuickbookItemToQBODatabase($companyId, $userId, $item)
    {
        try {
            $isExist = QuickbookItem::where('merchant_company_id', $companyId)
                ->where('qb_item_id', $item->Id)
                ->first();

            $quickbookItem = $isExist ? $isExist : new QuickbookItem();

            $quickbookItem->user_id = $userId;
            $quickbookItem->merchant_company_id = $companyId;
            $quickbookItem->qb_item_id = $item->Id;
            $quickbookItem->name = $item->Name;
            $quickbookItem->sku = $item->Sku;
            $quickbookItem->description = $item->Description;
            $quickbookItem->status = $item->Active;
            $quickbookItem->unit_price = $item->UnitPrice;
            $quickbookItem->type = $item->Type;
            $quickbookItem->payment_method_ref = $item->PaymentMethodRef;
            $quickbookItem->income_account_ref = $item->IncomeAccountRef;
            $quickbookItem->purchase_cost = $item->PurchaseCost;
            $quickbookItem->expense_account_ref = $item->ExpenseAccountRef;
            $quickbookItem->asset_account_ref = $item->AssetAccountRef;
            $quickbookItem->trackQty = $item->TrackQtyOnHand == 'false' ? 0 : 1;
            $quickbookItem->QtyOnHand = $item->QtyOnHand;
            $quickbookItem->InvStartDate = $item->InvStartDate;
            $quickbookItem->qb_created_time = $item->MetaData->CreateTime;
            $quickbookItem->json_response = json_encode($item, true);
            $quickbookItem->save();
        } catch (\Exception $e) {
            Log::error('Error while storing item in QBDatabase - ' . $e->getMessage());
        }
    }


    public function addQuickbookInvoiceToQBODatabase($companyId, $userId, $invoice)
    {
        try {
            $isExist = QuickbookInvoice::where('merchant_company_id', $companyId)->where('quickbook_invoice_id', $invoice->Id)->first();
            $merchantConfig = MerchantConfiguration::where([
                'user_id' => $userId,
                'company_id' => $companyId,
            ])->first();

            $newObj = $isExist ?: new QuickbookInvoice();

            $defaultValues = [
                'direct_pay' => 'customer',
                'payment_offer' => 'net-terms',
                'financing_terms' => json_encode([
                    'is_check_30_days' => true,
                    'is_check_60_days' => false,
                    'is_check_90_days' => false
                ]),
                'financing_fees' => 30,
            ];

            if ($merchantConfig) {
                $newObj->direct_pay = $newObj->direct_pay ?: $merchantConfig->direct_pay;
                $newObj->payment_offer = $newObj->payment_offer ?: $merchantConfig->payment_offer;
                $newObj->financing_terms = $newObj->financing_terms ?: $merchantConfig->financing_terms;
                $newObj->financing_fees = $newObj->financing_fees ?: $merchantConfig->financing_fees;
            } else {
                $newObj->direct_pay = $newObj->direct_pay ?: $defaultValues['direct_pay'];
                $newObj->payment_offer = $newObj->payment_offer ?: $defaultValues['payment_offer'];
                $newObj->financing_terms = $newObj->financing_terms ?: $defaultValues['financing_terms'];
                $newObj->financing_fees = $newObj->financing_fees ?: $defaultValues['financing_fees'];
            }

            $newObj->merchant_company_id = $companyId;
            $newObj->user_id = $userId;
            $newObj->quickbook_invoice_id = $invoice->Id;
            $newObj->doc_number = $invoice->DocNumber;
            $newObj->txn_date = $invoice->TxnDate;
            $newObj->created_date = $invoice->MetaData->CreateTime;
            $newObj->due_date = $invoice->DueDate;
            $newObj->TotalAmt = $invoice->TotalAmt;
            $newObj->currency_ref = $invoice->CurrencyRef;
            $newObj->bill_email = @$invoice->BillEmail->Address;

            $balance = $invoice->Balance ?? 0;
            $totalAmt = $invoice->TotalAmt ?? 0;
            if ($balance == $totalAmt) {
                $newObj->invoice_status = 'Unpaid';
            } elseif ($balance < $totalAmt && $balance > 0) {
                $newObj->invoice_status = 'Partially Paid';
            } elseif ($balance == 0) {
                $newObj->invoice_status = 'Paid';
            }
            if ($invoice->EmailStatus == 'NotSet' && $balance != 0) {
                $newObj->email_status = 'Draft';
            } else {
                $newObj->email_status = 'Sent';
            }
            $newObj->json_data = json_encode($invoice);

            if ($invoice->BillEmail != null) {
                $emailArray = explode(', ', @$invoice->BillEmail->Address);
                $existingUsers = User::whereIn('email', $emailArray)->where('id', '<>', $userId)->get();
                if (sizeof($existingUsers) != 0) {
                    foreach ($existingUsers as $user) {
                        $companyId = CompanyUser::where('user_id', $user->id)->value('company_id');
                        if ($companyId) {
                            $newObj->customer_company_id = $companyId;
                        }
                    }
                }
            }
            Log::info('Invoice - ' . $newObj->id . ' is status ' . $newObj->email_status . '  balance ' . $invoice->Balance);
            $newObj->save();

            $isExistFlag = $isExist ? 1 : 0;
            $object = $newObj;

            return array($isExistFlag, $object);
        } catch (\Exception $e) {
            Log::error('Error while storing invoice in QBDatabase - ' . $e->getMessage());
            return null;
        }
    }

    public function getCompanyInfo(DataService $dataServiceObj)
    {
        try {
            $companyInfo = $dataServiceObj->getCompanyInfo();

            if (!$companyInfo) {
                throw new Exception('Company information could not be retrieved.');
            }

            return $companyInfo;
        } catch (Exception $e) {
            Log::error('Error fetching company info from QuickBooks: ' . $e->getMessage());
            throw $e;
        }
    }

    public function getEmployeeInfo($dataServiceObj, $userId)
    {
        try {

            $employee = $dataServiceObj->Query("SELECT * FROM Employee WHERE Id = '$userId'");
            return $employee;
        } catch (Exception $e) {
            Log::error('QuickBooks Employee Info Error:', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function getOAuth2TokenData($dataServiceObj)
    {
        $oauth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();

        $oauth2Token = $oauth2LoginHelper->getAccessToken();

        if ($oauth2Token instanceof OAuth2AccessToken) {

            $accessTokenKey = $oauth2Token->getAccessToken();
            $refreshToken = $oauth2Token->getRefreshToken();
            $realmID = $oauth2Token->getRealmID();

            return [
                'accessTokenKey' => $accessTokenKey,
                'refreshToken' => $refreshToken,
                'realmID' => $realmID,
            ];
        } else {
            Log::error('Failed to retrieve OAuth2 Access Token.');
        }
    }

    public function fetchInvoiceFromQuickBooksByMid($invoiceId, $companyId)
    {
        $UserQuickbookConnect = UserQuickbookConnect::where('mID', $companyId)->first();

        if (!$UserQuickbookConnect) {
            Log::error('No QuickBooks connection found for company ID: ' . $companyId);
            return null;
        }

        $accessToken = $UserQuickbookConnect->access_token;

        if (!$accessToken) {
            Log::error('Access token not available for company ID: ' . $companyId);
            return null;
        }


        $timestamp = strtotime($UserQuickbookConnect->updated_at);

        // Get the current Unix timestamp
        $currentTime = time();
        $config = config('quickbook');

        // Calculate the time difference in seconds
        $timeDifference = $currentTime - $timestamp;

        // Check if token refresh is necessary (e.g., if token is about to expire)
        if ($timeDifference > 3000) {
            $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect, true);
            $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
            try {
                $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();

                $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);
                $UserQuickbookConnect->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                $UserQuickbookConnect->access_token = $refreshedAccessTokenObj->getAccessToken();
                $UserQuickbookConnect->save();

                $accessToken = $UserQuickbookConnect->access_token;
            } catch (\Exception $e) {
                Log::error('Time is near less than 1 hour or greater than 50 minutes ERROR: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                return null;
            }
        } else {
            $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect);
        }

        // Prepare to fetch the invoice from QuickBooks
        $baseUrl = $config['base_url'];
        if (substr($baseUrl, -1) === '/') {
            $baseUrl = substr($baseUrl, 0, -1);
        }
        $url = "{$baseUrl}/v3/company/{$companyId}/invoice/{$invoiceId}?minorversion=73";

        Log::info("Fetching invoice from QuickBooks with URL: {$url}");

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
            'Accept' => 'application/json',
        ])->get($url);

        Log::info("Response status: " . $response->status());

        if ($response->successful()) {
            Log::info("Response from QuickBooks: " . $response->body());
            return $response->json();
        } else {
            Log::error('Error fetching invoice from QuickBooks:', $response->json());
            return null;
        }
    }

    public function getCustomerByEmail($email, $realmId)
    {
        try {

            $query = "SELECT * FROM Customer WHERE PrimaryEmailAddr = '{$email}'";

            $customerData = $this->queryQuickBooks($realmId, $query);
            if (!empty($customerData['QueryResponse']['Customer'])) {
                $customer = $customerData['QueryResponse']['Customer'][0];
                return $customer;
            }

            return 0;
        } catch (Exception $e) {
            Log::error('Error while fetching customer data from QuickBooks: ' . $e->getMessage());
            return null;
        }
    }

    public function updateInvoiceFields($invoiceId, $realmId, $invoiceData)
    {
        try {
            $UserQuickbookConnect = UserQuickbookConnect::where('mID', $realmId)->first();
            $dataServiceObj = null;
            $timestamp = strtotime($UserQuickbookConnect->updated_at);

            // Get the current Unix timestamp
            $currentTime = time();
            $config = config('quickbook');

            // Calculate the time difference in seconds
            $timeDifference = $currentTime - $timestamp;

            // Check if token refresh is necessary
            if ($timeDifference > 3000) {
                $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect, true);
                $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
                try {
                    $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();
                    $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);
                    $UserQuickbookConnect->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                    $UserQuickbookConnect->access_token = $refreshedAccessTokenObj->getAccessToken();
                    $UserQuickbookConnect->save();
                } catch (\Exception $e) {
                    Log::error('Error refreshing token: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                    return null;
                }
            } else {
                $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect);
            }
            $dataServiceObj->access_token = $UserQuickbookConnect->access_token;
            $dataServiceObj->refreshTokenKey = $UserQuickbookConnect->refresh_token;
            $dataServiceObj->QBORealmID = $realmId;

            $existingInvoice = $dataServiceObj->FindById('Invoice', $invoiceId);

            if (!$existingInvoice) {
                Log::error("Invoice with ID $invoiceId not found.");
                return 0;
            }

            // Prepare the updated invoice data
            $updatedInvoiceData = [
                "Id" => $existingInvoice->Id,
                "SyncToken" => $existingInvoice->SyncToken,
                "sparse" => true,
            ];
            if (!empty($invoiceData) && isset($invoiceData['CustomerMemo'])) {
                $paymentLink = $invoiceData['CustomerMemo'];

                $updatedInvoiceData['CustomerMemo'] = [
                    "value" => "Please use the following link to pay fee: " . $paymentLink
                ];
            }
            if (!empty($invoiceData) && isset($invoiceData['SalesTermRef'])) {
                $salesTermRef = $invoiceData['SalesTermRef'];
                $updatedInvoiceData['SalesTermRef'] = [
                    'value' => $salesTermRef['value'],
                    'name' => $salesTermRef['name'] ?? null,
                ];
            }
            if (isset($invoiceData['EmailStatus'])) {
                $updatedInvoiceData['EmailStatus'] = $invoiceData['EmailStatus'];
            }
            $baseUrl = $config['base_url'];
            if (substr($baseUrl, -1) === '/') {
                $baseUrl = substr($baseUrl, 0, -1);
            }

            $url = "{$baseUrl}/v3/company/{$UserQuickbookConnect->mID}/invoice?minorversion=73";

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $UserQuickbookConnect->access_token,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])->post($url, $updatedInvoiceData);

            if ($response->successful()) {
                Log::info("Invoice with ID $invoiceId updated successfully.");
                return $response->json();
            } else {
                Log::error("QuickBooks API error: " . $response->body());
                return false;
            }
        } catch (Exception $e) {
            Log::error('Error while updating invoice field in QuickBooks: ' . $e->getMessage());
            return false;
        }
    }

    public function InvoiceDetailsQBOByMerchantCompanyId($invoiceId, $merchantCompanyId)
    {
        $UserQuickbookConnect = UserQuickbookConnect::where('company_id', $merchantCompanyId)->first();

        if (!$UserQuickbookConnect) {
            Log::error('No QuickBooks connection found for Merchant company ID: ' . $merchantCompanyId);
            return null;
        }

        $accessToken = $UserQuickbookConnect->access_token;

        if (!$accessToken) {
            Log::error('Access token not available for Merchant company ID: ' . $merchantCompanyId);
            return null;
        }


        $timestamp = strtotime($UserQuickbookConnect->updated_at);

        // Get the current Unix timestamp
        $currentTime = time();
        $config = config('quickbook');

        // Calculate the time difference in seconds
        $timeDifference = $currentTime - $timestamp;

        // Check if token refresh is necessary (e.g., if token is about to expire)
        if ($timeDifference > 3000) {
            $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect, true);
            $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
            try {
                $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();

                $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);
                $UserQuickbookConnect->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                $UserQuickbookConnect->access_token = $refreshedAccessTokenObj->getAccessToken();
                $UserQuickbookConnect->save();

                $accessToken = $UserQuickbookConnect->access_token;
            } catch (\Exception $e) {
                $errorMessage = $e->getMessage();
                Log::error('Time is near less than 1 hour or greater than 50 minutes ERROR: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                return null;
            }
        } else {
            $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect);
        }

        // Prepare to fetch the invoice from QuickBooks
        $baseUrl = $config['base_url'];
        if (substr($baseUrl, -1) === '/') {
            $baseUrl = substr($baseUrl, 0, -1);
        }
        $url = "{$baseUrl}/v3/company/{$UserQuickbookConnect->mID}/invoice/{$invoiceId}?minorversion=73";

        Log::info("Fetching invoice from QuickBooks with URL: {$url}");

        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $accessToken,
            'Accept' => 'application/json',
        ])->get($url);

        Log::info("Response status: " . $response->status());

        if ($response->successful()) {
            Log::info("Response from QuickBooks: " . $response->body());
            return $response->json();
        } else {
            Log::error('Error fetching invoice from QuickBooks:', $response->json());
            return null;
        }
    }

    public function fetchAccountInfo($dataService, $accountType)
    {
        $query = "SELECT Id, Name FROM Account WHERE AccountType = '$accountType' AND AccountSubTypes != null";
        $accounts = $dataService->Query($query);
        dd($accounts);
        return $accounts;

        // $query = "SELECT Id, Name FROM Account WHERE AccountType = '$accountType' AND AccountSubType = 'Checking'";
        // $accounts = $dataService->Query($query);

        // return $accounts;
    }

    function createQuickBooksInvoice($invoice_id, $type = 'invoice')
    {

        if ($type == 'invoice') {
            $invoice = Invoice::find($invoice_id);
        } else {
            $invoice = PendingInvoice::find($invoice_id);
        }
        if (!$invoice) {
            return null;
        }


        if ($type == 'invoice') {
            $invoiceData = $this->generateInvoiceData($invoice);
        } else {
            $invoiceData = $this->generatePendingInvoiceData($invoice);
        }

        $merchantCompanyId = $invoice->merchant_company_id;


        $UserQuickbookConnect = UserQuickbookConnect::where('company_id', $merchantCompanyId)->first();

        if (!$UserQuickbookConnect) {
            Log::error('No QuickBooks connection found for Merchant company ID: ' . $merchantCompanyId);
            return null;
        }


        $accessToken = $UserQuickbookConnect->access_token;
        if (!$accessToken) {
            Log::error('Access token not available for Merchant company ID: ' . $merchantCompanyId);
            return null;
        }
        $realmId = $UserQuickbookConnect->mID;


        $dataServiceObj = null;
        $timestamp = strtotime($UserQuickbookConnect->updated_at);

        // Get the current Unix timestamp
        $currentTime = time();
        $config = config('quickbook');

        // Calculate the time difference in seconds
        $timeDifference = $currentTime - $timestamp;

        // Check if token refresh is necessary
        if ($timeDifference > 3000) {
            $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect, true);
            $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
            try {
                $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();
                $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);
                $UserQuickbookConnect->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                $UserQuickbookConnect->access_token = $refreshedAccessTokenObj->getAccessToken();
                $UserQuickbookConnect->save();
            } catch (\Exception $e) {
                Log::error('Error refreshing token: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                return null;
            }
        }

        $accessToken = $UserQuickbookConnect->access_token;


        $client = new Client();

        $baseUrl = $config['base_url'];
        if (substr($baseUrl, -1) === '/') {
            $baseUrl = substr($baseUrl, 0, -1);
        }
        $url = $baseUrl . "/v3/company/{$realmId}/invoice";

        $headers = [
            'Authorization' => 'Bearer ' . $accessToken,
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ];


        try {
            $response = $client->post($url, [
                'headers' => $headers,
                'body' => json_encode($invoiceData)
            ]);

            $invoice = json_decode($response->getBody()->getContents(), true);
            return $invoice['Invoice']['Id'];
        } catch (Exception $e) {
            Log::error('Error creating invoice in Quickbooks for company_id : ' . $UserQuickbookConnect->company_id . ' reason ' . $e->getResponse()->getBody()->getContents());
            return null;
        }
    }

    protected function generatePendingInvoiceData($invoice)
    {

        $quickBookCustomer = QuickbookCustomer::where('merchant_company_id', $invoice->merchant_company_id)
            ->where('email', $invoice->customer_email)
            ->first();
        $address = UserAddress::where('user_id', $invoice->customer_user_id)->first();
        $invoiceitems = json_decode($invoice->json_data);

        $taxId = null;
        foreach ($invoiceitems->items as $item) {
            if (isset($item->include_tax) && $item->include_tax === true) {
                $taxId = $item->tax_id;
                break;
            }
        }

        $invoiceData = [
            "CustomerRef" => [
                "value" => $quickBookCustomer->qb_customer_id  //this is qb customer id
            ],
            "Line" => [],
            "BillEmail" => [
                "Address" => $invoice->customer_email
            ],
            "BillAddr" => [
                "Line1" => $address->short_address ?? '',
                "City" => $address->city ?? '',
                "CountrySubDivisionCode" => $address->state ?? '',
                "PostalCode" => $address->zip ?? ''
            ],
            "TxnTaxDetail" => [
                "TxnTaxCodeRef" => [
                    "value" => $taxId
                ],
                "TotalTax" => $invoiceitems->tax->amount,
                "TaxLine" => []
            ],
            "SalesTermRef" => [
                "value" => "1",
                "name" => "Due on receipt"
            ],
            "CustomerMemo" => [
                "value" => "Please use the following link to pay fee: http://b2b.test/invoice/payment/a4a2019a-e647-4ef7-bdf6-c2186ed0a27d/pending"
            ],
            "ApplyTaxAfterDiscount" => false,
            "EmailStatus" => "EmailSent",
            "InvoiceLink" => $invoice->payment_link,
            "DueDate" => $invoiceitems->due_date,
            'PrivateNote' => $invoiceitems->description,
            "CustomField" => [],
            "BillEmailCc" => $invoice->cc_emails,
            "BillEmailBcc" => $invoice->bcc_emails
        ];

        if (!empty($invoiceitems->reference_field)) {
            $invoiceData['CustomField'][] = [
                "DefinitionId" => "2",
                "Name" => "Reference",
                "Type" => "StringType",
                "StringValue" => $invoiceitems->reference_field,
                "BooleanValue" => null,
                "DateValue" => null,
                "NumberValue" => null
            ];
        }

        if (!empty($invoice->po_number)) {
            $invoiceData['CustomField'][] = [
                "DefinitionId" => "3",
                "Name" => "Customer PO",
                "Type" => "StringType",
                "StringValue" => $invoice->po_number,
                "BooleanValue" => null,
                "DateValue" => null,
                "NumberValue" => null
            ];
        }
        $totalTax = 0;
        $subtotal = 0;


        $taxRateRef = null;
        $taxRate = 0;
        foreach ($invoiceitems->items as $item) {
            $lineItem = [
                "Amount" => $item->price * $item->qty,
                "Description" => $item->description,
                "DetailType" => "SalesItemLineDetail",
                "SalesItemLineDetail" => [
                    "ItemRef" => [
                        "value" => $item->quickbook_item_id,
                        "name" => $item->name
                    ],
                    "UnitPrice" => $item->price,
                    "Qty" => $item->qty,

                ]
            ];


            if (isset($item->include_tax) && $item->include_tax === true) {

                $taxRateRef = $item->tax_id;
                $taxRate = $item->tax_amount;
                $lineItem['SalesItemLineDetail']['TaxCodeRef'] = [
                    "value" => "TAX"
                ];
                $lineTax = ($lineItem['Amount'] * $item->tax_amount) / 100;
                $totalTax += $lineTax;
            } else {

                $lineItem['SalesItemLineDetail']['TaxCodeRef'] = [
                    "value" => "NON"
                ];
            }

            $subtotal += $lineItem['Amount'];


            $invoiceData['Line'][] = $lineItem;
        }
        if (($invoiceitems->discount) && $invoiceitems->discount->amount > 0) {
            $discountAmount = $invoiceitems->discount->amount;
            $discountType = $invoiceitems->discount->type;
            $discountValue = $invoiceitems->discount->value;

            if ($discountType === '%') {
                $discountAmount = -($subtotal * $discountValue) / 100;

                $invoiceData['Line'][] = [
                    "Amount" => -$discountAmount,
                    "DetailType" => "DiscountLineDetail",
                    "DiscountLineDetail" => [
                        "PercentBased" => true,
                        "DiscountPercent" => $discountValue,
                    ]
                ];
            } else if ($discountType === '$') {
                $discountAmount = -abs((float)$discountValue);

                $invoiceData['Line'][] = [
                    "Amount" => -$discountAmount,
                    "DetailType" => "DiscountLineDetail",
                    "DiscountLineDetail" => [
                        "PercentBased" => false,
                    ]
                ];
            }

            $invoiceData['ApplyTaxAfterDiscount'] = false;
            $subtotal += $discountAmount;
        }

        if ($totalTax > 0) {
            $invoiceData['TxnTaxDetail']['TotalTax'] = $totalTax;


            $invoiceData['TxnTaxDetail']['TaxLine'][] = [
                "Amount" => $totalTax,
                "DetailType" => "TaxLineDetail",
                "TaxLineDetail" => [
                    "TaxRateRef" => [
                        "value" => $taxRateRef
                    ],
                    "PercentBased" => true,
                    "TaxPercent" => $taxRate,
                    "NetAmountTaxable" => $subtotal
                ]
            ];
        }
        return $invoiceData;
    }


    protected function generateInvoiceData($invoice)
    {
        $user = User::find($invoice->customer_user_id);

        $customer_qb_data = QuickbookCustomer::where('email', $user->email)
            ->where('merchant_company_id', $invoice->merchant_company_id)
            ->first();

        $address = UserAddress::where('company_id', $invoice->customer_company_id)->first();

        $invoiceitems = InvoiceItem::where('invoice_id', $invoice->id)->get();
        $tax_details = InvoiceOatfiFeeConfiguration::where('invoice_id', $invoice->id)
            ->where('type', 'product_tax')
            ->first();

        $discount_details = InvoiceOatfiFeeConfiguration::where('invoice_id', $invoice->id)
            ->where('type', 'discount')
            ->first();

        $taxId = null;
        foreach ($invoiceitems as $item) {
            if (isset($item->quickbook_tax_id) && $item->quickbook_tax_id != '') {
                $taxId = $item->quickbook_tax_id;
                break;
            }
        }

        $invoiceData = [
            "CustomerRef" => [
                "value" => $customer_qb_data->qb_customer_id  //this is qb customer id
            ],
            "Line" => [],
            "BillEmail" => [
                "Address" => $customer_qb_data->email
            ],
            "BillAddr" => [
                "Line1" => $address->short_address ?? '',
                "City" => $address->city ?? '',
                "CountrySubDivisionCode" => $address->state ?? '',
                "PostalCode" => $address->zip ?? ''
            ],
            "TxnTaxDetail" => [
                "TxnTaxCodeRef" => [
                    "value" => $taxId
                ],
                "TotalTax" => $tax_details ? $tax_details->amount : 0,
                "TaxLine" => []
            ],
            "SalesTermRef" => [
                "value" => "1",
                "name" => "Due on receipt"
            ],
            "CustomerMemo" => [
                "value" => "Please use the following link to pay fee: " . $invoice->payment_link
            ],
            "ApplyTaxAfterDiscount" => false,
            "EmailStatus" => "EmailSent",
            "InvoiceLink" => $invoice->payment_link,
            "DueDate" => $invoice->due_date,
            "PrivateNote" => $invoice->description,
            "CustomField" => [],
            "BillEmailCc" => $invoice->cc_emails,
            "BillEmailBcc" => $invoice->bcc_emails
        ];

        if (!empty($invoice->reference_field)) {
            $invoiceData['CustomField'][] = [
                "DefinitionId" => "2",
                "Name" => "Reference",
                "Type" => "StringType",
                "StringValue" => $invoice->reference_field,
                "BooleanValue" => null,
                "DateValue" => null,
                "NumberValue" => null
            ];
        }

        if (!empty($invoice->po_number)) {
            $invoiceData['CustomField'][] = [
                "DefinitionId" => "3",
                "Name" => "Customer PO",
                "Type" => "StringType",
                "StringValue" => $invoice->po_number,
                "BooleanValue" => null,
                "DateValue" => null,
                "NumberValue" => null
            ];
        }

        $totalTax = 0;
        $subtotal = 0;


        $taxRateRef = null;
        $taxRate = 0;
        foreach ($invoiceitems as $item) {

            $lineItem = [
                "Amount" => $item->price * $item->qty,
                "Description" => $item->description,
                "DetailType" => "SalesItemLineDetail",
                "SalesItemLineDetail" => [
                    "ItemRef" => [
                        "value" => $item->quickbook_item_id,
                        "name" => $item->name
                    ],
                    "UnitPrice" => $item->price,
                    "Qty" => $item->qty,

                ]
            ];


            if (isset($item->is_taxable) && $item->is_taxable == 1) {
                $taxRateRef = $item->quickbook_tax_id;
                $taxRate = $tax_details ? $tax_details->value : 0;
                $lineItem['SalesItemLineDetail']['TaxCodeRef'] = [
                    "value" => "TAX"
                ];
                $lineTax = ($lineItem['Amount'] * ($tax_details ? $tax_details->value : 0)) / 100;
                $totalTax += $lineTax;
            } else {
                $lineItem['SalesItemLineDetail']['TaxCodeRef'] = [
                    "value" => "NON"
                ];
            }

            $subtotal += $lineItem['Amount'];


            $invoiceData['Line'][] = $lineItem;
        }
        if ($discount_details) {
            $discountAmount = $discount_details->amount;
            $discountType = $discount_details->applied_as;
            $discountValue = $discount_details->value;

            if ($discountType === '%') {
                $discountAmount = -($subtotal * $discountValue) / 100;

                $invoiceData['Line'][] = [
                    "Amount" => -$discountAmount,
                    "DetailType" => "DiscountLineDetail",
                    "DiscountLineDetail" => [
                        "PercentBased" => true,
                        "DiscountPercent" => $discountValue,
                    ]
                ];
            } else if ($discountType === '$') {
                $discountAmount = -abs((float)$discountValue);

                $invoiceData['Line'][] = [
                    "Amount" => -$discountAmount,
                    "DetailType" => "DiscountLineDetail",
                    "DiscountLineDetail" => [
                        "PercentBased" => false,
                    ]
                ];
            }

            $invoiceData['ApplyTaxAfterDiscount'] = false;
            $subtotal += $discountAmount;
        }

        if ($totalTax > 0) {
            $invoiceData['TxnTaxDetail']['TotalTax'] = $totalTax;


            $invoiceData['TxnTaxDetail']['TaxLine'][] = [
                "Amount" => $totalTax,
                "DetailType" => "TaxLineDetail",
                "TaxLineDetail" => [
                    "TaxRateRef" => [
                        "value" => $taxRateRef
                    ],
                    "PercentBased" => true,
                    "TaxPercent" => $taxRate,
                    "NetAmountTaxable" => $subtotal
                ]
            ];
        }
        return $invoiceData;
    }

    public function createPaymentForInvoice($invoice_id)
    {

        $paymentData = null;

        $invoice = Invoice::where('id', $invoice_id)->first();

        $user = User::find($invoice->customer_user_id);

        $customer_qb_data = QuickbookCustomer::where('email', $user->email)
            ->where('merchant_company_id', $invoice->merchant_company_id)
            ->first();

        $paymentData = [
            "CustomerRef" => [
                "value" => $customer_qb_data->qb_customer_id
            ],
            "TotalAmt" => $invoice->total_amount,
            "Line" => [
                [
                    "Amount" => $invoice->total_amount,
                    "LinkedTxn" => [
                        [
                            "TxnId" => $invoice->quickbook_invoice_id,
                            "TxnType" => "Invoice"
                        ]
                    ]
                ]
            ]
        ];

        $quickbook_configuration = UserQuickbookConnect::where('company_id', $invoice->merchant_company_id)->first();
        $response = $this->quickbookInitialization($quickbook_configuration->company_id, $quickbook_configuration->mID);
        $dataServiceObj = null;
        if ($response) {
            $dataServiceObj = $response[1];
        } else {
            Log::error("Failed to initialize QuickBooks DataService Object");
            return false;
        }
        try {
            $payment = Payment::create($paymentData);
            $createdPayment = $dataServiceObj->Add($payment);
            if ($createdPayment) {
                return $createdPayment;
            } else {
                $error = $dataServiceObj->getLastError();
                Log::error("QuickBooks Payment Error: " . $error->getResponseBody());
            }
        } catch (\Exception $e) {
            Log::error("Payment Creation Error: " . $e->getMessage());
        }
    }

    public function CreateInvoiceInThirdPartyTable($invoice_data, $merchant_id)
    {
        try {
            $user = User::where('id', $merchant_id)->first();
            $new = QuickbookInvoice::where('quickbook_invoice_id', $invoice_data['Invoice']['Id'])->first();
            if (!$new) {
                $new = new QuickbookInvoice();
            }
            $new->quickbook_invoice_id = $invoice_data['Invoice']['Id'];
            $new->doc_number = $invoice_data['Invoice']['DocNumber'];
            $new->txn_date = $invoice_data['Invoice']['TxnDate'];
            $new->created_date = $invoice_data['Invoice']['MetaData']['CreateTime'];
            $new->due_date = $invoice_data['Invoice']['DueDate'];
            $new->TotalAmt = $invoice_data['Invoice']['TotalAmt'];
            $new->currency_ref = $invoice_data['Invoice']['CurrencyRef']['value'];
            $new->customer_ref = $invoice_data['Invoice']['CustomerRef']['name'] ?? null;
            $new->bill_email = $invoice_data['Invoice']['BillEmail']['Address'] ?? null;
            $new->json_data = json_encode($invoice_data);
            if ($user) {
                $new->user_id = $user->id;
                $company = $user->company();
                if ($company) {
                    $new->merchant_company_id = $company->id;
                    $new->save();
                } else {
                    Log::info('No company found for merchant - ' . $user->id);
                }
            }
            return true;
        } catch (\Exception $e) {
            Log::error('Error creating invoice in third-party table: ' . $e->getMessage(), [
                'invoice_data' => $invoice_data,
                'merchant_id' => $merchant_id,
                'stack_trace' => $e->getTraceAsString()
            ]);
        }
    }

    public function getSalesTermIdOrAllTerms($realmId, $termName = null)
    {
        try {
            $UserQuickbookConnect = UserQuickbookConnect::where('mID', $realmId)->first();
            $dataServiceObj = null;
            $timestamp = strtotime($UserQuickbookConnect->updated_at);

            // Get the current Unix timestamp
            $currentTime = time();
            $config = config('quickbook');

            // Calculate the time difference in seconds
            $timeDifference = $currentTime - $timestamp;

            // Check if token refresh is necessary
            if ($timeDifference > 3000) {
                $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect, true);
                $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
                try {
                    $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();
                    $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);
                    $UserQuickbookConnect->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                    $UserQuickbookConnect->access_token = $refreshedAccessTokenObj->getAccessToken();
                    $UserQuickbookConnect->save();
                } catch (\Exception $e) {
                    Log::error('Error refreshing token: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                    return null;
                }
            } else {
                $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect);
            }

            $dataServiceObj->access_token = $UserQuickbookConnect->access_token;
            $dataServiceObj->refreshTokenKey = $UserQuickbookConnect->refresh_token;
            $dataServiceObj->QBORealmID = $realmId;

            if ($termName) {
                $salesTerms = $dataServiceObj->Query("SELECT * FROM Term WHERE Name = '$termName'");

                if ($salesTerms) {
                    return $salesTerms[0]->Id;
                }

                return null;
            }

            $salesTerms = $dataServiceObj->Query("SELECT * FROM Term");

            if ($salesTerms) {
                $termsMapping = [];
                foreach ($salesTerms as $term) {
                    $termsMapping[$term->Name] = $term->Id;
                }
                return $termsMapping;
            }

            return null;

        } catch (Exception $e) {
            Log::error('Error while fetching sales ref for invoice in QuickBooks: ' . $e->getMessage());
            return false;
        }
    }

    public function getShopifyInvoices($realmId)
    {
        try {
            $UserQuickbookConnect = UserQuickbookConnect::where('mID', $realmId)->first();
            $dataServiceObj = null;
            $timestamp = strtotime($UserQuickbookConnect->updated_at);

            // Get the current Unix timestamp
            $currentTime = time();
            $config = config('quickbook');

            // Calculate the time difference in seconds
            $timeDifference = $currentTime - $timestamp;

            // Check if token refresh is necessary
            if ($timeDifference > 3000) {
                $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect, true);
                $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
                try {
                    $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();
                    $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);
                    $UserQuickbookConnect->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                    $UserQuickbookConnect->access_token = $refreshedAccessTokenObj->getAccessToken();
                    $UserQuickbookConnect->save();
                } catch (\Exception $e) {
                    Log::error('Error refreshing token: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                    return null;
                }
            } else {
                $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect);
            }

            $dataServiceObj->access_token = $UserQuickbookConnect->access_token;
            $dataServiceObj->refreshTokenKey = $UserQuickbookConnect->refresh_token;
            $dataServiceObj->QBORealmID = $realmId;

            // Query to fetch Shopify invoices
            $query = "SELECT * FROM Invoice WHERE Memo LIKE '%Shopify%' OR TxnSource = 'Shopify'";
            $shopifyInvoices = $dataServiceObj->Query($query);

            if ($shopifyInvoices) {
                return $shopifyInvoices; // Return the fetched invoices
            }

            return []; // Return an empty array if no Shopify invoices are found

        } catch (Exception $e) {
            Log::error('Error while fetching Shopify invoices from QuickBooks: ' . $e->getMessage());
            return false;
        }
    }


    public function getPaymentDetails($paymentId,$user_id)
{
    $quickbook_configuration = UserQuickbookConnect::where('user_id', $user_id)->first();
    $response = $this->quickbookInitialization($quickbook_configuration->company_id, $quickbook_configuration->mID);
    $dataServiceObj = null;

    if ($response) {
        $dataServiceObj = $response[1];
    } else {
        Log::error("Failed to initialize QuickBooks DataService Object");
        return false;
    }

    try {
        $query = "SELECT * FROM Payment WHERE Id = '{$paymentId}'";
        $entities = $dataServiceObj->Query($query);

        if ($entities) {
            return $entities; 
        } else {
            $error = $dataServiceObj->getLastError();
            Log::error("QuickBooks Payment Retrieval Error: " . $error);
            return false;
        }
    } catch (\Exception $e) {
        Log::error("Error fetching payment details: " . $e->getMessage());
        return false;
    }
}


public function deletePayment($paymentId,$user_id)
{
     $UserQuickbookConnect = UserQuickbookConnect::where('user_id', $user_id)->first();
    if (!$UserQuickbookConnect) {
        Log::error('QuickBooks configuration not found.');
        return null;
    }

    $accessToken = $UserQuickbookConnect->access_token;
    if (!$accessToken) {
        Log::error('Access token not available for Merchant company ID: ' . $UserQuickbookConnect->company_id);
        return null;
    }
    $realmId = $UserQuickbookConnect->mID;

    // Refresh token logic
    $timestamp = strtotime($UserQuickbookConnect->updated_at);
    $currentTime = time();
    $config = config('quickbook');

    $timeDifference = $currentTime - $timestamp;
    if ($timeDifference > 3000) {
        $dataServiceObj = $this->quickbookConfiguration($UserQuickbookConnect, true);
        $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
        try {
            $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();
            $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);
            $UserQuickbookConnect->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
            $UserQuickbookConnect->access_token = $refreshedAccessTokenObj->getAccessToken();
            $UserQuickbookConnect->save();
        } catch (\Exception $e) {
            Log::error('Error refreshing token: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
            return null;
        }
    }

    $accessToken = $UserQuickbookConnect->access_token;

    $client = new Client();
    $baseUrl = $config['base_url'];
    if (substr($baseUrl, -1) === '/') {
        $baseUrl = substr($baseUrl, 0, -1);
    }
    $url = $baseUrl . "/v3/company/{$realmId}/payment?operation=delete";

    $headers = [
        'Authorization' => 'Bearer ' . $accessToken,
        'Accept' => 'application/json',
        'Content-Type' => 'application/json'
    ];

    $paymentData = [
        "Id" => $paymentId,
        "SyncToken" => "0" 
    ];

    try {
        $response = $client->post($url, [
            'headers' => $headers,
            'body' => json_encode($paymentData)
        ]);

        $responseBody = json_decode($response->getBody()->getContents(), true);
        Log::info("Successfully deleted payment with ID: $paymentId");
        return $responseBody;
    } catch (\Exception $e) {
        Log::error('Error deleting payment in QuickBooks for company_id: ' 
            . $UserQuickbookConnect->company_id 
            . '. Reason: ' 
            . $e->getMessage()
        );

        if (method_exists($e, 'getResponse') && $e->getResponse()) {
            $errorBody = $e->getResponse()->getBody()->getContents();
            Log::error("QuickBooks API Error: $errorBody");
        }

        return null;
    }
}


}
