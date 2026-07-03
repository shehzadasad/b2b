<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\User;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\Log;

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
    public $createOdooInvoiceFlag = false;
    public $odoo_user_configuration = null;
    public $subscription = false;
    protected $odooService;

    public $is_default_design_selected = true;
    public $can_select_template = false;
    public $direct_payment_fee_by = 'customer';
    public $save_invoice_data = false;
    public $show_modal = false;
    public $activeTab = '';
    public $payment_offer = null;
    public $rainforestAndOatfi = [];
    public $customer_users = null;

    public $cc_emails = null;
    public $bcc_emails = null;

    protected $listeners = ['valuesForAdditionalEmailsFromChildComponent'];

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->rainforestAndOatfi = rainForstAndOAtfiConnect($this->company->id);

        $checkTemplateSetting = \App\Models\WhiteLabelConfiguration::where('company_id', $this->company->id)->first();
        if ($checkTemplateSetting) {
            $this->invoice_template_json = json_decode($checkTemplateSetting->jsonData);
            $subscription = \App\Models\UserSubscription::where('company_id', $this->company->id)
                ->latest()
                ->first();
            if ($subscription && $subscription->stripe_price_id == env('WHITE_LABEL_PRICE_ID')) {
                if ($subscription->status == 'ACTIVE') {
                    $this->can_select_template = true;
                }
            }
        }

        if (!$this->rainforestAndOatfi['rainforest'] && !$this->rainforestAndOatfi['oatfi']) {
            $this->payment_offer = "both";
        }
        if ($this->rainforestAndOatfi['rainforest']) {
            $this->payment_offer = 'direct-payment';
        }
        if ($this->rainforestAndOatfi['oatfi']) {
            $this->payment_offer = 'net-terms';
        }

        $this->addRow();

    }

    public function valuesForAdditionalEmailsFromChildComponent($cc_emails,$bcc_emails){
        Log::info('Additional Emails json - '.json_encode($cc_emails));
        Log::info('BCC Emails json - '.json_encode($bcc_emails));
        $this->cc_emails = $cc_emails;
        $this->bcc_emails = $bcc_emails;
    }

    public function setPaymentOffer($offer)
    {
        $this->payment_offer = $offer;
    }

    public function addRow()
    {
        $this->line_items[] = ['name' => '', 'description' => '', 'include_tax' => false, 'price' => '', 'qty' => '', 'product_id' => null];
        $this->dispatch('applySelect2');
    }

    public function removeRow($index)
    {
        unset($this->line_items[$index]);
        $this->line_items = array_values($this->line_items);
    }

    public function setTaxType($type)
    {
        $this->taxType = $type;
    }

    public function setDiscountType($type)
    {
        $this->discountType = $type;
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
        $this->dispatch('applySelect2');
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

    public function save()
    {
        //Log::info('cc emails',$this->cc_emails);
        //Log::info('bcc emails',$this->bcc_emails);
        $this->validate([
            'due_date' => 'required|date',
            'invoice_description' => 'required|string',
        ]);
        try {
            if (empty($this->chosen_customer)) {
                $this->dispatch('alert_pop', 'error', 'Please select a customer');
                return false;
            }

            if (!$this->rainforestAndOatfi['rainforest'] && !$this->rainforestAndOatfi['oatfi'] && !$this->user->allow_user) {
                $this->dispatch('alert_pop', 'error', 'You do not have any payment option enabled');
                return false;
            }

            if (count($this->line_items) == 0) {
                $this->dispatch('alert_pop', 'error', 'Please add line items');
            } else {
                if (!$this->createOdooInvoiceFlag) {
                    $this->validate([
                        'line_items.*.name' => 'required|string',
                        'line_items.*.price' => 'required|numeric',
                        'line_items.*.qty' => 'required|integer',
                    ]);
                }
                /* validation missing for odoo */
                // if ($this->lead_time > 0 && empty($this->po_number)) {
                //     $this->dispatch('alert_pop', 'error', 'Please enter PO number');
                //     return false;
                // }

                if ($this->payment_offer == 'net-terms' || $this->payment_offer == "both") {
                    if ($this->is_check_30_days || $this->is_check_60_days || $this->is_check_90_days) {

                    } else {
                        $this->dispatch('alert_pop', 'error', 'Please select terms you want customer to opt for in financing');
                        return;
                    }
                }

                if ($this->save_invoice_data) {
                    try {
                        $selected_customer = null;
                        $selected_company = null;
                        $userFind = null;

                        $selected_customer = User::where('id', $this->chosen_customer)->first();
                        $userFind = $selected_customer;
                        if ($selected_customer) {
                            $selected_company = $selected_customer->company();
                        }


                        if ($selected_company) {
                            $new = new Invoice();

                            $new->direct_payment_fee_by = $this->direct_payment_fee_by;

                            $new->merchant_user_id = $this->user->id;

                            $new->merchant_company_id = $this->company->id;
                            if ($userFind) {
                                $new->customer_company_id = $selected_company->id;
                                $new->customer_user_id = $selected_customer->id;
                            }

                            $new->description = $this->invoice_description;
                            $new->due_date = $this->due_date;
                            $new->type = $this->payment_offer;
                            //                    $new->discount_amount = (float)$this->discount_amount;
                            //                    $new->tax_amount = (float)$this->tax_amount;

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
                                $new->po_number = $this->po_number ?? '' ;
                                $new->lead_time = $this->lead_time;
                                $new->lead_time_unit = $this->lead_time_unit;
                            }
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

                                    $invoice_item->name = $item['name'];
                                    $invoice_item->price = $item['price'];
                                    $invoice_item->description = $item['description'];
                                    $invoice_item->is_taxable = $item['include_tax'] ?? 0;
                                    $ptotal = $item['price'] * $item['qty'];
                                    $total_with_out_tax = $total_with_out_tax + $ptotal;

                                    if ($invoice_item->is_taxable && $this->tax_amount > 0) {
                                        if ($this->taxType == '$') {
                                            //$ptotal = $ptotal + $this->tax_amount;
                                            $total_tax = $total_tax + ($this->tax_amount * $item['qty']);
                                        } else {
                                            //$ptotal = $ptotal + ($ptotal * $this->tax_amount / 100);
                                            $total_tax = $total_tax + ($ptotal * $this->tax_amount) / 100;
                                        }
                                    }


                                    $invoice_item->qty = $item['qty'];

                                    $invoice_item->save();
                                }
                            }

                            if ($this->discount_amount > 0) {
                                if ($this->discountType == '$') {
                                    $total = $total_with_out_tax - $this->discount_amount;
                                } else {
                                    $total = $total_with_out_tax - ($total_with_out_tax * $this->discount_amount) / 100;
                                }
                            } else {
                                $total = $total_with_out_tax;
                            }
                            $total = $total + $total_tax;
                            $new->total_amount = round($total, 2);
                            if ($this->is_merchant_fee_days > 0) {
                                $new->merchant_to_pay_finance_fee_duration = $this->is_merchant_fee_days;
                            }

                            $new->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                            $new->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];

                            $new->save();


                            $link = env('APP_URL') . '/invoice/payment/' . $new->uuid;
                            $new->payment_link = $link;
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
                                if (!$this->createOdooInvoiceFlag) {
                                    $newfeeConfig->applied_as = $this->taxType;
                                    $newfeeConfig->value = $this->tax_amount;
                                }
                                /* invoice_item_id*/
                                $newfeeConfig->save();
                            }
                            if ($this->discount_amount > 0) {
                                $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                                $newfeeConfig->invoice_id = $new->id;
                                $newfeeConfig->title = 'Discount';

                                if ($this->discountType == '$') {
                                    $newfeeConfig->amount = $this->discount_amount;
                                } else {
                                    $newfeeConfig->amount = ($total_with_out_tax * $this->discount_amount) / 100;
                                }
                                $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount'];
                                $newfeeConfig->applied_as = $this->discountType;
                                $newfeeConfig->value = $this->discount_amount;
                                $newfeeConfig->save();
                            }


                            if ($selected_customer) {

//                                \Illuminate\Support\Facades\Mail::to($selected_customer->email)->send(new \App\Mail\NotifiyingCustomerOnInvoiceCreation($selected_customer, $this->user, $link));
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
                                Log::error('Error while tracking info in cr-harvv customer.io - ' . $exception->getMessage());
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
                        $data = [
                            "logo_url" => $this->company->company_logo,
                            "accent_color" => '#FF007A',
                            "is_white_label" => false
                        ];
                        $this->preview_invoice_template_json = $data;
                    }
                    $this->show_modal = true;
                    $this->dispatch('openModal');
                }

            }
        } catch (\Exception $exception) {
            Log::error('Exception while creating invoice - ' . $exception->getMessage());
        }
    }

    public function newCustomer()
    {
        //Log::info('new_customer cc emails',$this->cc_emails);
        //Log::info('new_customer bcc emails',$this->bcc_emails);
        if (!$this->createOdooInvoiceFlag) {
            $this->validate([
                'new_email' => 'email|required',
                'due_date' => 'required|date',
                'invoice_description' => 'required|string',
            ]);
        } else {
            $this->validate([
                'due_date' => 'required|date',
                'invoice_description' => 'required|string',
            ]);
        }
        // if ($this->lead_time > 0 && empty($this->po_number)) {
        //     $this->dispatch('alert_pop', 'error', 'Please enter PO number');
        //     return false;
        // }
        if (!$this->rainforestAndOatfi['rainforest'] && !$this->rainforestAndOatfi['oatfi']  && !$this->user->allow_user) {
            $this->dispatch('alert_pop', 'error', 'You do not have any payment option enabled');
            return false;
        }
        if (count($this->line_items) == 0) {
            $this->dispatch('alert_pop', 'error', 'Please add line items');
        } else {
            if (!$this->createOdooInvoiceFlag) {
                $this->validate([
                    'line_items.*.name' => 'required|string',
                    'line_items.*.price' => 'required|numeric',
                    'line_items.*.qty' => 'required|integer',
                ]);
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
                    \Illuminate\Support\Facades\DB::transaction(function () {
                        $data['durations'] = [
                            'is_check_30_days' => $this->is_check_30_days,
                            'is_check_60_days' => $this->is_check_60_days,
                            'is_check_90_days' => $this->is_check_90_days,
                        ];

                        $data['description'] = $this->invoice_description;
                        $data['due_date'] = $this->due_date;

                        $total = 0;
                        $item_arra = [];
                        $total_tax = 0;
                        $sub_total = 0;
                        if (sizeof($this->line_items) > 0) {
                            foreach ($this->line_items as $item) {

                                $innerItem = [];
                                $innerItem['name'] = $item['name'];
                                $innerItem['price'] = $item['price'];
                                $innerItem['include_tax'] = $item['include_tax'];
                                $innerItem['qty'] = $item['qty'];
                                $innerItem['description'] = $item['description'];
                                $innerItem['sub_total'] = $item['price'] * $item['qty'];
                                $total = $total + $item['price'] * $item['qty'];
                                $item_arra[] = $innerItem;

                                $ptotal = $item['price'] * $item['qty'];
                                $sub_total = $sub_total + $ptotal;

                                if ($innerItem['include_tax']) {
                                    if ($this->taxType == '$') {
                                        $total_tax = $total_tax + ($this->tax_amount * $item['qty']);
                                    } else {
                                        $total_tax = $total_tax + ($ptotal * $this->tax_amount) / 100;
                                    }
                                }
                            }
                        }

                        $data['items'] = $item_arra;

                        $data['discount'] = [
                            'type' => $this->discountType,
                            'value' => $this->discount_amount,
                            'amount' => 0,
                        ];


                        $data['tax'] = [
                            'type' => $this->taxType,
                            'value' => $this->tax_amount,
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
                        $data['type'] = $this->payment_offer;

                        $selected_customer = User::where('email', $this->new_email)->first();
                        if (!$selected_customer) {
                            $newInvoice = new \App\Models\PendingInvoice();
                            $newInvoice->merchant_user_id = $this->user->id;
                            $newInvoice->merchant_company_id = $this->company->id;
                            $newInvoice->customer_email = $this->new_email;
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
                                $data = [
                                    "logo_url" => $this->company->company_logo,
                                    "accent_color" => '#FF007A',
                                    "is_white_label" => false
                                ];
                                $newInvoice->invoice_template_json = json_encode($data);

                            } else {
                                $data = [
                                    'accent_color' => '#FF007A',
                                    'logo_url' => url('/assets/img/brand/qp.png'),
                                    'is_white_label' => false
                                ];

                                $newInvoice->invoice_template_json = json_encode($data);

                            }

                            if (!empty($this->lead_time) && !empty($this->lead_time_unit)) {
                                $newInvoice->po_number = $this->po_number ?? '';
                                $newInvoice->lead_time = $this->lead_time;
                                $newInvoice->lead_time_unit = $this->lead_time_unit;
                            }
                            $newInvoice->type = $this->payment_offer;
                            $newInvoice->save();

                            $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';
                            $newInvoice->payment_link = $registerUrl;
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
//                            $registerUrl = url('register') . '?token=' . $apiToken . '&pending_invoice_id=' . encrypt($newInvoice->id);
                            $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

//                            \Illuminate\Support\Facades\Mail::to($this->new_email)->send(new \App\Mail\PendingInvoiceNewCustomer($this->new_email, $registerUrl, $total, $this->company, true));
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
                                    $data = [
                                        "logo_url" => $this->company->company_logo,
                                        "accent_color" => '#FF007A',
                                        "is_white_label" => false
                                    ];
                                    $newInvoice->invoice_template_json = json_encode($data);

                                } else {
                                    $data = [
                                        'accent_color' => '#FF007A',
                                        'logo_url' => url('/assets/img/brand/qp.png'),
                                        'is_white_label' => false
                                    ];

                                    $newInvoice->invoice_template_json = json_encode($data);

                                }
                                if (!empty($this->lead_time) && !empty($this->lead_time_unit)) {
                                    $newInvoice->po_number = $this->po_number ?? '';
                                    $newInvoice->lead_time = $this->lead_time;
                                    $newInvoice->lead_time_unit = $this->lead_time_unit;
                                }

                                $newInvoice->type = $this->payment_offer;
                                $newInvoice->save();

                                $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';
                                $newInvoice->payment_link = $registerUrl;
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

//                                \Illuminate\Support\Facades\Mail::to($selected_customer->email)->send(new \App\Mail\PendingInvoiceExistingCustomer($selected_customer->email, $registerUrl, $total, $this->company, true));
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
            } else {

                if (!$this->is_default_design_selected) {
                    $company = $this->company;
                    if ($company->invoice_template) {
                        if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                            $this->preview_invoice_template_json = json_decode($company->invoice_template->jsonData);
                        }
                    }
                } else if ($this->company->company_logo) {
                    $data = [
                        "logo_url" => $this->company->company_logo,
                        "accent_color" => '#FF007A',
                        "is_white_label" => false
                    ];
                    $this->preview_invoice_template_json = $data;
                } else {
                    $data = [
                        'accent_color' => '#FF007A',
                        'logo_url' => url('/assets/img/brand/qp.png'),
                        'is_white_label' => false
                    ];

                    $this->preview_invoice_template_json = $data;

                }
                $this->show_modal = true;
                $this->dispatch('openModal');
            }

        }
    }

    public function setInvoiceTemplate($is_default_design_selected = false)
    {
        $this->is_default_design_selected = $is_default_design_selected;
    }


}; ?>
<div class="col-12 d-flex justify-content-center align-items-center flex-col">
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

        {{-- Choose Customer --}}

        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Choose Customer
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="w-100">
                        <div class="w-100 form-group" wire:ignore>
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Select Customer
                            </label>
                            <select style="cursor: pointer" name="customer"
                                    class="form-select customer_select_dropdown">
                                <option value="">Select Customer</option>
                            </select>
                        </div>
                    </div>
                    @if ($chosen_customer == 'add_new_customer')
                        <div class="col-12">
                            <div class="w-100 form-group">
                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                    Email
                                </label>
                                {!! textInputWithoutlabel('Email', 'new_email', $required = true, $placeholder = null,
                                'email') !!}
                            </div>
                        </div>
                    @endif
                    <div class="col-12">
                        <livewire:merchant.invoices.add-invoice-components.c-additional-emails :chosen_customer="$chosen_customer" />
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

                @if($payment_offer == 'net-terms' || $payment_offer =='both')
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
                        @if (($is_check_30_days || $is_check_60_days || $is_check_90_days) && ($payment_offer == 'net-terms' || $payment_offer =='both'))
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
                Add Line Items
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                    <div class="col-12 d-flex gap-2 gap-md-3 justify-content-center align-items-center flex-col">
                        @if($line_items)
                            <div class="w-100 d-flex justify-content-center align-items-center flex-col gap-2 gap-md-3">
                                @foreach ($line_items as $key => $row)
                                    <div class="col-12">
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
                                                        <div class="form-group">

                                                            <label
                                                                style="font-size: 14px; font-weight: 600; color:#344054">Name</label>
                                                            <input wire:model="line_items.{{ $key }}.name"
                                                                   class="form-control"
                                                                   placeholder="Enter Product Name">
                                                            @error('line_items.' . $key . '.name')
                                                            <span
                                                                class="invalid-feedback mt-1">This field required</span>
                                                            @enderror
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
                                                        <span class="input-group-text">
                                                            $
                                                        </span>
                                                                <input type="text" inputmode="numeric"
                                                                       class="form-control br-left-0"
                                                                       placeholder="Price per Item"
                                                                       wire:model="line_items.{{ $key }}.price">
                                                            </div>
                                                        </div>
                                                        @error('line_items.' . $key . '.price')
                                                        <span class="invalid-feedback mt-1">This field required</span>
                                                        @enderror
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
                                                                   class="form-control" type="text"
                                                                   placeholder="Enter product description...">
                                                        </div>
                                                        @error('line_items.' . $key . '.description')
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

        {{-- Tax & Discounts --}}

        <div class="w-100 co-main-wrapper">
            <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                Tax & Discounts
            </div>
            <div class="w-100 co-main-content-wrapper">
                <div
                    class="col-12 d-flex justify-content-center gap-2 gap-md-3 flex-md-row flex-col align-items-center">
                    <div class="w-100">
                        <div class="form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Tax Amount:
                            </label>
                            <div class="input-group">
                                <button style="color:#344054; font-size: 14px; font-weight: 500;"
                                        class="invoice-reject-button dropdown-toggle d-flex justify-content-center align-items-center flex-row"
                                        type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <div>
                                        {{ $taxType }}
                                    </div>
                                    <svg class="ms-2" width="20" height="20" viewBox="0 0 20 20" fill="none"
                                         xmlns="http://www.w3.org/2000/svg">
                                        <path d="M5 7.5L10 12.5L15 7.5" stroke="#344054" stroke-width="1.66667"
                                              stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a wire:click="setTaxType('$')" style="cursor: pointer" class="dropdown-item">
                                            $
                                        </a>
                                    </li>
                                    <li>
                                        <a wire:click="setTaxType('%')" style="cursor: pointer" class="dropdown-item">
                                            %
                                        </a>
                                    </li>
                                </ul>
                                <input type="text" placeholder="Tax Amount" inputmode="numeric" wire:model="tax_amount"
                                       class="form-control br-left-0 @if($taxType == '$') br-right-0 @endif" aria-label="Text input with dropdown button">
                                       @if($taxType == '$')
                                         <span class="input-group-text terms-add" id="basic-addon2">Per Unit</span>
                                       @endif
                            </div>
                        </div>
                    </div>
                    <div class="w-100">
                        <div class="form-group">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Discount Amount:
                            </label>
                            <div class="input-group">
                                <button style="color:#344054; font-size: 14px; font-weight: 500;"
                                        class="invoice-reject-button dropdown-toggle d-flex justify-content-center align-items-center flex-row"
                                        type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <div>
                                        {{ $discountType }}
                                    </div>
                                    <svg class="ms-2" width="20" height="20" viewBox="0 0 20 20" fill="none"
                                         xmlns="http://www.w3.org/2000/svg">
                                        <path d="M5 7.5L10 12.5L15 7.5" stroke="#344054" stroke-width="1.66667"
                                              stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                                <ul class="dropdown-menu">
                                    <li>
                                        <a wire:click="setDiscountType('$')" style="cursor: pointer"
                                           class="dropdown-item">
                                            $
                                        </a>
                                    </li>
                                    <li>
                                        <a wire:click="setDiscountType('%')" style="cursor: pointer"
                                           class="dropdown-item">
                                            %
                                        </a>
                                    </li>
                                </ul>
                                <input type="text" placeholder="Discount Amount" inputmode="numeric"
                                       wire:model="discount_amount"
                                       class="form-control br-left-0 @if($discountType == '$') br-right-0 @endif" aria-label="Text input with dropdown button">
                                       @if($discountType == '$')
                                         <span class="input-group-text terms-add" id="basic-addon2">Per Unit</span>
                                       @endif
                            </div>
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
    $(document).ready(function () {
        $('.customer_select_dropdown').select2({
            ajax: {
                url: '{{ route('api.get.company.customer') }}',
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
                            text: item.first_name + ' ' + item.last_name + ' (' + item.email + ')'
                        };
                    });
                    results.push({
                        id: 'add_new_customer',
                        text: 'Add New Customer'
                    });

                    return {
                        results: results
                    };
                },
                cache: true
            },
        });

        $('.customer_select_dropdown').on('change', function () {
                const value = $(this).val();
                 $wire.set('chosen_customer', value);
              if (value != 'add_new_customer') {
                  $wire.dispatch('customerChanged', { value: value });
              }
         });
    });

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
