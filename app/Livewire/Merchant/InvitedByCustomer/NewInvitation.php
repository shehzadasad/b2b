<?php

namespace App\Livewire\Merchant\InvitedByCustomer;

use App\Models\CustomerInviteMerchant;
use App\Models\PendingInvoice;
use App\Models\User;
use App\Models\UserAddress;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Illuminate\Support\Facades\Log;

#[Layout('layouts.invited_seller_layout')]
class NewInvitation extends Component
{
    public $invite;
    public $invite_json;
    public $password;
    public $password_confirmation;
    public $anonymousId;
    public $invite_through="direct";

    protected $listeners = [
        'setAnonymousIdFn' => 'setAnonymousId'
    ];

    public function mount($invite_token)
    {
        $this->invite = CustomerInviteMerchant::where('invite_token', $invite_token)->first();
        if ($this->invite) {
            $this->invite_through = $this->invite->invite_through;
            $this->invite_json = json_decode($this->invite->json_data);
        }
    }

    public function setAnonymousId($id)
    {
        $this->anonymousId = $id;
    }

    public function rejectInvitation(){
        $this->invite->status = "rejected";
        $this->invite->save();
        $pending = PendingInvoice::where('customer_invite_merchant_id', $this->invite->id)->first();
        if ($pending){
            $pending->status='rejected';
            $pending->save();
        }
        notify()->success('Invitation rejected successfully');
        return redirect(route('login'));
    }

    public function previewInvoice(){

        if ($this->invite_json){
            if (empty($this->invite_json->f_name) || empty($this->invite_json->l_name) || empty($this->invite_json->full_phone_number) || empty($this->invite_json->company_name) || empty($this->invite_json->start_month) || empty($this->invite_json->start_year) || empty($this->invite_json->tax_id) || empty($this->invite_json->business_type) || empty($this->invite_json->annual_revenue) || empty($this->invite_json->avg_monthly_spend) || empty($this->invite_json->address) || empty($this->invite_json->city) || empty($this->invite_json->state) || empty($this->invite_json->zip) || empty($this->invite_json->country)){
                $this->dispatch('alert_pop', 'error', "Please update your business information before preview the invoice.");
                return;
            }
        }else{
            $this->dispatch('alert_pop', 'error', "Invalid invitation");
            return;
        }
        return redirect(route('customer.invite.new.merchant.review.invoice', $this->invite->invite_token));
    }
    public function confirmData()
    {

        if ($this->invite_json){
            if (empty($this->invite_json->f_name) || empty($this->invite_json->l_name) || empty($this->invite_json->full_phone_number) || empty($this->invite_json->company_name) || empty($this->invite_json->start_month) || empty($this->invite_json->start_year) || empty($this->invite_json->tax_id) || empty($this->invite_json->business_type) || empty($this->invite_json->annual_revenue) || empty($this->invite_json->avg_monthly_spend) || empty($this->invite_json->address) || empty($this->invite_json->city) || empty($this->invite_json->state) || empty($this->invite_json->zip) || empty($this->invite_json->country)){
                $this->dispatch('alert_pop', 'error', "Please update your business information before accepting the invitation.");
                return;
            }
        }else{
            $this->dispatch('alert_pop', 'error', "Invalid invitation");
            return;
        }
        $validated = $this->validate(
            [
                'password' => 'required|min:8|max:100|confirmed',
                'password_confirmation' => 'required'
            ]
        );




        $this->invite_json->password = $validated['password'];
        $this->invite->json_data = json_encode($this->invite_json);
        $this->invite->status = "accepted";
        $this->invite->save();

        \Illuminate\Support\Facades\DB::beginTransaction();
        try {


            $user = \App\Models\User::where('email', $this->invite->email)->first();

            if ($user) {
                $this->dispatch('alert_pop', 'error', "User already exist with this email");
                return;
            }
            $user = new User();
            $create_user = true;
            if (isset($this->invite_json)) {

                $user->email = $this->invite->email;
                $user->password = \Illuminate\Support\Facades\Hash::make($this->password);
                $user->email_verified_at = \Carbon\Carbon::now();
                $user->type = 'merchant';
                $user->login_type = 'merchant';
            } else {
                $create_user = false;
            }
            if (isset($this->invite_json)) {
                $user->first_name = $this->invite_json->f_name;
                $user->last_name = $this->invite_json->l_name;
                $user->phone_number = $this->invite_json->full_phone_number;
            } else {
                $create_user = false;
            }
            /*
             * FOR BUSINESS
             * */
            $business = new \App\Models\Company();
            if (isset($this->invite_json)) {
                $business->company_name = $this->invite_json->company_name;
                $business->start_month = $this->invite_json->start_month;
                $business->start_year = $this->invite_json->start_year;
                $business->tax_id = str_replace('-','',$this->invite_json->tax_id);
                $business->industry_type = $this->invite_json->business_type;
                $business->annual_revenue = formatCurrency($this->invite_json->annual_revenue, true);
                $business->avg_monthly_spend = formatCurrency($this->invite_json->avg_monthly_spend, true);
            } else {
                $create_user = false;
            }


            /*
             * FOR ADDRESS
             * */

            $address = new UserAddress();


            if (isset($this->invite_json)) {

                $addressArry = explode(',', $this->invite_json->address);
                $address->address = $this->invite_json->address;

                $address->short_address = (isset($addressArry[0])) ? $addressArry[0] : '';

                $address->city = $this->invite_json->city;
                $address->state = $this->invite_json->state;
                $address->zip = $this->invite_json->zip;
                $address->country = $this->invite_json->country;
            } else {
                $create_user = false;
            }


            if ($create_user) {
                $user->save();

//                $business->user_id = $user->id;
                $address->user_id = $user->id;
                $business->save();
                $address->company_id = $business->id;
                $address->save();
                $this->invite->merchant_user_id = $user->id;
                $this->invite->merchant_company_id = $business->id;
                $this->invite->save();


                if ($business) {
                    $newCompanyUser = new \App\Models\CompanyUser();
                    $newCompanyUser->user_id = $user->id;
                    $newCompanyUser->company_id = $business->id;
                    $newCompanyUser->type = 'owner';
                    $newCompanyUser->save();
                }

                $new_merchant_user = new \App\Models\MerchantCustomer();
                $new_merchant_user->merchant_user_id = $user->id;
                $new_merchant_user->customer_user_id = $this->invite->customer_user_id;
                $new_merchant_user->company_id = $business->id;
                $new_merchant_user->customer_company_id = $this->invite->customer_company_id;
                $new_merchant_user->save();

                \Illuminate\Support\Facades\DB::commit();
                auth()->loginUsingId($user->id);

                try {
                    $type = $user->type == 'merchant' ? 'seller' : 'buyer';
                    $createCompany = $this->createCompany($business,$type);
                    Log::info('company created response having userId - ' . $user->id . ' Response: ' . json_encode($createCompany));
                    $createUser = $this->createUser($user, $this->anonymousId,$business->company_name);
                    Log::info('user created response having userId - ' . $user->id . ' Response: ' . json_encode($createUser));

                    $role = 'owner';
                    $associateToCompany = $this->associateToCompany($user, $role, $business);

                    Log::info('associationToCompany created response having userId - ' . $user->id . ' Response: ' . json_encode($associateToCompany));


                    $attributesArray = ['anonymousId' => $this->anonymousId, 'userId' => $user->id, 'user_email' => $user->email, 'company_id' => $business->id, 'company_name' => $business->company_name, 'type' => $user->type];

                    $customerIoResponse = $this->trackEvent($user->id, 'sign_up_completed', $attributesArray);
                } catch (\Exception $exception) {
                    Log::error('Error while logging customerio event - sign_up_completed having anonymousId - ' . $this->anonymousId . ' with exception - ' . $exception->getMessage());
                }

                $pending = PendingInvoice::where('customer_invite_merchant_id', $this->invite->id)->first();
                if ($pending){
                   $pending->merchant_user_id = $user->id;
                   $pending->merchant_company_id = $business->id;
                   $pending->save();
                    return redirect(route('merchant.customers.pending.invoices.detail', encrypt($pending->id)));
                }
                return redirect(url($user->login_type . '/dashboard'));
            } else {
                $this->dispatch('alert_pop', 'error', "We cannot create account for now.Please contact support");
            }
        } catch (\Exception $exception) {

            \Illuminate\Support\Facades\DB::rollBack();
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }


    }

    public function render()
    {
        return view('livewire.merchant.invited-by-customer.new-invitation');
    }
}
