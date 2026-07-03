<div class="w-100 d-flex justify-content-center flex-md-row flex-col align-items-center">

    @if(!$is_paid)

       <div style="background: #FFF;" class="w-100">
        <div class="w-100 d-flex justify-content-center align-items-center flex-col gap-3">
            <div style="color:#000; font-size: 16px; font-weight: 600; line-height: 24px;"
                class="w-100 text-md-start text-center">
                Please select a method:
            </div>
            <div class="w-100 d-flex justify-content-center flex-md-row flex-col align-items-center">
                @if($invoice->type=="both" || $invoice->type=="direct-payment")
                <button
                    class="invoice-reject-button d-flex justify-content-center align-items-center flex-row  mt-2 mt-md-0"
                    wire:click="setrainforstoption">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                        <path
                            d="M18.3332 8.33341H1.6665M9.1665 11.6667H4.99984M1.6665 6.83341L1.6665 13.1667C1.6665 14.1002 1.6665 14.5669 1.84816 14.9234C2.00795 15.237 2.26292 15.492 2.57652 15.6518C2.93304 15.8334 3.39975 15.8334 4.33317 15.8334L15.6665 15.8334C16.5999 15.8334 17.0666 15.8334 17.4232 15.6518C17.7368 15.492 17.9917 15.237 18.1515 14.9234C18.3332 14.5669 18.3332 14.1002 18.3332 13.1667V6.83342C18.3332 5.89999 18.3332 5.43328 18.1515 5.07677C17.9917 4.76316 17.7368 4.50819 17.4232 4.34841C17.0666 4.16675 16.5999 4.16675 15.6665 4.16675L4.33317 4.16675C3.39975 4.16675 2.93304 4.16675 2.57652 4.3484C2.26292 4.50819 2.00795 4.76316 1.84816 5.07676C1.6665 5.43328 1.6665 5.89999 1.6665 6.83341Z"
                            stroke="#344054" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div style="font-size: 14px; font-style: normal; font-weight: 600; line-height: 20px;" class="ms-1">
                        Pay by Card or Bank
                    </div>
                </button>
                @endif
               @if($invoice->type=="both" || $invoice->type=="net-terms")
                <button wire:click="setApplyForFinancing" type="button"
                    class="invoice-accept-button ms-md-2 d-flex justify-content-center align-items-center flex-row mt-2 mt-md-0">
                    <img style="height: 20px" src="{{url('/assets/images/logo_qp_invoice.png')}}" alt="Image">
                    <div style="font-size: 14px; font-style: normal; font-weight: 600; line-height: 20px;" class="ms-1">
                        Apply for Net Terms
                    </div>
                </button>
                    @endif
            </div>
        </div>
    </div>

    @else

        @if($this->invoice->customerRepayment && $this->invoice->customerRepayment->payment_method=="rainforest")
        <div style="background: #FFF;" class="w-100">
            <div class="w-100 d-flex justify-content-center align-items-center flex-md-row flex-col">
                <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                    <div style="color:#000; font-size: 16px; font-weight: 600; line-height: 24px;"
                        class="w-100 text-md-start text-center">
                        Please click on the button to view payment receipt
                    </div>
                </div>
                <div
                    class="col-md-auto col-12 d-flex mt-2 mt-md-0 justify-content-md-end justify-content-center flex-md-row flex-col align-items-center">
                    <button data-bs-toggle="modal" data-bs-target="#staticBackdropPayment"
                        class="invoice-reject-button col-12 col-md-auto mt-2 mt-md-0">
                        View Receipt
                    </button>
                </div>
            </div>
        </div>
        <div class="modal fade" id="staticBackdropPayment" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
            aria-labelledby="staticBackdropLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header ps-4 pe-4 border-0">
                        <h5 style="color:#19213D; font-size: 18px; font-weight: 600;" class="">Payment Receipt</h5>
                        <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24" height="24"
                            viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                    <div class="modal-body pt-0 pb-4 ps-4 pe-4">
                        <rainforest-payin-receipt session-key="{{$session_id}}"
                            payin-id="{{$this->invoice->customerRepayment->rainforest_payin_id}}">
                        </rainforest-payin-receipt>
                    </div>
                </div>
            </div>
        </div>
        @endif
    @endif
</div>
