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



    public function setPaymentOffer($offer)
    {
        $this->payment_offer = $offer;
    }

    public function mount(OdooService $odooService)
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();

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
                                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $new->toArray(), 'invoice_item_details' => $this->line_items, 'buyer_company_name' => $selected_company->company_name];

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
                $this->taxes = $this->getOdooTaxes();
            }
        }
        $this->dispatch('applySelect2');
    }
};
?>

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
                            <div class="{{ $is_default_design_selected ? 'selected_invoice' : '' }}  ai-selection-wrapper col-12 col-md-auto d-flex justify-content-start align-items-center flex-col invoice-option"
                                id="harvvsBranded" wire:click="setInvoiceTemplate({{ true }})">
                                <div id="selection-image1" class="ai-selection-image1">
                                    <img style="margin-top:5pt" src="{{ url('/assets/images/free_invoice.png') }}"
                                        alt="Harvv's Branded Image" class="img-fluid">
                                </div>
                                <div class="mt-3 w-100 text-center image-bottom-text">
                                    Harvv's Branded
                                </div>
                            </div>
                            <div class=" {{ $is_default_design_selected ? '' : 'selected_invoice' }} col-12 ai-selection-wrapper col-md-auto d-flex justify-content-center align-items-center flex-col invoice-option"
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
                    <div class="col-12">
                        <div class="w-100 form-group" wire:ignore>
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Select Customer
                            </label>
                            <select style="cursor: pointer"  name="customer"
                                class="form-select customer_select">
                                <option value="">Select Customer</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Choose Journal --}}

        {{-- @if ($createOdooInvoiceFlag) --}}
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
        {{-- @endif --}}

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
                                            fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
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
                    <div class="col-12">
                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                            How would you like customer to pay:
                        </label>
                        <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                            <li class="mx-md-3">
                                <div class="form-check form-check-inline">
                                    <input style="cursor: pointer;" id="offer_net_terms_select" class="form-check-input"
                                        type="radio" value="net-terms" {{ $payment_offer=='net-terms' ? 'checked' : ''
                                        }} name="payment_offer" wire:click="setPaymentOffer('net-terms')">
                                    <label for="offer_net_terms_select"
                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                        Offer Net Terms
                                    </label>
                                </div>
                            </li>
                            <li class="mx-md-3">
                                <div class="form-check form-check-inline">
                                    <input style="cursor: pointer;" id="offer_direct_payment_select"
                                        class="form-check-input" type="radio" value="net-terms"
                                        {{$payment_offer=='direct-payment' ? 'checked' : '' }} name="payment_offer"
                                        wire:click="setPaymentOffer('direct-payment')">
                                    <label for="offer_direct_payment_select"
                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                        Offer Direct payment
                                    </label>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>

                @if($payment_offer == 'net-terms')
                <div class="w-100">
                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                        Please select terms you want customer to opt for in financing:
                    </label>
                    <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                        @if(($lead_time < 30 && $lead_time_unit=='days' ) || ($lead_time < 4 && $lead_time_unit=='weeks'
                            )) <li class="mx-md-3">
                            <div class="form-check">
                                <input id="30_days" style="cursor: pointer" class="form-check-input" type="checkbox"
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
                                $lead_time_unit=='days' ) || ($lead_time < 2 && $lead_time_unit=='months' )) <li
                                class="mx-md-3">
                                <div class="form-check">
                                    <input id="60_days" style="cursor: pointer" class="form-check-input" type="checkbox"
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
                                    $lead_time_unit=='days' ) || ($lead_time < 3 && $lead_time_unit=='months' )) <li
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
                        @if (($is_check_30_days || $is_check_60_days || $is_check_90_days) && $payment_offer ==
                        'net-terms')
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
                                        <input style="cursor: pointer;" class="form-check-input" type="radio" value="0"
                                            name="is_merchant_days" wire:model="is_merchant_fee_days">
                                        <label style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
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
                            <div class="col-12" x-data="{ showTax: @entangle('line_items.' . $key . '.include_tax') }">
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
                                                    stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
                                                    stroke-linejoin="round" />
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                    <div>
                                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                            Product
                                                        </label>
                                                        <select class="form-select product_select"
                                                            data-key="{{ $key }}">
                                                            <option value="">Select Product</option>
                                                            @foreach ($filteredProducts[$key] ?? [] as $product)
                                                            <option value="{{ $product['id'] }}">
                                                                {{ $product['name'] }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                    <label style="font-size: 14px; font-weight: 600; color:#344054"
                                                        for="annual_revenue">
                                                        Price per Item
                                                    </label>
                                                    <div class="input-group">
                                                        <span class="input-group-text">
                                                            $
                                                        </span>
                                                        <input type="text" inputmode="numeric"
                                                            class="form-control br-left-0" placeholder="Price per Item"
                                                            wire:model="line_items.{{ $key }}.price"
                                                            @if($createOdooInvoiceFlag) disabled @endif>
                                                    </div>
                                                </div>
                                                @if (!$createOdooInvoiceFlag)
                                                @error('line_items.' . $key . '.price')
                                                <span class="invalid-feedback mt-1">This field required</span>
                                                @enderror
                                                @endif
                                            </div>
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                        Quantity
                                                    </label>
                                                    <input wire:model="line_items.{{ $key }}.qty" class="form-control"
                                                        min="1" type="text" inputmode="numeric" placeholder="0"
                                                        pattern="[0-9]+">
                                                </div>
                                                @error('line_items.' . $key . '.qty')
                                                <span class="invalid-feedback mt-1">This field required</span>
                                                @enderror
                                            </div>
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group">
                                                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                        Description
                                                    </label>
                                                    <input wire:model="line_items.{{ $key }}.description"
                                                        class="form-control" type="text"
                                                        placeholder="Enter product description..."
                                                        @if($createOdooInvoiceFlag) disabled @endif>
                                                </div>
                                                @error('line_items.' . $key . '.description')
                                                <span class="invalid-feedback mt-1">This field required</span>
                                                @enderror
                                            </div>
                                            @if ($createOdooInvoiceFlag)
                                            <div class="col-lg-3 mb-3">
                                                <div class="form-group" wire:ignore>
                                                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                        Account
                                                    </label>
                                                    <select wire:model="line_items.{{ $key }}.account_id"
                                                        class="form-select account-select" data-key="{{ $key }}">
                                                        <option value="">Select Account</option>
                                                        @foreach ($accounts as $account)
                                                        <option value="{{ $account['id'] }}">
                                                            {{ $account['display_name'] }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                @error('line_items.' . $key . '.tax_id')
                                                <span class="invalid-feedback mt-1">This field required</span>
                                                @enderror
                                            </div>
                                            <div class="col-lg-3 mb-3" x-show="showTax">
                                                <div class="form-group">
                                                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                        Tax
                                                    </label>
                                                    <select wire:model="line_items.{{ $key }}.tax_id"
                                                        class="form-select">
                                                        <option value="">Select Tax</option>
                                                        @foreach ($taxes as $tax)
                                                        <option value="{{ $tax['id'] }}">
                                                            {{ $tax['name'] }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                @error('line_items.' . $key . '.tax_id')
                                                <span class="invalid-feedback mt-1">This field required</span>
                                                @enderror
                                            </div>
                                            @endif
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
                                        stroke-linejoin="round" />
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
                                            stroke-linecap="round" stroke-linejoin="round" />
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
                                <input type="text" placeholder="0" inputmode="numeric" wire:model="tax_amount"
                                    class="form-control br-left-0" aria-label="Text input with dropdown button">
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
                                            stroke-linecap="round" stroke-linejoin="round" />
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
                                <input type="text" placeholder="0" inputmode="numeric" wire:model="discount_amount"
                                    class="form-control br-left-0" aria-label="Text input with dropdown button">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        {{-- Submit & Back Button --}}

        <div
            class="w-100 d-flex justify-content-center gap-3 justify-content-md-end align-items-center flex-md-row flex-col">
            <a class="col-12 text-center col-md-auto invoice-reject-button" href="{{ route('invoices.index') }}">
                Back
            </a>
            <button class="col-12 col-md-auto invoice-accept-button" type="submit">
                Preview & Send Invoice
            </button>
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
        $('.customer_select').select2({
            ajax: {
                url: '{{ route('api.get.company.odoo.customer') }}', // The Livewire route for dynamic search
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
                            text: item.id + ' - ' + item.name + ' (' + item.email + ')'
                        };
                    });
                    return {
                        results: results
                    };
                },
                cache: true
            },
        });

        $('.customer_select').on('change', function () {
            $wire.set('chosen_customer', $(this).val());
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
                            text:  item.name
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


            $('.product_select,.account-select').select2({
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

        }, 2000);

    });

    $wire.on('openModal', function () {
        setTimeout(() => {
            var myModal = new bootstrap.Modal(document.getElementById('staticBackdrop'));
            myModal.show();
        }, 2000);
    });
</script>
@endscript
