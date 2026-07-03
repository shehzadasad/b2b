<?php

namespace App\Livewire\Customer\Merchants;

use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Component;
use Livewire\WithPagination;

class Add extends Component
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


    public function render()
    {
        return view('livewire.customer.merchants.add')->layout('layouts.app');
    }
}
