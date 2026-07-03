<div class="w-100 mt-4 d-flex justify-content-center align-items-center flex-col gap-4">
    {{-- Payment Terms --}}

    <div class="w-100 co-main-wrapper">
        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
            Payment Terms
        </div>
        <div class="w-100 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col flex-md-row">
            <div class="w-100">
                <div class="col-12">
                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                        How would you like customer to pay:
                    </label>
                    @if (!$rainforestAndOatfi['rainforest'] && !$rainforestAndOatfi['oatfi'])
                    <div class="alert alert-primary bg-info text-white" role="alert">
                        You have to connect Rainforest and Oatfi to use this feature.
                    </div>
                @endif
                    <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                        <li class="mx-md-3">
                            <div class="form-check form-check-inline">
                                <input style="cursor: pointer;" id="offer_net_terms_select" class="form-check-input"
                                    type="radio" value="net-terms"   {{ !$rainforestAndOatfi['oatfi'] ? 'disabled' : '' }}
                                    {{ $payment_offer == 'net-terms' ? 'checked' : '' }} name="payment_offer"
                                    wire:click="setPaymentOffer('net-terms')">
                                <label for="offer_net_terms_select"
                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                    Offer Net Terms {!! !$rainforestAndOatfi['oatfi'] ? '<span class="text-danger">(Not Enabled)</span>' : '' !!}
                                </label>
                            </div>
                        </li>
                        @if ($rainforestAndOatfi['direct_payment'])
                        <li class="mx-md-3">
                            <div class="form-check form-check-inline">
                                <input style="cursor: pointer;" id="offer_direct_payment_select"
                                    class="form-check-input" type="radio" value="net-terms" {{ !$rainforestAndOatfi['rainforest'] ? 'disabled' : '' }}
                                    {{ $payment_offer == 'direct-payment' ? 'checked' : '' }} name="payment_offer"
                                    wire:click="setPaymentOffer('direct-payment')">
                                <label for="offer_direct_payment_select"
                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                    Offer Direct payment {!! !$rainforestAndOatfi['rainforest'] ? '<span class="text-danger">(Not Enabled)</span>' : '' !!}
                                </label>
                            </div>
                        </li>
                        @endif
                        @if ($rainforestAndOatfi['rainforest'] && $rainforestAndOatfi['oatfi'])
                        <li class="mx-md-3">
                            <div class="form-check form-check-inline">
                                <input style="cursor: pointer;" id="offer_both_terms_select" class="form-check-input"
                                    type="radio" value="both"
                                    {{ $payment_offer == 'both' ? 'checked' : '' }} name="payment_offer"
                                    wire:click="setPaymentOffer('both')">
                                <label for="offer_both_terms_select"
                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                    Both
                                </label>
                            </div>
                        </li>
                        @endif
                    </ul>
                </div>
            </div>

            @if ($payment_offer == 'net-terms'|| $payment_offer == 'both')
                <div class="w-100">
                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                        Please select terms you want customer to opt for in financing:
                    </label>
                    <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                        <li class="mx-md-3">
                            <div class="form-check">
                                <input id="30_days" style="cursor: pointer" class="form-check-input" type="checkbox"
                                    value="" wire:model.live="is_check_30_days">
                                <label for="30_days"
                                    style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                    class="form-check-label">
                                    30 Days
                                </label>
                            </div>
                        </li>
                        <li class="mx-md-3">
                            <div class="form-check">
                                <input id="60_days" style="cursor: pointer" class="form-check-input" type="checkbox"
                                    value="" wire:model.live="is_check_60_days">
                                <label for="60_days"
                                    style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                    class="form-check-label">
                                    60 Days
                                </label>
                            </div>
                        </li>
                        <li class="mx-md-3">
                            <div class="form-check">
                                <input id="90_days" style="cursor: pointer" class="form-check-input" type="checkbox"
                                    value="" wire:model.live="is_check_90_days">
                                <label for="90_days"
                                    style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                    class="form-check-label">
                                    90 Days
                                </label>
                            </div>
                        </li>
                    </ul>
                </div>
            @endif
        </div>
    </div>

    {{-- Who Will Cover Fees? --}}

    <div class="w-100 co-main-wrapper">
        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
            Who Will Cover Fees?
        </div>
        <div class="w-100 co-main-content-wrapper">
            <div class="col-12 d-flex justify-content-center flex-col align-items-center">
                <div
                    class="col-12 d-flex gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                    @if ($payment_offer == 'both' || $payment_offer == 'direct-payment')
                    <div class="w-100">
                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                            Who will pay financing fees in case of direct payment:
                        </label>
                        <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                            <li class="mx-md-3">
                                <div class="form-check form-check-inline">
                                    <input style="cursor: pointer;" id="direct_payment_fee_by_customer"
                                        class="form-check-input" type="radio" value="customer"
                                        {{ $direct_payment_fee_by == 'customer' ? 'checked' : '' }}
                                        name="direct_payment_fee_by" wire:model="direct_payment_fee_by"
                                        wire:change="toggle">
                                    <label for="direct_payment_fee_by_customer"
                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                        Buyer Covers Fees
                                    </label>
                                </div>
                            </li>
                            <li class="mx-md-3">
                                <div class="form-check form-check-inline">
                                    <input style="cursor: pointer;" id="direct_payment_fee_by_merchant"
                                        class="form-check-input" type="radio" value="merchant"
                                        {{ $direct_payment_fee_by == 'merchant' ? 'checked' : '' }}
                                        name="direct_payment_fee_by" wire:model="direct_payment_fee_by"
                                        wire:change="toggle">
                                    <label for="direct_payment_fee_by_merchant"
                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                        I Cover Fees
                                    </label>
                                </div>
                            </li>
                        </ul>
                    </div>
                    @endif
                    @if ($payment_offer == 'net-terms' || $payment_offer == 'both')
                        <div class="w-100">
                            <label style="font-size: 14px; font-weight: 600; color:#344054">
                                Please select financing fees you want to pay:
                            </label>
                            <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                                <li class="mx-md-3">
                                    <div class="form-check">
                                        <input style="cursor: pointer;" id="30_days_d" class="form-check-input"
                                            type="radio" value="30" name="is_merchant_days"
                                            wire:model="is_merchant_fee_days" wire:change="storeFinancingFees">
                                        <label for="30_days_d"
                                            style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                            class="form-check-label">
                                            30 Days
                                        </label>
                                    </div>
                                </li>
                                <li class="mx-md-3">
                                    <div class="form-check">
                                        <input style="cursor: pointer;" id="60_days_d" class="form-check-input"
                                            type="radio" value="60" name="is_merchant_days"
                                            wire:model="is_merchant_fee_days" wire:change="storeFinancingFees">
                                        <label for="60_days_d"
                                            style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                            class="form-check-label">
                                            60 Days
                                        </label>
                                    </div>
                                </li>
                                <li class="mx-md-3">
                                    <div class="form-check">
                                        <input style="cursor: pointer;" id="90_days_d" class="form-check-input"
                                            type="radio" value="90" name="is_merchant_days"
                                            wire:model="is_merchant_fee_days" wire:change="storeFinancingFees">
                                        <label for="90_days_d"
                                            style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                            class="form-check-label">
                                            90 Days
                                        </label>
                                    </div>
                                </li>
                                <li class="mx-md-3" @if ($is_none_allowed == 0 || is_null($is_none_allowed)) style="display:none;" @endif>
                                    <div class="form-check">
                                        <input style="cursor: pointer;" class="form-check-input" type="radio"
                                            value="0" name="is_merchant_days" wire:model="is_merchant_fee_days"
                                            wire:change="storeFinancingFees">
                                        <label style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                            class="form-check-label">
                                            None
                                        </label>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>


    <div class="w-100 co-main-wrapper">
    <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
        Manual Sync?
    </div>
    <div class="w-100 co-main-content-wrapper">
        <div class="col-12 d-flex justify-content-center flex-col align-items-center">
            <div class="col-12 d-flex gap-md-3 justify-content-md-between justify-content-center align-items-center flex-md-row flex-col">
                <div class="w-100">
                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                        Do you want Manual Sync?
                    </label>
                    <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                        <li class="mx-md-3">
                            <div class="form-check form-check-inline">
                                <input style="cursor: pointer;" id="manual_sync_1"
                                    class="form-check-input" type="radio" value="1"
                                    {{ $manual_sync == '1' ? 'checked' : '' }}
                                    name="manual_sync"
                                    wire:model="manual_sync" wire:change="manual_sync_ftn">
                                <label for="manual_sync_1"
                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                    Manual Sync
                                </label>
                            </div>
                        </li>
                        <li class="mx-md-3">
                            <div class="form-check form-check-inline">
                                <input style="cursor: pointer;" id="manual_sync_0"
                                    class="form-check-input" type="radio" value="0"
                                    {{ $manual_sync == '0' ? 'checked' : '' }}
                                    name="manual_sync"
                                    wire:model="manual_sync" wire:change="manual_sync_ftn">
                                <label for="manual_sync_0"
                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                   Automatic
                                </label>
                            </div>
                        </li>
                    </ul>
                </div>
                <div class="w-100">
                    <label style="font-size: 14px; font-weight: 600; color:#344054">
                        Email Configuration
                    </label>
                    <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                        <li class="mx-md-3">
                            <div class="form-check form-check-inline">
                                <input style="cursor: pointer;" id="email_config_quickbook"
                                    class="form-check-input" type="radio" value="quickbook"
                                    {{ $email_config == 'quickbook' ? 'checked' : '' }}
                                    name="email_config"
                                    wire:model="email_config" wire:change="email_config_ftn">
                                <label for="email_config_quickbook"
                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                    Quickbook
                                </label>
                            </div>
                        </li>
                        <li class="mx-md-3">
                            <div class="form-check form-check-inline">
                                <input style="cursor: pointer;" id="email_config_harvv"
                                    class="form-check-input" type="radio" value="harvv"
                                    {{ $email_config == 'harvv' ? 'checked' : '' }}
                                    name="email_config"
                                    wire:model="email_config" wire:change="email_config_ftn">
                                <label for="email_config_harvv"
                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                    Harvv
                                </label>
                            </div>
                        </li>
                        <li class="mx-md-3">
                            <div class="form-check form-check-inline">
                                <input style="cursor: pointer;" id="email_config_both"
                                    class="form-check-input" type="radio" value="both"
                                    {{ $email_config == 'both' ? 'checked' : '' }}
                                    name="email_config"
                                    wire:model="email_config" wire:change="email_config_ftn">
                                <label for="email_config_both"
                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                    Both
                                </label>
                            </div>
                        </li>
                    </ul>
                </div>
                
            </div>
        </div>
    </div>
    
</div>


    
</div>
