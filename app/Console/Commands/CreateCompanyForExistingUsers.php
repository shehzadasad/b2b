<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MerchantApiKey;
use App\Models\MerchantCustomer;
use App\Models\MerchantCustomerInvite;
use App\Models\OatfiUserInvoiceDetail;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\UnderWritingStatus;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\UserOatfiConnect;
use App\Models\UserPlaidAccount;
use App\Models\UserPlaidConnect;
use App\Models\UserQuickbookConnect;
use App\Models\UserSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class CreateCompanyForExistingUsers extends Command
{
        public $chunkSize = 10;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:create-company-for-existing-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This Command will create company for existing users and willl insert company id in every table';

    /**
     * Execute the console command.
     */
    public function handle()
    {
         // Adjust the chunk size as needed


       // $this->userCompany();
        $this->invoiceItemUpdate();
        $this->invoiceUpdate();
        $this->merchantAPIKeyUpdate();
        $this->merchant_customer_invites();
        $this->merchant_customers();
        $this->oatfi_user_invoice_details();
        $this->quickbook_invoices();
        $this->under_writing_statuses();
        $this->user_addresses();
        $this->user_oatfi_connects();
        $this->user_plaid_accounts();
        $this->user_plaid_connects();
        $this->user_quickbook_connects();
        $this->user_subscriptions();

    }


    public function userCompany()
    {
        User::chunk($this->chunkSize, function ($users) {
            foreach ($users as $user) {
                $business_info = $user->business;
                if ($business_info)
                {
                    $company = new Company();
                    $company->company_name = $business_info->company_name;
                    $company->website = $business_info->website;
                    $company->industry_type = $business_info->industry_type;
                    $company->start_month = $business_info->start_month;
                    $company->start_year = $business_info->start_year;
                    $company->tax_id = $business_info->tax_id;
                    $company->annual_revenue = $business_info->annual_revenue;
                    $company->avg_monthly_spend = $business_info->avg_monthly_spend;
                    $company->integration_json = $user->integration_json;
                    $company->stripe_id = $user->stripe_customer_id;
                    $company->save();

                    $companyUser = new CompanyUser();
                    $companyUser->company_id = $company->id;
                    $companyUser->user_id = $user->id;
                    $companyUser->type = 'owner';
                    $companyUser->save();
                }
            }
        });
    }
    public function getCompanyByUserId($userId)
    {
       return CompanyUser::where('user_id',$userId)->first();
    }

    /*
     * Invoice items update
     * */
    public function invoiceItemUpdate()
    {
        InvoiceItem::chunk($this->chunkSize,function ($invoiceItems){
            foreach ($invoiceItems as $invoiceItem){
                $merchant_company = $this->getCompanyByUserId($invoiceItem->merchant_user_id);
                $customer_company = $this->getCompanyByUserId($invoiceItem->customer_user_id);
                if ($merchant_company && $customer_company){
                    $invoiceItem->merchant_company_id = $merchant_company->company_id;
                    $invoiceItem->customer_company_id = $customer_company->company_id;
                    $invoiceItem->save();
                }
            }
        });
    }
    /*
     * Invoice invoice update
     * */
    public function invoiceUpdate()
    {
        Invoice::chunk($this->chunkSize,function ($results){
            foreach ($results as $row){
                $merchant_company = $this->getCompanyByUserId($row->merchant_user_id);
                $customer_company = $this->getCompanyByUserId($row->customer_user_id);
                if ($merchant_company && $customer_company){
                    $row->merchant_company_id = $merchant_company->company_id;
                    $row->customer_company_id = $customer_company->company_id;
                    $row->save();
                }
            }
        });
    }
    public function merchantAPIKeyUpdate()
    {
        MerchantApiKey::chunk($this->chunkSize,function ($results){
            foreach ($results as $row){
                $merchant_company = $this->getCompanyByUserId($row->user_id);
                if ($merchant_company){
                    $row->company_id = $merchant_company->company_id;
                    $row->save();
                }
            }
        });
    }

    public function merchant_customer_invites()
    {
        MerchantCustomerInvite::chunk($this->chunkSize,function ($results){
            foreach ($results as $row){
                $merchant_company = CompanyUser::where('user_id',$row->merchant_user_id)->first();
                $customer_company = CompanyUser::where('user_id',$row->customer_user_id)->first();
                if ($merchant_company) {
                    $row->company_id = $merchant_company->company_id;
                }
                if ($customer_company) {
                    $row->customer_company_id = $customer_company->company_id;
                }

                $row->save();

            }
        });
    }
    public function merchant_customers()
    {
        MerchantCustomer::chunk($this->chunkSize,function ($results){
            foreach ($results as $row){
                $merchant_company = $this->getCompanyByUserId($row->merchant_user_id);
                $customer_company = $this->getCompanyByUserId($row->customer_user_id);
                if ($merchant_company) {
                    $row->company_id = $merchant_company->company_id;
                }
                if ($customer_company) {
                    $row->customer_company_id = $customer_company->company_id;
                }

                $row->save();

            }
        });
    }
    public function oatfi_user_invoice_details()
    {
        OatfiUserInvoiceDetail::chunk($this->chunkSize,function ($results){
            foreach ($results as $row){
                $merchant_company = $this->getCompanyByUserId($row->merchant_user_id);
                $customer_company = $this->getCompanyByUserId($row->customer_user_id);
                if ($merchant_company) {
                    $row->merchant_company_id = $merchant_company->company_id;
                }
                if ($customer_company) {
                    $row->customer_company_id = $customer_company->company_id;
                }
                $row->save();

            }
        });
    }

    public function quickbook_invoices()
    {
        try {
            QuickbookInvoice::chunk($this->chunkSize, function ($results) {
                foreach ($results as $row) {
                    $merchant_company = CompanyUser::where('user_id',$row->user_id)->first();
                    if ($merchant_company) {
                        $row->merchant_company_id = $merchant_company->company_id;
                    }
                    $row->save();

                }
            });
        }catch (\Exception $exception){
            Log::info('error on '.$exception->getMessage());
        }
    }
    public function under_writing_statuses()
    {
        try {
            UnderWritingStatus::chunk($this->chunkSize, function ($results) {
                foreach ($results as $row) {
                    $merchant_company = $this->getCompanyByUserId($row->user_id);
                    if ($merchant_company) {
                        $row->company_id = $merchant_company->company_id;
                    }
                    $row->save();

                }
            });
        }catch (\Exception $exception){
            Log::info('error on '.$exception->getMessage());
        }
    }
    public function user_addresses()
    {
        try {
            UserAddress::chunk($this->chunkSize, function ($results) {
                foreach ($results as $row) {
                    $merchant_company = $this->getCompanyByUserId($row->user_id);
                    if ($merchant_company) {
                        $row->company_id = $merchant_company->company_id;
                    }
                    $row->save();

                }
            });
        }catch (\Exception $exception){
            Log::info('error on '.$exception->getMessage());
        }
    }
    public function user_oatfi_connects()
    {
        try {
            UserOatfiConnect::chunk($this->chunkSize, function ($results) {
                foreach ($results as $row) {
                    $merchant_company = $this->getCompanyByUserId($row->user_id);
                    if ($merchant_company) {
                        $row->company_id = $merchant_company->company_id;
                    }
                    $row->save();

                }
            });
        }catch (\Exception $exception){
            Log::info('error on '.$exception->getMessage());
        }
    }
    public function user_plaid_accounts()
    {
        try {
            UserPlaidAccount::chunk($this->chunkSize, function ($results) {
                foreach ($results as $row) {
                    $merchant_company = $this->getCompanyByUserId($row->user_id);
                    if ($merchant_company) {
                        $row->company_id = $merchant_company->company_id;
                    }
                    $row->save();

                }
            });
        }catch (\Exception $exception){
            Log::info('error on '.$exception->getMessage());
        }
    }
    public function user_plaid_connects()
    {
        try {
            UserPlaidConnect::chunk($this->chunkSize, function ($results) {
                foreach ($results as $row) {
                    $merchant_company = $this->getCompanyByUserId($row->user_id);
                    if ($merchant_company) {
                        $row->company_id = $merchant_company->company_id;
                    }
                    $row->save();

                }
            });
        }catch (\Exception $exception){
            Log::info('error on '.$exception->getMessage());
        }
    }
    public function user_quickbook_connects()
    {
        try {
            UserQuickbookConnect::chunk($this->chunkSize, function ($results) {
                foreach ($results as $row) {
                    $merchant_company = $this->getCompanyByUserId($row->user_id);
                    if ($merchant_company) {
                        $row->company_id = $merchant_company->company_id;
                    }
                    $row->save();

                }
            });
        }catch (\Exception $exception){
            Log::info('error on '.$exception->getMessage());
        }
    }
    public function user_subscriptions()
    {
        try {
            UserSubscription::chunk($this->chunkSize, function ($results) {
                foreach ($results as $row) {
                    $merchant_company = $this->getCompanyByUserId($row->user_id);
                    if ($merchant_company) {
                        $row->company_id = $merchant_company->company_id;
                    }
                    $row->save();

                }
            });
        }catch (\Exception $exception){
            Log::info('error on '.$exception->getMessage());
        }
    }


}
