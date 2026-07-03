<?php

namespace App\Livewire\Merchant\PendingInvoices;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MerchantCustomer;
use App\Models\PendingInvoice;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Log;
class _Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $perPage = 12;
    public $currentPage = 1;
    public $q = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';


    public $user;


    public $company;
    public $paymentOffer_filter = '';
    public $selectedTerms_filter = [];
    public $merchantTerms_filter = [];
    public $feePayer_filter = '';
    public $dateFrom = null;
    public $dateTo = null;
    public $sortOrder = '';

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

    }

    public function cancelInvoice($id)
    {
        try {
            $id = decrypt($id);
            $pendingInvoice = PendingInvoice::find($id);
            if ($pendingInvoice) {
                $pendingInvoice->status = "cancel";
                $pendingInvoice->save();
                $this->dispatch('alert_pop', 'success', 'Invoice canceled successfully');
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
        $data['invoices'] = PendingInvoice::where('merchant_company_id', $this->company->id)
            ->where('sent_by', 'merchant')
            ->when($this->q, function ($query) {
                $q = $this->q;
                $query->where(function ($query) use ($q) {
                    $query->where('id', 'like', "%{$q}%");
                    $query->orwhere('customer_email', 'like', "%{$q}%")
                    ->orWhereHas('customer', function($query) use ($q) {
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

        return view('livewire.merchant.pending-invoices.index', $data)->layout('layouts.app');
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
