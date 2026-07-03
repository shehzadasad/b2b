<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Log;
use App\Models\OdooUserConfiguration;
use App\Models\OdooDatabaseModels\OdooInvoice;
use App\Models\OdooDatabaseModels\OdooAccount;
use App\Models\OdooDatabaseModels\OdooCustomer;
use App\Models\OdooDatabaseModels\OdooJournal;
use App\Models\OdooDatabaseModels\OdooProduct;
use Livewire\WithPagination;

use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\PlaidConnect;
    use \App\Traits\OatfiConnect;
    use \App\Traits\CustomerIo;
    use withPagination;

    public $user;

    public $plaidsRecord;

    public string $unique_id;

    public $journals = [];
    public $accounts = [];
    public $institution;
    public $company;

    public $updated_needed = false;

    public $odoo_user_configuration = null;
    public $search = '';
    public $activeTab = 'invoices';

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->reloadData();
    }


    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function reloadData()
    {
        $this->odoo_user_configuration = OdooUserConfiguration::where('company_id', $this->user->company()->id)->orderBy('id', 'DESC')->first();
    }

    public function syncDataBtnClick()
    {
        try {
            $command = 'php ' . base_path('artisan') . ' app:odoo-pull --userId=' . $this->user->id . ' > /dev/null 2>&1 & echo $!';
            $pid = exec($command, $output);

            if ($pid) {
                $this->dispatch('alert_pop', 'success', 'Sync started successfully.');
                Log::info('Process started successfully with PID: ' . $pid);
            } else {
                Log::error('Process did not start.');
            }
        } catch (Exception $e) {
            $this->dispatch('alert_pop', 'error', $e->getMessage());
            Log::error('Error while syncing data with odoo from Harvv portal for user - ' . $this->user->id . ' getting exception - ' . $e->getMessage());
        }
    }

    public function disconnectOdooAccount()
    {
        try {
            OdooUserConfiguration::where('user_id', $this->user->id)->delete();
            $this->dispatch('alert_pop', 'success', 'Odoo configuration removed successfully.');
            Log::info('Odoo configuration removed successfully having userId: ' . $this->user->id);
        } catch (Exception $e) {
            $this->dispatch('alert_pop', 'error', $e->getMessage());
        }
    }

    public function with(): array
    {
        $invoices = null;
        $customers = null;
        $products = null;
        if ($this->odoo_user_configuration) {

            if ($this->activeTab == 'invoices') {
                if ($this->search != '') {
                    // reset the pagination after search
                    $this->resetPage();

                    //search for json column

                    $invoices = OdooInvoice::where('merchant_company_id', $this->user->company()->id)
                        ->where(function ($query) {
                                 $query->where('json_data', 'like', '%' . $this->search . '%')
                                ->orWhere('odoo_invoice_id', 'like', '%' . $this->search . '%');
                        })->paginate(10);
                } else {
                    $invoices = OdooInvoice::where('merchant_company_id', $this->user->company()->id)->paginate(10);
                }
            }
            elseif ($this->activeTab == 'products') {
                if ($this->search != '') {
                    // reset the pagination after search
                    $this->resetPage();

                    //search for json column

                    $products = OdooProduct::where('company_id', $this->user->company()->id)
                        ->where(function ($query) {
                                 $query->where('json_data', 'like', '%' . $this->search . '%')
                                ->orWhere('odoo_id', 'like', '%' . $this->search . '%');
                        })->paginate(10);
                } else {
                    $products = OdooProduct::where('company_id', $this->user->company()->id)->paginate(10);
                }
            }
            elseif ($this->activeTab == 'customer') {
                if ($this->search != '') {
                    // reset the pagination after search
                    $this->resetPage();

                    //search for json column

                    $customers = OdooCustomer::where('company_id', $this->user->company()->id)
                        ->where(function ($query) {
                                 $query->where('json_data', 'like', '%' . $this->search . '%')
                                ->orWhere('odoo_id', 'like', '%' . $this->search . '%');
                        })->paginate(10);
                } else {
                    $customers = OdooCustomer::where('company_id', $this->user->company()->id)->paginate(10);
                }
            }

           
            //$this->journals = OdooJournal::where('company_id',$this->user->company()->id)->get();
            //$this->accounts = OdooAccount::where('company_id',$this->user->company()->id)->get();
        }
        return [
            'invoices' => $invoices,
            'customers' => $customers,
            'products' => $products
        ];

    }
}; ?>

<div>
    {!! generateBreadcrumb(
        [['name' => 'Integrations', 'url' => '#'], ['name' => 'Odoo', 'url' => 'integration.odoo']],
        2,
    ) !!}

    <div class="card border-0 mt-3">
        <div class="border-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2
                        class="d-flex flex-md-row flex-col justify-content-md-start justify-content-center align-items-center">
                        <div
                            style="font-size: 30px;
                                font-style: normal;
                                font-weight: 600;
                                color:#101828">
                            Odoo
                        </div>
                    </h2>
                </div>
                <div
                    class="d-flex col-12 col-md-auto justify-content-md-end justify-content-center align-items-center flex-md-row flex-col">
                    <a wire:click.prevent="disconnectOdooAccount"
                       wire:confirm.prompt="Are you sure?\n\nType YES to confirm|YES"
                       href="javascript:void(0)" style="text-decoration: none"
                       class=" col-md-auto col-12">
                        <button
                            class="dc-button d-flex col-md-auto col-12 justify-content-center align-items-center flex-row">
                            Disconnect
                        </button>
                    </a>
                    <a wire:click="syncDataBtnClick" href="javascript:void(0)" style="text-decoration: none"
                       class="ms-md-2 mt-2 mt-md-0 col-md-auto col-12">
                        <button
                            class="dc-button d-flex col-md-auto col-12 justify-content-center align-items-center flex-row">
                            Sync Data
                        </button>
                    </a>
                </div>
            </div>

            <div class="w-100 mt-md-2 mt-3">
                <!-- Nav tabs -->
                <ul class="nav nav-tabs border-0 w-100 d-flex gap-3 justify-content-md-start justify-content-center align-items-center flex-row"
                    id="myTab" role="tablist">
                    <li class="{{ $activeTab === 'invoices' ? 'custom-tab-active' : 'custom-tab' }}"
                        role="presentation">
                        <button wire:click="setActiveTab('invoices')" id="invoicesT-tab" data-bs-toggle="tab"
                                data-bs-target="#invoicesT" type="button" role="tab" aria-controls="invoicesT"
                                aria-selected="true">Invoices
                        </button>
                    </li>
                    <li class="{{ $activeTab === 'products' ? 'custom-tab-active' : 'custom-tab' }}"
                        role="presentation">
                        <button wire:click="setActiveTab('products')" class="" id="productsT-tab"
                                data-bs-toggle="tab" data-bs-target="#productsT" type="button" role="tab"
                                aria-controls="productsT" aria-selected="false">Products
                        </button>
                    </li>
                    <li class="{{ $activeTab === 'customer' ? 'custom-tab-active' : 'custom-tab' }}"
                        role="presentation">
                        <button wire:click="setActiveTab('customer')" class="" id="customerT-tab"
                                data-bs-toggle="tab" data-bs-target="#customerT" type="button" role="tab"
                                aria-controls="customerT" aria-selected="false">Customers
                        </button>
                    </li>

                    <!--<li class="{{ $activeTab === 'accounts' ? 'custom-tab-active' : 'custom-tab' }}"
                        role="presentation">
                        <button wire:click="setActiveTab('accounts')" class="" id="accountsT-tab"
                            data-bs-toggle="tab" data-bs-target="#accountsT" type="button" role="tab"
                            aria-controls="accountsT" aria-selected="false">Accounts</button>
                    </li>

                    <li class="{{ $activeTab === 'journals' ? 'custom-tab-active' : 'custom-tab' }}"
                        role="presentation">
                        <button wire:click="setActiveTab('journals')" class="" id="journalsT-tab"
                            data-bs-toggle="tab" data-bs-target="#journalsT" type="button" role="tab"
                            aria-controls="journalsT" aria-selected="false">Journals</button>
                    </li>-->
                </ul>

                <!-- Tab panes -->
                <div class="tab-content" id="myTabContent">
                    {{-- @include('layouts.includes.loader') --}}
                    {{-- Tab 1 --}}

                    <div
                        class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col {{ $activeTab === 'invoices' ? 'show active' : 'd-none' }}"
                        id="invoicesT" role="tabpanel" aria-labelledby="invoicesT-tab">

                        @include('livewire.common.integrations.odoo-components.invoices')
                    </div>

                    {{-- Tab 2 --}}

                    <div
                        class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col {{ $activeTab === 'products' ? 'show active' : 'd-none' }}"
                        id="productsT" role="tabpanel" aria-labelledby="productsT-tab">
                        @include('livewire.common.integrations.odoo-components.products')
                    </div>

                    {{-- Tab 3 --}}

                    <div
                        class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col {{ $activeTab === 'customer' ? 'show active' : 'd-none' }}"
                        id="customerT" role="tabpanel" aria-labelledby="customerT-tab">
                        @include('livewire.common.integrations.odoo-components.customer')
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
