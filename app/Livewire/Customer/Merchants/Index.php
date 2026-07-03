<?php

namespace App\Livewire\Customer\Merchants;

use App\Models\User;
use Illuminate\Support\Facades\Mail;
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
    public $subscription;

    public function mount(){
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->subscription = $this->company->subscription;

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
        $data['merchants'] = $this->company->merchants()
            ->when($this->q, function ($query) {
                $query->where(function($subQuery) {
                    $subQuery->where('first_name', 'like', "%{$this->q}%")
                        ->orWhere('last_name', 'like', "%{$this->q}%")
                        ->orWhere('email', 'like', "%{$this->q}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$this->q}%"]);
                });
            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);
        $data['searchTerm'] = $this->q;

        return view('livewire.customer.merchants.index', $data)->layout('layouts.app');
    }
}
