<?php

use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component {

    use \App\Traits\CustomerIo;

    public $user;
    public $add = false;

    public $first_name, $last_name, $email;

    public $invites;
    public $company;

    public function rules()
    {

        return [
            'first_name' => ['required', 'max:250', 'string'],
            'last_name' => ['required', 'max:250', 'string'],
            'email' => ['required', 'max:250', 'email', 'unique:users,email'],
        ];
    }

    public function mount()
    {
        $this->user = loggedInUser();
        $this->reloadData();
    }

    public function reloadData()
    {
        $this->company = $this->user->company();
        $this->invites = \App\Models\UserInvite::where('company_id', $this->company->id)
            ->where('status', '!=', 'accepted')->get();


    }

    public function addFn()
    {
        $this->add = !$this->add;
    }

    public function confirmDelete($recordId)
    {
        $delete = \App\Models\UserInvite::where('id', $recordId)->delete();

        $this->reloadData();
        $this->dispatch('alert_pop', 'success', 'Information Deleted successfully');
    }


    public function save()
    {

        $validated = $this->validate();

        try {
            $new = new \App\Models\UserInvite();
            $new->first_name = $this->first_name;
            $new->last_name = $this->last_name;
            $new->email = $this->email;
            $new->company_id = $this->company->id;
            $new->save();
            \Illuminate\Support\Facades\Mail::to($new->email)->send(new \App\Mail\UserInviteEmail($new));

            try {
                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $this->company->id, 'company_name' => $this->company->company_name, 'invited_email' => $this->email, 'role' => 'member'];

                $customerIoResponse = $this->trackEvent($this->user->id, 'user_invited_to_company', $attributesArray);

                $user_invite_count = \App\Models\UserInvite::where('company_id', $this->company_id)->count();

                $attributesArray2 = ['company_invitations_count' => $user_invite_count];

                $updateCompany = $this->updateCompany($this->company->company_name, $attributesArray2);

            } catch (\Exception $e) {
                Log::error('Error during tracking info in customer.io - ' . $e->getMessage());
            }


            $this->dispatch('alert_pop', 'success', 'Information updated successfully');
            $this->addFn();
            $this->reloadData();

        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
        }


    }

}; ?>

<div>
    {{-- FOR INVITED USERS--}}
    <div class="card border-0 shadow  mt-3">
        <div class="card-header">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2
                        style="font-size: 30px;
                font-style: normal;
                font-weight: 600;
                color:#101828">
                        @if (!$add)
                            {{ 'Invited Users' }}
                        @else
                            {{ 'Invite User' }}
                        @endif
                    </h2>
                </div>
                @if (!$add)
                    <div class="d-flex w-100 justify-content-md-end justify-content-center align-items-center">
                        <a href="javascript:void(0)" wire:click="addFn" style="text-decoration: none" class="">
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
                                        d="M15.8334 17.5V12.5M13.3334 15H18.3334M10.0001 12.5H6.66675C5.11361 12.5 4.33704 12.5 3.72447 12.7537C2.90771 13.092 2.2588 13.741 1.92048 14.5577C1.66675 15.1703 1.66675 15.9469 1.66675 17.5M12.9167 2.7423C14.1383 3.23679 15.0001 4.43443 15.0001 5.83333C15.0001 7.23224 14.1383 8.42988 12.9167 8.92437M11.2501 5.83333C11.2501 7.67428 9.7577 9.16667 7.91675 9.16667C6.0758 9.16667 4.58341 7.67428 4.58341 5.83333C4.58341 3.99238 6.0758 2.5 7.91675 2.5C9.7577 2.5 11.2501 3.99238 11.2501 5.83333Z"
                                        stroke="white" stroke-width="1.66667" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                                <span style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                                    Invite Users
                                </span>
                            </button>
                    </a>
                </div>
                @endif
            </div>
        </div>
        @if(!$add)
            <div class="card-body">
                @include('layouts.includes.loader')
                {{-- <div class="table-responsive">
                    <table class="table align-items-center table-flush">
                        <thead class="thead-light">
                        <tr>
                            <th class="border-bottom" scope="col">First Name</th>
                            <th class="border-bottom" scope="col">Last Name</th>
                            <th class="border-bottom" scope="col">Email</th>
                            <th class="border-bottom" scope="col">Status</th>
                            <th class="border-bottom" scope="col">Action</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($invites as $row)
                            <tr>
                                <th class="text-gray-900" scope="row">
                                    {{$row->first_name}}
                                </th>
                                <td class="fw-bolder text-gray-500">
                                    {{$row->last_name}}
                                </td>
                                <td class="fw-bolder text-gray-500">
                                    {{$row->email}}
                                </td>
                                <td class="fw-bolder text-gray-500">
                                    {{$row->status}}
                                </td>
                                <td class="fw-bolder text-gray-500">
                                    <a class="btn btn-sm btn-danger" href="javascript:void(0)"
                                       wire:click="confirmDelete({{$row->id}})"
                                       wire:confirm.prompt="Are you sure?\n\nType DELETE to confirm|DELETE"><i
                                            class="fa fa-trash"></i>Delete</a>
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
                                    <span
                                        style="border-radius: 2px;
                                    color: #475467">
                                        First Name
                                    </span>
                                </th>
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                    color: #475467">
                                        Last Name
                                    </span>
                                </th>
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                    color: #475467">
                                        Email
                                    </span>
                                </th>
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                    color: #475467">
                                        Status
                                    </span>
                                </th>
                                <th>
                                    <span
                                        style="border-radius: 2px;
                                    color: #475467">
                                        Action
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invites as $row)
                                <tr class="border-bottom">
                                    <td
                                        style="color:#5D6481;
                                font-size: 14px;
                                font-weight: 400;">
                                        {{ $row->first_name }}</td>
                                    <td
                                        style="color:#5D6481;
                                font-size: 14px;
                                font-weight: 400;">
                                        {{ $row->last_name }}</td>
                                    <td
                                        style="color:#5D6481;
                                font-size: 14px;
                                font-weight: 400;">
                                        {{ $row->email }}</td>
                                    <td>
                                        {!! getSVStatusBadge(@$row->status) !!}</td>
                                    <td
                                        style="color:#5D6481;
                                font-size: 14px;
                                font-weight: 400;">
                                        <a class="d-flex justify-content-start align-items-center"
                                            href="javascript:void(0)" wire:click="confirmDelete({{ $row->id }})"
                                            wire:confirm.prompt="Are you sure?\n\nType DELETE to confirm|DELETE">
                                            <svg class="ms-3" width="20" height="20" viewBox="0 0 20 20"
                                                fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path
                                                    d="M13.3333 5.0013V4.33464C13.3333 3.40121 13.3333 2.9345 13.1517 2.57798C12.9919 2.26438 12.7369 2.00941 12.4233 1.84962C12.0668 1.66797 11.6001 1.66797 10.6667 1.66797H9.33333C8.39991 1.66797 7.9332 1.66797 7.57668 1.84962C7.26308 2.00941 7.00811 2.26438 6.84832 2.57798C6.66667 2.9345 6.66667 3.40121 6.66667 4.33464V5.0013M8.33333 9.58464V13.7513M11.6667 9.58464V13.7513M2.5 5.0013H17.5M15.8333 5.0013V14.3346C15.8333 15.7348 15.8333 16.4348 15.5608 16.9696C15.3212 17.44 14.9387 17.8225 14.4683 18.0622C13.9335 18.3346 13.2335 18.3346 11.8333 18.3346H8.16667C6.76654 18.3346 6.06647 18.3346 5.53169 18.0622C5.06129 17.8225 4.67883 17.44 4.43915 16.9696C4.16667 16.4348 4.16667 15.7348 4.16667 14.3346V5.0013"
                                                    stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
                                                    stroke-linejoin="round" />
                                            </svg>
                                        </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @else
            <div class="card-body">
                @include('layouts.includes.loader')
                <form wire:submit.prevent="save" action="#" method="POST">
                    <div class="row mb-md-3">
                        <div class="col-md-4 mb-3 mb-md-0">
                            {!! textInput('First Name','first_name')!!}
                        </div>
                        <div class="col-md-4 mb-3 mb-md-0">
                            {!! textInput('Last Name','last_name')!!}
                        </div>
                        <div class="col-md-4 mb-3 mb-md-0">
                            {!! textInput('Email','email',true,null,'email')!!}
                        </div>
                    </div>

                    <div
                        class="w-100 mt-md-4 d-flex justify-content-md-end justify-content-center align-items-center flex-col flex-md-row">
                        <button
                            style="border-radius: 8px;
                            padding: 10px 16px;
                            border: 1px solid #D0D5DD;
                            background: #FFF;
                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                            color: #344054;
                            font-size: 16px;
                            font-weight: 600;"
                            type="button" wire:click="addFn" class="col-12 col-md-2">Cancel
                        </button>
                        <button
                            style="border-radius: 8px;
                            padding: 10px 16px;
                            border: 1px solid #FF007A;
                            background:#FF007A;
                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                            color: #FFF;
                            font-size: 16px;
                            font-weight: 600;"
                            type="submit" class="ms-md-2 mt-2 mt-md-0 col-12 col-md-2">Add</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</div>

