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
use App\Traits\CustomerIo;
new #[Layout('layouts.app')] class extends Component {
//    use \App\Traits\OatfiConnect;

    use Rainforest,CustomerIo;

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
            Log::info(json_encode($merchantCreate));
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
                    if (
                    $this->rainforestConnect->rain_forest_merchant_status == 'pending' &&
                    $this->rainforestConnect->rain_forest_merchant_application_status == 'created'
                    ) {
                    $payload = [
                    'user_id' => $this->rainforestConnect->user_id,
                    'company_id' => $this->rainforestConnect->company_id,
                    'company_name' => $this->company->company_name,
                    'timestamp' => now()->toDateTimeString(),
                    ];
                    try {
                    $this->trackEvent($this->rainforestConnect->user_id, 'rainforest_application_created', $payload);
                    } catch (\Exception $exception) {
                    Log::error('Error while tracking rainforest_application_created in payment-account blade Customer.io - ' . $exception->getMessage());
                    }
                }

                if (
                    $this->rainforestConnect->rain_forest_merchant_status == 'onboarding' &&
                    $this->rainforestConnect->rain_forest_merchant_application_status == 'needs_information'
                    ) {
                    $payload = [
                    'user_id' => $this->rainforestConnect->user_id,
                    'company_id' => $this->rainforestConnect->company_id,
                    'company_name' => $this->company->name,
                    'timestamp' => now()->toDateTimeString(),
                    ];
                    try {
                    $this->trackEvent($this->rainforestConnect->user_id, 'rainforest_application_updated', $payload);
                    } catch (\Exception $exception) {
                    Log::error('Error while tracking rainforest_application_updated in payment-account blade Customer.io - ' . $exception->getMessage());
                    }
                }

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
            $this->rainforestConnect->rain_forest_merchant_status = 'onboarding';
            $this->rainforestConnect->rain_forest_merchant_application_status = 'processing';
            $this->rainforestConnect->save();
            $payload = [
                'user_id' => $this->user->id,
                'company_id' => $this->company->id,
                'company_name' => $this->company->company_name ?? '',
                'timestamp' => now()->toDateTimeString(),
            ];

            try {
                $this->trackEvent($this->user->id, 'rainforest_application_submitted', $payload);
            } catch (\Exception $e) {
                Log::error("Error while sending rainforest_application_submitted event from payment-blade: " . $e->getMessage());
            }

        }
        $this->dispatch('alert_pop', 'success', 'Onboarding Submitted Successfully');
        return redirect()->route('integration.payment.accounts');
    }


};
?>
<div>
    {!! generateBreadcrumb(
    [['name' => 'Integrations', 'url' => 'dashboard'], ['name' => 'Payment Method', 'url' =>
    'integration.payment.accounts']],
    2,
    ) !!}
    <div class="card border-0">
        <div class="card-header border-0 pt-0">
            <div
                class="w-100 d-flex justify-content-md-between justify-content-center align-items-center flex-col flex-md-row">
                <h2 style="font-size: 30px; font-weight: 600; color:#101828;">
                    Payment Method
                </h2>

                @if($rainforestConnect && request()->get('testing'))
                <a href="javascript:void(0)" class="invoice-reject-button" wire:click="approveAccount">Approve
                    Account</a>
                @endif
                @if(request()->get('connect'))
                <a href="{{route('integration.payment.accounts')}}" class="invoice-reject-button">Back</a>
                @endif
            </div>
        </div>
        <div class="card-body mt-0 pt-0">
            @if($showOnboarding)
            @php
            $arr = array([
            "name" => $this->user->first_name.' '.$this->user->last_name,
            "date" => $this->rainforestConnect? \Carbon\Carbon::parse($this->rainforestConnect->created_at)->format('M
            d,Y') : \Carbon\Carbon::now()->format('M d,Y')
            ]
            );
            $encodedemailname = base64_encode(json_encode($arr));
            $terms_url = "https://harvv.com/payment-processing-agreement?".$encodedemailname;
            @endphp
            <div class="w-100 mt-md-2 mt-3">
                <rainforest-merchant-onboarding session-key="{{$session_key??''}}"
                    merchant-id="{{$this->rainforestConnect->rain_forest_merchant_id}}"
                    merchant-application-id="{{$this->rainforestConnect->rain_forest_merchant_application_id}}"
                    terms-and-conditions-url="{{$terms_url}}"></rainforest-merchant-onboarding>
            </div>
            @endif

            @if(!$showOnboarding && empty($this->rainforestConnect))
            <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                <div style="height: 480px; width:480px; position: relative;"
                    class="integrate-rf-wrapper d-flex justify-content-center align-items-center flex-col">
                    <div class="integrate-rf-icon-wrapper d-flex justify-content-center align-items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="42" height="42" viewBox="0 0 42 42" fill="none">
                            <g filter="url(#filter0_dd_5275_77054)">
                                <path
                                    d="M17.667 21.6669C18.3828 22.6238 19.2959 23.4156 20.3446 23.9885C21.3932 24.5614 22.5528 24.9021 23.7447 24.9875C24.9367 25.0729 26.133 24.9009 27.2526 24.4832C28.3722 24.0656 29.3889 23.412 30.2337 22.5669L35.2337 17.5669C36.7517 15.9952 37.5916 13.8902 37.5726 11.7053C37.5536 9.52028 36.6772 7.43018 35.1322 5.88511C33.5871 4.34005 31.497 3.46364 29.312 3.44465C27.127 3.42566 25.022 4.26562 23.4503 5.7836L20.5837 8.6336M24.3337 18.3336C23.6179 17.3767 22.7047 16.585 21.6561 16.012C20.6074 15.4391 19.4478 15.0984 18.2559 15.013C17.064 14.9277 15.8677 15.0997 14.7481 15.5173C13.6285 15.9349 12.6118 16.5885 11.767 17.4336L6.767 22.4336C5.24902 24.0053 4.40906 26.1103 4.42805 28.2953C4.44704 30.4803 5.32344 32.5704 6.86851 34.1154C8.41358 35.6605 10.5037 36.5369 12.6887 36.5559C14.8736 36.5749 16.9786 35.7349 18.5503 34.2169L21.4003 31.3669"
                                    stroke="black" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </g>
                            <defs>
                                <filter id="filter0_dd_5275_77054" x="-2" y="-2" width="46" height="46"
                                    filterUnits="userSpaceOnUse" color-interpolation-filters="sRGB">
                                    <feFlood flood-opacity="0" result="BackgroundImageFix" />
                                    <feColorMatrix in="SourceAlpha" type="matrix"
                                        values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha" />
                                    <feOffset dy="1" />
                                    <feGaussianBlur stdDeviation="1" />
                                    <feComposite in2="hardAlpha" operator="out" />
                                    <feColorMatrix type="matrix"
                                        values="0 0 0 0 0.0627451 0 0 0 0 0.0941176 0 0 0 0 0.156863 0 0 0 0.06 0" />
                                    <feBlend mode="normal" in2="BackgroundImageFix"
                                        result="effect1_dropShadow_5275_77054" />
                                    <feColorMatrix in="SourceAlpha" type="matrix"
                                        values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" result="hardAlpha" />
                                    <feOffset dy="1" />
                                    <feGaussianBlur stdDeviation="1.5" />
                                    <feComposite in2="hardAlpha" operator="out" />
                                    <feColorMatrix type="matrix"
                                        values="0 0 0 0 0.0627451 0 0 0 0 0.0941176 0 0 0 0 0.156863 0 0 0 0.1 0" />
                                    <feBlend mode="normal" in2="effect1_dropShadow_5275_77054"
                                        result="effect2_dropShadow_5275_77054" />
                                    <feBlend mode="normal" in="SourceGraphic" in2="effect2_dropShadow_5275_77054"
                                        result="shape" />
                                </filter>
                            </defs>
                        </svg>
                    </div>
                </div>
                <div style="position: absolute; margin-top:220pt"
                    class="d-flex justify-content-center gap-3 align-items-center flex-col">
                    <div class="w-100 text-center integrate-rf-heading">
                        Payment Method Integration
                    </div>
                    <div class="w-75 text-center integrate-rf-sub-heading">
                        Connect your payment accounts to start accepting and managing transactions more easily.
                    </div>
                    @if(!request()->get('connect'))
                    <a href="javascript:void(0)" wire:click="connectNow"
                        class="col-md-auto col-12 invoice-accept-button gap-2 d-flex justify-content-center align-items-center flex-row">
                        <svg xmlns="http://www.w3.org/2000/svg" width="21" height="20" viewBox="0 0 21 20" fill="none">
                            <path
                                d="M8.8335 10.833C9.19138 11.3114 9.64796 11.7073 10.1723 11.9938C10.6966 12.2802 11.2764 12.4506 11.8724 12.4933C12.4683 12.5359 13.0665 12.45 13.6263 12.2411C14.1861 12.0323 14.6944 11.7055 15.1168 11.283L17.6168 8.78298C18.3758 7.99714 18.7958 6.94463 18.7863 5.85214C18.7768 4.75965 18.3386 3.7146 17.5661 2.94207C16.7935 2.16953 15.7485 1.73133 14.656 1.72184C13.5635 1.71234 12.511 2.13232 11.7252 2.89131L10.2918 4.31631M12.1668 9.16631C11.809 8.68787 11.3524 8.29199 10.828 8.00553C10.3037 7.71906 9.72391 7.54871 9.12796 7.50603C8.532 7.46335 7.93384 7.54934 7.37405 7.75816C6.81425 7.96698 6.3059 8.29375 5.8835 8.71631L3.3835 11.2163C2.62451 12.0022 2.20453 13.0547 2.21402 14.1472C2.22352 15.2396 2.66172 16.2847 3.43426 17.0572C4.20679 17.8298 5.25184 18.268 6.34433 18.2775C7.43681 18.2869 8.48932 17.867 9.27517 17.108L10.7002 15.683"
                                stroke="white" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        @if(!empty($this->rainforestConnect) &&
                        strtolower($this->rainforestConnect->rain_forest_merchant_status)=="active" &&
                        strtolower($this->rainforestConnect->rain_forest_merchant_application_status)=="completed")
                        <div>
                            View Onboarding
                        </div>
                        @elseif(!empty($this->rainforestConnect) &&
                        strtolower($this->rainforestConnect->rain_forest_merchant_status)=="active" &&
                        strtolower($this->rainforestConnect->rain_forest_merchant_application_status)=="processing")
                        <div>
                            Onboarding in Progress
                        </div>
                        @elseif(!empty($this->rainforestConnect) &&
                        strtolower($this->rainforestConnect->rain_forest_merchant_status)=="active" &&
                        strtolower($this->rainforestConnect->rain_forest_merchant_application_status)=="rejected")
                        <div>
                            Onboarding Rejected
                        </div>
                        @elseif(!empty($this->rainforestConnect) &&
                        strtolower($this->rainforestConnect->rain_forest_merchant_status)=="active" &&
                        strtolower($this->rainforestConnect->rain_forest_merchant_application_status)=="pending")
                        <div>
                            Onboarding Pending
                        </div>
                        @elseif(empty($this->rainforestConnect))
                        <div>
                            Connect Now
                        </div>
                        @else
                        <div>
                            Complete Now
                        </div>
                        @endif
                    </a>
                    @endif
                </div>
            </div>
            @endif

            @if(!$showOnboarding && !empty($this->rainforestConnect) &&
            (strtolower($this->rainforestConnect->rain_forest_merchant_status)!="active" ||
            strtolower($this->rainforestConnect->rain_forest_merchant_application_status)!="completed"))

            <div style="border-radius: 12px; padding: 24px; border: 1px solid #EAECF0; background: #FFF;"
                class="w-100 d-flex justify-content-center align-items-center gap-2 gap-md-3 flex-col">
                <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                    <livewire:merchant.integration.rainforest-components.onboarding-svg />
                </div>
                <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                    <div style="color:#000; font-size: 16pt; font-weight: 600; line-height: 24px;"
                        class="w-100 text-center">
                        @if(strtolower($this->rainforestConnect->rain_forest_merchant_application_status)=="created")
                        Complete Your Account Integration Process
                        @else
                        Your Account Integration Is In Progress
                        @endif
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center flex-col align-items-center">
                    <div style="color:#000; font-size: 14px; font-weight: 500; line-height: 24px;"
                        class="w-100 text-center d-flex justify-content-center align-items-center flex-row gap-2">
                        <div>
                            Merchant Status:
                        </div>
                        {!! getSVStatusBadge(strtolower($this->rainforestConnect->rain_forest_merchant_status)) !!}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center flex-col align-items-center">
                    <div style="color:#000; font-size: 14px; font-weight: 500; line-height: 24px;"
                        class="w-100 text-center d-flex justify-content-center align-items-center flex-row gap-2">
                        <div>
                            Application Status:
                        </div>
                        {!!getSVStatusBadge(strtolower($this->rainforestConnect->rain_forest_merchant_application_status))!!}
                    </div>
                </div>
                @if(strtolower($this->rainforestConnect->rain_forest_merchant_application_status)=="created" ||
                strtolower($this->rainforestConnect->rain_forest_merchant_application_status)=="needs_information")
                <div class="w-100 d-flex justify-content-center flex-col align-items-center">
                    <a href="javascript:void(0)" wire:click="connectNow"
                        class="col-md-auto col-12 invoice-accept-button d-flex justify-content-center align-items-center flex-row gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="21" height="20" viewBox="0 0 21 20" fill="none">
                            <path
                                d="M8.8335 10.833C9.19138 11.3114 9.64796 11.7073 10.1723 11.9938C10.6966 12.2802 11.2764 12.4506 11.8724 12.4933C12.4683 12.5359 13.0665 12.45 13.6263 12.2411C14.1861 12.0323 14.6944 11.7055 15.1168 11.283L17.6168 8.78298C18.3758 7.99714 18.7958 6.94463 18.7863 5.85214C18.7768 4.75965 18.3386 3.7146 17.5661 2.94207C16.7935 2.16953 15.7485 1.73133 14.656 1.72184C13.5635 1.71234 12.511 2.13232 11.7252 2.89131L10.2918 4.31631M12.1668 9.16631C11.809 8.68787 11.3524 8.29199 10.828 8.00553C10.3037 7.71906 9.72391 7.54871 9.12796 7.50603C8.532 7.46335 7.93384 7.54934 7.37405 7.75816C6.81425 7.96698 6.3059 8.29375 5.8835 8.71631L3.3835 11.2163C2.62451 12.0022 2.20453 13.0547 2.21402 14.1472C2.22352 15.2396 2.66172 16.2847 3.43426 17.0572C4.20679 17.8298 5.25184 18.268 6.34433 18.2775C7.43681 18.2869 8.48932 17.867 9.27517 17.108L10.7002 15.683"
                                stroke="white" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div>
                            Complete Now
                        </div>
                    </a>
                </div>
                @endif
            </div>
            @endif

            @if(!empty($this->rainforestConnect) &&
            strtolower($this->rainforestConnect->rain_forest_merchant_status)=="active" &&
            strtolower($this->rainforestConnect->rain_forest_merchant_application_status)=="completed")
            <div class="w-100 mt-md-0 mt-3">
                {{-- Nav tabs --}}

                <ul class="nav nav-tabs border-0 w-100 d-flex gap-3 justify-content-md-start justify-content-center align-items-center flex-row"
                    id="myTab" role="tablist">

                    {{-- Tab 1 --}}

                    <li class="{{ $activeTab === 'billing_profile' ? 'custom-tab-active' : 'custom-tab' }}"
                        role="presentation">
                        <button wire:click="setActiveTab('billing_profile')" class="" id="billing_profileT-tab"
                            data-bs-toggle="tab" data-bs-target="#billing_profileT" type="button" role="tab"
                            aria-controls="billing_profileT" aria-selected="true">Billing Profile</button>
                    </li>

                    {{-- Tab 2 --}}

                    <li class="{{ $activeTab === 'deposit_report' ? 'custom-tab-active' : 'custom-tab' }}"
                        role="presentation">
                        <button wire:click="setActiveTab('deposit_report')" id="deposit_reportT-tab"
                            data-bs-toggle="tab" data-bs-target="#deposit_reportT" type="button" role="tab"
                            aria-controls="deposit_reportT" aria-selected="false">Deposit Report</button>
                    </li>
                </ul>


                {{-- Tab panes --}}

                <div class="tab-content" id="myTabContent">
                    @include('layouts.includes.loader')
                    {{-- Tab 1 --}}

                    <div class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col {{ $activeTab === 'billing_profile' ? 'show active' : 'd-none' }}"
                        id="billing_profileT" role="tabpanel" aria-labelledby="billing_profileT-tab">
                        <livewire:merchant.integration.rainforest-components.billing-profile
                            :rainforestConnect="$rainforestConnect" />
                    </div>

                    {{-- Tab 2--}}

                    <div class="tab-pane d-flex justify-content-center align-items-center w-100 flex-col {{ $activeTab === 'deposit_report' ? 'show active' : 'd-none' }}"
                        id="deposit_reportT" role="tabpanel" aria-labelledby="deposit_reportT-tab">
                        <livewire:merchant.integration.rainforest-components.deposit-report />
                    </div>

                </div>
            </div>
            @endif

        </div>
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