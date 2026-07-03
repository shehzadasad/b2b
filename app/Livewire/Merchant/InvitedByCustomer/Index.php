<?php

namespace App\Livewire\Merchant\InvitedByCustomer;

use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use App\Models\CustomerInviteMerchant;
class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';
    public $user;
    public $perPage = 12;
    public $currentPage = 1;
    public $q = '';
    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    public $email;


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
    public function rejectInvite($token)
    {
        $invite = \App\Models\CustomerInviteMerchant::where('invite_token',$token)->first();
        if($invite){
            $invite->status = "rejected";
            $invite->save();
            $this->dispatch('alert_pop', 'success', 'Invite rejected successfully');
        }else{
            $this->dispatch('alert_pop', 'error', 'invitation not found');
        }
    }
    public function acceptInvite($token)
        {
            $invite = CustomerInviteMerchant::where('invite_token',$token)->first();
            if($invite){
                DB::beginTransaction();
                try {
                    $invite->status = "accepted";
                    $invite->save();

                    $merchantCustomer = \App\Models\MerchantCustomer::where('company_id', $invite->merchant_company_id)
                        ->where('customer_company_id', $invite->customer_company_id)
                        ->first();
                    if (!$merchantCustomer) {
                        $merchantCustomer = new \App\Models\MerchantCustomer();
                        $merchantCustomer->merchant_user_id = $invite->merchant_user_id;
                        $merchantCustomer->customer_user_id = $invite->customer_user_id;
                        $merchantCustomer->company_id = $invite->merchant_company_id;
                        $merchantCustomer->customer_company_id = $invite->customer_company_id;
                        $merchantCustomer->save();
                    }else{
                        $this->dispatch('alert_pop', 'success', 'Customer already added to your customer list');
                    }
                    DB::commit();
                    $this->dispatch('alert_pop', 'success', 'Invite accepted successfully');
                }catch (\Exception $e){
                    DB::rollBack();
                    $this->dispatch('alert_pop', 'error', $e->getMessage());
                }
            }else{
                $this->dispatch('alert_pop', 'error', 'invitation not found');
            }
        }

    public function render()
    {

        $this->q = trim($this->q);
        $data['result'] = \App\Models\CustomerInviteMerchant::query()
            ->with(['customer', 'customer_company']) // Eager load the 'users' and 'company' relationships
            ->where('merchant_company_id',$this->company->id)
            ->where('invite_through','direct')
            ->when($this->q, function ($query) {
                $query->WhereHas('customer', function ($query) {
                        $query->where('first_name', 'like', "%{$this->q}%")
                            ->orWhere('last_name', 'like', "%{$this->q}%")
                            ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$this->q}%"]);
                    })
                    ->orWhereHas('customer_company', function ($query) {
                        $query->where('company_name', 'like', "%{$this->q}%");
                    })->where('merchant_company_id',$this->company->id) ->where('invite_through','direct');
            })

            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);


        $data['searchTerm'] = $this->q;
        return view('livewire.merchant.invited-by-customer.index', $data)->layout('layouts.app');
    }
}
