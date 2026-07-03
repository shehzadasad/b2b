<?php

namespace App\Livewire\Customer\PendingInvoiceSeller;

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
    public function render()
    {
        $this->q = trim($this->q);
        $data['invoices'] = PendingInvoice::where('customer_company_id', $this->company->id)
            ->where('sent_by', 'customer')
            ->when($this->q, function ($query) {
                $q = $this->q;
                $query->where(function ($query) use ($q) {
                    $query->where('id', 'like', "%{$q}%")
                        ->orWhereHas('merchant_company', function ($query) use ($q) {
                            $query->where('company_name', 'like', "%{$q}%");
                        })
                        ->orWhereHas('merchant', function ($query) use ($q) {
                            $query->where('first_name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                                  ->orWhere('last_name', 'like', "%{$q}%")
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
        return view('livewire.customer.pending-invoice-seller.index',$data)->layout('layouts.app');
    }

    public function rejectInvoice($id)
    {
        try {
            $id = decrypt($id);
            $pendingInvoice = PendingInvoice::find($id);
            if ($pendingInvoice) {
                $pendingInvoice->status = "rejected";
                $pendingInvoice->save();

                if ($pendingInvoice->customer_invite_merchant_id >0){
                    $customerInviteMerchant = $pendingInvoice->customer_invite_merchant;
                    if ($customerInviteMerchant){
                        $customerInviteMerchant->status = "rejected";
                        $customerInviteMerchant->save();
                    }

                }


                try {
                    $attributesArray = ['buyer_user_id' => $this->user->id, 'buyer_email' => $this->user->email,'seller_user_id'=> $pendingInvoice->merchant->id,'seller_email' => $pendingInvoice->merchant->email, 'buyer_company_id' => $this->company->id, 'buyer_company_name' => $this->company->company_name, 'seller_company_name' => $pendingInvoice->merchant_company->company_name];

                    $customerIoResponse = $this->trackEvent($this->user->id, 'buyer_rejected_invoice', $attributesArray);

                } catch (\Exception $e) {
                    Log::error('Error during tracking event - buyer_rejected_invoice in customer.io - ' . $e->getMessage().' having data '.json_encode($attributesArray));
                }

                $this->dispatch('alert_pop', 'success', 'Invoice canceled  successfully');
            } else {
                $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
            }
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error.Please try again later');
        }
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
