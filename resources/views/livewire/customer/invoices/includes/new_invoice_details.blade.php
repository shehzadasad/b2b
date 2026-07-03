{{-- Bill Summary --}}

<div
    class="col-12 mt-2 p-3 d-flex justify-content-md-between justify-content-start flex-col flex-lg-row align-items-start">
    <div class="col-12 col-lg-4 d-flex justify-content-start align-items-start flex-col">
        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
            <div style="font-size: 18px;
                                            font-weight: 600;
                                            color:#19213D" class="w-100 text-start">
                Buyer Information :
            </div>
            @if(!$invoice->customer->is_dummy)
            <div style="font-size: 12px;
                                            font-weight: 600;
                                            color:#344054" class="w-100 mt-2 text-start">
                {{ $invoice->customer_company->company_name ?? '' }}<br>
                {{ $invoice->customer_company->addressSingle->short_address??'' }}
                , {{ $invoice->customer_company->addressSingle->city ?? '' }},
                {{ $invoice->customer_company->addressSingle->state ?? '' }}
                ,<br>{{ $invoice->customer_company->addressSingle->zip ?? '' }}
                , {{ $invoice->customer_company->addressSingle->country ?? '' }}
            </div>
            @else
                <div style="font-size: 12px;
                                            font-weight: 600;
                                            color:#344054" class="w-100 mt-2 text-start">
                    {{ $invoice->customer->email ?? '' }}<br>
                </div>
            @endif

            {{-- <div style="font-size: 12px;
                            font-weight: 600;
                            color:#344054" class="w-100 mt-2 text-start">
                jordanolivas@gmail.com
            </div>
            <div style="font-size: 12px;
                            font-weight: 600;
                            color:#344054" class="w-100 mt-2 text-start">
                2451 W. Grapevine Circle Suite 565 Grapevine, TX 76051
            </div> --}}
        </div>
    </div>

    <div class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
            <div style="font-size: 18px;
                            font-weight: 600;
                            color:#19213D" class="w-100 text-start">
                Date:
            </div>
            <div style="font-size: 12px;
                                        font-weight: 600;
                                        color:#344054" class="w-100 mt-2 text-start">
                Creation Date :
                {{ UsDateFormat($invoice->created_at) }}
            </div>
            <div style="font-size: 12px;
                                        font-weight: 600;
                                        color:#344054" class="w-100 mt-2 text-start">
                Due Date :
                @if($this->oatfi_invoice_loan)
                    {{-- {{UsDateFormat($this->oatfi_invoice_loan->dueDate)}}--}}
                    {{UsDateFormat($this->oatfi_invoice_loan->dueDate)}}

                @else

                    {{UsDateFormat($invoice->due_date)}}
                    {{-- {{UsDateFormat($invoice->due_date)}}--}}
                @endif

            </div>
        </div>
        @if(!@$this->oatfi_invoice_loan)
            <div class="w-100 d-flex justify-content-start align-items-start flex-col mt-2">
                <div style="font-size: 14px;
                                font-weight: 600;
                                color:#19213D" class="w-100 text-start">
                    Direct Payment fee:
                    <div class="rounded-full btn mx-1 fs-12 selected-duration">
                        {{ $invoice->direct_payment_fee_by }}
                    </div>

                </div>
            </div>
        @endif
    </div>
    @if($this->oatfi_invoice_loan)
        <div class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
            <div style="font-size: 18px;
                                                        font-weight: 600;
                                                        color:#19213D" class="w-100 text-start">
                Terms Selected:
            </div>
            <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                <div style="font-size: 12px;
                                                    font-style: normal;
                                                    font-weight: 600;
                                                    color:#182230" class="w-100 text-start">
                    Terms Of payment:
                </div>
                <div class="w-100 d-flex justify-content-start align-items-center flex-row">

                    @if (@$duration_json->is_check_30_days)
                        <div
                            class="rounded-full mx-1 fs-12 {{$duration_json->is_check_30_days == 30 ? 'selected-duration' : ''}}">
                            30
                        </div>

                    @endif

                    @if (@$duration_json->is_check_60_days)

                        <div class="rounded-full mx-1 fs-12 {{$duration_json->is_check_60_days ? 'selected-duration' : ''}}">
                            60
                        </div>

                    @endif

                    @if (@$duration_json->is_check_90_days)
                        <div class="rounded-full mx-1 fs-12 {{$duration_json->is_check_90_days ? 'selected-duration' : ''}}">
                            90
                        </div>

                    @endif

                </div>
            </div>

            <div class="w-100 mt-2 d-flex justify-content-start align-items-center">
                <button data-bs-toggle="modal" data-bs-target="#staticBackdrop" style="padding:8px 12px; border-radius: 8px;
                                                                border: 1px solid #D0D5DD;
                                                                background: #FFF;
                                                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                                                color:#344054;
                                                                font-size: 14px;
                                                                font-weight: 600;"
                    class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row" type="submit">
                    <div class="w-100 text-center">
                        View More Details
                    </div>
                </button>


        </div>
    </div>
    @endif

</div>

{{-- Invoice Status --}}

<div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col flex-md-row">
    <div style="
                                    border: 1px solid #ABEFC6;
                                    background: #ECFDF3;
                                    padding: 2px 8px 2px 6px;"
        class="d-flex rounded-pill justify-content-center justify-content-md-start align-items-center flex-row">
        <div style="color: #344054;
                                        font-size: 12px;
                                        font-weight: 500;">
            Invoice Status:
        </div>
        <div style="
                                        border: 1px solid #ABEFC6;
                                        background: #ECFDF3;
                                        color:#067647;
                                        font-size: 12px;
                                        font-weight: 500;
                                        padding: 2px 8px 2px 6px;" class="ms-2 rounded-pill">
            {{statusText($invoice->customer_status)}}
        </div>
    </div>
    <div style="
                                    border: 1px solid #B9E6FE;
                                    background: #F0F9FF;
                                    padding: 2px 8px 2px 6px;"
        class="d-flex mt-2 mt-md-0 rounded-pill justify-content-center justify-content-md-start align-items-center flex-row">
        <div style="color: #344054;
                                        font-size: 12px;
                                        font-weight: 500;">
            Funding Status:
        </div>
        <div style="
                                        border: 1px solid #B9E6FE;
                                        background: #F0F9FF;
                                        color:#026AA2;
                                        font-size: 12px;
                                        font-weight: 500;
                                        padding: 2px 8px 2px 6px;" class="ms-2 rounded-pill">
            @if(!$is_paid)
                @if(@$this->oatfi_invoice_loan)
                    {{statusText($this->oatfi_invoice_loan->customer_status)}}
                @elseif(@$this->oatfi_invoice_terms->customer_status)
                    {{statusText($this->oatfi_invoice_terms->customer_status)}}
                @else

                    -
                @endif
            @else
                @if($is_paid)
                    {{$this->invoice->customerRepayment->status ?? statusText($this->oatfi_invoice_loan->customer_status)}}
                @endif
            @endif


        </div>
    </div>
</div>

{{-- Apply for Net Terms --}}

@if(!$this->oatfi_invoice_terms || @$this->oatfi_invoice_terms->customer_status == "NA")
    @if(($invoice->customer_status == \App\Models\Invoice::CUSTOMER_STATUS['open_viewed']) || ($invoice->customer_status == \App\Models\Invoice::CUSTOMER_STATUS['paid']) &&
    $invoice->merchant_status != \App\Models\Invoice::MERCHANT_STATUS['rejected'])
        <div style="border-radius: 12px;
                                                        padding: 24px;
                                                        border: 1px solid #EAECF0;
                                                        background: #FFF;" class="w-100 mt-4">
            <div class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
                @include('livewire.customer.invoices.invoice-actions.apply-for-net-terms-or-pay-now')
            </div>
        </div>
    @endif
@endif


{{-- Accept Invoice Section --}}
@if($invoice->customer_status == \App\Models\Invoice::CUSTOMER_STATUS['open_not_viewed'])
    @include('livewire.customer.invoices.invoice-actions.accept-reject')
@endif

{{-- Select Method Section--}}


{{-- Pay by card or bank--}}

@if($paywithrainforst)
    <div style="border-radius: 12px; padding: 24px; border: 1px solid #EAECF0; background: #FFF;" class="w-100 mt-4">
        <div class="w-100 d-flex justify-content-center align-items-center flex-col">
            <div class="w-100 pcb-heading text-center text-md-start">
                Pay by Card or Bank
            </div>
            <div class="w-100 d-flex justify-content-center mt-4 align-items-center flex-col">
                <div class="w-100 text-center pcb-option text-md-start">
                    OPTION
                </div>
                <div
                    class="col-12 mt-3 gap-3 d-flex justify-content-md-start justify-content-center align-items-md-start align-items-center flex-md-row flex-col">
                    <div class="d-flex gap-3 justify-content-center justify-content-md-start align-items-center flex-wrap">
                        <div wire:click="setPaymentMethod('card')" style="cursor: pointer"
                            class="{{$selected_payment_method === 'card' ? 'pcb-pay-by-selected' : 'pcb-pay-by'}} d-flex justify-content-center justify-content-md-start align-items-center flex-col col-md-auto col-12">
                            <div class="w-100 d-flex justify-content-center justify-content-md-start align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path
                                        d="M22 10H2M11 14H6M2 8.2L2 15.8C2 16.9201 2 17.4802 2.21799 17.908C2.40973 18.2843 2.71569 18.5903 3.09202 18.782C3.51984 19 4.07989 19 5.2 19L18.8 19C19.9201 19 20.4802 19 20.908 18.782C21.2843 18.5903 21.5903 18.2843 21.782 17.908C22 17.4802 22 16.9201 22 15.8V8.2C22 7.0799 22 6.51984 21.782 6.09202C21.5903 5.7157 21.2843 5.40974 20.908 5.21799C20.4802 5 19.9201 5 18.8 5L5.2 5C4.0799 5 3.51984 5 3.09202 5.21799C2.7157 5.40973 2.40973 5.71569 2.21799 6.09202C2 6.51984 2 7.07989 2 8.2Z"
                                        stroke="{{$selected_payment_method === 'card' ? '#FF007A' : '#475467'}}"
                                        stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>
                            <div class="w-100 text-center text-md-start mt-2">
                                Card
                            </div>
                        </div>
                        <div style="cursor: pointer" wire:click="setPaymentMethod('bank')"
                            class="{{$selected_payment_method === 'bank' ? 'pcb-pay-by-selected' : 'pcb-pay-by'}} d-flex justify-content-center justify-content-md-start align-items-center flex-col col-md-auto col-12">
                            <div class="w-100 d-flex justify-content-center justify-content-md-start align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path
                                        d="M5 9.00002V17M9.5 9.00002V17M14.5 9.00002V17M19 9.00002V17M3 18.6L3 19.4C3 19.9601 3 20.2401 3.10899 20.454C3.20487 20.6422 3.35785 20.7952 3.54601 20.891C3.75992 21 4.03995 21 4.6 21H19.4C19.9601 21 20.2401 21 20.454 20.891C20.6422 20.7952 20.7951 20.6422 20.891 20.454C21 20.2401 21 19.9601 21 19.4V18.6C21 18.04 21 17.7599 20.891 17.546C20.7951 17.3579 20.6422 17.2049 20.454 17.109C20.2401 17 19.9601 17 19.4 17H4.6C4.03995 17 3.75992 17 3.54601 17.109C3.35785 17.2049 3.20487 17.3579 3.10899 17.546C3 17.7599 3 18.04 3 18.6ZM11.6529 3.07715L4.25291 4.7216C3.80585 4.82094 3.58232 4.87062 3.41546 4.99082C3.26829 5.09685 3.15273 5.24092 3.08115 5.40759C3 5.59654 3 5.82553 3 6.28349L3 7.40002C3 7.96007 3 8.2401 3.10899 8.45401C3.20487 8.64217 3.35785 8.79515 3.54601 8.89103C3.75992 9.00002 4.03995 9.00002 4.6 9.00002H19.4C19.9601 9.00002 20.2401 9.00002 20.454 8.89103C20.6422 8.79515 20.7951 8.64217 20.891 8.45401C21 8.2401 21 7.96007 21 7.40002V6.2835C21 5.82553 21 5.59655 20.9188 5.40759C20.8473 5.24092 20.7317 5.09685 20.5845 4.99082C20.4177 4.87062 20.1942 4.82094 19.7471 4.7216L12.3471 3.07715C12.2176 3.04837 12.1528 3.03398 12.0874 3.02824C12.0292 3.02314 11.9708 3.02314 11.9126 3.02824C11.8472 3.03398 11.7824 3.04837 11.6529 3.07715Z"
                                        stroke="{{$selected_payment_method === 'bank' ? '#FF007A' : '#475467'}}"
                                        stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>
                            <div class="w-100 text-center text-md-start mt-2">
                                Bank
                            </div>
                        </div>
                    </div>

                    @if($session_id && $payin_conf_id)
                        <div
                            class="w-100 custom-margin-left-payment d-flex justify-content-start align-items-start flex-col flex-md-row">
                            <div style="border-radius: 12px; border: 1px solid #EAECF0; background: #FFF;" class="w-100">
                                <div class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
                                    <div>
                                        @if($selected_payment_method === 'bank')
                                            <livewire:customer.invoices.repay.rainforest_bank :session_id="$session_id"
                                                :payin_conf_id="$payin_conf_id" />
                                        @else
                                            <livewire:customer.invoices.repay.rainforest_card :session_id="$session_id"
                                                :payin_conf_id="$payin_conf_id" />
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endif
@if($apply_for_financing)
    <div style="border-radius: 12px;
                                   padding: 24px;
                                   border: 1px solid #EAECF0;
                                   background: #FFF;" class="w-100 mt-4">
        <div class="w-100 d-flex justify-content-center align-items-center flex-col">
            <div class="w-100 pcb-heading text-center text-md-start">
                Apply for Net Terms
            </div>
            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                <div style="color:#868C98;
                                                                    font-size: 12px;
                                                                    font-weight: 500;
                                                                    letter-spacing: 0.48px;" class="w-100">
                    SELECT DURATION
                </div>
                <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                    <ul
                        class="list-unstyled m-0 p-0 w-100 list-inline d-flex justify-content-start align-items-center flex-md-row flex-col">
                        @if(@$duration_json->is_check_30_days)
                            <li class="w-100">
                                <div class="form-check">
                                    <input style="cursor: pointer;" id="30_days_d_D" class="form-check-input" type="radio"
                                        value="30" name="is_merchant_days_D" wire:model="duration" wire:click="calculateFee">
                                    <label for="30_days_d_D" style="cursor: pointer; color: #344054;
                                                                                                            font-size: 14px;
                                                                                                            font-weight: 500;"
                                        class="form-check-label">30
                                        Days</label>
                                </div>
                            </li>
                        @endif

                        @if(@$duration_json->is_check_60_days)
                            <li class="ms-md-3 w-100">
                                <div class="form-check">
                                    <input style="cursor: pointer;" id="60_days_d_D" class="form-check-input" type="radio"
                                        value="60" name="is_merchant_days_D" wire:model="duration" wire:click="calculateFee">
                                    <label for="60_days_d_D" style="cursor: pointer; color: #344054;
                                                                                                    font-size: 14px;
                                                                                                    font-weight: 500;"
                                        class="form-check-label">60
                                        Days</label>
                                </div>
                            </li>
                        @endif

                        @if(@$duration_json->is_check_90_days)
                            <li class="ms-md-3 w-100">
                                <div class="form-check">
                                    <input style="cursor: pointer;" id="90_days_d_D" class="form-check-input" type="radio"
                                        value="90" name="is_merchant_days_D" wire:model="duration" wire:click="calculateFee">
                                    <label for="90_days_d_D" style="cursor: pointer; color: #344054;
                                                                                                    font-size: 14px;
                                                                                                    font-weight: 500;"
                                        class="form-check-label">90
                                        Days</label>
                                </div>
                            </li>
                        @endif

                    </ul>
                    <button wire:click="applyForFinancing" type="submit"
                        class="invoice-accept-button ms-md-2 col-12 d-flex justify-content-center align-items-center flex-row col-md-auto mt-2 mt-md-0">
                        <img style="height: 20px" src="{{url('/assets/images/logo_qp_invoice.png')}}" alt="Image">
                        <div style="font-size: 14px;
                                   font-style: normal;
                                   font-weight: 600;
                                   line-height: 20px;" class="ms-1">
                            Apply Now
                        </div>
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- Repay Screen --}}

@if($this->oatfi_invoice_loan && !$is_paid)
    <div style="border-radius: 12px;
                                                   padding: 24px;
                                                   border: 1px solid #EAECF0;
                                                   background: #FFF;" class="w-100 mt-4">
        <div class="w-100 d-flex justify-content-center align-items-center flex-col">
            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                <div style="color:#868C98;
                                                                   font-size: 12px;
                                                                   font-weight: 500;
                                                                   letter-spacing: 0.48px;" class="w-100">
                    Please select one of the two options in order to repay pending amount:
                </div>
                <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                    <ul
                        class="list-unstyled m-0 p-0 w-100 list-inline d-flex justify-content-start align-items-center flex-md-row flex-col">
                        <li class="col-12 col-md-auto">
                            <div class="form-check">
                                <input style="cursor: pointer;" id="Auto_Debit_by_QP" class="form-check-input" type="radio"
                                    name="check_123" disabled>
                                <label for="Auto_Debit_by_QP" style="cursor: pointer; color: #344054;
                                                                                       font-size: 14px;
                                                                                       font-weight: 500;"
                                    class="form-check-label">Auto-Debit by Harvv</label>
                            </div>
                        </li>
                        <li class="col-12 col-md-auto ms-md-4">
                            <div class="form-check">
                                <input style="cursor: pointer;" id="Manual_ACH" class="form-check-input" type="radio"
                                    checked name="check_123">
                                <label for="Manual_ACH" style="cursor: pointer; color: #344054;
                                                                               font-size: 14px;
                                                                               font-weight: 500;"
                                    class="form-check-label">Manual
                                    ACH</label>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            {{-- Manual ACH Check --}}

            <div class="w-100 d-flex justify-content-md-between align-items-md-end align-items-center flex-md-row flex-col">
                <div class="d-flex justify-start align-items-center flex-md-row flex-col">
                    <div>
                        <label style="color: #344054;
                                                                        font-size: 14px;
                                                                        font-weight: 500;" for="basic-url"
                            class="form-label">Transfer
                            ID:</label>
                        <input type="text" class="form-control" id="basic-url" wire:model="repay_trans_id"
                            aria-describedby="basic-addon3" placeholder="">
                    </div>
                    <div class="ms-md-2 mt-2 mt-md-0">
                        <label style="color: #344054;
                                                                          font-size: 14px;
                                                                          font-weight: 500;" for="basic-amount"
                            class="form-label">Input Amount:</label>
                        <div class="input-group">
                            <span class="input-group-text" id="basic-addon1">$</span>
                            <input id="basic-amount" wire:model="repay_amount" disabled
                                value="{{round((float) $payment_details['total_balance'], 2)}}" type="text"
                                class="form-control br-left-0" aria-label="Username" aria-describedby="basic-addon1"
                                placeholder="1000.00">
                        </div>
                    </div>
                </div>
                <div
                    class="d-flex justify-content-md-end justify-content-center align-items-md-end align-items-center flex-row">
                    <button
                        style="border-radius: 8px;
                                                                           border: 1px solid #FF007A;
                                                                           background: #FF007A;
                                                                           color:#fff;
                                                                           padding: 10px 14px;
                                                                           font-weight:600;
                                                                           font-size:14px;
                                                                           box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                        wire:click="repayNow" type="button" class="col-md-auto mt-2 mt-md-0">
                        Repay
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif


{{-- Detail Loan Offer --}}
@if(!$this->oatfi_invoice_loan)
    @if(@$this->oatfi_invoice_terms->customer_status && @$this->oatfi_invoice_terms->customer_status != "NA")

        <div style="border-radius: 12px;
                                                                       padding: 24px;
                                                                       border: 1px solid #EAECF0;
                                                                       background: #FFF;" class="w-100 mt-4">
            <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                <div style="color: #19213D;
                                                                                   font-size: 18px;
                                                                                   font-weight: 600;" class="w-100 text-start">
                    Detail Loan Offer
                </div>
                <div class="w-100 mt-3 d-flex justify-content-start align-items-center flex-col">
                    <div style="color:#868C98;
                                                                                       font-size: 12px;
                                                                                       font-weight: 500;
                                                                                       letter-spacing: 0.48px;" class="w-100">
                        SELECT DURATION
                    </div>
                    <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                        <ul
                            class="list-unstyled m-0 p-0 w-100 list-inline d-flex justify-content-start align-items-center flex-md-row flex-col">
                            <li class="col-12 col-md-auto">
                                <div class="form-check">
                                    <input style="cursor: pointer;" id="30_days_F" class="form-check-input" type="radio"
                                        disabled checked name="is_merchant_days_F" {{-- wire:model="is_merchant_fee_days" --}}>
                                    <label for="30_days_F" style="cursor: pointer; color: #344054;
                                                                                                           font-size: 14px;
                                                                                                           font-weight: 500;"
                                        class="form-check-label">{{$duration}} Days</label>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>
                <div class="w-100 d-flex mt-2 justify-content-md-between align-items-center flex-col flex-md-row">
                    <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                        <div style="color:#868C98;
                                                                                      font-size: 12px;
                                                                                      font-weight: 500;
                                                                                      letter-spacing: 0.48px;
                                                                                      text-transform: uppercase;"
                            class="w-100 text-start">
                            New Due Date Will Be:
                        </div>
                        <div style="color: #0A0D14;
                                                                                       font-size: 14px;
                                                                                       font-weight: 500;
                                                                                       letter-spacing: -0.084px;"
                            class="w-100 text-start mt-1">
                            {{UsDateFormat(@$this->oatfi_invoice_terms->dueDate)}}
                        </div>
                    </div>
                    <div class="w-100 mt-2 mt-md-0 d-flex justify-content-start align-items-center flex-col">
                        <div style="color:#868C98;
                                                                                      font-size: 12px;
                                                                                      font-weight: 500;
                                                                                      letter-spacing: 0.48px;
                                                                                      text-transform: uppercase;"
                            class="w-100 text-start">
                            FEE AMOUNT:
                        </div>
                        <div style="color: #0A0D14;
                                                                                       font-size: 14px;
                                                                                       font-weight: 500;
                                                                                       letter-spacing: -0.084px;"
                            class="w-100 text-start mt-1">

                            {{formatCurrency($this->oatfi_invoice_terms->feeAmount + $this->harvv_additional_fee_customer - $this->merchant_oatfi_fee)}}
                        </div>
                    </div>
                    <div class="w-100 mt-2 mt-md-0 d-flex justify-content-start align-items-center flex-col">
                        <div style="color:#868C98;
                                                                                      font-size: 12px;
                                                                                      font-weight: 500;
                                                                                      letter-spacing: 0.48px;
                                                                                      text-transform: uppercase;"
                            class="w-100 text-start">
                            REPAYMENT AMOUNT:
                        </div>
                        <div style="color: #0A0D14;
                                                                                       font-size: 14px;
                                                                                       font-weight: 500;
                                                                                       letter-spacing: -0.084px;"
                            class="w-100 text-start mt-1">
                            {{formatCurrency(@$this->oatfi_invoice_terms->totalAmount - $this->merchant_oatfi_fee)}}
                        </div>
                    </div>
                </div>
                <div style="border-radius: 12px; border: 1px solid #D0D5DD; background: #F9FAFB; box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                    class="w-100 mt-4 d-flex justify-content-start align-items-center flex-col p-3">
                    <div class="w-100 d-flex justify-content-start align-items-center">
                        <div style="
                                                                                       border-radius: 8px;
                                                                                       border: 1px solid #EAECF0;
                                                                                       box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05)"
                            class="p-2">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_2791_26186)">
                                    <path
                                        d="M9.99935 13.3327V9.99935M9.99935 6.66602H10.0077M18.3327 9.99935C18.3327 14.6017 14.6017 18.3327 9.99935 18.3327C5.39698 18.3327 1.66602 14.6017 1.66602 9.99935C1.66602 5.39698 5.39698 1.66602 9.99935 1.66602C14.6017 1.66602 18.3327 5.39698 18.3327 9.99935Z"
                                        stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </g>
                                <defs>
                                    <clipPath id="clip0_2791_26186">
                                        <rect width="20" height="20" fill="white" />
                                    </clipPath>
                                </defs>
                            </svg>
                        </div>
                    </div>
                    <div style="color:#19213D;
                                                                                          font-size: 18px;
                                                                                          font-weight: 600;"
                        class="w-100 mt-3 text-start">
                        Invoice Terms And Conditions:
                    </div>
                    <div class="w-100 mt-3 d-flex justify-content-start align-items-center flex-col">
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            1. On the due date, you will need to manually send the repayment amount. The amount must be
                            sent
                            before or on the due date to avoid any late fees. Please note that the actual amount you
                            need to
                            send may vary depending on the payment method you choose, to cover the transfer fees. Please
                            send
                            the repayment amount to the following bank account: <br>
                            Bank Account Number: <b>9810012871500903</b> <br>
                            Routing Number: <b> 084106768</b>.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            2. To give you some flexibility, we've included a 3-day grace period after the due date to
                            avoid any
                            late fees. However, if your payment isn't received by the 4th day, a late fee will be
                            applied. This
                            starts with a 2% charge on the outstanding amount. To avoid further charges, it's best to
                            settle the
                            payment as soon as possible. If the payment remains unpaid after the initial late fee, an
                            additional
                            1% fee will be added each week until the full balance is settled.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            3. If a line item is a deposit, it is considered "Shipped," and the Buyer is responsible for
                            repayment. If the Seller materially breaches their contract or PO delivery date by at least
                            30 days,
                            the Seller must pay QisstPay/Harvv, and we will reimburse the Buyer.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            4. For unshipped items (excluding deposit line items), late payment fees are the Buyer's
                            responsibility. However, the Seller is liable for the initial repayment amount until the
                            item is
                            shipped. If the contract is materially breached or more than 30 days late, the Seller must
                            repay
                            Harvv/QisstPay, which may be done via autodraft or deduction from payouts.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            5. A rollover of terms can only be approved at the sole discretion of QisstPay/Harvv and
                            must be
                            requested on or before the due date.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            6. All the payments will be handled through Harvv and you are agreeing to the general <a
                                class="text-decoration-underline terms-add" href="https://harvv.com/terms-and-conditions"
                                target="_blank">Terms &
                                Conditions</a> by Harvv.
                        </p>
                        <div class="w-100 mt-3 text-start">
                            <div class="form-check">
                                <input id="terms" checked style="cursor: pointer" class="form-check-input" type="checkbox"
                                    value="">
                                <label for="terms" style="color:#344054; font-size: 14px; font-weight: 500;cursor: pointer;"
                                    class="form-check-label">Accepting these terms will
                                    automatically
                                    update the invoice details shown above including the due-date
                                    and the
                                    total amount to be paid.</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div
                    class="w-100 d-flex justify-content-md-end justify-content-center align-items-center flex-md-row flex-col mt-4">
                    <button wire:click="rejectTermsAndConditionFn" style="padding:10px 14px; border-radius: 8px;
                                                                                       border: 1px solid #D0D5DD;
                                                                                       background: #FFF;
                                                                                       box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                                                                       color:#344054;
                                                                                       font-size: 14px;
                                                                                       font-weight: 600;"
                        class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row" type="submit">

                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M15 5L5 15M5 5L15 15" stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                        <div class="ms-1">
                            Reject
                        </div>
                    </button>
                    <button style="padding:10px 14px; border-radius: 8px;
                                                                                   border: 1px solid #FF007A;
                                                                                   background: #FF007A;
                                                                                   box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                                                                   color:#fff;
                                                                                   font-size: 14px;
                                                                                   font-weight: 600;"
                        wire:click="acceptTermsAndConditionFn"
                        class="ms-md-3 mt-2 mt-md-0 col-12 col-md-auto d-flex justify-content-center align-items-center flex-row"
                        type="submit">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M16.6663 5L7.49967 14.1667L3.33301 10" stroke="white" stroke-width="1.66667"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div class="ms-1">
                            Accept
                        </div>
                    </button>
                </div>
            </div>
        </div>
    @endif

@endif


{{-- Invoice Table --}}

<div style="border-radius:12px;
                              border: 0.6px solid #EBEFF6;
                              background:  #FFF;
                              box-shadow: 0px 2px 8px 0px rgba(25, 33, 61, 0.04), 0px 1px 3px 0px rgba(25, 33, 61, 0.05);"
    class="w-100 p-3 mt-4 table-responsive">
    <table class="table rounded table-borderless mb-0 pb-0">
        <thead>
            <tr class="border-bottom">
                <th>
                    <span style="border-radius: 2px;
                           @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                                       background: {{ $invoice_template_json->accent_color }};
                               color:#fff;
                           @else
                                          background: #FEE4E2;
                               color:#19213D;
                           @endif" class="p-2">
                        Item
                    </span>
                </th>
                <th>
                    <span style="border-radius: 2px;
                       @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                               background: {{ $invoice_template_json->accent_color }};
                           color:#fff;
                       @else
                                  background: #FEE4E2;
                           color:#19213D;
                       @endif" class="p-2">
                        Quantity
                    </span>
                </th>
                <th>
                    <span style="border-radius: 2px;
            @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                   background: {{ $invoice_template_json->accent_color }};
                           color:#fff;
               @else
                  background: #FEE4E2;
                       color:#19213D;
               @endif" class="p-2">
                        Taxable
                    </span>
                </th>
                <th>
                    <span style="border-radius: 2px;
                        @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                                   background: {{ $invoice_template_json->accent_color }};
                               color:#fff;
                           @else
                                      background: #FEE4E2;
                               color:#19213D;
                           @endif" class="p-2">
                        Price
                    </span>
                </th>
                <th>
                    <span style="border-radius: 2px;
                       @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                               background: {{ $invoice_template_json->accent_color }};
                           color:#fff;
                       @else
                                  background: #FEE4E2;
                           color:#19213D;
                       @endif" class="p-2">
                        Total
                    </span>
                </th>
            </tr>
        </thead>
        <tbody>
            @php $sub_total = 0; @endphp
            @foreach($invoice->items as $item)
                        <tr class="border-bottom">

                            <td style="color:#19213D;
                                                                                                       font-size: 14px;
                                                                                                       font-weight: 600;
                                                                                                       width: 400pt" class="py-4">
                                {{$item->name}}
                            </td>
                            <td style="color:#5D6481;
                                                                                                       font-size: 14px;
                                                                                                       font-weight: 400;"
                                class="py-4">
                                {{$item->qty}}
                            </td>
                            <td style="color:#5D6481;
                                                                                               font-size: 14px;
                                                                                               font-weight: 400;" class="py-4">
                                {{ $item->is_taxable ? 'Yes' : 'No'}}
                            </td>
                            <td style="color:#5D6481;
                                                                                                       font-size: 14px;
                                                                                                       font-weight: 400;"
                                class="py-4">
                                {{formatCurrency($item->price)}}
                            </td>
                            <td style="color:#19213D;
                                                                                                       font-size: 14px;
                                                                                                       font-weight: 600;"
                                class="py-4">
                                {{formatCurrency($item->price * $item->qty)}}
                            </td>
                        </tr>
                        @php
                            $sub_total = $sub_total + ($item->price * $item->qty);
                        @endphp

            @endforeach

        </tbody>
    </table>
</div>

@php
    $actual_total = $sub_total;
@endphp
<div
    class="col-12 pt-3 pb-1 mt-2 d-flex justify-content-center justify-content-md-between align-items-start flex-md-row flex-col">
    <div style="border-radius: 12px;
                                   border: 1px solid #D0D5DD;
                                   background: #FFF;" class="col-12 py-3 px-4 col-md-6">
        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
            <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                <div style="font-size: 18px;
                                               font-weight: 600;
                                               color:#19213D" class="w-100 text-start">
                    Invoice Description:
                </div>
                <div style="font-size: 14px;
                                               font-weight: 500;
                                               color:#182230" class="w-100 mt-2 text-start">
                    {{ $invoice->description ?? 'No description available!' }}
                </div>
            </div>
        </div>
    </div>
    <div style="border-radius: 12px;
                                    @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json, 'is_white_label'))
                                           background: {{ $invoice_template_json->accent_color }};
                                           filter: drop-shadow(0px 0px 4px {{ $invoice_template_json->accent_color }});
                                       @else
                                          background: #FF007A;
                                          filter: drop-shadow(0px 0px 4px #FF007A);
                                       @endif" class="col-12 py-3 mt-4 mt-md-0 px-4 col-md-5">
        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
            <div style="font-size: 14px;
                                           font-weight: 600;
                                           color:#fff">
                Subtotal
            </div>
            <div style="font-size: 14px;
                                           font-weight: 400;
                                           color:#fff">
                {{ formatCurrency($sub_total) }}
            </div>
        </div>

        @foreach ($invoice->invoice_fee_config as $inv_conf)
            @if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount'])
                @php
                    $actual_total = $actual_total - $inv_conf->amount;
                @endphp
                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                    class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                    <div style="font-size: 14px;
                                           font-weight: 600;
                                           color:#fff">
                        @if($inv_conf->applied_as == '$')
                            Discount ( {{ $inv_conf->applied_as }}{{ $inv_conf->value }} )
                        @else

                            Discount ( {{ $inv_conf->value }}{{ $inv_conf->applied_as }} )
                        @endif

                    </div>
                    <div style="font-size: 14px;
                                           font-weight: 400;
                                           color:#fff">

                        {{ formatCurrency($inv_conf->amount) }}
                    </div>
                </div>
            @elseif($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['rainforest_fee_customer'])
                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                    class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                    <div style="font-size: 14px;
                                           font-weight: 600;
                                           color:#fff">
                        Payment Processing Fee
                    </div>
                    <div style="font-size: 14px;
                                           font-weight: 400;
                                           color:#fff">
                        {{ formatCurrency($inv_conf->amount) }}
                    </div>
                </div>
            @endif

        @endforeach
        @php

            foreach ($invoice->invoice_fee_config as $inv_conf) {
                if (
                    $inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['tax'] ||
                    $inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax']
                ) {
        @endphp
        <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
            <div style="font-size: 14px;
                               font-weight: 600;
                               color:#fff">
                @if($inv_conf->applied_as == '$')
                    TAX ( {{ $inv_conf->applied_as }}{{ $inv_conf->value }} )
                @else

                    TAX ( {{ $inv_conf->value }}{{ $inv_conf->applied_as }} )
                @endif

            </div>
            <div style="font-size: 14px;
                               font-weight: 400;
                               color:#fff">

                {{ formatCurrency($inv_conf->amount) }}
            </div>
        </div>
        @php
                }
            }
        @endphp

        @if($this->oatfi_invoice_terms && $this->oatfi_invoice_loan)
            @foreach ($invoice->invoice_fee_config as $inv_conf)
                @if($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['customer_loan_fee'])
                    @php
                        $loan_fee = $inv_conf->amount;

                        $loan_fee += $this->harvv_additional_fee_customer;

                        $actual_total = $actual_total + $loan_fee;
                    @endphp
                    <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                        class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                        <div style="font-size: 14px;
                                                                                                                       font-weight: 600;
                                                                                                                       color:#fff">
                            Loan Fee
                        </div>
                        <div style="font-size: 14px;
                                                                                                                       font-weight: 400;
                                                                                                                       color:#fff">
                            {{formatCurrency($loan_fee)}}
                        </div>
                    </div>
                @endif

            @endforeach
        @endif



        @if($payment_details['total_latefee'] != 0 && $payment_details['total_latefee'] > 0)

                @php
                    $actual_total = $actual_total + $payment_details['total_latefee'];
                @endphp

                <div style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                    class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                    <div style="font-size: 14px;
                                                                                           font-weight: 600;
                                                                                           color:#fff">
                        Late Fee Amount
                    </div>
                    <div style="font-size: 14px;
                                                                                     font-weight: 400;
                                                                                          color:#fff">
                        {{formatCurrency($payment_details['total_latefee'])}}
                    </div>
                </div>
        @endif



        <div class="w-100 py-1 px-3 d-flex justify-content-between align-items-center flex-row">
            <div style="font-size: 14px;
                                   font-weight: 600;
                                   color:#fff">
                Invoice Total
            </div>
            <div style="font-size: 14px;
                                   font-weight: 400;
                                   color:#fff">
                {{ formatCurrency($payment_details['total']) }}

            </div>
        </div>
        @if($payment_details['total_paid'] > 0)
            <div class="w-100 py-1 px-3 d-flex justify-content-between align-items-center flex-row">
                <div style="font-size: 14px;
                                       font-weight: 600;
                                       color:#fff">
                    Total Paid
                </div>
                <div style="font-size: 14px;
                                       font-weight: 400;
                                       color:#fff">
                    {{ formatCurrency($payment_details['total_paid']) }}
                </div>
            </div>
{{--            <div class="w-100 py-1 px-3 d-flex justify-content-between align-items-center flex-row">--}}
{{--                <div style="font-size: 14px;--}}
{{--                                       font-weight: 600;--}}
{{--                                       color:#fff">--}}
{{--                    Total balance--}}
{{--                </div>--}}
{{--                <div style="font-size: 14px;--}}
{{--                                       font-weight: 400;--}}
{{--                                       color:#fff">--}}
{{--                    {{ formatCurrency($payment_details['total_balance']) }}--}}
{{--                </div>--}}
{{--            </div>--}}
        @endif
    </div>
</div>

{{-- Invoice Footer --}}

<div class="pt-3 pb-1 mt-2 col-12 d-flex justify-content-start align-items-start flex-md-row flex-col">
    <div class="col-12 col-md-4">
        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
            <div style="font-size: 18px;
                                       font-weight: 600;
                                       color:#19213D" class="w-100 text-start">
                @if(!$invoice->customer->is_dummy)
                {{$invoice->customer_company->company_name ?? ''}}
                @else
                {{$invoice->customer->email}}
                @endif

            </div>
            @if(!$invoice->customer->is_dummy && $invoice->customer->addressSingle)
            <div style="font-size: 12px;
                                       font-weight: 400;
                                       color:#5D6481" class="w-100 mt-2 text-start">
                {{$invoice->customer->addressSingle->short_address??''}}
                , {{$invoice->customer->addressSingle->city??''}}
                , {{$invoice->customer->addressSingle->state??''}}
                ,<br>{{$invoice->customer->addressSingle->zip??''}}
                , {{$invoice->customer->addressSingle->country??''}}

            </div>
            @endif
        </div>
    </div>
    <div class="col-12 col-md-4 mt-3 mt-md-0">
        <div class="w-100 d-flex justify-content-start align-items-start flex-col">
            <div style="font-size: 18px;
                                       font-weight: 600;
                                       color:#19213D" class="w-100 text-start">
                Harvv
            </div>
            <div style="font-size: 12px;
                                       font-weight: 400;
                                       color:#5D6481" class="w-100 mt-2 text-start">
                www.harvv.com
            </div>
            <div style="font-size: 12px;
                                       font-weight: 400;
                                       color:#5D6481" class="w-100 mt-2 text-start">
                b2b@harvv.com / +1 (844) 900-3096
            </div>
            <div style="font-size: 12px;
                                       font-weight: 400;
                                       color:#5D6481" class="w-100 mt-2 text-start">
                2451 W. Grapevine Circle Suite 565 Grapevine, TX 76051
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4 mt-3 mt-md-0">
        <div class="w-100 d-flex justify-content-end align-items-center flex-col">
            @if (
                    isset($invoice_template_json->logo_url) && !empty($invoice_template_json->logo_url) &&
                    !property_exists($invoice_template_json, 'is_white_label')
                )
                            <img src="{{ $invoice_template_json->logo_url }}" style="height: 40px" alt="" class="invoice-custom-logo">
            @else

                <div style="font-size: 18px;
                       font-weight: 600;
                       color:#19213D" class="d-flex justify-content-center align-items-center flex-row w-100 text-start">
                    <svg width="32" height="32" viewBox="0 0 132 260" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M0 27.8721V160L40.3029 131.49L132 67.7661L131.992 63.6904L91.6892 35.6821V46.9487L40.3029 82.6592V0L0 27.8721Z"
                            fill="url(#paint0_linear_61_3)" />
                        <path
                            d="M132 232.128V100L91.6971 128.51L0 192.234L0.00787167 196.31L40.3108 224.318V213.051L91.6971 177.341V260L132 232.128Z"
                            fill="url(#paint1_linear_61_3)" />
                        <defs>
                            <linearGradient id="paint0_linear_61_3" x1="87.4243" y1="289.769" x2="-27.4222" y2="68.9572"
                                gradientUnits="userSpaceOnUse">
                                <stop stop-color="#EC008C" />
                                <stop offset="1" stop-color="#FC6767" />
                            </linearGradient>
                            <linearGradient id="paint1_linear_61_3" x1="87.4243" y1="289.769" x2="-27.4222" y2="68.9572"
                                gradientUnits="userSpaceOnUse">
                                <stop stop-color="#EC008C" />
                                <stop offset="1" stop-color="#FC6767" />
                            </linearGradient>
                        </defs>
                    </svg>
                    <div style="font-size: 20px;
                             font-weight: 600; color:#000" class="">
                        Harvv
                    </div>
                </div>
            @endif

        </div>
    </div>
</div>

<div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
    aria-labelledby="staticBackdropLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header ps-4 pe-4 border-0">
                <h5 style="color:#19213D;
                            font-size: 18px;
                            font-weight: 600;" class="">Detail Loan Offer</h5>
                <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24" height="24"
                    viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                        stroke-linejoin="round" />
                </svg>
            </div>
            <div class="modal-body pt-0 pb-4 ps-4 pe-4">
                <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                    <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                        <div style="color:#868C98;
                                        font-size: 12px;
                                        font-weight: 500;
                                        letter-spacing: 0.48px;" class="w-100">
                            DURATION
                        </div>
                        <div class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                            <ul
                                class="list-unstyled m-0 p-0 w-100 list-inline d-flex justify-content-start align-items-center flex-md-row flex-col">
                                @if(@$duration_json->is_check_30_days)
                                    <li class="col-12 col-md-auto">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" {{ ($duration == 30) ? 'checked' : '' }}
                                                id="30_days_d" class="form-check-input" type="radio" value="30"
                                                name="is_merchant_days">
                                            <label for="30_days_d" style="cursor: pointer; color: #344054;
                                                                                font-size: 14px;
                                                                                font-weight: 500;"
                                                class="form-check-label">30
                                                Days</label>
                                        </div>
                                    </li>
                                @endif

                                @if(@$duration_json->is_check_60_days)
                                    <li class="col-12 col-md-auto ms-md-4">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" {{ ($duration == 60) ? 'checked' : '' }}
                                                id="60_days_d" class="form-check-input" type="radio" value="60"
                                                name="is_merchant_days">
                                            <label for="60_days_d" style="cursor: pointer; color: #344054;
                                                                        font-size: 14px;
                                                                        font-weight: 500;" class="form-check-label">60
                                                Days</label>
                                        </div>
                                    </li>
                                @endif

                                @if(@$duration_json->is_check_90_days)
                                    <li class="col-12 col-md-auto ms-md-4">
                                        <div class="form-check">
                                            <input style="cursor: pointer;" {{ ($duration == 90) ? 'checked' : '' }}
                                                id="90_days_d" class="form-check-input" type="radio" value="90"
                                                name="is_merchant_days">
                                            <label for="90_days_d" style="cursor: pointer; color: #344054;
                                                                        font-size: 14px;
                                                                        font-weight: 500;" class="form-check-label">90
                                                Days</label>
                                        </div>
                                    </li>
                                @endif

                            </ul>
                        </div>
                    </div>
                    <div class="w-100 d-flex mt-2 justify-content-md-between align-items-center flex-col flex-md-row">
                        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                            <div style="color:#868C98;
                                       font-size: 12px;
                                       font-weight: 500;
                                       letter-spacing: 0.48px;
                                       text-transform: uppercase;" class="w-100 text-start">
                                Previous Due-Date:
                            </div>
                            <div style="color: #0A0D14;
                                        font-size: 14px;
                                        font-weight: 500;
                                        letter-spacing: -0.084px;" class="w-100 text-start mt-1">
                                {{UsDateFormat($invoice->due_date)}}
                            </div>
                        </div>
                        <div class="w-100 mt-2 mt-md-0 d-flex justify-content-start align-items-center flex-col">
                            <div style="color:#868C98;
                                       font-size: 12px;
                                       font-weight: 500;
                                       letter-spacing: 0.48px;
                                       text-transform: uppercase;" class="w-100 text-start">
                                Previous Amount:
                            </div>
                            <div style="color: #0A0D14;
                                        font-size: 14px;
                                        font-weight: 500;
                                        letter-spacing: -0.084px;" class="w-100 text-start mt-1">
                                {{formatCurrency($invoice->total_amount)}}

                            </div>
                        </div>
                    </div>
                    <div style="border-radius: 12px; border: 1px solid #D0D5DD; background: #F9FAFB; box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                        class="w-100 mt-4 d-flex justify-content-start align-items-center flex-col p-3">
                        <div class="w-100 d-flex justify-content-start align-items-center">
                            <div style="
                                        border-radius: 8px;
                                        border: 1px solid #EAECF0;
                                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05)" class="p-2">
                                <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <g clip-path="url(#clip0_2791_26186)">
                                        <path
                                            d="M9.99935 13.3327V9.99935M9.99935 6.66602H10.0077M18.3327 9.99935C18.3327 14.6017 14.6017 18.3327 9.99935 18.3327C5.39698 18.3327 1.66602 14.6017 1.66602 9.99935C1.66602 5.39698 5.39698 1.66602 9.99935 1.66602C14.6017 1.66602 18.3327 5.39698 18.3327 9.99935Z"
                                            stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </g>
                                    <defs>
                                        <clipPath id="clip0_2791_26186">
                                            <rect width="20" height="20" fill="white" />
                                        </clipPath>
                                    </defs>
                                </svg>
                            </div>
                        </div>
                        <div style="color:#19213D;
                                           font-size: 18px;
                                           font-weight: 600;" class="w-100 mt-3 text-start">
                            Invoice Terms And Conditions:
                        </div>
                        <div class="w-100 mt-3 d-flex justify-content-start align-items-center flex-col">
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                1. On the due date, you will need to manually send the repayment amount. The amount must
                                be sent
                                before or on the due date to avoid any late fees. Please note that the actual amount you
                                need to
                                send may vary depending on the payment method you choose, to cover the transfer fees.
                                Please send
                                the repayment amount to the following bank account: <br>
                                Bank Account Number: <b>9810012871500903</b> <br>
                                Routing Number: <b> 084106768</b>.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                2. To give you some flexibility, we've included a 3-day grace period after the due date
                                to avoid any late fees. However, if your payment isn't received by the 4th day, a late
                                fee will be applied. This starts with a 2% charge on the outstanding amount. To avoid
                                further charges, it's best to settle the payment as soon as possible. If the payment
                                remains unpaid after the initial late fee, an additional 1% fee will be added each week
                                until the full balance is settled.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                3. If a line item is a deposit, it is considered "Shipped," and the Buyer is responsible
                                for repayment. If the Seller materially breaches their contract or PO delivery date by
                                at least 30 days, the Seller must pay QisstPay/Harvv, and we will reimburse the Buyer.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                4. For unshipped items (excluding deposit line items), late payment fees are the Buyer's
                                responsibility. However, the Seller is liable for the initial repayment amount until the
                                item is shipped. If the contract is materially breached or more than 30 days late, the
                                Seller must repay Harvv/QisstPay, which may be done via autodraft or deduction from
                                payouts.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                5. A rollover of terms can only be approved at the sole discretion of QisstPay/Harvv and
                                must be requested on or before the due date.
                            </p>
                            <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                                6. All the payments will be handled through Harvv and you are agreeing to the general <a
                                    class="text-decoration-underline terms-add"
                                    href="https://harvv.com/terms-and-conditions" target="_blank">Terms &
                                    Conditions</a> by Harvv.
                            </p>
                            <div class="w-100 mt-3 text-start">
                                <div class="form-check">
                                    <input checked id="terms" style="cursor: pointer" class="form-check-input"
                                        type="checkbox" value="">
                                    <label for="terms"
                                        style="color:#344054; font-size: 14px; font-weight: 500;cursor: pointer;"
                                        class="form-check-label">Accepting
                                        these
                                        terms will automatically
                                        update the invoice details shown
                                        above
                                        including the due-date and the
                                        total amount to be paid.</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // document.addEventListener("DOMContentLoaded", () => {
    //      const cardNumberInput = document.getElementById("pcb-custom-card-number");
    //      const expiryDateInput = document.getElementById("pcb-custom-expiry-date");
    //      const cardIcon = document.getElementById("card-icon");
    //
    //      cardNumberInput.addEventListener("input", formatCardNumber);
    //      expiryDateInput.addEventListener("input", formatExpiryDate);
    //
    //      function formatCardNumber(e) {
    //          let value = e.target.value.replace(/\D/g, '');
    //          let formattedValue = value.replace(/(.{4})/g, '$1 ').trim();
    //          e.target.value = formattedValue;
    //
    //          // Card type detection
    //          const cardType = detectCardType(value);
    //          updateCardIcon(cardType);
    //      }
    //
    //      function formatExpiryDate(e) {
    //          let value = e.target.value.replace(/\D/g, '');
    //          if (value.length > 4) value = value.slice(0, 4);
    //          let formattedValue = value.replace(/(\d{2})(\d{1,2})/, '$1/$2');
    //          e.target.value = formattedValue;
    //      }
    //
    //      function detectCardType(number) {
    //          const cardPatterns = {
    //              visa: /^4/,
    //              mastercard: /^5[1-5]/,
    //              amex: /^3[47]/,
    //              discover: /^6/,
    //              diners: /^3(?:0[0-5]|[68])/,
    //              jcb: /^(?:2131|1800|35)/,
    //          };
    //
    //          for (let card in cardPatterns) {
    //              if (cardPatterns[card].test(number)) {
    //                  return card;
    //              }
    //          }
    //          return 'default';
    //      }
    //
    //      function updateCardIcon(cardType) {
    //          const cardIcons = {
    //              visa: 'fab fa-cc-visa',
    //              mastercard: 'fab fa-cc-mastercard',
    //              amex: 'fab fa-cc-amex',
    //              discover: 'fab fa-cc-discover',
    //              diners: 'fab fa-cc-diners-club',
    //              jcb: 'fab fa-cc-jcb',
    //              default: 'fas fa-credit-card',
    //          };
    //          cardIcon.className = cardIcons[cardType];
    //      }
    //  });
</script>
