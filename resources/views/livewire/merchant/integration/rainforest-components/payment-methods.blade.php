<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Log;
use App\Models\OdooUserConfiguration;

new #[Layout('layouts.app')] class extends Component {

}; ?>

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
                {{-- <input type="text" class="form-control br-left-0" wire:model.live.debounce.3000ms="q"
                    wire:key="searchusers" value="{{ $q }}" id="search" placeholder="Search Invoice"> --}}
                <input type="text" class="form-control br-left-0" id="search" placeholder="Search Account">
            </div>

            <div class="w-100 p-2 d-flex justify-content-md-end justify-content-center align-items-center flex-row">


            </div>
        </div>

        <div class="mt-3 w-100">
            @include('layouts.includes.loader')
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
                                        Institution Name
                                    </th>
                                    <th class="ct-table-th-normal">
                                        ACCOUNT NUMBER
                                    </th>
                                    <th class="ct-table-th-normal">
                                        ROUUTING NUMBER
                                    </th>
                                    <th class="ct-table-th-normal">

                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-bottom">
                                    <td class="ct-table-td-normal">
                                        1
                                    </td>
                                    <td class="ct-table-td-normal">
                                        First National Bank
                                    </td>
                                    <td class="ct-table-td-normal">
                                        123456789
                                    </td>
                                    <td class="ct-table-td-normal">
                                        987654321
                                    </td>
                                    <td
                                        class="ct-table-td-normal d-flex justify-content-start align-items-center gap-3 flex-row">
                                        <button data-bs-toggle="modal" data-bs-target="#staticBackdrop"
                                            class="d-flex justify-content-center align-items-center">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                                viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_5399_59645)">
                                                    <path
                                                        d="M9.16699 3.3332H5.66699C4.26686 3.3332 3.5668 3.3332 3.03202 3.60568C2.56161 3.84536 2.17916 4.22782 1.93948 4.69822C1.66699 5.233 1.66699 5.93307 1.66699 7.3332V14.3332C1.66699 15.7333 1.66699 16.4334 1.93948 16.9682C2.17916 17.4386 2.56161 17.821 3.03202 18.0607C3.5668 18.3332 4.26686 18.3332 5.66699 18.3332H12.667C14.0671 18.3332 14.7672 18.3332 15.302 18.0607C15.7724 17.821 16.1548 17.4386 16.3945 16.9682C16.667 16.4334 16.667 15.7333 16.667 14.3332V10.8332M6.66697 13.3332H8.06242C8.47007 13.3332 8.6739 13.3332 8.86571 13.2871C9.03577 13.2463 9.19835 13.179 9.34747 13.0876C9.51566 12.9845 9.65979 12.8404 9.94804 12.5521L17.917 4.5832C18.6073 3.89284 18.6073 2.77355 17.917 2.0832C17.2266 1.39284 16.1073 1.39284 15.417 2.0832L7.44802 10.0521C7.15977 10.3404 7.01564 10.4845 6.91257 10.6527C6.82119 10.8018 6.75385 10.9644 6.71302 11.1345C6.66697 11.3263 6.66697 11.5301 6.66697 11.9378V13.3332Z"
                                                        stroke="#475467" stroke-width="1.66667" stroke-linecap="round"
                                                        stroke-linejoin="round" />
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_5399_59645">
                                                        <rect width="20" height="20" fill="white" />
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </button>
                                        {!! getSVStatusBadge('Selected default') !!}
                                    </td>
                                </tr>
                                <tr class="border-bottom">
                                    <td class="ct-table-td-normal">
                                        2
                                    </td>
                                    <td class="ct-table-td-normal">
                                        First National Bank
                                    </td>
                                    <td class="ct-table-td-normal">
                                        123456789
                                    </td>
                                    <td class="ct-table-td-normal">
                                        987654321
                                    </td>
                                    <td
                                        class="ct-table-td-normal d-flex justify-content-start align-items-center gap-3 flex-row">
                                        <button data-bs-toggle="modal" data-bs-target="#staticBackdrop"
                                            class="d-flex justify-content-center align-items-center">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                                viewBox="0 0 20 20" fill="none">
                                                <g clip-path="url(#clip0_5399_59645)">
                                                    <path
                                                        d="M9.16699 3.3332H5.66699C4.26686 3.3332 3.5668 3.3332 3.03202 3.60568C2.56161 3.84536 2.17916 4.22782 1.93948 4.69822C1.66699 5.233 1.66699 5.93307 1.66699 7.3332V14.3332C1.66699 15.7333 1.66699 16.4334 1.93948 16.9682C2.17916 17.4386 2.56161 17.821 3.03202 18.0607C3.5668 18.3332 4.26686 18.3332 5.66699 18.3332H12.667C14.0671 18.3332 14.7672 18.3332 15.302 18.0607C15.7724 17.821 16.1548 17.4386 16.3945 16.9682C16.667 16.4334 16.667 15.7333 16.667 14.3332V10.8332M6.66697 13.3332H8.06242C8.47007 13.3332 8.6739 13.3332 8.86571 13.2871C9.03577 13.2463 9.19835 13.179 9.34747 13.0876C9.51566 12.9845 9.65979 12.8404 9.94804 12.5521L17.917 4.5832C18.6073 3.89284 18.6073 2.77355 17.917 2.0832C17.2266 1.39284 16.1073 1.39284 15.417 2.0832L7.44802 10.0521C7.15977 10.3404 7.01564 10.4845 6.91257 10.6527C6.82119 10.8018 6.75385 10.9644 6.71302 11.1345C6.66697 11.3263 6.66697 11.5301 6.66697 11.9378V13.3332Z"
                                                        stroke="#475467" stroke-width="1.66667" stroke-linecap="round"
                                                        stroke-linejoin="round" />
                                                </g>
                                                <defs>
                                                    <clipPath id="clip0_5399_59645">
                                                        <rect width="20" height="20" fill="white" />
                                                    </clipPath>
                                                </defs>
                                            </svg>
                                        </button>
                                        <a href="#" class="custom-mark-default">
                                            Mark Default
                                        </a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal --}}

    <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1"
        aria-labelledby="staticBackdropLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            {{-- <div class="modal-content">
                <div class="modal-header ps-4 pe-4 border-0">
                    <h5 style="color:#19213D;
                         font-size: 18px;
                         font-weight: 600;" class="">Detail Loan Offer</h5>
                    <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24" height="24"
                        viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>
                </div>
                <div class="modal-body pt-0 pb-4 ps-4 pe-4">
                    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                        Hello
                    </div>
                </div>
            </div> --}}
            <div class="modal-content">
                <div class="modal-header">
                    <h5 style="color:#19213D;
                  font-size: 18px;
                  font-weight: 600;" class="modal-title">Update Details</h5>
                    <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer" width="24" height="24"
                        viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>
                </div>
                <div class="modal-body">
                    <div class="w-100 d-flex justify-content-start align-items-center flex-col">
                        <div class="w-100 form-label text-start">
                            Account Number:
                        </div>
                        <div class="w-100 text-start">
                            {!! textInputWithoutlabel('account number', 'account_number', $required = true, $placeholder
                            = null, 'text') !!}
                        </div>
                    </div>
                    <div class="w-100 mt-3 d-flex justify-content-start align-items-center flex-col">
                        <div class="w-100 form-label text-start">
                            Routing Number:
                        </div>
                        <div class="w-100 text-start">
                            {!! textInputWithoutlabel('routing number', 'routing', $required = true, $placeholder
                            = null, 'text') !!}
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="invoice-reject-button" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="invoice-accept-button">Update</button>
                </div>
            </div>
        </div>
    </div>
</div>