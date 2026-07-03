<?php

use App\Models\OdooDatabaseModels\OdooCustomer;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\User;
use App\Models\InvoiceItem;
use App\Mail\NotifiyingCustomerOnInvoiceCreation;
use Illuminate\Support\Facades\Log;
use App\Services\OdooService;
use App\Traits\RainForest;

new #[Layout('layouts.app')] class extends Component {
    use Rainforest;

    public $session_key;
    public $company;
    public $user;
    public $rainforestConnect;
    public $showOnboarding = false;
    public $activeTab = 'billing_profile';

    public function mount()
    {
        $this->user = auth()->user();

        $this->company = auth()->user()->company();


        $this->rainforestConnect = \App\Models\UserRainForestConnect::where('company_id', $this->company->id)->first();

        if ($this->rainforestConnect && request()->get('connect')){
            $result = $this->rain_forest_session($this->rainforestConnect->rain_forest_merchant_id);
            if (isset($result->data) && isset($result->data->session_key)) {
                $this->session_key = $result->data->session_key;
                $this->rainforestConnect->rain_forest_session_key = $result->data->session_key;
                $this->rainforestConnect->save();
                $this->showOnboarding = true;
            }
        }else{
            if ($this->rainforestConnect){
               $result = $this->rain_forest_payin_reports_session();
                if (isset($result->data) && isset($result->data->session_key)) {
                    $this->session_key = $result->data->session_key;
                }
            }
        }
        if ($this->rainforestConnect){

//            echo "<pre>";
//            print_r($this->rainforestConnect->rain_forest_merchant_id);
//            print_r($this->rainforestConnect->rain_forest_merchant_application_id);
//            die;
//            $result = $this->rain_forest_get_merchant($this->rainforestConnect->rain_forest_merchant_id);
//            $result = $this->rain_forest_status_simulate($this->rainforestConnect->rain_forest_merchant_id, $this->rainforestConnect->rain_forest_merchant_application_id);
//            echo "<pre>";
//            print_r($result);
//            die;




        }


    }

    public function approveAccount()
    {

        $result = $this->rain_forest_status_simulate($this->rainforestConnect->rain_forest_merchant_id, $this->rainforestConnect->rain_forest_merchant_application_id);
        if (isset($result->data)) {
            $this->dispatch('alert_pop', 'success', 'Account Approved Successfully');
        }else{
            $this->dispatch('alert_pop', 'error', json_encode($result));

        }

    }

    public function setActiveTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function connectNow()
    {


        if (!$this->rainforestConnect) {
            $onwnerUser = \App\Models\CompanyUser::where('company_id', $this->company->id)->where('type', 'owner')->first();

            $merchantCreate = $this->rain_forest_create_merchant($this->company, $onwnerUser->user);
            if (isset($merchantCreate->data)) {
                if (isset($merchantCreate->data->merchant_id)) {
                    $merchant_id = $merchantCreate->data->merchant_id;
                    $this->rainforestConnect = new \App\Models\UserRainForestConnect();
                    $this->rainforestConnect->company_id = $this->company->id;
                    $this->rainforestConnect->user_id = $this->user->id;
                    $this->rainforestConnect->rain_forest_merchant_id = $merchant_id;
                    $this->rainforestConnect->rain_forest_merchant_application_id = $merchantCreate->data->merchant_application_id;
                    $this->rainforestConnect->rain_forest_merchant_status = $merchantCreate->data->merchant_status;
                    $this->rainforestConnect->rain_forest_merchant_application_status = $merchantCreate->data->merchant_application_status;
                    $this->rainforestConnect->save();
                } else {
                    $this->dispatch('alert_pop', 'error', 'Error in creating merchant');
                   return false;
                }
            }else{
                $this->dispatch('alert_pop', 'error', 'Error in creating merchant');
                return false;
            }
        }

        return redirect()->route('integration.payment.accounts',['connect'=>true]);

    }
    public function rainforestOnboardingSubmitted()
    {
        $this->showOnboarding = false;
        $this->rainforestConnect = \App\Models\UserRainForestConnect::where('company_id', $this->company->id)->first();
        if ($this->rainforestConnect){
            $this->rainforestConnect->rain_forest_merchant_status = 'ONBOARDING';
            $this->rainforestConnect->rain_forest_merchant_application_status = 'PROCESSING';
            $this->rainforestConnect->save();
        }
        $this->dispatch('alert_pop', 'success', 'Onboarding Submitted Successfully');
        return redirect()->route('integration.payment.accounts');
    }
}; ?>

<div class="col-12">
    <div class="col-12 d-flex mt-3 justify-content-center align-items-center flex-col">
        @if(!empty(@$rainforestConnect->rain_forest_merchant_id))
        <div class="w-100">
            <rainforest-payment-report session-key="{{$session_key}}"
                data-filters={"merchant_id":"{{$rainforestConnect->rain_forest_merchant_id}}"}>
            </rainforest-payment-report>
        </div>
        @endif
    </div>
</div>
<script type="module" src="{{env('RAINFOREST_MERCHANT_BUNDLE')}}"></script>

@if($showOnboarding)
@script
<script type="text/javascript">
    $(document).ready(function (){
            var component = document.querySelector('rainforest-merchant-onboarding');
            component.addEventListener('submitted', function (data) {
                $wire.call('rainforestOnboardingSubmitted');
            });
        });
</script>
@endscript
@endif
