<div class="w-100">
    <div class="w-100">
        <div style="background: #F9FAFB" class="w-100 d-flex rounded mt-3 p-3 justify-content-start align-items-center">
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
                    placeholder="Search Customer">
            </div>
        </div>

        <div class="mt-3 w-100">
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
                                        QUICKBOOKS ID
                                    </th>
                                    <th class="ct-table-th-normal">
                                        NAME
                                    </th>
                                    <th class="ct-table-th-normal">
                                        EMAIL
                                    </th>
                                    <th class="ct-table-th-normal">
                                        PHONE
                                    </th>
                                    <th class="ct-table-th-normal">
                                        COMPANY NAME 
                                    </th>
                                </tr>
                            </thead>
                            @if($customers)
                            <tbody>

                                @foreach($customers as $key=>$inv)
                                @php

                                $decodedData = json_decode($inv['json_response'], true);
                                @endphp
                                <tr class="border-bottom">
                                    <td class="ct-table-td-normal">
                                        {{$key+1}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{$inv['qb_customer_id']}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{$inv['full_name']}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{$inv['email']}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{$inv['phone']}}
                                    </td>
                                    <td class="ct-table-td-normal">
                                        {{$inv['company_name']}}
                                    </td>
                                </tr>
                                @endforeach

                            </tbody>
                            @endif
                          
                        </table>
                        @if($customers)
                        <div class="my-3">
                            {!! $customers->links() !!}
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>