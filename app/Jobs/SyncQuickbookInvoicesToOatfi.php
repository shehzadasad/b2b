<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\UserQuickbookConnect;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\UserOatfiConnect;
use App\Models\CustomerLead;
use Illuminate\Support\Facades\Log;
use QuickBooksOnline\API\DataService\DataService;
use App\Traits\OatfiConnect;
use stdClass;

class SyncQuickbookInvoicesToOatfi implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, OatfiConnect;

    public $timeout = 600;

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
    public function handle(): void
    {
        $quickbook_invoices = QuickbookInvoice::where('user_id',$this->userId)->where('oatfi_sync_status',0)->get();
        $oatfiConnect = UserOatfiConnect::where('user_id',$this->userId)->first();
        if(isset($quickbook_invoices) && count($quickbook_invoices) > 0) {
            $index = 0;
            foreach($quickbook_invoices as $invoice){
                /* 1. Fetch name via quickbooks endpoint of the customer through customerref
                ** 2. create business record in OATFI and check for existence too
                ** 3. create invoice in OATFI
                ***/
                $company_name = 'ABC';
                $rand_str = substr(str_shuffle('123456789abcdefghijklmnopqrstuvwxyz'), 0,10);
                $contact_email = 'saad@harvv+'.$rand_str.'.com';
                $isExistingCustomer = 0;
                $customerBusinessId = null;
                $customerLeadId =null;
                $updateCustomerLead = null;
                $customerOatfiBusinessId = null;

                $customerObjExist = User::where('email',$invoice['bill_email'])->first();
                if($customerObjExist){
                    $isExistingCustomer = 1;
                }

                $customerLeadExist = CustomerLead::where('merchant_user_id',$this->userId)->where('quickbook_invoice_id',$invoice['id'])->first();
                if(!$customerLeadExist){
                    $customerBusinessId = \Illuminate\Support\Str::uuid();

                    $newObject = new CustomerLead();
                    $newObject->merchant_user_id = $this->userId;
                    if($isExistingCustomer!=0){
                        $newObject->customer_user_id = $customerObjExist['id'];
                        $newObject->oatfi_business_id = UserOatfiConnect::where('user_id', $customerObjExist['id'])->pluck('oatfi_business_id')->first();
                        $customerBusinessId = $newObject->oatfi_business_id;
                    }else{
                        $newObject->oatfi_business_id = $customerBusinessId;
                    }
                    $newObject->quickbook_invoice_id = $invoice['id'];
                    $newObject->company_name = $company_name;
                    $newObject->email = $contact_email;
                    $newObject->tool_type = 'QUICKBOOKS';
                    $newObject->save();

                    $customerLeadId = $newObject->id;
                }else{
                    $customerLeadId = $customerLeadExist['id'];
                    $customerBusinessId = $customerLeadExist['oatfi_business_id'];
                }


                $business = new stdClass();
                $business->company_name = $company_name;

                $user = new stdClass();
                $user->email = $contact_email;

                //$customerName = $this->fetchCustomerInfoFromQuickbooks($this->userId,$invoice['customer_ref']);
                if($isExistingCustomer !=1){
                    $businessOnboarding = $this->createQuickbookBusiness($customerBusinessId,$business,$user);
                    Log::info('Business Onboarding Object: '.json_encode($businessOnboarding));
                    $updateCustomerLead = CustomerLead::findOrFail($customerLeadId);
                    if (isset($businessOnboarding->businesses)) {
                        /* update customer lead oatfi sync status to 1 */
                        $updateCustomerLead->oatfi_sync_status = 1;
                        $updateCustomerLead->save();

                        $customerOatfiBusinessId = $updateCustomerLead->oatfi_business_id;
                    }else{
                        Log::error('Error while creating business in oatfi with Email: '.$invoice['bill_email']);
                    }
                }

                if($updateCustomerLead->oatfi_sync_status == 1){
                    Log::info('About to create invoice');
                    try{
                    /* create invoice */
                    $invoiceId = \Illuminate\Support\Str::uuid();
                    $createOatfi = $this->createOatfiInvoiceHistory($invoiceId,$invoice,$oatfiConnect['oatfi_business_id'], $customerOatfiBusinessId);
                    Log::info('OATFI INVOICE CREATED - '.json_encode($createOatfi));
                    if (isset($createOatfi->invoices)) {
                        if (isset($createOatfi->invoices[0]->externalId)) {
                            $invoice->oatfi_id = $createOatfi->invoices[0]->externalId;
                            $invoice->oatfi_json_response = json_encode($createOatfi);
                            $invoice->oatfi_sync_status = 1;
                            $invoice->save();
                        }
                        else{
                            Log::error('There is some issue. Please try again later.');
                        }
                    }else{
                        if (isset($createOatfi->message)) {
                            Log::error('There is some issue. Please try again later - '.$createOatfi->message);
                        } else {
                            Log::error('There is some issue. Please try again later2.');
                        }
                    }
                    }catch(\Exception $e){
                        Log::error('Error while creating invoice - '.$e->getMessage());
                    }
                }
                $index++;
            }
        }
    }

    public function fetchCustomerInfoFromQuickbooks($userId,$customerRef){
        $quickbook_connect_obj = UserQuickbookConnect::where('user_id',$userId)->orderBy('id','DESC')->first();
        if($quickbook_connect_obj){
            $timestamp = strtotime($quickbook_connect_obj['created_at']);

            // Get the current Unix timestamp
            $currentTime = time();

            // Calculate the time difference in seconds
            $timeDifference = $currentTime - $timestamp;

            // Check if the time difference is greater than or equal to 50 minutes
            if ($timeDifference > 3000 && $timeDifference < 3600) {
                $obj = null;
                $dataServiceObj = $this->quickbookConfiguration($obj,$quickbook_connect_obj['mID']);

                $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();
                try{
                    $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();

                    //Refresh Token is called successfully
                    $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);

                    $quickbook_connect_obj->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                    $quickbook_connect_obj->access_token = $refreshedAccessTokenObj->getAccessToken();
                    $quickbook_connect_obj->save();

                }catch(\Exception $e){
                     $errorMessage = $e->getMessage();
                    Log::error('Time is near less than 1 hour or greater than 50 minutes ERROR: '.$e->getMessage().' Line No: '.$e->getLine());
                }
            }else{
                $dataServiceObj = $this->quickbookConfiguration($quickbook_connect_obj,$quickbook_connect_obj['mID']);
                Log::info('Use same tokens');
            }
            // sync data in chunks
            try{
                $customerObj = $dataServiceObj->Query("SELECT * FROM Customer WHERE FullyQualifiedName = '$customerRef'");
                Log::info('Quickbooks Customer Obj Retrieved: '.json_encode($customerObj));
            }catch(\Exception $e){
                Log::error('Error: '.$e->getMessage().' Line No: '.$e->getLine());
            }
        }
    }

    public function quickbookConfiguration($quickbook_connect_obj,$mId){
        $config = config('quickbook');
        $dataService = null;
        try{
        if($quickbook_connect_obj!=null){
            $dataService = DataService::Configure(array(
                'auth_mode' => 'oauth2',
                'ClientID' => $config['client_id'],
                'ClientSecret' => $config['client_secret'],
                'accessTokenKey' => $quickbook_connect_obj['access_token'],
                'refreshTokenKey' => $quickbook_connect_obj['refresh_token'],
                'QBORealmID' => $mId,
                'baseUrl' => $config['base_url']
           ));

        }else{
            $dataService = DataService::Configure(array(
                'auth_mode' => 'oauth2',
                'ClientID' => $config['client_id'],
                'ClientSecret' => $config['client_secret'],
                'RedirectURI' => $config['oauth_redirect_uri'],
                'scope' => "com.intuit.quickbooks.accounting",
                'baseUrl' => $config['base_url']
            ));
        }
    }catch(\Exception $e){
        Log::error('Error creating dataservice configuration: '.$e->getMessage());
    }

        return $dataService;
    }
}
