<?php

namespace App\Http\Controllers;

use App\Jobs\PendingOatfiInvoiceSubmission;
use App\Jobs\QuickbookInvoiceSyncJob;
use App\Mail\CustomerOnboardingInvitationEmail;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\OdooDatabaseModels\OdooCustomer;
use App\Models\OdooDatabaseModels\OdooInvoice;
use App\Models\OdooUserConfiguration;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\QBDatabaseModels\QuickbookPayment;
use App\Models\UnderWritingStatus;
use App\Models\User;
use App\Models\UserOatfiConnect;
use App\Models\UserQuickbookConnect;
use App\Models\UserSubscription;
use App\Traits\CustomerIo;
use App\Traits\OatfiConnect;
use App\Models\Invoice as AppInvoice;
use App\Models\InvoiceItem;
use App\Models\QuickbookAccountAssociation;
use App\Models\QuickbookInvoiceResponseLog;
use App\Traits\QuickbookConnect;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use QuickBooksOnline\API\Facades\Account;
use QuickBooksOnline\API\Facades\Customer;
use QuickBooksOnline\API\Facades\Item;
use Stripe\Stripe;
use Stripe\Invoice;

use App\Services\OdooService;
use Symfony\Component\Process\Process;

class MainController extends Controller
{
    use CustomerIo,OatfiConnect,QuickbookConnect;

    protected $odooService;

    public function __construct(OdooService $odooService)
    {
        $this->odooService = $odooService;
    }

    public function customerIoEvents(Request $request){
        if($request->flag === 'PageView'){
            $customerIoResponse = $this->trackAnonymousPageEvent($request->id,$request->eventName,$request->attributesArray);
            return $customerIoResponse;
        }else if($request->flag === 'AnonymousEvent'){
            $customerIoResponse = $this->trackAnonymousEvent($request->id,$request->eventName,$request->attributesArray);
            return $customerIoResponse;
        }
    }

    public function updateData()
    {
        //$invoicesToUpdate = QuickbookInvoice::where('customer_company_id',null)->get();
        try {
            QuickbookInvoice::chunk(20, function ($results) {
                foreach ($results as $row) {
                    $emailArray = explode(', ', $row->bill_email);
                    $existingUsers = User::whereIn('email', $emailArray)->get();
                    if(sizeof($existingUsers)!=0){
                        foreach($existingUsers as $user){
                            if($user->id!=$row->user_id){
                                $companyId = CompanyUser::where('user_id',$user->id)->value('company_id');
                                //dd('CompanyId Id - '.$companyId.' InvoiceId - '.$row->id);
                                if($companyId){
                                    $row->customer_company_id = $companyId;
                                }

                            }
                        }
                    }
                    $row->save();

                }
            });
        }catch (\Exception $exception){
            Log::info('error on '.$exception->getMessage());
            dd($exception->getMessage());
        }

    }

    public function jobCheck(){
        //dd('okk');
        $userId = 26;
        Log::info('Job started - PendingOatfiInvoiceSubmission for user: '.$userId);
        $user = User::where('id',$userId)->first();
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
                        $createOatfi = $this->createOatfiInvoiceHistory($invoiceId, $invoice, $oatfiConnect['oatfi_business_id'], $oatfiConnectCustomer['oatfi_business_id']);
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
        Log::info('Job completed - PendingOatfiInvoiceSubmission for company: '.$this->companyId);
    }

    public function updateCustomerIoData()
    {
        $user = User::where('id',141)->first();
        $company = $user->company()->company_name;
        $user['company_name'] = $company;
        //dd('user',$user);
        $createUserResponse = $this->createUser($user);
        dd('user response',$createUserResponse);
        //dd('user',$user->company());
        /*$company_users = CompanyUser::all();
        if($company_users){
            foreach ($company_users as $cu){
                $user = User::where('id',$cu->user_id)->first();
                if($user){
                    $company = $user->company()->company_name;
                    $user = $this->createUser($user,null,$company);
                    //dd('update',$user);
                }

            }
        }*/
        /*$companies = Company::whereIn('id', [69])->get();
        if ($companies) {
            foreach ($companies as $company) {
                $companyUser = CompanyUser::where('company_id', $company->id)->where('type', 'owner')->first();
                $user = User::where('id', $companyUser->user_id)->first();

                $type = $user->type == 'merchant' ? 'seller' : 'buyer';
                dd('company name',$company->company_name,'type',$type);

                $attributesArray2 = ['type' => $type];
                $updateCompany = $this->updateCompany($company->company_name, $attributesArray2);
                //dd('update',$updateCompany);
            }
        }*/
        dd('all sorted.');
    }

                /*$qbo_connect = UserQuickbookConnect::where('company_id',$company->id)->first();
                if($qbo_connect){
                    $attributesArray = ['is_quickbook_connected' => true];
                    $updateCompany = $this->updateCompany($company->company_name, $attributesArray);
                }*/
        //    dd('all sorted.');
        //}
        //$company = Company::where('id',27)->first();
        //dd($company);
        //$createCompany = $this->createCompany($company);
        //dd($createCompany);
        //$user = User::where('id',134)->first();
        /*if($user) {
            $business = $user->company();
            //$createCompany = $this->createCompany($business);
            $createUserResponse = $this->createUser($user);
            $role = null;
            $companyRole = $user->user_company($user->id);
            if ($companyRole) {
                $role = $companyRole->type;
            }

            $associateToCompany = $this->associateToCompany($user, $role, $business);
        }*/
        //dd('ok');
    //}

    public function createOdooInvoice(Request $request){
        Log::info('Create Odoo Invoice process initiated.',$request->all());
        try {
            $user = User::where('email', $request->user_email)->first();
            $new = new OdooInvoice();
            $new->odoo_invoice_id = $request->invoice_id;
            $new->total_amount = $request->amount_total;
            $new->customer_name = $request->customer_name;
            $new->customer_email = $request->customer_email;
            $new->due_date = $request->due_date;
            $new->currency = $request->currency_id;
            $new->notes = $request->notes;
            $new->line_items_data = $request->line_items_data;
            $new->status = $request->status;
            $new->user_email = $request->user_email;
            if($user){
                $new->user_id = $user->id;
                $new->merchant_company_id = $user->company->id;
            }

            /* customer stuff */
            $user2 = User::where('email',$request->customer_email)->first();
            if($user2){
                $new->customer_company_id = $user2->company->id;
            }

            $new->save();
        }catch(\Exception $exception){
            Log::error('Error while storing odoo invoice'.$exception->getMessage());
        }
    }

    public function testEmail(Request $request)
    {
        //dd('ok');
        $odoo_user_configuration = OdooUserConfiguration::where('user_email','saad@harvv.com')->first();
        if($odoo_user_configuration){
            $invoice_id = 47;
            $amount = 2068.85;
            $response = $this->odooService->createPaymentForInvoice($odoo_user_configuration['db_name'], $odoo_user_configuration['company_url'], $odoo_user_configuration['user_email'], $odoo_user_configuration['api_token'],$invoice_id,$amount);
            dd('response',$response);
        }
        /*$user_id = 4;
        $company_id = null;
        $uuid = null;
        $companyObject = Company::find($company_id);
        if($companyObject){
            $uuid = $companyObject->oatfi_info->oatfi_business_id;
            $reports = QuickbookReport::where('company_id',$company_id)->get();
            if($reports){
                foreach($reports as $report){
                    if($report['report_type'] === 'ProfitAndLoss' || $report['report_type'] === 'BalanceSheet'){
                        $response2 = $this->passSupplementalFilesData($uuid,$report['report_type'],$report['json_response']);
                        Log::info('DONE report - '.json_encode($response2));
                    }
                }
            }
        }*/
        //dd('okay yes.');
        //$offset = 0;
        //$limit = 10;
        $user_id = 4;
        $journal_id = 6; //1
        $payment_method_line_id = 1;
        $amount = 2804.85;
        $configuration = OdooUserConfiguration::where('user_id',$user_id)->first();
        $paymentData = [
                'name' => 'B2B Harvv Financing Payment S4',// Descriptive name of the payment.
                'amount' => $amount, // Amount of the payment.
                'payment_type' => 'inbound', //  Type of payment, e.g., "inbound" for incoming payments.
                'partner_id' => 10, // ID of the partner making the payment.
                'journal_id' => $journal_id, // ID of the journal in which the payment will be recorded.
                'payment_date' => '2024-08-15', // Date when the payment is made.
                'payment_method_line_id' => $payment_method_line_id

        ];
        $invoice_id  = 19;
        $payment_id = 20;

        $response = $this->odooService->reconcilePaymentWithInvoice($configuration['db_name'], $configuration['company_url'], $configuration['user_email'], $configuration['api_token'],$invoice_id,$amount);
        dd('responseee',$response);
        //$response = $this->odooService->getPaymentMethodLines($configuration['db_name'], $configuration['company_url'], $configuration['user_email'], $configuration['api_token'],$journal_id);
        //dd('response',$response);
        $response = $this->odooService->createPaymentForInvoice($configuration['db_name'], $configuration['company_url'], $configuration['user_email'], $configuration['api_token'],$invoice_id,$amount);
        if($response){
            //$response2 = $this->odooService->reconcilePayment($configuration['db_name'], $configuration['company_url'], $configuration['user_email'], $configuration['api_token'],$paymentData,$response,$invoice_id);
            //dd('res',$response2);
        }
        dd('response',$response);
        //$invoices = $this->odooService->getPaymentMethodLines($configuration['db_name'], $configuration['company_url'], $configuration['user_email'], $configuration['api_token']);

        //$updateInvoice = $this->odooService->updateInvoiceToPaid($configuration['db_name'], $configuration['company_url'], $configuration['user_email'], $configuration['api_token'],28);
        dd('ok',$updateInvoice);
         // Transform the data to match Odoo's expected format
         $invoiceData = [
            'move_type' => 'out_invoice',
            'partner_id' => (int) $odoo_customer_id,
            'invoice_date' => $new->created_at->format('Y-m-d'),
            'invoice_date_due' => $new->due_date,
            'invoice_line_ids' => [],
            'journal_id' => (int) $this->chosen_journal,
        ];
        $invoice = Invoice::find($new->id);

        $items = $invoice->items;
        // Add invoice items
        foreach ($items as $item) {
            $invoiceData['invoice_lines'][] = [
                'product_id' => (int) $item->odoo_product_id,
                'name' => $item->name,
                'quantity' => $item->qty,
                'price_unit' => $item->price,
                'account_id' => (int) $item->odoo_account_id,
            ];
        }

        dd('okz');




        $configuration = OdooUserConfiguration::where('user_email','jordan@qisstpay.com')->first();
        if($configuration && isset($configuration->user_id)){
            try {
                $command = 'php ' . base_path('artisan') . ' app:odoo-pull --userId=' . $configuration->user_id . ' > /dev/null 2>&1 & echo $!';
                $pid = exec($command, $output);
                
                if ($pid) {
                    Log::info('Process started successfully with PID: ' . $pid);
                } else {
                    Log::error('Process did not start.');
                }
            } catch(\Exception $exception) {
                Log::error('Exception while running command: ' . $exception->getMessage());
            }
            
            dd('ok');
                    $invoices = $this->odooService->getInvoices($configuration['db_name'], $configuration['company_url'], $configuration['user_email'], $configuration['api_token']);
                    Log::info('ODOO INVOICES '.json_encode($invoices));
        }
        dd('all good.');
        Log::info('Testsssss Email Job started.',$request->all());
        try {
            $user = User::where('email', $request->user_email)->first();
            $new = new OdooInvoice();
            $new->odoo_invoice_id = $request->invoice_id;
            $new->total_amount = $request->amount_total;
            $new->customer_name = $request->customer_name;
            $new->customer_email = $request->customer_email;
            $new->due_date = $request->due_date;
            $new->currency = $request->currency_id;
            $new->notes = $request->notes;
            $new->line_items_data = $request->line_items_data;
            $new->status = $request->status;
            $new->user_email = $request->user_email;
            if($user){
                $new->user_id = $user->id;
                $new->merchant_company_id = $user->company->id;
            }

            /* customer stuff */
            $user2 = User::where('email',$request->customer_email)->first();
            if($user2){
                $new->customer_company_id = $user2->company->id;
            }

            $new->save();
        }catch(\Exception $exception){
            Log::error('Error while storing odoo invoice'.$exception->getMessage());
        }

        /*data = {
        'invoice_id': record.id,
            'amount_total': record.amount_total,
            'partner_id': record.partner_id.id,
            'customer_name': record.partner_id.name,
            'customer_email': record.partner_id.email,
            'invoice_date': record.invoice_date,
            'line_items_data': lines_data_json,
            'due_date': record.invoice_date_due,
            'currency_id': record.currency_id.name,
            'notes': record.invoice_origin,
            'status': record.state,
            'user_email': logged_in_user_email
        }

        cur.execute(
                    "INSERT INTO odoo_invoices (odoo_invoice_id, total_amount, customer_name, customer_email, due_date, currency, notes, line_items_data, status, user_email) VALUES (%s, %s, %s, %s, %s, %s, %s, %s, %s, %s)",
                    (record.id, record.amount_total, customer_name, customer_email, due_date, currency_id, notes, lines_data_json, status, logged_in_user_email)
                )
        */

        QuickbookInvoiceSyncJob::dispatch(85,9130349182989576);
        dd('zz');
        PendingOatfiInvoiceSubmission::dispatch(160);
        dd('okkzzz');
        $invoices = QuickbookInvoice::where('bill_email','like','%Moira@RNWBL.com%')->where('user_id',26)->where('oatfi_sync_status',1)->get();
        if($invoices){
            dd('invoicess',$invoices);
            foreach($invoices as $invoice){
                try {
                    /* submit to oatfi */
                    $invoiceId = \Illuminate\Support\Str::uuid();
                    $oatfiConnect = $invoice->oatfiMerchant();
                    $oatfiConnectCustomer = $invoice->oatfiCustomer();

                    if($oatfiConnect && $oatfiConnectCustomer) {

                        $data = json_decode($invoice->json_data, true);
                        dd($data);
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
                            } else {
                                // Handle unexpected structure
                                dd('not ok');
                            }
                        } else {
                            // Handle case where LinkedTxn is not set
                            dd('not ok');
                        }

                        //dd('whattt',$paymentId);
                        if (!empty($paymentId)) {
                            Log::info('paymentId found for invoice - '.$invoice->id);
                            /* fetch payment date from QBO */
                            $user = UserQuickbookConnect::where('company_id', $invoice->merchant_company_id)->orderBy('id', 'DESC')->first();
                            if ($user) {
                                $response = $this->quickbookInitialization($invoice->merchant_company_id, $user['mID']);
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
                            Log::info('txn date found for invoice - '.$invoice->id);
                            $createOatfi = $this->createOatfiInvoiceHistory($invoiceId, $invoice, $oatfiConnect->oatfi_business_id, $oatfiConnectCustomer->oatfi_business_id, $txn_date);
                            if (isset($createOatfi->invoices)) {
                                if (isset($createOatfi->invoices[0]->externalId)) {
                                    $invoice->oatfi_id = $createOatfi->invoices[0]->externalId;
                                    $invoice->oatfi_json_response = json_encode($createOatfi);
                                    $invoice->oatfi_sync_status = 1;
                                    $invoice->save();
                                    dd('yesss');
                                    Log::info('data inserted for invoice - '.$createOatfi->invoices[0]->externalId);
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
                }catch(\Exception $exception){
                    dd($exception->getMessage().' invoiceId: '.$invoice->id);
                    Log::error('Error while creating oatfi invoice history - '.$exception->getMessage());
                }
            }
            dd('all sorted outtttt');
        }
        //$details = $this->getInvoiceByIdOatfi('14826726-fa74-4d6a-8c19-3c0e1c0f1ac2');
        //dd($details);
        $endDate = Carbon::createFromFormat('Y-m-d', '2024-05-21');
        $invoices = QuickbookInvoice::where('oatfi_sync_status', 1)->whereDate('created_at', '<=', $endDate)->get();
        if ($invoices) {
            foreach ($invoices as $invoice) {
                $oatfiMerchant = $invoice->oatfiMerchant();
                $oatfiCustomer = $invoice->oatfiCustomer();
                if ($oatfiCustomer && $oatfiMerchant) {
                    $uuid = $invoice->oatfi_id;
                    $createOatfi = $this->updateOatfiInvoice2($uuid, $invoice);
                    //dd($createOatfi);
                    if (isset($createOatfi->invoiceExternalId)) {
                        Log::info('updated');
                    }

                }
            }
        }
    }

    public function testemail2(){
        dd('ok');

        $data = json_decode($invoice['json_data'],true);
        $paymentId = null;
        $txn_date = null;
        if (isset($data['LinkedTxn']) && is_array($data['LinkedTxn'])) {
            foreach ($data['LinkedTxn'] as $txn) {
                if (isset($txn['TxnType']) && $txn['TxnType'] === 'Payment') {
                    $paymentId = $txn['TxnId'];
                }
            }
        }else if(isset($data['LinkedTxn']) && isset($data['LinkedTxn']['TxnType'])){
            if($data['LinkedTxn']['TxnType']==='Payment'){
                $paymentId = $data['LinkedTxn']['TxnId'];
            }
        }

        if(!empty($paymentId)){
            /* fetch payment date from QBO */
            $user = UserQuickbookConnect::where('company_id',$invoice['merchant_company_id'])->orderBy('id','DESC')->first();
            if($user){
                Log::info('user found'.$invoice['id']);
                $response = $this->quickbookInitialization($invoice['merchant_company_id'],$user['mID']);
                $result = $response[1];
                Log::info('quickbook initialized'.$invoice['id']);
                if($result){
                    Log::info('all good'.$invoice['id']);
                    $quickbookPaymentResponse = $this->pullQuickbookPayment($result,$paymentId);
                    if($quickbookPaymentResponse){
                        Log::info('txn date found'.$invoice['id']);
                        $txn_date = $quickbookPaymentResponse->TxnDate;
                    }
                }
            }
        }
        if($txn_date!=null){
            dd($txn_date);
            $createOatfi = $this->createOatfiInvoiceHistory($invoiceId,$invoice,$oatfiMerchant->oatfi_business_id, $oatfiCustomer->oatfi_business_id,$txn_date);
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
        }



        dd('all sorteddd');
    }

    public function testEmail_(){
        dd('ok');
    }

    public function pullInvoices(){
        //$stripe = new \Stripe\StripeClient(config('custom.stripe_key'));
        $stripe = new \Stripe\StripeClient('YOUR_STRIPE_SECRET_KEY');
        //$accountID = 'acct_1Or4sEQsXR9JJtmb';
        $accountID = 'acct_1JCLwqBwrcDavfN8';
        $invoices = $stripe->invoices->all(['limit' => 3],['stripe_account' => $accountID]);
        if($invoices){
            foreach($invoices as $invoice){
                dd(json_encode($invoice));
            }
        }
    }

    public function invoiceCreation(){
        Log::info('CreateInvoiceInQuickBooks Job started.');

        $id = 10;
        $invoice = AppInvoice::findOrFail($id);
        $quickbook_connect_obj = UserQuickbookConnect::where('user_id', $invoice->merchant_user_id)->orderBy('id', 'DESC')->first();

        if($quickbook_connect_obj){

            $timestamp = strtotime($quickbook_connect_obj['created_at']);

            // Get the current Unix timestamp
            $currentTime = time();

            // Calculate the time difference in seconds
            $timeDifference = $currentTime - $timestamp;
            // Check if the time difference is greater than or equal to 50 minutes
            if ($timeDifference > 3000) {
                $dataServiceObj = $this->quickbookConfiguration($quickbook_connect_obj, true);

                $OAuth2LoginHelper = $dataServiceObj->getOAuth2LoginHelper();

                try {
                    $refreshedAccessTokenObj = $OAuth2LoginHelper->refreshToken();

                    $dataServiceObj->updateOAuth2Token($refreshedAccessTokenObj);

                    $quickbook_connect_obj->refresh_token = $refreshedAccessTokenObj->getRefreshToken();
                    $quickbook_connect_obj->access_token = $refreshedAccessTokenObj->getAccessToken();
                    $quickbook_connect_obj->save();

                } catch (\Exception $e) {
                    $errorMessage = $e->getMessage();
                    Log::error('Time is near less than 1 hour or greater than 50 minutes ERROR: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
                }
            } else {
                $dataServiceObj = $this->quickbookConfiguration($quickbook_connect_obj);
                Log::info('Use same tokens');
            }

            try{
                Log::info('all good');
                $checkForExistingObj = QuickbookAccountAssociation::where('user_quickbook_connect_id',$quickbook_connect_obj['id'])->where('customer_user_id',$invoice->customer_user_id)->first();
                $customerQuickBooksId = null;
                if(!$checkForExistingObj){
                    $full_name = $invoice->customer->first_name.' '.$invoice->customer->last_name;
                    $customerArray = $dataServiceObj->Query("select * from Customer where DisplayName='" . $full_name . "'");
                    $customerRef = null;
                    $error = $dataServiceObj->getLastError();
                    if ($error) {
                        var_dump($error);
                    } else {
                        if (is_array($customerArray) && sizeof($customerArray) > 0) {
                            // Assign Customer Object & Print ID
                            $customerRef =  current($customerArray);
                            echo "Found Customer with Id={$customerRef->Id}.\n\n";
                        } else {
                            // Create Customer
                            $customer = Customer::create([
                                "DisplayName" => $full_name.'-'.$invoice->customer_user_id,
                                "GivenName" => $invoice->customer->first_name,
                                "FamilyName" =>$invoice->customer->last_name,
                                "PrimaryEmailAddr" => [
                                    "Address" => $invoice->customer->email
                                ],
                                "PrimaryPhone" => [
                                    "FreeFormNumber" => $invoice->customer->phone_number
                                ]
                            ]);

                            $customerRef = $dataServiceObj->Add($customer);

                            $error = $dataServiceObj->getLastError();
                            if ($error) {
                                echo "The Status codeeeeee is: " . $error->getHttpStatusCode() . "\n";
                                echo "The Helper message is: " . $error->getOAuthHelperError() . "\n";
                                Log::error('The Status code is: '.$error->getHttpStatusCode());
                                Log::error('The Response message is: '.$error->getResponseBody());
                                Log::error('The Helper message is: '.$error->getOAuthHelperError());
                            }else {
                                $newCustomerId = $customerRef->Id;

                                if($newCustomerId){
                                    $obj = new QuickbookAccountAssociation();
                                    $obj->user_quickbook_connect_id = $quickbook_connect_obj['id'];
                                    $obj->customer_user_id = $invoice->customer_user_id;
                                    $obj->quickbook_customer_id = $newCustomerId;
                                    $obj->json_response = json_encode($customerRef,true);
                                    $obj->save();
                                }

                            }
                        }
                    }
                    $customerQuickBooksId = $customerRef->Id;
                }else{
                    $customerQuickBooksId = $checkForExistingObj['quickbook_customer_id'];
                }
                $invoiceItems = [];
                foreach($invoice->items as $item){
                    $itemRef = null;
                    if($item->quickbook_item_id != null){
                        // Build a query to retrieve the specific item by ID
                        $query = "SELECT * FROM Item WHERE Id = '{$item->quickbook_item_id}'";

                        // Perform the query to retrieve the item
                        $itemObj = $dataServiceObj->Query($query);
                        // Process queried item (assuming only one item matches the ID)
                        if (!empty($itemObj)) {
                            $itemRef = $itemObj[0]->Id;
                        }

                    }else{
                        $query = "SELECT * FROM Account WHERE AccountType = 'Income' AND SubAccountType = 'SalesOfProductIncome'";

                        // Perform the query to retrieve income accounts
                        $accounts = $dataServiceObj->Query($query);
                        $incomeAccountId = null;
                        // Process queried accounts
                        if (!empty($accounts)) {
                            $incomeAccountId = $accounts[0]->Id;
                        }else{
                            $newIncomeAccount = Account::create([
                                'Name' => 'New Income Account1b', // Specify the name of the new asset account
                                'AccountType' => 'Income', // Specify the account type (e.g., FixedAsset, Bank, OtherCurrentAsset, etc.)
                                'AccountSubType' => 'SalesOfProductIncome',
                                'Classification' => 'Income'
                            ]);

                            // Send API request to create the new asset account
                            $createdAccount = $dataServiceObj->Add($newIncomeAccount);
                            $error = $dataServiceObj->getLastError();
                            if ($error) {
                                echo "The Status code cis: " . $error->getHttpStatusCode() . "\n";
                                echo "The Helper message is: " . $error->getOAuthHelperError() . "\n";
                                Log::error('The Status code is: '.$error->getHttpStatusCode());
                                Log::error('The Response message is: '.$error->getResponseBody());
                                Log::error('The Helper message is: '.$error->getOAuthHelperError());
                            }else {
                                $incomeAccountId = $createdAccount->Id;
                            }
                        }

                        // Build a query to retrieve asset accounts
                        $query = "SELECT * FROM Account WHERE AccountType = 'Other Current Asset'";

                        // Perform the query to retrieve asset accounts
                        $asset_accounts = $dataServiceObj->Query($query);
                        $assetAccountId = null;

                        // Process queried asset accounts
                        if (!empty($asset_accounts)) {
                            $assetAccountId = $asset_accounts[0]->Id;
                        }else{
                            $newAssetAccount = Account::create([
                                'Name' => 'New Asset Account2z', // Specify the name of the new asset account
                                'AccountType' => 'Other Current Asset', // Specify the account type (e.g., FixedAsset, Bank, OtherCurrentAsset, etc.)
                                'AccountSubType' => 'Inventory',
                                'Classification' => 'Asset'
                            ]);

                            // Send API request to create the new asset account
                            $createdAccount = $dataServiceObj->Add($newAssetAccount);
                            $error = $dataServiceObj->getLastError();
                            if ($error) {
                                echo "The Status code cis: " . $error->getHttpStatusCode() . "\n";
                                echo "The Helper message is: " . $error->getOAuthHelperError() . "\n";
                                Log::error('The Status code is: '.$error->getHttpStatusCode());
                                Log::error('The Response message is: '.$error->getResponseBody());
                                Log::error('The Helper message is: '.$error->getOAuthHelperError());
                            }else {
                                $assetAccountId = $createdAccount->Id;
                            }
                        }

                        $query = "SELECT * FROM Account WHERE AccountType = 'Cost of Goods Sold' AND SubAccountType= 'SuppliesMaterialsCogs'";

                        // Perform the query to retrieve asset accounts
                        $expense_accounts = $dataServiceObj->Query($query);
                        $expenseAccountId = null;

                        // Process queried asset accounts
                        if (!empty($expense_accounts)) {
                            $expenseAccountId = $expense_accounts[0]->Id;
                        }else{
                            $newExpenseAccount = Account::create([
                                'Name' => 'New Expense Account1b', // Specify the name of the new asset account
                                'AccountType' => 'Cost of Goods Sold', // Specify the account type (e.g., FixedAsset, Bank, OtherCurrentAsset, etc.)
                                'AccountSubType' => 'SuppliesMaterialsCogs',
                                'Classification' => 'Expense'
                            ]);

                            // Send API request to create the new asset account
                            $createdAccount = $dataServiceObj->Add($newExpenseAccount);
                            $error = $dataServiceObj->getLastError();
                            if ($error) {
                                echo "The Status code cis: " . $error->getHttpStatusCode() . "\n";
                                echo "The Helper message is: " . $error->getOAuthHelperError() . "\n";
                                Log::error('The Status code is: '.$error->getHttpStatusCode());
                                Log::error('The Response message is: '.$error->getResponseBody());
                                Log::error('The Helper message is: '.$error->getOAuthHelperError());
                            }else {
                                $expenseAccountId = $createdAccount->Id;
                            }
                        }

                        // Build the item data
                        $newItem = Item::create([
                            "Name" => 'b'.$item->name, // Specify the name of the item
                            "Type" => "Inventory", // Specify the type of item (Service, Inventory, NonInventory, etc.)
                            "Description" => $item->description, // Specify the description of the item
                            "UnitPrice" => $item->price,
                            "QtyOnHand" => "100",
                            "TrackQtyOnHand" => true,
                            "InvStartDate" =>  $item->created_at,
                            "IncomeAccountRef" => [
                                "value" => $incomeAccountId
                            ],
                            "AssetAccountRef" =>[
                                "value" => $assetAccountId
                            ],
                            "ExpenseAccountRef" => [
                                "value" => $expenseAccountId, // Specify the ID of the COGS account
                            ],
                        ]);

                        // Create the item in QuickBooks
                        $createdItem = $dataServiceObj->Add($newItem);
                        $error = $dataServiceObj->getLastError();
                        if ($error) {
                            echo "The Status codeee is: " . $error->getHttpStatusCode() . "\n";
                            echo "The Helper message is: " . $error->getOAuthHelperError() . "\n";
                            Log::error('The Status code is: '.$error->getHttpStatusCode());
                            Log::error('The Response message is: '.$error->getResponseBody());
                            Log::error('The Helper message is: '.$error->getOAuthHelperError());
                        }else {
                            // Check if the item was created successfully
                            echo "Item created successfully. Item ID: " . $createdItem->Id;
                            $item->quickbook_item_id = $createdItem->Id;
                            $item->quickbook_json_response = json_encode($createdItem,true);
                            $item->save();

                            $itemRef = $createdItem->Id;

                        }
                    }
                    Log::info('invoice item  having id - '.$item['id']);
                    $lineItem = [
                        "DetailType" => "SalesItemLineDetail",
                        "SalesItemLineDetail" => [
                            "Qty" => $item['qty'],
                            "ItemRef" => [
                                "value" => $itemRef
                            ],
                        ],
                        "Amount" => $item['price'],
                        "Description" => $item['description']
                    ];

                    $invoiceItems[] = $lineItem;
                }

                /*
                * 2. Create an Invoice using the CustomerRef
                */
                $invoiceObj = Invoice::create([
                    "Line" => $invoiceItems,
                    "CustomerRef"=> [
                        "value"=> $customerQuickBooksId
                    ]
                    ,"BillEmail" => [
                        "Address" => $invoice->customer->email
                    ],
                    "DueDate" => $invoice->due_date,
                    "DocNumber" => "xxx".$invoice->id //replace xxx with INV-
                ]);
                $resultingInvoiceObj = $dataServiceObj->Add($invoiceObj);
                $invoiceId = $resultingInvoiceObj->Id;
                echo "Created invoice Id={$invoiceId}";
                $result = json_encode($resultingInvoiceObj, JSON_PRETTY_PRINT);
                print_r($result . "\n\n\n");

                $quickbook_response_log = new QuickbookInvoiceResponseLog();
                $quickbook_response_log->system_invoice_id = $id;
                $quickbook_response_log->quickbook_invoice_id = $invoiceId;
                $quickbook_response_log->quickbook_json_response = json_encode($resultingInvoiceObj);
                $quickbook_response_log->save();

                /*$invoice->quickbook_invoice_id = $invoiceId;
                $invoice->quickbook_json_response = json_encode($resultingInvoiceObj);
                $invoice->save();*/

            }catch (\Exception $e) {
                dd($e->getMessage());
                Log::error('Error: ' . $e->getMessage() . ' Line No: ' . $e->getLine());
            }

        }

        dd('zzzz');

    }

    public function quickbookTesting(){
        //$userId = 4;
        //$mID = '9341451947578663';

        $userId = 43;
        $mID = '9130350491981506';
        $startDate = '2015-01-01';
        $accountingMethod = 'Accrual';
        $response = $this->quickbookInitialization($userId,$mID);
        $result = $response[1];
        if($result){
            //$paymentId = '20262';
            //$payment = $this->pullQuickbookPayment($result,$paymentId);
            //dd($payment);
            /*$customers = $this->pullQuickbookCustomers($result);
            foreach($customers as $customer){
                $response = $this->addCustomerToQBODatabase($userId,$customer);
                Log::info('200 ok customer created in QB database having quickbook id - '.$customer->Id.' having association with userId - '.$userId);
            }*/
            //dd('ok');
            /*$vendors = $this->pullQuickbookVendors($result);
            foreach($vendors as $vendor){
                $response = $this->addVendorToQBODatabase($userId,$vendor);
                Log::info('200 ok vendor created in QB database having quickbook id - '.$vendor->Id.' having association with userId - '.$userId);
            }*/
            //dd($vendors);
            //$items = $this->pullQuickbookItems($result);
            //dd($items);
            //$accounts = $this->pullQuickbookAccounts($result);
            //dd($accounts);
            //$taxes = $this->pullQuickbookTaxes($result);
            //dd($taxes);

            /*$journals = $this->pullQuickbookJournals($result,$startDate);
            foreach($journals as $journal){
                $response = $this->addJournalToQBODatabase($userId,$journal);
                Log::info('200 ok journal created in QB database having quickbook id - '.$journal->Id.' having association with userId - '.$userId);
            }
            dd($journals);*/

            /*$bills = $this->pullQuickbookBills($result);
            //dd($bills);
            foreach($bills as $bill){
                $response = $this->addBillToQBODatabase($userId,$bill);
                Log::info('200 ok bill created in QB database having quickbook id - '.$bill->Id.' having association with userId - '.$userId);
            }
            dd('ok');*/

            /*$payments = $this->pullQuickbookPayments($result);
            foreach($payments as $payment){
                $response = $this->addQuickbookPaymentToQBODatabase($userId,$payment);
                Log::info('200 ok payment created in QB database having quickbook id - '.$payment->Id.' having association with userId - '.$userId);

            }*/

            /*$sales_receipt = $this->pullQuickbookSalesReceipt($result);
            if(!empty($sales_receipt)){
                foreach($sales_receipt as $sr){
                    $response = $this->addQuickbookSaleReceiptToQBODatabase($userId,$sr);
                    Log::info('200 ok sales receipt created in QB database having quickbook id - '.$sr->Id.' having association with userId - '.$userId);
                }
            }
            dd('ok');*/

            /*$credit_memos = $this->pullQuickbookCreditMemos($result);
            if(!empty($credit_memos)){
                foreach($credit_memos as $memo){
                    $response = $this->addQuickbookCreditMemoToQBODatabase($userId,$memo);
                    Log::info('200 ok credit memo created in QB database having quickbook id - '.$memo->Id.' having association with userId - '.$userId);

                }
            }
            dd($credit_memos);*/

            /*$accounts = $this->pullQuickbookAccounts($result);
            if(!empty($accounts)){
                foreach($accounts as $account){
                    $response = $this->addQuickbookAccountToQBODatabase($userId,$account);
                    Log::info('200 ok account created in QB database having quickbook id - '.$account->Id.' having association with userId - '.$userId);

                }
            }*/

            /*$reportNames = [
                'GeneralLedger',
                'ProfitAndLoss',
                'BalanceSheet',
                'SalesByCustomerSummary', // not able to pull
                'TaxLiability', // not able to pull
                'InventoryValuationSummary'
            ];

            $startDate = '2015-01-01';
            $accountingMethod = 'Accrual';

            $accrual_values = ['GeneralLedger', 'ProfitAndLoss', 'BalanceSheet', 'SalesByCustomerSummary', 'InventoryValuationSummary'];


            foreach($reportNames as $reportName){
                if (in_array($reportName, $accrual_values)) {
                    $accountingMethod = 'Accrual';
                }else if($reportName === 'TaxLiability'){
                    $accountingMethod = 'Cash';
                }
                $report = $this->pullQuickbookReports($result,$reportName,$startDate,$accountingMethod);
                if(!empty($report)){
                    $response = $this->addQuickbookReportToQBODatabase($userId,$report,$accountingMethod,$reportName,$startDate);
                    Log::info('200 ok report created in QB database having quickbook id - '.$reportName.' having association with userId - '.$userId);
                }
            }*/

            /*$taxes = $this->pullQuickbookTaxes($result);
            if(!empty($taxes)){
                foreach($taxes as $tax){
                    $response = $this->addQuickbookTaxCodeToQBODatabase($userId,$tax);
                    Log::info('200 ok tax created in QB database having quickbook id - '.$tax->Id.' having association with userId - '.$userId);
                }
            }*/


            /*$items = $this->pullQuickbookItems($result);
            if(!empty($items)){
                foreach($items as $item){
                    $response = $this->addQuickbookItemToQBODatabase($userId,$item);
                    Log::info('200 ok item created in QB database having quickbook id - '.$item->Id.' having association with userId - '.$userId);
                }
            }*/

            $invoices = $this->pullQuickbookInvoices($result);
            dd($invoices);
            if(!empty($invoices)){
                foreach($invoices as $invoice){
                    $response = $this->addQuickbookInvoiceToQBODatabase($userId,$invoice);
                    Log::info('200 ok item created in QB database having quickbook id - '.$invoice->Id.' having association with userId - '.$userId);
                }
            }

            dd('ok');


        }


    }

    public function invoicePDF(){

//        return view('livewire.customer.invoices.oatfi_invice_pdf');
        $pdf = Pdf::loadView('livewire.customer.invoices.oatfi_invice_pdf');
        return $pdf->stream('invoice.pdf');
    }
}
