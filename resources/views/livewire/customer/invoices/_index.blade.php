<div>
    {!! generateBreadcrumb(
    [
    ['name' => 'Invoices', 'url' => 'customer.invoices.index'],
    ['name' => 'Invoices', 'url' => 'customer.invoices.index'],
    ],
    2,
    ) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0 pb-0 mb-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2 class="c-card-header">
                        Invoices
                    </h2>
                </div>
                {{-- <div class="d-flex w-100 justify-content-md-end justify-content-center align-items-center">
                    <a href="{{ route('customer.invoices.add') }}" style="text-decoration: none" class="">
                        <button class="c-card-button d-flex justify-content-center align-items-center flex-row">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M11.6663 1.89136V5.33348C11.6663 5.80018 11.6663 6.03354 11.7572 6.2118C11.8371 6.3686 11.9645 6.49609 12.1213 6.57598C12.2996 6.66681 12.533 6.66681 12.9997 6.66681H16.4418M13.333 10.8334H6.66634M13.333 14.1667H6.66634M8.33301 7.50008H6.66634M11.6663 1.66675H7.33301C5.93288 1.66675 5.23281 1.66675 4.69803 1.93923C4.22763 2.17892 3.84517 2.56137 3.60549 3.03177C3.33301 3.56655 3.33301 4.26662 3.33301 5.66675V14.3334C3.33301 15.7335 3.33301 16.4336 3.60549 16.9684C3.84517 17.4388 4.22763 17.8212 4.69803 18.0609C5.23281 18.3334 5.93288 18.3334 7.33301 18.3334H12.6663C14.0665 18.3334 14.7665 18.3334 15.3013 18.0609C15.7717 17.8212 16.1542 17.4388 16.3939 16.9684C16.6663 16.4336 16.6663 15.7335 16.6663 14.3334V6.66675L11.6663 1.66675Z"
                                    stroke="white" stroke-width="1.66667" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="c-card-button-span">
                                Add New Invoices
                            </span>
                        </button>
                    </a>
                </div> --}}
            </div>

            <div style="background: #F9FAFB"
                class="w-100 d-flex rounded mt-3 p-3 gap-3 justify-content-md-bwtween justify-content-center align-items-center flex-col flex-md-row">
                <div class="input-group fmxw-500">
                    <span class="input-group-text">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M17.5 17.5L14.5834 14.5833M16.6667 9.58333C16.6667 13.4954 13.4954 16.6667 9.58333 16.6667C5.67132 16.6667 2.5 13.4954 2.5 9.58333C2.5 5.67132 5.67132 2.5 9.58333 2.5C13.4954 2.5 16.6667 5.67132 16.6667 9.58333Z"
                                stroke="#667085" stroke-width="1.66667" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </span>
                    <label for="search">
                    </label>
                    <input type="text" class="form-control br-left-0" wire:model.live.debounce.3000ms="q"
                        wire:key="searchusers" value="{{ $q }}" id="search" placeholder="Search Invoice">

                    {{-- <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M5 10H15M2.5 5H17.5M7.5 15H12.5" stroke="#344054" stroke-width="1.66667"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg> --}}
                    {{-- <button
                        style="border-radius: 0px 0.5rem 0.5rem 0px; padding: 10px 14px; border: 1px solid #D0D5DD; background: #FFF; box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05)"
                        class="d-flex justify-content-center align-items-center flex-row" wire:click="searchFn">
                        <span style="color:#344054; font-weight:600; font-size:14px">
                            Search
                        </span>
                    </button> --}}
                </div>
                {{-- <select class="form-select fmxw-200 d-none d-md-inline" --}} {{--
                    aria-label="Message select example 2"> --}}
                    {{-- <option selected="">All</option> --}}
                    {{-- <option value="1">Active</option> --}}
                    {{-- <option value="2">Inactive</option> --}}
                    {{-- <option value="3">Pending</option> --}}
                    {{-- <option value="3">Cancelled</option> --}}
                    {{-- </select> --}}
                <div class="w-100 d-flex justify-content-md-end justify-content-center align-items-center flex-row">
                    <button
                        class="invoice-reject-button col-md-auto col-12 d-flex gap-2 justify-content-center align-items-center flex-row"
                        type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasRight"
                        aria-controls="offcanvasRight">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M5 10H15M2.5 5H17.5M7.5 15H12.5" stroke="#344054" stroke-width="1.66667"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <div>
                            Filters
                        </div>
                    </button>
                    {{-- Offcanvas --}}
                    <form class="offcanvas offcanvas-end" wire:submit="applyFilters" tabindex="-1" id="offcanvasRight"
                        aria-labelledby="offcanvasRightLabel">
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
                                                            id="offer_net_terms_select_filter" class="form-check-input"
                                                            type="radio" value="net-terms"
                                                            wire:model="paymentOffer_filter"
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
                                                            wire:model="paymentOffer_filter" value="direct-payment"
                                                            name="payment_offer_filter">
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
                                                        <label for="offer_direct_payment_net_terms_select_filter"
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
                                                        wire:model="selectedTerms_filter.30" class="form-check-input"
                                                        type="checkbox" value="30">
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
                                                        wire:model="selectedTerms_filter.60" class="form-check-input"
                                                        type="checkbox" value="60">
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

                            {{-- Filter Section --}}
                            <div class="w-100 co-main-wrapper">
                                <div class="w-100 text-start co-main-heading co-main-wrapper-2">
                                    Invoice Status
                                </div>
                                <div
                                    class="col-12 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col">
                                    <div class="w-100">
                                        <ul class="list-unstyled d-flex flex-col p-0 m-0">
                                            @foreach ([
                                            'open_not_viewed' => 'Open (Not Viewed)',
                                            'rejected' => 'Rejected',
                                            'open_viewed' => 'Open (Viewed)',
                                            'paid_net_term' => 'Paid (Net Term)',
                                            'paid_direct_payment' => 'Paid (Direct Payment)',
                                            ] as $key => $label)
                                            <li>
                                                <div class="form-check">
                                                    <input id="status_{{ Str::slug($key) }}" style="cursor: pointer"
                                                        class="form-check-input" type="checkbox" value="{{ $key }}"
                                                        wire:model="status_filter.{{ $key }}">
                                                    <label for="status_{{ Str::slug($key) }}"
                                                        style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                                        class="form-check-label">
                                                        {{ $label }}
                                                    </label>
                                                </div>
                                            </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            {{-- Filter Section --}}
                            {{-- <div class="w-100 co-main-wrapper">
                                <div class="w-100 text-start co-main-heading co-main-wrapper-2">
                                    Funding Status
                                </div>
                                <div
                                    class="col-12 co-main-content-wrapper d-flex justify-content-center align-items-center flex-col">
                                    <div class="w-100">
                                        <ul class="list-unstyled d-flex flex-col p-0 m-0">
                                            @foreach ([
                                            'emptyna' => 'Empty/NA',
                                            'payout_processing' => 'Payout Processing',
                                            'processing' => 'Processing',
                                            'settled' => 'Settled',
                                            ] as $key => $label)
                                            <li>
                                                <div class="form-check">
                                                    <input id="status_{{ Str::slug($key) }}" style="cursor: pointer"
                                                        class="form-check-input" type="checkbox" value="{{ $key }}"
                                                        wire:model="status_filter.{{ $key }}">
                                                    <label for="status_{{ Str::slug($key) }}"
                                                        style="font-size: 14px; font-weight: 500; color:#344054; cursor: pointer"
                                                        class="form-check-label">
                                                        {{ $label }}
                                                    </label>
                                                </div>
                                            </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            </div> --}}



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
                                                        wire:model="merchantTerms_filter.30" type="checkbox" value="30">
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
                                                        wire:model="merchantTerms_filter.60" type="checkbox" value="60">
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
                                                        style="cursor: pointer" class="form-check-input" type="checkbox"
                                                        value="90" wire:model="merchantTerms_filter.90">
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
                                                            id="fee_covered_by_customer_filter" class="form-check-input"
                                                            type="radio" wire:model="feePayer_filter" value="customer"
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
                                                            id="fee_covered_by_seller_filter" class="form-check-input"
                                                            type="radio" wire:model="feePayer_filter" value="merchant"
                                                            name="fee_covered_filter_filter">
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
                                            for="from_date">From:</label>
                                        <input type="date" class="form-control" id="from_date" wire:model="dateFrom"
                                            aria-describedby="from_date">
                                    </div>
                                    <div class="w-100">
                                        <label style="font-size: 14px; font-weight: 600; color:#344054"
                                            for="to_date">To:</label>
                                        <input type="date" class="form-control" id="to_date" wire:model="dateTo"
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
                                                            class="form-check-input" type="radio" value="net-terms"
                                                            name="order_by">
                                                        <label for="ob_ascending"
                                                            style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                            Ascending
                                                        </label>
                                                    </div>
                                                </li>
                                                <li>
                                                    <div class="form-check form-check-inline">
                                                        <input style="cursor: pointer;" id="ob_decending"
                                                            class="form-check-input" type="radio" value="direct-payment"
                                                            name="order_by">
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
                        <div class="offcanvas-header gap-2 d-flex justify-content-center align-items-center flex-col">
                            {{-- Apply Button --}}
                            <button class="w-100 invoice-accept-button" data-bs-dismiss="offcanvas" type="submit">
                                Apply
                            </button>

                            {{-- Clear Filter --}}
                            <button class="w-100 invoice-reject-button" wire:click="clearFilters"
                                data-bs-dismiss="offcanvas">
                                Clear Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="card-body border-0 table-wrapper table-responsive">
            @include('layouts.includes.loader')
            <div class="col-12">
                <table class="table table-hover">
                    <thead style="background: #F9FAFB">
                        <tr class="border-bottom">
                            <th style="color: #475467" class="border-gray-200">
                                @include('layouts.includes.table_sorting', [
                                'text' => '#',
                                'field' => 'id',
                                ])
                            </th>
                            <th style="color: #475467" class="border-gray-200">Harvv ID</th>
                            <th style="color: #475467" class="border-gray-200">Bill From</th>
                            <th style="color: #475467" class="border-gray-200">Issue Date</th>
                            <th style="color: #475467" class="border-gray-200">Due Date</th>
                            <th style="color: #475467" class="border-gray-200">Total</th>
                            <th style="color: #475467" class="border-gray-200">Status</th>
                            <th style="color: #475467" class="border-gray-200 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                        <tr style="cursor: pointer"
                            onclick="window.location.href='{{ route('customer.invoices.detail', [encrypt($invoice['id'])]) }}'">
                            <td><a href="#" style="color: #475467" class="fw-bold">{{ $invoice['id'] }}</a>
                            </td>
                            <td><span style="color: #475467" class="fw-normal">{{ $invoice->harvv_linked_id }}</span>
                            </td>
                            <td>
                                <span style="color: #475467" class="fw-normal">{{ $invoice->merchant->first_name }}
                                    {{ $invoice->merchant->last_name }}

                                    ({{ $invoice->merchant_company->company_name ?? '' }})
                                </span>
                            </td>
                            <td><span style="color: #475467" class="fw-normal">{{ UsDateFormat($invoice['created_at'])
                                    }}</span></td>
                            <td><span style="color: #475467" class="fw-normal">
                                    @if ($invoice->oatfi_invoice_loan)
                                    {{ UsDateFormat($invoice->oatfi_invoice_loan->dueDate) }}
                                    @else
                                    {{ UsDateFormat($invoice['due_date']) }}
                                    @endif


                                </span>
                            </td>
                            <td><span style="color: #475467" class="fw-bold">
                                    @php

                                    $subtotalPrice = $invoice->items->sum(function ($item) {
                                    return $item->qty * $item->price;
                                    });

                                    foreach ($invoice->invoice_fee_config as $inv_conf) {
                                    if (
                                    $inv_conf->type ==
                                    \App\Models\InvoiceOatfiFeeConfiguration::TYPE['discount']
                                    ) {
                                    $subtotalPrice = $subtotalPrice - $inv_conf->amount;
                                    }

                                    if (
                                    $inv_conf->type ==
                                    \App\Models\InvoiceOatfiFeeConfiguration::TYPE['tax']
                                    ) {
                                    $subtotalPrice = $subtotalPrice + $inv_conf->amount;
                                    }
                                    if (
                                    $inv_conf->type ==
                                    \App\Models\InvoiceOatfiFeeConfiguration::TYPE['product_tax']
                                    ) {
                                    $subtotalPrice = $subtotalPrice + $inv_conf->amount;
                                    }

                                    if (
                                    $inv_conf->type ==
                                    \App\Models\InvoiceOatfiFeeConfiguration::TYPE['customer_loan_fee']
                                    ) {
                                    $subtotalPrice = $subtotalPrice + $inv_conf->amount;
                                    }
                                    }

                                    echo formatCurrency($subtotalPrice);

                                    @endphp
                                </span>
                            </td>
                            <td>
                                {!! getSVStatusBadge($invoice['customer_status']) !!}
                            </td>
                            <td>
                                <a class="d-flex justify-content-center align-items-center"
                                    href="{{ route('customer.invoices.detail', [encrypt($invoice['id'])]) }}">
                                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path
                                            d="M2.01677 10.5937C1.90328 10.414 1.84654 10.3241 1.81477 10.1855C1.79091 10.0814 1.79091 9.91727 1.81477 9.81317C1.84654 9.67458 1.90328 9.58473 2.01677 9.40503C2.95461 7.92005 5.74617 4.16602 10.0003 4.16602C14.2545 4.16602 17.0461 7.92005 17.9839 9.40503C18.0974 9.58473 18.1541 9.67458 18.1859 9.81317C18.2098 9.91727 18.2098 10.0814 18.1859 10.1855C18.1541 10.3241 18.0974 10.414 17.9839 10.5937C17.0461 12.0786 14.2545 15.8327 10.0003 15.8327C5.74617 15.8327 2.95461 12.0786 2.01677 10.5937Z"
                                            stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                        <path
                                            d="M10.0003 12.4993C11.381 12.4993 12.5003 11.3801 12.5003 9.99935C12.5003 8.61864 11.381 7.49935 10.0003 7.49935C8.61962 7.49935 7.50034 8.61864 7.50034 9.99935C7.50034 11.3801 8.61962 12.4993 10.0003 12.4993Z"
                                            stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>

                </table>
            </div>
            <div class="row mt-4 ">
                <div class="col-12 d-flex justify-content-end">
                    {!! $invoices->links() !!}
                </div>
            </div>
        </div>

    </div>
</div>
