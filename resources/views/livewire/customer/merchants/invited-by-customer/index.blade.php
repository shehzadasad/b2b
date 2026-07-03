<div>
    {!! generateBreadcrumb(
        [['name' => 'Invitations', 'url' => '#'], ['name' => 'Invited Sellers', 'url' => 'customer.merchants.invited']],
        2,
    ) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0 pb-0 mb-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2 class="c-card-header">
                        Invited Merchants
                    </h2>
                </div>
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

                </div>
                <div class="w-100 p-2 d-flex justify-content-md-end justify-content-center align-items-center flex-row">
                </div>
            </div>
        </div>

        <div class="card-body border-0 table-wrapper table-responsive">
            @include('layouts.includes.loader')
            <div class="col-12">
                <table class="table table-hover">
                    <thead style="background: #F9FAFB">
                        <tr>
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
                                'text' => 'Status',
                                'field' => 'status',
                            ])</th>
                            <th style="color: #475467" class="border-gray-200"> @include('layouts.includes.table_sorting', [
                                'text' => 'Invitation Date',
                                'field' => 'created_at',
                            ])</th>

                           <th style="color: #475467" class="border-gray-200">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($result as $row)
                            <tr>
                                <td><a href="#" style="color: #475467" class="fw-bold">{{ $row['id'] }}</a>
                                </td>
                                <td>
                                    <span style="color: #475467" class="fw-normal">{{ $row['first_name'] }}
                                        {{ $row['last_name'] }}
                                        @if (!empty($row['merchant_company_id']))
                                            ({{ $row->merchant_company ? $row->merchant_company->company_name : '' }})
                                        @endif

                                    </span>
                                </td>
                                <td><span style="color: #475467" class="fw-normal">{{ $row['email'] }}</span></td>
                                <td>
                                    <span style="color: #475467" class="fw-normal">{!! getSVStatusBadge($row['status']) !!}</span>
                                </td>
                                <td>
                                    <span style="color: #475467" class="fw-bold">
                                        {{ UsDateFormat($row['created_at']) }}
                                    </span>
                                </td>

                                <td>
                                    <div class="d-flex justify-content-center align-items-center flex-row">
                                    @if ($row->status == 'pending')
                                        <a class="ms-2 reject-button p-1"  wire:click="rejectInvite('{{ encrypt($row->id) }}')"
                                           href="javascript:void(0)">
                                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                                 xmlns="http://www.w3.org/2000/svg">
                                                <path d="M15 5L5 15M5 5L15 15" stroke="#344054"
                                                      stroke-width="1.66667" stroke-linecap="round"
                                                      stroke-linejoin="round" />
                                            </svg>
                                        </a>
                                    @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="row mt-4 ">
                <div class="col-12 d-flex justify-content-end">
                    {!! $result->links() !!}
                </div>
            </div>
        </div>
    </div>
</div>
