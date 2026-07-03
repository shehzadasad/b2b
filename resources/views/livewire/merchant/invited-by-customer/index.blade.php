<div>
    {!! generateBreadcrumb(
        [
            ['name' => 'Invitations', 'url' => '#'],
            ['name' => 'Invited By Customer', 'url' => 'merchants.invited.by.customer'],
        ],
        2,
    ) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0 pb-0 mb-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2 class="c-card-header">
                        Invited By Customer
                    </h2>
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
                        placeholder="Search Invite">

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
                                #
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
                        @foreach ($result as $key => $row)
                            <tr>
                                <td><a href="#" style="color: #475467" class="fw-bold">{{ $key + 1 }}</a>
                                </td>
                                <td>
                                    <span style="color: #475467"
                                        class="fw-normal">{{ $row->customer->first_name ?? '' }}
                                        {{ $row->customer->last_name ?? '' }}
                                        @if (!empty($row->customer_company))
                                            ({{ $row->customer_company ? $row->customer_company->company_name : '' }})
                                        @endif

                                    </span>
                                </td>
                                <td><span style="color: #475467"
                                        class="fw-normal">{{ $row->customer->email ?? '' }}</span></td>
                                <td>
                                    <span style="color: #475467" class="fw-normal">{!! getSVStatusBadge($row['status']) !!}</span>
                                </td>
                                <td>
                                    <span style="color: #475467" class="fw-bold">
                                        {{ UsDateFormat($row['created_at']) }}
                                    </span>
                                </td>
                                <td>
                                    @if ($row->status == 'pending')
                                        <a href="javascript:void(0)"
                                            wire:click="rejectInvite('{{ $row->invite_token }}')"
                                            class="btn btn-sm btn-danger">Reject</a>
                                        <a href="javascript:void(0)"
                                            wire:click="acceptInvite('{{ $row->invite_token }}')"
                                            class="btn btn-sm btn-primary">Accept</a>
                                    @endif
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
