<?php

use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\User;
use App\Models\UserBusinessInfo;
use App\Models\UserAddress;
use App\Jobs\PendingOatfiInvoiceSubmission;
use App\Traits\CustomerIo;
use App\Models\MerchantApiKey;
new #[Layout('layouts.guest')] class extends Component {
    public $merchant;
    public $expload;
    public $enc_id;
    public $jsondata;
    public $onboarding;
    public $anonymousId;

    use CustomerIo;

    protected $listeners = [
        'setAnonymousIdFn' => 'setAnonymousId',
    ];

    public function mount($id)
    { 
        $this->enc_id = $id;
        $id = decrypt($id);
        $this->onboarding = $merchant = \App\Models\OnboardingProcess::findorfail($id);
        $this->jsondata = $this->merchant = json_decode($merchant->jsonData); 
        $this->expload = explode(',', $this->merchant->address_info->address);
    }

    public function setAnonymousId($id)
    {
        $this->anonymousId = $id;
    }

    public function confirmData()
    {  
        \Illuminate\Support\Facades\DB::beginTransaction();
        try {
            $user = new User();
            $create_user = true;
            if (isset($this->jsondata->profile_info)) {
                $user->email = $this->jsondata->profile_info->email;
                $user->password = $this->jsondata->profile_info->password;
                $user->email_verified_at = \Carbon\Carbon::now();
                $user->type = $this->jsondata->account_type == 'merchant' ? 'merchant' : 'customer';
                $user->login_type = $this->jsondata->account_type == 'merchant' ? 'merchant' : 'customer';
            } else {
                $create_user = false;
            }
            if (isset($this->jsondata->profile_info)) {
                $user->first_name = $this->jsondata->profile_info->first_name;
                $user->last_name = $this->jsondata->profile_info->last_name;
                $user->phone_number = $this->jsondata->profile_info->full_number;
            } else {
                $create_user = false;
            }
            /*
             * FOR BUSINESS
             * */
            $business = new \App\Models\Company();
            if (isset($this->jsondata->business_info)) {
                $business->company_name = $this->jsondata->business_info->company_name;
                $business->start_month = $this->jsondata->business_info->start_month;
                $business->start_year = $this->jsondata->business_info->start_year;
                $business->tax_id = $this->jsondata->business_info->tax_id;
                $business->industry_type = $this->jsondata->business_info->business_type;
                $business->annual_revenue = formatCurrency($this->jsondata->business_info->annual_revenue, true);
                $business->avg_monthly_spend = formatCurrency($this->jsondata->business_info->avg_monthly_spend, true);
                $business->fee_value = 0;
                $business->fee_type = '$';
           } else {
                $create_user = false;
            }

            /*
             * FOR ADDRESS
             * */

            $address = new UserAddress();

            if (isset($this->jsondata->address_info)) {
                $addressArry = explode(',', $this->jsondata->address_info->address);
                $address->address = $this->jsondata->address_info->address;

                $address->short_address = isset($addressArry[0]) ? $addressArry[0] : '';

                $address->city = $this->jsondata->address_info->city;
                $address->state = $this->jsondata->address_info->state;
                $address->zip = $this->jsondata->address_info->zip;
                $address->country = $this->jsondata->address_info->country;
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
                $this->onboarding->is_customer_io_add = 1;
                $this->onboarding->user_id = $user->id;
                $this->onboarding->save();

                if ($business) {
                    $newCompanyUser = new \App\Models\CompanyUser();
                    $newCompanyUser->user_id = $user->id;
                    $newCompanyUser->company_id = $business->id;
                    $newCompanyUser->type = 'owner';
                    $newCompanyUser->save();
                }
                $ispending=false;
                if ($this->onboarding->merchant_user_id > 0) {
                    $company_user = \App\Models\CompanyUser::where('user_id', $this->onboarding->merchant_user_id)->first();
                    $new_merchant_user = new \App\Models\MerchantCustomer();
                    $new_merchant_user->merchant_user_id = $this->onboarding->merchant_user_id;
                    $new_merchant_user->customer_user_id = $user->id;
                    $new_merchant_user->company_id = @$company_user->company_id;
                    $new_merchant_user->customer_company_id = $business->id;
                    $new_merchant_user->save();

                    if ($this->onboarding->merchant_customer_invite_id > 0) {
                        $invites = \App\Models\MerchantCustomerInvite::find($this->onboarding->merchant_customer_invite_id);
                        if ($invites) {
                            $invites->status = 'accepted';
                            $invites->customer_user_id = $user->id;
                            $invites->customer_company_id = $business->id;
                            $invites->save();

                            /*
                             * CHECK FOR PENDING INVOICE
                             * */

                            $pending_invoice = \App\Models\PendingInvoice::where('customer_email', $user->email)->get();
                            foreach ($pending_invoice as $invoice) {
                                $invoice->customer_company_id = $business->id;
                                $invoice->customer_user_id = $user->id;
                                $invoice->save();
                            }

                            try {
                                $companyUserObj = \App\Models\CompanyUser::where('user_id', $invites->merchant_user_id)->first();
                                $buyerCount = \App\Models\MerchantCustomerInvite::where('merchant_user_id', $invites->merchant_user_id)
                                    ->where('status', 'accepted')
                                    ->count();
                                $attributesArray = ['userId' => $user->id, 'user_email' => $user->email, 'buyer_company_id' => $business->id, 'buyer_company_name' => $business->company_name, 'type' => $user->type, 'seller_company_id' => $companyUserObj->company_id, 'seller_company_name' => $companyUserObj->company->company_name];
                                $customerIoResponse = $this->trackEvent($user->id, 'buyer_linked', $attributesArray);

                                $attributesArray2 = ['buyers_linked_count' => $buyerCount];

                                $updateCompany = $this->updateCompany($companyUserObj->company->company_name, $attributesArray2);
                            } catch (\Exception $e) {
                                Log::error('Error while tracking info in customer.io - ' . $e->getMessage());
                            }
                        }
                    }


                    if (isset($this->jsondata->pending_invoice_id)) {
                        $pending_invoice = \App\Models\PendingInvoice::find($this->jsondata->pending_invoice_id);
                        if ($pending_invoice) {
                            $pending_invoice->customer_company_id = $business->id;
                            $pending_invoice->customer_user_id = $user->id;
                            $pending_invoice->save();

                            \App\Models\PendingInvoice::unguard();

                            \App\Models\PendingInvoice::where('customer_email', $pending_invoice->customer_email)->update(['customer_company_id' => $business->id, 'customer_user_id' => $user->id]);
                            \App\Models\PendingInvoice::reguard();

                            $ispending = true;

                        }
                    }
                }

                $this->onboarding->jsonData = json_encode(array_merge(json_decode($this->onboarding->jsonData, true), ['current_step' => 'STEP_5']));
                $this->onboarding->save();

                \Illuminate\Support\Facades\DB::commit();
                auth()->loginUsingId($user->id);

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
                $merchant_token = MerchantApiKey::where('user_id', $this->onboarding->merchant_user_id)->where('status', 1)->first();
            if ($merchant_token) {
                $merchant_token->increment('signups_completed');
            }
      
            $pendingInvoiceslist = \App\Models\PendingInvoice::where('customer_email', $user->email)->get();

            if ($pendingInvoiceslist->isNotEmpty()) {
             \App\Models\PendingInvoice::where('customer_email', $user->email)
            ->update(['customer_company_id' => $business->id, 'customer_user_id' => $user->id]);
            $ispending = true;
            } 
                if (@$ispending){
                    return redirect(route('customer.invoices.pending'));
                }else{
                    return redirect(url($user->login_type . '/dashboard'));
                }
            } else {
                $this->dispatch('alert_pop', 'error', 'We cannot create account for now.Please contact support');
            }
        } catch (\Exception $exception) {
            \Illuminate\Support\Facades\DB::rollBack();
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }
}; ?>

<div>


    <div class="container col-12 mt-3">
        <div class="w-100 d-flex justify-content-center align-items-center flex-col">
            <div class="rs1-heading w-100 text-center">
                This information will be used to create an account for you.
            </div>
            <div class="rs1-subheading mt-2 w-100 text-center">
                Please review the provided information before submitting.
            </div>

            {{-- Account & Contact Information --}}

            <div class="rs1-wrapper w-100 mt-4">
                <div class="w-100 rs1-account-details text-center">
                    Account & Contact
                </div>

                <div class="rs1-details-wrapper d-flex justify-content-center align-items-center flex-col gap-3 w-100">
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Selected Type:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->account_type == 'merchant' ? 'Seller' : 'Buyer' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            First Name:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->profile_info->first_name ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Last Name:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->profile_info->last_name ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Phone Number:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->profile_info->full_number ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Email:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->profile_info->email ?? '' }}
                        </div>
                    </div>

                </div>

                {{-- <div class="w-100 d-flex p-3 pt-0 justify-content-center align-items-center">
                    <a class="col-12 rs1-footer-button d-flex justify-content-center align-items-center flex-row"
                        href="">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <g clip-path="url(#clip0_3683_51774)">
                                <path
                                    d="M9.16602 3.33344H5.66602C4.26588 3.33344 3.56582 3.33344 3.03104 3.60593C2.56063 3.84561 2.17818 4.22806 1.9385 4.69847C1.66602 5.23324 1.66602 5.93331 1.66602 7.33344V14.3334C1.66602 15.7336 1.66602 16.4336 1.9385 16.9684C2.17818 17.4388 2.56063 17.8213 3.03104 18.061C3.56582 18.3334 4.26588 18.3334 5.66602 18.3334H12.666C14.0661 18.3334 14.7662 18.3334 15.301 18.061C15.7714 17.8213 16.1538 17.4388 16.3935 16.9684C16.666 16.4336 16.666 15.7336 16.666 14.3334V10.8334M6.66599 13.3334H8.06145C8.4691 13.3334 8.67292 13.3334 8.86474 13.2874C9.0348 13.2466 9.19737 13.1792 9.34649 13.0878C9.51468 12.9848 9.65881 12.8406 9.94706 12.5524L17.916 4.58344C18.6064 3.89309 18.6064 2.7738 17.916 2.08344C17.2257 1.39309 16.1064 1.39308 15.416 2.08344L7.44704 10.0524C7.15879 10.3406 7.01466 10.4848 6.91159 10.653C6.82021 10.8021 6.75287 10.9647 6.71204 11.1347C6.66599 11.3265 6.66599 11.5304 6.66599 11.938V13.3334Z"
                                    stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </g>
                            <defs>
                                <clipPath id="clip0_3683_51774">
                                    <rect width="20" height="20" fill="white" />
                                </clipPath>
                            </defs>
                        </svg>
                        <div class="ms-1">
                            Edit
                        </div>
                    </a>
                </div> --}}
            </div>

            {{-- Business Information --}}

            <div class="rs1-wrapper w-100 mt-4">
                <div class="w-100 rs1-account-details text-center">
                    Business Information
                </div>

                <div class="rs1-details-wrapper d-flex justify-content-center align-items-center flex-col gap-3 w-100">
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Comapny Name:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->business_info->company_name ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Business Start Month:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ numberToMonth($merchant->business_info->start_month) ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Business Start Year:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->business_info->start_year ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Tax ID:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->business_info->tax_id ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Business Type:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->business_info->business_type ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Average Monthly Spend:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ formatCurrency($merchant->business_info->avg_monthly_spend) ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Annual Revenue:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ formatCurrency($merchant->business_info->annual_revenue) ?? '' }}
                        </div>
                    </div>

                </div>

                {{-- <div class="w-100 d-flex p-3 pt-0 justify-content-center align-items-center">
                    <a class="col-12 rs1-footer-button d-flex justify-content-center align-items-center flex-row"
                        href="">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <g clip-path="url(#clip0_3683_51774)">
                                <path
                                    d="M9.16602 3.33344H5.66602C4.26588 3.33344 3.56582 3.33344 3.03104 3.60593C2.56063 3.84561 2.17818 4.22806 1.9385 4.69847C1.66602 5.23324 1.66602 5.93331 1.66602 7.33344V14.3334C1.66602 15.7336 1.66602 16.4336 1.9385 16.9684C2.17818 17.4388 2.56063 17.8213 3.03104 18.061C3.56582 18.3334 4.26588 18.3334 5.66602 18.3334H12.666C14.0661 18.3334 14.7662 18.3334 15.301 18.061C15.7714 17.8213 16.1538 17.4388 16.3935 16.9684C16.666 16.4336 16.666 15.7336 16.666 14.3334V10.8334M6.66599 13.3334H8.06145C8.4691 13.3334 8.67292 13.3334 8.86474 13.2874C9.0348 13.2466 9.19737 13.1792 9.34649 13.0878C9.51468 12.9848 9.65881 12.8406 9.94706 12.5524L17.916 4.58344C18.6064 3.89309 18.6064 2.7738 17.916 2.08344C17.2257 1.39309 16.1064 1.39308 15.416 2.08344L7.44704 10.0524C7.15879 10.3406 7.01466 10.4848 6.91159 10.653C6.82021 10.8021 6.75287 10.9647 6.71204 11.1347C6.66599 11.3265 6.66599 11.5304 6.66599 11.938V13.3334Z"
                                    stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </g>
                            <defs>
                                <clipPath id="clip0_3683_51774">
                                    <rect width="20" height="20" fill="white" />
                                </clipPath>
                            </defs>
                        </svg>
                        <div class="ms-1">
                            Edit
                        </div>
                    </a>
                </div> --}}
            </div>

            {{-- Address Information --}}

            <div class="rs1-wrapper w-100 mt-4">
                <div class="w-100 rs1-account-details text-center">
                    Address Information
                </div>

                <div class="rs1-details-wrapper d-flex justify-content-center align-items-center flex-col gap-3 w-100">
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Address:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $expload[0] ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Country:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->address_info->country ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            State:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->address_info->state ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            City:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->address_info->city ?? '' }}
                        </div>
                    </div>

                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            ZIP Code:
                        </div>
                        <div class="w-100 mt-1 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $merchant->address_info->zip ?? '' }}
                        </div>
                    </div>

                </div>

                {{-- <div class="w-100 d-flex p-3 pt-0 justify-content-center align-items-center">
                    <a class="col-12 rs1-footer-button d-flex justify-content-center align-items-center flex-row"
                        href="">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <g clip-path="url(#clip0_3683_51774)">
                                <path
                                    d="M9.16602 3.33344H5.66602C4.26588 3.33344 3.56582 3.33344 3.03104 3.60593C2.56063 3.84561 2.17818 4.22806 1.9385 4.69847C1.66602 5.23324 1.66602 5.93331 1.66602 7.33344V14.3334C1.66602 15.7336 1.66602 16.4336 1.9385 16.9684C2.17818 17.4388 2.56063 17.8213 3.03104 18.061C3.56582 18.3334 4.26588 18.3334 5.66602 18.3334H12.666C14.0661 18.3334 14.7662 18.3334 15.301 18.061C15.7714 17.8213 16.1538 17.4388 16.3935 16.9684C16.666 16.4336 16.666 15.7336 16.666 14.3334V10.8334M6.66599 13.3334H8.06145C8.4691 13.3334 8.67292 13.3334 8.86474 13.2874C9.0348 13.2466 9.19737 13.1792 9.34649 13.0878C9.51468 12.9848 9.65881 12.8406 9.94706 12.5524L17.916 4.58344C18.6064 3.89309 18.6064 2.7738 17.916 2.08344C17.2257 1.39309 16.1064 1.39308 15.416 2.08344L7.44704 10.0524C7.15879 10.3406 7.01466 10.4848 6.91159 10.653C6.82021 10.8021 6.75287 10.9647 6.71204 11.1347C6.66599 11.3265 6.66599 11.5304 6.66599 11.938V13.3334Z"
                                    stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </g>
                            <defs>
                                <clipPath id="clip0_3683_51774">
                                    <rect width="20" height="20" fill="white" />
                                </clipPath>
                            </defs>
                        </svg>
                        <div class="ms-1">
                            Edit
                        </div>
                    </a>
                </div> --}}
            </div>

            {{-- Buttons --}}

            <div class="col-12 mt-3">
                <div class="col-12 mt-4 d-flex justify-content-center gap-3 align-items-center flex-md-row flex-col">
                    <a href="{{ route('onboarding.address', $enc_id) }}" wire:loading.attr="disabled"
                        class="col-md-auto col-12 text-center invoice-reject-button">
                        Back
                    </a>
                    <a href="javascript:void(0)" wire:click="confirmData" wire:loading.attr="disabled"
                        class="w-100 text-center invoice-accept-button">
                        <b wire:loading>
                            <span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>
                            Processing ...
                        </b>
                        <b wire:loading.remove>
                            {{ $merchant->account_type == 'merchant' ? 'Submit to complete sign up' : 'Submit to
                            complete sign up' }}
                        </b>
                    </a>
                </div>
            </div>
        </div>
    </div>

    @push('steps')
    @include('auth.includes.steps', ['step' => 6])
    @endpush
</div>
@include('auth.includes.customer_io_tracking')
@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
            anonymousId = localStorage.getItem('anonymousId');
            // Generate a new anonymous ID if it doesn't exist
            if (!anonymousId) {
                anonymousId = generateUniqueId(); // Implement your unique ID generation logic
                localStorage.setItem('anonymousId', anonymousId);
            }

            document.getElementById('customer_io_anonymous_id').value = anonymousId;

            let attributesArray = [];

            let attributesArrayResult = pullDeviceIpInfo();
            if (attributesArrayResult) {
                attributesArray = attributesArrayResult;
            }

            let event_name = 'RegisterPageStep6ReviewInfo';

            let flag = 'PageView';
            //if (country.toLowerCase() === 'united states') {
            let response1 = trackCustomerEvent(event_name, attributesArray, flag);
            //}

            if (response1 == null) {
                let attributesObject = {};


                let event_name2 = 'sign_up_info_reviewed';

                let flag2 = 'AnonymousEvent';
                //if (country.toLowerCase() === 'united states') {
                trackCustomerEvent(event_name2, attributesObject, flag2);
                //}
            }
        });
</script>
@endpush
@script
<script>
    document.addEventListener('livewire:initialized', () => {
            const data = {
                id: document.getElementById('customer_io_anonymous_id').value
            };
            $wire.dispatch('setAnonymousIdFn', data);
        });
</script>
<script>
    function initApollo() {
            var n = Math.random().toString(36).substring(7),
                o = document.createElement("script");
            o.src = "https://assets.apollo.io/micro/website-tracker/tracker.iife.js?nocache=" + n, o.async = !0, o.defer = !
                0,
                o.onload = function() {
                    window.trackingFunctions.onLoad({
                        appId: "663369ec3b5900043a7724e9"
                    })
                },
                document.head.appendChild(o)
        }
        initApollo();
</script>
@endscript