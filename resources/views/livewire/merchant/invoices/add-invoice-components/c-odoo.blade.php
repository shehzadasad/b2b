<?php

use App\Models\OdooDatabaseModels\OdooCustomer;
use App\Models\OdooDatabaseModels\OdooProduct;
use App\Models\OdooDatabaseModels\OdooAccount;
use App\Models\OdooDatabaseModels\OdooTax;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\MerchantCustomer;
use App\Models\User;
use App\Models\InvoiceItem;
use App\Mail\NotifiyingCustomerOnInvoiceCreation;
use Illuminate\Support\Facades\Log;
use App\Services\OdooService;

new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\OatfiConnect;
    use \App\Traits\CustomerIo;
    public $user;
    public $po_number;
    public $lead_time;
    public $lead_time_unit = 'days';
    public $inner_search;
    public $is_check_30_days = false,
        $is_check_60_days = false,
        $is_check_90_days = false;
    public $is_merchant_fee_days = 30;
    public $invoice_description, $due_date;
    public $customers = [];
    public $odoo_customers = [];
    public $taxes = [];
    public $accounts = [];
    public $products = [];
    public $filteredProducts = [];
    public $journals = [];
    public $line_items = [];
    public $chosen_customer, $chosen_account, $chosen_journal;
    public $invoice_template_json, $checkTemplateSetting, $preview_invoice_template_json;
    public $discount_amount = null;

    public $tax_amount = null;

    public $types = [];
    public $selected_type = '';

    public $company;
    public $new_email;

    public $discountType = '$';
    public $taxType = '$';

    public $isOdooConnected = false;
    public $createOdooInvoiceFlag = true;
    public $odoo_user_configuration = null;

    protected $odooService;

    public $is_default_design_selected = true;
    public $can_select_template = false;
    public $direct_payment_fee_by = 'customer';
    public $save_invoice_data = false;
    public $show_modal = false;
    public $activeTab = '';
    public $payment_offer = 'net-terms';

    public $quotation_id;
    public $isConfirmedQuotation = false;
    public $showContent = false;
    public $odoo_q_customer;
    public $odoo_q_journal;
    public $odoo_q_line_items=[];
    public $odoo_quotation = null;

    public $rainforestAndOatfi=[];

    public $invoice_flow_option;
    public $IsquotationFlow = false;
    public $IsInvoiceUpdateFlow = false;
    public $IsNewInvoiceFlow = false;
    public $showContentInvoiceUpdate = false;

    public $odoo_inv_id=null;
    public $odooInvoiceInfo = null;
    public $subscription = false;
    public $cc_emails = null;
    public $bcc_emails = null;

    protected $listeners = ['valuesForAdditionalEmailsFromChildComponent'];

    public function setPaymentOffer($offer)
    {
        $this->payment_offer = $offer;
    }

    public function valuesForAdditionalEmailsFromChildComponent($cc_emails,$bcc_emails){
        Log::info('Additional Emails json - '.json_encode($cc_emails));
        Log::info('BCC Emails json - '.json_encode($bcc_emails));
        $this->cc_emails = $cc_emails;
        $this->bcc_emails = $bcc_emails;
    }

    public function setFieldsToDefault(){
        $this->direct_payment_fee_by = 'customer';
        $this->payment_offer = 'net-terms';
        $this->lead_time_unit = 'days';
        $this->is_check_30_days = false;
        $this->is_check_60_days = false;
        $this->is_check_90_days = false;
        $this->is_merchant_fee_days = 30;
        $this->invoice_description = null;
        $this->due_date = null;
        $this->customers = [];
        $this->odoo_customers = [];
        $this->taxes = [];
        $this->accounts = [];
        $this->products = [];
        $this->filteredProducts = [];
        $this->journals = [];
        $this->line_items = [];
        $this->chosen_customer = null;
        $this->chosen_account = null;
        $this->chosen_journal = null;
        $this->invoice_template_json = null;
        $this->preview_invoice_template_json = null;
        $this->discount_amount = null;
        $this->tax_amount = null;

        $this->quotation_id = null;
        $this->odoo_q_customer = null;
        $this->odoo_q_journal = null;
        $this->odoo_q_line_items=[];
        $this->odoo_quotation = null;
        $this->odooInvoiceInfo = null;
        $this->odoo_inv_id = null;
    }

    public function mount(OdooService $odooService)
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->rainforestAndOatfi = rainForstAndOAtfiConnect($this->company->id);
        $this->odooService = $odooService;

        $checkTemplateSetting = \App\Models\WhiteLabelConfiguration::where('company_id', $this->company->id)->first();
        if ($checkTemplateSetting) {
            $this->invoice_template_json = json_decode($checkTemplateSetting->jsonData);
            $subscription = \App\Models\UserSubscription::where('company_id', $this->company->id)
                ->latest()
                ->first();
            if ($subscription && $subscription->stripe_price_id == 'price_1OoqATBwrcDavfN8gcW0jF4P') {
                if ($subscription->status == 'ACTIVE') {
                    $this->can_select_template = true;
                }
            }
        }

        /* odoo check */
        $this->isOdooConnected = \App\Models\OdooUserConfiguration::where('company_id', $this->company->id)->exists();
        if ($this->isOdooConnected) {
            $this->odoo_user_configuration = \App\Models\OdooUserConfiguration::where('company_id', $this->company->id)->first();
        }
        $this->addRow();
        if(!$this->rainforestAndOatfi['rainforest'] && !$this->rainforestAndOatfi['oatfi']){
            $this->payment_offer = null;
        }
        if($this->rainforestAndOatfi['rainforest']){
            $this->payment_offer = 'direct-payment';
        }
        if($this->rainforestAndOatfi['oatfi']){
            $this->payment_offer = 'net-terms';
        }


    }


    public function save_preview()
    {
        $this->save_invoice_data = true;
        if ($this->chosen_customer == 'add_new_customer') {
            $this->newCustomer();
        } else {
            $this->save();
        }
    }


    public function addRow()
    {
        $this->line_items[] = ['name' => '', 'description' => '', 'include_tax' => false, 'price' => '', 'qty' => '', 'product_id' => null];
        $this->dispatch('select2forItems');
    }

    public function removeRow($index)
    {
        unset($this->line_items[$index]);
        $this->line_items = array_values($this->line_items);
    }

    public function updatePrice($key, $productId)
    {
        // Fetch the product's price based on $productId
        $product = \App\Models\OdooDatabaseModels\OdooProduct::find($productId);
        if ($product) {
            // Update the price in $line_items array using $key
            $this->line_items[$key]['price'] = $product->list_price;
            $this->line_items[$key]['description'] = $product->description;
        }
    }

    public function save()
    {
        $this->validate([
            'due_date' => 'required|date',
            'invoice_description' => 'required|string',
        ]);
        try {
            if (empty($this->chosen_customer)) {
                $this->dispatch('alert_pop', 'error', 'Please select a customer');
                return false;
            }

            if (count($this->line_items) == 0) {
                $this->dispatch('alert_pop', 'error', 'Please add line items');
            } else {

                $this->validate([
                    'line_items.*.product_id' => 'required|numeric',
                    'line_items.*.price' => 'required|numeric',
                    'line_items.*.qty' => 'required|integer',
                ]);

                /* validation missing for odoo */
                // if ($this->lead_time > 0 && empty($this->po_number)) {
                //     $this->dispatch('alert_pop', 'error', 'Please enter PO number');
                //     return false;
                // }

                if(!$this->rainforestAndOatfi['rainforest'] && !$this->rainforestAndOatfi['oatfi']  && !$this->user->allow_user){
                    $this->dispatch('alert_pop', 'error', 'You do not have any payment option enabled');
                    return false;
                }
                if ($this->payment_offer == 'net-terms' || $this->payment_offer == "both") {
                    if ($this->is_check_30_days || $this->is_check_60_days || $this->is_check_90_days) {

                    } else {
                        $this->dispatch('alert_pop', 'error', 'Please select terms you want customer to opt for in financing');
                        return;
                    }
                }

                if ($this->save_invoice_data) {
                    try {
                        $registerUrl = null;
                        $selected_customer = null;
                        $selected_company = null;
                        $userFind = null;

                        $odooCustomer = OdooCustomer::where('id', $this->chosen_customer)->first();
                        $userFind = User::where('email', $odooCustomer['email'])->first();
                        if ($userFind) {
                            $selected_customer = $userFind;
                            $selected_company = $selected_customer->company();
                            $association = MerchantCustomer::where('customer_user_id', $userFind->id)
                                ->where('company_id', $this->company->id)
                                ->where('status', 1)
                                ->first();
                            if (!$association) {
                                $this->new_email = $odooCustomer['email'];
                                $this->newCustomer();
                                return redirect(route('invoices.pending'));
                            }
                        } else {
                            $this->new_email = $odooCustomer['email'];
                            $this->newCustomer();
                            return redirect(route('invoices.pending'));
                        }


                        if ($selected_company) {
                            $new = new Invoice();

                            $new->direct_payment_fee_by = $this->direct_payment_fee_by;

                            $new->merchant_user_id = $this->user->id;

                            $new->merchant_company_id = $this->company->id;
                            $new->customer_company_id = $selected_company->id;
                            $new->customer_user_id = $selected_customer->id;

                            $new->description = $this->invoice_description;
                            $new->due_date = $this->due_date;
                            $new->type = $this->payment_offer;

                            if (!$this->is_default_design_selected) {
                                $company = $this->company;
                                if ($company->invoice_template) {
                                    if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                        $new->invoice_template_json = $company->invoice_template->jsonData;
                                    }
                                }
                            } else if ($this->company->company_logo) {
                                /* for custom company logo */
                                $data = [
                                    "logo_url" => $this->company->company_logo,
                                    "accent_color" => '#FF007A',
                                    "is_white_label" => false
                                ];
                                $new->invoice_template_json = json_encode($data);

                            } else {
                                $data = [
                                    'accent_color' => '#FF007A',
                                    'logo_url' => url('/assets/img/brand/qp.png'),
                                    'is_white_label' => false
                                ];

                                $new->invoice_template_json = json_encode($data);
                            }

                            $new->offered_package_json_data = json_encode([
                                'is_check_30_days' => $this->is_check_30_days,
                                'is_check_60_days' => $this->is_check_60_days,
                                'is_check_90_days' => $this->is_check_90_days,
                            ]);

                            if (!empty($this->lead_time) && !empty($this->lead_time_unit)) {
                                $new->po_number = $this->po_number ?? '';
                                $new->lead_time = $this->lead_time;
                                $new->lead_time_unit = $this->lead_time_unit;
                            }
                            $new->odoo_journal_id = $this->chosen_journal;
                            $new->save();

                            $total = 0;
                            $total_tax = 0;
                            $total_with_out_tax = 0;
                            if (sizeof($this->line_items) > 0) {
                                foreach ($this->line_items as $item) {
                                    $invoice_item = new InvoiceItem();
                                    $invoice_item->merchant_user_id = $this->user->id;

                                    $invoice_item->merchant_company_id = $this->company->id;

                                    $invoice_item->customer_user_id = $this->chosen_customer;
                                    $invoice_item->customer_company_id = $selected_company->id;

                                    $invoice_item->invoice_id = $new->id;
                                    $product = \App\Models\OdooDatabaseModels\OdooProduct::where('id', $item['product_id'])
                                        ->where('company_id', $this->company->id)
                                        ->first();

                                    if ($product) {
                                        $invoice_item->name = $product['name'];
                                        $invoice_item->price = $product['list_price'];
                                        $invoice_item->description = $product['description'];
                                        $invoice_item->odoo_product_id = $product['odoo_id'];
                                        $invoice_item->odoo_account_id = $item['account_id'];
                                        $invoice_item->is_taxable = $item['include_tax'] ?? 0;
                                        if ($item['include_tax']) {
                                            if ($item['tax_id'] == '') {
                                                $this->dispatch('alert_pop', 'error', 'Please select tax from the desired list.');
                                            }
                                            $odoo_tax = OdooTax::where('id', $item['tax_id'])->first();
                                            $invoice_item->odoo_tax_id = $odoo_tax['odoo_id'];

                                            $item_total = $product['list_price'] * $item['qty'];

                                            if ($odoo_tax['amount_type'] != 'percent') {
                                                $total_tax += $odoo_tax['amount'] * $item['qty'];
                                            } else {
                                                $total_tax += ($item_total * $odoo_tax['amount']) / 100;
                                            }
                                        }
                                        $ptotal = $product['list_price'] * $item['qty'];
                                        $total_with_out_tax = $total_with_out_tax + $ptotal;
                                    }

                                    $invoice_item->qty = $item['qty'];

                                    $invoice_item->save();
                                }
                            }

                            $total = $total_with_out_tax + $total_tax;
                            $new->total_amount = round($total, 2);
                            if ($this->is_merchant_fee_days > 0) {
                                $new->merchant_to_pay_finance_fee_duration = $this->is_merchant_fee_days;
                            }

                            $new->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                            $new->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];
                            $new->save();
                            $registerUrl = env('APP_URL') . '/invoice/payment/' . $new->uuid;
                            $new->payment_link = $registerUrl;
                            $new->invoice_destination ='odoo';

                            $new->save();

                            /*
                             * save data in fee configuration
                             * */

                            if ($total_tax > 0) {
                                $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                                $newfeeConfig->invoice_id = $new->id;
                                $newfeeConfig->title = 'Product Tax';
                                $newfeeConfig->amount = $total_tax;
                                $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];
                                /* invoice_item_id*/
                                $newfeeConfig->save();
                            }

                            $odooService = new OdooService();
                            $odoo_customer_id = null;
                            /* create invoice in odoo */
                            $customer_email = $odooCustomer['email'];
                            $checkForExistingObj = OdooCustomer::where('email', $customer_email)
                                ->where('company_id', $new->merchant_company->id)
                                ->first();

                            $odoo_customer_id = $checkForExistingObj->odoo_id;
                            // Transform the data to match Odoo's expected format
                            $payment_option_odoo = null;
                            $direct_payment_fee_by_odoo = null;
                            $selected_payment_term = null;
                            if($new->type =='net-terms')
                            {
                                $payment_option_odoo = 'net_terms';
                            }else if($new->type == 'direct-payment'){
                                $payment_option_odoo = 'direct_payment';

                            }else if($new->type == 'both'){
                                $payment_option_odoo = 'both';
                            }
                            if($new->direct_payment_fee_by =='customer'){
                                $direct_payment_fee_by_odoo = 'buyer';
                            }else{
                                $direct_payment_fee_by_odoo = 'seller';
                            }

                            if($new->merchant_to_pay_finance_fee_duration > 0) {
                                $selected_payment_term = (string)$new->merchant_to_pay_finance_fee_duration;
                            }else{
                                $selected_payment_term = 'none';
                            }

                            // Decode the JSON data
                            $offeredPackageData = json_decode($new->offered_package_json_data, true);

                            // Initialize an array to store selected payment term options
                            $selectedPaymentTerms = [];

                            // Check each flag in the decoded data and add the corresponding value if it's true
                            if (isset($offeredPackageData['is_check_30_days']) && $offeredPackageData['is_check_30_days']) {
                                $selectedPaymentTerms[] = 30;
                            }
                            if (isset($offeredPackageData['is_check_60_days']) && $offeredPackageData['is_check_60_days']) {
                                $selectedPaymentTerms[] = 60;
                            }
                            if (isset($offeredPackageData['is_check_90_days']) && $offeredPackageData['is_check_90_days']) {
                                $selectedPaymentTerms[] = 90;
                            }

                            $invoiceData = [
                                'move_type' => 'out_invoice',
                                'partner_id' => (int)$odoo_customer_id,
                                'invoice_date' => $new->created_at->format('Y-m-d'),
                                'invoice_date_due' => $new->due_date,
                                'invoice_line_ids' => [],
                                'journal_id' => (int)$this->chosen_journal,
                                'invoice_number' => 'Harvv-' . $new->id,
                                'payment_ref' => $registerUrl
                            ];

                            if (!empty($selectedPaymentTerms)) {
                                $invoiceData['financing_term_options'] = [[6, 0, $selectedPaymentTerms]];
                            }

                            if (!empty($selected_payment_term)) {
                                $invoiceData['selected_payment_term'] = $selected_payment_term;
                            }

                            if (!empty($payment_option_odoo)) {
                                $invoiceData['payment_option'] = $payment_option_odoo;
                            }

                            if (!empty($direct_payment_fee_by_odoo)) {
                                $invoiceData['direct_payment_fee_by'] = $direct_payment_fee_by_odoo;
                            }

                            $invoice = Invoice::find($new->id);

                            $items = $invoice->items;
                            // Add invoice items
                            foreach ($items as $item) {
                                $invoiceData['invoice_lines'][] = [
                                    'product_id' => (int)$item->odoo_product_id,
                                    'name' => $item->name,
                                    'quantity' => $item->qty,
                                    'price_unit' => $item->price,
                                    'account_id' => (int)$item->odoo_account_id,
                                ];
                            }

                            $odooInvoiceId = $odooService->createInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $invoiceData);
                            if ($odooInvoiceId) {
                                $new->odoo_invoice_id = $odooInvoiceId;
                                $new->save();
                                //$updatingInvoicePaymentRef = $odooService->updateInvoicePaymentReference($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId,$registerUrl);
                                $odoo_invoice_id_third_party = $odooService->createInvoiceInOdooThirdPartyDB($new->id,'invoice',$new->total_amount);
                                $setToPost = $odooService->setInvoiceToPosted($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId);
                                Log::info('Third party record created having id - '.$odoo_invoice_id_third_party);
                            }

                            if ($selected_customer) {
                                // Mail::to($selected_customer->email)->send(new NotifiyingCustomerOnInvoiceCreation($selected_customer, $this->user));
                            }


                            /* creation process here */
                            if($this->cc_emails){
                            if(sizeof($this->cc_emails)!=0){
                                foreach($this->cc_emails as $cc_email){
                                    $new_email_rec = new \App\Models\CCBCCEmail();
                                    $new_email_rec->merchant_company_id = $this->company->id;
                                    $new_email_rec->customer_company_id = $selected_company->id;
                                    $new_email_rec->email = $cc_email;
                                    $new_email_rec->type = 'cc';
                                    $new_email_rec->save();
                                }
                                $new->cc_emails = is_array($this->cc_emails) ? implode(',', $this->cc_emails) : '';
                                $new->save();
                            }
                            }

                            if($this->bcc_emails){
                                if(sizeof($this->bcc_emails)!=0){
                                    foreach($this->bcc_emails as $bcc_email){
                                        $new_email_rec = new \App\Models\CCBCCEmail();
                                        $new_email_rec->merchant_company_id = $this->company->id;
                                        $new_email_rec->customer_company_id = $selected_company->id;
                                        $new_email_rec->email = $bcc_email;
                                        $new_email_rec->type = 'bcc';
                                        $new_email_rec->save();
                                    }
                                    $new->bcc_emails = is_array($this->bcc_emails) ? implode(',', $this->bcc_emails) : '';
                                    $new->save();
                                }
                            }

                            notify()->success('Information added successfully');
                            try {

                                $cc_email_string = is_array($this->cc_emails) ? implode(',', $this->cc_emails) : '';
                                $bcc_email_string = is_array($this->bcc_emails) ? implode(',', $this->bcc_emails) : '';

                                $attributesArray = [
                                    'userId' => $this->user->id,
                                    'user_email' => $this->user->email,
                                    'company_id' => $this->company->id,
                                    'company_name' => @$this->company->company_name,
                                    'invoice_details' => $new->toArray(),
                                    'invoice_item_details' => $this->line_items,
                                    'payment_link' => $new->payment_link,
                                    'cc_emails' => $cc_email_string,
                                    'bcc_emails' => $bcc_email_string,
                                    'buyer_company_name' => $selected_company->company_name
                                ];

                                $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                            } catch (\Exception $exception) {
                                Log::error('Error while tracking info in c-odoo customer.io - ' . $exception->getMessage());
                            }
                            return redirect(route('invoices.index'));
                        } else {
                            $this->show_modal = false;
                            $this->dispatch('alert_pop', 'error', 'The selected customer does not have any company.');
                        }
                    } catch (\Exception $exception) {
                        Log::error('Got an error while creating invoice - ' . $exception->getMessage() . ' on line - ' . $exception->getLine());
                        $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
                    }
                } else {

                    if (!$this->is_default_design_selected) {
                        $company = $this->company;
                        if ($company->invoice_template) {
                            if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                $this->preview_invoice_template_json = json_decode($company->invoice_template->jsonData);
                            }
                        }
                    } else if ($this->company->company_logo) {
                        /* for custom company logo */
                        $data1 = [
                            "logo_url" => $this->company->company_logo,
                            "accent_color" => '#FF007A',
                            "is_white_label" => false
                        ];
                        $this->preview_invoice_template_json = $data1;

                    } else {
                        $data1 = [
                            'accent_color' => '#FF007A',
                            'logo_url' => url('/assets/img/brand/qp.png'),
                            'is_white_label' => false
                        ];

                        $this->preview_invoice_template_json = $data1;

                    }

                    $this->show_modal = true;
                    $this->dispatch('openModal');
                }

            }
        } catch (\Exception $exception) {
            Log::error('Exception while creating invoice - ' . $exception->getMessage().' having line '.$exception->getLine());
        }
    }

    public function newCustomer()
    {
        try {
            \Illuminate\Support\Facades\DB::transaction(function () {
                $data['durations'] = [
                    'is_check_30_days' => $this->is_check_30_days,
                    'is_check_60_days' => $this->is_check_60_days,
                    'is_check_90_days' => $this->is_check_90_days,
                ];

                $data['description'] = $this->invoice_description;
                $data['due_date'] = $this->due_date;
                $data['type'] = $this->payment_offer;

                $total = 0;
                $item_arra = [];
                $total_tax = 0;
                $sub_total = 0;
                $registerUrl = null;
                if (sizeof($this->line_items) > 0) {
                    foreach ($this->line_items as $item) {

                        $odoo_product_details = OdooProduct::where('id', $item['product_id'])->first();
                        $odoo_account_details = OdooAccount::where('id', $item['account_id'])->first();

                        $innerItem = [];
                        $innerItem['name'] = $odoo_product_details['name'];
                        $innerItem['price'] = $item['price'];
                        $innerItem['include_tax'] = $item['include_tax'];
                        $innerItem['qty'] = $item['qty'];
                        $innerItem['odoo_product_id'] = $odoo_product_details['odoo_id'];
                        $innerItem['odoo_account_id'] = $odoo_account_details['odoo_id'];
                        $innerItem['description'] = $odoo_product_details['description'];
                        $innerItem['sub_total'] = $item['price'] * $item['qty'];
                        if ($innerItem['include_tax']) {
                            if ($item['tax_id'] == '') {
                                $this->dispatch('alert_pop', 'error', 'Please select tax from the desired list.');
                            }
                            $odoo_tax_id = OdooTax::where('id', $item['tax_id'])->first();
                            $innerItem['tax_id'] = $odoo_tax_id['odoo_id'];
                            $innerItem['tax_amount'] = $odoo_tax_id['amount'];
                            $innerItem['tax_amount_type'] = $odoo_tax_id['amount_type'];

                            $item_total = floatval($item['price']) * intval($item['qty']);

                            if ($odoo_tax_id['amount_type'] != 'percent') {
                                $total_tax += $odoo_tax_id['amount'] * intval($item['qty']);
                            } else {
                                $total_tax += ($item_total * floatval($odoo_tax_id['amount'])) / 100;
                            }
                        }
                        $total = $total + $item['price'] * $item['qty'];
                        $item_arra[] = $innerItem;

                        $ptotal = $item['price'] * $item['qty'];
                        $sub_total = $sub_total + $ptotal;
                    }


                }
                $data['items'] = $item_arra;

                $data['discount'] = [
                    'type' => $this->discountType,
                    'value' => $this->discount_amount,
                    'amount' => 0,
                ];

                /* in case of odoo */
                $data['tax'] = [
                    'type' => $this->taxType,
                    'value' => null, // should be tax_amount here - need to consult MU
                    'amount' => $total_tax,
                ];


                $total = $sub_total;
                if ($this->discount_amount > 0) {
                    if ($this->discountType == '$') {
                        $data['discount']['amount'] = $this->discount_amount;
                        $total = $sub_total - $this->discount_amount;
                    } else {
                        $data['discount']['amount'] = ($sub_total * $this->discount_amount) / 100;
                        $total = $sub_total - ($sub_total * $this->discount_amount) / 100;
                    }
                }

                $total = $total + $total_tax;

                $data['total'] = $total;
                if ($this->is_merchant_fee_days > 0) {
                    $data['merchant_to_pay_finance_fee_duration'] = $this->is_merchant_fee_days;
                }
                $data['direct_payment_fee_by'] = $this->direct_payment_fee_by;
                $selected_customer = User::where('email', $this->new_email)->first();
                if (!$selected_customer) {
                    $newInvoice = new \App\Models\PendingInvoice();
                    $newInvoice->merchant_user_id = $this->user->id;
                    $newInvoice->merchant_company_id = $this->company->id;
                    $newInvoice->customer_email = $this->new_email;
                    $newInvoice->type = $this->payment_offer;
                    $newInvoice->odoo_journal_id = $this->chosen_journal;
                    $newInvoice->json_data = json_encode($data);
                    if (!$this->is_default_design_selected) {
                        $company = $this->company;
                        if ($company->invoice_template) {
                            if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                            }
                        }
                    } else if ($this->company->company_logo) {
                        /* for custom company logo */
                        $data1 = [
                            "logo_url" => $this->company->company_logo,
                            "accent_color" => '#FF007A',
                            "is_white_label" => false
                        ];
                        $newInvoice->invoice_template_json = json_encode($data1);

                    } else {
                        $data1 = [
                            'accent_color' => '#FF007A',
                            'logo_url' => url('/assets/img/brand/qp.png'),
                            'is_white_label' => false
                        ];

                        $newInvoice->invoice_template_json = json_encode($data1);
                    }

                    if ( !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                        $newInvoice->po_number = $this->po_number ?? '';
                        $newInvoice->lead_time = $this->lead_time;
                        $newInvoice->lead_time_unit = $this->lead_time_unit;
                    }
                    $newInvoice->save();

                    $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                    $newInvoice->payment_link = $registerUrl;
                    $newInvoice->invoice_destination ='odoo';

                    $newInvoice->save();

                    /* creation process here */
                    if($this->cc_emails){
                    if(sizeof($this->cc_emails)!=0){
                                foreach($this->cc_emails as $cc_email){
                                    $new_email_rec = new \App\Models\CCBCCEmail();
                                    $new_email_rec->merchant_company_id = $this->company->id;
                                    $new_email_rec->email = $cc_email;
                                    $new_email_rec->type = 'cc';
                                    $new_email_rec->save();
                                }

                                $newInvoice->cc_emails = is_array($this->cc_emails) ? implode(',', $this->cc_emails) : '';
                                $newInvoice->save();
                            }
                    }

                    if($this->bcc_emails){
                            if(sizeof($this->bcc_emails)!=0){
                                foreach($this->bcc_emails as $bcc_email){
                                    $new_email_rec = new \App\Models\CCBCCEmail();
                                    $new_email_rec->merchant_company_id = $this->company->id;
                                    $new_email_rec->email = $bcc_email;
                                    $new_email_rec->type = 'bcc';
                                    $new_email_rec->save();
                                }

                                $newInvoice->bcc_emails = is_array($this->bcc_emails) ? implode(',', $this->bcc_emails) : '';
                                $newInvoice->save();
                            }
                        }


                    $odooService = new OdooService();
                    $odoo_customer = OdooCustomer::where('email', $this->new_email)->first();

                    $payment_option_odoo = null;
                        $direct_payment_fee_by_odoo = null;
                        $selected_payment_term = null;
                        if($newInvoice->type =='net-terms')
                        {
                            $payment_option_odoo = 'net_terms';
                        }else if($newInvoice->type == 'direct-payment'){
                            $payment_option_odoo = 'direct_payment';

                        }else if($newInvoice->type == 'both'){
                            $payment_option_odoo = 'both';
                        }
                        if($data['direct_payment_fee_by'] =='customer'){
                            $direct_payment_fee_by_odoo = 'buyer';
                        }else{
                            $direct_payment_fee_by_odoo = 'seller';
                        }

                        if($data['merchant_to_pay_finance_fee_duration'] > 0) {
                            $selected_payment_term = (string)$data['merchant_to_pay_finance_fee_duration'];
                        }else{
                            $selected_payment_term = 'none';
                        }



                        $offeredPackageData = $data['durations'];

                        // Initialize an array to store selected payment term options
                        $selectedPaymentTerms = [];

                        // Check each flag in the decoded data and add the corresponding value if it's true
                        if (isset($offeredPackageData['is_check_30_days']) && $offeredPackageData['is_check_30_days']) {
                            $selectedPaymentTerms[] = 30;
                        }
                        if (isset($offeredPackageData['is_check_60_days']) && $offeredPackageData['is_check_60_days']) {
                            $selectedPaymentTerms[] = 60;
                        }
                        if (isset($offeredPackageData['is_check_90_days']) && $offeredPackageData['is_check_90_days']) {
                            $selectedPaymentTerms[] = 90;
                        }
                    // Transform the data to match Odoo's expected format
                    $invoiceData = [
                        'move_type' => 'out_invoice',
                        'partner_id' => (int)$odoo_customer['odoo_id'],
                        'invoice_date' => $newInvoice->created_at->format('Y-m-d'),
                        'invoice_date_due' => $this->due_date,
                        'invoice_line_ids' => [],
                        'journal_id' => (int)$this->chosen_journal,
                        'invoice_number' => 'Harvv-' . $newInvoice->id,
                        'payment_ref' => $registerUrl
                    ];

                        if (!empty($selectedPaymentTerms)) {
                            $invoiceData['financing_term_options'] = [[6, 0, $selectedPaymentTerms]];
                        }

                        if (!empty($selected_payment_term)) {
                            $invoiceData['selected_payment_term'] = $selected_payment_term;
                        }

                        if (!empty($payment_option_odoo)) {
                            $invoiceData['payment_option'] = $payment_option_odoo;
                        }

                        if (!empty($direct_payment_fee_by_odoo)) {
                            $invoiceData['direct_payment_fee_by'] = $direct_payment_fee_by_odoo;
                        }

                    // Add invoice items
                    foreach ($data['items'] as $item) {
                        if ($item['include_tax']) {
                            $invoiceData['invoice_lines'][] = [
                                'product_id' => (int)$item['odoo_product_id'],
                                'name' => $item['name'],
                                'quantity' => $item['qty'],
                                'price_unit' => $item['price'],
                                'account_id' => (int)$item['odoo_account_id'],
                                'tax_id' => (int)$item['tax_id'],
                            ];
                        } else {
                            $invoiceData['invoice_lines'][] = [
                                'product_id' => (int)$item['odoo_product_id'],
                                'name' => $item['name'],
                                'quantity' => $item['qty'],
                                'price_unit' => $item['price'],
                                'account_id' => (int)$item['odoo_account_id'],
                            ];
                        }
                    }

                    $odooInvoiceId = $odooService->createInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $invoiceData);
                    if ($odooInvoiceId) {
                        $newInvoice->odoo_invoice_id = $odooInvoiceId;
                        $newInvoice->save();

                        $updatingInvoicePaymentRef = $odooService->updateInvoicePaymentReference($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId,$registerUrl);
                        $setToPost = $odooService->setInvoiceToPosted($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId);

                        $odoo_invoice_id_third_party = $odooService->createInvoiceInOdooThirdPartyDB($newInvoice->id,'pending',$data['total']);
                        Log::info('Third party record created having id - '.$odoo_invoice_id_third_party);
                    }

//                            $apiKey = \App\Models\MerchantApiKey::where('company_id', $this->company->id)
//                                ->where('status', 1)
//                                ->first();
//                            $apiToken = null;
//                            if (!$apiKey) {
//                                /* CREATE API KEY */
//                                $newAPI = new \App\Models\MerchantApiKey();
//                                $newAPI->user_id = $this->user->id;
//                                $newAPI->company_id = $this->company->id;
//                                $newAPI->api_key = generateUniqueKey();
//                                $newAPI->save();
//                                $apiToken = $newAPI->api_key;
//                            } else {
//                                $apiToken = $apiKey->api_key;
//                            }
                    $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

//                            $registerUrl = url('register') . '?token=' . $apiToken . '&pending_invoice_id=' . encrypt($newInvoice->id);
                   // \Illuminate\Support\Facades\Mail::to($this->new_email)->send(new \App\Mail\PendingInvoiceNewCustomer($this->new_email, $registerUrl, $total, $this->company, true));
                    notify()->success('Invoice added successfully');

                    $result = createPendingInvoiceOnCusIO($newInvoice->id);
                    return redirect(route('invoices.pending'));

                } else {
                    $selected_company = $selected_customer->company();
                    if ($selected_company) {
                        $newInvoice = new \App\Models\PendingInvoice();
                        $newInvoice->merchant_user_id = $this->user->id;
                        $newInvoice->merchant_company_id = $this->company->id;
                        $newInvoice->customer_email = $this->new_email;
                        $newInvoice->customer_company_id = $selected_company->id;
                        $newInvoice->customer_user_id = $selected_customer->id;
                        $newInvoice->odoo_journal_id = $this->chosen_journal;
                        $newInvoice->json_data = json_encode($data);
                        $newInvoice->type = $this->payment_offer;
                        if (!$this->is_default_design_selected) {
                            $company = $this->company;
                            if ($company->invoice_template) {
                                if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                    $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                                }
                            }
                        } else if ($this->company->company_logo) {
                            /* for custom company logo */
                            $data1 = [
                                "logo_url" => $this->company->company_logo,
                                "accent_color" => '#FF007A',
                                "is_white_label" => false
                            ];
                            $newInvoice->invoice_template_json = json_encode($data1);

                        } else {
                            $data1 = [
                                'accent_color' => '#FF007A',
                                'logo_url' => url('/assets/img/brand/qp.png'),
                                'is_white_label' => false
                            ];

                            $newInvoice->invoice_template_json = json_encode($data1);
                        }
                        if (!empty($this->lead_time) && !empty($this->lead_time_unit)) {
                            $newInvoice->po_number = $this->po_number ?? '';
                            $newInvoice->lead_time = $this->lead_time;
                            $newInvoice->lead_time_unit = $this->lead_time_unit;
                        }
                        $newInvoice->save();

                        $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                        $newInvoice->payment_link = $registerUrl;
                        $newInvoice->invoice_destination ='odoo';
                        $newInvoice->save();

                        /* creation process here */
                        if($this->cc_emails){
                        if(sizeof($this->cc_emails)!=0){
                                foreach($this->cc_emails as $cc_email){
                                    $new_email_rec = new \App\Models\CCBCCEmail();
                                    $new_email_rec->merchant_company_id = $this->company->id;
                                    $new_email_rec->customer_company_id = $selected_company->id;
                                    $new_email_rec->email = $cc_email;
                                    $new_email_rec->type = 'cc';
                                    $new_email_rec->save();
                                }

                                $newInvoice->cc_emails = is_array($this->cc_emails) ? implode(',', $this->cc_emails) : '';
                                $newInvoice->save();
                            }
                        }

                        if($this->bcc_emails){

                            if(sizeof($this->bcc_emails)!=0){
                                foreach($this->bcc_emails as $bcc_email){
                                    $new_email_rec = new \App\Models\CCBCCEmail();
                                    $new_email_rec->merchant_company_id = $this->company->id;
                                    $new_email_rec->customer_company_id = $selected_company->id;
                                    $new_email_rec->email = $bcc_email;
                                    $new_email_rec->type = 'bcc';
                                    $new_email_rec->save();
                                }

                                $newInvoice->bcc_emails = is_array($this->bcc_emails) ? implode(',', $this->bcc_emails) : '';
                                $newInvoice->save();
                            }
                        }

                        $odooService = new OdooService();
                        $odoo_customer = OdooCustomer::where('email', $this->new_email)->first();


                        $payment_option_odoo = null;
                        $direct_payment_fee_by_odoo = null;
                        $selected_payment_term = null;
                        if($newInvoice->type =='net-terms')
                        {
                            $payment_option_odoo = 'net_terms';
                        }else if($newInvoice->type == 'direct-payment'){
                            $payment_option_odoo = 'direct_payment';

                        }else if($newInvoice->type == 'both'){
                            $payment_option_odoo = 'both';
                        }
                        if($data['direct_payment_fee_by'] =='customer'){
                            $direct_payment_fee_by_odoo = 'buyer';
                        }else{
                            $direct_payment_fee_by_odoo = 'seller';
                        }

                        if($data['merchant_to_pay_finance_fee_duration'] > 0) {
                            $selected_payment_term = (string)$data['merchant_to_pay_finance_fee_duration'];
                        }else{
                            $selected_payment_term = 'none';
                        }

                        $offeredPackageData = $data['durations'];

                        // Initialize an array to store selected payment term options
                        $selectedPaymentTerms = [];

                        // Check each flag in the decoded data and add the corresponding value if it's true
                        if (isset($offeredPackageData['is_check_30_days']) && $offeredPackageData['is_check_30_days']) {
                            $selectedPaymentTerms[] = 30;
                        }
                        if (isset($offeredPackageData['is_check_60_days']) && $offeredPackageData['is_check_60_days']) {
                            $selectedPaymentTerms[] = 60;
                        }
                        if (isset($offeredPackageData['is_check_90_days']) && $offeredPackageData['is_check_90_days']) {
                            $selectedPaymentTerms[] = 90;
                        }

                        // Transform the data to match Odoo's expected format
                        $invoiceData = [
                            'move_type' => 'out_invoice',
                            'partner_id' => (int)$odoo_customer['odoo_id'],
                            'invoice_date' => $newInvoice->created_at->format('Y-m-d'),
                            'invoice_date_due' => $this->due_date,
                            'invoice_line_ids' => [],
                            'journal_id' => (int)$this->chosen_journal,
                            'invoice_number' => 'Harvv-' . $newInvoice->id,
                            'payment_ref' => $registerUrl
                        ];

                        if (!empty($selectedPaymentTerms)) {
                            $invoiceData['financing_term_options'] = [[6, 0, $selectedPaymentTerms]];
                        }

                        if (!empty($selected_payment_term)) {
                            $invoiceData['selected_payment_term'] = $selected_payment_term;
                        }

                        if (!empty($payment_option_odoo)) {
                            $invoiceData['payment_option'] = $payment_option_odoo;
                        }

                        if (!empty($direct_payment_fee_by_odoo)) {
                            $invoiceData['direct_payment_fee_by'] = $direct_payment_fee_by_odoo;
                        }

                        // Add invoice items
                        foreach ($data['items'] as $item) {
                            if ($item['include_tax']) {
                                $invoiceData['invoice_lines'][] = [
                                    'product_id' => (int)$item['odoo_product_id'],
                                    'name' => $item['name'],
                                    'quantity' => $item['qty'],
                                    'price_unit' => $item['price'],
                                    'account_id' => (int)$item['odoo_account_id'],
                                    'tax_id' => (int)$item['tax_id'],
                                ];
                            } else {
                                $invoiceData['invoice_lines'][] = [
                                    'product_id' => (int)$item['odoo_product_id'],
                                    'name' => $item['name'],
                                    'quantity' => $item['qty'],
                                    'price_unit' => $item['price'],
                                    'account_id' => (int)$item['odoo_account_id'],
                                ];
                            }
                        }

                        $odooInvoiceId = $odooService->createInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $invoiceData);

                        if ($odooInvoiceId) {
                            $newInvoice->odoo_invoice_id = $odooInvoiceId;
                            $newInvoice->save();

                            $updatingInvoicePaymentRef = $odooService->updateInvoicePaymentReference($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId,$registerUrl);
                            $setToPost = $odooService->setInvoiceToPosted($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId);

                            $odoo_invoice_id_third_party = $odooService->createInvoiceInOdooThirdPartyDB($newInvoice->id,'pending',$data['total']);
                            Log::info('Third party record created having id - '.$odoo_invoice_id_third_party);
                        }

                       // $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';
                        // \Illuminate\Support\Facades\Mail::to($selected_customer->email)->send(new \App\Mail\PendingInvoiceExistingCustomer($selected_customer->email, $registerUrl, $total, $this->company, true));
                        notify()->success('Invoice added successfully');
                        $result = createPendingInvoiceOnCusIO($newInvoice->id);
                        return redirect(route('invoices.pending'));
                    } else {
                        $this->show_modal = false;
                        $this->dispatch('alert_pop', 'error', 'The selected customer does not have any company.');
                    }
                }
            });
        } catch (\Exception $exception) {
            Log::error('Got an error while creating invoice - ' . $exception->getMessage());
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }

    public function setInvoiceTemplate($is_default_design_selected = false)
    {
        $this->is_default_design_selected = $is_default_design_selected;
    }

    public function updated($property)
    {

        if ($property == 'is_check_30_days' || $property == 'is_check_60_days' || $property == 'is_check_90_days') {
            // Start by checking all possible selections

            // If the customer selects 30 days
            if ($this->is_check_30_days) {
                $this->is_merchant_fee_days = 30;
            }

            // If the customer selects 60 days
            if ($this->is_check_60_days) {
                // Allow the merchant to select 30 or 60 days
                if ($this->is_merchant_fee_days != 30) {
                    $this->is_merchant_fee_days = 60;
                }
            }

            // If the customer selects 90 days
            if ($this->is_check_90_days) {
                // Allow the merchant to select 30, 60, or 90 days
                if ($this->is_merchant_fee_days != 30 && $this->is_merchant_fee_days != 60) {
                    $this->is_merchant_fee_days = 90;
                }
            }

            // Ensure that the merchant fee defaults to the shortest selected option
            if ($this->is_check_30_days) {
                $this->is_merchant_fee_days = 30;  // Shortest period
            } elseif ($this->is_check_60_days) {
                $this->is_merchant_fee_days = 60;  // Next shortest if 30 not selected
            } elseif ($this->is_check_90_days) {
                $this->is_merchant_fee_days = 90;  // Longest period if only 90 is selected
            } else {
                // If no days are selected, reset the merchant fee
                $this->is_merchant_fee_days = null;
            }
        }


        if ($property == 'lead_time' || $property =="lead_time_unit") {
            $lead_time = $this->lead_time;
            $lead_time_unit = $this->lead_time_unit;
            if(($lead_time < 30 && $lead_time_unit=='days' ) || ($lead_time < 4 && $lead_time_unit=='weeks') || ($lead_time < 1 && $lead_time_unit=='months' ) ){

            }else{
                $this->is_check_30_days = false;
            }

            if(($lead_time < 8 && $lead_time_unit=='weeks' ) || ($lead_time < 60 &&
                    $lead_time_unit=='days' ) || ($lead_time < 2 && $lead_time_unit=='months' )){

            }else{
                $this->is_check_60_days = false;
            }

            if(($lead_time < 12 && $lead_time_unit=='weeks' ) || ($lead_time < 90 && $lead_time_unit=='days' ) || ($lead_time < 3 && $lead_time_unit=='months' )){

            }else{
                $this->is_check_90_days = false;
            }
        }
        if ($property == 'createOdooInvoiceFlag') {
//            if ($this->createOdooInvoiceFlag == true) {
//                $this->accounts = $this->getOdooAccounts();
//                $this->journals = $this->getOdooJournals();
//                //$this->products = $this->getOdooProducts();
//                $this->taxes = $this->getOdooTaxes();
//            }
        }
        //$this->dispatch('applySelect2');
    }

    public function confirmOdooInvoice(){
        $odooService = new OdooService();
        //$db = 'odoo17';
        //$url = 'https://odoo17.harvv.com';
        //$username = 'umair.khan@harvv.com';
        //$password = '979bf05379b5dc093347830837827b6fe3cac779';
        //$invoiceInfo = $odooService->getInvoiceInfo($db, $url, $username, $password,$this->odoo_inv_id);
        $invoiceInfo = $odooService->getInvoiceInfo($this->odoo_user_configuration['db_name'],$this->odoo_user_configuration['company_url'],$this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$this->odoo_inv_id);

        if($invoiceInfo){
            $this->odoo_q_customer = $invoiceInfo[0]['partner_id'][1];
            $this->odooInvoiceInfo = $invoiceInfo[0];
            $this->removeRow(1);
            $this->odoo_q_line_items = $invoiceInfo[0]['invoice_line_details'];

            if(isset($invoiceInfo[0]['journal_id']) && !empty($invoiceInfo[0]['journal_id'][1])){
                $this->odoo_q_journal = $invoiceInfo[0]['journal_id'][1];
            }else{
                $this->odoo_q_journal = $invoiceInfo[0]['default_journal'][0]['name'];
            }
            $this->odoo_q_journal = $invoiceInfo[0]['default_journal'][0]['name'];
            $this->due_date = date('Y-m-d', strtotime('+30 days'));
            $this->invoice_description = $invoiceInfo[0]['narration'];
            $this->showContentInvoiceUpdate = true;
        }
    }

    public function confirmOdooQuotation(){
        $odooService = new OdooService();

        //$db = 'odoo17';
        //$url = 'https://odoo17.harvv.com';
        //$username = 'umair.khan@harvv.com';
        //$password = '979bf05379b5dc093347830837827b6fe3cac779';

        //$quotationInfo = $odooService->getOdooQuotationInfo($db, $url, $username,$password,$this->quotation_id);

        $quotationInfo = $odooService->getOdooQuotationInfo($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$this->quotation_id);
        if($quotationInfo){
            Log::info('Quotation Info - '.json_encode($quotationInfo));
            $this->isConfirmedQuotation =  true;
            $this->odoo_q_customer = $quotationInfo[0]['partner_id'][1];
            $this->removeRow(1);
            $this->odoo_quotation = $quotationInfo[0];
            $this->odoo_q_line_items = $quotationInfo[0]['order_line_details'];
            $this->odoo_q_journal = $quotationInfo[0]['default_journal'][0]['name'];
            $this->due_date = date('Y-m-d', strtotime('+30 days'));
            //$confirmation = $odooService->confirmQuotation($db,$url,$username, $password,$this->quotation_id);
            $confirmation = $odooService->confirmQuotation($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$this->quotation_id);
            Log::info('confirmation response '.json_encode($confirmation));
            //$updated = $odooService->createInvoiceFromSalesOrder($db, $url, $username, $password,$this->quotation_id);
            //Log::info('sale order creation response '.json_encode($updated));
        }
        $this->showContent = true;
    }

    public function newCustomerInvoiceUpdate(){
        try {
            \Illuminate\Support\Facades\DB::transaction(function () {
                $data['durations'] = [
                    'is_check_30_days' => $this->is_check_30_days,
                    'is_check_60_days' => $this->is_check_60_days,
                    'is_check_90_days' => $this->is_check_90_days,
                ];

                $data['description'] = $this->invoice_description;
                $data['due_date'] = $this->due_date;
                $data['type'] = $this->payment_offer;

                $total = 0;
                $item_arra = [];
                $total_tax = 0;
                $sub_total = 0;
                $registerUrl = null;
                if (sizeof($this->odoo_q_line_items) > 0) {
                    foreach ($this->odoo_q_line_items as $item) {

                        $innerItem = [];
                        $innerItem['name'] = $item['name'];
                        $innerItem['price'] = $item['price_unit'];
                        $innerItem['include_tax'] = isset($item['tax_ids']) && !empty($item['tax_ids'][0]) ? 1 : 0;
                        $innerItem['qty'] = $item['quantity'];
                        $innerItem['odoo_product_id'] = $item['product_id'][0];
                        $innerItem['odoo_account_id'] = $item['account_info']['category_account'][0];
                        $innerItem['description'] = $item['name'];
                        $innerItem['sub_total'] = $item['price_unit'] * $item['quantity'];
                        if (isset($item['tax_ids']) && !empty($item['tax_ids'][0])) {

                            $innerItem['tax_id'] = $item['tax_ids'][0];
                            $innerItem['tax_amount'] = $item['tax_details'][0]['amount'];
                            $innerItem['tax_amount_type'] = $item['tax_details'][0]['amount_type'];

                            $item_total = floatval($item['price_unit']) * intval($item['quantity']);

                            if ($item['tax_details'][0]['amount_type'] != 'percent') {
                                $total_tax += $item['tax_details'][0]['amount'] * intval($item['quantity']);
                            } else {
                                $total_tax += ($item_total * floatval($item['tax_details'][0]['amount'])) / 100;
                            }
                        }
                        $total = $total + $item['price_unit'] * $item['quantity'];
                        $item_arra[] = $innerItem;

                        $ptotal = $item['price_unit'] * $item['quantity'];
                        $sub_total = $sub_total + $ptotal;
                    }
                }
                $data['items'] = $item_arra;

                $data['discount'] = [
                    'type' => $this->discountType,
                    'value' => $this->discount_amount,
                    'amount' => 0,
                ];

                /* in case of odoo */
                $data['tax'] = [
                    'type' => '%',
                    'value' => null, // should be tax_amount here - need to consult MU
                    'amount' => $total_tax,
                ];


                $total = $sub_total;

                $total = $total + $total_tax;

                $data['total'] = $total;
                if ($this->is_merchant_fee_days > 0) {
                    $data['merchant_to_pay_finance_fee_duration'] = $this->is_merchant_fee_days;
                }
                $data['direct_payment_fee_by'] = $this->direct_payment_fee_by;
                $selected_customer = User::where('email',$this->odooInvoiceInfo['customer_email'])->first();
                if (!$selected_customer) {
                    $newInvoice = new \App\Models\PendingInvoice();
                    $newInvoice->merchant_user_id = $this->user->id;
                    $newInvoice->merchant_company_id = $this->company->id;
                    $newInvoice->customer_email = $this->odooInvoiceInfo['customer_email'];
                    $newInvoice->type = $this->payment_offer;
                    $newInvoice->odoo_journal_id = (int)($this->odooInvoiceInfo['journal_id'][0] ?? $this->odooInvoiceInfo['default_journal'][0]['id']);
                    $newInvoice->json_data = json_encode($data);
                    if (!$this->is_default_design_selected) {
                        $company = $this->company;
                        if ($company->invoice_template) {
                            if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                            }
                        }
                    } else if ($this->company->company_logo) {
                        /* for custom company logo */
                        $data1 = [
                            "logo_url" => $this->company->company_logo,
                            "accent_color" => '#FF007A',
                            "is_white_label" => false
                        ];
                        $newInvoice->invoice_template_json = json_encode($data1);

                    } else {
                        $data1 = [
                            'accent_color' => '#FF007A',
                            'logo_url' => url('/assets/img/brand/qp.png'),
                            'is_white_label' => false
                        ];

                        $newInvoice->invoice_template_json = json_encode($data1);
                    }

                    if (!empty($this->lead_time) && !empty($this->lead_time_unit)) {
                        $newInvoice->po_number = $this->po_number ?? '';
                        $newInvoice->lead_time = $this->lead_time;
                        $newInvoice->lead_time_unit = $this->lead_time_unit;
                    }
                    $newInvoice->save();

                    $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                    $newInvoice->payment_link = $registerUrl;
                    $newInvoice->invoice_destination ='odoo';

                    $newInvoice->save();
                    Log::info('new invoice id '.$newInvoice->id);

                    $odooService = new OdooService();

                    $payment_option_odoo = null;
                        $direct_payment_fee_by_odoo = null;
                        $selected_payment_term = null;
                        if($newInvoice->type =='net-terms')
                        {
                            $payment_option_odoo = 'net_terms';
                        }else if($newInvoice->type == 'direct-payment'){
                            $payment_option_odoo = 'direct_payment';

                        }else if($newInvoice->type == 'both'){
                            $payment_option_odoo = 'both';
                        }
                        if($data['direct_payment_fee_by'] =='customer'){
                            $direct_payment_fee_by_odoo = 'buyer';
                        }else{
                            $direct_payment_fee_by_odoo = 'seller';
                        }

                        if($data['merchant_to_pay_finance_fee_duration'] > 0) {
                            $selected_payment_term = (string)$data['merchant_to_pay_finance_fee_duration'];
                        }else{
                            $selected_payment_term = 'none';
                        }

                        $offeredPackageData = $data['durations'];

                        // Initialize an array to store selected payment term options
                        $selectedPaymentTerms = [];

                        // Check each flag in the decoded data and add the corresponding value if it's true
                        if (isset($offeredPackageData['is_check_30_days']) && $offeredPackageData['is_check_30_days']) {
                            $selectedPaymentTerms[] = 30;
                        }
                        if (isset($offeredPackageData['is_check_60_days']) && $offeredPackageData['is_check_60_days']) {
                            $selectedPaymentTerms[] = 60;
                        }
                        if (isset($offeredPackageData['is_check_90_days']) && $offeredPackageData['is_check_90_days']) {
                            $selectedPaymentTerms[] = 90;
                        }
                    // Transform the data to match Odoo's expected format

                    $invoiceData = [
                        'payment_reference' => $registerUrl
                    ];

                        if (!empty($selectedPaymentTerms)) {
                            $invoiceData['financing_term_options'] = [[6, 0, $selectedPaymentTerms]];
                        }  // need to rename this field to some other as its conflicting with odoo native field

                        if (!empty($selected_payment_term)) {
                            $invoiceData['selected_payment_term'] = $selected_payment_term;
                        }

                        if (!empty($payment_option_odoo)) {
                            $invoiceData['payment_option'] = $payment_option_odoo;
                        }

                        if (!empty($direct_payment_fee_by_odoo)) {
                            $invoiceData['direct_payment_fee_by'] = $direct_payment_fee_by_odoo;
                        }

                    //$db = 'odoo17';
                    //$url = 'https://odoo17.harvv.com';
                    //$username = 'umair.khan@harvv.com';
                    //$password = '979bf05379b5dc093347830837827b6fe3cac779';

                    Log::info('invoice data'.json_encode($invoiceData));

                    $invoiceId = (int)$this->odoo_inv_id;
                    $odooInvoiceId = $odooService->updateInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$invoiceId, $invoiceData);
                    if ($odooInvoiceId) {
                        $newInvoice->odoo_invoice_id = $this->odoo_inv_id;
                        $newInvoice->save();

                        if($this->odooInvoiceInfo['state'] == 'draft'){
                        Log::info('setting to posted.'.$invoiceId);
                            $setToPost = $odooService->setInvoiceToPosted($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$invoiceId);
                            //$setToPost = $odooService->setInvoiceToPosted($db, $url, $username,$password,$invoiceId);
                        }

                        $odoo_invoice_id_third_party = $odooService->createInvoiceInOdooThirdPartyDB($newInvoice->id,'pending',$data['total']);
                        Log::info('Third party record created having id - '.$odoo_invoice_id_third_party);
                    }
                    //$odooInvoiceId = $odooService->updateInvoice($db, $url, $username, $password,$invoiceId, $invoiceData);

                    $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                    notify()->success('Invoice added successfully');

                    $result = createPendingInvoiceOnCusIO($newInvoice->id);
                    return redirect(route('invoices.pending'));

                } else {
                    $selected_company = $selected_customer->company();
                    if ($selected_company) {
                        $newInvoice = new \App\Models\PendingInvoice();
                        $newInvoice->merchant_user_id = $this->user->id;
                        $newInvoice->merchant_company_id = $this->company->id;
                        $newInvoice->customer_email = $this->odooInvoiceInfo['customer_email'];
                        $newInvoice->customer_company_id = $selected_company->id;
                        $newInvoice->customer_user_id = $selected_customer->id;
                        $newInvoice->odoo_journal_id = (int)($this->odooInvoiceInfo['journal_id'][0] ?? $this->odooInvoiceInfo['default_journal'][0]['id']);
                        $newInvoice->json_data = json_encode($data);
                        $newInvoice->type = $this->payment_offer;
                        if (!$this->is_default_design_selected) {
                            $company = $this->company;
                            if ($company->invoice_template) {
                                if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                    $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                                }
                            }
                        } else if ($this->company->company_logo) {
                            /* for custom company logo */
                            $data1 = [
                                "logo_url" => $this->company->company_logo,
                                "accent_color" => '#FF007A',
                                "is_white_label" => false
                            ];
                            $newInvoice->invoice_template_json = json_encode($data1);

                        } else {
                            $data1 = [
                                'accent_color' => '#FF007A',
                                'logo_url' => url('/assets/img/brand/qp.png'),
                                'is_white_label' => false
                            ];

                            $newInvoice->invoice_template_json = json_encode($data1);
                        }
                        if (!empty($this->lead_time) && !empty($this->lead_time_unit)) {
                            $newInvoice->po_number = $this->po_number ?? '';
                            $newInvoice->lead_time = $this->lead_time;
                            $newInvoice->lead_time_unit = $this->lead_time_unit;
                        }
                        $newInvoice->save();

                        $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                        $newInvoice->payment_link = $registerUrl;
                        $newInvoice->invoice_destination ='odoo';
                        $newInvoice->save();

                        $odooService = new OdooService();

                        $payment_option_odoo = null;
                        $direct_payment_fee_by_odoo = null;
                        $selected_payment_term = null;
                        if($newInvoice->type =='net-terms')
                        {
                            $payment_option_odoo = 'net_terms';
                        }else if($newInvoice->type == 'direct-payment'){
                            $payment_option_odoo = 'direct_payment';

                        }else if($newInvoice->type == 'both'){
                            $payment_option_odoo = 'both';
                        }
                        if($data['direct_payment_fee_by'] =='customer'){
                            $direct_payment_fee_by_odoo = 'buyer';
                        }else{
                            $direct_payment_fee_by_odoo = 'seller';
                        }

                        if($data['merchant_to_pay_finance_fee_duration'] > 0) {
                            $selected_payment_term = (string)$data['merchant_to_pay_finance_fee_duration'];
                        }else{
                            $selected_payment_term = 'none';
                        }

                        $offeredPackageData = $data['durations'];

                        // Initialize an array to store selected payment term options
                        $selectedPaymentTerms = [];

                        // Check each flag in the decoded data and add the corresponding value if it's true
                        if (isset($offeredPackageData['is_check_30_days']) && $offeredPackageData['is_check_30_days']) {
                            $selectedPaymentTerms[] = 30;
                        }
                        if (isset($offeredPackageData['is_check_60_days']) && $offeredPackageData['is_check_60_days']) {
                            $selectedPaymentTerms[] = 60;
                        }
                        if (isset($offeredPackageData['is_check_90_days']) && $offeredPackageData['is_check_90_days']) {
                            $selectedPaymentTerms[] = 90;
                        }

                        // Transform the data to match Odoo's expected format
                        $invoiceData = [
                            'payment_reference' => $registerUrl
                        ];

                        if (!empty($selectedPaymentTerms)) {
                            $invoiceData['financing_term_options'] = [[6, 0, $selectedPaymentTerms]];
                        }

                        if (!empty($selected_payment_term)) {
                            $invoiceData['selected_payment_term'] = $selected_payment_term;
                        }

                        if (!empty($payment_option_odoo)) {
                            $invoiceData['payment_option'] = $payment_option_odoo;
                        }

                        if (!empty($direct_payment_fee_by_odoo)) {
                            $invoiceData['direct_payment_fee_by'] = $direct_payment_fee_by_odoo;
                        }
                        $invoiceId = (int)$this->odoo_inv_id;
                        $odooInvoiceId = $odooService->updateInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$invoiceId, $invoiceData);

                        if ($odooInvoiceId) {
                            $newInvoice->odoo_invoice_id = $this->odoo_inv_id;
                            $newInvoice->save();


                            if($this->odooInvoiceInfo['state'] == 'draft'){
                                Log::info('setting to posted.'.$invoiceId);
                                $setToPost = $odooService->setInvoiceToPosted($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$invoiceId);
                            }

                            $odoo_invoice_id_third_party = $odooService->createInvoiceInOdooThirdPartyDB($newInvoice->id,'pending',$data['total']);
                            Log::info('Third party record created having id - '.$odoo_invoice_id_third_party);
                        }

                       // $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';
                        // \Illuminate\Support\Facades\Mail::to($selected_customer->email)->send(new \App\Mail\PendingInvoiceExistingCustomer($selected_customer->email, $registerUrl, $total, $this->company, true));
                        notify()->success('Invoice added successfully');
                        $result = createPendingInvoiceOnCusIO($newInvoice->id);
                        return redirect(route('invoices.pending'));
                    } else {
                        $this->show_modal = false;
                        $this->dispatch('alert_pop', 'error', 'The selected customer does not have any company.');
                    }
                }
            });
        } catch (\Exception $exception) {
            Log::error('Got an error while creating invoice - ' . $exception->getMessage());
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }

    public function newCustomerSaleOrder(){
        try {
            \Illuminate\Support\Facades\DB::transaction(function () {
                $data['durations'] = [
                    'is_check_30_days' => $this->is_check_30_days,
                    'is_check_60_days' => $this->is_check_60_days,
                    'is_check_90_days' => $this->is_check_90_days,
                ];

                $data['description'] = $this->invoice_description;
                $data['due_date'] = $this->due_date;
                $data['type'] = $this->payment_offer;

                $total = 0;
                $item_arra = [];
                $total_tax = 0;
                $sub_total = 0;
                $registerUrl = null;
                if (sizeof($this->odoo_q_line_items) > 0) {
                    foreach ($this->odoo_q_line_items as $item) {

                        $innerItem = [];
                        $innerItem['name'] = $item['name'];
                        $innerItem['price'] = $item['price_unit'];
                        $innerItem['include_tax'] = isset($item['tax_id']) && !empty($item['tax_id'][0]) ? 1 : 0;
                        $innerItem['qty'] = $item['product_uom_qty'];
                        $innerItem['odoo_product_id'] = $item['product_id'][0];
                        $innerItem['odoo_account_id'] = $item['account_info']['category_account'][0];
                        $innerItem['description'] = $item['name'];
                        $innerItem['sub_total'] = $item['price_unit'] * $item['product_uom_qty'];
                        if (isset($item['tax_id']) && !empty($item['tax_id'][0])) {

                            $innerItem['tax_id'] = $item['tax_id'][0];
                            $innerItem['tax_amount'] = $item['tax_details'][0]['amount'];
                            $innerItem['tax_amount_type'] = $item['tax_details'][0]['amount_type'];

                            $item_total = floatval($item['price_unit']) * intval($item['product_uom_qty']);

                            if ($item['tax_details'][0]['amount_type'] != 'percent') {
                                $total_tax += $item['tax_details'][0]['amount'] * intval($item['product_uom_qty']);
                            } else {
                                $total_tax += ($item_total * floatval($item['tax_details'][0]['amount'])) / 100;
                            }
                        }
                        $total = $total + $item['price_unit'] * $item['product_uom_qty'];
                        $item_arra[] = $innerItem;

                        $ptotal = $item['price_unit'] * $item['product_uom_qty'];
                        $sub_total = $sub_total + $ptotal;
                    }
                }
                $data['items'] = $item_arra;

                $data['discount'] = [
                    'type' => $this->discountType,
                    'value' => $this->discount_amount,
                    'amount' => 0,
                ];

                /* in case of odoo */
                $data['tax'] = [
                    'type' => '%',
                    'value' => null, // should be tax_amount here - need to consult MU
                    'amount' => $total_tax,
                ];


                $total = $sub_total;

                $total = $total + $total_tax;

                $data['total'] = $total;
                if ($this->is_merchant_fee_days > 0) {
                    $data['merchant_to_pay_finance_fee_duration'] = $this->is_merchant_fee_days;
                }
                $data['direct_payment_fee_by'] = $this->direct_payment_fee_by;
                $selected_customer = User::where('email',$this->odoo_quotation['customer_email'])->first();
                if (!$selected_customer) {
                    $newInvoice = new \App\Models\PendingInvoice();
                    $newInvoice->merchant_user_id = $this->user->id;
                    $newInvoice->merchant_company_id = $this->company->id;
                    $newInvoice->customer_email = $this->odoo_quotation['customer_email'];
                    $newInvoice->type = $this->payment_offer;
                    $newInvoice->odoo_journal_id = $this->odoo_quotation['journal_id'] ?: $this->odoo_quotation['default_journal'][0]['id'];
                    $newInvoice->json_data = json_encode($data);
                    if (!$this->is_default_design_selected) {
                        $company = $this->company;
                        if ($company->invoice_template) {
                            if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                            }
                        }
                    } else if ($this->company->company_logo) {
                        /* for custom company logo */
                        $data1 = [
                            "logo_url" => $this->company->company_logo,
                            "accent_color" => '#FF007A',
                            "is_white_label" => false
                        ];
                        $newInvoice->invoice_template_json = json_encode($data1);

                    } else {
                        $data1 = [
                            'accent_color' => '#FF007A',
                            'logo_url' => url('/assets/img/brand/qp.png'),
                            'is_white_label' => false
                        ];

                        $newInvoice->invoice_template_json = json_encode($data1);
                    }

                    if ( !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                        $newInvoice->po_number = $this->po_number ?? '';
                        $newInvoice->lead_time = $this->lead_time;
                        $newInvoice->lead_time_unit = $this->lead_time_unit;
                    }
                    $newInvoice->save();

                    $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                    $newInvoice->payment_link = $registerUrl;
                    $newInvoice->invoice_destination ='odoo';

                    $newInvoice->save();
                    Log::info('new invoice id '.$newInvoice->id);

                    $odooService = new OdooService();

                    $payment_option_odoo = null;
                        $direct_payment_fee_by_odoo = null;
                        $selected_payment_term = null;
                        if($newInvoice->type =='net-terms')
                        {
                            $payment_option_odoo = 'net_terms';
                        }else if($newInvoice->type == 'direct-payment'){
                            $payment_option_odoo = 'direct_payment';

                        }else if($newInvoice->type == 'both'){
                            $payment_option_odoo = 'both';
                        }
                        if($data['direct_payment_fee_by'] =='customer'){
                            $direct_payment_fee_by_odoo = 'buyer';
                        }else{
                            $direct_payment_fee_by_odoo = 'seller';
                        }

                        if($data['merchant_to_pay_finance_fee_duration'] > 0) {
                            $selected_payment_term = (string)$data['merchant_to_pay_finance_fee_duration'];
                        }else{
                            $selected_payment_term = 'none';
                        }

                        $offeredPackageData = $data['durations'];

                        // Initialize an array to store selected payment term options
                        $selectedPaymentTerms = [];

                        // Check each flag in the decoded data and add the corresponding value if it's true
                        if (isset($offeredPackageData['is_check_30_days']) && $offeredPackageData['is_check_30_days']) {
                            $selectedPaymentTerms[] = 30;
                        }
                        if (isset($offeredPackageData['is_check_60_days']) && $offeredPackageData['is_check_60_days']) {
                            $selectedPaymentTerms[] = 60;
                        }
                        if (isset($offeredPackageData['is_check_90_days']) && $offeredPackageData['is_check_90_days']) {
                            $selectedPaymentTerms[] = 90;
                        }
                    // Transform the data to match Odoo's expected format

                    $chosen_journal = $this->odoo_quotation['journal_id'] ?: $this->odoo_quotation['default_journal'][0]['id'];
                    $invoiceData = [
                        'move_type' => 'out_invoice',
                        'partner_id' => (int)$this->odoo_quotation['partner_id'][0],
                        'invoice_date' => $newInvoice->created_at->format('Y-m-d'),
                        'invoice_date_due' => $this->due_date,
                        'invoice_line_ids' => [],
                        'journal_id' => (int)$chosen_journal,
                        'invoice_number' => 'Harvv-' . $newInvoice->id,
                        'payment_ref' => $registerUrl
                    ];

                    if(isset($this->quotation_id)){
                        $invoiceData['salesOrderId'] = $this->quotation_id;
                    }

                        if (!empty($selectedPaymentTerms)) {
                            $invoiceData['financing_term_options'] = [[6, 0, $selectedPaymentTerms]];
                        }

                        if (!empty($selected_payment_term)) {
                            $invoiceData['selected_payment_term'] = $selected_payment_term;
                        }

                        if (!empty($payment_option_odoo)) {
                            $invoiceData['payment_option'] = $payment_option_odoo;
                        }

                        if (!empty($direct_payment_fee_by_odoo)) {
                            $invoiceData['direct_payment_fee_by'] = $direct_payment_fee_by_odoo;
                        }

                    // Add invoice items
                    foreach ($data['items'] as $item) {
                        if ($item['include_tax']) {
                            $invoiceData['invoice_lines'][] = [
                                'product_id' => (int)$item['odoo_product_id'],
                                'name' => $item['name'],
                                'quantity' => $item['qty'],
                                'price_unit' => $item['price'],
                                'account_id' => (int)$item['odoo_account_id'],
                                'tax_id' => (int)$item['tax_id'],
                            ];
                        } else {
                            $invoiceData['invoice_lines'][] = [
                                'product_id' => (int)$item['odoo_product_id'],
                                'name' => $item['name'],
                                'quantity' => $item['qty'],
                                'price_unit' => $item['price'],
                                'account_id' => (int)$item['odoo_account_id'],
                            ];
                        }
                    }

                    //$db = 'odoo17';
                    //$url = 'https://odoo17.harvv.com';
                    //$username = 'umair.khan@harvv.com';
                    //$password = '979bf05379b5dc093347830837827b6fe3cac779';

                    Log::info('invoice data'.json_encode($invoiceData));
                    //$odooInvoiceId = $odooService->createInvoice($db, $url, $username, $password, $invoiceData);

                    $odooInvoiceId = $odooService->createInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $invoiceData);
                    if ($odooInvoiceId) {
                        $newInvoice->odoo_invoice_id = $odooInvoiceId;
                        $newInvoice->save();

                        //$updatingInvoicePaymentRef = $odooService->updateInvoicePaymentReference($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId,$registerUrl);

                        //$setToPost = $odooService->setInvoiceToPosted($db, $url, $username, $password,$odooInvoiceId);

                        $setToPost = $odooService->setInvoiceToPosted($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId);
                        if($this->quotation_id){

                            $quotationId = (int)$this->quotation_id;
                            $linkToSaleOrder = $odooService->linkSaleOrderToInvoice($this->odoo_user_configuration['db_name'],$this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $odooInvoiceId,$quotationId);
                        }
                        $odoo_invoice_id_third_party = $odooService->createInvoiceInOdooThirdPartyDB($newInvoice->id,'pending',$data['total']);
                        Log::info('Third party record created having id - '.$odoo_invoice_id_third_party);
                    }

                    $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                    notify()->success('Invoice added successfully');

                    $result = createPendingInvoiceOnCusIO($newInvoice->id);
                    return redirect(route('invoices.pending'));

                } else {
                    $selected_company = $selected_customer->company();
                    if ($selected_company) {
                        $newInvoice = new \App\Models\PendingInvoice();
                        $newInvoice->merchant_user_id = $this->user->id;
                        $newInvoice->merchant_company_id = $this->company->id;
                        $newInvoice->customer_email = $this->odoo_quotation['customer_email'];
                        $newInvoice->customer_company_id = $selected_company->id;
                        $newInvoice->customer_user_id = $selected_customer->id;
                        $newInvoice->odoo_journal_id = $this->odoo_quotation['journal_id'] ?: $this->odoo_quotation['default_journal'][0]['id'];
                        $newInvoice->json_data = json_encode($data);
                        $newInvoice->type = $this->payment_offer;
                        if (!$this->is_default_design_selected) {
                            $company = $this->company;
                            if ($company->invoice_template) {
                                if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                    $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                                }
                            }
                        } else if ($this->company->company_logo) {
                            /* for custom company logo */
                            $data1 = [
                                "logo_url" => $this->company->company_logo,
                                "accent_color" => '#FF007A',
                                "is_white_label" => false
                            ];
                            $newInvoice->invoice_template_json = json_encode($data1);

                        } else {
                            $data1 = [
                                'accent_color' => '#FF007A',
                                'logo_url' => url('/assets/img/brand/qp.png'),
                                'is_white_label' => false
                            ];

                            $newInvoice->invoice_template_json = json_encode($data1);
                        }
                        if ( !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                            $newInvoice->po_number = $this->po_number ?? '';
                            $newInvoice->lead_time = $this->lead_time;
                            $newInvoice->lead_time_unit = $this->lead_time_unit;
                        }
                        $newInvoice->save();

                        $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

                        $newInvoice->payment_link = $registerUrl;
                        $newInvoice->invoice_destination ='odoo';
                        $newInvoice->save();

                        $odooService = new OdooService();

                        $payment_option_odoo = null;
                        $direct_payment_fee_by_odoo = null;
                        $selected_payment_term = null;
                        if($newInvoice->type =='net-terms')
                        {
                            $payment_option_odoo = 'net_terms';
                        }else if($newInvoice->type == 'direct-payment'){
                            $payment_option_odoo = 'direct_payment';

                        }else if($newInvoice->type == 'both'){
                            $payment_option_odoo = 'both';
                        }
                        if($data['direct_payment_fee_by'] =='customer'){
                            $direct_payment_fee_by_odoo = 'buyer';
                        }else{
                            $direct_payment_fee_by_odoo = 'seller';
                        }

                        if($data['merchant_to_pay_finance_fee_duration'] > 0) {
                            $selected_payment_term = (string)$data['merchant_to_pay_finance_fee_duration'];
                        }else{
                            $selected_payment_term = 'none';
                        }

                        $offeredPackageData = $data['durations'];

                        // Initialize an array to store selected payment term options
                        $selectedPaymentTerms = [];

                        // Check each flag in the decoded data and add the corresponding value if it's true
                        if (isset($offeredPackageData['is_check_30_days']) && $offeredPackageData['is_check_30_days']) {
                            $selectedPaymentTerms[] = 30;
                        }
                        if (isset($offeredPackageData['is_check_60_days']) && $offeredPackageData['is_check_60_days']) {
                            $selectedPaymentTerms[] = 60;
                        }
                        if (isset($offeredPackageData['is_check_90_days']) && $offeredPackageData['is_check_90_days']) {
                            $selectedPaymentTerms[] = 90;
                        }

                        // Transform the data to match Odoo's expected format
                        $chosen_journal = $this->odoo_quotation['journal_id'] ?: $this->odoo_quotation['default_journal'][0]['id'];
                        $invoiceData = [
                            'move_type' => 'out_invoice',
                            'partner_id' => (int)$this->odoo_quotation['partner_id'][0],
                            'invoice_date' => $newInvoice->created_at->format('Y-m-d'),
                            'invoice_date_due' => $this->due_date,
                            'invoice_line_ids' => [],
                            'journal_id' => (int)$chosen_journal,
                            'invoice_number' => 'Harvv-' . $newInvoice->id,
                            'payment_ref' => $registerUrl
                        ];

                        if (!empty($selectedPaymentTerms)) {
                            $invoiceData['financing_term_options'] = [[6, 0, $selectedPaymentTerms]];
                        }

                        if (!empty($selected_payment_term)) {
                            $invoiceData['selected_payment_term'] = $selected_payment_term;
                        }

                        if (!empty($payment_option_odoo)) {
                            $invoiceData['payment_option'] = $payment_option_odoo;
                        }

                        if (!empty($direct_payment_fee_by_odoo)) {
                            $invoiceData['direct_payment_fee_by'] = $direct_payment_fee_by_odoo;
                        }

                        // Add invoice items
                        foreach ($data['items'] as $item) {
                            if ($item['include_tax']) {
                                $invoiceData['invoice_lines'][] = [
                                    'product_id' => (int)$item['odoo_product_id'],
                                    'name' => $item['name'],
                                    'quantity' => $item['qty'],
                                    'price_unit' => $item['price'],
                                    'account_id' => (int)$item['odoo_account_id'],
                                    'tax_id' => (int)$item['tax_id'],
                                ];
                            } else {
                                $invoiceData['invoice_lines'][] = [
                                    'product_id' => (int)$item['odoo_product_id'],
                                    'name' => $item['name'],
                                    'quantity' => $item['qty'],
                                    'price_unit' => $item['price'],
                                    'account_id' => (int)$item['odoo_account_id'],
                                ];
                            }
                        }

                        $odooInvoiceId = $odooService->createInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $invoiceData);

                        if ($odooInvoiceId) {
                            $newInvoice->odoo_invoice_id = $odooInvoiceId;
                            $newInvoice->save();

                            //$updatingInvoicePaymentRef = $odooService->updateInvoicePaymentReference($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId,$registerUrl);
                            $setToPost = $odooService->setInvoiceToPosted($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId);
                            if($this->quotation_id){
                                $quotationId = (int)$this->quotation_id;
                                $linkToSaleOrder = $odooService->linkSaleOrderToInvoice($this->odoo_user_configuration['db_name'],$this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $odooInvoiceId,$quotationId);
                            }

                            $odoo_invoice_id_third_party = $odooService->createInvoiceInOdooThirdPartyDB($newInvoice->id,'pending',$data['total']);
                            Log::info('Third party record created having id - '.$odoo_invoice_id_third_party);
                        }

                       // $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';
                        // \Illuminate\Support\Facades\Mail::to($selected_customer->email)->send(new \App\Mail\PendingInvoiceExistingCustomer($selected_customer->email, $registerUrl, $total, $this->company, true));
                        notify()->success('Invoice added successfully');
                        $result = createPendingInvoiceOnCusIO($newInvoice->id);
                        return redirect(route('invoices.pending'));
                    } else {
                        $this->show_modal = false;
                        $this->dispatch('alert_pop', 'error', 'The selected customer does not have any company.');
                    }
                }
            });
        } catch (\Exception $exception) {
            Log::error('Got an error while creating invoice - ' . $exception->getMessage());
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }

    public function handleUpdateInvoice(){
        try{
            // if ($this->lead_time > 0 && empty($this->po_number)) {
            //         $this->dispatch('alert_pop', 'error', 'Please enter PO number');
            //         return false;
            // }

            if ($this->payment_offer == 'net-terms' || $this->payment_offer == "both") {
                if ($this->is_check_30_days || $this->is_check_60_days || $this->is_check_90_days) {
                } else {
                    $this->dispatch('alert_pop', 'error', 'Please select terms you want customer to opt for in financing');
                    return;
                }
            }

            $selected_customer = null;
            $selected_company = null;
            $userFind = User::where('email', $this->odooInvoiceInfo['customer_email'])->first();
            if ($userFind) {
                $selected_customer = $userFind;
                $selected_company = $selected_customer->company();
            $association = MerchantCustomer::where('customer_user_id', $userFind->id)
                ->where('company_id', $this->company->id)
                ->where('status', 1)
                 ->first();
                if (!$association) {
                    $this->new_email = $this->odooInvoiceInfo['customer_email'];
                    $this->newCustomerInvoiceUpdate();
                    return redirect(route('invoices.pending'));
                }
            } else {
                $this->new_email = $this->odooInvoiceInfo['customer_email'];
                $this->newCustomerInvoiceUpdate();
                return redirect(route('invoices.pending'));
            }

            if ($selected_company) {
                            $new = new Invoice();

                            $new->direct_payment_fee_by = $this->direct_payment_fee_by;

                            $new->merchant_user_id = $this->user->id;

                            $new->merchant_company_id = $this->company->id;
                            $new->customer_company_id = $selected_company->id;
                            $new->customer_user_id = $selected_customer->id;

                            $new->description = $this->invoice_description;
                            $new->due_date = $this->due_date;
                            $new->type = $this->payment_offer;

                            if (!$this->is_default_design_selected) {
                                $company = $this->company;
                                if ($company->invoice_template) {
                                    if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                        $new->invoice_template_json = $company->invoice_template->jsonData;
                                    }
                                }
                            } else if ($this->company->company_logo) {
                                /* for custom company logo */
                                $data = [
                                    "logo_url" => $this->company->company_logo,
                                    "accent_color" => '#FF007A',
                                    "is_white_label" => false
                                ];
                                $new->invoice_template_json = json_encode($data);

                            } else {
                                $data = [
                                    'accent_color' => '#FF007A',
                                    'logo_url' => url('/assets/img/brand/qp.png'),
                                    'is_white_label' => false
                                ];

                                $new->invoice_template_json = json_encode($data);
                            }

                            $new->offered_package_json_data = json_encode([
                                'is_check_30_days' => $this->is_check_30_days,
                                'is_check_60_days' => $this->is_check_60_days,
                                'is_check_90_days' => $this->is_check_90_days,
                            ]);

                            if ( !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                                $new->po_number = $this->po_number ?? '';
                                $new->lead_time = $this->lead_time;
                                $new->lead_time_unit = $this->lead_time_unit;
                            }
                            $new->odoo_journal_id = $this->odooInvoiceInfo['journal_id'] ?: $this->odooInvoiceInfo['default_journal'][0]['id'];

                            $new->save();

                            $total = 0;
                            $total_tax = 0;
                            $total_with_out_tax = 0;

                            if(sizeof($this->odoo_q_line_items) > 0) {
                                foreach ($this->odoo_q_line_items as $item) {
                                    $invoice_item = new InvoiceItem();
                                    $invoice_item->merchant_user_id = $this->user->id;

                                    $invoice_item->merchant_company_id = $this->company->id;

                                    $invoice_item->customer_user_id = $selected_customer->id;
                                    $invoice_item->customer_company_id = $selected_company->id;

                                    $invoice_item->invoice_id = $new->id;

                                    $invoice_item->name = $item['name'];
                                    $invoice_item->price = $item['price_unit'];
                                    $invoice_item->description = $item['name'];
                                    $invoice_item->odoo_product_id = $item['product_id'][0];
                                    $invoice_item->odoo_account_id = $item['account_info']['category_account'][0];
                                    $invoice_item->is_taxable = isset($item['tax_ids']) && !empty($item['tax_ids'][0]) ? 1 : 0;
                                    if (!empty($item['tax_ids'])) {
                                            $invoice_item->odoo_tax_id = $item['tax_ids'][0];

                                            $item_total = $item['price_unit'] * $item['quantity'];

                                            if ($item['tax_details'][0]['amount_type'] != 'percent') {
                                                $total_tax += $item['tax_details'][0]['amount'] * $item['quantity'];
                                            } else {
                                                $total_tax += ($item_total * $item['tax_details'][0]['amount']) / 100;
                                            }
                                        }
                                        $ptotal = $item['price_unit'] * $item['quantity'];
                                        $total_with_out_tax = $total_with_out_tax + $ptotal;

                                    $invoice_item->qty = $item['quantity'];

                                    $invoice_item->save();
                                }
                            }

                            $total = $total_with_out_tax + $total_tax;
                            $new->total_amount = round($total, 2);
                            if ($this->is_merchant_fee_days > 0) {
                                $new->merchant_to_pay_finance_fee_duration = $this->is_merchant_fee_days;
                            }

                            $new->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                            $new->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];
                            $new->save();
                            $registerUrl = env('APP_URL') . '/invoice/payment/' . $new->uuid;
                            $new->payment_link = $registerUrl;
                            $new->invoice_destination ='odoo';

                            $new->save();

                            /*
                             * save data in fee configuration
                             * */

                            if ($total_tax > 0) {
                                $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                                $newfeeConfig->invoice_id = $new->id;
                                $newfeeConfig->title = 'Product Tax';
                                $newfeeConfig->amount = $total_tax;
                                $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];
                                /* invoice_item_id*/
                                $newfeeConfig->save();
                            }

                            $odooService = new OdooService();
                            $odoo_customer_id = null;
                            /* update invoice in odoo */
                            // Transform the data to match Odoo's expected format
                            $payment_option_odoo = null;
                            $direct_payment_fee_by_odoo = null;
                            $selected_payment_term = null;
                            if($new->type =='net-terms')
                            {
                                $payment_option_odoo = 'net_terms';
                            }else if($new->type == 'direct-payment'){
                                $payment_option_odoo = 'direct_payment';

                            }else if($new->type == 'both'){
                                $payment_option_odoo = 'both';
                            }
                            if($new->direct_payment_fee_by =='customer'){
                                $direct_payment_fee_by_odoo = 'buyer';
                            }else{
                                $direct_payment_fee_by_odoo = 'seller';
                            }

                            if($new->merchant_to_pay_finance_fee_duration > 0) {
                                $selected_payment_term = (string)$new->merchant_to_pay_finance_fee_duration;
                            }else{
                                $selected_payment_term = 'none';
                            }

                            // Decode the JSON data
                            $offeredPackageData = json_decode($new->offered_package_json_data, true);

                            // Initialize an array to store selected payment term options
                            $selectedPaymentTerms = [];

                            // Check each flag in the decoded data and add the corresponding value if it's true
                            if (isset($offeredPackageData['is_check_30_days']) && $offeredPackageData['is_check_30_days']) {
                                $selectedPaymentTerms[] = 30;
                            }
                            if (isset($offeredPackageData['is_check_60_days']) && $offeredPackageData['is_check_60_days']) {
                                $selectedPaymentTerms[] = 60;
                            }
                            if (isset($offeredPackageData['is_check_90_days']) && $offeredPackageData['is_check_90_days']) {
                                $selectedPaymentTerms[] = 90;
                            }

                            $invoiceData = [
                                'payment_reference' => $registerUrl
                            ];

                            if (!empty($selectedPaymentTerms)) {
                                $invoiceData['financing_term_options'] = [[6, 0, $selectedPaymentTerms]];
                            }

                            if (!empty($selected_payment_term)) {
                                $invoiceData['selected_payment_term'] = $selected_payment_term;
                            }

                            if (!empty($payment_option_odoo)) {
                                $invoiceData['payment_option'] = $payment_option_odoo;
                            }

                            if (!empty($direct_payment_fee_by_odoo)) {
                                $invoiceData['direct_payment_fee_by'] = $direct_payment_fee_by_odoo;
                            }

                            $odooInvoiceId = $odooService->updateInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$this->odoo_inv_id, $invoiceData);
                            if ($odooInvoiceId) {
                                $new->odoo_invoice_id = $this->odoo_inv_id;
                                $new->save();
                                $odoo_invoice_id_third_party = $odooService->createInvoiceInOdooThirdPartyDB($new->id,'invoice',$new->total_amount);
                                if($this->odooInvoiceInfo->state == 'draft'){
                                    $setToPost = $odooService->setInvoiceToPosted($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$this->odoo_inv_id);
                                }
                                Log::info('Third party record created having id - '.$odoo_invoice_id_third_party);
                            }

                            if ($selected_customer) {
                                // Mail::to($selected_customer->email)->send(new NotifiyingCustomerOnInvoiceCreation($selected_customer, $this->user));
                            }

                            notify()->success('Information added successfully');
                            try {
                                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $new->toArray(), 'invoice_item_details' => $this->odoo_q_line_items, 'buyer_company_name' => $selected_company->company_name];

                                $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                            } catch (\Exception $exception) {
                                Log::error('Error while tracking info in c-odoo customer.io - ' . $exception->getMessage());
                            }
                            return redirect(route('invoices.index'));
                        } else {
                            $this->dispatch('alert_pop', 'error', 'The selected customer does not have any company.');
                        }

        }catch (\Exception $e){
            Log::error('Got an error while updating invoice with net terms - ' . $exception->getMessage());
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }

    public function handleSaleOrder(){
        $this->validate([
            'due_date' => 'required|date',
            'invoice_description' => 'required|string',
        ]);
        try{
            // if ($this->lead_time > 0 && empty($this->po_number)) {
            //         $this->dispatch('alert_pop', 'error', 'Please enter PO number');
            //         return false;
            // }

            if ($this->payment_offer == 'net-terms' || $this->payment_offer == "both") {
                if ($this->is_check_30_days || $this->is_check_60_days || $this->is_check_90_days) {
                } else {
                    $this->dispatch('alert_pop', 'error', 'Please select terms you want customer to opt for in financing');
                    return;
                }
            }

            $selected_customer = null;
            $selected_company = null;
            $userFind = User::where('email', $this->odoo_quotation['customer_email'])->first();
            if ($userFind) {
                $selected_customer = $userFind;
                $selected_company = $selected_customer->company();
            $association = MerchantCustomer::where('customer_user_id', $userFind->id)
                ->where('company_id', $this->company->id)
                ->where('status', 1)
                 ->first();
                if (!$association) {
                    $this->new_email = $this->odoo_quotation['customer_email'];
                    $this->newCustomerSaleOrder();
                    return redirect(route('invoices.pending'));
                }
            } else {
                $this->new_email = $this->odoo_quotation['customer_email'];
                $this->newCustomerSaleOrder();
                return redirect(route('invoices.pending'));
            }

            if ($selected_company) {
                $new = new Invoice();

                $new->direct_payment_fee_by = $this->direct_payment_fee_by;

                $new->merchant_user_id = $this->user->id;

                $new->merchant_company_id = $this->company->id;
                $new->customer_company_id = $selected_company->id;
                $new->customer_user_id = $selected_customer->id;

                $new->description = $this->invoice_description;
                $new->due_date = $this->due_date;
                $new->type = $this->payment_offer;

                if (!$this->is_default_design_selected) {
                    $company = $this->company;
                    if ($company->invoice_template) {
                        if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                            $new->invoice_template_json = $company->invoice_template->jsonData;
                        }
                    }
                } else if ($this->company->company_logo) {
                    /* for custom company logo */
                    $data = [
                        "logo_url" => $this->company->company_logo,
                        "accent_color" => '#FF007A',
                        "is_white_label" => false
                    ];
                    $new->invoice_template_json = json_encode($data);

                } else {
                    $data = [
                        'accent_color' => '#FF007A',
                        'logo_url' => url('/assets/img/brand/qp.png'),
                        'is_white_label' => false
                    ];

                    $new->invoice_template_json = json_encode($data);
                }

                $new->offered_package_json_data = json_encode([
                    'is_check_30_days' => $this->is_check_30_days,
                    'is_check_60_days' => $this->is_check_60_days,
                    'is_check_90_days' => $this->is_check_90_days,
                ]);

                if ( !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                    $new->po_number = $this->po_number ?? '';
                    $new->lead_time = $this->lead_time;
                    $new->lead_time_unit = $this->lead_time_unit;
                }

                $new->odoo_journal_id = $this->odoo_quotation['journal_id'] ?: $this->odoo_quotation['default_journal'][0]['id'];
                $new->save();

                $total = 0;
                $total_tax = 0;
                $total_with_out_tax = 0;

                            if(sizeof($this->odoo_q_line_items) > 0) {
                                foreach ($this->odoo_q_line_items as $item) {
                                    $invoice_item = new InvoiceItem();
                                    $invoice_item->merchant_user_id = $this->user->id;

                                    $invoice_item->merchant_company_id = $this->company->id;

                                    $invoice_item->customer_user_id = $selected_customer->id;
                                    $invoice_item->customer_company_id = $selected_company->id;

                                    $invoice_item->invoice_id = $new->id;

                                    $invoice_item->name = $item['name'];
                                    $invoice_item->price = $item['price_unit'];
                                    $invoice_item->description = $item['name'];
                                    $invoice_item->odoo_product_id = $item['product_id'][0];
                                    $invoice_item->odoo_account_id = $item['account_info']['category_account'][0];
                                    $invoice_item->is_taxable = !empty($item['tax_id']) ? 1 : 0;
                                    if (!empty($item['tax_id'])) {
                                            $invoice_item->odoo_tax_id = $item['tax_id'];

                                            $item_total = $item['price_unit'] * $item['product_uom_qty'];

                                            if ($item['tax_details'][0]['amount_type'] != 'percent') {
                                                $total_tax += $item['tax_details'][0]['amount'] * $item['product_uom_qty'];
                                            } else {
                                                $total_tax += ($item_total * $item['tax_details'][0]['amount']) / 100;
                                            }
                                        }
                                        $ptotal = $item['price_unit'] * $item['product_uom_qty'];
                                        $total_with_out_tax = $total_with_out_tax + $ptotal;

                                    $invoice_item->qty = $item['product_uom_qty'];

                                    $invoice_item->save();
                                }
                            }


                            $total = $total_with_out_tax + $total_tax;
                            $new->total_amount = round($total, 2);
                            if ($this->is_merchant_fee_days > 0) {
                                $new->merchant_to_pay_finance_fee_duration = $this->is_merchant_fee_days;
                            }

                            $new->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                            $new->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];
                            $new->save();
                            $registerUrl = env('APP_URL') . '/invoice/payment/' . $new->uuid;
                            $new->payment_link = $registerUrl;
                            $new->invoice_destination ='odoo';

                            $new->save();

                            /*
                             * save data in fee configuration
                             * */

                            if ($total_tax > 0) {
                                $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                                $newfeeConfig->invoice_id = $new->id;
                                $newfeeConfig->title = 'Product Tax';
                                $newfeeConfig->amount = $total_tax;
                                $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];
                                /* invoice_item_id*/
                                $newfeeConfig->save();
                            }

                            $odooService = new OdooService();
                            $odoo_customer_id = null;
                            /* create invoice in odoo */
                            $odoo_customer_id = $this->odoo_quotation['partner_id'][0];
                            // Transform the data to match Odoo's expected format
                            $payment_option_odoo = null;
                            $direct_payment_fee_by_odoo = null;
                            $selected_payment_term = null;
                            if($new->type =='net-terms')
                            {
                                $payment_option_odoo = 'net_terms';
                            }else if($new->type == 'direct-payment'){
                                $payment_option_odoo = 'direct_payment';

                            }else if($new->type == 'both'){
                                $payment_option_odoo = 'both';
                            }
                            if($new->direct_payment_fee_by =='customer'){
                                $direct_payment_fee_by_odoo = 'buyer';
                            }else{
                                $direct_payment_fee_by_odoo = 'seller';
                            }

                            if($new->merchant_to_pay_finance_fee_duration > 0) {
                                $selected_payment_term = (string)$new->merchant_to_pay_finance_fee_duration;
                            }else{
                                $selected_payment_term = 'none';
                            }

                            // Decode the JSON data
                            $offeredPackageData = json_decode($new->offered_package_json_data, true);

                            // Initialize an array to store selected payment term options
                            $selectedPaymentTerms = [];

                            // Check each flag in the decoded data and add the corresponding value if it's true
                            if (isset($offeredPackageData['is_check_30_days']) && $offeredPackageData['is_check_30_days']) {
                                $selectedPaymentTerms[] = 30;
                            }
                            if (isset($offeredPackageData['is_check_60_days']) && $offeredPackageData['is_check_60_days']) {
                                $selectedPaymentTerms[] = 60;
                            }
                            if (isset($offeredPackageData['is_check_90_days']) && $offeredPackageData['is_check_90_days']) {
                                $selectedPaymentTerms[] = 90;
                            }

                            $chosen_journal = $this->odoo_quotation['journal_id'] ?: $this->odoo_quotation['default_journal'][0]['id'];
                            $invoiceData = [
                                'move_type' => 'out_invoice',
                                'partner_id' => (int)$odoo_customer_id,
                                'invoice_date' => $new->created_at->format('Y-m-d'),
                                'invoice_date_due' => $new->due_date,
                                'invoice_line_ids' => [],
                                'journal_id' => (int)$chosen_journal,
                                'invoice_number' => 'Harvv-' . $new->id,
                                'payment_ref' => $registerUrl
                            ];

                            if (!empty($selectedPaymentTerms)) {
                                $invoiceData['financing_term_options'] = [[6, 0, $selectedPaymentTerms]];
                            }

                            if (!empty($selected_payment_term)) {
                                $invoiceData['selected_payment_term'] = $selected_payment_term;
                            }

                            if (!empty($payment_option_odoo)) {
                                $invoiceData['payment_option'] = $payment_option_odoo;
                            }

                            if (!empty($direct_payment_fee_by_odoo)) {
                                $invoiceData['direct_payment_fee_by'] = $direct_payment_fee_by_odoo;
                            }

                            $invoice = Invoice::find($new->id);

                            $items = $invoice->items;
                            // Add invoice items
                            foreach ($items as $item) {
                                $invoiceData['invoice_lines'][] = [
                                    'product_id' => (int)$item->odoo_product_id,
                                    'name' => $item->name,
                                    'quantity' => $item->qty,
                                    'price_unit' => $item->price,
                                    'account_id' => (int)$item->odoo_account_id,
                                ];
                            }

                            $odooInvoiceId = $odooService->createInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $invoiceData);
                            if ($odooInvoiceId) {
                                $new->odoo_invoice_id = $odooInvoiceId;
                                $new->save();
                                //$updatingInvoicePaymentRef = $odooService->updateInvoicePaymentReference($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId,$registerUrl);
                                $odoo_invoice_id_third_party = $odooService->createInvoiceInOdooThirdPartyDB($new->id,'invoice',$new->total_amount);
                                $setToPost = $odooService->setInvoiceToPosted($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'],$odooInvoiceId);
                                Log::info('Third party record created having id - '.$odoo_invoice_id_third_party);
                            }

                            if ($selected_customer) {
                                // Mail::to($selected_customer->email)->send(new NotifiyingCustomerOnInvoiceCreation($selected_customer, $this->user));
                            }

                            notify()->success('Information added successfully');
                            try {
                                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $new->toArray(), 'invoice_item_details' => $this->odoo_q_line_items, 'buyer_company_name' => $selected_company->company_name];

                                $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                            } catch (\Exception $exception) {
                                Log::error('Error while tracking info in c-odoo customer.io - ' . $exception->getMessage());
                            }
                            return redirect(route('invoices.index'));
                        } else {
                            $this->dispatch('alert_pop', 'error', 'The selected customer does not have any company.');
                        }

        }catch (\Exception $e){
            Log::error('Got an error while linking sales order with invoice - ' . $exception->getMessage());
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }

    public function invoiceFlowOptionChange(){
        if($this->invoice_flow_option == 'link_with_quotation'){
            $this->IsInvoiceUpdateFlow = false;
            $this->IsNewInvoiceFlow = false;
            $this->IsquotationFlow = true;
            $this->setFieldsToDefault();
        }else if($this->invoice_flow_option =='update_invoice_with_net_terms'){
            $this->IsquotationFlow = false;
            $this->IsNewInvoiceFlow = false;
            $this->IsInvoiceUpdateFlow = true;
            $this->setFieldsToDefault();
        }else if($this->invoice_flow_option == 'create_new_invoice'){
            $this->IsNewInvoiceFlow = true;
            $this->IsquotationFlow = false;
            $this->IsInvoiceUpdateFlow = false;
            $this->dispatch('reinitialize-js');
            $this->setFieldsToDefault();
            $this->addRow();
        }
    }
};
?>
<div class="col-12 d-flex justify-content-center align-items-center flex-col">
    @include('layouts.includes.loader')

    <form wire:submit.prevent="{{ $chosen_customer == 'add_new_customer' ? 'newCustomer' : 'save' }}" action="#"
          method="POST" class="col-12 d-flex justify-content-center gap-4 align-items-center flex-col">

        {{-- Select Template --}}
        @if ($can_select_template)
            <div class="w-100 co-main-wrapper">
                <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                    Choose Invoice Template
                </div>
                <div class="w-100 co-main-content-wrapper">
                    <div class="col-12 d-flex justify-content-center align-items-center">
                        <div class="col-12">
                            <div class="w-100 d-flex gap-md-4 gap-3 justify-content-start align-items-center flex-row">
                                <div
                                    class="{{ $is_default_design_selected ? 'selected_invoice' : '' }}  ai-selection-wrapper col-12 col-md-auto d-flex justify-content-start align-items-center flex-col invoice-option"
                                    id="harvvsBranded" wire:click="setInvoiceTemplate({{ true }})">
                                    <div id="selection-image1" class="ai-selection-image1">
                                        <img style="margin-top:5pt" src="{{ url('/assets/images/free_invoice.png') }}"
                                             alt="Harvv's Branded Image" class="img-fluid">
                                    </div>
                                    <div class="mt-3 w-100 text-center image-bottom-text">
                                        Harvv's Branded
                                    </div>
                                </div>
                                <div
                                    class=" {{ $is_default_design_selected ? '' : 'selected_invoice' }} col-12 ai-selection-wrapper col-md-auto d-flex justify-content-center align-items-center flex-col invoice-option"
                                    id="whiteLabelInvoice" wire:click="setInvoiceTemplate({{ false }})">
                                    <div id="selection-image2" class="ai-selection-image2">
                                        <img src="{{ url('/assets/images/whitelabel_invoice.png') }}"
                                             alt="White Label Image" class="img-fluid">
                                    </div>
                                    <div class="mt-3 w-100 text-center image-bottom-text">
                                        White-Label Invoice
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Choose Quotation Choice --}}

        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Invoice Flow
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12">
                        <div class="w-100 form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Select relevant option
                            </label>
                            <select style="cursor: pointer"
                                    class="form-select" wire:model="invoice_flow_option" wire:change="invoiceFlowOptionChange">
                                <option value="">Choose option</option>
                                <option value="create_new_invoice">Create New Invoice</option>
                                <option value="link_with_quotation">Link with Quotation</option>
                                <option value="update_invoice_with_net_terms">Update Odoo Invoice with Net Term</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if($IsquotationFlow)
        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Quotation
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12">
                        <div class="w-100 form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Enter Quotation ID
                            </label>
                            <input type="text" class="form-control" placeholder="Enter Quotation ID" name="quotation_id" wire:model="quotation_id">

                        </div>
                        <div
                            class="w-100 d-flex justify-content-center gap-3 justify-content-md-end align-items-center flex-md-row flex-col mt-2">
                            <button wire:click="confirmOdooQuotation" class="col-12 col-md-auto invoice-accept-button" type="button">
                                Confirm Quotation
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @elseif($IsInvoiceUpdateFlow)
        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Invoice
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12">
                        <div class="w-100 form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Enter Invoice ID
                            </label>
                            <input type="text" class="form-control" placeholder="Enter Invoice ID" name="odoo_inv_id" wire:model="odoo_inv_id">

                        </div>
                        <div
                            class="w-100 d-flex justify-content-center gap-3 justify-content-md-end align-items-center flex-md-row flex-col mt-2">
                            <button wire:click="confirmOdooInvoice" class="col-12 col-md-auto invoice-accept-button" type="button">
                                Proceed
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if($IsInvoiceUpdateFlow && $showContentInvoiceUpdate)
        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Chosen Customer
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12">
                        <div class="w-100 form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Chosen Customer
                            </label>
                            <input type="text" class="disabled-input-group form-control" wire:model="odoo_q_customer" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Chosen Journal
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="w-100">
                        <div class="form-group" wire:ignore>
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Chosen Journal
                            </label>
                            <input type="text" class="disabled-input-group form-control" wire:model="odoo_q_journal" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Invoice Details
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12">
                        <div class="w-100 form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Description
                            </label>
                            <textarea readonly class="disabled-input-group form-control" placeholder="Enter your invoice description..."
                                      name="description" rows="4" wire:model="invoice_description"></textarea>
                            @error('invoice_description')
                            <span class="invalid-feedback mt-1">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div
                        class="col-12 d-flex gap-2 gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                        <div class="w-100">
                            <div class="w-100 form-group">
                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                    Due Date:
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><svg class="icon icon-xs text-gray-600"
                                                                        fill="currentColor" viewBox="0 0 20 20"
                                                                        xmlns="http://www.w3.org/2000/svg">
                                            <path fill-rule="evenodd"
                                                  d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                                                  clip-rule="evenodd"></path>
                                        </svg>
                                    </span>
                                    <input class="form-control br-left-0" type="date" placeholder="dd/mm/yyyy"
                                           required="" wire:model="due_date">
                                </div>
                            </div>
                        </div>
                        <div class="w-100">
                            <div class="form-group">
                                <label style="font-size: 14px; font-weight: 600; color:#344054" for="po_number">
                                    PO Number:
                                </label>
                                <input type="text" id="po_number" wire:model="po_number" class="form-control"
                                       placeholder="Enter PO Number">
                            </div>
                        </div>
                    </div>
                    <div
                        class="col-12 d-flex gap-2 gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                        <div class="w-100">
                            <div class="form-group">
                                <label style="font-size: 14px; font-weight: 600; color:#344054" for="lead_time">
                                    Lead Time:
                                </label>
                                <input type="text" inputmode="numeric" id="lead_time"
                                       wire:model.live.debounce.500ms="lead_time" class="form-control"
                                       placeholder="Enter Lead Time">
                            </div>
                        </div>
                        <div class="w-100">
                            <div class="form-group">
                                <label style="font-size: 14px; font-weight: 600; color:#344054" for="lead_time">
                                    Lead Time Format:
                                </label>
                                <select id="lead_time_unit" wire:model.live.debounce.500ms="lead_time_unit"
                                        class="form-select">
                                    <option value="days">Days</option>
                                    <option value="weeks">Weeks</option>
                                    <option value="months">Months</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Payment Terms --}}

        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Payment Terms
            </div>
            <div
                class="w-100 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col flex-md-row">
                <div class="w-100">
                    @include('livewire.merchant.invoices.add-invoice-components.payment-terms')
                </div>

                @if($payment_offer == 'net-terms' || $payment_offer == 'both')
                    <div class="w-100">
                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                            Please select terms you want customer to opt for in financing:
                        </label>
                        <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                            @if(($lead_time < 30 && $lead_time_unit=='days' ) || ($lead_time < 4 && $lead_time_unit=='weeks'
                                ))
                                <li class="mx-md-3">
                                    <div class="form-check">
                                        <input id="30_days" style="cursor: pointer" class="form-check-input"
                                               type="checkbox"
                                               value="" wire:model.live="is_check_30_days">
                                        <label for="30_days"
                                               style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                               class="form-check-label">
                                            30 Days
                                        </label>
                                    </div>
                                </li>

                            @endif

                            @if(($lead_time < 8 && $lead_time_unit=='weeks' ) || ($lead_time < 60 &&
                                $lead_time_unit=='days' ) || ($lead_time < 2 && $lead_time_unit=='months' ))
                                <li
                                    class="mx-md-3">
                                    <div class="form-check">
                                        <input id="60_days" style="cursor: pointer" class="form-check-input"
                                               type="checkbox"
                                               value="" wire:model.live="is_check_60_days">
                                        <label for="60_days"
                                               style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                               class="form-check-label">
                                            60 Days
                                        </label>
                                    </div>
                                </li>

                            @endif

                            @if(($lead_time < 12 && $lead_time_unit=='weeks' ) || ($lead_time < 90 &&
                                $lead_time_unit=='days' ) || ($lead_time < 3 && $lead_time_unit=='months' ))
                                <li
                                    class="mx-md-3">
                                    <div class="form-check">
                                        <input id="90_days" style="cursor: pointer" class="form-check-input"
                                               type="checkbox" value="" wire:model.live="is_check_90_days">
                                        <label for="90_days"
                                               style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                               class="form-check-label">
                                            90 Days
                                        </label>
                                    </div>
                                </li>
                            @endif
                        </ul>

                    </div>
                @endif
            </div>
        </div>


        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Who Will Cover Fees?
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center flex-col align-items-center">
                    <div
                        class="col-12 d-flex gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                        <div class="w-100">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Who will pay financing fees in case of direct payment:
                            </label>
                            <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                                <li class="mx-md-3">
                                    <div class="form-check form-check-inline">
                                        <input style="cursor: pointer;" id="direct_payment_fee_by_customer"
                                               class="form-check-input" type="radio" value="customer" {{
                                            $direct_payment_fee_by=='customer' ? 'checked' : '' }}
                                               name="direct_payment_fee_by" wire:model="direct_payment_fee_by">
                                        <label for="direct_payment_fee_by_customer"
                                               style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                            Buyer Covers Fees
                                        </label>
                                    </div>
                                </li>
                                <li class="mx-md-3">
                                    <div class="form-check form-check-inline">
                                        <input style="cursor: pointer;" id="direct_payment_fee_by_merchant"
                                               class="form-check-input" type="radio" value="merchant" {{
                                            $direct_payment_fee_by=='merchant' ? 'checked' : '' }}
                                               name="direct_payment_fee_by" wire:model="direct_payment_fee_by">
                                        <label for="direct_payment_fee_by_merchant"
                                               style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                            I Cover Fees
                                        </label>
                                    </div>
                                </li>
                            </ul>
                        </div>
                        @if (($is_check_30_days || $is_check_60_days || $is_check_90_days) && ($payment_offer =='net-terms' || $payment_offer == 'both'))
                            <div class="w-100">
                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                    Please select financing fees you want to pay:
                                </label>
                                <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                                    @if ($is_check_30_days || $is_check_60_days || $is_check_90_days)

                                        <li class="mx-md-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" id="30_days_d" class="form-check-input"
                                                       type="radio" value="30" name="is_merchant_days"
                                                       wire:model="is_merchant_fee_days">
                                                <label for="30_days_d"
                                                       style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                       class="form-check-label">
                                                    30 Days
                                                </label>
                                            </div>
                                        </li>

                                    @endif

                                    @if ($is_check_60_days || $is_check_90_days)

                                        <li class="mx-md-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" id="60_days_d" class="form-check-input"
                                                       type="radio" value="60" name="is_merchant_days"
                                                       wire:model="is_merchant_fee_days">
                                                <label for="60_days_d"
                                                       style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                       class="form-check-label">
                                                    60 Days
                                                </label>
                                            </div>
                                        </li>

                                    @endif

                                    @if ($is_check_90_days)

                                        <li class="mx-md-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" id="90_days_d" class="form-check-input"
                                                       type="radio" value="90" name="is_merchant_days"
                                                       wire:model="is_merchant_fee_days">
                                                <label for="90_days_d"
                                                       style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                       class="form-check-label">
                                                    90 Days
                                                </label>
                                            </div>
                                        </li>

                                    @endif

                                    @if ($user->is_none_allowed)
                                        <li class="mx-md-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" class="form-check-input" type="radio"
                                                       value="0"
                                                       name="is_merchant_days" wire:model="is_merchant_fee_days">
                                                <label
                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                    class="form-check-label">
                                                    None
                                                </label>
                                            </div>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>


        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Line Items
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12 d-flex gap-2 gap-md-3 justify-content-center align-items-center flex-col">
                        @if($odoo_q_line_items)
                            <div class="w-100 d-flex justify-content-center align-items-center flex-col gap-2 gap-md-3">
                                @foreach($odoo_q_line_items as $key => $row)
                                @php
                                $item_account_name = $odooInvoiceInfo['invoice_line_details'][$key]['account_info']['category_account'][1] ??
                                $odooInvoiceInfo['default_journal'][0]['default_account_id'][1];
                                @endphp
                                <div class="col-12">
                               <div class="card border">
                                   <div
                                       class="card-header p-2 p-md-3 d-flex justify-content-md-between gap-3 gap-md-0 justify-content-center align-items-center flex-row">
                                       <div class="col-md-6 col-auto text-md-start text-center"
                                            style="font-size: 20px; font-weight: 600; color:#101828">
                                           Product # {{ $key + 1 }}</div>
                                        </div>

                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group" wire:ignore>
                                                            <label
                                                                style="font-size: 14px; font-weight: 600; color:#344054">
                                                                Product
                                                            </label>
                                                            <input type="text" class="disabled-input-group form-control" readonly value={{$row['name']}}>
                                                    </div>
                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054"
                                                            for="annual_revenue">
                                                            Price per Item
                                                        </label>
                                                        <div class="input-group">
                                                    <span class="disabled-input-group input-group-text">
                                                        $
                                                    </span>
                                                            <input type="text"
                                                                   class="disabled-input-group form-control br-left-0" value={{$row['price_unit']}}
                                                                   readonly>
                                                        </div>
                                                    </div>

                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Quantity
                                                        </label>
                                                        <input type="text"
                                                        inputmode="numeric"
                                                               class="disabled-input-group form-control"
                                                               readonly value={{$row['quantity']}}>
                                                    </div>

                                                </div>

                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Account
                                                        </label>
                                                        <input type="text"
                                                               class="disabled-input-group form-control"
                                                               readonly value="{{$item_account_name}}">
                                                    </div>

                                                </div>

                                            </div>
                                            <div class="row">
                                                <div class="col-lg-3 mb-3">
                                                    @if(!empty($row['tax_details']))
                                                    <div class="form-group">
                                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Tax
                                                        </label>
                                                        <input type="text" class="disabled-input-group form-control" readonly value="{{$row['tax_details'][0]['name']}}">
                                                    </div>
                                                    @else
                                                    <div class="form-group">
                                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Tax
                                                        </label>
                                                        <input type="text" class="disabled-input-group form-control" readonly value="No Tax Included">
                                                    </div>
                                                    @endif
                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Price Subtotal
                                                        </label>
                                                        <input type="text" class="disabled-input-group form-control" readonly value="${{$row['price_subtotal']}}">
                                                </div>
                                            </div>

                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Total Price
                                                        </label>
                                                        <input type="text" class="disabled-input-group form-control" readonly value="${{$row['price_total']}}">
                                                </div>
                                            </div>
                                        </div>

                                        </div>
                                    </div>

                                </div>
                                @endforeach
                            </div>
                            @endif
            </div>
        </div>
            </div>
        </div>

        @if($payment_offer == 'net-terms'  || $payment_offer == 'both')
            <div class="w-100 co-main-wrapper">
                <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                    Terms & Conditions
                </div>
                <div class="w-100 co-main-content-wrapper">
                    <div class="col-12 d-flex justify-content-center align-items-center">
                        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    1. By offering terms in your invoice to buyer, you are agreeing that this
                                    invoice will
                                    be automatically applied for factoring and purchased by Oatfi through Harvv.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    2. Invoice terms, amount, and due-date is subject to change for buyer as per
                                    selected
                                    term by the buyer.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    3. You are agreeing to the general <a class="text-decoration-underline terms-add"
                                                                          href="https://dashboard.oatfi.com/receivables-purchase-general-terms"
                                                                          style="margin-left:2px; margin-right:2px;"
                                                                          target="_blank">Terms
                                        &
                                        Conditions</a> by Oatfi.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    4. Your settled amount, as a result of buyer opting for any term for payment
                                    of
                                    invoice,
                                    will vary depending on your financing fee configuration & buyer's selected
                                    term
                                    and any
                                    additional fees charged by Harvv as agreed in your contract.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    5. All the payments will be handled through Harvv <span
                                        style="font-style: italic;margin-left:2px; margin-right:2px;">(or their
                                    payment partner)</span> and you are agreeing to the general <a
                                        class="text-decoration-underline terms-add"
                                        style="margin-left:2px; margin-right:2px;"
                                        href="https://harvv.com/terms-and-conditions" target="_blank">Terms
                                        &
                                        Conditions</a> and <a class="text-decoration-underline terms-add"
                                                              style="margin-left:2px; margin-right:2px;" target="_blank"
                                                              href="https://harvv.com/payment-processing-agreement">Payment
                                        Processing Terms</a> by Harvv.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    6. If a line item is a deposit, it is considered "Shipped," and the Buyer is
                                    responsible for
                                    repayment. If the Seller materially breaches their contract or PO delivery
                                    date by
                                    at least 30
                                    days, the Seller must pay QisstPay/Harvv, and we will reimburse the Buyer.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    7. For unshipped items (excluding deposit line items), late payment fees are
                                    the
                                    Buyer's
                                    responsibility. However, the Seller is liable for the initial repayment
                                    amount until
                                    the item is
                                    shipped. If the contract is materially breached or more than 30 days late,
                                    the
                                    Seller must repay
                                    Harvv/QisstPay, which may be done via autodraft or deduction from payouts.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    8. A rollover of terms can only be approved at the sole discretion of
                                    QisstPay/Harvv
                                    and must be
                                    requested on or before the due date.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif


            <div
            class="w-100 d-flex justify-content-center gap-3 justify-content-md-end align-items-center flex-md-row flex-col">
            <a class="col-12 text-center col-md-auto invoice-reject-button" href="{{ route('invoices.index') }}">
                Back
            </a>
            <button wire:loading.remove wire:target="handleUpdateInvoice" wire:click="handleUpdateInvoice" class="col-12 col-md-auto invoice-accept-button" type="button">
                Update Invoice Now
            </button>
            <div wire:loading wire:target="handleUpdateInvoice" class="col-12 col-md-auto invoice-accept-button">
                Loading...
            </div>
        </div>
        @endif
        @if($showContent && $IsquotationFlow)
        {{-- Choose Customer --}}
        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Chosen Customer
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12">
                        <div class="w-100 form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Chosen Customer
                            </label>
                            <input type="text" class="disabled-input-group form-control" wire:model="odoo_q_customer" readonly>
                        </div>
                    </div>
                    <div class="w-100">
                        <livewire:merchant.invoices.add-invoice-components.c-additional-emails :chosen_customer="$chosen_customer" />
                    </div>
                </div>
            </div>
        </div>


        {{-- Choose Journal --}}

        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Chosen Journal
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="w-100">
                        <div class="form-group" wire:ignore>
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Chosen Journal
                            </label>
                            <input type="text" class="disabled-input-group form-control" wire:model="odoo_q_journal" readonly>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        {{-- Invoice Details --}}

        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Invoice Details
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12">
                        <div class="w-100 form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Description
                            </label>
                            <textarea class="form-control" placeholder="Enter your invoice description..."
                                      name="description" rows="4" wire:model="invoice_description"></textarea>
                            @error('invoice_description')
                            <span class="invalid-feedback mt-1">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div
                        class="col-12 d-flex gap-2 gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                        <div class="w-100">
                            <div class="w-100 form-group">
                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                    Due Date:
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><svg class="icon icon-xs text-gray-600"
                                                                        fill="currentColor" viewBox="0 0 20 20"
                                                                        xmlns="http://www.w3.org/2000/svg">
                                            <path fill-rule="evenodd"
                                                  d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                                                  clip-rule="evenodd"></path>
                                        </svg>
                                    </span>
                                    <input class="form-control br-left-0" type="date" placeholder="dd/mm/yyyy"
                                           required="" wire:model="due_date">
                                </div>
                            </div>
                        </div>
                        <div class="w-100">
                            <div class="form-group">
                                <label style="font-size: 14px; font-weight: 600; color:#344054" for="po_number">
                                    PO Number:
                                </label>
                                <input type="text" id="po_number" wire:model="po_number" class="form-control"
                                       placeholder="Enter PO Number">
                            </div>
                        </div>
                    </div>
                    <div
                        class="col-12 d-flex gap-2 gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                        <div class="w-100">
                            <div class="form-group">
                                <label style="font-size: 14px; font-weight: 600; color:#344054" for="lead_time">
                                    Lead Time:
                                </label>
                                <input type="text" inputmode="numeric" id="lead_time"
                                       wire:model.live.debounce.500ms="lead_time" class="form-control"
                                       placeholder="Enter Lead Time">
                            </div>
                        </div>
                        <div class="w-100">
                            <div class="form-group">
                                <label style="font-size: 14px; font-weight: 600; color:#344054" for="lead_time">
                                    Lead Time Format:
                                </label>
                                <select id="lead_time_unit" wire:model.live.debounce.500ms="lead_time_unit"
                                        class="form-select">
                                    <option value="days">Days</option>
                                    <option value="weeks">Weeks</option>
                                    <option value="months">Months</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Payment Terms --}}

        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Payment Terms
            </div>
            <div
                class="w-100 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col flex-md-row">
                <div class="w-100">
                    @include('livewire.merchant.invoices.add-invoice-components.payment-terms')
                </div>

                @if($payment_offer == 'net-terms' || $payment_offer == 'both')
                    <div class="w-100">
                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                            Please select terms you want customer to opt for in financing:
                        </label>
                        <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                            @if(($lead_time < 30 && $lead_time_unit=='days' ) || ($lead_time < 4 && $lead_time_unit=='weeks'
                                ))
                                <li class="mx-md-3">
                                    <div class="form-check">
                                        <input id="30_days" style="cursor: pointer" class="form-check-input"
                                               type="checkbox"
                                               value="" wire:model.live="is_check_30_days">
                                        <label for="30_days"
                                               style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                               class="form-check-label">
                                            30 Days
                                        </label>
                                    </div>
                                </li>

                            @endif

                            @if(($lead_time < 8 && $lead_time_unit=='weeks' ) || ($lead_time < 60 &&
                                $lead_time_unit=='days' ) || ($lead_time < 2 && $lead_time_unit=='months' ))
                                <li
                                    class="mx-md-3">
                                    <div class="form-check">
                                        <input id="60_days" style="cursor: pointer" class="form-check-input"
                                               type="checkbox"
                                               value="" wire:model.live="is_check_60_days">
                                        <label for="60_days"
                                               style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                               class="form-check-label">
                                            60 Days
                                        </label>
                                    </div>
                                </li>

                            @endif

                            @if(($lead_time < 12 && $lead_time_unit=='weeks' ) || ($lead_time < 90 &&
                                $lead_time_unit=='days' ) || ($lead_time < 3 && $lead_time_unit=='months' ))
                                <li
                                    class="mx-md-3">
                                    <div class="form-check">
                                        <input id="90_days" style="cursor: pointer" class="form-check-input"
                                               type="checkbox" value="" wire:model.live="is_check_90_days">
                                        <label for="90_days"
                                               style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                               class="form-check-label">
                                            90 Days
                                        </label>
                                    </div>
                                </li>
                            @endif
                        </ul>

                    </div>
                @endif
            </div>
        </div>

        {{-- Who Will Cover Fees? --}}

        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Who Will Cover Fees?
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center flex-col align-items-center">
                    <div
                        class="col-12 d-flex gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                        <div class="w-100">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Who will pay financing fees in case of direct payment:
                            </label>
                            <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                                <li class="mx-md-3">
                                    <div class="form-check form-check-inline">
                                        <input style="cursor: pointer;" id="direct_payment_fee_by_customer"
                                               class="form-check-input" type="radio" value="customer" {{
                                            $direct_payment_fee_by=='customer' ? 'checked' : '' }}
                                               name="direct_payment_fee_by" wire:model="direct_payment_fee_by">
                                        <label for="direct_payment_fee_by_customer"
                                               style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                            Buyer Covers Fees
                                        </label>
                                    </div>
                                </li>
                                <li class="mx-md-3">
                                    <div class="form-check form-check-inline">
                                        <input style="cursor: pointer;" id="direct_payment_fee_by_merchant"
                                               class="form-check-input" type="radio" value="merchant" {{
                                            $direct_payment_fee_by=='merchant' ? 'checked' : '' }}
                                               name="direct_payment_fee_by" wire:model="direct_payment_fee_by">
                                        <label for="direct_payment_fee_by_merchant"
                                               style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                            I Cover Fees
                                        </label>
                                    </div>
                                </li>
                            </ul>
                        </div>
                        @if (($is_check_30_days || $is_check_60_days || $is_check_90_days) && ($payment_offer =='net-terms' || $payment_offer == 'both'))
                            <div class="w-100">
                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                    Please select financing fees you want to pay:
                                </label>
                                <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                                    @if ($is_check_30_days || $is_check_60_days || $is_check_90_days)

                                        <li class="mx-md-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" id="30_days_d" class="form-check-input"
                                                       type="radio" value="30" name="is_merchant_days"
                                                       wire:model="is_merchant_fee_days">
                                                <label for="30_days_d"
                                                       style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                       class="form-check-label">
                                                    30 Days
                                                </label>
                                            </div>
                                        </li>

                                    @endif

                                    @if ($is_check_60_days || $is_check_90_days)

                                        <li class="mx-md-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" id="60_days_d" class="form-check-input"
                                                       type="radio" value="60" name="is_merchant_days"
                                                       wire:model="is_merchant_fee_days">
                                                <label for="60_days_d"
                                                       style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                       class="form-check-label">
                                                    60 Days
                                                </label>
                                            </div>
                                        </li>

                                    @endif

                                    @if ($is_check_90_days)

                                        <li class="mx-md-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" id="90_days_d" class="form-check-input"
                                                       type="radio" value="90" name="is_merchant_days"
                                                       wire:model="is_merchant_fee_days">
                                                <label for="90_days_d"
                                                       style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                       class="form-check-label">
                                                    90 Days
                                                </label>
                                            </div>
                                        </li>

                                    @endif

                                    @if ($user->is_none_allowed)
                                        <li class="mx-md-3">
                                            <div class="form-check">
                                                <input style="cursor: pointer;" class="form-check-input" type="radio"
                                                       value="0"
                                                       name="is_merchant_days" wire:model="is_merchant_fee_days">
                                                <label
                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                    class="form-check-label">
                                                    None
                                                </label>
                                            </div>
                                        </li>
                                    @endif
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Add Line Items --}}
        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Line Items
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12 d-flex gap-2 gap-md-3 justify-content-center align-items-center flex-col">
                        @if($odoo_q_line_items)
                            <div class="w-100 d-flex justify-content-center align-items-center flex-col gap-2 gap-md-3">
                                @foreach($odoo_q_line_items as $key => $row)
                                @php
                                $item_account_name = $odoo_quotation['order_line_details'][$key]['account_info']['category_account'][1] ??
                                $odoo_quotation['default_journal'][0]['default_account_id'][1];
                                @endphp
                                <div class="col-12 d-flex justify-content-center align-items-center flex-col gap-3">
                               <div class="card border">
                                   <div
                                       class="card-header p-2 p-md-3 d-flex justify-content-md-between gap-3 gap-md-0 justify-content-center align-items-center flex-row">
                                       <div class="col-md-6 col-auto text-md-start text-center"
                                            style="font-size: 20px; font-weight: 600; color:#101828">
                                           Product # {{ $key + 1 }}</div>
                                        </div>

                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group" wire:ignore>
                                                        <div>
                                                            <label
                                                                style="font-size: 14px; font-weight: 600; color:#344054">
                                                                Product
                                                            </label>
                                                            <input type="text" class="disabled-input-group form-control" readonly value={{$row['name']}}>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054"
                                                            for="annual_revenue">
                                                            Price per Item
                                                        </label>
                                                        <div class="input-group">
                                                            <span class="disabled-input-group input-group-text">
                                                                $
                                                            </span>
                                                            <input type="text"
                                                                   class="disabled-input-group form-control br-left-0" value={{$row['price_unit']}}
                                                                   readonly>
                                                        </div>
                                                    </div>

                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Quantity
                                                        </label>
                                                        <input type="text"
                                                        inputmode="numeric"
                                                               class="disabled-input-group form-control"
                                                               readonly value={{$row['product_uom_qty']}}>
                                                    </div>

                                                </div>

                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Account
                                                        </label>
                                                        <input type="text"
                                                               class="disabled-input-group form-control"
                                                               readonly value="{{$item_account_name}}">
                                                    </div>

                                                </div>

                                            </div>
                                            <div class="row">
                                                <div class="col-lg-3 mb-3">
                                                    @if(!empty($row['tax_details']))
                                                    <div class="form-group">
                                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Tax
                                                        </label>
                                                        <input type="text" class="disabled-input-group form-control" readonly value="{{$row['tax_details'][0]['name']}}">
                                                    </div>
                                                    @else
                                                    <div class="form-group">
                                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Tax
                                                        </label>
                                                        <input type="text" class="disabled-input-group form-control" readonly value="No Tax Included">
                                                    </div>
                                                    @endif
                                                </div>
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Price Subtotal
                                                        </label>
                                                        <input type="text" class="disabled-input-group form-control" readonly value="${{$row['price_subtotal']}}">
                                                </div>
                                            </div>

                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Total Price
                                                        </label>
                                                        <input type="text" class="disabled-input-group form-control" readonly value="${{$row['price_total']}}">
                                                </div>
                                            </div>
                                            </div>

                                        </div>
                                    </div>

                                </div>
                                @endforeach
                    </div>
                    @endif
            </div>
        </div>
            </div>
        </div>

        {{-- Terms & Conditions --}}
        @if($payment_offer == 'net-terms'  || $payment_offer == 'both')
            <div class="w-100 co-main-wrapper">
                <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                    Terms & Conditions
                </div>
                <div class="w-100 co-main-content-wrapper">
                    <div class="col-12 d-flex justify-content-center align-items-center">
                        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    1. By offering terms in your invoice to buyer, you are agreeing that this
                                    invoice will
                                    be automatically applied for factoring and purchased by Oatfi through Harvv.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    2. Invoice terms, amount, and due-date is subject to change for buyer as per
                                    selected
                                    term by the buyer.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    3. You are agreeing to the general <a class="text-decoration-underline terms-add"
                                                                          href="https://dashboard.oatfi.com/receivables-purchase-general-terms"
                                                                          style="margin-left:2px; margin-right:2px;"
                                                                          target="_blank">Terms
                                        &
                                        Conditions</a> by Oatfi.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    4. Your settled amount, as a result of buyer opting for any term for payment
                                    of
                                    invoice,
                                    will vary depending on your financing fee configuration & buyer's selected
                                    term
                                    and any
                                    additional fees charged by Harvv as agreed in your contract.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    5. All the payments will be handled through Harvv <span
                                        style="font-style: italic;margin-left:2px; margin-right:2px;">(or their
                                    payment partner)</span> and you are agreeing to the general <a
                                        class="text-decoration-underline terms-add"
                                        style="margin-left:2px; margin-right:2px;"
                                        href="https://harvv.com/terms-and-conditions" target="_blank">Terms
                                        &
                                        Conditions</a> and <a class="text-decoration-underline terms-add"
                                                              style="margin-left:2px; margin-right:2px;" target="_blank"
                                                              href="https://harvv.com/payment-processing-agreement">Payment
                                        Processing Terms</a> by Harvv.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    6. If a line item is a deposit, it is considered "Shipped," and the Buyer is
                                    responsible for
                                    repayment. If the Seller materially breaches their contract or PO delivery
                                    date by
                                    at least 30
                                    days, the Seller must pay QisstPay/Harvv, and we will reimburse the Buyer.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    7. For unshipped items (excluding deposit line items), late payment fees are
                                    the
                                    Buyer's
                                    responsibility. However, the Seller is liable for the initial repayment
                                    amount until
                                    the item is
                                    shipped. If the contract is materially breached or more than 30 days late,
                                    the
                                    Seller must repay
                                    Harvv/QisstPay, which may be done via autodraft or deduction from payouts.
                                </p>
                                <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                    8. A rollover of terms can only be approved at the sole discretion of
                                    QisstPay/Harvv
                                    and must be
                                    requested on or before the due date.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        {{-- Submit & Back Button --}}
        <div
            class="w-100 d-flex justify-content-center gap-3 justify-content-md-end align-items-center flex-md-row flex-col">
            <a class="col-12 text-center col-md-auto invoice-reject-button" href="{{ route('invoices.index') }}">
                Back
            </a>
            <button wire:loading.remove wire:target="handleSaleOrder" wire:click="handleSaleOrder" class="col-12 col-md-auto invoice-accept-button" type="button">
                Create Invoice Now
            </button>
            <div wire:loading wire:target="handleSaleOrder" class="col-12 col-md-auto invoice-accept-button">
                Loading...
            </div>
        </div>
    @elseif($IsNewInvoiceFlow)
    <div class="w-100 co-main-wrapper">
        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
            Choose Customer
        </div>
        <div class="w-100 co-main-content-wrapper">
            <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                <div class="col-12">
                    <div class="w-100 form-group" wire:ignore>
                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                            Select Customer
                        </label>
                        <select style="cursor: pointer" name="customer"
                                class="form-select customer_select">
                            <option value="">Select Customer</option>
                        </select>
                    </div>
                </div>
                <div class="w-100">
                    <livewire:merchant.invoices.add-invoice-components.c-additional-emails :chosen_customer="$chosen_customer" />
                </div>
            </div>
        </div>
    </div>
    <div class="w-100 co-main-wrapper">
        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
            Choose Journal
        </div>
        <div class="w-100 co-main-content-wrapper">
            <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                <div class="w-100">
                    <div class="form-group" wire:ignore>
                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                            Select Journal
                        </label>
                        <select style="cursor: pointer" name="account"
                                class="form-select journal-select" required>
                            <option value="">Select Journal</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="w-100 co-main-wrapper">
        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
            Invoice Details
        </div>
        <div class="w-100 co-main-content-wrapper">
            <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                <div class="col-12">
                    <div class="w-100 form-group">
                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                            Description
                        </label>
                        <textarea class="form-control" placeholder="Enter your invoice description..."
                                  name="description" rows="4" wire:model="invoice_description"></textarea>
                        @error('invoice_description')
                        <span class="invalid-feedback mt-1">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
                <div
                    class="col-12 d-flex gap-2 gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                    <div class="w-100">
                        <div class="w-100 form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Due Date:
                            </label>
                            <div class="input-group">
                                <span class="input-group-text"><svg class="icon icon-xs text-gray-600"
                                                                    fill="currentColor" viewBox="0 0 20 20"
                                                                    xmlns="http://www.w3.org/2000/svg">
                                        <path fill-rule="evenodd"
                                              d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                                              clip-rule="evenodd"></path>
                                    </svg>
                                </span>
                                @if($isConfirmedQuotation)
                                <input class="form-control br-left-0" type="date" placeholder="dd/mm/yyyy"
                                       required="" wire:model="due_date">
                                @else
                                <input class="form-control br-left-0" type="date" placeholder="dd/mm/yyyy"
                                       required="" wire:model="due_date">
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="w-100">
                        <div class="form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054" for="po_number">
                                PO Number:
                            </label>
                            <input type="text" id="po_number" wire:model="po_number" class="form-control"
                                   placeholder="Enter PO Number">
                        </div>
                    </div>
                </div>
                <div
                    class="col-12 d-flex gap-2 gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                    <div class="w-100">
                        <div class="form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054" for="lead_time">
                                Lead Time:
                            </label>
                            <input type="text" inputmode="numeric" id="lead_time"
                                   wire:model.live.debounce.500ms="lead_time" class="form-control"
                                   placeholder="Enter Lead Time">
                        </div>
                    </div>
                    <div class="w-100">
                        <div class="form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054" for="lead_time">
                                Lead Time Format:
                            </label>
                            <select id="lead_time_unit" wire:model.live.debounce.500ms="lead_time_unit"
                                    class="form-select">
                                <option value="days">Days</option>
                                <option value="weeks">Weeks</option>
                                <option value="months">Months</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Payment Terms --}}

    <div class="w-100 co-main-wrapper">
        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
            Payment Terms
        </div>
        <div
            class="w-100 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col flex-md-row">
            <div class="w-100">
                @include('livewire.merchant.invoices.add-invoice-components.payment-terms')
            </div>

            @if($payment_offer == 'net-terms' || $payment_offer == 'both')
                <div class="w-100">
                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                        Please select terms you want customer to opt for in financing:
                    </label>
                    <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                        @if(($lead_time < 30 && $lead_time_unit=='days' ) || ($lead_time < 4 && $lead_time_unit=='weeks'
                            ))
                            <li class="mx-md-3">
                                <div class="form-check">
                                    <input id="30_days" style="cursor: pointer" class="form-check-input"
                                           type="checkbox"
                                           value="" wire:model.live="is_check_30_days">
                                    <label for="30_days"
                                           style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                           class="form-check-label">
                                        30 Days
                                    </label>
                                </div>
                            </li>

                        @endif

                        @if(($lead_time < 8 && $lead_time_unit=='weeks' ) || ($lead_time < 60 &&
                            $lead_time_unit=='days' ) || ($lead_time < 2 && $lead_time_unit=='months' ))
                            <li
                                class="mx-md-3">
                                <div class="form-check">
                                    <input id="60_days" style="cursor: pointer" class="form-check-input"
                                           type="checkbox"
                                           value="" wire:model.live="is_check_60_days">
                                    <label for="60_days"
                                           style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                           class="form-check-label">
                                        60 Days
                                    </label>
                                </div>
                            </li>

                        @endif

                        @if(($lead_time < 12 && $lead_time_unit=='weeks' ) || ($lead_time < 90 &&
                            $lead_time_unit=='days' ) || ($lead_time < 3 && $lead_time_unit=='months' ))
                            <li
                                class="mx-md-3">
                                <div class="form-check">
                                    <input id="90_days" style="cursor: pointer" class="form-check-input"
                                           type="checkbox" value="" wire:model.live="is_check_90_days">
                                    <label for="90_days"
                                           style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                           class="form-check-label">
                                        90 Days
                                    </label>
                                </div>
                            </li>
                        @endif
                    </ul>

                </div>
            @endif
        </div>
    </div>

    {{-- Who Will Cover Fees? --}}

    <div class="w-100 co-main-wrapper">
        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
            Who Will Cover Fees?
        </div>
        <div class="w-100 co-main-content-wrapper">
            <div class="col-12 d-flex justify-content-center flex-col align-items-center">
                <div
                    class="col-12 d-flex gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                    <div class="w-100">
                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                            Who will pay financing fees in case of direct payment:
                        </label>
                        <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                            <li class="mx-md-3">
                                <div class="form-check form-check-inline">
                                    <input style="cursor: pointer;" id="direct_payment_fee_by_customer"
                                           class="form-check-input" type="radio" value="customer" {{
                                        $direct_payment_fee_by=='customer' ? 'checked' : '' }}
                                           name="direct_payment_fee_by" wire:model="direct_payment_fee_by">
                                    <label for="direct_payment_fee_by_customer"
                                           style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                        Buyer Covers Fees
                                    </label>
                                </div>
                            </li>
                            <li class="mx-md-3">
                                <div class="form-check form-check-inline">
                                    <input style="cursor: pointer;" id="direct_payment_fee_by_merchant"
                                           class="form-check-input" type="radio" value="merchant" {{
                                        $direct_payment_fee_by=='merchant' ? 'checked' : '' }}
                                           name="direct_payment_fee_by" wire:model="direct_payment_fee_by">
                                    <label for="direct_payment_fee_by_merchant"
                                           style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                        I Cover Fees
                                    </label>
                                </div>
                            </li>
                        </ul>
                    </div>
                    @if (($is_check_30_days || $is_check_60_days || $is_check_90_days) && ($payment_offer =='net-terms' || $payment_offer == 'both'))
                        <div class="w-100">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Please select financing fees you want to pay:
                            </label>
                            <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                                @if ($is_check_30_days || $is_check_60_days || $is_check_90_days)

                                    <li class="mx-md-3">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="30_days_d" class="form-check-input"
                                                   type="radio" value="30" name="is_merchant_days"
                                                   wire:model="is_merchant_fee_days">
                                            <label for="30_days_d"
                                                   style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                   class="form-check-label">
                                                30 Days
                                            </label>
                                        </div>
                                    </li>

                                @endif

                                @if ($is_check_60_days || $is_check_90_days)

                                    <li class="mx-md-3">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="60_days_d" class="form-check-input"
                                                   type="radio" value="60" name="is_merchant_days"
                                                   wire:model="is_merchant_fee_days">
                                            <label for="60_days_d"
                                                   style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                   class="form-check-label">
                                                60 Days
                                            </label>
                                        </div>
                                    </li>

                                @endif

                                @if ($is_check_90_days)

                                    <li class="mx-md-3">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" id="90_days_d" class="form-check-input"
                                                   type="radio" value="90" name="is_merchant_days"
                                                   wire:model="is_merchant_fee_days">
                                            <label for="90_days_d"
                                                   style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                   class="form-check-label">
                                                90 Days
                                            </label>
                                        </div>
                                    </li>

                                @endif

                                @if ($user->is_none_allowed)
                                    <li class="mx-md-3">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" class="form-check-input" type="radio"
                                                   value="0"
                                                   name="is_merchant_days" wire:model="is_merchant_fee_days">
                                            <label
                                                style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                class="form-check-label">
                                                None
                                            </label>
                                        </div>
                                    </li>
                                @endif
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="w-100 co-main-wrapper">
        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
            Add Line Items
        </div>
        <div class="w-100 co-main-content-wrapper">
            <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                <div class="col-12 d-flex gap-2 gap-md-3 justify-content-center align-items-center flex-col">
                    @if($line_items)
                        <div class="w-100 d-flex justify-content-center align-items-center flex-col gap-2 gap-md-3">
                            @foreach ($line_items as $key => $row)
                                <div class="col-12"
                                     x-data="{ showTax: @entangle('line_items.' . $key . '.include_tax') }">
                                    <div class="card border">
                                        <div
                                            class="card-header p-2 p-md-3 d-flex justify-content-md-between gap-3 gap-md-0 justify-content-center align-items-center flex-row">
                                            <div class="col-md-6 col-auto text-md-start text-center"
                                                 style="font-size: 20px; font-weight: 600; color:#101828">
                                                Product # {{ $key + 1 }}</div>
                                            <div
                                                class="col-md-6 col-auto d-flex justify-content-md-end justify-content-center align-items-center">
                                                <svg style="cursor: pointer" wire:click="removeRow({{ $key }})"
                                                     xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                                     viewBox="0 0 20 20" fill="none">
                                                    <path
                                                        d="M7.5 2.5H12.5M2.5 5H17.5M15.8333 5L15.2489 13.7661C15.1612 15.0813 15.1174 15.7389 14.8333 16.2375C14.5833 16.6765 14.206 17.0294 13.7514 17.2497C13.235 17.5 12.5759 17.5 11.2578 17.5H8.74221C7.42409 17.5 6.76503 17.5 6.24861 17.2497C5.79396 17.0294 5.41674 16.6765 5.16665 16.2375C4.88259 15.7389 4.83875 15.0813 4.75107 13.7661L4.16667 5M8.33333 8.75V12.9167M11.6667 8.75V12.9167"
                                                        stroke="#FF007A" stroke-width="1.66667"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"/>
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group" wire:ignore>
                                                        <div>
                                                            <label
                                                                style="font-size: 14px; font-weight: 600; color:#344054">
                                                                Product
                                                            </label>
                                                            <select class="form-select product_select"
                                                                    data-key="{{ $key }}">
                                                                <option value="">Select Product</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054"
                                                            for="annual_revenue">
                                                            Price per Item
                                                        </label>
                                                        <div class="input-group">
                                                    <span class="disabled-input-group input-group-text">
                                                        $
                                                    </span>
                                                            <input type="text" inputmode="numeric"
                                                                   class="disabled-input-group form-control br-left-0"
                                                                   placeholder="Price per Item"
                                                                   wire:model="line_items.{{ $key }}.price"
                                                                   @if($createOdooInvoiceFlag) readonly @endif>
                                                        </div>
                                                    </div>
                                                    @if (!$createOdooInvoiceFlag)
                                                        @error('line_items.' . $key . '.price')
                                                        <span
                                                            class="invalid-feedback mt-1">This field required</span>
                                                        @enderror
                                                    @endif
                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Quantity
                                                        </label>
                                                        <input wire:model="line_items.{{ $key }}.qty"
                                                               class="form-control"
                                                               min="1" type="text" inputmode="numeric"
                                                               placeholder="0"
                                                               pattern="[0-9]+">
                                                    </div>
                                                    @error('line_items.' . $key . '.qty')
                                                    <span class="invalid-feedback mt-1">This field required</span>
                                                    @enderror
                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Description
                                                        </label>
                                                        <input wire:model="line_items.{{ $key }}.description"
                                                               class="disabled-input-group form-control" type="text"
                                                               placeholder="Enter product description..." readonly>
                                                    </div>
                                                    @error('line_items.' . $key . '.description')
                                                    <span class="invalid-feedback mt-1">This field required</span>
                                                    @enderror
                                                </div>

                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group" wire:ignore>
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Account
                                                        </label>
                                                        <select wire:model="line_items.{{ $key }}.account_id"
                                                                class="form-select account-select"
                                                                data-key="{{ $key }}">
                                                            <option value="">Select Account</option>
                                                        </select>
                                                    </div>
                                                    @error('line_items.' . $key . '.tax_id')
                                                    <span class="invalid-feedback mt-1">This field required</span>
                                                    @enderror
                                                </div>
                                                <div class="col-lg-3  mb-3" x-show="showTax">
                                                    <div class="form-group" wire:ignore>
                                                        <label
                                                            style="font-size: 14px; font-weight: 600; color:#344054; display: block">
                                                            Tax
                                                        </label>
                                                        <select
                                                            class="form-select tax-select" data-key="{{ $key }}">
                                                            <option value="">Select Tax</option>
                                                        </select>
                                                    </div>
                                                    @error('line_items.' . $key . '.tax_id')
                                                    <span class="invalid-feedback mt-1">This field required</span>
                                                    @enderror
                                                </div>
                                            </div>
                                            <div class="col-12">
                                                <div class="w-100 text-start">
                                                    <div class="form-check">
                                                        <input id="tax_{{ $key }}" style="cursor: pointer"
                                                               wire:model="line_items.{{ $key }}.include_tax"
                                                               class="form-check-input" type="checkbox" value="">
                                                        <label for="tax_{{ $key }}"
                                                               style="color:#344054; font-size: 14px; font-weight: 500;cursor: pointer;"
                                                               class="form-check-label">
                                                            Include Tax
                                                        </label>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div class="w-100">
                        <button type="button"
                                class="invoice-accept-button d-flex justify-content-center align-items-center col-12 col-md-auto"
                                wire:click="addRow">
                            <svg width="24px" height="24px" viewBox="0 0 24 24" fill="none"
                                 xmlns="http://www.w3.org/2000/svg">
                                <path d="M6 12H18M12 6V18" stroke="#FFF" stroke-width="2" stroke-linecap="round"
                                      stroke-linejoin="round"/>
                            </svg>
                            <div>
                                Add Line Item
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>


    {{-- Terms & Conditions --}}
    @if($payment_offer == 'net-terms'  || $payment_offer == 'both')
    <div class="w-100 co-main-wrapper">
        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
            Terms & Conditions
        </div>
        <div class="w-100 co-main-content-wrapper">
            <div class="col-12 d-flex justify-content-center align-items-center">
                <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                    <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            1. By offering terms in your invoice to buyer, you are agreeing that this
                            invoice will
                            be automatically applied for factoring and purchased by Oatfi through Harvv.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            2. Invoice terms, amount, and due-date is subject to change for buyer as per
                            selected
                            term by the buyer.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            3. You are agreeing to the general <a class="text-decoration-underline terms-add"
                                                                  href="https://dashboard.oatfi.com/receivables-purchase-general-terms"
                                                                  style="margin-left:2px; margin-right:2px;"
                                                                  target="_blank">Terms
                                &
                                Conditions</a> by Oatfi.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            4. Your settled amount, as a result of buyer opting for any term for payment
                            of
                            invoice,
                            will vary depending on your financing fee configuration & buyer's selected
                            term
                            and any
                            additional fees charged by Harvv as agreed in your contract.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            5. All the payments will be handled through Harvv <span
                                style="font-style: italic;margin-left:2px; margin-right:2px;">(or their
                            payment partner)</span> and you are agreeing to the general <a
                                class="text-decoration-underline terms-add"
                                style="margin-left:2px; margin-right:2px;"
                                href="https://harvv.com/terms-and-conditions" target="_blank">Terms
                                &
                                Conditions</a> and <a class="text-decoration-underline terms-add"
                                                      style="margin-left:2px; margin-right:2px;" target="_blank"
                                                      href="https://harvv.com/payment-processing-agreement">Payment
                                Processing Terms</a> by Harvv.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            6. If a line item is a deposit, it is considered "Shipped," and the Buyer is
                            responsible for
                            repayment. If the Seller materially breaches their contract or PO delivery
                            date by
                            at least 30
                            days, the Seller must pay QisstPay/Harvv, and we will reimburse the Buyer.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            7. For unshipped items (excluding deposit line items), late payment fees are
                            the
                            Buyer's
                            responsibility. However, the Seller is liable for the initial repayment
                            amount until
                            the item is
                            shipped. If the contract is materially breached or more than 30 days late,
                            the
                            Seller must repay
                            Harvv/QisstPay, which may be done via autodraft or deduction from payouts.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            8. A rollover of terms can only be approved at the sole discretion of
                            QisstPay/Harvv
                            and must be
                            requested on or before the due date.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

{{-- Submit & Back Button --}}
<div
            class="w-100 d-flex justify-content-center gap-3 justify-content-md-end align-items-center flex-md-row flex-col">
            <a class="col-12 text-center col-md-auto invoice-reject-button" href="{{ route('invoices.index') }}">
                Back
            </a>
            <button wire:loading.remove wire:target="newCustomer,save" class="col-12 col-md-auto invoice-accept-button" type="submit">
                Preview & Send Invoice
            </button>
            <div wire:loading wire:target="newCustomer,save" class="col-12 col-md-auto invoice-accept-button">
                Loading...
            </div>
        </div>
    @endif
    </form>
    @include('livewire.merchant.invoices.add-invoice-components.preview-modal')
</div>


@push('css')
    <style>
        .small {
            font-size: 10px !important;
        }
    </style>
@endpush
@script
<script>
    window.addEventListener('reinitialize-js', event => {
        initializeScript();
    });

    function initializeScript(){
        setTimeout(() => {

        $('.customer_select').select2({
            ajax: {
                url: '/api/company/odoo/customer',
                delay: 500,
                data: function (params) {
                    return {
                        search: params.term,
                        company_id: '{{ $company->id }}'
                    };
                },
                processResults: function (data) {
                    return {
                        results: data.data.map(item => ({
                            id: item.id,
                            text: `${item.id} - ${item.name} (${item.email})`
                        }))
                    };
                },
                cache: true
            },
            width: '100%',
            placeholder: 'Select Customer',
        });

        $('.customer_select').on('change', function () {
            $wire.set('chosen_customer', $(this).val());
            $wire.dispatch('customerChanged', { value: $(this).val(),type: 'odoo' });
        });

    }, 1000);

    setTimeout(() => {
            $('.product_select').select2({
                ajax: {
                    url: '{{ route('api.get.company.odoo.products') }}',
                    dataType: 'json',
                    delay: 500,
                    data: function (params) {
                        return {
                            search: params.term,
                            company_id: '{{ $company->id }}'
                        };
                    },
                    processResults: function (data) {
                        var results = $.map(data.data, function (item) {
                            return {
                                id: item.id,
                                text: item.name
                            };
                        });
                        return {
                            results: results
                        };
                    },
                    cache: true
                },
            });
            $('.product_select').on('change', function () {
                $wire.updatePrice($(this).data('key'), $(this).val());
                $wire.set('line_items.' + $(this).data('key') + '.product_id', $(this).val());
                // $wire.set('chosen_customer', $(this).val());
            });

            $('.account-select').select2({
                ajax: {
                    url: '{{ route('api.get.company.odoo.accounts') }}',
                    dataType: 'json',
                    delay: 500,
                    data: function (params) {
                        return {
                            search: params.term,
                            company_id: '{{ $company->id }}'
                        };
                    },
                    processResults: function (data) {
                        var results = $.map(data.data, function (item) {
                            return {
                                id: item.id,
                                text: item.display_name
                            };
                        });
                        return {
                            results: results
                        };
                    },
                    cache: true
                },
            });

            $('.account-select').on('change', function () {
                $wire.set('line_items.' + $(this).data('key') + '.account_id', $(this).val());
            });

            $('.tax-select').select2({
                width: '100%',
                ajax: {
                    url: '{{ route('api.get.company.odoo.taxes') }}',
                    dataType: 'json',
                    delay: 500,
                    data: function (params) {
                        return {
                            search: params.term,
                            company_id: '{{ $company->id }}'
                        };
                    },
                    processResults: function (data) {
                        var results = $.map(data.data, function (item) {
                            return {
                                id: item.id,
                                text: item.name
                            };
                        });
                        return {
                            results: results
                        };
                    },
                    cache: true
                },
            });

            $('.tax-select').on('change', function () {
                $wire.set('line_items.' + $(this).data('key') + '.tax_id', $(this).val());
            });

            $('.journal-select').select2({
            ajax: {
                url: '{{ route('api.get.company.odoo.journal') }}', // The Livewire route for dynamic search
                dataType: 'json',
                delay: 500,
                data: function (params) {
                    return {
                        search: params.term,
                        company_id: '{{ $company->id }}'
                    };
                },
                processResults: function (data) {
                    var results = $.map(data.data, function (item) {
                        return {
                            id: item.odoo_id,
                            text: item.name
                        };
                    });
                    return {
                        results: results
                    };
                },
                cache: true
            },
        });

        $('.journal-select').on('change', function () {
            $wire.set('chosen_journal', $(this).val());
        });


        }, 2000);

    }
    $(document).ready(function () {
        initializeScript();

        setTimeout(() => {
            $('.product_select').select2({
                ajax: {
                    url: '{{ route('api.get.company.odoo.products') }}',
                    dataType: 'json',
                    delay: 500,
                    data: function (params) {
                        return {
                            search: params.term,
                            company_id: '{{ $company->id }}'
                        };
                    },
                    processResults: function (data) {
                        var results = $.map(data.data, function (item) {
                            return {
                                id: item.id,
                                text: item.name
                            };
                        });
                        return {
                            results: results
                        };
                    },
                    cache: true
                },
            });
            $('.product_select').on('change', function () {
                $wire.updatePrice($(this).data('key'), $(this).val());
                $wire.set('line_items.' + $(this).data('key') + '.product_id', $(this).val());
                // $wire.set('chosen_customer', $(this).val());
            });

            $('.account-select').select2({
                ajax: {
                    url: '{{ route('api.get.company.odoo.accounts') }}',
                    dataType: 'json',
                    delay: 500,
                    data: function (params) {
                        return {
                            search: params.term,
                            company_id: '{{ $company->id }}'
                        };
                    },
                    processResults: function (data) {
                        var results = $.map(data.data, function (item) {
                            return {
                                id: item.id,
                                text: item.display_name
                            };
                        });
                        return {
                            results: results
                        };
                    },
                    cache: true
                },
            });

            $('.account-select').on('change', function () {
                $wire.set('line_items.' + $(this).data('key') + '.account_id', $(this).val());
            });

            $('.tax-select').select2({
                width: '100%',
                ajax: {
                    url: '{{ route('api.get.company.odoo.taxes') }}',
                    dataType: 'json',
                    delay: 500,
                    data: function (params) {
                        return {
                            search: params.term,
                            company_id: '{{ $company->id }}'
                        };
                    },
                    processResults: function (data) {
                        var results = $.map(data.data, function (item) {
                            return {
                                id: item.id,
                                text: item.name
                            };
                        });
                        return {
                            results: results
                        };
                    },
                    cache: true
                },
            });

            $('.tax-select').on('change', function () {
                $wire.set('line_items.' + $(this).data('key') + '.tax_id', $(this).val());
            });


        }, 2000);

        $('.journal-select').select2({
            ajax: {
                url: '{{ route('api.get.company.odoo.journal') }}', // The Livewire route for dynamic search
                dataType: 'json',
                delay: 500,
                data: function (params) {
                    return {
                        search: params.term,
                        company_id: '{{ $company->id }}'
                    };
                },
                processResults: function (data) {
                    var results = $.map(data.data, function (item) {
                        return {
                            id: item.odoo_id,
                            text: item.name
                        };
                    });
                    return {
                        results: results
                    };
                },
                cache: true
            },
        });

        $('.journal-select').on('change', function () {
            $wire.set('chosen_journal', $(this).val());
        });

        $wire.on('select2forItems', () => {
            setTimeout(() => {
                $('.product_select').select2({
                    ajax: {
                        url: '{{ route('api.get.company.odoo.products') }}',
                        dataType: 'json',
                        delay: 500,
                        data: function (params) {
                            return {
                                search: params.term,
                                company_id: '{{ $company->id }}'
                            };
                        },
                        processResults: function (data) {
                            var results = $.map(data.data, function (item) {
                                return {
                                    id: item.id,
                                    text: item.name
                                };
                            });
                            return {
                                results: results
                            };
                        },
                        cache: true
                    },
                });
                $('.product_select').on('change', function () {
                    $wire.updatePrice($(this).data('key'), $(this).val());
                    $wire.set('line_items.' + $(this).data('key') + '.product_id', $(this).val());
                    // $wire.set('chosen_customer', $(this).val());
                });

                $('.account-select').select2({
                    ajax: {
                        url: '{{ route('api.get.company.odoo.accounts') }}',
                        dataType: 'json',
                        delay: 500,
                        data: function (params) {
                            return {
                                search: params.term,
                                company_id: '{{ $company->id }}'
                            };
                        },
                        processResults: function (data) {
                            var results = $.map(data.data, function (item) {
                                return {
                                    id: item.id,
                                    text: item.display_name
                                };
                            });
                            return {
                                results: results
                            };
                        },
                        cache: true
                    },
                });

                $('.account-select').on('change', function () {
                    $wire.set('line_items.' + $(this).data('key') + '.account_id', $(this).val());
                });

                $('.tax-select').select2({
                    width: '100%',
                    ajax: {
                        url: '{{ route('api.get.company.odoo.taxes') }}',
                        dataType: 'json',
                        delay: 500,
                        data: function (params) {
                            return {
                                search: params.term,
                                company_id: '{{ $company->id }}'
                            };
                        },
                        processResults: function (data) {
                            var results = $.map(data.data, function (item) {
                                return {
                                    id: item.id,
                                    text: item.name
                                };
                            });
                            return {
                                results: results
                            };
                        },
                        cache: true
                    },
                });

                $('.tax-select').on('change', function () {
                    $wire.set('line_items.' + $(this).data('key') + '.tax_id', $(this).val());
                });


            }, 2000);
        });
    });



    // $wire.on('applySelect2', () => {
    //     setTimeout(() => {
    //
    //
    //         $('.product_select,.account-select, .journal-select').select2({
    //             width: '100%'
    //         });
    //         // $('.product_select').on('change', function() {
    //         //     $wire.updatePrice($(this).data('key'), $(this).val());
    //         //     $wire.set('line_items.' + $(this).data('key') + '.product_id', $(this).val());
    //         //     // $wire.set('chosen_customer', $(this).val());
    //         //     $('.product_select').select2({
    //         //         width: '100%'
    //         //     });
    //         // });
    //         //
    //         // $('.product_select').on('select2:open', function() {
    //         //     let select2Instance = $(this).data('select2');
    //         //     let $searchField = select2Instance.$dropdown.find('.select2-search__field');
    //         //     let dataKey = $(this).attr('data-key');
    //         //     $searchField.on('input', function() {
    //         //
    //         //         let inputValue = $(this).val();
    //         //         if (inputValue.length >= 3) {
    //         //             $wire.call('isCheckProductDropdownValues', inputValue, dataKey);
    //         //         }
    //         //     });
    //         // });
    //
    //
    //         // $('.account-select').on('change', function() {
    //         //     $wire.set('line_items.' + $(this).data('key') + '.account_id', $(this).val());
    //         // });
    //         // $('.journal-select').on('change', function() {
    //         //     $wire.set('chosen_journal', $(this).val());
    //         // });
    //     }, 2000);
    //
    // });

    $wire.on('openModal', function () {
        setTimeout(() => {
            var myModal = new bootstrap.Modal(document.getElementById('staticBackdrop'));
            myModal.show();

            document.getElementById('staticBackdrop').addEventListener('hidden.bs.modal', function () {
                // Remove the backdrop
                const backdrop = document.querySelector('.modal-backdrop');
                if (backdrop) {
                    backdrop.classList.remove('show');
                    backdrop.parentNode.removeChild(backdrop); // Remove the backdrop from the DOM
                    $("body").removeClass("modal-open"); // Remove the class that is set
                    $("body").removeAttr("style"); // Remove the inline style

                }
            });
        }, 1000);
    });
</script>
@endscript
