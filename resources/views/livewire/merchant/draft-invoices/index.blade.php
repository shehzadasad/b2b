<div>
    {!! generateBreadcrumb(
    [
        ['name' => 'Link QBO Invoices', 'url' => 'invoices.draft-invoices'],
    ],
    1,
    ) !!}
    <div class="w-100">
        <div class="w-100">
            <div class="card border-0 shadow">
                <div class="card-header border-0">
                    <div class="w-100">
                        <div class="w-100 text-md-start text-center">
                            <h2 style="font-size: 30px;
                            font-style: normal;
                            font-weight: 600;
                            color:#101828">
                                Link QBO Invoices
                            </h2>
                        </div>
                        <div class="mt-2 white-label-configuration-sub-text w-100 text-md-start text-center">
                            Add Harvv's payment link to your QuickBooks invoices and send them with ease.
                        </div>
                    </div>
                    <div class="w-100 d-flex rounded mt-3 pb-0 justify-content-md-start justify-content-center align-items-center flex-col flex-md-row">
                        <div class="w-100 p-md-2 mt-2 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center flex-md-row flex-col">

                            @include('livewire.merchant.save-filter.save_filter_actions', ['savedFilters' => $savedFilters])

                            <a wire:click.prevent="syncInvoiceQuickbooksData" href="javascript:void(0)"
                                style="text-decoration: none" class="ms-md-2 mt-2 mt-md-0 col-md-auto col-12">
                                <button
                                    class="dc-button d-flex col-md-auto col-12 justify-content-center align-items-center flex-row"
                                    wire:loading.attr="disabled" wire:target="syncInvoiceQuickbooksData">
                                    <span wire:loading.remove wire:target="syncInvoiceQuickbooksData">Sync Data</span>
                                    <span wire:loading wire:target="syncInvoiceQuickbooksData">Syncing...</span>
                                </button>
                            </a>


                            {{-- Offcanvas --}}

                            <form wire:submit="applyFilters" class="offcanvas offcanvas-end" tabindex="-1"
                                id="offcanvasRight" aria-labelledby="offcanvasRightLabel">
                                <div class="offcanvas-header">
                                    <h5 id="offcanvasRightLabel">Filter Search</h5>
                                    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas"
                                        aria-label="Close"></button>
                                </div>
                                <div
                                    class="offcanvas-body h-100 w-100 d-flex gap-3 justify-content-start align-items-start flex-col">
                                    {{-- Filter 1 --}}
                                    <div class="w-100 co-main-wrapper">
                                        <div class="w-100 text-start co-main-heading co-main-wrapper-2">
                                            Payment Options
                                        </div>
                                        <div
                                            class="col-12 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col">
                                            <div class="w-100">
                                                <div class="col-12">
                                                    <ul class="list-unstyled d-flex flex-col p-0 m-0">
                                                        <li>
                                                            <div class=" form-check form-check-inline">
                                                                <input style="cursor: pointer;"
                                                                    id="offer_net_terms_select_filter"
                                                                    class="form-check-input" type="radio"
                                                                    value="net-terms" wire:model="paymentOffer_filter"
                                                                    name="payment_offer_filter">
                                                                <label for="offer_net_terms_select_filter"
                                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                                    Net Terms
                                                                </label>
                                                            </div>
                                                        </li>
                                                        <li>
                                                            <div class="form-check form-check-inline">
                                                                <input style="cursor: pointer;"
                                                                    id="offer_direct_payment_select_filter"
                                                                    class="form-check-input" type="radio"
                                                                    wire:model="paymentOffer_filter"
                                                                    value="direct-payment" name="payment_offer_filter">
                                                                <label for="offer_direct_payment_select_filter"
                                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                                    Direct Payment (Card/ACH)
                                                                </label>
                                                            </div>
                                                        </li>

                                                        <li>
                                                            <div class="form-check form-check-inline">
                                                                <input style="cursor: pointer;"
                                                                    id="offer_direct_payment_net_terms_select_filter"
                                                                    class="form-check-input" type="radio"
                                                                    wire:model="paymentOffer_filter" value="both"
                                                                    name="payment_offer_filter">
                                                                <label
                                                                    for="offer_direct_payment_net_terms_select_filter"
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

                                    {{-- Filter 2 --}}
                                    <div class="w-100 co-main-wrapper">
                                        <div class="w-100 text-start co-main-heading co-main-wrapper-2">
                                            Net Terms
                                        </div>
                                        <div
                                            class="col-12 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col">
                                            <div class="w-100">
                                                <ul class="list-unstyled d-flex flex-col p-0 m-0">
                                                    <li>
                                                        <div class="form-check">
                                                            <input id="30_days_filter" style="cursor: pointer"
                                                                wire:model="selectedTerms_filter.30"
                                                                class="form-check-input" type="checkbox" value="30">
                                                            <label for="30_days_filter"
                                                                style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                                                class="form-check-label">
                                                                30 Days
                                                            </label>
                                                        </div>
                                                    </li>

                                                    <li>
                                                        <div class="form-check">
                                                            <input id="60_days_filter" style="cursor: pointer"
                                                                wire:model="selectedTerms_filter.60"
                                                                class="form-check-input" type="checkbox" value="60">
                                                            <label for="60_days_filter"
                                                                style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                                class="form-check-label">
                                                                60 Days
                                                            </label>
                                                        </div>
                                                    </li>

                                                    <li>
                                                        <div class="form-check">
                                                            <input id="90_days_filter" style="cursor: pointer"
                                                                class="form-check-input" type="checkbox"
                                                                wire:model="selectedTerms_filter.90" value="90">
                                                            <label for="90_days_filter"
                                                                style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                                class="form-check-label">
                                                                90 Days
                                                            </label>
                                                        </div>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Filter 3 --}}
                                    <div class="w-100 co-main-wrapper">
                                        <div class="w-100 text-start co-main-heading co-main-wrapper-2">
                                            Fee Covered by Seller
                                        </div>
                                        <div
                                            class="col-12 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col">
                                            <div class="w-100">
                                                <ul class="list-unstyled d-flex flex-col p-0 m-0">
                                                    <li>
                                                        <div class="form-check">
                                                            <input id="fee_covered_by_seller_30_days_filter"
                                                                style="cursor: pointer" class="form-check-input"
                                                                wire:model="merchantTerms_filter.30" type="checkbox"
                                                                value="30">
                                                            <label for="fee_covered_by_seller_30_days_filter"
                                                                style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                                                class="form-check-label">
                                                                30 Days
                                                            </label>
                                                        </div>
                                                    </li>

                                                    <li>
                                                        <div class="form-check">
                                                            <input id="fee_covered_by_seller_60_days_filter"
                                                                style="cursor: pointer" class="form-check-input"
                                                                wire:model="merchantTerms_filter.60" type="checkbox"
                                                                value="60">
                                                            <label for="fee_covered_by_seller_60_days_filter"
                                                                style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                                class="form-check-label">
                                                                60 Days
                                                            </label>
                                                        </div>
                                                    </li>

                                                    <li>
                                                        <div class="form-check">
                                                            <input id="fee_covered_by_seller_90_days_filter"
                                                                style="cursor: pointer" class="form-check-input"
                                                                type="checkbox" value="90"
                                                                wire:model="merchantTerms_filter.90">
                                                            <label for="fee_covered_by_seller_90_days_filter"
                                                                style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                                class="form-check-label">
                                                                90 Days
                                                            </label>
                                                        </div>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Filter 4 --}}
                                    <div class="w-100 co-main-wrapper">
                                        <div class="w-100 text-start co-main-heading co-main-wrapper-2">
                                            Fee Covered for Direct Payment
                                        </div>
                                        <div
                                            class="col-12 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col">
                                            <div class="w-100">
                                                <div class="col-12">
                                                    <ul class="list-unstyled d-flex flex-col p-0 m-0">
                                                        <li>
                                                            <div class=" form-check form-check-inline">
                                                                <input style="cursor: pointer;"
                                                                    id="fee_covered_by_customer_filter"
                                                                    class="form-check-input" type="radio"
                                                                    wire:model="feePayer_filter" value="customer"
                                                                    name="fee_covered_filter_filter">
                                                                <label for="fee_covered_by_customer_filter"
                                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                                    Customer
                                                                </label>
                                                            </div>
                                                        </li>
                                                        <li>
                                                            <div class="form-check form-check-inline">
                                                                <input style="cursor: pointer;"
                                                                    id="fee_covered_by_seller_filter"
                                                                    class="form-check-input" type="radio"
                                                                    wire:model="feePayer_filter" value="merchant"
                                                                    name="fee_covered_filter">
                                                                <label for="fee_covered_by_seller_filter"
                                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                                    Merchant
                                                                </label>
                                                            </div>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Filter 5 --}}
                                    <div class="w-100 co-main-wrapper">
                                        <div class="w-100 text-start co-main-heading co-main-wrapper-2">
                                            Date
                                        </div>
                                        <div
                                            class="col-12 co-main-content-wrapper gap-2 d-flex justify-content-center align-items-center flex-col">
                                            <div class="w-100">
                                                <label style="font-size: 14px; font-weight: 600; color:#344054"
                                                    for="from_date" class="form-label">From:</label>
                                                <input type="date" wire:model="dateFrom" class="form-control"
                                                    id="from_date" aria-describedby="from_date">
                                            </div>
                                            <div class="w-100">
                                                <label style="font-size: 14px; font-weight: 600; color:#344054"
                                                    for="to_date" class="form-label">To:</label>
                                                <input type="date" wire:model="dateTo" class="form-control" id="to_date"
                                                    aria-describedby="to_date">
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Filter 6 --}}
                                    <div class="w-100 co-main-wrapper">
                                        <div class="w-100 text-start co-main-heading co-main-wrapper-2">
                                            Order By (ID)
                                        </div>
                                        <div
                                            class="col-12 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col">
                                            <div class="w-100">
                                                <div class="col-12">
                                                    <ul class="list-unstyled d-flex flex-col p-0 m-0">
                                                        <li>
                                                            <div class=" form-check form-check-inline">
                                                                <input style="cursor: pointer;" id="ob_ascending"
                                                                    wire:model="sortOrder" class="form-check-input"
                                                                    type="radio" value="asc" name="order_by">
                                                                <label for="ob_ascending"
                                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                                    Ascending
                                                                </label>
                                                            </div>
                                                        </li>
                                                        <li>
                                                            <div class="form-check form-check-inline">
                                                                <input style="cursor: pointer;" id="ob_decending"
                                                                    wire:model="sortOrder" class="form-check-input"
                                                                    type="radio" value="desc" name="order_by">
                                                                <label for="ob_decending"
                                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                                    Decending
                                                                </label>
                                                            </div>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div
                                    class="offcanvas-header gap-2 d-flex justify-content-center align-items-center flex-col">
                                    {{-- Apply Button --}}
                                    <button type="submit" class="w-100 invoice-accept-button"
                                        data-bs-dismiss="offcanvas">
                                        Apply
                                    </button>

                                    {{-- Clear Filter --}}
                                    <button class="w-100 invoice-reject-button" wire:click="clearFilters"
                                        data-bs-dismiss="offcanvas">
                                        <button class="w-100 invoice-reject-button" wire:click="clearFilters"
                                            data-bs-dismiss="offcanvas">
                                            Clear Filter
                                        </button>
                                </div>
                            </form>



                            <div id="edit-group-button" style="display: none;">
                                <button data-bs-toggle="modal" data-bs-target="#staticBackdrop"
                                    class="col-md-auto col-12 d-flex justify-content-center gap-2 align-items-center invoice-reject-button editBtn">
                                    <svg width="16" height="16" viewBox="0 0 20 20" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_3041_11304)">
                                            <path
                                                d="M9.1665 3.33417H5.6665C4.26637 3.33417 3.56631 3.33417 3.03153 3.60666C2.56112 3.84634 2.17867 4.22879 1.93899 4.6992C1.6665 5.23398 1.6665 5.93404 1.6665 7.33417V14.3342C1.6665 15.7343 1.6665 16.4344 1.93899 16.9691C2.17867 17.4396 2.56112 17.822 3.03153 18.0617C3.56631 18.3342 4.26637 18.3342 5.6665 18.3342H12.6665C14.0666 18.3342 14.7667 18.3342 15.3015 18.0617C15.7719 17.822 16.1543 17.4396 16.394 16.9691C16.6665 16.4344 16.6665 15.7343 16.6665 14.3342V10.8342M6.66648 13.3342H8.06193C8.46959 13.3342 8.67341 13.3342 8.86522 13.2881C9.03528 13.2473 9.19786 13.18 9.34698 13.0886C9.51517 12.9855 9.6593 12.8414 9.94755 12.5531L17.9165 4.58417C18.6069 3.89382 18.6069 2.77453 17.9165 2.08417C17.2261 1.39382 16.1069 1.39382 15.4165 2.08417L7.44753 10.0531C7.15928 10.3414 7.01515 10.4855 6.91208 10.6537C6.8207 10.8028 6.75336 10.9654 6.71253 11.1355C6.66648 11.3273 6.66648 11.5311 6.66648 11.9387V13.3342Z"
                                                stroke="currentcolor" stroke-width="1.66667" stroke-linecap="round"
                                                stroke-linejoin="round" />
                                        </g>
                                        <defs>
                                            <clipPath id="clip0_3041_11304">
                                                <rect width="20" height="20" fill="white" />
                                            </clipPath>
                                        </defs>
                                    </svg>
                                    <div>
                                        Edit
                                    </div>
                                </button>
                            </div>




                        </div>
                    </div>
                </div>
                <div class="card-body border-0 table-wrapper table-responsive pt-0 mx-2">
                    @include('layouts.includes.loader')
                    <div class="col-12">
                        <livewire:merchant.data-tables.draft_invoices-data-table/>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal 1 --}}
    <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        wire:ignore.self aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header ps-4 pe-4 border-0">
                    <h5 style="color:#19213D; font-size: 18px; font-weight: 600;">Edit Invoices
                        <span class="ms-2" style="font-size: 12px; font-style: italic; color: #6c757d;">
                            Saved configuration values selected by default
                        </span>
                    </h5>
                    <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24" height="24"
                        viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>
                </div>
                <div
                    class="modal-body d-flex justify-content-center align-items-center flex-col gap-3 pt-0 pb-4 ps-4 pe-4">
                    <div class="w-100 co-main-wrapper">
                        <div class="w-100 text-md-start text-center co-main-heading co-main-wrapper-2">
                            Payment Terms
                        </div>
                        <div
                            class="col-12 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col">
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
                                                <input style="cursor: pointer;" id="offer_net_terms_select"
                                                    class="form-check-input" type="radio" value="net-terms" {{
                                                    !$rainforestAndOatfi['oatfi'] ? 'disabled' : '' }}
                                                    name="payment_offer" wire:model="paymentOffer">
                                                <label for="offer_net_terms_select"
                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                    Offer Net Terms {!! !$rainforestAndOatfi['oatfi'] ? '<span
                                                        class="text-danger">(Not Enabled)</span>' : '' !!}
                                                </label>
                                            </div>
                                        </li>
                                        @if ($rainforestAndOatfi['direct_payment'])
                                        <li>
                                            <div class="form-check form-check-inline">
                                                <input style="cursor: pointer;" id="offer_direct_payment_select"
                                                    class="form-check-input" type="radio" value="direct-payment" {{
                                                    !$rainforestAndOatfi['rainforest'] ? 'disabled' : '' }}
                                                    name="payment_offer" wire:model="paymentOffer">
                                                <label for="offer_direct_payment_select"
                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                    Offer Direct payment {!! !$rainforestAndOatfi['rainforest'] ? '<span
                                                        class="text-danger">(Not Enabled)</span>' : '' !!}
                                                </label>
                                            </div>
                                        </li>
                                        @endif
                                        @if ($rainforestAndOatfi['rainforest'] && $rainforestAndOatfi['oatfi'])
                                        <li>
                                            <div class="form-check form-check-inline">
                                                <input style="cursor: pointer;"
                                                    id="offer_direct_payment_net_terms_select" class="form-check-input"
                                                    type="radio" value="both" name="payment_offer"
                                                    wire:model="paymentOffer">
                                                <label for="offer_direct_payment_net_terms_select"
                                                    style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                    Offer Direct payment/Net Terms
                                                </label>
                                            </div>
                                        </li>
                                        @endif
                                    </ul>
                                </div>

                            </div>

                            <div class="w-100">
                                <label style="font-size: 14px; font-weight: 600; color:#344054">
                                    Please select terms you want customer to opt for in financing:

                                </label>
                                <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">

                                    <li class="mx-md-3">
                                        <div class="form-check">
                                            <input id="30_days" style="cursor: pointer" class="form-check-input"
                                                type="checkbox" value="30" wire:model="selectedTerms.30">
                                            <label for="30_days"
                                                style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                                class="form-check-label">
                                                30 Days
                                            </label>
                                        </div>
                                    </li>

                                    <li class="mx-md-3">
                                        <div class="form-check">

                                            <input id="60_days" style="cursor: pointer" class="form-check-input"
                                                type="checkbox" value="60" wire:model="selectedTerms.60">
                                            <label for="60_days"
                                                style="font-size: 14px; font-weight: 500; color:#344054"
                                                class="form-check-label">
                                                60 Days
                                            </label>
                                        </div>
                                    </li>

                                    <li class="mx-md-3">
                                        <div class="form-check">
                                            <input id="90_days" style="cursor: pointer" class="form-check-input"
                                                type="checkbox" value="90" wire:model="selectedTerms.90">
                                            <label for="90_days"
                                                style="font-size: 14px; font-weight: 500; color:#344054"
                                                class="form-check-label">
                                                90 Days
                                            </label>
                                        </div>
                                    </li>
                                </ul>
                            </div>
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
                                    class="col-12 d-flex justify-content-md-between justify-content-center align-items-center flex-col">
                                    <div class="w-100">
                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                            Who will pay financing fees in case of direct payment:
                                        </label>
                                        <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">
                                            <li class="mx-md-3">
                                                <div class="form-check form-check-inline">
                                                    <input style="cursor: pointer;" id="direct_payment_fee_by_customer"
                                                        class="form-check-input" type="radio" value="customer"
                                                        wire:model="feePayer">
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
                                                        wire:model="feePayer">
                                                    <label for="direct_payment_fee_by_merchant"
                                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                        I Cover Fees
                                                    </label>
                                                </div>
                                            </li>
                                        </ul>
                                    </div>

                                    <div class="w-100">
                                        <label style="font-size: 14px; font-weight: 600; color:#344054">
                                            Please select financing fees you want to pay:
                                        </label>
                                        <ul class="list-unstyled d-flex flex-col flex-md-row p-0 m-0">

                                            <li class="mx-md-3">
                                                <div class="form-check">
                                                    <input style="cursor: pointer;" id="30_days_d"
                                                        class="form-check-input" type="radio" value="30"
                                                        wire:model="merchantTerms">
                                                    <label for="30_days_d"
                                                        style="cursor: pointer; font-size: 14px; font-weight: 500; color:#344054"
                                                        class="form-check-label">
                                                        30 Days
                                                    </label>
                                                </div>
                                            </li>

                                            <li class="mx-md-3">
                                                <div class="form-check">
                                                    <input style="cursor: pointer;" id="60_days_d"
                                                        class="form-check-input" type="radio" value="60"
                                                        wire:model="merchantTerms">
                                                    <label for="60_days_d"
                                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                        class="form-check-label">
                                                        60 Days
                                                    </label>
                                                </div>
                                            </li>

                                            <li class="mx-md-3">
                                                <div class="form-check">
                                                    <input style="cursor: pointer;" id="90_days_d"
                                                        class="form-check-input" type="radio" value="90"
                                                        wire:model="merchantTerms">
                                                    <label for="90_days_d"
                                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                        class="form-check-label">
                                                        90 Days
                                                    </label>
                                                </div>
                                            </li>
                                            @if ($user->is_none_allowed)
                                            <li class="mx-md-3">
                                                <div class="form-check">
                                                    <input style="cursor: pointer;" class="form-check-input"
                                                        type="radio" value="0" wire:model="merchantTerms">
                                                    <label
                                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054"
                                                        class="form-check-label">
                                                        None
                                                    </label>
                                                </div>
                                            </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- buttons --}}
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-end align-items-center flex-col flex-md-row gap-3">
                        <button wire:click="saveAndUpdate" class="invoice-reject-button col-md-auto col-12"
                            data-bs-dismiss="modal">
                            Save and Update
                        </button>
                        <button data-bs-target="#exampleModalToggle2" data-bs-toggle="modal" data-bs-dismiss="modal"
                            class="invoice-accept-button col-md-auto col-12">
                            Save and Send
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal 2 - Confirmation --}}
    <div class="modal fade" data-bs-backdrop="static" data-bs-keyboard="false" id="exampleModalToggle2"
        aria-hidden="true" aria-labelledby="exampleModalToggleLabel2" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header d-flex align-items-center flex-row justify-content-center">
                    <h5 class="text-start w-100 mt-2" style="color:#19213D; font-size: 18px; font-weight: 600;"
                        id="exampleModalToggleLabel2">Confirm Save and Send</h5>
                    <div>
                        <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24" height="24"
                            viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                </div>
                <div class="modal-body">
                    Are you sure you want to save and send?
                </div>
                <div class="modal-footer">
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-end align-items-center flex-col flex-md-row gap-3">
                        <button data-bs-dismiss="modal" class="invoice-reject-button col-md-auto col-12">
                            Cancel
                        </button>
                        <button wire:click="saveAndSend" data-bs-dismiss="modal"
                            class="invoice-accept-button col-md-auto col-12">
                            Save and Send
                        </button>
                    </div>
                    {{-- <button class="invoice-accept-button" data-bs-target="#staticBackdrop" data-bs-toggle="modal"
                        data-bs-dismiss="modal">Back to first</button> --}}
                </div>
            </div>
        </div>
    </div>

    {{-- Modal 3 - Confirmation --}}
    {{-- @if($isModalOpen)--}}
    <div class="modal fade" id="exampleModalToggle3" wire:ignore.self data-bs-backdrop="static" data-bs-keyboard="false"
        tabindex="-1" aria-labelledby="exampleModalToggleLabel3" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header d-flex align-items-center flex-row justify-content-center">
                    <h5 class="text-start w-100 mt-2" style="color:#19213D; font-size: 18px; font-weight: 600;"
                        id="exampleModalToggleLabel2">Confirm Send</h5>
                    <div>
                        <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24" height="24"
                            viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </div>
                </div>
                <div class="modal-body">
                    Are you sure you want to send that invoice?
                </div>
                <div class="modal-footer">
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-end align-items-center flex-col flex-md-row gap-3">
                        <button  aria-label="Close" data-bs-dismiss="modal"
                                 class="invoice-reject-button col-md-auto col-12">
                            Cancel
                        </button>
                        <button wire:click="saveAndSend" class="invoice-accept-button col-md-auto col-12">
                            Save and Send
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- @endif--}}


</div>
<script>
    document.addEventListener('livewire:initialized', () => {


        Livewire.on('openModal', () => {
            const modalId = '#staticBackdrop';
            const modal = document.querySelector(modalId);
            if (modal) {
                const bootstrapModal = new bootstrap.Modal(modal);
                bootstrapModal.show();
            }
        });



     window.selected_checkboxes = [];
    const selectAllCheckboxes = document.querySelectorAll('.select-all-checkbox');
    const individualCheckboxes = document.querySelectorAll('.individual-checkbox');

        Livewire.on('refresh_dom', (event) => {
            window.selected_checkboxes = [];
            const selectAllCheckboxes = document.querySelectorAll('.select-all-checkbox');
            const individualCheckboxes = document.querySelectorAll('.individual-checkbox');
            selectAllCheckboxes.forEach(checkbox => checkbox.checked = false);
            individualCheckboxes.forEach(checkbox => checkbox.checked = false);
        });

// Attach change event to all "select-all-checkbox" elements
    selectAllCheckboxes.forEach(selectAllCheckbox => {
        selectAllCheckbox.addEventListener('change', function () {
            const individualCheckboxes = document.querySelectorAll('.individual-checkbox');
            if (this.checked) {
                alert("It will only select all invoices displayed on this page.");

                individualCheckboxes.forEach(checkbox => checkbox.checked = false);
                selected_checkboxes = [];
                // Check all individual checkboxes
                individualCheckboxes.forEach(function (checkbox){
                    checkbox.checked = true;
                    selected_checkboxes.push(checkbox.value);
                });
            } else {
                // Uncheck all individual checkboxes
                selected_checkboxes = [];
                individualCheckboxes.forEach(checkbox => checkbox.checked = false);
            }

            console.log( selected_checkboxes);
        });
    });

       document.querySelectorAll('.individual-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', function () {
            if (this.checked) {
                selected_checkboxes.push(this.value);
            } else {
                selected_checkboxes = selected_checkboxes.filter(id => id !== this.value);
            }
            console.log(selected_checkboxes);
        });
    });

    document.querySelectorAll('.editBtn').forEach(btn => {
    btn.addEventListener('click', function () {
        try {
            Livewire.dispatch('updateSelectedInvoices',[selected_checkboxes]);

        } catch (error) {
            console.error('Error parsing JSON:', error.message);
        }
    });
});



    setInterval(() => {

       if(selected_checkboxes.length == 0){
           document.getElementById('edit-group-button').style.display = "none";

       }else{
           document.getElementById('edit-group-button').style.display = "";

       }
    }, 100);
})

function handleSendButtonClick(button) {
    const invoiceId = button.getAttribute('data-invoice-id');
    Livewire.dispatch('updateSelectedInvoice', [invoiceId]);

    const modalId = '#exampleModalToggle3';
    const modal = document.querySelector(modalId);
    if (modal) {
        const bootstrapModal = new bootstrap.Modal(modal);
        bootstrapModal.show();
    }
}
</script>
<script>
    document.addEventListener('livewire:init', () => {
        document.querySelector('.saveFilter').addEventListener('click', saveCurrentUrl);
        function saveCurrentUrl() {
            Livewire.dispatch('merchant_draft_invoice_save_filters', [window.location.href]);
        }
    });
</script>
