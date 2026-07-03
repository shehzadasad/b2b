<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\UserQuickbookConnect;
use App\Traits\QuickbookConnect;
use App\Models\QBDatabaseModels\QuickbookCustomer;
use App\Models\MerchantCustomer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MerchantConfiguration;
use App\Traits\CustomerIo;
new #[Layout('layouts.app')] class extends Component {
    use QuickbookConnect,CustomerIo;
    public $user;
    public $company;
    public bool $is_check_30_days = false;
    public bool $is_check_60_days = false;
    public bool $is_check_90_days = false;
    public $is_merchant_fee_days;
    public $line_items = [];
    public $invoice;
    public $invoiceJson;
    public $discount_amount = 0;
    public $tax_amount = 0;
    public $discountType = '$';
    public $taxType = '%';
    public $direct_payment_fee_by = 'customer';
    public $payment_offer;
    public $rainforestAndOatfi = [];
    public $due_date;
    public $new_email;
    public $is_default_design_selected = true;
    public $po_number;
    public $lead_time;
    public $lead_time_unit = 'days';
    public $taxArray = [];
    public $discount_value = 0;
    public $discount_actual_amount = 0;
    public $customer;
    public function mount($id)
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->rainforestAndOatfi = rainForstAndOAtfiConnect($this->company->id);
        if (!$this->rainforestAndOatfi['rainforest'] && !$this->rainforestAndOatfi['oatfi']) {
            $this->payment_offer = null;
        }
        if ($this->rainforestAndOatfi['rainforest']) {
            $this->payment_offer = 'direct-payment';
        }
        if ($this->rainforestAndOatfi['oatfi']) {
            $this->payment_offer = 'net-terms';
        }
        $id = decrypt($id);
        $this->invoice = QuickbookInvoice::where('id', $id)->first(); 
        if ($this->invoice) {
            $this->new_email = $this->invoice->bill_email;
            $this->customer = $this->invoice->customer_ref;

            $this->invoiceJson = json_decode($this->invoice->json_data);
            $this->due_date = $this->invoiceJson->DueDate;
            $this->description = $this->invoiceJson->PrivateNote; 
            foreach ($this->invoiceJson->Line as $item) {
                if ($item && isset($item->DetailType) && $item->DetailType == 'SalesItemLineDetail' && isset($item->SalesItemLineDetail->ItemRef)) {
                // if ($item->DetailType == 'SalesItemLineDetail' && isset($item->SalesItemLineDetail->ItemRef)) {
                    $itemRef = $item->SalesItemLineDetail->ItemRef;

                    $quickbookItem = \App\Models\QBDatabaseModels\QuickbookItem::where('qb_item_id', $itemRef)
                        ->where('user_id', $this->user->id)
                        ->first();

                    $name = $quickbookItem ? $quickbookItem->name : 'Unknown Item';
                    $includeTax = isset($item->SalesItemLineDetail->TaxCodeRef) && $item->SalesItemLineDetail->TaxCodeRef == 'TAX';

                    $this->line_items[] = [
                        'id' => $quickbookItem->qb_item_id ?? 0,
                        'qb_db_item_id' => $quickbookItem->id ?? 0,
                        'name' => $name,
                        'description' => $item->Description,
                        'include_tax' => $includeTax,
                        'price' => $item->SalesItemLineDetail->UnitPrice ?? 0,
                        'qty' => $item->SalesItemLineDetail->Qty ?? 0,
                    ];
                }
            }
            }
            $financingTerms = json_decode($this->invoice->financing_terms, true);

            if (isset($financingTerms['is_check_30_days'])) {
                $this->is_check_30_days = $financingTerms['is_check_30_days'];
            }

            if (isset($financingTerms['is_check_60_days'])) {
                $this->is_check_60_days = $financingTerms['is_check_60_days'];
            }

            if (isset($financingTerms['is_check_90_days'])) {
                $this->is_check_90_days = $financingTerms['is_check_90_days'];
            }
            $this->direct_payment_fee_by = $this->invoice->direct_pay;
            $this->is_merchant_fee_days = $this->invoice->financing_fees;
            $this->payment_offer = $this->invoice->payment_offer;
            $this->tax_amount = $this->invoiceJson->TxnTaxDetail->TotalTax;

            $discountLine = collect($this->invoiceJson->Line)->firstWhere('DetailType', 'DiscountLineDetail');
                if ($discountLine && isset($discountLine->DiscountLineDetail)) {
                $discountDetail = $discountLine->DiscountLineDetail;
                $this->discountType = $discountDetail->PercentBased ? '%' : '$';
                $this->discount_value = $this->discountType == '%' ? $discountDetail->DiscountPercent : ($discountLine->Amount ?? 0);
                if ($this->discountType == '%') {
                    $this->discount_amount = $discountDetail->DiscountPercent;
                } else {
                    $this->discount_amount = $discountLine->Amount;
                } 
                $this->discount_actual_amount = $discountLine->Amount;
            }
        }
    
    public function setPaymentOffer($offer)
    {
        $this->payment_offer = $offer;
    }
    public function saveAndUpdate()
    {
        try {
            $updatedFinancingTerms = json_encode([
                'is_check_30_days' => $this->is_check_30_days,
                'is_check_60_days' => $this->is_check_60_days,
                'is_check_90_days' => $this->is_check_90_days,
            ]);
            $updated = QuickbookInvoice::where('id', $this->invoice->id)->update([
                'payment_offer' => $this->payment_offer,
                'financing_terms' => $updatedFinancingTerms,
                'direct_pay' => $this->direct_payment_fee_by,
                'financing_fees' => $this->is_merchant_fee_days,
            ]);
            if ($updated) {
                $this->dispatch('alert_pop', 'success', 'Invoice updated successfully!');
            } else {
                $this->dispatch('alert_pop', 'error', 'No changes were made to the invoice.');
            }
        } catch (\Exception $e) {
            Log::info('Error in save and update : ' . $e->getMessage() . ' in file: ' . $e->getFile() . ' on line: ' . $e->getLine());
            $this->dispatch('alert_pop', 'error', 'An error occurred: ' . $e->getMessage());
        }
    }
    public function saveAndSend()
    { 
        try {
            $configuration_values = MerchantConfiguration::where('company_id', $this->company->id)->first();
            $updatedFinancingTerms = json_encode([
                'is_check_30_days' => $this->is_check_30_days,
                'is_check_60_days' => $this->is_check_60_days,
                'is_check_90_days' => $this->is_check_90_days,
            ]);

            $terms = 'Due on receipt';

            $updated = QuickbookInvoice::where('id', $this->invoice->id)->update([
                'payment_offer' => $this->payment_offer,
                'financing_terms' => $updatedFinancingTerms,
                'direct_pay' => $this->direct_payment_fee_by,
                'financing_fees' => $this->is_merchant_fee_days,
            ]);
            if (!$updated) {
                $this->dispatch('alert_pop', 'error', 'Invoice update failed.');
                return;
            }

            $quickbookConfiguration = UserQuickbookConnect::where('company_id', $this->company->id)
                ->where('user_id', $this->user->id)
                ->first();

            if (!$quickbookConfiguration) {
                $this->dispatch('alert_pop', 'error', 'QuickBooks configuration not found for this user.');
                return;
            }
        } catch (\Exception $e) {
            Log::info('Error Message: ' . $e->getMessage() . ' in file: ' . $e->getFile() . ' on line: ' . $e->getLine());
            $this->dispatch('alert_pop', 'error', 'An error occurred: ' . $e->getMessage());
        }

        try {
            $selected_customer = null;
            $selected_company = null;
            $userFind = null;
            $jsondata = json_decode($this->invoice->json_data); 
            $qbCustomer = QuickbookCustomer::where('email', $this->invoice->bill_email)->first();
            $userFind = User::where('email', $qbCustomer['email'])->first(); 
            if ($userFind) {
                $selected_customer = $userFind;
                $selected_company = $selected_customer->company();
                $association = MerchantCustomer::where('customer_user_id', $userFind->id)
                    ->where('company_id', $this->company->id)
                    ->where('status', 1)
                    ->first();  
                if (!$association) {
                    $this->newCustomer();
                    return redirect(route('invoices.pending'));
                }
            }
             else {
               $this->new_email = $qbCustomer['email'];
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
                $new->description = $jsondata->PrivateNote;
                $new->due_date = $this->due_date;
                $new->type = $this->payment_offer;

                if (!$this->is_default_design_selected) {
                    $company = $this->company;
                    if ($company->invoice_template) {
                        if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                            $new->invoice_template_json = $company->invoice_template->jsonData;
                        }
                    }
                } elseif ($this->company->company_logo) {
                    /* for custom company logo */
                    $data = [
                        'logo_url' => $this->company->company_logo,
                        'accent_color' => '#FF007A',
                        'is_white_label' => false,
                    ];
                    $new->invoice_template_json = json_encode($data);
                } else {
                    $data = [
                        'accent_color' => '#FF007A',
                        'logo_url' => url('/assets/img/brand/qp.png'),
                        'is_white_label' => false,
                    ];

                    $new->invoice_template_json = json_encode($data);
                }
                $new->offered_package_json_data = $updatedFinancingTerms;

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
                        $invoice_item->customer_user_id = $selected_customer->id;
                        $invoice_item->customer_company_id = $selected_company->id;
                        $invoice_item->invoice_id = $new->id;
                        $product = \App\Models\QBDatabaseModels\QuickbookItem::where('id', $item['qb_db_item_id'])->first();
                        if ($product) {
                            $invoice_item->name = $product['name'];
                            $invoice_item->price = $item['price'];
                            $invoice_item->description = $product['description'];
                            $invoice_item->quickbook_item_id = $product['qb_item_id'];
                            $invoice_item->is_taxable = $item['include_tax'] ?? 0;
                            if ($item['include_tax']) {
                               $invoice_item->quickbook_tax_id = $this->invoiceJson->TxnTaxDetail->TxnTaxCodeRef ?? 0;
                            } 
                        }
                        $invoice_item->qty = $item['qty']; 
                       $invoice_item->save();
                    }
                }

                $total = $this->invoiceJson->TotalAmt;
                $new->total_amount = round($total, 2);
                if ($this->is_merchant_fee_days > 0) {
                    $new->merchant_to_pay_finance_fee_duration = $this->is_merchant_fee_days;
                }
                
                $new->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                $new->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];
                $new->invoice_destination = 'quick_book'; 
                $new->save(); 
                $registerUrl =   url('/invoice/payment/' . $new->uuid);
                $new->payment_link = $registerUrl;
                $new->save();
                
                /*
                 * save data in fee configuration
                 * */
                $total_tax = $this->tax_amount ?? 0; 
                if ($total_tax > 0) {
                    $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newfeeConfig->invoice_id = $new->id;
                    $newfeeConfig->title = 'Product Tax';
                    $newfeeConfig->amount = $total_tax;
                    $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];
                    /* invoice_item_id*/  
                    $newfeeConfig->save();
                }
                
                if ($this->discount_amount > 0) {
                    $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newfeeConfig->invoice_id = $new->id;
                    $newfeeConfig->title = 'Discount';
                    $newfeeConfig->amount = $this->discount_actual_amount ?? 0;
                    $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount'];
                    $newfeeConfig->applied_as = $this->discountType ?? '';
                    $newfeeConfig->value = $this->discount_amount ?? 0; 
                    $newfeeConfig->save();
                }
               
                $new->quickbook_invoice_id = $this->invoice->quickbook_invoice_id;
                QuickbookInvoice::where('quickbook_invoice_id', $this->invoice->quickbook_invoice_id)->update([
                    'harvv_invoice_id' => $new->id,
                    'harvv_invoice_type' => 'Invoice',
                    'email_status' => 'Sent',
                ]);
                $quickbook_configuration = UserQuickbookConnect::where('company_id', $this->company->id)
                    ->where('user_id', $this->user->id)
                    ->first();

                $invoiceData = [
                    'CustomerMemo' => url('/invoice/payment/' . $new->uuid),
                    'SalesTermRef' => [
                        'value' => $this->getSalesTermIdOrAllTerms($quickbook_configuration->mID, 'Due on receipt'),
                        'name' => 'Due on receipt',
                    ],
                ];
                $response = $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                if ($response) {
                    $merchantConfig = MerchantConfiguration::where('company_id', $this->company->id)->first();
                    if ($merchantConfig->email_config == 'quickbook') {
                        $invoiceData = [
                            'EmailStatus' => 'EmailSent',
                        ];
                        $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                    } elseif ($merchantConfig->email_config == 'harvv') {
                        try {
                            $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $new->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $new->payment_link,
                            'buyer_company_name' => $selected_company->company_name
                            ];

                            $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                        } catch (\Exception $exception) {
                            Log::error('Error while tracking info in harvv edit draft customer.io - ' . $exception->getMessage());
                        }
                    } elseif ($merchantConfig->email_config == 'both') {
                        $invoiceData = [
                            'EmailStatus' => 'EmailSent',
                        ];
                        $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                        try {
                            $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $new->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $new->payment_link,
                            'buyer_company_name' => $selected_company->company_name];

                            $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                        } catch (\Exception $exception) {
                            Log::error('Error while tracking info in both edit draft customer.io - ' . $exception->getMessage());
                        }
                    }
                }
                notify()->success('Information added successfully');
                try {
                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $new->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $new->payment_link,
                    'buyer_company_name' => $selected_company->company_name];

                    $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                } catch (\Exception $exception) {
                    Log::error('Error while tracking info in edit draft customer.io - ' . $exception->getMessage());
                }
                return redirect(route('invoices.index'));
            }
        } catch (\Exception $exception) {
            Log::error('Got an error while creating invoice - ' . $exception->getMessage() . ' on line - ' . $exception->getLine());
            $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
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
                $jsondata = json_decode($this->invoice->json_data);
                $data['description'] = $jsondata->PrivateNote;
                $data['due_date'] = $this->due_date;
                $data['type'] = $this->payment_offer;

                $total = 0;
                $item_arra = [];
                $total_tax = 0;
              
                if (sizeof($this->line_items) > 0) {
                    foreach ($this->line_items as $item) {
                        $product = \App\Models\QBDatabaseModels\QuickbookItem::where('id', $item['qb_db_item_id'])->first();
                        $innerItem = [];
                        $innerItem['name'] = $product['name'];
                        $innerItem['price'] = $item['price'];
                        $innerItem['include_tax'] = $item['include_tax'];
                        $innerItem['qty'] = $item['qty'];
                        $innerItem['quickbook_item_id'] = $product['qb_item_id'];
                        $innerItem['description'] = $item['description'];
                        if ($innerItem['include_tax']) {
                            if (is_array($this->invoiceJson->TxnTaxDetail->TaxLine)) {
                                $innerItem['tax_id'] = $this->invoiceJson->TxnTaxDetail->TaxLine[0]->TaxLineDetail->TaxRateRef ?? 0;
                                $innerItem['tax_amount'] = $this->invoiceJson->TxnTaxDetail->TaxLine[0]->Amount ?? 0;
                            } else {
                                $innerItem['tax_id'] = $this->invoiceJson->TxnTaxDetail->TaxLine->TaxLineDetail->TaxRateRef ?? 0;
                                $innerItem['tax_amount'] = $this->invoiceJson->TxnTaxDetail->TaxLine->Amount ?? 0;
                            }
                            $innerItem['tax_amount_type'] = '%';
                        }
                        $item_arra[] = $innerItem;
                    }
                }
              
                $data['items'] = $item_arra;
                $data['discount'] = [
                    'type' => $this->discountType, 
                    'value' => $this->discount_value,
                    'amount' => $this->discount_actual_amount,
                ];
 
                $data['tax'] = [ 
                    'type' => '%' /* need to choose */,
                    'value' => $this->invoiceJson->TxnTaxDetail->TaxLine->TaxLineDetail->TaxPercent ?? 0, // should be tax_amount here - need to consult MU
                    'amount' => $this->invoiceJson->TxnTaxDetail->TotalTax,
                ];
               
                $total = $this->invoiceJson->TotalAmt;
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
                    $newInvoice->json_data = json_encode($data);
                    if (!$this->is_default_design_selected) {
                        $company = $this->company;
                        if ($company->invoice_template) {
                            if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                            }
                        }
                    } elseif ($this->company->company_logo) {
                        /* for custom company logo */
                        $data = [
                            'logo_url' => $this->company->company_logo,
                            'accent_color' => '#FF007A',
                            'is_white_label' => false,
                        ];
                        $newInvoice->invoice_template_json = json_encode($data);
                    } else {
                        $data = [
                            'accent_color' => '#FF007A',
                            'logo_url' => url('/assets/img/brand/qp.png'),
                            'is_white_label' => false,
                        ];

                        $newInvoice->invoice_template_json = json_encode($data);
                    }

                    if (!empty($this->po_number) && !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                        $newInvoice->po_number = $this->po_number;
                        $newInvoice->lead_time = $this->lead_time;
                        $newInvoice->lead_time_unit = $this->lead_time_unit;
                    }
                    $newInvoice->save();
                    $registerUrl =  url('/invoice/payment/' . $newInvoice->uuid . '/pending');

                    $newInvoice->payment_link = $registerUrl;
                    $newInvoice->invoice_destination = 'quick_book';
                    $newInvoice->quickbook_invoice_id = $this->invoice->quickbook_invoice_id;
                    $newInvoice->save();
                    QuickbookInvoice::where('quickbook_invoice_id', $this->invoice->quickbook_invoice_id)->update([
                        'harvv_invoice_id' => $newInvoice->id,
                        'harvv_invoice_type' => 'PendingInvoice',
                        'email_status' => 'Sent',
                    ]);
                    $quickbook_configuration = UserQuickbookConnect::where('company_id', $this->company->id)
                        ->where('user_id', $this->user->id)
                        ->first();

                    $invoiceData = [
                        'CustomerMemo' => url('/invoice/payment/' . $newInvoice->uuid . '/pending'),
                        'SalesTermRef' => [
                            'value' => $this->getSalesTermIdOrAllTerms($quickbook_configuration->mID, 'Due on receipt'),
                            'name' => 'Due on receipt',
                        ],
                    ];
                    $response = $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                    if ($response) {
                        $merchantConfig = MerchantConfiguration::where('company_id', $this->company->id)->first();
                        if ($merchantConfig->email_config == 'quickbook') {
                            $invoiceData = [
                                'EmailStatus' => 'EmailSent',
                            ];
                            $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                        } elseif ($merchantConfig->email_config == 'harvv') {
                            try {
                                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $newInvoice->payment_link];

                                $customerIoResponse = $this->trackEvent($this->user->id, 'pending_invoice_created', $attributesArray);
                            } catch (\Exception $exception) {
                                Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                            }
                        } elseif ($merchantConfig->email_config == 'both') {
                            $invoiceData = [
                                'EmailStatus' => 'EmailSent',
                            ];
                            $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                            try {
                                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $newInvoice->payment_link];

                                $customerIoResponse = $this->trackEvent($this->user->id, 'pending_invoice_created', $attributesArray);
                            } catch (\Exception $exception) {
                                Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                            }
                        }
                    }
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
                        $newInvoice->type = $this->payment_offer;
                        if (!$this->is_default_design_selected) {
                            $company = $this->company;
                            if ($company->invoice_template) {
                                if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                    $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                                }
                            }
                        } elseif ($this->company->company_logo) {
                            /* for custom company logo */
                            $data = [
                                'logo_url' => $this->company->company_logo,
                                'accent_color' => '#FF007A',
                                'is_white_label' => false,
                            ];
                            $newInvoice->invoice_template_json = json_encode($data);
                        } else {
                            $data = [
                                'accent_color' => '#FF007A',
                                'logo_url' => url('/assets/img/brand/qp.png'),
                                'is_white_label' => false,
                            ];

                            $newInvoice->invoice_template_json = json_encode($data);
                        }
                        if (!empty($this->po_number) && !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                            $newInvoice->po_number = $this->po_number;
                            $newInvoice->lead_time = $this->lead_time;
                            $newInvoice->lead_time_unit = $this->lead_time_unit;
                        }
                        $newInvoice->save();
                        $registerUrl =  url('/invoice/payment/' . $newInvoice->uuid . '/pending');

                        $newInvoice->payment_link = $registerUrl;
                        $newInvoice->invoice_destination = 'quick_book';
                        $newInvoice->quickbook_invoice_id = $this->invoice->quickbook_invoice_id;
                        $newInvoice->save();
                        QuickbookInvoice::where('quickbook_invoice_id', $this->invoice->quickbook_invoice_id)->update([
                            'harvv_invoice_id' => $newInvoice->id,
                            'harvv_invoice_type' => 'PendingInvoice',
                            'email_status' => 'Sent',
                        ]);
                        $quickbook_configuration = UserQuickbookConnect::where('company_id', $this->company->id)
                            ->where('user_id', $this->user->id)
                            ->first();

                        $invoiceData = [
                            'CustomerMemo' => url('/invoice/payment/' . $newInvoice->uuid . '/pending'),
                            'SalesTermRef' => [
                                'value' => $this->getSalesTermIdOrAllTerms($quickbook_configuration->mID, 'Due on receipt'),
                                'name' => 'Due on receipt',
                            ],
                        ];
                        $response = $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                        if ($response) {
                            $merchantConfig = MerchantConfiguration::where('company_id', $this->company->id)->first();
                            if ($merchantConfig->email_config == 'quickbook') {
                                $invoiceData = [
                                    'EmailStatus' => 'EmailSent',
                                ];
                                $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                            } elseif ($merchantConfig->email_config == 'harvv') {
                                try {
                                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $newInvoice->payment_link];

                                    $customerIoResponse = $this->trackEvent($this->user->id, 'pending_invoice_created', $attributesArray);
                                } catch (\Exception $exception) {
                                    Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                                }
                            } elseif ($merchantConfig->email_config == 'both') {
                                $invoiceData = [
                                    'EmailStatus' => 'EmailSent',
                                ];
                                $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                                try {
                                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $newInvoice->payment_link];

                                    $customerIoResponse = $this->trackEvent($this->user->id, 'pending_invoice_created', $attributesArray);
                                } catch (\Exception $exception) {
                                    Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                                }
                            }
                        }
                        $result = createPendingInvoiceOnCusIO($newInvoice->id);
                        notify()->success('Invoice added successfully');

                        return redirect(route('invoices.pending'));
                    }
                }
            });
        } catch (\Exception $exception) {
            Log::error('Got an error while creating invoice - ' . $exception->getMessage());
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }
};
?>

<div>
    @include('layouts.includes.loader')
    {!! generateBreadcrumb(
    [['name' => 'Invoices', 'url' => '#'], ['name' => 'Link QBO Invoices', 'url' => 'invoices.draft-invoices']],
    3,
    ) !!}
    <div class="w-100">
        <div class="w-100">
            <div class="card border-0">
                <div class="card-header border-0">
                    <div class="w-100">
                        <div
                            class="w-100 gap-3 d-flex justify-content-center justify-content-md-between align-items-center flex-col flex-md-row">
                            <h2 class="w-100 text-md-start text-center"
                                style="font-size: 30px;  font-style: normal; font-weight: 600; color:#101828">
                                Edit/Link QBO Invoice
                            </h2>
                            <a href="{{ route('invoices.draft-invoices') }}"
                                class="col-md-auto col-12 d-flex justify-content-center gap-2 align-items-center invoice-reject-button">
                                <div>
                                    Back
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-12 px-3">
                    <div class="col-12 d-flex justify-content-center align-items-center flex-col gap-3">
                        <form class="col-12 d-flex justify-content-center gap-4 align-items-center flex-col">

                            {{-- Choose Customer --}}

                            <div class="w-100 co-main-wrapper">
                                <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                                    Choose Customer
                                </div>
                                <div class="w-100 co-main-content-wrapper">
                                    <div class="col-12 d-flex justify-content-center gap-2 flex-col align-items-center">
                                        <div class="col-12">
                                            <div class="w-100 form-group">
                                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                    Customer
                                                </label>
                                                {!! textInputWithoutlabel(
                                                'Select Customer',
                                                'customer',
                                                false,
                                                null,
                                                'text',
                                                null,
                                                $this->invoice->customer_ref,
                                                ['readonly' => 'readonly'],
                                                ) !!}
                                            </div>
                                        </div>
                                        <div class="col-12">
                                            <div class="w-100 form-group">
                                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                    Email
                                                </label>
                                                {!! textInputWithoutlabel('Email', 'new_email', false, null, 'email',
                                                null, $this->invoice->bill_email, [
                                                'readonly' => 'readonly',
                                                ]) !!}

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
                                                <textarea class="form-control" name="description" rows="4"
                                                    readonly>{{ $this->invoiceJson->PrivateNote ?? '' }}</textarea>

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
                                                        <span class="input-group-text"><svg
                                                                class="icon icon-xs text-gray-600" fill="currentColor"
                                                                viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                                                <path fill-rule="evenodd"
                                                                    d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                                                                    clip-rule="evenodd"></path>
                                                            </svg>
                                                        </span>
                                                        <input class="form-control br-left-0" type="date" readonly
                                                            placeholder="dd/mm/yyyy" wire:model="due_date"
                                                            value="{{ isset($this->due_date) ? \Carbon\Carbon::parse($this->due_date)->format('Y-m-d') : '' }}">

                                                    </div>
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
                                    class="col-12 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col flex-md-row">
                                    <div class="w-100">
                                        <div class="col-12">
                                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                How would you like customer to pay:
                                            </label>
                                            @if (!$rainforestAndOatfi['rainforest'] && !$rainforestAndOatfi['oatfi'])
                                            <div class="alert alert-primary bg-info text-white" role="alert">
                                                You have to connect Rainforest and Oatfi to use this feature.
                                            </div>
                                            @endif
                                            <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                                                <li class="mx-md-3">
                                                    <div class=" form-check form-check-inline">
                                                        <input style="cursor: pointer;" id="offer_net_terms_select"
                                                            class="form-check-input" type="radio" value="net-terms" {{
                                                            !$rainforestAndOatfi['oatfi'] ? 'disabled' : '' }} {{
                                                            $this->payment_offer == 'net-terms' ? 'checked' : '' }}
                                                        wire:click="setPaymentOffer('net-terms')"
                                                        name="payment_offer">
                                                        <label for="offer_net_terms_select"
                                                            style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                            Offer Net Terms {!! !$rainforestAndOatfi['oatfi'] ? '<span
                                                                class="text-danger">(Not Enabled)</span>' : '' !!}
                                                        </label>
                                                    </div>
                                                </li>
                                                @if ($rainforestAndOatfi['direct_payment'])
                                                <li>
                                                    <div class="form-check form-check-inline">
                                                        <input style="cursor: pointer;" id="offer_direct_payment_select"
                                                            class="form-check-input" type="radio" {{
                                                            !$rainforestAndOatfi['rainforest'] ? 'disabled' : '' }} {{
                                                            $this->payment_offer == 'direct-payment' ? 'checked' : '' }}
                                                        wire:click="setPaymentOffer('direct-payment')"
                                                        value="direct-payment" name="payment_offer">
                                                        <label for="offer_direct_payment_select"
                                                            style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                            Offer Direct payment {!! !$rainforestAndOatfi['rainforest']
                                                            ? '<span class="text-danger">(Not Enabled)</span>' : '' !!}
                                                        </label>
                                                    </div>
                                                </li>
                                                @endif
                                                @if ($rainforestAndOatfi['rainforest'] && $rainforestAndOatfi['oatfi'])
                                                <li>
                                                    <div class="form-check form-check-inline">
                                                        <input style="cursor: pointer;"
                                                            id="offer_direct_payment_net_terms_select"
                                                            class="form-check-input" type="radio" value="both"
                                                            wire:click="setPaymentOffer('both')" {{ $this->payment_offer
                                                        == 'both' ? 'checked' : '' }}
                                                        name="payment_offer">
                                                        <label for="offer_direct_payment_net_terms_select"
                                                            style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                            Offer Direct payment/Net Terms
                                                        </label>
                                                    </div>
                                                </li>
                                                @endif
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="w-100">
                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                            Please select terms you want customer to opt for in financing:
                                        </label>
                                        <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">

                                            <li class="mx-md-3">
                                                <div class="form-check">
                                                    <input id="30_days" style="cursor: pointer" class="form-check-input"
                                                        type="checkbox" value="" wire:model.live="is_check_30_days">
                                                    <label for="30_days"
                                                        style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                                        class="form-check-label">
                                                        30 Days
                                                    </label>
                                                </div>
                                            </li>

                                            <li class="mx-md-3">
                                                <div class="form-check">
                                                    <input id="60_days" style="cursor: pointer" class="form-check-input"
                                                        type="checkbox" value="" wire:model.live="is_check_60_days">
                                                    <label for="60_days"
                                                        style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                        class="form-check-label">
                                                        60 Days
                                                    </label>
                                                </div>
                                            </li>

                                            <li class="mx-md-3">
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
                                        </ul>
                                    </div>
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
                                            class="col-12 d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                                            <div class="w-100">
                                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                    Who will pay financing fees in case of direct payment:
                                                </label>
                                                <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                                                    <li class="mx-md-3">
                                                        <div class="form-check form-check-inline">
                                                            <input style="cursor: pointer;"
                                                                id="direct_payment_fee_by_customer"
                                                                class="form-check-input" type="radio" value="customer"
                                                                wire:model="direct_payment_fee_by"
                                                                name="direct_payment_fee_by" {{
                                                                $direct_payment_fee_by=='customer' ? 'checked' : '' }}>
                                                            <label for="direct_payment_fee_by_customer"
                                                                style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                                Buyer Covers Fees
                                                            </label>
                                                        </div>
                                                    </li>
                                                    <li class="mx-md-3">
                                                        <div class="form-check form-check-inline">
                                                            <input style="cursor: pointer;"
                                                                id="direct_payment_fee_by_merchant"
                                                                wire:model="direct_payment_fee_by"
                                                                class="form-check-input" type="radio" value="merchant"
                                                                {{ $direct_payment_fee_by=='merchant' ? 'checked' : ''
                                                                }} name="direct_payment_fee_by">
                                                            <label for="direct_payment_fee_by_merchant"
                                                                style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                                I Cover Fees
                                                            </label>
                                                        </div>
                                                    </li>
                                                </ul>
                                            </div>

                                            <div class="w-100">
                                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                                    Please select financing fees you want to pay:
                                                </label>
                                                <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">

                                                    <li class="mx-md-3">
                                                        <div class="form-check">
                                                            <input style="cursor: pointer;" id="30_days_d"
                                                                class="form-check-input" type="radio" value="30"
                                                                name="is_merchant_days"
                                                                wire:model="is_merchant_fee_days">
                                                            <label for="30_days_d"
                                                                style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                                class="form-check-label">
                                                                30 Days
                                                            </label>
                                                        </div>
                                                    </li>

                                                    <li class="mx-md-3">
                                                        <div class="form-check">
                                                            <input style="cursor: pointer;" id="60_days_d"
                                                                class="form-check-input" type="radio"
                                                                wire:model="is_merchant_fee_days" value="60"
                                                                name="is_merchant_days">
                                                            <label for="60_days_d"
                                                                style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                                class="form-check-label">
                                                                60 Days
                                                            </label>
                                                        </div>
                                                    </li>

                                                    <li class="mx-md-3">
                                                        <div class="form-check">
                                                            <input style="cursor: pointer;" id="90_days_d"
                                                                class="form-check-input" type="radio"
                                                                wire:model="is_merchant_fee_days" value="90"
                                                                name="is_merchant_days">
                                                            <label for="90_days_d"
                                                                style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                                class="form-check-label">
                                                                90 Days
                                                            </label>
                                                        </div>
                                                    </li>
                                                    @if ($user->is_none_allowed)
                                                    <li class="mx-md-3">
                                                        <div class="form-check">
                                                            <input id="form-check-label-none" style="cursor: pointer;"
                                                                class="form-check-input" type="radio"
                                                                wire:model="is_merchant_fee_days" value="0"
                                                                name="is_merchant_days">
                                                            <label for="form-check-label-none"
                                                                style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                                class="form-check-label">
                                                                None
                                                            </label>
                                                        </div>
                                                    </li>
                                                    @endif
                                                </ul>
                                            </div>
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
                                        <div
                                            class="col-12 d-flex gap-2 gap-md-3 justify-content-center align-items-center flex-col">
                                            @if ($line_items)
                                            <div
                                                class="w-100 d-flex justify-content-center align-items-center flex-col gap-2 gap-md-3">
                                                @foreach ($line_items as $key => $row)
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
                                                                    <div class="form-group">

                                                                        <label
                                                                            style="font-size: 14px; font-weight: 600; color:#344054">Name</label>
                                                                        <input wire:model="line_items.{{ $key }}.name"
                                                                            readonly class="form-control"
                                                                            placeholder="Enter Product Name">
                                                                        @error('line_items.' . $key . '.name')
                                                                        <span class="invalid-feedback mt-1">This
                                                                            field
                                                                            required</span>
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
                                                                                readonly class="form-control br-left-0"
                                                                                placeholder="Price per Item"
                                                                                wire:model="line_items.{{ $key }}.price">
                                                                        </div>
                                                                    </div>
                                                                    @error('line_items.' . $key . '.price')
                                                                    <span class="invalid-feedback mt-1">This
                                                                        field
                                                                        required</span>
                                                                    @enderror
                                                                </div>
                                                                <div class="col-lg-3 mb-3">
                                                                    <div class="form-group">
                                                                        <label
                                                                            style="font-size: 14px; font-weight: 600; color:#344054">
                                                                            Quantity
                                                                        </label>
                                                                        <input wire:model="line_items.{{ $key }}.qty"
                                                                            class="form-control" min="1" type="text"
                                                                            inputmode="numeric" placeholder="0" readonly
                                                                            pattern="[0-9]+">
                                                                    </div>
                                                                    @error('line_items.' . $key . '.qty')
                                                                    <span class="invalid-feedback mt-1">This
                                                                        field
                                                                        required</span>
                                                                    @enderror
                                                                </div>
                                                                <div class="col-lg-3 mb-3">
                                                                    <div class="form-group">
                                                                        <label
                                                                            style="font-size: 14px; font-weight: 600; color:#344054">
                                                                            Description
                                                                        </label>
                                                                        <input
                                                                            wire:model="line_items.{{ $key }}.description"
                                                                            class="form-control" type="text" readonly
                                                                            placeholder="Enter product description...">
                                                                    </div>
                                                                    @error('line_items.' . $key .
                                                                    '.description')
                                                                    <span class="invalid-feedback mt-1">This
                                                                        field
                                                                        required</span>
                                                                    @enderror
                                                                </div>
                                                            </div>
                                                            <div class="col-12">
                                                                <div class="w-100 text-start">
                                                                    <div class="form-check">
                                                                        <input id="tax_{{ $key }}"
                                                                            style="cursor: pointer"
                                                                            wire:model="line_items.{{ $key }}.include_tax"
                                                                            class="form-check-input" type="checkbox" {{
                                                                            $line_items[$key]['include_tax'] ? 'checked'
                                                                            : '' }} disabled value="">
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
                                                        <svg class="ms-2" width="20" height="20" viewBox="0 0 20 20"
                                                            fill="none" xmlns="http://www.w3.org/2000/svg">
                                                            <path d="M5 7.5L10 12.5L15 7.5" stroke="#344054"
                                                                stroke-width="1.66667" stroke-linecap="round"
                                                                stroke-linejoin="round" />
                                                        </svg>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <a style="cursor: pointer" class="dropdown-item">
                                                                %
                                                            </a>
                                                        </li>
                                                    </ul>
                                                    <input type="text" placeholder="Tax Amount" inputmode="numeric"
                                                        readonly wire:model="tax_amount" class="form-control br-left-0"
                                                        aria-label="Text input with dropdown button">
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
                                                        <svg class="ms-2" width="20" height="20" viewBox="0 0 20 20"
                                                            fill="none" xmlns="http://www.w3.org/2000/svg">
                                                            <path d="M5 7.5L10 12.5L15 7.5" stroke="#344054"
                                                                stroke-width="1.66667" stroke-linecap="round"
                                                                stroke-linejoin="round" />
                                                        </svg>
                                                    </button>
                                                    <ul class="dropdown-menu">
                                                        <li>
                                                            <a style="cursor: pointer" class="dropdown-item">
                                                                $
                                                            </a>
                                                        </li>
                                                        <li>
                                                            <a style="cursor: pointer" class="dropdown-item">
                                                                %
                                                            </a>
                                                        </li>
                                                    </ul>
                                                    <input type="text" placeholder="Discount Amount" inputmode="numeric"
                                                        wire:model="discount_amount" class="form-control br-left-0"
                                                        readonly aria-label="Text input with dropdown button">
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Terms & Conditions --}}
                            <div class="w-100 co-main-wrapper">
                                <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                                    Terms & Conditions
                                </div>
                                <div class="w-100 co-main-content-wrapper">
                                    <div class="col-12 d-flex justify-content-center align-items-center">
                                        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                                                <p style="color:#344054; font-size: 14px; font-weight: 500;"
                                                    class="w-100 text-start">
                                                    1. By offering terms in your invoice to buyer, you are agreeing that
                                                    this
                                                    invoice will
                                                    be automatically applied for factoring and purchased by Oatfi
                                                    through Harvv.
                                                </p>
                                                <p style="color:#344054; font-size: 14px; font-weight: 500;"
                                                    class="w-100 text-start">
                                                    2. Invoice terms, amount, and due-date is subject to change for
                                                    buyer as per
                                                    selected
                                                    term by the buyer.
                                                </p>
                                                <p style="color:#344054; font-size: 14px; font-weight: 500;"
                                                    class="w-100 text-start">
                                                    3. You are agreeing to the general <a
                                                        class="text-decoration-underline terms-add"
                                                        href="https://dashboard.oatfi.com/receivables-purchase-general-terms"
                                                        style="margin-left:2px; margin-right:2px;" target="_blank">Terms
                                                        &
                                                        Conditions</a> by Oatfi.
                                                </p>
                                                <p style="color:#344054; font-size: 14px; font-weight: 500;"
                                                    class="w-100 text-start">
                                                    4. Your settled amount, as a result of buyer opting for any term for
                                                    payment
                                                    of
                                                    invoice,
                                                    will vary depending on your financing fee configuration & buyer's
                                                    selected
                                                    term
                                                    and any
                                                    additional fees charged by Harvv as agreed in your contract.
                                                </p>
                                                <p style="color:#344054; font-size: 14px; font-weight: 500;"
                                                    class="w-100 text-start">
                                                    5. All the payments will be handled through Harvv <span
                                                        style="font-style: italic;margin-left:2px; margin-right:2px;">(or
                                                        their
                                                        payment partner)</span> and you are agreeing to the general <a
                                                        class="text-decoration-underline terms-add"
                                                        style="margin-left:2px; margin-right:2px;"
                                                        href="https://harvv.com/terms-and-conditions"
                                                        target="_blank">Terms
                                                        &
                                                        Conditions</a> and <a
                                                        class="text-decoration-underline terms-add"
                                                        style="margin-left:2px; margin-right:2px;" target="_blank"
                                                        href="https://harvv.com/payment-processing-agreement">Payment
                                                        Processing Terms</a> by Harvv.
                                                </p>
                                                <p style="color:#344054; font-size: 14px; font-weight: 500;"
                                                    class="w-100 text-start">
                                                    6. If a line item is a deposit, it is considered "Shipped," and the
                                                    Buyer is
                                                    responsible for
                                                    repayment. If the Seller materially breaches their contract or PO
                                                    delivery
                                                    date by
                                                    at least 30
                                                    days, the Seller must pay QisstPay/Harvv, and we will reimburse the
                                                    Buyer.
                                                </p>
                                                <p style="color:#344054; font-size: 14px; font-weight: 500;"
                                                    class="w-100 text-start">
                                                    7. For unshipped items (excluding deposit line items), late payment
                                                    fees are
                                                    the
                                                    Buyer's
                                                    responsibility. However, the Seller is liable for the initial
                                                    repayment
                                                    amount until
                                                    the item is
                                                    shipped. If the contract is materially breached or more than 30 days
                                                    late,
                                                    the
                                                    Seller must repay
                                                    Harvv/QisstPay, which may be done via autodraft or deduction from
                                                    payouts.
                                                </p>
                                                <p style="color:#344054; font-size: 14px; font-weight: 500;"
                                                    class="w-100 text-start">
                                                    8. A rollover of terms can only be approved at the sole discretion
                                                    of
                                                    QisstPay/Harvv
                                                    and must be
                                                    requested on or before the due date.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Submit & Back Button --}}

                            <div
                                class="w-100 d-flex justify-content-center gap-3 justify-content-md-end align-items-center flex-md-row flex-col">
                                <a style="cursor: pointer" wire:click="saveAndUpdate"
                                    class="col-12 text-center col-md-auto invoice-reject-button">
                                    Save and Update
                                </a>
                                <a style="cursor: pointer" wire:click="saveAndSend"
                                    class="col-12 text-center col-md-auto invoice-accept-button">
                                    Save and Send
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>