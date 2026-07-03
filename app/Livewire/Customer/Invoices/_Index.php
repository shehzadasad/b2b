<?php

namespace App\Livewire\Customer\Invoices;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use Livewire\Component;
use Livewire\WithPagination;

class _Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $perPage = 12;
    public $currentPage = 1;
    public $q = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    public $paymentOffer_filter = '';
    public $selectedTerms_filter = [];
    public $merchantTerms_filter = [];
    public $feePayer_filter = '';
    public $dateFrom = null;
    public $dateTo = null;
    public $sortOrder = '';
    public $status_filter = [];
    public $user;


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

    public function render()
    {
        $statusMapping = [
            'open_not_viewed' => 'Open (Not Viewed)',
            'open_viewed' => 'Open (Viewed)',
            'open_applied_for_terms' => 'Open (Applied for Terms)',
            'rejected' => 'Rejected',
            'paid_net_term' => 'Paid (Net Term)',
            'paid_direct_payment' => 'Paid (Direct Payment)',
            'settled' => 'Settled',
            'pending' => 'Pending',
            'accepted_by_customer' => 'Accepted by Customer',
            'applied_for_factoring' => 'Applied for Factoring',
        ];

        $selectedStatuses = [];
        foreach ($this->status_filter as $key => $value) {
            if ($value && isset($statusMapping[$key])) {
                $selectedStatuses[] = $statusMapping[$key];
            }
        }
        $this->q = trim($this->q);
        $data['invoices'] = Invoice::where('customer_company_id', $this->company->id)
            ->when($this->q, function ($query) {
                $q = $this->q;
                $query->where(function ($query) use ($q) {
                    $query->where('id', 'like', "%{$q}%")
                    ->orWhereHas('merchant', function ($query) use ($q) {
                        $query->where('first_name', 'like', "%{$q}%")
                            ->orWhere('last_name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$this->q}%"]);
                    })
                        ->orWhereHas('merchant_company', function ($query) use ($q) {
                            $query->where('company_name', 'like', "%{$q}%");
                        });
                });

            })
            ->when($this->paymentOffer_filter, function ($query) {
                $query->where('type', $this->paymentOffer_filter);
            })
            ->when(!empty($this->selectedTerms_filter), function ($query) {
                $conditions = [];
                foreach ($this->selectedTerms_filter as $key => $value) {
                    if ($value) {
                        $conditions[] = ["offered_package_json_data", "json_contains", json_encode(["is_check_{$key}_days" => true])];
                    } else {
                        $conditions[] = ["offered_package_json_data", "json_contains", json_encode(["is_check_{$key}_days" => false])];
                    }
                }
                foreach ($conditions as $condition) {
                    $query->whereRaw("json_contains(offered_package_json_data, ?)", [$condition[2]]);
                }
                if (!array_key_exists('90', $this->selectedTerms_filter)) {
                    $query->whereRaw("NOT json_contains(offered_package_json_data, ?)", [json_encode(["is_check_90_days" => true])]);
                }
            })
             ->when(!empty($this->merchantTerms_filter), function ($query) {
                $selectedTerms = array_filter($this->merchantTerms_filter);
                if (!empty($selectedTerms)) {
                    $query->whereIn('merchant_to_pay_finance_fee_duration', array_keys($selectedTerms));
                }
            })
            ->when($this->feePayer_filter, function ($query) {
                $query->where('direct_payment_fee_by', $this->feePayer_filter);
            })
            ->when($this->dateFrom && $this->dateTo, function ($query) {
                $query->whereBetween('created_at', [$this->dateFrom, $this->dateTo]);
            })
            ->when(!empty($selectedStatuses), function ($query) use ($selectedStatuses) {
                $query->whereIn('merchant_status', $selectedStatuses);
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);


        return view('livewire.customer.invoices.index',$data)->layout('layouts.app');
    }
    public function clearFilters()
    {
        $this->selectedTerms_filter = [];
        $this->paymentOffer_filter = '';
        $this->merchantTerms_filter = [];
        $this->feePayer_filter = '';
        $this->dateFrom = null;
        $this->dateTo = null;
        $this->status_filter = [];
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
        $this->status_filter = $this->status_filter ?: $this->status_filter;

    }
}
