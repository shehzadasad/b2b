<?php

namespace App\Livewire\Merchant\PendingInvoices;

use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MerchantCustomer;
use App\Models\PendingInvoice;
use App\Models\SaveFilters;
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

    public function render()
    {


        $user = loggedInUser();
        $company = $user->company();
        $data = [
            'savedFilters' => SaveFilters::where('company_id',$company->id)->where('type', 'merchant_pending_invoice_buyer_save_filters')->get()
        ];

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
