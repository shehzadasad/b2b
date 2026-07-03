{{-- Components for new invoice detail - customer --}}


{{-- Accept Invoice Section --}}

{{-- <div style="border-radius: 12px;
                                padding: 24px;
                                border: 1px solid #EAECF0;
                                background: #FFF;" class="w-100 mt-4">
    <div class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
            <div style="color:#000;
                                                font-size: 16px;
                                                font-weight: 600;
                                                line-height: 24px;" class="w-100 text-md-start text-center">
                Please verify and accept the invoice to enable payment options
            </div>
        </div>
        <div
            class="w-100 d-flex mt-2 mt-md-0 justify-content-md-end justify-content-center flex-md-row flex-col align-items-center">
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
                                            filter: drop-shadow(0px 0px 4px #FF007A);
                                            color:#fff;
                                            font-size: 14px;
                                            font-weight: 600;" wire:click="acceptTermsAndConditionFn"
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
</div> --}}

{{-- Select Method Section --}}

{{-- <div style="border-radius: 12px;
                                padding: 24px;
                                border: 1px solid #EAECF0;
                                background: #FFF;" class="w-100 mt-4">
    <div class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
            <div style="color:#000;
                                                font-size: 16px;
                                                font-weight: 600;
                                                line-height: 24px;" class="w-100 text-md-start text-center">
                Please select a method
            </div>
        </div>
        <div
            class="w-100 d-flex mt-2 mt-md-0 justify-content-md-end justify-content-center flex-md-row flex-col align-items-center">
            <button
                class="invoice-reject-button d-flex justify-content-center align-items-center flex-row col-12 col-md-auto mt-2 mt-md-0"
                wire:click="rejectInvoice">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                    <path
                        d="M18.3332 8.33341H1.6665M9.1665 11.6667H4.99984M1.6665 6.83341L1.6665 13.1667C1.6665 14.1002 1.6665 14.5669 1.84816 14.9234C2.00795 15.237 2.26292 15.492 2.57652 15.6518C2.93304 15.8334 3.39975 15.8334 4.33317 15.8334L15.6665 15.8334C16.5999 15.8334 17.0666 15.8334 17.4232 15.6518C17.7368 15.492 17.9917 15.237 18.1515 14.9234C18.3332 14.5669 18.3332 14.1002 18.3332 13.1667V6.83342C18.3332 5.89999 18.3332 5.43328 18.1515 5.07677C17.9917 4.76316 17.7368 4.50819 17.4232 4.34841C17.0666 4.16675 16.5999 4.16675 15.6665 4.16675L4.33317 4.16675C3.39975 4.16675 2.93304 4.16675 2.57652 4.3484C2.26292 4.50819 2.00795 4.76316 1.84816 5.07676C1.6665 5.43328 1.6665 5.89999 1.6665 6.83341Z"
                        stroke="#344054" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <div style="font-size: 14px;
                        font-style: normal;
                        font-weight: 600;
                        line-height: 20px;" class="ms-1">
                    Pay by Card or Bank
                </div>
            </button>
            <button wire:click="applyForFinancing" type="submit"
                class="invoice-accept-button ms-md-2 col-12 d-flex justify-content-center align-items-center flex-row col-md-auto mt-2 mt-md-0">
                <img style="height: 20px" src="{{url('/assets/images/logo_qp_invoice.png')}}" alt="Image">
                <div style="font-size: 14px;
                    font-style: normal;
                    font-weight: 600;
                    line-height: 20px;" class="ms-1">
                    Apply for Net Terms
                </div>
            </button>
        </div>
    </div>
</div> --}}

{{-- Pay by card or bank --}}

{{-- <div style="border-radius: 12px;
                                padding: 24px;
                                border: 1px solid #EAECF0;
                                background: #FFF;" class="w-100 mt-4">
    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
        <div class="w-100 pcb-heading text-center text-md-start">
            Pay by Card or Bank
        </div>
        <div class="w-100 d-flex justify-content-center mt-4 align-items-center flex-col">
            <div class="w-100 text-center pcb-option text-md-start">
                OPTION
            </div>
            <div
                class="w-100 d-flex gap-3 justify-content-center justify-content-md-start align-items-center flex-col flex-md-row mt-3">
                <div wire:click="setPaymentMethod('card')" style="cursor: pointer"
                    class="{{$selected_payment_method === 'card'? 'pcb-pay-by-selected':'pcb-pay-by'}} d-flex justify-content-center justify-content-md-start align-items-center flex-col col-md-auto col-12">
                    <div class="w-100 d-flex justify-content-center justify-content-md-start align-items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path
                                d="M22 10H2M11 14H6M2 8.2L2 15.8C2 16.9201 2 17.4802 2.21799 17.908C2.40973 18.2843 2.71569 18.5903 3.09202 18.782C3.51984 19 4.07989 19 5.2 19L18.8 19C19.9201 19 20.4802 19 20.908 18.782C21.2843 18.5903 21.5903 18.2843 21.782 17.908C22 17.4802 22 16.9201 22 15.8V8.2C22 7.0799 22 6.51984 21.782 6.09202C21.5903 5.7157 21.2843 5.40974 20.908 5.21799C20.4802 5 19.9201 5 18.8 5L5.2 5C4.0799 5 3.51984 5 3.09202 5.21799C2.7157 5.40973 2.40973 5.71569 2.21799 6.09202C2 6.51984 2 7.07989 2 8.2Z"
                                stroke="{{$selected_payment_method === 'card'? '#FF007A':'#475467'}}" stroke-width="1.6"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <div class="w-100 text-center text-md-start mt-2">
                        Card
                    </div>
                </div>
                <div style="cursor: pointer" wire:click="setPaymentMethod('bank')"
                    class="{{$selected_payment_method === 'bank'? 'pcb-pay-by-selected':'pcb-pay-by'}} d-flex justify-content-center justify-content-md-start align-items-center flex-col col-md-auto col-12">
                    <div class="w-100 d-flex justify-content-center justify-content-md-start align-items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none">
                            <path
                                d="M5 9.00002V17M9.5 9.00002V17M14.5 9.00002V17M19 9.00002V17M3 18.6L3 19.4C3 19.9601 3 20.2401 3.10899 20.454C3.20487 20.6422 3.35785 20.7952 3.54601 20.891C3.75992 21 4.03995 21 4.6 21H19.4C19.9601 21 20.2401 21 20.454 20.891C20.6422 20.7952 20.7951 20.6422 20.891 20.454C21 20.2401 21 19.9601 21 19.4V18.6C21 18.04 21 17.7599 20.891 17.546C20.7951 17.3579 20.6422 17.2049 20.454 17.109C20.2401 17 19.9601 17 19.4 17H4.6C4.03995 17 3.75992 17 3.54601 17.109C3.35785 17.2049 3.20487 17.3579 3.10899 17.546C3 17.7599 3 18.04 3 18.6ZM11.6529 3.07715L4.25291 4.7216C3.80585 4.82094 3.58232 4.87062 3.41546 4.99082C3.26829 5.09685 3.15273 5.24092 3.08115 5.40759C3 5.59654 3 5.82553 3 6.28349L3 7.40002C3 7.96007 3 8.2401 3.10899 8.45401C3.20487 8.64217 3.35785 8.79515 3.54601 8.89103C3.75992 9.00002 4.03995 9.00002 4.6 9.00002H19.4C19.9601 9.00002 20.2401 9.00002 20.454 8.89103C20.6422 8.79515 20.7951 8.64217 20.891 8.45401C21 8.2401 21 7.96007 21 7.40002V6.2835C21 5.82553 21 5.59655 20.9188 5.40759C20.8473 5.24092 20.7317 5.09685 20.5845 4.99082C20.4177 4.87062 20.1942 4.82094 19.7471 4.7216L12.3471 3.07715C12.2176 3.04837 12.1528 3.03398 12.0874 3.02824C12.0292 3.02314 11.9708 3.02314 11.9126 3.02824C11.8472 3.03398 11.7824 3.04837 11.6529 3.07715Z"
                                stroke="{{$selected_payment_method === 'bank'? '#FF007A':'#475467'}}" stroke-width="1.6"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </div>
                    <div class="w-100 text-center text-md-start mt-2">
                        Bank
                    </div>
                </div>
            </div>

            @if ($selected_payment_method=='card')
            <div class="w-100 d-flex justify-content-start align-items-start flex-col flex-md-row mt-3">
                <div class="col-md-6 col-12 d-flex justify-content-center align-items-center flex-col">
                    <div class="w-100 text-start pcb-input-label">
                        Card Number
                    </div>
                    <div class="input-group w-100 mt-1">
                        <span class="input-group-text" id="basic-addon1"><i id="card-icon"
                                class="fas fa-credit-card"></i></span>
                        <input type="text" class="form-control br-left-0" id="pcb-custom-card-number"
                            placeholder="Card Number" maxlength="19">
                    </div>
                    <div class="w-100 d-flex justify-content-between align-items-center flex-col flex-md-row">
                        <div class="col-12 col-md-5 d-flex justify-content-center align-items-center flex-col">
                            <div class="w-100 mt-3 text-start pcb-input-label">
                                CVV
                            </div>
                            <div class="input-group mt-1 w-100">
                                <span class="input-group-text" id="basic-addon1"><svg xmlns="http://www.w3.org/2000/svg"
                                        width="20" height="20" viewBox="0 0 20 20" fill="none">
                                        <path
                                            d="M18.3332 8.33341H1.6665M9.1665 11.6667H4.99984M1.6665 6.83341L1.6665 13.1667C1.6665 14.1002 1.6665 14.5669 1.84816 14.9234C2.00795 15.237 2.26292 15.492 2.57652 15.6518C2.93304 15.8334 3.39975 15.8334 4.33317 15.8334L15.6665 15.8334C16.5999 15.8334 17.0666 15.8334 17.4232 15.6518C17.7368 15.492 17.9917 15.237 18.1515 14.9234C18.3332 14.5669 18.3332 14.1002 18.3332 13.1667V6.83342C18.3332 5.89999 18.3332 5.43328 18.1515 5.07677C17.9917 4.76316 17.7368 4.50819 17.4232 4.34841C17.0666 4.16675 16.5999 4.16675 15.6665 4.16675L4.33317 4.16675C3.39975 4.16675 2.93304 4.16675 2.57652 4.3484C2.26292 4.50819 2.00795 4.76316 1.84816 5.07676C1.6665 5.43328 1.6665 5.89999 1.6665 6.83341Z"
                                            stroke="#667085" stroke-width="1.66667" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg></span>
                                <input type="password" class="form-control br-left-0" id="pcb-custom-cvv"
                                    placeholder="CVV" maxlength="3">
                            </div>
                        </div>
                        <div class="col-12 col-md-5 d-flex justify-content-center align-items-center flex-col">
                            <div class="w-100 mt-3 text-start pcb-input-label">
                                Expiry
                            </div>
                            <div class="input-group w-100 mt-1">
                                <span class="input-group-text" id="basic-addon1"><svg xmlns="http://www.w3.org/2000/svg"
                                        width="20" height="20" viewBox="0 0 20 20" fill="none">
                                        <path
                                            d="M17.5 8.33342H2.5M13.3333 1.66675V5.00008M6.66667 1.66675V5.00008M6.5 18.3334H13.5C14.9001 18.3334 15.6002 18.3334 16.135 18.0609C16.6054 17.8212 16.9878 17.4388 17.2275 16.9684C17.5 16.4336 17.5 15.7335 17.5 14.3334V7.33342C17.5 5.93328 17.5 5.23322 17.2275 4.69844C16.9878 4.22803 16.6054 3.84558 16.135 3.6059C15.6002 3.33341 14.9001 3.33341 13.5 3.33341H6.5C5.09987 3.33341 4.3998 3.33341 3.86502 3.6059C3.39462 3.84558 3.01217 4.22803 2.77248 4.69844C2.5 5.23322 2.5 5.93328 2.5 7.33341V14.3334C2.5 15.7335 2.5 16.4336 2.77248 16.9684C3.01217 17.4388 3.39462 17.8212 3.86502 18.0609C4.3998 18.3334 5.09987 18.3334 6.5 18.3334Z"
                                            stroke="#667085" stroke-width="1.66667" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg></span>
                                <input type="text" class="form-control br-left-0" id="pcb-custom-expiry-date"
                                    placeholder="MM/YY" maxlength="5">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-12 d-flex justify-content-center mt-3 mt-md-0 align-items-center flex-col">
                    <div class="mt-md-3 w-100 text-end">
                        <span class="pcb-amount-heading">
                            Total Amount Charged:
                        </span>
                        <span class="pcb-amount ms-1">
                            $1234.00
                        </span>
                    </div>
                    <div class="mt-3 w-100 text-end">
                        <span class="pcb-amount-heading">
                            Processing Fees (Covered by Seller):
                        </span>
                        <span class="pcb-amount ms-1">
                            $300
                        </span>
                    </div>
                    <div class="mt-3 w-100 text-end">
                        <button class="invoice-accept-button col-md-auto col-12">
                            Pay
                        </button>
                    </div>
                </div>
            </div>
            @endif

            @if ($selected_payment_method=='bank')
            <div class="w-100 d-flex justify-content-start align-items-start flex-col flex-md-row mt-3">
                <div class="col-md-6 col-12 d-flex justify-content-center align-items-center flex-col">
                    <div class="w-100 text-start pcb-input-label">
                        Account Number
                    </div>
                    <div class="w-100 mt-1">
                        {!! textInputWithoutlabel('Account Number', 'account_number', $required = true, $placeholder
                        =
                        null, 'text') !!}
                    </div>
                    <div class="w-100 mt-3 text-start pcb-input-label">
                        Routing Number
                    </div>
                    <div class="w-100 mt-1">
                        {!! textInputWithoutlabel('Routing Number', 'routing_number', $required = true, $placeholder
                        =
                        null, 'text') !!}
                    </div>
                </div>
                <div class="col-md-6 col-12 d-flex justify-content-center mt-3 mt-md-0 align-items-center flex-col">
                    <div class="mt-md-3 w-100 text-end">
                        <span class="pcb-amount-heading">
                            Total Amount Charged:
                        </span>
                        <span class="pcb-amount ms-1">
                            $1234.00
                        </span>
                    </div>
                    <div class="mt-3 w-100 text-end">
                        <span class="pcb-amount-heading">
                            Processing Fees (Covered by Seller):
                        </span>
                        <span class="pcb-amount ms-1">
                            $300
                        </span>
                    </div>
                    <div class="mt-3 w-100 text-end">
                        <button class="invoice-accept-button col-md-auto col-12">
                            Pay
                        </button>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div> --}}