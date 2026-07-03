<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Log;
use App\Models\OdooUserConfiguration;
use App\Traits\RainForest;

new #[Layout('layouts.app')] class extends Component {

    use RainForest;
    public $activeIndex = 0;
    public $subscription = "standard";

    public $rainforestConnect;

    public function mount($rainforestConnect)
    {
        $this->rainforestConnect = $rainforestConnect;
    }

    public function switchSubscription($pkg_id)
    {
        $result = $this->rain_forest_switch_subscription($this->rainforestConnect->rain_forest_merchant_id,$pkg_id);
        if (isset($result->data->billing_profile_id)){
            $this->rainforestConnect->rain_forest_billing_profile_id = $result->data->billing_profile_id;
            $this->rainforestConnect->rain_forest_billing_profile_type = $result->data->billing_profile->name??'';
            $this->rainforestConnect->save();
            $this->dispatch('alert_pop', 'success', 'Billing profile updated successfully');
        }else{
            $this->dispatch('alert_pop', 'error', 'There was some error.please try again!');
        }

    }


    public function toggleAccordion($index)
    {
        if ($this->activeIndex === $index) {
            $this->activeIndex = null;
        } else {
            $this->activeIndex = $index;
        }
    }
    public function with(){
        return [
            'rainforestConnect' => $this->rainforestConnect,
            'profiles' => $this->rain_forest_get_all_billing_profiles(),
        ];

    }
}; ?>

<div class="w-100">
    @if(!empty($this->rainforestConnect) && $this->rainforestConnect->rain_forest_merchant_status=="active" &&
    $this->rainforestConnect->rain_forest_merchant_application_status=="completed")
    @include('layouts.includes.loader')
    <div class="w-100">
        <div class="mt-4 w-100">
            <div x-data="{ activeIndex: 0 }">
                @if(isset($profiles->data->results))
                @foreach($profiles->data->results as $key => $row)
                <div :class="activeIndex === {{ $key }} ? 'accordion-active mt-3' : 'accordion mt-3'">
                    <div class="accordion-header accordion-heading-text"
                        @click="activeIndex = activeIndex === {{ $key }} ? null : {{ $key }}">
                        <span class="d-flex justify-content-center align-items-center">
                            <span>
                                {{$row->name}}
                            </span>
                            @if($rainforestConnect->rain_forest_billing_profile_id == $row->billing_profile_id)
                            <span class="ms-2 accordion-heading-status">
                                {!! getSVStatusBadge('Subscribed') !!}
                            </span>
                            @endif
                        </span>
                        <span class="accordion-arrow">
                            <svg x-show="activeIndex !== {{ $key }}" xmlns="http://www.w3.org/2000/svg" width="24"
                                height="24" viewBox="0 0 24 24" fill="none">
                                <path d="M6 9L12 15L18 9" stroke="black" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <svg x-show="activeIndex === {{ $key }}" xmlns="http://www.w3.org/2000/svg" width="24"
                                height="24" viewBox="0 0 24 24" fill="none">
                                <path d="M18 15L12 9L6 15" stroke="black" stroke-width="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                        </span>
                    </div>
                    <div class="accordion-content" x-ref="content{{ $key }}"
                        x-bind:style="activeIndex === {{ $key }} ? 'height: auto; display: flex' : 'height: 0; display: none'">
                        <div class="w-100 d-flex gap-3 justify-content-center align-items-center flex-col">
                            <div class="w-100 d-flex justify-content-between align-items-center flex-row">
                                <div class="accordion-content-heading">
                                    Card Transaction Volume Fee :
                                </div>
                                <div class="accordion-content-sub-text">
                                    {{$row->card_rate/1000}}% + ${{$row->card_fee/100}}
                                </div>
                            </div>
                            <div class="w-100 d-flex justify-content-between align-items-center flex-row">
                                <div class="accordion-content-heading">
                                    ACH Transaction Volume Fee :
                                </div>
                                <div class="accordion-content-sub-text">
                                    {{$row->ach_rate/1000}}% up to US {{$row->ach_rate_cap/100}} + US
                                    {{$row->ach_fee/100}}
                                </div>
                            </div>
                            <div class="w-100 d-flex justify-content-between align-items-center flex-row">
                                <div class="accordion-content-heading">
                                    Card and ACH Refund Per Item Fee :
                                </div>
                                <div class="accordion-content-sub-text">
                                    {{$row->card_refund_rate/1000}}% + ${{$row->card_refund_fee/100}}
                                </div>
                            </div>
                            <div class="w-100 d-flex justify-content-between align-items-center flex-row">
                                <div class="accordion-content-heading">
                                    Chargeback, ACH Return, and Dispute Fee :
                                </div>
                                <div class="accordion-content-sub-text">
                                    ${{$row->ach_dispute_fee/100}}
                                </div>
                            </div>
                            <div class="w-100 d-flex justify-content-between align-items-center flex-row">
                                <div class="accordion-content-heading">
                                    Account Updater (Per Card Updated) :
                                </div>
                                <div class="accordion-content-sub-text">
                                    ${{$row->threeds_attempt_fee/100}}
                                </div>
                            </div>
                            @if($rainforestConnect->rain_forest_billing_profile_id != $row->billing_profile_id)
                            <div class="w-100 d-flex justify-content-center justify-content-md-end align-items-center">
                                <button wire:click="switchSubscription('{{$row->billing_profile_id}}')"
                                    class="col-md-auto col-12 d-flex justify-content-center align-items-center flex-row gap-2 invoice-reject-button"
                                    disabled>
                                    <img src="{{ url('assets/img/favicon/favicon.ico') }}" style="height: 30px" alt="">
                                    <div>
                                        Contact HARVV team for upgrade
                                    </div>
                                </button>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
                @endforeach
                @endif
            </div>
        </div>
    </div>
    @endif
</div>