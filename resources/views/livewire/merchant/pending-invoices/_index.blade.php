<div>
    {!! generateBreadcrumb(
        [['name' => 'Invoices', 'url' => '#'], ['name' => 'Pending Invoices (Buyers)', 'url' => 'invoices.pending']],
        2,
    ) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2
                        style="font-size: 30px;
                    font-style: normal;
                    font-weight: 600;
                    color:#101828">
                        Pending Invoices (Buyers)
                    </h2>
                </div>
                <div class="d-flex w-100 justify-content-md-end justify-content-center align-items-center">
                    <a href="{{ route('invoices.add') }}" style="text-decoration: none" class="">
                        <button
                            style="border-radius: 8px;
                        border: 1px solid #FF007A;
                        background: #FF007A;
                        padding: 10px 14px;
                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                            class="d-flex justify-content-center align-items-center flex-row">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M11.6666 1.89063V5.33274C11.6666 5.79945 11.6666 6.03281 11.7574 6.21107C11.8373 6.36787 11.9648 6.49535 12.1216 6.57525C12.2999 6.66608 12.5332 6.66608 12.9999 6.66608H16.442M13.3333 10.8327H6.66659M13.3333 14.166H6.66659M8.33325 7.49935H6.66659M11.6666 1.66602H7.33325C5.93312 1.66602 5.23306 1.66602 4.69828 1.9385C4.22787 2.17818 3.84542 2.56063 3.60574 3.03104C3.33325 3.56582 3.33325 4.26588 3.33325 5.66602V14.3327C3.33325 15.7328 3.33325 16.4329 3.60574 16.9677C3.84542 17.4381 4.22787 17.8205 4.69828 18.0602C5.23306 18.3327 5.93312 18.3327 7.33325 18.3327H12.6666C14.0667 18.3327 14.7668 18.3327 15.3016 18.0602C15.772 17.8205 16.1544 17.4381 16.3941 16.9677C16.6666 16.4329 16.6666 15.7328 16.6666 14.3327V6.66602L11.6666 1.66602Z"
                                    stroke="white" stroke-width="1.66667" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                                Add New Invoices
                            </span>
                        </button>
                    </a>
                </div>
            </div>

            <div style="background: #F9FAFB"
                class="w-100 d-flex rounded mt-4 p-3 gap-3 justify-content-md-bwtween justify-content-center align-items-center flex-col flex-md-row">
                <div class="input-group fmxw-500">
                    <span class="input-group-text">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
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

                    {{-- <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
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
                {{--                                <select class="form-select fmxw-200 d-none d-md-inline" --}}
                {{--                                        aria-label="Message select example 2"> --}}
                {{--                                    <option selected="">All</option> --}}
                {{--                                    <option value="1">Active</option> --}}
                {{--                                    <option value="2">Inactive</option> --}}
                {{--                                    <option value="3">Pending</option> --}}
                {{--                                    <option value="3">Cancelled</option> --}}
                {{--                                </select> --}}
                <div class="w-100 d-flex justify-content-md-end justify-content-center align-items-center flex-row">
                    <button
                        class="invoice-reject-button col-md-auto col-12 d-flex gap-2 justify-content-center align-items-center flex-row"
                        type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasRight"
                        aria-controls="offcanvasRight">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                            fill="none">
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
                                                            id="fee_covered_by_seller_filter" class="form-check-input"
                                                            type="radio" wire:model="feePayer_filter"
                                                            value="merchant" name="fee_covered_filter_filter">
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
                                        <input type="date" class="form-control" id="from_date"
                                            wire:model="dateFrom" aria-describedby="from_date">
                                    </div>
                                    <div class="w-100">
                                        <label style="font-size: 14px; font-weight: 600; color:#344054"
                                            for="to_date">To:</label>
                                        <input type="date" class="form-control" id="to_date"
                                            wire:model="dateTo" aria-describedby="to_date">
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
                                                            class="form-check-input" type="radio"
                                                            value="direct-payment" name="order_by">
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

        <div class="card-body border-0 mt-0 pt-0 table-wrapper table-responsive">
            @include('layouts.includes.loader')
            <div class="col-12">
                <table class="table table-hover">
                    <thead style="background: #F9FAFB">
                        <tr>
                            <th style="color: #475467" class="border-gray-200">
                                @include('layouts.includes.table_sorting', [
                                    'text' => 'No.',
                                    'field' => 'id',
                                ])
                            </th>
                            <th style="color: #475467" class="border-gray-200">Harvv ID</th>
                            <th style="color: #475467" class="border-gray-200">Bill To</th>
                            <th style="color: #475467" class="border-gray-200">Issue Date</th>
                            <th style="color: #475467" class="border-gray-200">Due Date</th>
                            <th style="color: #475467" class="border-gray-200">Total</th>
                            <th style="color: #475467" class="border-gray-200">@include('layouts.includes.table_sorting', [
                                'text' => 'Status',
                                'field' => 'status',
                            ])</th>
                            <th style="color: #475467" class="border-gray-200">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            @php
                                $invoice_json = json_decode($invoice->json_data);
                            @endphp
                            <tr>
                                <td><a href="#" style="color: #475467" class="fw-bold">{{ $invoice['id'] }}</a>
                                </td>
                                <td><span style="color: #475467" class="fw-normal">{{ $invoice->harvv_linked_id }}</span></td>
                                <td>
                                    <span style="color: #475467" class="fw-normal">
                                        @if ($invoice->customer_company_id > 0)
                                            {{ $invoice->customer->first_name ?? '' }}
                                            {{ $invoice->customer->last_name ?? '' }}

                                            ({{ $invoice->customer_company->company_name ?? '' }})
                                        @else
                                            {{ $invoice->customer_email }}
                                        @endif
                                    </span>
                                </td>
                                <td><span style="color: #475467"
                                        class="fw-normal">{{ UsDateFormat($invoice['created_at']) }}</span></td>
                                <td><span style="color: #475467"
                                        class="fw-normal">{{ UsDateFormat($invoice_json->due_date) }}</span></td>
                                <td><span style="color: #475467"
                                        class="fw-normal">{{ formatCurrency($invoice_json->total) }}</span></td>
                                <td>
                                    {!! getSVStatusBadge($invoice->status) !!}
                                </td>
                                <td>

                                    @if ($invoice->status == 'pending')
                                        <a class="d-flex justify-content-start align-items-center"
                                            wire:click="cancelInvoice('{{ encrypt($invoice->id) }}')"
                                            href="javascript:void(0)">
                                            <svg class="ms-3" width="20" height="20" viewBox="0 0 20 20"
                                                fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path
                                                    d="M13.3333 5.0013V4.33464C13.3333 3.40121 13.3333 2.9345 13.1517 2.57798C12.9919 2.26438 12.7369 2.00941 12.4233 1.84962C12.0668 1.66797 11.6001 1.66797 10.6667 1.66797H9.33333C8.39991 1.66797 7.9332 1.66797 7.57668 1.84962C7.26308 2.00941 7.00811 2.26438 6.84832 2.57798C6.66667 2.9345 6.66667 3.40121 6.66667 4.33464V5.0013M8.33333 9.58464V13.7513M11.6667 9.58464V13.7513M2.5 5.0013H17.5M15.8333 5.0013V14.3346C15.8333 15.7348 15.8333 16.4348 15.5608 16.9696C15.3212 17.44 14.9387 17.8225 14.4683 18.0622C13.9335 18.3346 13.2335 18.3346 11.8333 18.3346H8.16667C6.76654 18.3346 6.06647 18.3346 5.53169 18.0622C5.06129 17.8225 4.67883 17.44 4.43915 16.9696C4.16667 16.4348 4.16667 15.7348 4.16667 14.3346V5.0013"
                                                    stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
                                                    stroke-linejoin="round" />
                                            </svg>
                                        </a>
                                    @endif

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
