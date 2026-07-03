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
    public $ae_ref_field;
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
    public $invoice_template_json, $checkTemplateSetting,$preview_invoice_template_json;
    public $discount_amount = 0;

    public $tax_amount = 0;

    public $types = [];
    public $selected_type = '';

    public $company;
    public $new_email;

    public $discountType = '$';
    public $taxType = '$';

    public $isOdooConnected = false;
    public $createOdooInvoiceFlag = false;
    public $odoo_user_configuration = null;

    protected $odooService;

    public $is_default_design_selected = true;
    public $can_select_template = false;
    public $direct_payment_fee_by = 'customer';
    public $save_invoice_data = false;
    public $show_modal = false;
    public $activeTab = '';
    public $payment_offer = 'net-terms';

    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function toggleCreateOdooInvoiceFlag()
    {
        $this->createOdooInvoiceFlag = !$this->createOdooInvoiceFlag;
    }

    public function setPaymentOffer($offer)
    {
        $this->payment_offer = $offer;
    }

    public function mount(OdooService $odooService)
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();

        $result = companyOnboarding($this->company->id);
        if (!$result) {
            notify()->error('Please complete your onboarding to continue', 'Onboarding');
            return redirect(route('merchant.onboarding'));
        }

        $limitcheckOatfi = $this->checkUnderwritingStatus($this->company->oatfi_info->oatfi_business_id, true);


        if (!$this->user->allow_user) {
            if (isset($limitcheckOatfi->status)) {
                if ($limitcheckOatfi->status != 'APPROVED' || $limitcheckOatfi->creditLimit < 1) {
                    notify()->error('Your underwritting is in process.', 'Onboarding');
                    return redirect(route('setting.onboarding'));
                }
            } else {
                notify()->error('Please complete your onboarding to continue', 'Onboarding');
                return redirect(route('setting.onboarding'));
            }
        }

        $this->reloadData();
        $this->selected_type = 'FACTORINGFUNDINGLOAN';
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
        }else if($this->company->company_logo){
            /* for custom company logo */
            $data = [
                "logo_url" => $this->company->company_logo,
                "accent_color" => '#FF007A',
                "is_white_label" => false
            ];
            $this->invoice_template_json = $data;

        }

        /* odoo check */
        $this->isOdooConnected = \App\Models\OdooUserConfiguration::where('company_id', $this->company->id)->exists();
        if ($this->isOdooConnected) {
            $this->odoo_user_configuration = \App\Models\OdooUserConfiguration::where('company_id', $this->company->id)->first();
        }
    }

    public function reloadData()
    {
        $this->customers = $this->company->customers;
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

    public function getOdooAccounts()
    {
        $odoo_accounts = \App\Models\OdooDatabaseModels\OdooAccount::where('company_id', $this->company->id)->get();
        //$odoo_accounts = \App\Models\OdooDatabaseModels\OdooAccount::where('company_id', 54)->get();

        return $odoo_accounts;
    }

    public function getOdooTaxes()
    {
        $odoo_taxes = \App\Models\OdooDatabaseModels\OdooTax::where('company_id', $this->company->id)->get();
        //$odoo_taxes = \App\Models\OdooDatabaseModels\OdooTax::where('company_id', 54)->get();
        return $odoo_taxes;
    }

    public function getOdooProducts()
    {
        $odoo_products = \App\Models\OdooDatabaseModels\OdooProduct::where('company_id', $this->company->id)->get();
        return $odoo_products;
    }

    public function getOdooJournals()
    {
        $odoo_journals = \App\Models\OdooDatabaseModels\OdooJournal::where('company_id', $this->company->id)->get();

        return $odoo_journals;
    }

    public function getOdooCustomers()
    {
        $odoo_customers = \App\Models\OdooDatabaseModels\OdooCustomer::where('company_id', $this->company->id)->get();

        return $odoo_customers;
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

    public function setTaxType($type)
    {
        $this->taxType = $type;
    }

    public function setDiscountType($type)
    {
        $this->discountType = $type;
    }

    public function isCheckCustomerDropdownValues($value)
    {
        if ($this->createOdooInvoiceFlag) {
            $this->odoo_customers = \App\Models\OdooDatabaseModels\OdooCustomer::where('company_id', $this->company->id)
                ->where(function ($query) use ($value) {
                    $query->where('name', 'like', "%{$value}%")->orWhere('email', 'like', "%{$value}%");
                })
                ->get();

            $this->dispatch('applySelect2');
        }
    }

    public function isCheckProductDropdownValues($value, $key)
    {
        if ($this->createOdooInvoiceFlag) {
            $this->filteredProducts[$key] = \App\Models\OdooDatabaseModels\OdooProduct::where('company_id', $this->company->id)
                ->where(function ($query) use ($value) {
                    $query->where('name', 'like', "%{$value}%");
                })
                ->get();

            $this->dispatch('applySelect2');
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
                if (!$this->createOdooInvoiceFlag) {
                    $this->validate([
                        'line_items.*.name' => 'required|string',
                        'line_items.*.price' => 'required|numeric',
                        'line_items.*.qty' => 'required|integer',
                    ]);
                }
                /* validation missing for odoo */
                if ($this->lead_time > 0 && empty($this->po_number)) {
                    $this->dispatch('alert_pop', 'error', 'Please enter PO number');
                    return false;
                }
                if ($this->is_check_30_days || $this->is_check_60_days || $this->is_check_90_days) {
                    if ($this->save_invoice_data) {
                        try {
                            $selected_customer = null;
                            $selected_company = null;
                            $userFind = null;
                            if ($this->createOdooInvoiceFlag) {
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
                            } else {
                                $selected_customer = User::where('id', $this->chosen_customer)->first();
                                $userFind = $selected_customer;
                                if ($selected_customer) {
                                    $selected_company = $selected_customer->company();
                                }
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
                                $new->type = $this->selected_type;
                                //                    $new->discount_amount = (float)$this->discount_amount;
                                //                    $new->tax_amount = (float)$this->tax_amount;

                                if (!$this->is_default_design_selected) {
                                    $company = $this->company;
                                    if ($company->invoice_template) {
                                        if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                            $new->invoice_template_json = $company->invoice_template->jsonData;
                                        }
                                    }
                                }else if($this->company->company_logo){
                                    /* for custom company logo */
                                    $data = [
                                        "logo_url" => $this->company->company_logo,
                                        "accent_color" => '#FF007A',
                                        "is_white_label" => false
                                    ];
                                    $new->invoice_template_json = json_encode($data);

                                }

                                $new->offered_package_json_data = json_encode([
                                    'is_check_30_days' => $this->is_check_30_days,
                                    'is_check_60_days' => $this->is_check_60_days,
                                    'is_check_90_days' => $this->is_check_90_days,
                                ]);

                                if (!empty($this->po_number) && !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                                    $new->po_number = $this->po_number;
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
                                        if ($this->createOdooInvoiceFlag) {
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
                                        } else {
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
                                        }

                                        $invoice_item->qty = $item['qty'];

                                        $invoice_item->save();
                                    }
                                }

                                if ($this->discountType == '$') {
                                    $total = $total_with_out_tax - $this->discount_amount;
                                } else {
                                    $total = $total_with_out_tax - ($total_with_out_tax * $this->discount_amount) / 100;
                                }
                                $total = $total + $total_tax;
                                $new->total_amount = round($total, 2);
                                if ($this->is_merchant_fee_days > 0) {
                                    $new->merchant_to_pay_finance_fee_duration = $this->is_merchant_fee_days;
                                }

                                $new->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                                $new->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];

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

                                if ($this->createOdooInvoiceFlag) {
                                    $odooService = new OdooService();
                                    $odoo_customer_id = null;
                                    /* create invoice in odoo */
                                    $customer_email = $odooCustomer['email'];
                                    $checkForExistingObj = OdooCustomer::where('email', $customer_email)
                                        ->where('company_id', $new->merchant_company->id)
                                        ->first();

                                    if ($checkForExistingObj) {
                                        try {
                                            $odoo_customer_id = $checkForExistingObj->odoo_id;
                                        } catch (\Exception $exception) {
                                            Log::error('Error while linking odoo customer with new invoice - ' . $exception->getMessage());
                                        }
                                    } else {
                                        $customerData = [
                                            'name' => $new->customer->first_name . ' ' . $new->customer->last_name,
                                            'email' => $new->customer->email,
                                            'phone' => $new->customer->phone_number,
                                        ];
                                        $odoo_customer_id = $odooService->createCustomer($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $customerData);
                                        if ($odoo_customer_id) {
                                            /* fetch customer to store data */
                                            $customer = $odooService->getCustomer($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $odoo_customer_id);
                                            $newobj = new OdooCustomer();
                                            $newobj->user_id = $this->user->id;
                                            $newobj->company_id = $this->company->id;
                                            $newobj->odoo_id = $odoo_customer_id;
                                            $newobj->name = $customer[0]['name'];
                                            $newobj->email = $customer[0]['email'];
                                            $newobj->phone = $customer[0]['phone'];
                                            $newobj->street = $customer[0]['street'];
                                            $newobj->city = $customer[0]['city'];
                                            $newobj->country = @$customer[0]['country_id'][1];
                                            $newobj->json_data = json_encode($customer[0], true);
                                            $newobj->save();
                                            Log::info('Customer inserted in odoo customer table having odoo id: ' . $customer[0]['id'] . ' and user :' . $this->user->id);
                                        }
                                    }

                                    // Transform the data to match Odoo's expected format
                                    $invoiceData = [
                                        'move_type' => 'out_invoice',
                                        'partner_id' => (int) $odoo_customer_id,
                                        'invoice_date' => $new->created_at->format('Y-m-d'),
                                        'invoice_date_due' => $new->due_date,
                                        'invoice_line_ids' => [],
                                        'journal_id' => (int) $this->chosen_journal,
                                        'invoice_number' => 'Harvv-' . $new->id,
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

                                    $odooInvoiceId = $odooService->createInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $invoiceData);
                                    if ($odooInvoiceId) {
                                        $new->odoo_invoice_id = $odooInvoiceId;
                                        $new->save();
                                    }
                                }

                                if ($selected_customer) {
                                    // Mail::to($selected_customer->email)->send(new NotifiyingCustomerOnInvoiceCreation($selected_customer, $this->user));
                                }

                                notify()->success('Information added successfully');
                                try {
                                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $new->toArray(), 'invoice_item_details' => $this->line_items,
                                    'buyer_company_name' => $selected_company->company_name
                                ];

                                    $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                                } catch (\Exception $exception) {
                                    Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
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
                                }

                        else if($this->company->company_logo){
                            /* for custom company logo */
                            $data = [
                                "logo_url" => $this->company->company_logo,
                                "accent_color" => '#FF007A',
                                "is_white_label" => false
                            ];
                            $this->preview_invoice_template_json = $data;

                        }
                        Log::info('sssss '.json_encode($this->preview_invoice_template_json));

                        $this->show_modal = true;
                        $this->dispatch('openModal');
                    }
                } else {
                    $this->dispatch('alert_pop', 'error', 'Please select terms you want customer to opt for in financing');
                }
            }
        } catch (\Exception $exception) {
            Log::error('Exception while creating invoice - ' . $exception->getMessage());
        }
    }

    public function newCustomer()
    {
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
        if ($this->lead_time > 0 && empty($this->po_number)) {
            $this->dispatch('alert_pop', 'error', 'Please enter PO number');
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

            if ($this->is_check_30_days || $this->is_check_60_days || $this->is_check_90_days) {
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
                            $data['type'] = $this->selected_type;

                            $total = 0;
                            $item_arra = [];
                            $total_tax = 0;
                            $sub_total = 0;
                            if (sizeof($this->line_items) > 0) {
                                foreach ($this->line_items as $item) {
                                    if ($this->createOdooInvoiceFlag) {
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

                                            $item_total = $item['price'] * $item['qty'];

                                            if ($odoo_tax_id['amount_type'] != 'percent') {
                                                $total_tax += $odoo_tax_id['amount'] * $item['qty'];
                                            } else {
                                                $total_tax += ($item_total * $odoo_tax_id['amount']) / 100;
                                            }
                                        }
                                        $total = $total + $item['price'] * $item['qty'];
                                        $item_arra[] = $innerItem;

                                        $ptotal = $item['price'] * $item['qty'];
                                        $sub_total = $sub_total + $ptotal;
                                    } else {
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
                            }
                            $data['items'] = $item_arra;

                            $data['discount'] = [
                                'type' => $this->discountType,
                                'value' => $this->discount_amount,
                                'amount' => 0,
                            ];

                            if ($this->createOdooInvoiceFlag) {
                                /* in case of odoo */
                                $data['tax'] = [
                                    'type' => $this->taxType,
                                    'value' => null, // should be tax_amount here - need to consult MU
                                    'amount' => $total_tax,
                                ];
                            } else {
                                $data['tax'] = [
                                    'type' => $this->taxType,
                                    'value' => $this->tax_amount,
                                    'amount' => $total_tax,
                                ];
                            }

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
                                $newInvoice->json_data = json_encode($data);
                                if (!$this->is_default_design_selected) {
                                    $company = $this->company;
                                    if ($company->invoice_template) {
                                        if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                            $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                                        }
                                    }
                                }else if($this->company->company_logo){
                                    /* for custom company logo */
                                    $data = [
                                        "logo_url" => $this->company->company_logo,
                                        "accent_color" => '#FF007A',
                                        "is_white_label" => false
                                    ];
                                    $newInvoice->invoice_template_json = json_encode($data);

                                }

                                if (!empty($this->po_number) && !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                                    $newInvoice->po_number = $this->po_number;
                                    $newInvoice->lead_time = $this->lead_time;
                                    $newInvoice->lead_time_unit = $this->lead_time_unit;
                                }
                                $newInvoice->save();

                                if ($this->createOdooInvoiceFlag) {
                                    $odooService = new OdooService();
                                    $odoo_customer = OdooCustomer::where('email', $this->new_email)->first();
                                    // Transform the data to match Odoo's expected format
                                    $invoiceData = [
                                        'move_type' => 'out_invoice',
                                        'partner_id' => (int) $odoo_customer['odoo_id'],
                                        'invoice_date' => $newInvoice->created_at->format('Y-m-d'),
                                        'invoice_date_due' => $this->due_date,
                                        'invoice_line_ids' => [],
                                        'journal_id' => (int) $this->chosen_journal,
                                        'invoice_number' => 'Harvv-' . $newInvoice->id,
                                    ];

                                    // Add invoice items
                                    foreach ($data['items'] as $item) {
                                        if ($item['include_tax']) {
                                            $invoiceData['invoice_lines'][] = [
                                                'product_id' => (int) $item['odoo_product_id'],
                                                'name' => $item['name'],
                                                'quantity' => $item['qty'],
                                                'price_unit' => $item['price'],
                                                'account_id' => (int) $item['odoo_account_id'],
                                                'tax_id' => (int) $item['tax_id'],
                                            ];
                                        } else {
                                            $invoiceData['invoice_lines'][] = [
                                                'product_id' => (int) $item['odoo_product_id'],
                                                'name' => $item['name'],
                                                'quantity' => $item['qty'],
                                                'price_unit' => $item['price'],
                                                'account_id' => (int) $item['odoo_account_id'],
                                            ];
                                        }
                                    }

                                    $odooInvoiceId = $odooService->createInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $invoiceData);
                                    //dd('invoice created in odoo',$odooInvoiceId);
                                    if ($odooInvoiceId) {
                                        $newInvoice->odoo_invoice_id = $odooInvoiceId;
                                        $newInvoice->save();
                                    }
                                }

                                $apiKey = \App\Models\MerchantApiKey::where('company_id', $this->company->id)
                                    ->where('status', 1)
                                    ->first();
                                $apiToken = null;
                                if (!$apiKey) {
                                    /* CREATE API KEY */
                                    $newAPI = new \App\Models\MerchantApiKey();
                                    $newAPI->user_id = $this->user->id;
                                    $newAPI->company_id = $this->company->id;
                                    $newAPI->api_key = generateUniqueKey();
                                    $newAPI->save();
                                    $apiToken = $newAPI->api_key;
                                } else {
                                    $apiToken = $apiKey->api_key;
                                }
                                $registerUrl = url('register') . '?token=' . $apiToken . '&pending_invoice_id=' . encrypt($newInvoice->id);
                                \Illuminate\Support\Facades\Mail::to($this->new_email)->send(new \App\Mail\PendingInvoiceNewCustomer($this->new_email, $registerUrl, $total, $this->company, true));
                                notify()->success('Invoice added successfully');
                                if ($this->createOdooInvoiceFlag) {
                                    return 1;
                                } else {
                                    return redirect(route('invoices.pending'));
                                }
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
                                    }else if($this->company->company_logo){
                                    /* for custom company logo */
                                    $data = [
                                        "logo_url" => $this->company->company_logo,
                                        "accent_color" => '#FF007A',
                                        "is_white_label" => false
                                    ];
                                    $newInvoice->invoice_template_json = json_encode($data);

                                }
                                    if (!empty($this->po_number) && !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                                        $newInvoice->po_number = $this->po_number;
                                        $newInvoice->lead_time = $this->lead_time;
                                        $newInvoice->lead_time_unit = $this->lead_time_unit;
                                    }
                                    $newInvoice->save();

                                    if ($this->createOdooInvoiceFlag) {
                                        $odooService = new OdooService();
                                        $odoo_customer = OdooCustomer::where('email', $this->new_email)->first();
                                        // Transform the data to match Odoo's expected format
                                        $invoiceData = [
                                            'move_type' => 'out_invoice',
                                            'partner_id' => (int) $odoo_customer['odoo_id'],
                                            'invoice_date' => $newInvoice->created_at->format('Y-m-d'),
                                            'invoice_date_due' => $this->due_date,
                                            'invoice_line_ids' => [],
                                            'journal_id' => (int) $this->chosen_journal,
                                            'invoice_number' => 'Harvv-' . $newInvoice->id,
                                        ];

                                        // Add invoice items
                                        foreach ($data['items'] as $item) {
                                            if ($item['include_tax']) {
                                                $invoiceData['invoice_lines'][] = [
                                                    'product_id' => (int) $item['odoo_product_id'],
                                                    'name' => $item['name'],
                                                    'quantity' => $item['qty'],
                                                    'price_unit' => $item['price'],
                                                    'account_id' => (int) $item['odoo_account_id'],
                                                    'tax_id' => (int) $item['tax_id'],
                                                ];
                                            } else {
                                                $invoiceData['invoice_lines'][] = [
                                                    'product_id' => (int) $item['odoo_product_id'],
                                                    'name' => $item['name'],
                                                    'quantity' => $item['qty'],
                                                    'price_unit' => $item['price'],
                                                    'account_id' => (int) $item['odoo_account_id'],
                                                ];
                                            }
                                        }

                                        $odooInvoiceId = $odooService->createInvoice($this->odoo_user_configuration['db_name'], $this->odoo_user_configuration['company_url'], $this->odoo_user_configuration['user_email'], $this->odoo_user_configuration['api_token'], $invoiceData);
                                        if ($odooInvoiceId) {
                                            $newInvoice->odoo_invoice_id = $odooInvoiceId;
                                            $newInvoice->save();
                                        }

                                        $registerUrl = route('customer.invoices.pending');
                                        \Illuminate\Support\Facades\Mail::to($selected_customer->email)->send(new \App\Mail\PendingInvoiceExistingCustomer($selected_customer->email, $registerUrl, $total, $this->company, true));
                                        notify()->success('Invoice added successfully');
                                        return 1;
                                    }

                                    $registerUrl = route('customer.invoices.pending');
                                    \Illuminate\Support\Facades\Mail::to($selected_customer->email)->send(new \App\Mail\PendingInvoiceExistingCustomer($selected_customer->email, $registerUrl, $total, $this->company, true));
                                    notify()->success('Invoice added successfully');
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
                    }else if($this->company->company_logo){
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
            } else {
                $this->dispatch('alert_pop', 'error', 'Please select terms you want customer to opt for in financing');
            }
        }
    }

    public function setInvoiceTemplate($is_default_design_selected = false)
    {
        $this->is_default_design_selected = $is_default_design_selected;
    }

    public function updated($property)
    {
        if ($property == 'createOdooInvoiceFlag') {
            if ($this->createOdooInvoiceFlag == true) {
                $this->accounts = $this->getOdooAccounts();
                $this->journals = $this->getOdooJournals();
                //$this->products = $this->getOdooProducts();
                //$this->odoo_customers = $this->getOdooCustomers();
                $this->taxes = $this->getOdooTaxes();
            }
        }
        $this->dispatch('applySelect2');
    }
};
?>
<div>
    {!! generateBreadcrumb(
    [['name' => 'Invoices', 'url' => 'invoices.index'], ['name' => 'Add Invoice', 'url' => 'invoices.add']],
    2,
    ) !!}

    @include('layouts.includes.loader')

    <div class="card w-100 border-0 p-0 m-0">
        <div class="card-header border-0 p-0 m-0">
            <div class="w-100 d-flex justify-content-center flex-col">
                <div class="w-100 co-heading text-lg-start text-center">
                    Add New Invoice
                </div>
            </div>
        </div>
        <div class="card-body px-0 pb-0">
            <div class="row">
                <div class="col-12 text-center">
                    <div class="w-100 mb-4 co-main-wrapper">
                        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                            Where would you like to create this invoice?
                        </div>
                        <div class="w-100 co-main-content-wrapper">
                            <div class="col-12 d-flex justify-content-center align-items-center">
                                <!-- Nav tabs -->
                                <ul class="nav nav-tabs border-0 w-100 d-flex gap-2 justify-content-md-start justify-content-center align-items-center flex-row"
                                    id="myTab" role="tablist">
                                    <li class="{{ $activeTab === 'harvv' ? 'custom-tab-active' : 'custom-tab' }}"
                                        role="presentation">
                                        <button wire:click="setActiveTab('harvv')" id="harvvT-tab" data-bs-toggle="tab"
                                            data-bs-target="#harvvT" type="button" role="tab" aria-controls="harvvT"
                                            aria-selected="true"
                                            class="d-flex w-100 justify-content-center align-items-center flex-col gap-2">
                                            <div class="d-flex w-100 justify-content-center align-items-center">
                                                <img class="img-fluid" style="height: 40pt"
                                                    src="{{url('/assets/img/favicon/favicon.ico')}}" />
                                            </div>
                                            <div>
                                                Harvv
                                            </div>
                                        </button>
                                    </li>
                                    <li class="{{ $activeTab === 'odoo' ? 'custom-tab-active' : 'custom-tab' }}"
                                        role="presentation">
                                        <button wire:click="setActiveTab('odoo')" id="odooT-tab" data-bs-toggle="tab"
                                            data-bs-target="#odooT" type="button" role="tab" aria-controls="odooT"
                                            aria-selected="false"
                                            class="d-flex w-100 justify-content-center align-items-center flex-col gap-2">
                                            <div class="d-flex w-100 justify-content-center align-items-center">
                                                <img class="img-fluid" style="height:41pt"
                                                    src="{{ url('/assets/images/odoo_logo.png') }}" />
                                            </div>
                                            <div>
                                                Odoo
                                            </div>
                                        </button>
                                    </li>
                                    <li class="{{ $activeTab === 'quickBooks' ? 'custom-tab-active' : 'custom-tab' }}"
                                        role="presentation">
                                        <button wire:click="setActiveTab('quickBooks')" id="quickBooksT-tab"
                                            data-bs-toggle="tab" data-bs-target="#quickBooksT" type="button" role="tab"
                                            aria-controls="quickBooksT" aria-selected="false"
                                            class="d-flex w-100 justify-content-center align-items-center flex-col gap-2">
                                            <div class="d-flex w-100 justify-content-center align-items-center">
                                                <img class="img-fluid" style="height:40pt"
                                                    src="{{ url('/assets/images/quickBook_img.png') }}" />
                                            </div>
                                            <div>
                                                QuickBooks
                                            </div>
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($activeTab != '')

    <div class="d-flex justify-content-start align-items-start col-12">
        <!-- Tab panes -->
        <div class="tab-content" id="myTabContent">
            {{-- Tab 1 --}}

            @if($activeTab == 'harvv')

            <div class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col show active"
                id="harvvT" role="tabpanel" aria-labelledby="harvvT-tab">
                <livewire:merchant.invoices.add-invoice-components.c-harvv :invoice_template_json="$invoice_template_json"/>
            </div>

            @endif

            {{-- Tab 2 --}}

            @if($activeTab == 'odoo')

            <div class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col show active" id="odooT"
                role="tabpanel" aria-labelledby="odooT-tab">
                @include('livewire.merchant.invoices.add-invoice-components.c-odoo')
            </div>

            @endif
            {{-- Tab 3 --}}

            @if($activeTab === 'quickBooks')

            <div class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col show active"
                id="quickBooksT" role="tabpanel" aria-labelledby="quickBooksT-tab">
                @include('livewire.merchant.invoices.add-invoice-components.c-quickbooks')
            </div>

            @endif
        </div>
    </div>

    @endif

    {{-- @include('livewire.merchant.invoices.add-invoice-components.c-harvv') --}}

    {{-- Preview Modal --}}

</div>
@push('js')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@endpush

@push('css')
<style>
    .small {
        font-size: 10px !important;
    }
</style>
@endpush
@script
<script>
    $(document).ready(function() {
            $('.customer_select').select2({
                width: '100%'
            });
            $('.customer_select').on('change', function() {
                $wire.set('chosen_customer', $(this).val());
            });

            $('.customer_select').on('select2:open', function() {
                let select2Instance = $(this).data('select2');
                let $searchField = select2Instance.$dropdown.find('.select2-search__field');

                $searchField.on('input', function() {
                    let inputValue = $(this).val();
                    if (inputValue.length >= 3) {
                        $wire.call('isCheckCustomerDropdownValues', inputValue);
                    }
                });
            });

            $('.product_select').on('select2:open', function() {
                let select2Instance = $(this).data('select2');
                let $searchField = select2Instance.$dropdown.find('.select2-search__field');
                let dataKey = $(this).attr('data-key');
                console.log('keyy', data - key);
                $searchField.on('input', function() {

                    let inputValue = $(this).val();
                    if (inputValue.length >= 3) {
                        $wire.call('isCheckProductDropdownValues', inputValue, dataKey);
                    }
                });
            });


        });

        $wire.on('applySelect2', () => {
            setTimeout(() => {
                $('.customer_select').select2({
                    width: '100%'
                });
                $('.customer_select').on('change', function() {
                    $wire.set('chosen_customer', $(this).val());
                });

                $('.product_select,.account-select, .journal-select').select2({
                    width: '100%'
                });
                $('.product_select').on('change', function() {
                    $wire.updatePrice($(this).data('key'), $(this).val());
                    $wire.set('line_items.' + $(this).data('key') + '.product_id', $(this).val());
                    // $wire.set('chosen_customer', $(this).val());
                    $('.product_select').select2({
                        width: '100%'
                    });
                });

                $('.product_select').on('select2:open', function() {
                    let select2Instance = $(this).data('select2');
                    let $searchField = select2Instance.$dropdown.find('.select2-search__field');
                    let dataKey = $(this).attr('data-key');
                    $searchField.on('input', function() {

                        let inputValue = $(this).val();
                        if (inputValue.length >= 3) {
                            $wire.call('isCheckProductDropdownValues', inputValue, dataKey);
                        }
                    });
                });



                $('.account-select').on('change', function() {
                    $wire.set('line_items.' + $(this).data('key') + '.account_id', $(this).val());
                });
                $('.journal-select').on('change', function() {
                    $wire.set('chosen_journal', $(this).val());
                });
            }, 2000);

        });

        $wire.on('openModal', function() {
            setTimeout(() => {
                var myModal = new bootstrap.Modal(document.getElementById('staticBackdrop'));
                myModal.show();
            }, 2000);
        });
</script>
@endscript
