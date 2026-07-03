<div class="w-100">
    <div class="w-100">
        <div style="background: #F9FAFB"
            class="w-100 d-flex rounded mt-3 p-3 justify-content-md-bwtween justify-content-center align-items-center flex-col flex-md-row">
            <div class="input-group fmxw-500">
                <span class="input-group-text">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M17.5 17.5L14.5834 14.5833M16.6667 9.58333C16.6667 13.4954 13.4954 16.6667 9.58333 16.6667C5.67132 16.6667 2.5 13.4954 2.5 9.58333C2.5 5.67132 5.67132 2.5 9.58333 2.5C13.4954 2.5 16.6667 5.67132 16.6667 9.58333Z"
                            stroke="#667085" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
                <label for="search">
                </label>
                <input type="text" class="form-control br-left-0" wire:model.live.debounce.1000ms="search" id="search"
                    placeholder="Search Invoice">

            </div>

            <div class="w-100 p-2 d-flex justify-content-md-end justify-content-center align-items-center flex-row">


            </div>
        </div>

        <div class="mt-3 w-100">
            {{-- @include('layouts.includes.loader') --}}
            <div class="row">
                <div class="col-12">
                    <div class="shadow rounded-2 p-2 table-responsive">
                        <table class="table border-0 table-borderless">
                            <thead style="background: #F9FAFB">
                                <tr class="border-bottom">
                                    <th class="ct-table-th-normal">
                                        NO.
                                    </th>
                                    <th class="ct-table-th-normal">
                                        ODOO ID
                                    </th>
                                    <th class="ct-table-th-normal">
                                        NAME
                                    </th>
                                    <th class="ct-table-th-normal">
                                        STATUS
                                    </th>
                                    <th class="ct-table-th-normal">
                                        CREATION DATE
                                    </th>
                                    <th class="ct-table-th-normal">
                                        DUE DATE
                                    </th>
                                    <th class="ct-table-th-normal">
                                        TOTAL AMOUNT
                                    </th>
                                    <th class="ct-table-th-normal">
                                        CUSTOMER INFO
                                    </th>
                                    <th class="ct-table-th-normal">
                                        ACTIONS
                                    </th>
                                </tr>
                            </thead>
                            @if($invoices)
                            <tbody>

                                @foreach($invoices as $key=>$inv)
                                @php

                                $decodedData = json_decode($inv['json_data'], true);
                                @endphp
                                <tr class="border-bottom">
                                    <td class="ct-table-td-normal">
                                        {{$key+1}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{$inv['odoo_invoice_id']}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        @if(isset($decodedData['name']))
                                        {{ $decodedData['name'] }}
                                        @endif
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{@$decodedData['state'] ?? ''}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{ UsDateFormat($decodedData['create_date'] ?? '') }}
                                    </td>

                                    <td class="ct-table-td-normal">
                                        {{ UsDateFormat($inv['due_date'] ?? '') }}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{$inv['currency'] ?? ''}} {{$inv['total_amount'] ?? ''}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{$inv['customer_name'] ?? ''}} - {{$inv['customer_email'] ?? ''}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        <a class="d-flex justify-content-center align-items-center" href="#">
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
                            @endif
                        </table>
                        @if($invoices)
                        <div class="my-3">
                            {!! $invoices->links() !!}
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>