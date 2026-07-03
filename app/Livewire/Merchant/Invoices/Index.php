<?php

namespace App\Livewire\Merchant\Invoices;

use App\Models\SaveFilters;
use Livewire\Component;

class Index extends Component
{


    public function render()
    {
        $user = loggedInUser();
        $company = $user->company();
        $data = [
            'savedFilters' => SaveFilters::where('company_id',$company->id)->where('type', 'merchant_invoice')->get()
        ];
        return view('livewire.merchant.invoices.index',$data)->layout('layouts.app');
    }
}
