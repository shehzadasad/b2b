<?php

namespace App\Livewire\Merchant\PendingInvoiceCustomer;

use App\Models\PendingInvoice;
use App\Models\SaveFilters;
use Livewire\Component;
use Livewire\WithPagination;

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

    public $selectedInvoice;
    public $selectedInvoiceJson;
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
    public function cancelInvoice($id)
    {
        try {
            $id = decrypt($id);
            $pendingInvoice = PendingInvoice::find($id);
            if ($pendingInvoice) {
                $pendingInvoice->status = "rejected";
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


        $user = loggedInUser();
        $company = $user->company();
        $data = [
            'savedFilters' => SaveFilters::where('company_id',$company->id)->where('type', 'merchant_pending_invoice_seller_save_filters')->get()
        ];

        return view('livewire.merchant.pending-invoice-customer.index',$data)->layout('layouts.app');
    }

}
