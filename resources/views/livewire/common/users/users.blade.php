<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use \App\Models\MerchantApiKey;

new #[Layout('layouts.app')] class extends Component {

    public $user;
    public $add=false;

    public $first_name,$last_name,$email;

    public $invites;
    public $company;
    public $all_users;

    public function rules() {

        return [
            'first_name' => ['required','max:250','string'],
            'last_name' => ['required','max:250','string'],
            'email' => ['required','max:250','email','unique:users,email'],
        ];
    }

    public function mount(){
        $this->user = loggedInUser();
        $this->reloadData();
    }

    public function reloadData()
    {
        $this->company = $this->user->company();
        $this->all_users = $this->company->users;
    }


    public function confirmDeleteUser($recordId)
    {
        $delete = \App\Models\User::where('id',$recordId)->delete();
        \App\Models\CompanyUser::where(['user_id'=>$recordId,'company_id'=>$this->company->id])->delete();
        $this->dispatch('alert_pop','success','Information Deleted successfully');
        $this->reloadData();
    }



}; ?>

<div>
    <div class="card border-0 shadow">
        <div class="card-header">
            <div class="d-flex justify-content-md-start justify-content-center flex-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2
                        style="font-size: 30px;
                    font-style: normal;
                    font-weight: 600;
                    color:#101828">
                        Users
                    </h2>
                </div>
            </div>
        </div>

            <div class="card-body">
                @include('layouts.includes.loader')
            {{-- <div class="table-responsive">
                    <table class="table align-items-center table-flush">

                        <tbody>
                        @foreach($all_users as $row_user)
                            <tr>
                                <th class="text-gray-900" scope="row">
                                    {{$row_user->first_name}}
                                </th>
                                <td class="fw-bolder text-gray-500">
                                    {{$row_user->last_name}}
                                </td>
                                <td class="fw-bolder text-gray-500">
                                   {{$row_user->email}}
                                </td>
                                <td class="fw-bolder text-gray-500">
                                   {{@$row_user->pivot->type}}
                                </td>
                                <td class="fw-bolder text-gray-500">
                                    @if (@$row_user->pivot->type != 'owner')
                                    <a  class="btn btn-sm btn-danger" href="javascript:void(0)" wire:click="confirmDeleteUser({{$row_user->id}})"
                                        wire:confirm.prompt="Are you sure?\n\nType DELETE to confirm|DELETE"><i class="fa fa-trash"></i>Delete</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div> --}}
            <div class="table-responsive">
                <table class="table border-0 table-borderless">
                    <thead style="background: #F9FAFB">
                        <tr class="border-bottom">
                            <th>
                                <span style="border-radius: 2px;
                                color: #475467">
                                    First Name
                                </span>
                            </th>
                            <th>
                                <span style="border-radius: 2px;
                            color: #475467">
                                    Last Name
                                </span>
                            </th>
                            <th>
                                <span style="border-radius: 2px;
                            color: #475467">
                                    Email
                                </span>
                            </th>
                            <th>
                                <span style="border-radius: 2px;
                            color: #475467">
                                    Status
                                </span>
                            </th>
                            <th>
                                <span style="border-radius: 2px;
                           color: #475467">
                                    Action
                                </span>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($all_users as $row_user)
                            <tr class="border-bottom">
                                <td
                                    style="color:#5D6481;
                                font-size: 14px;
                                font-weight: 400;">
                                    {{ $row_user->first_name }}</td>
                                <td
                                    style="color:#5D6481;
                                font-size: 14px;
                                font-weight: 400;">
                                    {{ $row_user->last_name }}</td>
                                <td
                                    style="color:#5D6481;
                                font-size: 14px;
                                font-weight: 400;">
                                    {{ $row_user->email }}</td>
                                <td>
                                    {!! getSVStatusBadge(@$row_user->pivot->type) !!}</td>
                                <td
                                    style="color:#5D6481;
                                font-size: 14px;
                                font-weight: 400;">
                                    @if (@$row_user->pivot->type != 'owner')
                                    <a class="d-flex justify-content-start align-items-center"
                                        wire:click="confirmDeleteUser({{ $row_user->id }})"
                                        wire:confirm.prompt="Are you sure?\n\nType DELETE to confirm|DELETE"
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
            </div>

    </div>


</div>

