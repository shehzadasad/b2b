<?php

namespace App\Livewire\Customer\Invoices;

use App\Models\SaveFilters;
use Livewire\Component;
class Index extends Component
{

    public function render()
    {

        $loginUser = loggedInUser();
        $company = $loginUser->company();
        $data = [
            'savedFilters' => SaveFilters::where('type', 'customer_invoice')->where('company_id',$company->id)->get()
        ];
        return view('livewire.customer.invoices.index',$data)->layout('layouts.app');
    }
//    public function applyFilters()
//    {
//        $this->resetPage();
//        $this->selectedTerms_filter = $this->selectedTerms_filter ?: $this->selectedTerms_filter;
//        $this->paymentOffer_filter = $this->paymentOffer_filter ?: $this->paymentOffer_filter;
//        $this->merchantTerms_filter = $this->merchantTerms_filter ?: $this->merchantTerms_filter;
//        $this->feePayer_filter = $this->feePayer_filter ?: $this->feePayer_filter;
//        $this->dateFrom = $this->dateFrom ?: $this->dateFrom;
//        $this->dateTo = $this->dateTo ?: $this->dateTo;
//        $this->status_filter = $this->status_filter ?: $this->status_filter;
//
//    }

}
