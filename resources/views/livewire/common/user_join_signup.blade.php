<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Models\UserPlaidAccount;
use Illuminate\Support\Facades\Log;

new #[Layout('layouts.guest')] class extends Component {
    use \App\Traits\CustomerIo;

    public $user;
    public $password;
    public $password_confirmation;

    public function rules()
    {
        return [
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
            'password_confirmation' => ['required', 'string', 'min:8', 'max:100'],
        ];
    }
    public function mount($id)
    {
        try {
            $id = decrypt($id);
            $this->user = \App\Models\UserInvite::findorfail($id);
        } catch (\Exception $exception) {
            return redirect('/');
        }
    }

    public function save()
    {
        $validated = $this->validate();
        try {
            \Illuminate\Support\Facades\DB::beginTransaction();
            $new = new \App\Models\User();
            $new->first_name = $this->user->first_name;
            $new->last_name = $this->user->last_name;
            $new->email = $this->user->email;
            $new->type = $this->user->type;
            $new->email_verified_at = \Illuminate\Support\Carbon::now();
            $new->password = \Illuminate\Support\Facades\Hash::make($this->password);
            $new->save();

            $company_user = new \App\Models\CompanyUser();
            $company_user->company_id = $this->user->company_id;
            $company_user->user_id = $new->id;
            $company_user->type = 'member';
            $company_user->save();

            $this->user->status = 'accepted';
            $this->user->save();

            \Illuminate\Support\Facades\DB::commit();

            try {
                $attributesArray = ['userId' => $this->user->id, 'user_email' => $this->user->email, 'company_id' => $company_user->company_id, 'company_name' => @$company_user->company->company_name, 'email' => $this->user->email, 'first_name' => $this->user->first_name, 'last_name' => $this->user->last_name, 'role' => 'member'];

                $customerIoResponse = $this->trackEvent($this->user->id, 'user_added_to_company', $attributesArray);

                $anonymousId = null;

                $createUser = $this->createUser($this->user, $anonymousId,$company_user->company->company_name);

                $role = 'member';

                $associateToCompany = $this->associateToCompany($this->user, $role, $company_user->company);

                $companyUsersCount = \App\Models\CompanyUser::where('company_id', $company_user->company_id)->count();
                $attributesArray2 = ['company_users_count' => $companyUsersCount];

                $updateCompany = $this->updateCompany($company_user->company->company_name, $attributesArray2);
            } catch (\Exception $e) {
                Log::error('Error during tracking info in customer.io - ' . $e->getMessage());
            }

            $this->dispatch('alert_pop', 'success', 'Information updated successfully.Please login');
            sleep(2);
            $this->redirect(route('login'));
        } catch (\Exception $exception) {
            \Illuminate\Support\Facades\DB::rollBack();
            //            $this->dispatch('alert_pop','error',$exception->getMessage());
            $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
        }
    }
}; ?>

<div>
    @include('auth.includes.heading_and_support_text', [
        'heading' => 'Welcome to Harvv’s B2B Financing Portal',
        'supporting_text' =>
            'Dear ' .
            $user->first_name .
            ' your email ' .
            $user->email .
            ' has been add to be a member of ' .
            $user->company->company_name,
    ])
    <form wire:submit.prevent="save" action="#" method="POST" id="basic_info_form" class=" needs-validation" novalidate>
        <div class="d-flex flex-column gap-15 justify-content-center">
            @csrf

            <div class="row mt-1">
                <div class="col-sm-12">
                    {!! textInputWithoutlabel('Password', 'password', $required = true, $placeholder = null, 'password') !!}
                </div>
            </div>
            <div class="row mt-1">
                <div class="col-sm-12">
                    {!! textInputWithoutlabel(
                        'Confirm Password',
                        'password_confirmation',
                        $required = true,
                        $placeholder = null,
                        'password',
                    ) !!}
                </div>
            </div>
        </div>
        <div class="mt-4 d-flex gap-15 justify-content-between">
            <a href="{{ route('login') }}" class="w-50 btn btn-simple text-center">
                Back
            </a>
            <button type="submit" class="w-50 btn text-center continue-btn">
                Update
            </button>
        </div>
    </form>
</div>
