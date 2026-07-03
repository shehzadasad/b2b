<div>
    {!! generateBreadcrumb(
        [['name' => 'Merchants', 'url' => 'merchants.index'], ['name' => 'Merchants', 'url' => 'merchants.index']],
        2,
    ) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0 pb-0 mb-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2 class="c-card-header">
                        Merchants
                    </h2>
                </div>
                @if(isset($subscription->status) && $subscription->status=='ACTIVE')
                <div class="d-flex w-100 justify-content-md-end justify-content-center align-items-center">
                    <a href="{{ route('merchants.add') }}" style="text-decoration: none" class="">
                        <button class="c-card-button d-flex justify-content-center align-items-center flex-row">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M15.8334 17.5V12.5M13.3334 15H18.3334M10.0001 12.5H6.66675C5.11361 12.5 4.33704 12.5 3.72447 12.7537C2.90771 13.092 2.2588 13.741 1.92048 14.5577C1.66675 15.1703 1.66675 15.9469 1.66675 17.5M12.9167 2.7423C14.1383 3.23679 15.0001 4.43443 15.0001 5.83333C15.0001 7.23224 14.1383 8.42988 12.9167 8.92437M11.2501 5.83333C11.2501 7.67428 9.7577 9.16667 7.91675 9.16667C6.0758 9.16667 4.58341 7.67428 4.58341 5.83333C4.58341 3.99238 6.0758 2.5 7.91675 2.5C9.7577 2.5 11.2501 3.99238 11.2501 5.83333Z"
                                    stroke="white" stroke-width="1.66667" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span class="c-card-button-span">
                                Add New Merchannt
                            </span>
                        </button>
                    </a>
                </div>
                @endif
            </div>

            <div style="background: #F9FAFB"
                class="w-100 d-flex rounded mt-3 p-3 justify-content-md-bwtween justify-content-center align-items-center flex-col flex-md-row">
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
                        wire:key="searchusers" value="{{ $q }}" id="search"
                        placeholder="Search Merchants">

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
                <div class="w-100 p-2 d-flex justify-content-md-end justify-content-center align-items-center flex-row">

                    {{-- <div class="dropdown">
                    <button
                        style="padding: 10px 14px; border-radius: 8px; border: 1px solid #D0D5DD; background: #FFF; box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05)"
                        class="d-flex justify-content-center align-items-center flex-row dropdown-toggle"
                        type="button" id="dropdownMenuButton1" data-bs-toggle="dropdown" aria-expanded="false">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path d="M5 10H15M2.5 5H17.5M7.5 15H12.5" stroke="#344054" stroke-width="1.66667"
                                stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span style="margin-left:5px; color:#344054; font-weight:600; font-size:14px">
                                    Filter
                        </span>
                                </button>
                    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton1">
                        <li><a class="dropdown-item" href="#">Action</a></li>
                        <li><a class="dropdown-item" href="#">Another action</a></li>
                        <li><a class="dropdown-item" href="#">Something else here</a></li>
                    </ul>
                </div> --}}

                    {{-- <button
                    style="padding: 10px 14px; border-radius: 8px; border: 1px solid #D0D5DD; background: #FFF; box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05)"
                    class="d-flex justify-content-center align-items-center flex-row" wire:click="searchFn">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
                        <path d="M5 10H15M2.5 5H17.5M7.5 15H12.5" stroke="#344054" stroke-width="1.66667"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span style="margin-left:5px; color:#344054; font-weight:600; font-size:14px">
                        Filter
                    </span>
                </button> --}}
                    {{-- <button class="btn btn-lg px-3 btn-outline-secondary ms-3" wire:click="resetSearchFn">Reset
                </button> --}}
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
                            <th style="color: #475467" class="border-gray-200">@include('layouts.includes.table_sorting', [
                                'text' => 'Name',
                                'field' => 'first_name',
                            ])</th>
                            <th style="color: #475467" class="border-gray-200"> @include('layouts.includes.table_sorting', [
                                'text' => 'Email',
                                'field' => 'email',
                            ])</th>
                            <th style="color: #475467" class="border-gray-200"> @include('layouts.includes.table_sorting', [
                                'text' => 'REGISTRATION DATE',
                                'field' => 'created_at',
                            ])</th>
                            <th style="color: #475467" class="border-gray-200">Last Purchased Date</th>
                            {{-- <th style="color: #475467" class="border-gray-200">Action</th> --}}
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($merchants as $merchant)
                            <tr>
                                <td><a href="#" style="color: #475467" class="fw-bold">{{ $merchant['id'] }}</a>
                                </td>
                                <td>
                                    <span style="color: #475467" class="fw-normal">{{ $merchant['first_name'] }}
                                        {{ $merchant['last_name'] }}
                                        ({{ $merchant->company() ? $merchant->company()->company_name : '' }})
                                    </span>
                                </td>
                                <td><span style="color: #475467" class="fw-normal">{{ $merchant['email'] }}</span></td>
                                <td>
                                    <span style="color: #475467" class="fw-bold">
                                        {{ UsDateFormat($merchant['created_at']) }}
                                    </span>
                                </td>
                                <td>
                                    -
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="row mt-4 ">
                <div class="col-12 d-flex justify-content-end">
                    {!! $merchants->links() !!}
                </div>
            </div>
        </div>
    </div>
</div>
