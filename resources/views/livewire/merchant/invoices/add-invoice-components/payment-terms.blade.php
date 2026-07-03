<div class="col-12">
    <label style="font-size: 14px; font-weight: 600; color:#344054">
        How would you like customer to pay:
    </label>
    <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
        @php
          $underwriting = $rainforestAndOatfi['oatfi'];
          $rainforestApproved = $rainforestAndOatfi['rainforest'];
            if(!$user->allow_user){
            if (!$subscription && !$rainforestApproved && !$underwriting) {
                $netTermsDisabled = true;
                $netTermsDirectDisabled = true;
                $directPaymentDisabled = true;
            } elseif ($rainforestApproved && !$underwriting) { 
                $netTermsDisabled = true;
                $netTermsDirectDisabled = true;
                $directPaymentDisabled = false;
            } elseif ($underwriting && !$rainforestApproved) { 
                $netTermsDisabled = false;
                $netTermsDirectDisabled = true;
                $directPaymentDisabled = true;
            } elseif ($underwriting && $rainforestApproved) {
                $netTermsDisabled = false;
                $netTermsDirectDisabled = false;
                $directPaymentDisabled = false;
            }
        }else{ 
                $netTermsDisabled = false;
                $netTermsDirectDisabled = false;
                $directPaymentDisabled = false;
            }
        
        @endphp
        <!-- Net Terms Option -->
        <li class="mx-md-3">
            <div class="form-check form-check-inline">
                <input id="offer_net_terms_select" name="offer_net_terms_select" class="form-check-input" type="radio"
                    value="net-terms" 
                    {{ $netTermsDisabled ? 'disabled' : ($payment_offer == 'net-terms' ? 'checked' : '') }}
                    {{ !$netTermsDisabled ? 'wire:click=setPaymentOffer("net-terms")' : '' }}>
                <label for="offer_net_terms_select" class="form-check-label d-flex align-items-center justify-content-center flex-row">
                    Offer Net Terms
                    @if($netTermsDisabled)
                    <span title="Information" style="cursor: pointer" class="ms-1" data-bs-toggle="modal"
                        data-bs-target="#error1">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 17 16" fill="none">
                            <path
                            d="M8.5 14C5.1862 14 2.5 11.3138 2.5 8C2.5 4.6862 5.1862 2 8.5 2C11.8138 2 14.5 4.6862 14.5 8C14.5 11.3138 11.8138 14 8.5 14ZM7.9 9.8V11H9.1V9.8H7.9ZM7.9 5V8.6H9.1V5H7.9Z"
                            fill="#0a0d14" />
                        </svg>
                    </span>
                    @endif
                </label>
            </div>
            @if($netTermsDisabled)
            <!-- Modal -->
            <div class="modal fade" id="error1" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
                aria-labelledby="error1Label" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="error1Label">Please make sure:</h5>
                            <button type="button" data-bs-dismiss="modal" aria-label="Close">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path
                                        d="M12 10.7275L16.455 6.27246L17.7276 7.54506L13.2726 12.0001L17.7276 16.4551L16.455 17.7277L12 13.2727L7.545 17.7277L6.2724 16.4551L10.7274 12.0001L6.2724 7.54506L7.545 6.27246L12 10.7275Z"
                                        fill="#525866" />
                                </svg>
                            </button>
                        </div>
                        <div class="modal-body mb-0 pb-0">
                            <div class="alert alert-info" role="alert">
                                <ul style="padding-left: 20px; font-size: 12px; list-style:disc">
                                    <li>You have subscribed to a package</li>
                                    <li>Your underwriting is approved (i.e. Plaid and QBO/Odoo connected and credit
                                        limit assigned)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </li>

        <!-- Net Terms/Direct Payment Option -->
        <li class="mx-md-3">
            <div class="form-check form-check-inline">
                <input id="offer_net_terms_direct_select" name="offer_net_terms_select" class="form-check-input" type="radio"
                    value="both" {{ $netTermsDirectDisabled ? 'disabled' : ($payment_offer == 'both' ? 'checked' : '') }}
                    {{ !$netTermsDirectDisabled ? 'wire:click=setPaymentOffer("both")' : '' }}>
                <label for="offer_net_terms_direct_select" class="form-check-label d-flex align-items-center justify-content-center flex-row">
                    Offer Net Terms/Direct Payment
                    @if($netTermsDirectDisabled)
                    <span title="Information" style="cursor: pointer" class="ms-1" data-bs-toggle="modal"
                        data-bs-target="#error2">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 17 16" fill="none">
                            <path
                            d="M8.5 14C5.1862 14 2.5 11.3138 2.5 8C2.5 4.6862 5.1862 2 8.5 2C11.8138 2 14.5 4.6862 14.5 8C14.5 11.3138 11.8138 14 8.5 14ZM7.9 9.8V11H9.1V9.8H7.9ZM7.9 5V8.6H9.1V5H7.9Z"
                            fill="#0a0d14" />
                        </svg>
                    </span>
                    @endif
                </label>
            </div>
            @if($netTermsDirectDisabled)
            <!-- Modal -->
            <div class="modal fade" id="error2" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
                aria-labelledby="error2Label" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="error2Label">Please make sure:</h5>
                            <button type="button" data-bs-dismiss="modal" aria-label="Close">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path
                                        d="M12 10.7275L16.455 6.27246L17.7276 7.54506L13.2726 12.0001L17.7276 16.4551L16.455 17.7277L12 13.2727L7.545 17.7277L6.2724 16.4551L10.7274 12.0001L6.2724 7.54506L7.545 6.27246L12 10.7275Z"
                                        fill="#525866" />
                                </svg>
                            </button>
                        </div>
                        <div class="modal-body mb-0 pb-0">
                            <div class="alert alert-info" role="alert">
                                <ul style="padding-left: 20px; font-size: 12px; list-style:disc">
                                    <li>You have subscribed to a package</li>
                                    <li>Your payment methods/processing is setup (i.e. Rainforest Pay application is
                                        approved)</li>
                                    <li>Your underwriting is approved (i.e. Plaid and QBO/Odoo connected and credit
                                        limit assigned)
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </li>

        <!-- Direct Payment Option -->
        <li class="mx-md-3">
            <div class="form-check form-check-inline">
                <input id="offer_direct_payment_select" name="offer_net_terms_select" class="form-check-input" type="radio"
                    value="direct-payment" {{ $directPaymentDisabled ? 'disabled' : ($payment_offer == 'direct-payment' ? 'checked' : '') }}
                    {{ !$directPaymentDisabled ? 'wire:click=setPaymentOffer("direct-payment")' : '' }}>
                <label for="offer_direct_payment_select" class="form-check-label d-flex align-items-center justify-content-center flex-row">
                    Offer Direct Payment
                    @if($directPaymentDisabled)
                    <span title="Information" style="cursor: pointer" class="ms-1" data-bs-toggle="modal"
                        data-bs-target="#error3">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 17 16" fill="none">
                            <path
                                d="M8.5 14C5.1862 14 2.5 11.3138 2.5 8C2.5 4.6862 5.1862 2 8.5 2C11.8138 2 14.5 4.6862 14.5 8C14.5 11.3138 11.8138 14 8.5 14ZM7.9 9.8V11H9.1V9.8H7.9ZM7.9 5V8.6H9.1V5H7.9Z"
                                fill="#0a0d14" />
                        </svg>
                    </span>
                    @endif
                </label>
            </div>
            @if($directPaymentDisabled)
            <!-- Modal -->
            <div class="modal fade" id="error3" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
                aria-labelledby="error3Label" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="error3Label">Please make sure:</h5>
                            <button type="button" data-bs-dismiss="modal" aria-label="Close">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                    fill="none">
                                    <path
                                        d="M12 10.7275L16.455 6.27246L17.7276 7.54506L13.2726 12.0001L17.7276 16.4551L16.455 17.7277L12 13.2727L7.545 17.7277L6.2724 16.4551L10.7274 12.0001L6.2724 7.54506L7.545 6.27246L12 10.7275Z"
                                        fill="#525866" />
                                </svg>
                            </button>
                        </div>
                        <div class="modal-body mb-0 pb-0">
                            <div class="alert alert-info" role="alert">
                                <ul style="padding-left: 20px; font-size: 12px; list-style:disc">
                                    <li>You have subscribed to a package</li>
                                    <li>Your payment methods/processing is setup (i.e. Rainforest Pay application is
                                        approved)</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </li>
    </ul>
</div>