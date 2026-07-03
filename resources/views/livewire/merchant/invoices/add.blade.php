<?php

use App\Models\OdooDatabaseModels\OdooCustomer;
use App\Models\OdooDatabaseModels\OdooProduct;
use App\Models\OdooDatabaseModels\OdooAccount;
use App\Models\OdooDatabaseModels\OdooTax;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\MerchantCustomer;
use App\Models\User;
use App\Models\InvoiceItem;
use App\Mail\NotifiyingCustomerOnInvoiceCreation;
use Illuminate\Support\Facades\Log;
use App\Services\OdooService;

new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\OatfiConnect;
    use \App\Traits\CustomerIo;

    public $user;
    public $po_number;
    public $ae_ref_field;
    public $lead_time;
    public $lead_time_unit = 'days';
    public $inner_search;
    public $is_check_30_days = false,
        $is_check_60_days = false,
        $is_check_90_days = false;
    public $is_merchant_fee_days = 30;
    public $invoice_description, $due_date;
    public $customers = [];
    public $odoo_customers = [];
    public $taxes = [];
    public $accounts = [];
    public $products = [];
    public $filteredProducts = [];
    public $journals = [];
    public $line_items = [];
    public $chosen_customer, $chosen_account, $chosen_journal;
    public $invoice_template_json, $checkTemplateSetting,$preview_invoice_template_json;
    public $discount_amount = 0;

    public $tax_amount = 0;

    public $types = [];
    public $selected_type = '';

    public $company;
    public $new_email;

    public $discountType = '$';
    public $taxType = '$';

    public $isOdooConnected = false;
    public $createOdooInvoiceFlag = false;
    public $odoo_user_configuration = null;

    protected $odooService;

    public $is_default_design_selected = true;
    public $can_select_template = false;
    public $direct_payment_fee_by = 'customer';
    public $save_invoice_data = false;
    public $show_modal = false;
    public $activeTab = '';
    public $payment_offer = 'net-terms';

    public $is_odoo_connected = false;
    public $is_qb_connected = false;
   

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();

        $odoo = \App\Models\OdooUserConfiguration::where('company_id', $this->company->id)->first();
        if ($odoo) {
            $this->is_odoo_connected = true;
        }
        $qb = \App\Models\UserQuickbookConnect::where('company_id', $this->company->id)->first();
        if ($qb) {
            $this->is_qb_connected = true;
        }
      

//        $result = companyOnboarding($this->company->id);
//        if (!$result) {
//            notify()->error('Please complete your onboarding to continue', 'Onboarding');
//            return redirect(route('merchant.onboarding'));
//        }
//
//        $limitcheckOatfi = $this->checkUnderwritingStatus($this->company->oatfi_info->oatfi_business_id, true);
//
//
//        if (!$this->user->allow_user) {
//            if (isset($limitcheckOatfi->status)) {
//                if ($limitcheckOatfi->status != 'APPROVED' || $limitcheckOatfi->creditLimit < 1) {
//                    notify()->error('Your underwritting is in process.', 'Onboarding');
//                    return redirect(route('setting.onboarding'));
//                }
//            } else {
//                notify()->error('Please complete your onboarding to continue', 'Onboarding');
//                return redirect(route('setting.onboarding'));
//            }
//        }


    }

    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
    }



};
?>
<div>
    {!! generateBreadcrumb(
    [['name' => 'Invoices', 'url' => 'invoices.index'], ['name' => 'Add Invoice', 'url' => 'invoices.add']],
    2,
    ) !!}

    @include('layouts.includes.loader')

    <div class="card w-100 border-0 p-0 m-0">
        <div class="card-header border-0 p-0 m-0">
            <div class="w-100 d-flex justify-content-center flex-col">
                <div class="w-100 co-heading text-lg-start text-center">
                    Add New Invoice
                </div>
            </div>
        </div>
        <div class="card-body px-0 pb-0">
            <div class="row">
                <div class="col-12 text-center">
                    <div class="w-100 mb-4 co-main-wrapper">
                        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                            Where would you like to create this invoice?
                        </div>
                        <div class="w-100 co-main-content-wrapper">
                            <div class="col-12 d-flex justify-content-center align-items-center">
                                <!-- Nav tabs -->
                                <ul class="nav nav-tabs border-0 w-100 d-flex gap-2 justify-content-md-start justify-content-center align-items-center flex-row"
                                    id="myTab" role="tablist">
                                    <li class="{{ $activeTab === 'harvv' ? 'custom-tab-active' : 'custom-tab' }}"
                                        role="presentation">
                                        <button wire:click="setActiveTab('harvv')" id="harvvT-tab" data-bs-toggle="tab"
                                            data-bs-target="#harvvT" type="button" role="tab" aria-controls="harvvT"
                                            aria-selected="true"
                                            class="d-flex w-100 justify-content-center align-items-center flex-col gap-2">
                                            <div class="d-flex w-100 justify-content-center align-items-center">
                                                <img class="img-fluid" style="height: 40pt"
                                                    src="{{url('/assets/img/favicon/favicon.ico')}}" />
                                            </div>
                                            <div>
                                                Harvv
                                            </div>
                                        </button>
                                    </li>

                                    @if($is_odoo_connected)
                                    <li class="{{ $activeTab === 'odoo' ? 'custom-tab-active' : 'custom-tab' }}"
                                        role="presentation">
                                        <button wire:click="setActiveTab('odoo')" id="odooT-tab" data-bs-toggle="tab"
                                            data-bs-target="#odooT" type="button" role="tab" aria-controls="odooT"
                                            aria-selected="false"
                                            class="d-flex w-100 justify-content-center align-items-center flex-col gap-2">
                                            <div class="d-flex w-100 justify-content-center align-items-center">
                                                <img class="img-fluid" style="height:41pt"
                                                    src="{{ url('/assets/images/odoo_logo.png') }}" />
                                            </div>
                                            <div>
                                                Odoo
                                            </div>
                                        </button>
                                    </li>
                                    @endif
                                    @if($is_qb_connected)
                                    <li class="{{ $activeTab === 'quickBooks' ? 'custom-tab-active' : 'custom-tab' }}"
                                        role="presentation">
                                        <button wire:click="setActiveTab('quickBooks')" id="quickBooksT-tab"
                                            data-bs-toggle="tab" data-bs-target="#quickBooksT" type="button" role="tab"
                                            aria-controls="quickBooksT" aria-selected="false"
                                            class="d-flex w-100 justify-content-center align-items-center flex-col gap-2">
                                            <div class="d-flex w-100 justify-content-center align-items-center">
                                                <img class="img-fluid" style="height:40pt"
                                                    src="{{ url('/assets/images/quickBook_img.png') }}" />
                                            </div>
                                            <div>
                                                QuickBooks
                                            </div>
                                        </button>
                                    </li>
                                    @endif

                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($activeTab != '')

    <div class="d-flex justify-content-start align-items-start col-12">
        <!-- Tab panes -->
        <div class="tab-content col-12" id="myTabContent">
            {{-- Tab 1 --}}

            @if($activeTab == 'harvv')

            <div class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col show active"
                id="harvvT" role="tabpanel" aria-labelledby="harvvT-tab">
                <livewire:merchant.invoices.add-invoice-components.c-harvv />
            </div>

            @endif

            {{-- Tab 2 --}}

            @if($activeTab == 'odoo' && $is_odoo_connected)

            <div class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col show active" id="odooT"
                role="tabpanel" aria-labelledby="odooT-tab">
                <livewire:merchant.invoices.add-invoice-components.c-odoo />
            </div>

            @endif
            {{-- Tab 3 --}}

            @if($activeTab === 'quickBooks' && $is_qb_connected)

            <div class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col show active"
                id="quickBooksT" role="tabpanel" aria-labelledby="quickBooksT-tab">
                <livewire:merchant.invoices.add-invoice-components.c-quickbooks />
            </div>

            @endif
        </div>
    </div>

    @endif

    {{-- @include('livewire.merchant.invoices.add-invoice-components.c-harvv') --}}

    {{-- Preview Modal --}}

</div>

@push('js')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@endpush
@script
<script>
    $(document).ready(function() {
            $('.customer_select').select2({
                width: '100%'
            });
            $('.customer_select').on('change', function() {
                $wire.set('chosen_customer', $(this).val());
            });

            $('.customer_select').on('select2:open', function() {
                let select2Instance = $(this).data('select2');
                let $searchField = select2Instance.$dropdown.find('.select2-search__field');

                $searchField.on('input', function() {
                    let inputValue = $(this).val();
                    if (inputValue.length >= 3) {
                        $wire.call('isCheckCustomerDropdownValues', inputValue);
                    }
                });
            });

            $('.product_select').on('select2:open', function() {
                let select2Instance = $(this).data('select2');
                let $searchField = select2Instance.$dropdown.find('.select2-search__field');
                let dataKey = $(this).attr('data-key');
                console.log('keyy', data - key);
                $searchField.on('input', function() {

                    let inputValue = $(this).val();
                    if (inputValue.length >= 3) {
                        $wire.call('isCheckProductDropdownValues', inputValue, dataKey);
                    }
                });
            });


        });

        $wire.on('applySelect2', () => {
            setTimeout(() => {
                $('.customer_select').select2({
                    width: '100%'
                });
                $('.customer_select').on('change', function() {
                    $wire.set('chosen_customer', $(this).val());
                });

                $('.product_select,.account-select, .journal-select').select2({
                    width: '100%'
                });
                $('.product_select').on('change', function() {
                    $wire.updatePrice($(this).data('key'), $(this).val());
                    $wire.set('line_items.' + $(this).data('key') + '.product_id', $(this).val());
                    // $wire.set('chosen_customer', $(this).val());
                    $('.product_select').select2({
                        width: '100%'
                    });
                });

                $('.product_select').on('select2:open', function() {
                    let select2Instance = $(this).data('select2');
                    let $searchField = select2Instance.$dropdown.find('.select2-search__field');
                    let dataKey = $(this).attr('data-key');
                    $searchField.on('input', function() {

                        let inputValue = $(this).val();
                        if (inputValue.length >= 3) {
                            $wire.call('isCheckProductDropdownValues', inputValue, dataKey);
                        }
                    });
                });



                $('.account-select').on('change', function() {
                    $wire.set('line_items.' + $(this).data('key') + '.account_id', $(this).val());
                });
                $('.journal-select').on('change', function() {
                    $wire.set('chosen_journal', $(this).val());
                });
            }, 2000);

        });

        $wire.on('openModal', function() {
            setTimeout(() => {
                var myModal = new bootstrap.Modal(document.getElementById('staticBackdrop'));
                myModal.show();
            }, 2000);
        });
</script>
@endscript
