<?php

namespace App\Livewire\Customer\Merchants\InvitedByCustomer;

use Livewire\Component;
use Livewire\WithPagination;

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

    public function mount(){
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
        $this->q = $this->q;
        $data['result'] = \App\Models\CustomerInviteMerchant::query()
            ->where('customer_company_id',$this->company->id)
            ->where('invite_through','direct')
            ->when($this->q, function ($query) {
                $query->where(function ($in_q) {
                    $in_q->where('first_name', 'like', "%{$this->q}%")
                        ->orWhere('email', 'like', "%{$this->q}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$this->q}%"]);
                }) ->where('customer_company_id',$this->company->id);
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);
             $data['searchTerm'] = $this->q;
        return view('livewire.customer.merchants.invited-by-customer.index',$data)->layout('layouts.app');
    }

    public function rejectInvite($id){
        $invite = \App\Models\CustomerInviteMerchant::where('id',decrypt($id))->first();
        if($invite){
            $invite->status = "rejected";
            $invite->save();
            $this->dispatch('alert_pop', 'success', 'Invite canceled successfully');
        }else{
            $this->dispatch('alert_pop', 'error', 'invitation not found');
        }
    }
}
