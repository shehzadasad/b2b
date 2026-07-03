<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\MerchantCustomer;
use App\Models\OdooDatabaseModels\OdooInvoice;
use App\Models\OdooUserConfiguration;
use App\Models\User;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PendingInvoice;
use Exception;
use Illuminate\Http\Request;
use App\Services\OdooService;
use App\Traits\OatfiConnect;
use App\Traits\CustomerIo;
use Illuminate\Support\Facades\Log;

use League\Flysystem\UnixVisibility\PortableVisibilityConverter;
use Stripe\Service\BillingPortal\BillingPortalServiceFactory;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;


class OdooController extends Controller
{

    use OatfiConnect,CustomerIo;

    protected $odooService;

    public function __construct(OdooService $odooService)
    {
        $this->odooService = $odooService;
    }

    public function index(Request $request)
    {
        //dd('ok');
        $db = $request->input('db');
        $url = $request->input('url');
        $username = $request->input('username');
        $password = $request->input('password');

        $products = $this->odooService->getAllProducts($db, $url, $username, $password);
        dd('products', $products);

        //$invoice = Invoice::where('id',10)->first();

        //$invoices = $this->odooService->getInvoices($db, $url, $username, $password);
        //dd('invoices',$invoices);

        //$inventory = $this->odooService->getInventory($db, $url, $username, $password);
        //dd('inventory',$inventory);

        //$customers = $this->odooService->getCustomers($db,$url,$username,$password);
        //dd('customers',$customers);

        //$vendors = $this->odooService->getVendors($db, $url, $username, $password);
        //dd('vendors',$vendors);


        //$payments = $this->odooService->getPayments($db, $url, $username, $password);
        //dd('payments',$payments);

        /*$list = $this->odooService->listReports($db,$url,$username,$password);
        if ($list !== null) {
            echo "Available Financial Reports:\n";
            foreach ($list as $report) {
                echo "- Name: {$report['name']}, Type: {$report['type']}, Report Name: {$report['report_name']}\n";
            }
        } else {
            echo "Failed to retrieve available reports. Check the logs for more information.\n";
        }
        dd('list',$list);*/


        //$invoices = $this->odooService->getInvoices($db,$url,$username,$password);
        //dd('invoices',$invoices);

        try {
            // Set the date range for your reports
            $dateFrom = '2023-01-01';
            $dateTo = '2023-12-31';

            $reportsprofitnloss = $this->getProfitAndLoss($db, $url, $username, $password, $dateFrom, $dateTo);

            //$reportsprofitnloss = $this->getBalanceSheet($db, $url, $username, $password,$dateFrom, $dateTo);


            return response()->json($reportsprofitnloss);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }



        /*$products = $this->odooService->call($db, $url, $username, $password, 'product.product', 'search_read', [
            [],
            ['name', 'list_price'],
        ]);*/
        //dd('products',$products);

    }

    public function getProfitAndLoss($db, $url, $username, $password, $dateFrom, $dateTo)
    {
        return $this->odooService->getFinancialReport($db, $url, $username, $password, 'profit_and_loss', $dateFrom, $dateTo);
    }

    public function getBalanceSheet($db, $url, $username, $password, $dateFrom, $dateTo)
    {
        return $this->odooService->getFinancialReport($db, $url, $username, $password, 'balance_sheet', $dateFrom, $dateTo);
    }


    public function getModelFields($db, $url, $username, $password, $model)
    {
        $result = $this->odooService->call($db, $url, $username, $password, $model, 'fields_get', [[]]);

        if (isset($result) && is_array($result)) {
            return $result;
        } else {
            throw new Exception('Failed to retrieve model fields: ' . json_encode($result));
        }
    }




    public function getInvoices($db, $url, $username, $password)
    {

        //$fields = $this->getModelFields($db, $url, $username, $password, 'account.move');
        //$fieldNames = array_keys($fields);


    }

    public function getReport($db, $url, $username, $password, $report_name, $ids)
    {
        return $this->odooService->call($db, $url, $username, $password, 'ir.actions.report', 'get_pdf', [
            $ids,
            $report_name
        ]);
    }


    public function postOdooUserData(Request $request)
    {
        try {
            $user = null;
            $new = null;
            // Check if the request is empty
            if (empty($request->all())) {
                throw new Exception('Request is empty.');
            }

            Log::info('Received request parameters:', $request->all());
            $user_email = strtolower($request->input('user_email'));
            // Check for existing record
            $existingCheck = OdooUserConfiguration::where('user_email', $user_email)->first();

            if ($existingCheck) {
                $existingCheck->api_token = $request->input('api_key');
                $existingCheck->db_name = $request->input('db_name');
                $existingCheck->company_url = $request->input('company_url');
                $existingCheck->save();

                $new = $existingCheck;
            } else {
                // Create a new OdooUserConfiguration record
                $new = new OdooUserConfiguration();
                $new->user_email = $user_email;
                $new->api_token = $request->input('api_key');
                $new->db_name = $request->input('db_name');
                $new->company_url = $request->input('company_url');
                $new->save();


                /* find user id and company id */
                $user = User::where('email', $new->user_email)->first();
                Log::info('User object found - ' . json_encode($user));
                if ($user) {
                    $company = $user->company();
                    $new->user_id = $user->id;
                    if ($company) {
                        $new->company_id = $company->id;
                    } else {
                        Log::error('No company found for this user.');
                    }
                    $new->save();
                }
            }

            if ($user) {
                try {
                    $command = 'php ' . base_path('artisan') . ' app:odoo-pull --userId=' . $user->id . ' > /dev/null 2>&1 & echo $!';
                    $pid = exec($command, $output);

                    if ($pid) {
                        Log::info('Process started successfully with PID: ' . $pid);
                    } else {
                        Log::error('Process did not start.');
                    }
                } catch (\Exception $exception) {
                    Log::error('Exception while running command: ' . $exception->getMessage());
                }
            }

            Log::info('Request processed successfully having odoo_user_configuration_id: ' . $new->id);

            return true;
        } catch (Exception $e) {
            // Log the exception message
            Log::error('Error processing request for creating odoo_user_configuration record: ' . $e->getMessage() . ' having line - ' . $e->getLine());

            return false;
        }
    }

    public function createOdooInvoice(Request $request)
    {
        /* 1. Third party db record insertion
        * 2. Create record in either invoices or pending invoices
        * 2. Create record in either invoices or pending invoices
        * 2. Create record in either invoices or pending invoices
        * 3. Cover 3 cases (association found, association not found, customer record not found in users table)
        ***/
        $user2 = null;
        $invoice_response = null;
        $company = null;
        $third_party_odoo_db_invoice_id = null;
        Log::info('Create Odoo Invoice process initiated.', $request->all());
        $payment_option = $request->payment_option;

        $userEmail = strtolower($request->user_email);
        $user = User::where('email', $userEmail)->first();
        if($user){
            $company = $user->company();
            if($company){
                $odoo_configuration = OdooUserConfiguration::where('company_id', $company->id)->where('is_odoo_native_flow_enabled',1)->first();
                if(!$odoo_configuration){
                    Log::info('No Odoo configuration found for this user OR is_odoo_native_flow_enabled is not equivalent to 1');
                    return response()->json(['error' => 'Odoo configuration not found'], 400);
                }
            }
        }else{
            return response()->json(['error' => 'User not found'], 400);
        }

        switch($payment_option){
            case 'both':
                Log::info('both option chosen');
                $third_party_odoo_db_invoice_id = $this->createInvoiceInOdooDB($request);
                break;

            case 'net_terms':
                Log::info('net term option chosen');
                $third_party_odoo_db_invoice_id = $this->createInvoiceInOdooDB($request);
                break;

            case 'direct_payment':
                Log::info('direct payment option chosen');
                $third_party_odoo_db_invoice_id = $this->createInvoiceInOdooDB($request);
                break;

            default:
                Log::info('Invalid or no option chosen');
                break;
        }
        Log::info('NEW ID created - '.$third_party_odoo_db_invoice_id);
        return true;
    }

    public function createInvoiceInOdooDB(Request $request){
        Log::info(message: 'Process initiated for POSTED invoice trigger from Odoo');
        $user = null;
        $company = null;
        $user2 = null;
        $customer_company = null;
        $invoice_response = null;
        $is_update = 0;
        $new = null;
        $registerUrl = null;
        $odoo_configuration = null;
        try{
            $userEmail = strtolower($request->user_email);
            $user = User::where('email', $userEmail)->first();
            Log::info('Third party db insertion process started.');
            $isExist = OdooInvoice::where('odoo_invoice_id',$request->invoice_id)->where('user_email',$userEmail)->first();
            if($isExist){
                $new = $isExist;
                $is_update = 1;
            }else{
                $new = new OdooInvoice();
            }
            $new->odoo_invoice_id = $request->invoice_id;
            $new->total_amount = $request->amount_total;
            $new->customer_name = $request->customer_name;
            $new->customer_email = $request->customer_email;
            $new->due_date = $request->due_date;
            $new->currency = 'USD'; //$request->currency_id;
            $new->notes = $request->notes;
            $new->line_items_data = $request->line_items_data;
            $new->status = $request->status;
            $new->user_email = $userEmail;

            if ($user) {
                Log::info('merchant user found.');
                $new->user_id = $user->id;
                $company = $user->company();
                if($company){
                    Log::info('merchant company found.');
                    $new->merchant_company_id = $company->id;
                    $odoo_configuration = OdooUserConfiguration::where('company_id', $company->id)->first();
                    $invoice_response = $this->odooService->getInvoice($odoo_configuration->db_name, $odoo_configuration->company_url, $odoo_configuration->user_email, $odoo_configuration->api_token, $request->invoice_id);
                    if($invoice_response){
                        $new->json_data = json_encode($invoice_response);
                    }
                    $new->save();
                }else{
                    Log::info('No company found for merchant - '.$user->id);
                }
            }

            /* customer stuff */
            $customerEmail = strtolower($request->customer_email);
            $user2 = User::where('email', $customerEmail)->first();
            if ($user2) {
                Log::info('customer user found.');
                $customer_company = $user2->company();
                if($customer_company){
                    Log::info('customer company found.');
                    $new->customer_company_id = $customer_company->id;
                    $new->save();
                }
                /* find association with merchant */
                $association = MerchantCustomer::where('customer_user_id',$user2->id)
                    ->where('company_id', $company->id)
                    ->where('status', 1)
                    ->first();
                if (!$association) {
                    Log::info('association not found.');
                    // Initialize the flags
                    $is_check_30 = false;
                    $is_check_60 = false;
                    $is_check_90 = false;

                    // Check if 30, 60, or 90 are present in the array
                    if (in_array('30', $request->available_payment_terms)) {
                        $is_check_30 = true;
                    }

                    if (in_array('60', $request->available_payment_terms)) {
                        $is_check_60 = true;
                    }

                    if (in_array('90', $request->available_payment_terms)) {
                        $is_check_90 = true;
                    }
                    /* create record in pending_invoices */
                    $data['durations'] = [
                        'is_check_30_days' => $is_check_30,
                        'is_check_60_days' => $is_check_60,
                        'is_check_90_days' => $is_check_90
                    ];

                    $data['due_date'] = $request->due_date;
                    if($request->payment_option == 'net_terms'){
                        $data['type'] = 'net-terms';
                    }else if($request->payment_option == 'direct_payment'){
                        $data['type'] = 'direct-payment';
                    }else{
                        $data['type'] = 'both';
                    }


                    $total = 0;
                    $item_arra = [];
                    $total_tax = 0;
                    $sub_total = 0;

                    $lineItemsData = json_decode($request->line_items_data, true);


                    if (sizeof($lineItemsData) > 0) {
                        foreach ($lineItemsData as $item) {

                            $innerItem = [];
                            $innerItem['name'] = $item['product'];
                            $innerItem['price'] = $item['price_unit'];
                            $innerItem['include_tax'] = $item['is_taxable'];
                            $innerItem['qty'] = $item['quantity'];
                            $innerItem['odoo_product_id'] = $item['product_id'];
                            $innerItem['odoo_account_id'] = $item['account_id'];
                            $innerItem['description'] = $item['product_description'];
                            $innerItem['sub_total'] = $item['price_unit'] * $item['quantity'];

                            if ($innerItem['include_tax']) {
                                $innerItem['tax_id'] = $item['tax_id'];
                                $innerItem['tax_amount'] = $item['total_tax'];
                                $innerItem['tax_amount_type'] = $item['tax_type'];
                            }

                            $item_arra[] = $innerItem;

                        }
                    }

                    $data['items'] = $item_arra;

                    $data['tax'] = [
                        'type' => '$', /* need to choose */
                        'value' => null, // should be tax_amount here - need to consult MU
                        'amount' => $request->amount_tax
                    ];

                    $data['total'] = $request->amount_total;

                    if ($request->selected_payment_term > 0) {
                        $data['merchant_to_pay_finance_fee_duration'] = $request->selected_payment_term;
                    }
                    if($request->direct_payment_fee_by){
                        $data['direct_payment_fee_by'] = $request->direct_payment_fee_by === 'seller' ? 'merchant' : 'customer';
                    }

                    $isExistPending = \App\Models\PendingInvoice::where('merchant_company_id',$company->id)->where('odoo_invoice_id',$request->invoice_id)->first();
                    $newInvoice = null;
                    if($isExistPending){
                        $newInvoice = $isExistPending;
                                if($isExistPending['invoice_origin'] != 'harvv' && $isExistPending['invoice_destination'] != 'odoo'){
                                    $data['description'] = $request->notes;
                                }else{
                                    $json_data = json_decode($isExistPending['json_data'], true);
                                    $data['description'] = $json_data['description'];
                                }
                            }else{
                                $newInvoice = new \App\Models\PendingInvoice();
                                $newInvoice->invoice_origin = 'odoo';
                                $newInvoice->invoice_destination ='harvv';
                                $newInvoice->merchant_user_id = $user->id;
                                $newInvoice->merchant_company_id = $company->id;
                                $newInvoice->odoo_invoice_id = $request->invoice_id;
                                $data['description'] = $request->notes;
                            }

                            $newInvoice->customer_email = $request->customer_email;
                            $newInvoice->customer_company_id = $customer_company->id;
                            $newInvoice->customer_user_id = $user2->id;
                            $newInvoice->json_data = json_encode($data);


                            if (isset($invoice_response['result'][0]['journal_id']) && is_array($invoice_response['result'][0]['journal_id'])) {
                                $newInvoice->odoo_journal_id = $invoice_response['result'][0]['journal_id'][0];
                            }

                            if ($company->invoice_template) {
                                if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                    $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                                }
                            }else if($company->company_logo){
                                $data = [
                                    "logo_url" => $company->company_logo,
                                    "accent_color" => '#E93A7D',
                                    "is_white_label" => false
                                ];
                                $newInvoice->invoice_template_json = json_encode($data);
                            }
                            else{
                                $data = [
                                    'accent_color' => '#E93A7D',
                                    'logo_url' => url('/assets/img/brand/qp.png'),
                                    'is_white_label' => false
                                ];

                                $newInvoice->invoice_template_json = json_encode($data);
                            }

                            if($request->payment_option == 'net_terms'){
                                $newInvoice->type = 'net-terms';
                            }else if($request->payment_option == 'direct_payment'){
                                $newInvoice->type = 'direct-payment';
                            }else{
                                $newInvoice->type = 'both';
                            }

                            $newInvoice->save();

                            $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                            $newInvoice->payment_link = $registerUrl;
                            $newInvoice->save();
                            $action = $is_update == 1 ? 'updated' : 'created';

                            Log::info(message: 'Pending invoice id '.$action.' with id - '.$newInvoice->id);

                }else{
                    Log::info('association found.');
                    /* create record in invoices table */
                    $isExistInvoice = Invoice::where('merchant_company_id',$company->id)->where('odoo_invoice_id',$request->invoice_id)->first();
                    $invoice = null;
                    if($isExistInvoice){
                        $invoice = $isExistInvoice;
                    }else{
                        $invoice = new Invoice();
                        $invoice->odoo_invoice_id = $request->invoice_id;
                        $invoice->merchant_user_id = $user->id;
                        $invoice->merchant_company_id = $company->id;
                        $invoice->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                        $invoice->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];
                        $invoice->invoice_destination ='harvv';
                        $invoice->invoice_origin = 'odoo';
                        $invoice->description = $request->notes;
                    }
                    $invoice->direct_payment_fee_by = $request->direct_payment_fee_by === 'seller' ? 'merchant' : 'customer';

                    if ($user2) {
                        $invoice->customer_company_id = $customer_company->id;
                        $invoice->customer_user_id = $user2->id;
                    }

                    if (isset($invoice_response['result'][0]['journal_id']) && is_array($invoice_response['result'][0]['journal_id'])) {
                        $invoice->odoo_journal_id = $invoice_response['result'][0]['journal_id'][0];
                    }
                    $invoice->due_date = $request->due_date;
                    $invoice->total_amount = $request->amount_total;

                    if($request->payment_option == 'net_terms'){
                        $invoice->type = 'net-terms';
                    }else if($request->payment_option == 'direct_payment'){
                        $invoice->type = 'direct-payment';
                    }else{
                        $invoice->type = 'both';
                    }

                    if ($company->invoice_template) {
                        if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                            $invoice->invoice_template_json = $company->invoice_template->jsonData;
                        }
                    }
                    else if($company->company_logo){
                        /* for custom company logo */
                        $data = [
                            "logo_url" => $company->company_logo,
                            "accent_color" => '#E93A7D',
                            "is_white_label" => false
                        ];
                        $invoice->invoice_template_json = json_encode($data);

                    }else{
                        $data = [
                            'accent_color' => '#E93A7D',
                            'logo_url' => url('/assets/img/brand/qp.png'),
                            'is_white_label' => false
                        ];

                        $invoice->invoice_template_json = json_encode($data);
                    }


                    // Initialize the flags
                    $is_check_30 = false;
                    $is_check_60 = false;
                    $is_check_90 = false;

                    // Check if 30, 60, or 90 are present in the array
                    if (in_array('30', $request->available_payment_terms)) {
                        $is_check_30 = true;
                    }

                    if (in_array('60', $request->available_payment_terms)) {
                        $is_check_60 = true;
                    }

                    if (in_array('90', $request->available_payment_terms)) {
                        $is_check_90 = true;
                    }

                    $invoice->offered_package_json_data = json_encode([
                        'is_check_30_days' => $is_check_30,
                        'is_check_60_days' => $is_check_60,
                        'is_check_90_days' => $is_check_90,
                    ]);

                    $invoice->save();


                    $lineItemsData = json_decode($request->line_items_data, true);


                    if (sizeof($lineItemsData) > 0) {
                        foreach ($lineItemsData as $item) {
                            $isExistInvoiceItem = InvoiceItem::where('merchant_company_id',$company->id)->where('invoice_id',$invoice->id)->where('odoo_product_id',$item['product_id'])->first();
                            $invoice_item = null;
                            if($isExistInvoiceItem){
                                $invoice_item = $isExistInvoiceItem;
                            }else{
                                $invoice_item = new InvoiceItem();
                                $invoice_item->merchant_user_id = $user->id;
                                $invoice_item->merchant_company_id = $company->id;
                                $invoice_item->odoo_product_id = $item['product_id'];
                                $invoice_item->invoice_id = $invoice->id;
                            }

                            $invoice_item->customer_user_id = $user2->id;
                            $invoice_item->customer_company_id = $customer_company->id;

                            $invoice_item->name = $item['product'];
                            $invoice_item->price = $item['price_unit'];
                            $invoice_item->description = $item['product_description'];

                            $invoice_item->odoo_account_id = $item['account_id'];
                            $invoice_item->is_taxable = $item['is_taxable'];
                            $invoice_item->qty = $item['quantity'];
                            $invoice_item->save();

                        }
                    }

                    if ($request->amount_tax > 0) {
                        $isExistFeeConfg = \App\Models\InvoiceOatfiFeeConfiguration::where('invoice_id',$invoice->id)->where('title','Product Tax')->first();
                        $newfeeConfig = null;
                        if($isExistFeeConfg){
                            $newfeeConfig = $isExistFeeConfg;
                        }else{
                            $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                        }
                        $newfeeConfig->invoice_id = $invoice->id;
                        $newfeeConfig->title = 'Product Tax';
                        $newfeeConfig->amount = $request->amount_tax;
                        $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];
                        $newfeeConfig->save();
                    }

                    if ($request->selected_payment_term > 0) {
                        $invoice->merchant_to_pay_finance_fee_duration = $request->selected_payment_term;
                    }

                    $invoice->save();

                    $registerUrl = env('APP_URL') . '/invoice/payment/' . $invoice->uuid;
                    $invoice->payment_link = $registerUrl;

                    $invoice->save();


                }
            }else{
                Log::info('process started for pending_invoices - no customer record found.');
                /* create record in pending_invoices */
                // Initialize the flags
                $is_check_30 = false;
                $is_check_60 = false;
                $is_check_90 = false;

                // Check if 30, 60, or 90 are present in the array
                if (in_array('30', $request->available_payment_terms)) {
                    $is_check_30 = true;
                }

                if (in_array('60', $request->available_payment_terms)) {
                    $is_check_60 = true;
                }

                if (in_array('90', $request->available_payment_terms)) {
                    $is_check_90 = true;
                }
                /* create record in pending_invoices */
                $data['durations'] = [
                    'is_check_30_days' => $is_check_30,
                    'is_check_60_days' => $is_check_60,
                    'is_check_90_days' => $is_check_90
                ];

                $data['due_date'] = $request->due_date;

                if($request->payment_option == 'net_terms'){
                    $data['type'] = 'net-terms';
                }else if($request->payment_option == 'direct_payment'){
                    $data['type'] = 'direct-payment';
                }else{
                    $data['type'] = 'both';
                }

                $total = 0;
                $item_arra = [];
                $total_tax = 0;
                $sub_total = 0;


                $lineItemsData = json_decode($request->line_items_data, true);

                        if (sizeof($lineItemsData) > 0) {
                            foreach ($lineItemsData as $item) {

                                    $innerItem = [];
                                    $innerItem['name'] = $item['product'];
                                    $innerItem['price'] = $item['price_unit'];
                                    $innerItem['include_tax'] = $item['is_taxable'];
                                    $innerItem['qty'] = $item['quantity'];
                                    $innerItem['odoo_product_id'] = $item['product_id'];
                                    $innerItem['odoo_account_id'] = $item['account_id'];
                                    $innerItem['description'] = $item['product_description'];
                                    $innerItem['sub_total'] = $item['price_unit'] * $item['quantity'];

                                    if ($innerItem['include_tax']) {
                                        $innerItem['tax_id'] = $item['tax_id'];
                                        $innerItem['tax_amount'] = $item['total_tax'];
                                        $innerItem['tax_amount_type'] = $item['tax_type'];
                                    }

                                    $item_arra[] = $innerItem;

                            }
                        }

                        $data['items'] = $item_arra;

                        $data['tax'] = [
                            'type' => '$', /* need to choose */
                            'value' => null, // should be tax_amount here - need to consult MU
                            'amount' => $request->amount_tax
                        ];

                        $data['total'] = $request->amount_total;

                        if ($request->selected_payment_term > 0) {
                            $data['merchant_to_pay_finance_fee_duration'] = $request->selected_payment_term;
                        }
                        if($request->direct_payment_fee_by){
                            $data['direct_payment_fee_by'] = $request->direct_payment_fee_by === 'seller' ? 'merchant' : 'customer';
                        }
                        $isExistPending = \App\Models\PendingInvoice::where('merchant_company_id',$company->id)->where('odoo_invoice_id',$request->invoice_id)->first();
                        $newInvoice = null;
                        if($isExistPending){
                            $newInvoice = $isExistPending;

                            if($isExistPending['invoice_origin'] != 'harvv' && $isExistPending['invoice_destination'] != 'odoo'){
                                    $data['description'] = $request->notes;
                                }else{
                                    $json_data = json_decode($isExistPending['json_data'], true);
                                    $data['description'] = $json_data['description'];
                                }
                        }else{
                            $newInvoice = new \App\Models\PendingInvoice();
                            $newInvoice->merchant_user_id = $user->id;
                            $newInvoice->merchant_company_id = $company->id;
                            $newInvoice->odoo_invoice_id = $request->invoice_id;
                            $newInvoice->invoice_destination ='harvv';
                            $newInvoice->invoice_origin = 'odoo';
                            $data['description'] = $request->notes;
                        }

                        if (isset($invoice_response['result'][0]['journal_id']) && is_array($invoice_response['result'][0]['journal_id'])) {
                            $newInvoice->odoo_journal_id = $invoice_response['result'][0]['journal_id'][0];
                        }
                        $newInvoice->customer_email = $request->customer_email;
                        $newInvoice->json_data = json_encode($data);


                            if ($company->invoice_template) {
                                if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                    $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                                }
                            }else if($company->company_logo){
                                $data = [
                                    "logo_url" => $company->company_logo,
                                    "accent_color" => '#E93A7D',
                                    "is_white_label" => false
                                ];
                                $newInvoice->invoice_template_json = json_encode($data);
                            }
                            else{
                                $data = [
                                    'accent_color' => '#E93A7D',
                                    'logo_url' => url('/assets/img/brand/qp.png'),
                                    'is_white_label' => false
                                ];

                                $newInvoice->invoice_template_json = json_encode($data);
                            }

                            $newInvoice->save();
                            if($request->payment_option == 'net_terms'){
                                $newInvoice->type = 'net-terms';
                            }else if($request->payment_option == 'direct_payment'){
                                $newInvoice->type = 'direct-payment';
                            }else{
                                $newInvoice->type = 'both';
                            }

                            $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                            $newInvoice->payment_link = $registerUrl;

                            $newInvoice->save();
                            $action = $is_update == 1 ? 'updated' : 'created';

                            Log::info('Pending invoice id '.$action.' with id - '.$newInvoice->id);
            }

            $new->save();
            $action = $is_update == 1 ? 'updated' : 'created';
            Log::info('Odoo invoice '.$action.' in odoo_invoices table with id - '.$new->id);
            /*if($odoo_configuration){
                $updatingInvoicePaymentRef = $this->odooService->updateInvoicePaymentReference($odoo_configuration->db_name, $odoo_configuration->company_url, $odoo_configuration->user_email, $odoo_configuration->api_token,$request->invoice_id,$registerUrl);
                Log::info('Payment reference updated for odoo invoice id - '.$request->invoice_id);
            }*/


            return $new->id;
        }catch(\Exception $exception){
            $action = $is_update == 1 ? 'update' : 'insertion';
            Log::error('Error while '.$action.' in third party odoo table '.$exception->getMessage());
        }
    }

    public function createUserOrCompany($request,$merchant_user){
        /* create customer record in users table */
        $user = new User();
        $user->first_name = $request['customer_name'];
        $user->email = $request['customer_email'];
        $user->type = 'customer';
        $user->save();

        Log::info('User created with id - '.$user->id);

        $company = new Company();
        if($request['customer_company']!='None'){
            $company->company_name = $request['customer_company'];
        }
        $company->platform = 'odoo';
        $company->save();

        Log::info('Company created with id - '.$company->id);

        $company_user = new CompanyUser();
        $company_user->user_id = $user->id;
        $company_user->company_id = $company->id;
        $company_user->save();

        return $user;

    }


    public function createOdooInvoice_(Request $request)
    {
        Log::info('Create Odoo Invoice process initiated.', $request->all());
        try {
            $userEmail = strtolower($request->user_email);
            $user = User::where('email', $userEmail)->first();
            $new = new OdooInvoice();
            $new->odoo_invoice_id = $request->invoice_id;
            $new->total_amount = $request->amount_total;
            $new->customer_name = $request->customer_name;
            $new->customer_email = $request->customer_email;
            $new->due_date = $request->due_date;
            $new->currency = 'USD'; //$request->currency_id;
            $new->notes = $request->notes;
            $new->line_items_data = $request->line_items_data;
            $new->status = $request->status;
            $new->user_email = $userEmail;

            if ($user) {
                $new->user_id = $user->id;
                $company = $user->company();
                if($company){
                    $new->merchant_company_id = $company->id;
                }else{
                    Log::info('No company found for merchant - '.$user->id);
                }
            }

            /* customer stuff */
            $customerEmail = strtolower($request->customer_email);
            $user2 = User::where('email', $customerEmail)->first();
            if ($user2) {
                $customer_company = $user2->company();
                if($customer_company){
                    $new->customer_company_id = $customer_company->id;
                }else{
                    Log::info('No company found for customer - '.$user2->id);
                }
            }else{
                Log::info('No customer found with email while creating odoo invoice - '.$customerEmail);
            }

            $new->save();
        } catch (\Exception $exception) {
            Log::error('Error while storing odoo invoice' . $exception->getMessage());
        }

        return true;
    }

    public function createOdooInvoice_2(Request $request)
    {
        Log::info('Create Odoo Invoice process initiated.', $request->all());
        try {
            $userEmail = strtolower($request->user_email);
            $user = User::where('email', $userEmail)->first();
            $new = new OdooInvoice();
            $new->odoo_invoice_id = $request->invoice_id;
            $new->total_amount = $request->amount_total;
            $new->customer_name = $request->customer_name;
            $new->customer_email = $request->customer_email;
            $new->due_date = $request->due_date;
            $new->currency = 'USD'; //$request->currency_id;
            $new->notes = $request->notes;
            $new->line_items_data = $request->line_items_data;
            $new->status = $request->status;
            $new->user_email = $userEmail;

            if ($user) {
                $new->user_id = $user->id;
                $company = $user->company();
                if ($company) {
                    $new->merchant_company_id = $company->id;
                    $odoo_configuration = OdooUserConfiguration::where('company_id', $company->id)->first();
                    $invoice_response = $this->odooService->getInvoice($odoo_configuration->db_name, $odoo_configuration->company_url, $odoo_configuration->user_email, $odoo_configuration->api_token, $request->invoice_id);
                    if($invoice_response){
                        $new->json_data = json_encode($invoice_response);
                    }
                } else {
                    Log::info('No company found for merchant - ' . $user->id);
                }
            }

            /* customer stuff */
            $customerEmail = strtolower($request->customer_email);
            $user2 = User::where('email', $customerEmail)->first();
            if ($user2) {
                $customer_company = $user2->company();
                if ($customer_company) {
                    $new->customer_company_id = $customer_company->id;
                } else {
                    Log::info('No company found for customer - ' . $user2->id);
                }
                $association = MerchantCustomer::where('company_id', $company->id)->where('customer_company_id', $customer_company->id)->where('status', 1)->first();
                if ($association) {
                    /* create record in invoices table */
                    $new = new Invoice();

                    $new->direct_payment_fee_by = $request->direct_payment_fee_by === 'seller' ? 'merchant' : 'customer';
                    $new->merchant_user_id = $user->id;
                    $new->merchant_company_id = $company->id;
                    $new->customer_company_id = $customer_company->id;
                    $new->customer_user_id = $user2->id;
                    $new->description = @$invoice_response['narration'];
                    $new->due_date = $request->due_date;
                    $new->type = 'FACTORINGFUNDINGLOAN';
                    $new->odoo_invoice_id = $request->invoice_id; // adding odoo invoice_id

                    // Initialize the flags
                    $is_check_30 = false;
                    $is_check_60 = false;
                    $is_check_90 = false;

                    // Check if 30, 60, or 90 are present in the array
                    if (in_array('30', $request->available_payment_terms)) {
                        $is_check_30 = true;
                    }

                    if (in_array('60', $request->available_payment_terms)) {
                        $is_check_60 = true;
                    }

                    if (in_array('90', $request->available_payment_terms)) {
                        $is_check_90 = true;
                    }

                    $new->offered_package_json_data = json_encode([
                        'is_check_30_days' => $is_check_30,
                        'is_check_60_days' => $is_check_60,
                        'is_check_90_days' => $is_check_90,
                    ]);
                    $new->save();

                    $lineItemsData = json_decode($request->line_items_data, true);


                    if (sizeof($lineItemsData) > 0) {
                        foreach ($lineItemsData as $item) {
                            $invoice_item = new InvoiceItem();
                            $invoice_item->merchant_user_id = $user->id;
                            $invoice_item->merchant_company_id = $company->id;
                            $invoice_item->customer_user_id = $user2->id;
                            $invoice_item->customer_company_id = $customer_company->id;
                            $invoice_item->invoice_id = $new->id;

                            $invoice_item->name = $item['product'];
                            $invoice_item->price = $item['price_unit'];
                            $invoice_item->description = $item['product_description'];
                            $invoice_item->odoo_product_id = $item['product_id'];
                            $invoice_item->odoo_account_id = $item['account_id'];
                            $invoice_item->is_taxable = $item['is_taxable'];
                            $invoice_item->qty = $item['quantity'];
                            $invoice_item->save();

                        }
                    }
                    $new->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                    $new->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];
                    if ($request->selected_payment_term > 0) {
                        $new->merchant_to_pay_finance_fee_duration = $request->selected_payment_term;
                    }
                    $new->save();
                    Log::info('invoice id ' . $new->id);

                    try {
                        $attributesArray = ['userId' => $user->id, 'user_email' => $user->email, 'company_id' => $company->id, 'company_name' => $company->company_name, 'invoice_details' => $new->toArray(), 'invoice_item_details' => $request->line_items_data,
                        'buyer_company_name' => $customer_company->company_name
                    ];

                        $customerIoResponse = $this->trackEvent($user->id, 'invoice_created', $attributesArray);
                    } catch (\Exception $exception) {
                        Log::error('Error while tracking info in odoocontroller customer.io - ' . $exception->getMessage());
                    }

                    if ($invoice_response) {
                        $new->json_data = json_encode($invoice_response);
                        if (isset($invoice_response[0]['amount_total'])) {
                            $new->total_amount = round($invoice_response[0]['amount_total'], 2);
                        }

                        if (isset($invoice_response[0]['amount_tax'])) {
                            $totalTax = $invoice_response[0]['amount_tax'];
                            if ($totalTax > 0) {
                                $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                                $newfeeConfig->invoice_id = $new->id;
                                $newfeeConfig->title = 'Product Tax';
                                $newfeeConfig->amount = $totalTax;
                                $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];

                                /* invoice_item_id*/
                                $newfeeConfig->save();
                            }
                        }

                    }
                    $new->save();

                } else {
                    /* create record in pending_invoices table */
                    $is_check_30 = false;
                    $is_check_60 = false;
                    $is_check_90 = false;

                    // Check if 30, 60, or 90 are present in the array
                    if (in_array('30', $request->available_payment_terms)) {
                        $is_check_30 = true;
                    }

                    if (in_array('60', $request->available_payment_terms)) {
                        $is_check_60 = true;
                    }

                    if (in_array('90', $request->available_payment_terms)) {
                        $is_check_90 = true;
                    }

                    $data['durations'] = [
                        'is_check_30_days' => $is_check_30,
                        'is_check_60_days' => $is_check_60,
                        'is_check_90_days' => $is_check_90,
                    ];

                    $data['description'] = @$invoice_response['narration'];
                    $data['due_date'] = $request->due_date;
                    $data['type'] = 'FACTORINGFUNDINGLOAN';

                    $total = 0;
                    $item_arra = [];
                    $total_tax = 0;
                    $sub_total = 0;

                    $lineItemsData = json_decode($request->line_items_data, true);


                    if (sizeof($lineItemsData) > 0) {
                        foreach ($lineItemsData as $item) {

                            $innerItem = [];
                            $innerItem['name'] = $item['product'];
                            $innerItem['price'] = $item['price_unit'];
                            $innerItem['include_tax'] = $item['is_taxable'];
                            $innerItem['qty'] = $item['quantity'];
                            $innerItem['odoo_product_id'] = $item['product_id'];
                            $innerItem['odoo_account_id'] = $item['account_id'];
                            $innerItem['description'] = $item['product_description'];
                            $innerItem['sub_total'] = $item['price_unit'] * $item['quantity'];
                            $item_arra[] = $innerItem;

                            if ($item['is_taxable']) {
                                $innerItem['tax_id'] = $item['tax_id'];
                                $innerItem['tax_amount'] = $item['total_tax'];
                                $innerItem['tax_amount_type'] = $item['tax_type'];
                            }
                        }
                    }

                    $data['items'] = $item_arra;
                    $data['tax'] = [
                        'type' => '$',
                        'value' => null, // should be tax_amount here - need to consult MU
                        'amount' => @$invoice_response[0]['amount_tax']
                    ];

                    if ($invoice_response) {
                        if (isset($invoice_response[0]['amount_total'])) {
                            $data['total'] = round($invoice_response[0]['amount_total'], 2);
                        }
                    }

                    if ($request->selected_payment_term > 0) {
                        $data['merchant_to_pay_finance_fee_duration'] = $request->selected_payment_term;
                    }

                    $data['direct_payment_fee_by'] = $request->direct_payment_fee_by === 'seller' ? 'merchant' : 'customer';

                    $newInvoice = new \App\Models\PendingInvoice();
                    $newInvoice->merchant_user_id = $user->id;
                    $newInvoice->merchant_company_id = $company->id;
                    $newInvoice->customer_email = $request->customer_email;
                    $newInvoice->customer_company_id = $customer_company->id;
                    $newInvoice->customer_user_id = $user2->id;
                    $newInvoice->json_data = json_encode($data);
                    $newInvoice->odoo_invoice_id = $request->invoice_id;
                    $newInvoice->save();

                    $registerUrl = route('customer.invoices.pending');
                    Log::info('register url ' . $registerUrl);
                    \Illuminate\Support\Facades\Mail::to($request->customer_email)->send(new \App\Mail\PendingInvoiceExistingCustomer($request->customer_email, $registerUrl, $total, $company, true));


                }
            } else {
                Log::info('No customer found with email while creating odoo invoice - ' . $customerEmail);
            }

            $new->save();
        } catch (\Exception $exception) {
            Log::error('Error while storing odoo invoice' . $exception->getMessage());
        }

        return true;
    }

    public function createOdooPaymentLink(Request $request){
        Log::info('incoming request for payment link request - ' . json_encode($request->all()));
        $userEmail = strtolower($request->user_email);
        $user = User::where('email', $userEmail)->first();
        $registerUrl = null;

        $company_id = null;
        if ($user) {
            $company = $user->company();
            if ($company) {
                $company_id = $company->id;
            }
            //$configuration = OdooUserConfiguration::where('user_email', $request->user_email)->first();
        }

         $invoice = Invoice::where('merchant_company_id',$company_id)->where('odoo_invoice_id',$request->invoice_id)->first();
        if($invoice){
            $registerUrl = $invoice['payment_link'];
        }else{
            $pending_invoice = PendingInvoice::where('merchant_company_id',$company_id)->where('odoo_invoice_id',$request->invoice_id)->first();
            if($pending_invoice){
                $registerUrl = $pending_invoice['payment_link'];
            }
        }

        return $registerUrl;
    }

    public function invoiceEmailCheck(Request $request)
    {
        Log::info('incoming request - ' . json_encode($request->all()));
        $registerUrl = null;
        $html = null;

        $userEmail = strtolower($request->user_email);
        $user = User::where('email', $userEmail)->first();
        $company_id = null;
        if ($user) {
            $company = $user->company();
            if ($company) {
                $company_id = $company->id;
            }
            //$configuration = OdooUserConfiguration::where('user_email', $request->user_email)->first();
        }


        $invoice = Invoice::where('merchant_company_id',$company_id)->where('odoo_invoice_id',$request->odoo_invoice_id)->first();
        if($invoice){
            $registerUrl = $invoice['payment_link'];
        }else{
            $pending_invoice = PendingInvoice::where('merchant_company_id',$company_id)->where('odoo_invoice_id',$request->odoo_invoice_id)->first();
            if($pending_invoice){
                $registerUrl = $pending_invoice['payment_link'];
            }
        }

        /*if($configuration){
            $updatingInvoicePaymentRef = $this->odooService->updateInvoicePaymentReference($configuration['db_name'], $configuration['company_url'], $configuration['user_email'], $configuration['api_token'],$request->odoo_invoice_id,$registerUrl);
        }*/
        
        $html='';
        return response()->json(['message' => $html]);

    }

    public function invoiceEmailCheck_2(Request $request)
    {
        Log::info('incoming request - ' . json_encode($request->all()));
        $registerUrl = null;
        $html = null;

        $userEmail = strtolower($request->user_email);
        $user = User::where('email', $userEmail)->first();
        $company_id = null;
        if ($user) {
            $company = $user->company();
            if ($company) {
                $company_id = $company->id;
            }
        }

        $invoice = Invoice::where('merchant_company_id',$company_id)->where('odoo_invoice_id',$request->odoo_invoice_id)->first();
        if($invoice){
            $registerUrl = env('APP_URL').'/invoice/payment/'.$invoice['uuid'];
        }

        if ($registerUrl) {
            $html = '<h5><a href="' . $registerUrl . '" target="_blank">Pay with Harvv</a></h5>';
        } else {
            $html = '';
        }
        return response()->json(['message' => $html]);

    }

    public function invoiceEmailCheck_(Request $request)
    {
        Log::info('incoming request - ' . json_encode($request->all()));
        $registerUrl = null;
        $html = null;

        $userEmail = strtolower($request->user_email);
        //$userEmail = 'umair.gurchani@qisstpay.com';
        $user = User::where('email', $userEmail)->first();
        $company_id = null;
        if ($user) {
            Log::info('User found during odoo invoice email check with id - ' . $user->id);
            $company = $user->company();
            if ($company) {
                $company_id = $company->id;
            }
        } else {
            Log::info('No user found during odoo invoice email check.');
            $html = '<h4><a href="https://www.google.com/" target="_blank">Click heree</a> to visit Google!</h4>';
            return response()->json(['message' => $html]);
        }

        $customer_user = User::where('email', $request->partner_email)->first();

        if ($customer_user) {
            Log::info('Variables:', ['merchant user id' => $user->id, 'customer user id' => $customer_user->id]);

            $merchant_customers = MerchantCustomer::where('merchant_user_id', $user->id)->where('customer_user_id', $customer_user->id)->where('status', 1)->first();
            if ($merchant_customers) {
                /* find in invoice table */
                $invoice = Invoice::where('merchant_company_id', $company_id)->where('odoo_invoice_id', $request->odoo_invoice_id)->first();
                Log::info('check4');
                if ($invoice) {
                    $registerUrl = route('customer.invoices.detail', encrypt($invoice->id));
                }
            } else {
                $pending_invoice = PendingInvoice::where('merchant_company_id', $company_id)->where('odoo_invoice_id', $request->odoo_invoice_id)->first();

                $registerUrl = route('customer.invoices.pending');
                Log::info('check5');
            }
        } else {
            Log::info('check6');
            $pending_invoice = PendingInvoice::where('merchant_company_id', $company_id)->where('odoo_invoice_id', $request->odoo_invoice_id)->first();
            if ($pending_invoice) {
                $apiKey = \App\Models\MerchantApiKey::where('company_id', $company_id)->where('status', 1)->first();
                $apiToken = null;
                if (!$apiKey) {
                    /* CREATE API KEY */
                    $newAPI = new \App\Models\MerchantApiKey();
                    $newAPI->user_id = $user->id;
                    $newAPI->company_id = $company_id;
                    $newAPI->api_key = generateUniqueKey();
                    $newAPI->save();
                    $apiToken = $newAPI->api_key;
                } else {
                    $apiToken = $apiKey->api_key;
                }
                $registerUrl = url('register') . '?token=' . $apiToken . '&pending_invoice_id=' . encrypt($pending_invoice->id);
            }
        }

        Log::info('Register url  - ' . $registerUrl);

        if ($registerUrl) {
            $html = '<h4>Apply for 30, 60, 90 day net terms using Harvv: <a href="' . $registerUrl . '" target="_blank">Apply Now</a></h4>';
        } else {
            $html = '<h4><a href="https://www.google.com/" target="_blank">Click hereee</a> to visit Google!</h4>';
        }
        return response()->json(['message' => $html]);

    }

    public function isUserEligibleForNetTerms(Request $request){
        /******* params to provide ********
        * user email = merchant email 
        * customer_email = customer/buyer email
        * total_amount = Total amount of the order
        *********/
        $customer_user = User::where('email',$request->customer_email)->first();
        if($customer_user){
            $oatfi_info = $customer_user->company()->oatfi_info;
            if($oatfi_info){
                $result = $this->checkUnderwritingStatus($oatfi_info->oatfi_business_id);

                if (isset($result->status)) {
                    $creditLimit_cents = $result->creditLimit ?? 0;
                    $cents = (float)($request->total_amount * 100);

                    if ($creditLimit_cents >= $cents) {
                        /* proceed with the transaction */
                        $html_content = '<h1>Invoice Terms And Conditions</h1>
<p>1. On the due date, you will need to manually send the repayment amount. The amount must be sent before or on the due date to avoid any late fees. Please note that the actual amount you need to send may vary depending on the payment method you choose, to cover the transfer fees. Please send the repayment amount to the following bank account:</p>
<p><b>Bank Account Number:</b> 9810012871500903<br><b>Routing Number:</b> 084106768</p>
<p>2. To give you some flexibility, we&apos;ve included a 3-day grace period after the due date to avoid any late fees. However, if your payment isn&apos;t received by the 4th day, a late fee will be applied. This starts with a 2% charge on the outstanding amount. To avoid further charges, it&apos;s best to settle the payment as soon as possible. If the payment remains unpaid after the initial late fee, an additional 1% fee will be added each week until the full balance is settled.</p>
<p>3. If a line item is a deposit, it is considered "Shipped," and the Buyer is responsible for repayment. If the Seller materially breaches their contract or PO delivery date by at least 30 days, the Seller must pay QisstPay/Harvv, and we will reimburse the Buyer.</p>
<p>4. For unshipped items (excluding deposit line items), late payment fees are the Buyer&apos;s responsibility. However, the Seller is liable for the initial repayment amount until the item is shipped. If the contract is materially breached or more than 30 days late, the Seller must repay Harvv/QisstPay, which may be done via autodraft or deduction from payouts.</p>
<p>5. A rollover of terms can only be approved at the sole discretion of QisstPay/Harvv and must be requested on or before the due date.</p>
<p>6. All the payments will be handled through Harvv and you are agreeing to the general Terms & Conditions by Harvv.</p>
<p><i>Accepting these terms will automatically update the invoice details shown above including the due-date and the total amount to be paid.</i></p>';

                        return response()->json(['is_allow' => true,'html_net_terms_content'=>$html_content]);
                    }else{
                        return response()->json(['is_allow' => false,'html_net_terms_content'=>null]);
                    }
                }

            }
        }
    }

    public function getPaymentLink(Request $request){
        Log::info('incoming request - ' . json_encode($request->all()));
        $paymentLink = null;

        $userEmail = strtolower($request->user_email);
        $user = User::where('email', $userEmail)->first();
        $company_id = null;
        if ($user) {
            $company = $user->company();
            if ($company) {
                $company_id = $company->id;
            }
        }

        $invoice = Invoice::where('merchant_company_id',$company_id)->where('odoo_invoice_id',$request->odoo_invoice_id)->first();
        if($invoice){
            $paymentLink = $invoice['payment_link'];
        }else{
            $pending_invoice = PendingInvoice::where('merchant_company_id',$company_id)->where('odoo_invoice_id',$request->odoo_invoice_id)->first();
            if($pending_invoice){
                $paymentLink = $pending_invoice['payment_link'];
            }
        }
        return response()->json(['payment_link' => $paymentLink]);
    }

    public function getQuotationInfo(Request $request){
        dd('testing');
        //$quotationId = $request->quotation ?? 0;
        $db = 'odoo17';
        $url = 'https://odoo17.harvv.com';
        $username = 'umair.khan@harvv.com';
        $password = '979bf05379b5dc093347830837827b6fe3cac779';
        $quotationId = 66;
        //$getInfo = $this->odooService->getOdooQuotationInfo($db, $url, $username, $password,$quotationId);
       // dd('info1',json_encode($getInfo));
        //$confirmQuotation = $this->odooService->confirmQuotation($db, $url, $username, $password,$quotationId);
        //dd('info2',json_encode($confirmQuotation));
        dd('test');
        $invoiceData = [
            'payment_reference' =>'https://odoo17.harvv.com',
            'financing_term_options' => [[6, 0, []]],
            'selected_payment_term' => '30',
            'payment_option' => 'net_terms',
            'direct_payment_fee_by' => 'buyer'
        ];

        $id = 31;
        Log::info('updated params separate function '.json_encode($invoiceData));
        Log::info('updated id '.$id);
        $odooInvoiceId = $this->odooService->updateInvoice($db, $url, $username, $password,$id, $invoiceData);
        dd('xxx',$odooInvoiceId);
    }
}