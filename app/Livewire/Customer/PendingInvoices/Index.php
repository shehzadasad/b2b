<?php

namespace App\Livewire\Customer\PendingInvoices;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MerchantCustomer;
use App\Models\PendingInvoice;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Log;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $perPage = 12;
    public $currentPage = 1;
    public $q = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';


    public $user;
    public $paymentOffer_filter = '';
    public $selectedTerms_filter = [];
    public $merchantTerms_filter = [];
    public $feePayer_filter = '';
    public $dateFrom = null;
    public $dateTo = null;
    public $sortOrder = '';

    public $company;

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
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

    public function acceptInvoice($id)
    {
        try {
            $id = decrypt($id);
            $pendingInvoice = PendingInvoice::find($id);
            if ($pendingInvoice) {
                $json = json_decode($pendingInvoice->json_data);
                $templateJson = json_decode($pendingInvoice->invoice_template_json);


                $new = new Invoice();
                $new->direct_payment_fee_by = $json->direct_payment_fee_by ?? 'merchant';

                $new->merchant_user_id = $pendingInvoice->merchant_user_id;
                $new->customer_user_id = $this->user->id;

                $new->merchant_company_id = $pendingInvoice->merchant_company_id;
                $new->customer_company_id = $this->company->id;

                $new->description = (isset($json->description->value))?$json->description->value:$json->description;
                $new->due_date = $json->due_date;
                $new->type = $json->type;
                //                    $new->discount_amount = (float)$this->discount_amount;
//                    $new->tax_amount = (float)$this->tax_amount;
                $new->offered_package_json_data =
                    json_encode($json->durations);

                if ($templateJson != null) {
                    if (isset($templateJson->logo_url) && isset($templateJson->accent_color))
                        $new->invoice_template_json = json_encode($templateJson);
                }

                $new->pending_invoice_id = $pendingInvoice->id;
                $new->po_number = $pendingInvoice->po_number;
                $new->lead_time = $pendingInvoice->lead_time;
                $new->lead_time_unit = $pendingInvoice->lead_time_unit;
                $new->payment_link = $pendingInvoice->payment_link;
                $new->invoice_origin = $pendingInvoice->invoice_origin;
                $new->invoice_destination = $pendingInvoice->invoice_destination;
                if ($pendingInvoice->odoo_invoice_id) {
                    $new->odoo_invoice_id = $pendingInvoice->odoo_invoice_id;
                }
                $new->odoo_journal_id = $pendingInvoice->odoo_journal_id;

                $new->cc_emails = $pendingInvoice->cc_emails;
                $new->bcc_emails = $pendingInvoice->bcc_emails;

                $new->save();

                if ($new->payment_link==null){
                    $new->payment_link = env('APP_URL') . '/invoice/payment/' . $new->uuid;
                    $new->save();
                }

                $pendingInvoice->invoice_id = $new->id;
                $pendingInvoice->save();

                $total = 0;
                $total_with_out_tax = 0;
                $total_tax = 0;
                $total = 0;
                $total_with_out_tax = 0;
                $total_tax = 0;
                if (sizeof($json->items) > 0) {
                    foreach ($json->items as $item) {
                        $invoice_item = new InvoiceItem();
                        $invoice_item->merchant_user_id = $pendingInvoice->merchant_user_id;
                        $invoice_item->customer_user_id = $this->user->id;

                        $invoice_item->merchant_company_id = $pendingInvoice->merchant_company_id;
                        $invoice_item->customer_company_id = $this->company->id;

                        $invoice_item->invoice_id = $new->id;
                        $invoice_item->name = $item->name;
                        $invoice_item->price = $item->price;
                        $invoice_item->is_taxable = $item->include_tax ?? 0;
                        $invoice_item->qty = $item->qty;
                        $invoice_item->description = $item->description;
                        $invoice_item->odoo_product_id = $item->odoo_product_id??null;
                        $invoice_item->odoo_account_id = $item->odoo_account_id??null;
                        $invoice_item->odoo_tax_id = $item->tax_id??null;
                        $invoice_item->quickbook_item_id = $item->quickbook_item_id??null;
                        $invoice_item->quickbook_tax_id = $item->tax_id??null;

                        $invoice_item->save();
//                        $ptotal = $item->price * $item->qty;
//
//                        $total_with_out_tax = $total_with_out_tax + $ptotal;

//                        if ($invoice_item->is_taxable) {
//                            if (isset($json->tax)) {
//                                if ($pendingInvoice->odoo_invoice_id != null) {
//                                    if ($invoice_item->tax_amount_type != 'percent') {
//                                        $total_tax = $total_tax + $invoice_item->tax_amount;
//                                    } else {
//                                        $total_tax = $total_tax + ($ptotal * $invoice_item->tax_amount) / 100;
//                                    }
//                                } else {
//                                    if ($json->tax->type == '$') {
//                                        $total_tax = $total_tax + ($json->tax->value * $item->qty);
//                                    } else {
//                                        $total_tax = $total_tax + ($ptotal * $json->tax->value) / 100;
//                                    }
//                                }
//                            }
//                        }
                    }
                }

//                $total_discount = 0;
//                if (isset($json->discount)) {
//                    if ($json->discount->type == '$') {
//                        $total_with_out_tax = $total_with_out_tax - $json->discount->value;
//                        $total_discount = $json->discount->value;
//                    } else {
//                        $total_discount = ($total_with_out_tax * $json->discount->value) / 100;
//                        $total_with_out_tax = $total_with_out_tax - ($total_with_out_tax * $json->discount->value) / 100;
//                    }
//                }
//
//                $total = $total_with_out_tax + $total_tax;

                $new->total_amount = round($json->total, 2);

                if (isset($json->merchant_to_pay_finance_fee_duration) && $json->merchant_to_pay_finance_fee_duration > 0) {
                    $new->merchant_to_pay_finance_fee_duration = $json->merchant_to_pay_finance_fee_duration;
                }

                $new->merchant_status = invoice::MERCHANT_STATUS['open_not_viewed'];
                $new->customer_status = invoice::CUSTOMER_STATUS['open_not_viewed'];

                $new->save();

                /*
                 * save data in fee configuration
                 * */



                if (isset($json->tax) && $json->tax->amount > 0) {
                    $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newfeeConfig->invoice_id = $new->id;
                    $newfeeConfig->title = 'Product Tax';
                    $newfeeConfig->amount = $json->tax->amount;
                    $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax'];

                    $newfeeConfig->applied_as = $json->tax->type ?? '';
                    $newfeeConfig->value = $json->tax->value ?? 0;

                    $newfeeConfig->save();
                }
                if (isset($json->discount) && $json->discount->amount > 0) {
                    $newfeeConfig = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newfeeConfig->invoice_id = $new->id;
                    $newfeeConfig->title = 'Discount';
                    $newfeeConfig->amount =$json->discount->amount;

                    $newfeeConfig->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount'];
                    $newfeeConfig->applied_as = $json->discount->type ?? '';
                    $newfeeConfig->value = $json->discount->value;
                    $newfeeConfig->save();
                }

                $pendingInvoice->status = "accepted";
                $pendingInvoice->save();

                $merchantCustomer = MerchantCustomer::where(array('company_id' => $pendingInvoice->merchant_company_id, 'customer_company_id' => $this->company->id))->first();
                if (!$merchantCustomer) {
                    $merchantCustomer = new MerchantCustomer();
                    $merchantCustomer->merchant_user_id = $pendingInvoice->merchant_user_id;
                    $merchantCustomer->customer_user_id = $this->user->id;
                    $merchantCustomer->company_id = $pendingInvoice->merchant_company_id;
                    $merchantCustomer->customer_company_id = $this->company->id;
                    $merchantCustomer->save();
                }


                /* customerio process */
                try {

                    $customer_company_emails = $new->customer_company->users->filter()->pluck('email');
                    $seller_company_emails = $new->merchant_company->users->filter()->pluck('email');

                    $attributesArray = ['seller_user_id' => $pendingInvoice->merchant_user_id, 'seller_email' =>  $pendingInvoice->merchant->email,'buyer_user_id' => $this->user->id, 'buyer_email' => $this->user->email, 'buyer_company_id' =>  $this->company->id,'seller_company_id' => $pendingInvoice->merchant_company_id,'seller_company_name' => $pendingInvoice->merchant_company->company_name, 'buyer_company_name' => $this->company->company_name,'pending_invoice_id' => $pendingInvoice->id, 'invoice_id' => $new->id,  'buyer_company_emails' => $customer_company_emails, 'seller_company_emails' => $seller_company_emails];

                    $customerIoResponse = $this->trackEvent($pendingInvoice->merchant_user_id, 'pending_invoice_accepted', $attributesArray);
                } catch (\Exception $exception) {
                    Log::error('Error while tracking info in customer.io - ' . $exception->getMessage());
                }

                $this->dispatch('alert_pop', 'success', 'Invoice accepted successfully and will be shown in invoice tab');

            } else {
                $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
            }
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
        }

    }

    public function rejectInvoice($id)
    {
        try {
            $id = decrypt($id);
            $pendingInvoice = PendingInvoice::find($id);
            if ($pendingInvoice) {
                $pendingInvoice->status = "rejected";
                $pendingInvoice->save();
                $this->dispatch('alert_pop', 'success', 'Invoice rejected successfully');
            } else {
                $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
            }
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
        }
    }

    public function render()
    {
        $this->q = trim($this->q);
        $data['invoices'] = PendingInvoice::where('customer_company_id', $this->company->id)
            ->where('sent_by', 'merchant')
            ->when($this->q, function ($query) {
                $q = $this->q;
                $query->where(function ($query) use ($q) {
                    $query->where('id', 'like', "%{$q}%")
                        ->orWhereHas('merchant_company', function ($query) use ($q) {
                            $query->where('company_name', 'like', "%{$q}%");
                        })
                        ->orWhereHas('merchant', function ($query) use ($q) {
                            $query->where('first_name', 'like', "%{$q}%")
                                ->orWhere('last_name', 'like', "%{$q}%")
                                ->orWhere('email', 'like', "%{$q}%")
                                ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$this->q}%"]);
                        });
                });

            })
            ->when($this->paymentOffer_filter, function ($query) {
                $query->where('type', $this->paymentOffer_filter);
            })
            ->when(!empty($this->selectedTerms_filter), function ($query) {
                foreach ($this->selectedTerms_filter as $key => $value) {
                    $query->whereRaw("json_contains(json_data->'$.durations', ?)", [
                        json_encode(["is_check_{$key}_days" => $value]),
                    ]);
                }
            })
            ->when(!empty($this->merchantTerms_filter), function ($query) {
                foreach ($this->merchantTerms_filter as $duration => $value) {
                    if ($value) {
                        $query->whereRaw("json_extract(json_data, '$.merchant_to_pay_finance_fee_duration') = ?", [$duration]);
                    }
                }
            })
            ->when($this->feePayer_filter, function ($query) {
                $query->whereRaw("json_extract(json_data, '$.direct_payment_fee_by') = ?", [$this->feePayer_filter]);
            })
            ->when($this->dateFrom && $this->dateTo, function ($query) {
                $query->whereBetween('created_at', [$this->dateFrom, $this->dateTo]);
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);


        return view('livewire.customer.pending-invoices.index', $data)->layout('layouts.app');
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
}
