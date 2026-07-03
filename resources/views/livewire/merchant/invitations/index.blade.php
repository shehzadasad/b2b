<div>
    {!! generateBreadcrumb(
        [['name' => 'Invitations', 'url' => '#'], ['name' => 'Invited Buyers', 'url' => 'merchant.invitations']],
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
                        Invited Buyers
                    </h2>
                </div>

            </div>

            <div style="background: #F9FAFB"
                class="w-100 d-flex rounded mt-4 p-3 justify-content-md-bwtween justify-content-center align-items-center flex-col flex-md-row">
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
                        wire:key="searchusers" value="{{ $q }}" id="search" placeholder="Search Invite">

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
                        <tr>
                            <th style="color: #475467" class="border-gray-200">
                                #
                            </th>
                            <th style="color: #475467" class="border-gray-200">To</th>
                            <th style="color: #475467" class="border-gray-200">
                                @include('layouts.includes.table_sorting', [
                                    'text' => 'Date',
                                    'field' => 'created_at',
                                ])
                            </th>
                            <th style="color: #475467" class="border-gray-200">
                                @include('layouts.includes.table_sorting', [
                                    'text' => 'Status',
                                    'field' => 'status',
                                ])
                            </th>
                            <th style="color: #475467" class="border-gray-200">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invites as $key => $invite)
                            <tr>

                                <td><a href="#" style="color: #475467" class="fw-bold">{{ $key + 1 }}</a>
                                </td>
                                <td><span style="color: #475467" class="fw-normal">
                                        {{ $invite->email ?? '' }}
                                    </span>
                                </td>
                                <td><span style="color: #475467"
                                        class="fw-normal">{{ UsDateFormat($invite['created_at']) }}</span></td>
                                <td>
                                    {!! getSVStatusBadge($invite['status']) !!}
                                </td>
                                <td>
                                    @if ($invite['status'] != 'accepted' && $invite['status'] != 'rejected')
                                        <a href="javascript:void(0)"
                                            style="color:#0BA5EC;
                                            font-size: 14px; font-weight: 600; "
                                            class=""
                                            wire:click="resendInviteFn('{{ encrypt($invite->id) }}')">Request New
                                            Invite</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                </table>
            </div>
            <div class="row mt-4 ">
                <div class="col-12 d-flex justify-content-end">
                    {!! $invites->links() !!}
                </div>
            </div>
        </div>

    </div>
</div>
