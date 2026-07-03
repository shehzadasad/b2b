<?php

namespace App\Livewire\Merchant\DraftInvoices;

use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\QBDatabaseModels\QuickbookInvoice;
use App\Models\UserQuickbookConnect;
use App\Traits\QuickbookConnect;
use App\Models\QBDatabaseModels\QuickbookCustomer;
use App\Models\MerchantCustomer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MerchantConfiguration;
use App\Models\User;
use App\Traits\CustomerIo;
use Livewire\Attributes\On;
use App\Jobs\QuickbookInvoiceSyncJob;

class _Index extends Component
{
    use WithPagination, QuickbookConnect, CustomerIo;
    protected $paginationTheme = 'bootstrap';
    public $isSyncing = false;
    public $perPage = 12;
    public $currentPage = 1;
    public $q = '';
    public $loading = false;
    public $sortBy = 'doc_number';
    public $sortDirection = 'desc';
    public $user;
    public $selectedInvoices = [];
    public $selectAll = false;
    public $paymentOffer;
    public $selectedTerms = [
        30 => false,
        60 => false,
        90 => false,
    ];
    public $isModalOpen = false;
    public $line_items = [];
    public $new_email;
    public $invoice;
    public $invoiceJson;
    public $feePayer;
    public $merchantTerms;
    public $company;
    public $is_default_design_selected = true;
    public $po_number;
    public $lead_time;
    public $lead_time_unit = 'days';
    public $taxArray = [];
    public $discount_amount = 0;
    public $tax_amount = 0;
    public $discountType = '$';
    public $taxType = '%';
    public $check_checkbox = false;
    public $paymentOffer_filter = '';
    public $selectedTerms_filter = [];
    public $merchantTerms_filter = [];
    public $feePayer_filter = '';
    public $dateFrom = null;
    public $dateTo = null;
    public $sortOrder = '';
    public $selectAllChecked = false;
    public $selectedInvoiceId;
    public $rainforestAndOatfi = [];
    public $payment_offer;
    public function mount()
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

        $configuration_values = MerchantConfiguration::where('company_id', $this->company->id)->first();
        $default_terms = json_decode($configuration_values->financing_terms, true);
        $this->paymentOffer = $configuration_values->payment_offer;
        $this->selectedTerms = [
            '30' => $default_terms['is_check_30_days'] ?? false,
            '60' => $default_terms['is_check_60_days'] ?? false,
            '90' => $default_terms['is_check_90_days'] ?? false,
        ];
        $this->feePayer = $configuration_values->direct_pay;
        $this->merchantTerms = $configuration_values->financing_fees;
    }
    public function setsortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortDirection = 'asc';
        }
        $this->sortBy = $field;
    }
    public function resetSearchFn()
    {
        $this->reset('q');
        $this->sortBy = "created_at";
        $this->sortDirection = "desc";
        $this->resetPage();
    }

    public function searchFn()
    {
        $this->resetPage();
    }
    public function render()
    {
        $this->q = trim($this->q);

        $data['invoices'] = QuickbookInvoice::where('merchant_company_id', $this->company->id)
        ->where(function ($query) {
            $query->where('email_status', 'Draft')
                ->where('invoice_status', 'Unpaid')
                ->whereNull('harvv_invoice_id');

            $query->orWhere(function ($subQuery) {
                $subQuery->where('email_status', 'Sent')
                    ->where('invoice_status', 'Unpaid')
                    ->whereNull('harvv_invoice_id');
            });
        })
            ->where(function ($query) {
                $query->where('bill_email', '!=', '')
                      ->orWhere('customer_ref', '!=', '');
            })
            ->when($this->q, function ($query) {
                $q = $this->q;
                $query->where(function ($query) use ($q) {
                    $query->where('id', 'like', "%{$q}%")
                        ->orWhere('quickbook_invoice_id', 'like', "%{$q}%")
                        ->orWhere('bill_email', 'like', "%{$q}%")
                        ->orWhere('customer_ref', 'like', "%{$q}%");
                });
            })
            ->when(!empty($this->selectedTerms_filter), function ($query) {
                $conditions = [];
                foreach ($this->selectedTerms_filter as $key => $value) {
                    if ($value) {
                        $conditions[] = ["financing_terms", "json_contains", json_encode(["is_check_{$key}_days" => true])];
                    } else {
                        $conditions[] = ["financing_terms", "json_contains", json_encode(["is_check_{$key}_days" => false])];
                    }
                }
                foreach ($conditions as $condition) {
                    $query->whereRaw("json_contains(financing_terms, ?)", [$condition[2]]);
                }
                if (!array_key_exists('90', $this->selectedTerms_filter)) {
                    $query->whereRaw("NOT json_contains(financing_terms, ?)", [json_encode(["is_check_90_days" => true])]);
                }
            })
            ->when($this->paymentOffer_filter, function ($query) {
                $query->where('payment_offer', $this->paymentOffer_filter);
            })
            ->when(!empty($this->merchantTerms_filter), function ($query) {
                $selectedTerms = array_filter($this->merchantTerms_filter);
                if (!empty($selectedTerms)) {
                    $query->whereIn('financing_fees', array_keys($selectedTerms));
                }
            })
            ->when($this->feePayer_filter, function ($query) {
                $query->where('direct_pay', $this->feePayer_filter);
            })
            ->when($this->dateFrom && $this->dateTo, function ($query) {
                $query->whereBetween('created_at', [$this->dateFrom, $this->dateTo]);
            })
            ->when($this->company->id == 26, function ($query) {
                $query->where(function ($query) {
                    $query->whereRaw("NOT doc_number LIKE ?", ['%-S']);
                });
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);

        return view('livewire.merchant.draft-invoices.index', $data)->layout('layouts.app');
    }

    public function toggleSelection($invoiceId)
    {
        if (in_array($invoiceId, $this->selectedInvoices)) {
            $this->selectedInvoices = array_diff($this->selectedInvoices, [$invoiceId]);
        } else {
            $this->selectedInvoices[] = $invoiceId;
        }
    }

    public function applyFilters()
    {
        $this->resetPage();
        $this->selectedTerms_filter = $this->selectedTerms_filter ?: $this->selectedTerms_filter;
        $this->paymentOffer_filter = $this->paymentOffer_filter ?: $this->paymentOffer_filter;
        $this->merchantTerms_filter = $this->merchantTerms_filter ?: $this->merchantTerms_filter;
        $this->feePayer_filter = $this->feePayer_filter ?: $this->feePayer_filter;
        $this->dateFrom = $this->dateFrom ?: $this->dateFrom;
        $this->dateTo = $this->dateTo ?: $this->dateTo;
    }

    public function clearFilters()
    {
        $this->selectedTerms_filter = [];
        $this->paymentOffer_filter = '';
        $this->merchantTerms_filter = [];
        $this->feePayer_filter = '';
        $this->dateFrom = null;
        $this->dateTo = null;

        $this->q = '';

        $this->resetPage();
    }

    public function saveAndUpdate()
    {
        try {
            $updatedFinancingTerms = json_encode([
                'is_check_30_days' => isset($this->selectedTerms[30]) && $this->selectedTerms[30],
                'is_check_60_days' => isset($this->selectedTerms[60]) && $this->selectedTerms[60],
                'is_check_90_days' => isset($this->selectedTerms[90]) && $this->selectedTerms[90],

            ]);

            $updateData = [
                'payment_offer' => $this->paymentOffer,
                'financing_terms' => $updatedFinancingTerms,
                'direct_pay' => $this->feePayer,
                'financing_fees' => $this->merchantTerms,
            ];

            $allUpdated = true;
            $failedInvoices = [];

            foreach ($this->selectedInvoices as $invoiceId) {
                $updated = QuickbookInvoice::where('id', $invoiceId)->update($updateData);

                if (!$updated) {
                    $allUpdated = false;
                    $failedInvoices[] = $invoiceId;
                    Log::warning("Failed to update invoice ID: $invoiceId");
                } else {
                    Log::info("Successfully updated invoice ID: $invoiceId");
                }
            }

            if ($allUpdated) {
                $this->dispatch('alert_pop', 'success', 'Invoices updated successfully!');
            } else {
                $this->dispatch('alert_pop', 'error', 'Some invoices failed to update. Check logs for details.');
            }
        } catch (\Exception $e) {
            $this->dispatch('alert_pop', 'error', 'An error occurred while updating invoices.');
            Log::error('Error in saveAndUpdate: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

        }
        $this->reset(['selectedInvoices', 'paymentOffer', 'selectedTerms', 'feePayer', 'merchantTerms']);
    }
    public function saveAndSend()
    {
        try {
            $configuration_values = MerchantConfiguration::where('company_id', $this->company->id)->first();
            $updatedFinancingTerms = json_encode([
                'is_check_30_days' => isset($this->selectedTerms[30]) && $this->selectedTerms[30],
                'is_check_60_days' => isset($this->selectedTerms[60]) && $this->selectedTerms[60],
                'is_check_90_days' => isset($this->selectedTerms[90]) && $this->selectedTerms[90],
            ]);
            $financingTerms_default = json_decode($updatedFinancingTerms, true);
            $allFalse = !$financingTerms_default['is_check_30_days'] && !$financingTerms_default['is_check_60_days'] && !$financingTerms_default['is_check_90_days'];

            $updateData = [
                'payment_offer' => $this->paymentOffer ?? $configuration_values->payment_offer,
                'financing_terms' => $allFalse ? $configuration_values->financing_terms : $updatedFinancingTerms,
                'direct_pay' => $this->feePayer ?? $configuration_values->direct_pay,
                'financing_fees' => $this->merchantTerms ?? $configuration_values->financing_fees,
            ];
            $allUpdated = true;
            $failedInvoices = [];
            foreach ($this->selectedInvoices as $invoiceId) {
                $updated = QuickbookInvoice::where('id', $invoiceId)->update($updateData);
                if (!$updated) {
                    $allUpdated = false;
                    $failedInvoices[] = $invoiceId;
                    Log::warning("Failed to update invoice ID: $invoiceId");
                } else {
                    Log::info("Successfully updated configuration terms for invoice ID: $invoiceId");
                }
            }
            if (!$allUpdated) {
                Log::error("Some invoices failed to update: " . implode(', ', $failedInvoices));
                $this->dispatch('alert_pop', 'error', 'Some invoices failed to update. Please check logs.');
                return;
            }
            $quickbookConfiguration = UserQuickbookConnect::where('company_id', $this->company->id)
                ->where('user_id', $this->user->id)
                ->first();
            if (!$quickbookConfiguration) {
                Log::error("QuickBooks configuration not found for user ID: {$this->user->id}");
                $this->dispatch('alert_pop', 'error', 'QuickBooks configuration not found for this user.');
                return;
            }
            $selected_customer = null;
            $selected_company = null;
            $userFind = null;

            foreach ($this->selectedInvoices as $invoiceId) {
                $this->invoice = QuickbookInvoice::where('id', $invoiceId)->first();
                $this->new_email = $this->invoice->bill_email;
                $jsondata = json_decode($this->invoice->json_data, true);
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
                        $lastInvoiceId = end($this->selectedInvoices);
                        $this->new_email = $userFind['email'];
                        $this->newCustomer($invoiceId);
                        Log::info("Created new customer association for email: {$userFind['email']}");
                        if ($invoiceId == $lastInvoiceId) {
                            return redirect(route('invoices.pending'));
                        }
                    }
                } else {
                    $lastInvoiceId = end($this->selectedInvoices);
                    $this->new_email = $qbCustomer['email'];
                    $this->newCustomer($invoiceId);
                    Log::info("Created new customer for email: {$qbCustomer['email']}");
                    if ($invoiceId == $lastInvoiceId) {
                        return redirect(route('invoices.pending'));
                    }
                }

                if ($selected_company) {
                    $newInvoice = new Invoice();
                    $newInvoice->direct_payment_fee_by = $this->feePayer;
                    $newInvoice->merchant_user_id = $this->user->id;
                    $newInvoice->merchant_company_id = $this->company->id;
                    $newInvoice->customer_company_id = $selected_company->id;
                    $newInvoice->customer_user_id = $selected_customer->id;
                    $newInvoice->description = $jsondata['PrivateNote'];
                    $newInvoice->due_date = $jsondata['DueDate'];
                    $newInvoice->type = $this->paymentOffer;
                    if (!$this->is_default_design_selected) {
                        $company = $this->company;
                        if ($company->invoice_template) {
                            if ($company->invoice_template->jsonData && $company->invoice_template->jsonData != null) {
                                $newInvoice->invoice_template_json = $company->invoice_template->jsonData;
                            }
                        }
                    } elseif ($this->company->company_logo) {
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
                    $newInvoice->offered_package_json_data = $updatedFinancingTerms;
                    if (!empty($this->po_number) && !empty($this->lead_time) && !empty($this->lead_time_unit)) {
                        $newInvoice->po_number = $this->po_number;
                        $newInvoice->lead_time = $this->lead_time;
                        $newInvoice->lead_time_unit = $this->lead_time_unit;
                    }

                    $newInvoice->save();
                    $total_tax = 0;
                    $total = 0;
                    if (isset($jsondata['Line']) && is_array($jsondata['Line'])) {
                        foreach ($jsondata['Line'] as $item) {
                            if (isset($item['SalesItemLineDetail'])) {
                                $invoiceItem = new InvoiceItem();
                                $invoiceItem->merchant_user_id = $this->user->id;
                                $invoiceItem->merchant_company_id = $this->company->id;
                                $invoiceItem->customer_user_id = $selected_customer->id;
                                $invoiceItem->customer_company_id = $selected_company->id;
                                $invoiceItem->invoice_id = $newInvoice->id;
                                $product = \App\Models\QBDatabaseModels\QuickbookItem::where('id', $item['SalesItemLineDetail']['ItemRef'])->first();
                               if ($product) {
                                    $invoiceItem->name = $product['name'];
                                    $invoiceItem->price = $item['SalesItemLineDetail']['UnitPrice'];
                                    $invoiceItem->description = $product['description'];
                                    $invoiceItem->quickbook_item_id = $product['qb_item_id'];
                                    $invoiceItem->is_taxable = $item['SalesItemLineDetail']['TaxCodeRef'] === 'TAX' ? 1 : 0;
                                    if ($item['SalesItemLineDetail']['TaxCodeRef'] === 'TAX') {
                                        $invoiceItem->quickbook_tax_id = $jsondata['TxnTaxDetail']['TxnTaxCodeRef'] ?? 0;
                                    }
                                 }
                                 $invoiceItem->qty = $item['SalesItemLineDetail']['Qty'];
                                 $invoiceItem->save();
                            }
                        }
                    }
                    $discountLine = collect($jsondata['Line'])->firstWhere('DetailType', 'DiscountLineDetail');
                    if ($discountLine && isset($discountLine['DiscountLineDetail'])) {
                        $discountDetail = $discountLine['DiscountLineDetail'];
                        $this->discountType = $discountDetail['PercentBased'] ? '%' : '$';
                        if ($this->discountType == '%') {
                            $this->discount_amount = $discountDetail['DiscountPercent'];
                        } else {
                            $this->discount_amount = $discountLine['Amount'];
                        }
                    }
                    $total = $this->invoice->TotalAmt;
                    $newInvoice->total_amount = round($total, 2);

                    if ($this->merchantTerms > 0) {
                        $newInvoice->merchant_to_pay_finance_fee_duration = $this->merchantTerms;
                    }
                    $newInvoice->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                    $newInvoice->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];
                    $newInvoice->invoice_destination = 'quick_book';
                    $newInvoice->save();
                    $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid;

                    $newInvoice->payment_link = $registerUrl;
                    $newInvoice->save();
                    $total_tax = $jsondata['TxnTaxDetail']['TotalTax'] ?? 0;

                    if ($total_tax > 0) {
                        $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                        $newfeeConfig->invoice_id = $newInvoice->id;
                        $newfeeConfig->title = 'Product Tax';
                        $newfeeConfig->amount = $total_tax;
                        $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];
                        $newfeeConfig->save();

                    }
                    if ($this->discount_amount > 0) {
                        $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                        $newfeeConfig->invoice_id = $newInvoice->id;
                        $newfeeConfig->title = 'Discount';
                        $newfeeConfig->amount = $discountLine['Amount'] ?? 0;
                        $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount'];
                        $newfeeConfig->applied_as = $this->discountType ?? '';
                        $newfeeConfig->value = $this->discount_amount ?? 0;
                        $newfeeConfig->save();
                    }
                    $newInvoice->quickbook_invoice_id = $this->invoice->quickbook_invoice_id;
                    $newInvoice->save();
                    QuickbookInvoice::where('quickbook_invoice_id', $this->invoice->quickbook_invoice_id)->update([
                        'harvv_invoice_id' => $newInvoice->id,
                        'harvv_invoice_type' => 'Invoice',
                        'email_status' => 'Sent',
                    ]);
                    $quickbook_configuration = UserQuickbookConnect::where('company_id', $this->company->id)
                        ->where('user_id', $this->user->id)
                        ->first();

                    $invoiceData = [
                        'CustomerMemo' => url('/invoice/payment/' . $newInvoice->uuid),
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
                                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $registerUrl,
                                'buyer_company_name' => $selected_company->company_name
                            ];
                                $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                            } catch (\Exception $exception) {
                                Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                            }
                        } elseif ($merchantConfig->email_config == 'both') {
                            $invoiceData = [
                                'EmailStatus' => 'EmailSent',
                            ];
                            $this->updateInvoiceFields($this->invoice->quickbook_invoice_id, $quickbook_configuration->mID, $invoiceData);
                            try {
                                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $registerUrl,
                                'buyer_company_name' => $selected_company->company_name
                            ];

                                $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                            } catch (\Exception $exception) {
                                Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                            }
                        }
                    }
                    notify()->success('Information Updated successfully');
                    try {
                        $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $registerUrl, 'buyer_company_name' => $selected_company->company_name];
                        $customerIoResponse = $this->trackEvent($this->user->id, 'invoice_created', $attributesArray);
                    } catch (\Exception $exception) {
                        Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                    }
                    $lastInvoiceId = end($this->selectedInvoices);
                if ($invoiceId == $lastInvoiceId) {
                    return redirect(route('invoices.index'));
                }
                }
            }
            $this->reset(['selectedInvoices', 'paymentOffer', 'selectedTerms', 'feePayer', 'merchantTerms']);
            $this->isModalOpen = false;
        } catch (\Exception $e) {
            Log::error("Error in saveAndSend at line " . $e->getLine() . ": " . $e->getMessage());

            $this->dispatch('alert_pop', 'error', 'An error occurred while processing the invoices.');
        }
    }
    public function newCustomer($invoiceId)
    {
        try {

            $this->invoice = QuickbookInvoice::where('id', $invoiceId)->first();
            \Illuminate\Support\Facades\DB::transaction(function () {
                $data['durations'] = [
                    'is_check_30_days' => isset($this->selectedTerms[30]) && $this->selectedTerms[30],
                    'is_check_60_days' => isset($this->selectedTerms[60]) && $this->selectedTerms[60],
                    'is_check_90_days' => isset($this->selectedTerms[90]) && $this->selectedTerms[90],
                ];
                $jsondata = json_decode($this->invoice->json_data, true);
                $data['description'] = $jsondata['PrivateNote'];
                $data['due_date'] = $this->invoice->due_date;
                $data['type'] = $this->paymentOffer;
                $total = 0;
                $item_arra = [];
                if (isset($jsondata['Line']) && is_array($jsondata['Line'])) {
                    foreach ($jsondata['Line'] as $item) {
                        if (isset($item['SalesItemLineDetail']['ItemRef'])) {
                            $product = \App\Models\QBDatabaseModels\QuickbookItem::where('qb_item_id', $item['SalesItemLineDetail']['ItemRef'] ?? null)
                                ->where('user_id', $this->user->id)
                                ->first();
                            $innerItem = [];
                            $innerItem['name'] = $product['name'] ?? 'Unknown';
                            $innerItem['price'] = $item['SalesItemLineDetail']['UnitPrice'] ?? 0.0;
                            $includeTax = isset($item['SalesItemLineDetail']['TaxCodeRef']) && $item['SalesItemLineDetail']['TaxCodeRef'] == 'TAX';
                            $innerItem['include_tax'] = $includeTax;
                            $innerItem['qty'] = $item['SalesItemLineDetail']['Qty'] ?? 0;
                            $innerItem['quickbook_item_id'] = $product['qb_item_id'] ?? null;
                            $innerItem['description'] = $product['description'] ?? '';
                            $innerItem['sub_total'] = ($item['SalesItemLineDetail']['UnitPrice'] ?? 0.0) * ($item['SalesItemLineDetail']['Qty'] ?? 0);
                            $discountAmount = 0.0;
                            if ($innerItem['include_tax']) {
                                if (!isset($jsondata['TxnTaxDetail']['TxnTaxCodeRef']) || !isset($jsondata['TxnTaxDetail']['TotalTax'])) {
                                    $innerItem['tax_id'] = null;
                                    $innerItem['tax_amount'] = 0.0;
                                } else {
                                    $innerItem['tax_id'] = $jsondata['TxnTaxDetail']['TxnTaxCodeRef'] ?? null;
                                    $innerItem['tax_amount'] = $jsondata['TxnTaxDetail']['TotalTax'] ?? 0.0;
                                }
                                $innerItem['tax_amount_type'] = '%';
                            }
                            $item_arra[] = $innerItem;
                        } elseif ($item['DetailType'] === 'DiscountLineDetail') {
                            $discountDetails = $item['DiscountLineDetail'];
                            $discountPercent = isset($discountDetails['PercentBased']) && $discountDetails['PercentBased'] === 'true'
                                ? floatval($discountDetails['DiscountPercent'] ?? 0)
                                : 0;
                            $discountAmount = $discountPercent > 0
                                ? $item['DiscountLineDetail']['DiscountPercent']
                                : floatval($item['Amount'] ?? 0);

                            $data['discount'] = [
                                'type' => $discountPercent > 0 ? '%' : '$',
                                'value' => $discountPercent > 0 ? $discountPercent : ($discountAmount ?? 0),
                                'amount' => $item['Amount'] ?? 0,
                            ];
                        }
                    }
                }

                $data['items'] = $item_arra;
                $data['discount'] = $data['discount'] ?? [
                    'type' => null,
                    'value' => 0,
                    'amount' => 0,
                ];
                $data['tax'] = [
                    'type' => '%',
                    'value' => $jsondata['TxnTaxDetail']['TaxLine']['TaxLineDetail']['TaxPercent'] ?? 0,
                    'amount' => $jsondata['TxnTaxDetail']['TotalTax'] ?? 0,

                ];
                $total = $jsondata['TotalAmt'];
                $data['total'] = $total;
                if ($this->merchantTerms > 0) {
                    $data['merchant_to_pay_finance_fee_duration'] = $this->merchantTerms;
                }
                $data['direct_payment_fee_by'] = $this->feePayer;
                $selected_customer = User::where('email', $this->new_email)->first();
                if (!$selected_customer) {
                    $newInvoice = new \App\Models\PendingInvoice();
                    $newInvoice->merchant_user_id = $this->user->id;
                    $newInvoice->merchant_company_id = $this->company->id;
                    $newInvoice->customer_email = $this->new_email;
                    $newInvoice->type = $this->paymentOffer;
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
                    $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';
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
                                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $registerUrl];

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
                                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $registerUrl];

                                $customerIoResponse = $this->trackEvent($this->user->id, 'pending_invoice_created', $attributesArray);
                            } catch (\Exception $exception) {
                                Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                            }
                        }
                    }
                    notify()->success('Invoice added successfully');

                    $result = createPendingInvoiceOnCusIO($newInvoice->id);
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
                        $newInvoice->type = $this->paymentOffer;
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
                        $registerUrl = env('APP_URL') . '/invoice/payment/' . $newInvoice->uuid . '/pending';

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
                                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $registerUrl];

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
                                    $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invoice_details' => $newInvoice->toArray(), 'invoice_item_details' => $this->line_items, 'payment_link' => $registerUrl];

                                    $customerIoResponse = $this->trackEvent($this->user->id, 'pending_invoice_created', $attributesArray);
                                } catch (\Exception $exception) {
                                    Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                                }
                            }
                        }
                        $result = createPendingInvoiceOnCusIO($newInvoice->id);
                        notify()->success('Invoice added successfully');
                    }
                }
            });

        } catch (\Exception $exception) {
            Log::error('Got an error while creating invoice - ' . $exception->getMessage() . ' in file ' . $exception->getFile() . ' on line ' . $exception->getLine());

            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }
    public function selectInvoice($invoiceId)
    {
        $this->selectedInvoices = [$invoiceId];
        $this->isModalOpen = true;
        $this->dispatch('openModal');
    }


    #[On('updateSelectedInvoices')]
    public function updateSelectedInvoices($values)
    {
        if (!is_array($values)) {
            $value = $values;
        }

        $currentPageInvoices = QuickbookInvoice::where('merchant_company_id', $this->company->id)
            ->when(!empty($values), function ($query) use ($values) {
                return $query->whereIn('id', $values);
            })
            ->get();
        $this->selectedInvoices = $currentPageInvoices->pluck('id')->toArray();

    }

    #[On('updateSelectedInvoice')]
    public function updateSelectedInvoice($invoiceIds)
    {
        $this->selectedInvoices = is_array($invoiceIds) ? $invoiceIds : [$invoiceIds];

    }


    public function syncInvoiceQuickbooksData()
    {
        $this->isSyncing = true;
        $checkForSync = UserQuickbookConnect::where('user_id', $this->user->id)->first();
        if ($checkForSync) {
            if ($checkForSync['status'] == 1) {
                $this->dispatch('alert_pop', 'warning', 'Sync is already in progress.');
                $this->isSyncing = false;
                return;
            }
        }
        $timestamp = strtotime($checkForSync['updated_at']);

        // Get the current Unix timestamp
        $currentTime = time();

        // Calculate the time difference in seconds
        $timeDifference = $currentTime - $timestamp;
        try {
            $this->dispatch('alert_pop', 'success', 'Sync started successfully');
            QuickbookInvoiceSyncJob::dispatch($this->company->id, $checkForSync['mID']);

        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('QuickbookInvoiceSyncJob dispatched error: ' . $e->getMessage());
            $this->dispatch('alert_pop', 'error', 'Something went wrong.');
        } finally {
            $this->dispatch('alert_pop', 'success', 'Sync executed successfully');
            $this->isSyncing = false;
        }
    }


}
