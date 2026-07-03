<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\Log;
use App\Traits\CustomerIo;

new #[Layout('layouts.invited_seller_layout')] class extends Component {
    use CustomerIo;
    public $invoice;
    public $invite;
    public $duration = 60;

    public $invite_json;
    public $invite_through = 'direct';
    public $password;
    public $password_confirmation;

    public $anonymousId;


    protected $listeners = [
        'setAnonymousIdFn' => 'setAnonymousId',
    ];

    public function mount($invite_token = null)
    {
        $this->invite = \App\Models\CustomerInviteMerchant::where('invite_token', $invite_token)->first();
        if ($this->invite) {
            $this->invite_through = $this->invite->invite_through;
            $this->invite_json = json_decode($this->invite->json_data);

            if ($this->invite_json) {
                if (empty($this->invite_json->f_name) || empty($this->invite_json->l_name) || empty($this->invite_json->full_phone_number) || empty($this->invite_json->company_name) || empty($this->invite_json->start_month) || empty($this->invite_json->start_year) || empty($this->invite_json->tax_id) || empty($this->invite_json->business_type) || empty($this->invite_json->annual_revenue) || empty($this->invite_json->avg_monthly_spend) || empty($this->invite_json->address) || empty($this->invite_json->city) || empty($this->invite_json->state) || empty($this->invite_json->zip) || empty($this->invite_json->country)) {
                    notify()->error('Please update your business information before accepting the invitation.');
                    return redirect(route('customer.invite.new.merchant', $invite_token));
                }
            } else {
                notify()->error('Invalid invitation');
                return redirect()->back();
            }
        }
    }

    public function setAnonymousId($id)
    {
        $this->anonymousId = $id;
    }

    public function save()
    {
        if ($this->invite_json) {
            if (empty($this->invite_json->f_name) || empty($this->invite_json->l_name) || empty($this->invite_json->full_phone_number) || empty($this->invite_json->company_name) || empty($this->invite_json->start_month) || empty($this->invite_json->start_year) || empty($this->invite_json->tax_id) || empty($this->invite_json->business_type) || empty($this->invite_json->annual_revenue) || empty($this->invite_json->avg_monthly_spend) || empty($this->invite_json->address) || empty($this->invite_json->city) || empty($this->invite_json->state) || empty($this->invite_json->zip) || empty($this->invite_json->country)) {
                $this->dispatch('alert_pop', 'error', 'Please update your business information before accepting the invitation.');
                return;
            }
        } else {
            $this->dispatch('alert_pop', 'error', 'Invalid invitation');
            return;
        }
        $validated = $this->validate([
            'password' => 'required|min:8|max:100|confirmed',
            'password_confirmation' => 'required',
        ]);

        \Illuminate\Support\Facades\DB::beginTransaction();

        $this->invite_json->password = $validated['password'];
        $this->invite->json_data = json_encode($this->invite_json);
        $this->invite->status = 'accepted';
        $this->invite->save();

        try {
            $user = \App\Models\User::where('email', $this->invite->email)->first();

            if ($user) {
                $this->dispatch('alert_pop', 'error', 'User already exist with this email');
                return;
            }
            $user = new \App\Models\User();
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
                $business->tax_id = str_replace('-', '', $this->invite_json->tax_id);
                $business->industry_type = $this->invite_json->business_type;
                $business->annual_revenue = formatCurrency($this->invite_json->annual_revenue, true);
                $business->avg_monthly_spend = formatCurrency($this->invite_json->avg_monthly_spend, true);
            } else {
                $create_user = false;
            }

            /*
             * FOR ADDRESS
             * */

            $address = new \App\Models\UserAddress();

            if (isset($this->invite_json)) {
                $addressArry = explode(',', $this->invite_json->address);
                $address->address = $this->invite_json->address;

                $address->short_address = isset($addressArry[0]) ? $addressArry[0] : '';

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

                try {
                    $type = $user->type == 'merchant' ? 'seller' : 'buyer';
                    $createCompany = $this->createCompany($business, $type);
                    Log::info('company created response having userId - ' . $user->id . ' Response: ' . json_encode($createCompany));
                    $createUser = $this->createUser($user, $this->anonymousId, $business->company_name);
                    Log::info('user created response having userId - ' . $user->id . ' Response: ' . json_encode($createUser));

                    $role = 'owner';
                    $associateToCompany = $this->associateToCompany($user, $role, $business);

                    Log::info('associationToCompany created response having userId - ' . $user->id . ' Response: ' . json_encode($associateToCompany));

                    $attributesArray = ['anonymousId' => $this->anonymousId, 'userId' => $user->id, 'user_email' => $user->email, 'company_id' => $business->id, 'company_name' => $business->company_name, 'type' => $user->type];

                    $customerIoResponse = $this->trackEvent($user->id, 'sign_up_completed', $attributesArray);
                } catch (\Exception $exception) {
                    Log::error('Error while logging customerio event - sign_up_completed having anonymousId - ' . $this->anonymousId . ' with exception - ' . $exception->getMessage());
                }

                $this->invite->status = 'accepted';
                $this->invite->save();

                $customerInvites = \App\Models\CustomerInviteMerchant::where('email', $this->invite->email)
                    ->where('id', '!=', $this->invite->id)
                    ->get();
                foreach ($customerInvites as $row) {
                    $row->merchant_user_id = $user->id;
                    $row->merchant_company_id = $business->id;
                    $row->save();
                    $pendings = \App\Models\PendingInvoice::where('customer_invite_merchant_id', $row->id)->first();
                    foreach ($pendings as $pending) {
                        $pending->merchant_user_id = $user->id;
                        $pending->merchant_company_id = $business->id;
                        $pending->save();
                    }
                }

                $pending = \App\Models\PendingInvoice::where('customer_invite_merchant_id', $this->invite->id)->first();
                if ($pending) {
                    $pending->merchant_user_id = $user->id;
                    $pending->merchant_company_id = $business->id;
                    $pending->save();
                    // return redirect(route('merchant.customers.pending.invoices.detail', encrypt($pending->id)));
                }

                //auth()->loginUsingId($user->id);
                return redirect(route('customer.invite.new.merchant.thank.you', $this->invite->invite_token));
            } else {
                $this->dispatch('alert_pop', 'error', 'We cannot create account for now.Please contact support');
            }
        } catch (\Exception $exception) {
            \Illuminate\Support\Facades\DB::rollBack();
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }
};
?>
<div class="col-12 d-flex justify-content-center align-items-center flex-col">
    <div class="col-12 col-md-8 col-lg-7 col-xl-6 d-flex justify-content-center align-items-center flex-col">
        <div class="rs1-heading w-100 text-center">
            This information will be used to create an account for you
        </div>
        <div class="rs1-subheading mt-1 text-center">
            Please review and update your registration information. This information will be used to create an account
            for you
        </div>
        <div class="col-12 mt-3">
            {!! textInputWithoutlabel('Password', 'password', true, null, 'password', 'password', null, [
                'maxlenth=18',
                'minlegth=8',
            ]) !!}

        </div>
        <div class="col-12 mt-3">
            {!! textInputWithoutlabel(
                'Confirm Password',
                'password_confirmation',
                true,
                'Confirm Password',
                'password',
                'password_confirmation',
                null,
                ['maxlenth=18', 'minlegth=8'],
            ) !!}
        </div>
        <div class="col-12 d-flex justify-content-center align-items-center mt-3">

            <a wire:click="save" class="rs1-next-button col-12 text-center" href="javascript:void(0)">
                <span wire:loading>
                    <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true">
                    </span>
                    Processing...
                </span>
                <span wire:loading.remove>
                    Submit and Sign Up
                </span>

            </a>

        </div>
        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
            @php
                if (!isset($step)) {
                    $step = 3;
                }

                $tiksvg = ' <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                    d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                    fill="#FF007A" />
                <path
                    d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                    stroke="#FF007A" stroke-width="1.5" />
                <path fill-rule="evenodd" clip-rule="evenodd"
                    d="M17.8107 7.39016L10.6507 14.3002L8.75073 12.2702C8.40073 11.9402 7.85073 11.9202 7.45073 12.2002C7.06073 12.4902 6.95073 13.0002 7.19073 13.4102L9.44073 17.0702C9.66073 17.4102 10.0407 17.6202 10.4707 17.6202C10.8807 17.6202 11.2707 17.4102 11.4907 17.0702C11.8507 16.6002 18.7207 8.41016 18.7207 8.41016C19.6207 7.49016 18.5307 6.68016 17.8107 7.38016V7.39016Z"
                    fill="white" />
            </svg>';

            @endphp
            <footer class="footer-wrapper">
                <div class="process-steps-wrapper d-flex justify-content-between">
                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            @if ($step == 1)
                                <p class="{{ $step == 1 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                            @else
                                {!! $tiksvg !!}
                            @endif
                            <p class="{{ $step >= 1 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                        </div>
                        <p
                            class="{{ $step >= 1 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                            STEP
                            1</p>
                        <p
                            class="{{ $step >= 1 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                            Review Information for Signup</p>
                    </div>

                    @if ($invite_through == 'invoice')
                        <div
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                @if ($step > 2)
                                    {!! $tiksvg !!}
                                @else
                                    <p class="{{ $step == 2 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                                @endif
                                <p class="{{ $step >= 2 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                            </div>
                            <p
                                class="{{ $step >= 2 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                                STEP
                                2</p>
                            <p
                                class="{{ $step >= 2 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                                Review Invoice Information
                            </p>
                        </div>
                    @endif


                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            <p class="ongoing-step m-0"></p>
                        </div>
                        <p class="number-steps-ongoing number-steps-text mt-3 mb-0">STEP
                            {{ $invite_through == 'invoice' ? 3 : 2 }}</p>
                        <p class="description-steps-ongoing description-steps-text">Setup Password Approve/Submit</p>
                    </div>
                </div>
            </footer>

        </div>
    </div>

</div>



@push('css')
    <style>
        .logo-qp {
            flex-shrink: 0;
            width: 125px;
            height: 36px;
            position: relative;
            object-fit: cover;
        }
    </style>
@endpush
