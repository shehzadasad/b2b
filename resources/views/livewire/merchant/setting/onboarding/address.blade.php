<?php

use Livewire\Volt\Component;

new class extends Component {
    public $address_info;

    public $company;
    public $user;
    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();

        $this->address_info = \App\Models\UserAddress::where('company_id', $this->company->id)->first();
    }
}; ?>

<div>
    <div class="card border-0 shadow mt-3">
        <div class="card-header">
            <div class="d-flex justify-content-md-start justify-content-center flex-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2 style="color:#101828;
                font-size: 18px;
                font-weight: 600;">
                        Address Information
                    </h2>
                </div>
            </div>
        </div>

        <div class="card-body d-flex justify-content-start align-items-center gap-3 flex-wrap">
            {{-- <table class="table table-hover content-center ">
                <thead>
                    <tr class="">
                        <th>Address</th>
                        <th>City</th>
                        <th>State</th>
                        <th>Zip</th>
                        <th>Country</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($address_info)
                        <tr>
                            <td>{{ $address_info->short_address }}</td>
                            <td>{{ $address_info->city }}</td>
                            <td>{{ $address_info->state }}</td>
                            <td>{{ $address_info->zip }}</td>
                            <td>{{ $address_info->country }}</td>
                            <td>
                                <a class="btn btn-outline-primary" href="">Edit</a>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table> --}}
            <div style="border-radius: 8px;
                        border: 1px solid #EAECF0;
                        background: #FFF;
                        padding: 16px"
                class="col-md-5 col-12">
                <div
                    class="d-flex justify-content-md-between justify-content-start align-items-start flex-col flex-md-row">
                    @if ($address_info)
                        <div style="color:#475467;
                                font-size: 14px;
                                font-weight: 400;"
                            class="w-100 d-flex justify-content-start align-items-start flex-col">
                            <div class="w-100 text-start">
                                {{ $address_info->short_address }}
                            </div>
                            <div class="w-100 text-start">
                                {{ $address_info->city }}, {{ $address_info->state }}, {{ $address_info->zip }}
                            </div>
                            <div class="w-100 text-start mt-3">
                                {{ $address_info->country }}
                            </div>
                        </div>
                        <div class="col-md-auto col-12 mt-3 mt-md-0">
                            <button
                                style="border-radius:8px;
                                    border: 1px solid #D0D5DD;
                                    background: #FFF;
                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                    padding: 10px 16px;
                                    font-size: 14px;
                                    font-weight: 600;
                                    color: #344054"
                                type="submit" class="col-md-auto col-12 text-center">
                                Edit
                            </button>
                        </div>
                    @else
                        <div style="color:#475467;
                                font-size: 14px;
                                font-weight: 400;"
                            class="w-100 d-flex justify-content-start align-items-start flex-col">
                            <div class="w-100 text-start">
                                No addresses found!
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
