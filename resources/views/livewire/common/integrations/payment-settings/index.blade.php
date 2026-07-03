<?php
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Auth;
use Stripe\Exception\StripeException;
use App\Models\User;
use App\Models\UserSubscription;
use App\Models\UserStripeAccountDetail;
use App\Models\UserStripeAccountLink;
use Illuminate\Http\RedirectResponse;
use Stripe\Stripe;
use Carbon\Carbon;
use \App\Traits\OatfiConnect;

new #[Layout('layouts.app')] class extends Component {
public  $user;
public $add=false;
public $IsAccountExist,$detailView = false;
public $connectId,$connectAccountLink = null;
public $accountDetails = [];

public function mount(){
    $this->user = loggedInUser();
    $this->loadData();
}

public function loadData()
{
    $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));

    $userConnectAccount = UserStripeAccountDetail::where('user_id',$this->user->id)->whereNull('deleted_at')->first();

    if($userConnectAccount){
        $this->connectId = $userConnectAccount['stripe_account_id'];
        if($userConnectAccount['onboarding_status'] == 1){
            $this->IsAccountExist = true;

            $stripe_account_details = $stripe->accounts->retrieve($this->connectId);
            //dd($stripe_account_details);
            $this->accountDetails['business_profile']['annual_revenue'] = $stripe_account_details['business_profile']['annual_revenue'];
            $this->accountDetails['business_profile']['estimated_worker_count'] = $stripe_account_details['business_profile']['estimated_worker_count'];
            $this->accountDetails['business_profile']['mcc'] = $stripe_account_details['business_profile']['mcc'];
            $this->accountDetails['business_profile']['name'] = $stripe_account_details['business_profile']['name'];
            $this->accountDetails['business_profile']['support_address']['city'] = $stripe_account_details['business_profile']['support_address']['city'];
            $this->accountDetails['business_profile']['support_address']['country'] = $stripe_account_details['business_profile']['support_address']['country'];
            $this->accountDetails['business_profile']['support_address']['line1'] = $stripe_account_details['business_profile']['support_address']['line1'];
            $this->accountDetails['business_profile']['support_address']['line2'] = $stripe_account_details['business_profile']['support_address']['line2'];
            $this->accountDetails['business_profile']['support_address']['postal_code'] = $stripe_account_details['business_profile']['support_address']['postal_code'];
            $this->accountDetails['business_profile']['support_address']['state'] = $stripe_account_details['business_profile']['support_address']['state'];



            $this->accountDetails['business_profile']['support_email'] = $stripe_account_details['business_profile']['support_email'];
            $this->accountDetails['business_profile']['support_phone'] = $stripe_account_details['business_profile']['support_phone'];
            $this->accountDetails['business_profile']['support_url'] = $stripe_account_details['business_profile']['support_url'];
            $this->accountDetails['business_profile']['url'] = $stripe_account_details['business_profile']['url'];

            $this->accountDetails['bank_details']['bank_name'] = $stripe_account_details['external_accounts']['data'][0]['bank_name'];
            $this->accountDetails['bank_details']['country'] = $stripe_account_details['external_accounts']['data'][0]['country'];
            $this->accountDetails['bank_details']['currency'] = $stripe_account_details['external_accounts']['data'][0]['currency'];
            $this->accountDetails['bank_details']['last_4'] = $stripe_account_details['external_accounts']['data'][0]['last4'];
            $this->accountDetails['bank_details']['routing_no'] = $stripe_account_details['external_accounts']['data'][0]['routing_number'];

            $this->accountDetails['type'] = $stripe_account_details['type'];
            $this->accountDetails['created_date'] = date('Y-m-d H:i:s', $stripe_account_details['created']);



        }
    }else{
        // create connect account
        $connectAccount = $stripe->accounts->create(['country' => 'US','type' => 'standard']);

        $new_connect_account = new UserStripeAccountDetail();
        $new_connect_account->user_id = $this->user->id;
        $new_connect_account->stripe_account_id = $connectAccount['id'];
        $new_connect_account->save();

        $this->connectId = $connectAccount['id'];

        //$this->generateOatfiPaymentSetting($new_connect_account);
    }
}

public function generateAccountLink(){
    $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));
    try{

            $accountLink = $stripe->accountLinks->create([
                'account' => $this->connectId,
                'refresh_url' => route('setting.payment.settings'),
                'return_url' => route('setting.payment.settings'),
                'type' => 'account_onboarding',
                ]);

            // Account Link Generation
            $new_link = new UserStripeAccountLink();
            $new_link->user_id = $this->user->id;
            $new_link->stripe_account_id = $this->connectId;
            $new_link->url = $accountLink['url'];
            $new_link->stripe_created_timestamp = Carbon::createFromTimestamp($accountLink['created'])->toDateTimeString();
            $new_link->stripe_expiry_timestamp = Carbon::createFromTimestamp($accountLink['expires_at'])->toDateTimeString();
            $new_link->save();

            Log::info('Connected Account ID: '.$this->connectId);
            $this->connectAccountLink = $accountLink['url'];
            return redirect()->away($this->connectAccountLink);
            }catch (Exception $e) {
                Log::error("Stripe error: {$e->getMessage()}");
                $this->dispatch('alert_pop', 'error',$e->getMessage());
            }
}

public function backBtnClick(){
    $this->detailView = false;
}

public function viewAccountDetails(){
    $this->detailView = true;
}

}; ?>
<div>
<div class="card border-0 shadow">
<div class="card-header">
<div class="row align-items-center">
<div class="col">
<h2 class="fs-5 fw-bold mb-0">
@if($IsAccountExist)
View Account
@else
Connect your Account!
@endif
</h2>
</div>
@if($IsAccountExist && $detailView)
<div class="col text-end">
    <button class="btn btn-sm btn-primary" wire:click="backBtnClick">Back</button>
</div>
@endif
</div>
</div>
<div class="card-body">
@if(!$IsAccountExist)
<div class="row">
<div class="col-md-12">
    <p>Please connect stripe account with our stripe connect so that you can receive payouts.</p>
<p><button class="btn btn-primary" wire:click="generateAccountLink">Click here</button> to connect your account with us.</p>
</div>
</div>
@else
<div class="row">
    @include('layouts.includes.loader')
    @if(!$detailView)
    <div class="col-md-12">
    <p>Thank you! Your account has been successfully connected. <a wire:click="viewAccountDetails">Click here to view more details.</a></p>
    </div>
    @else
    <div class="col-md-5 card shadow mb-3">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h3 class="fs-5 fw-bold mb-0">
                        Business Profile
                    </h3>
                </div>

            </div>
        </div>
        <div class="card-body">
            <div class="row mb-1">
                <div class="col-md-5">
                    <label>Annual Revenue</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['business_profile']['annual_revenue'] ?? '-'}}</p>
                </div>

                <div class="col-md-5">
                    <label>Estimated Worked Count</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['business_profile']['estimated_worker_count'] ?? '-'}}</p>
                </div>

                <div class="col-md-5">
                    <label>MCC</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['business_profile']['mcc'] ?? '-'}}</p>
                </div>


                <div class="col-md-5">
                    <label>Name</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['business_profile']['name'] ?? '-'}}</p>
                </div>

                <div class="col-md-5">
                    <label>URL</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['business_profile']['url'] ?? '-'}}</p>
                </div>

                <div class="col-md-5">
                    <label>Support Email</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['business_profile']['support_email'] ?? '-'}}</p>
                </div>

                <div class="col-md-5">
                    <label>Support Phone</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['business_profile']['support_phone'] ?? '-'}}</p>
                </div>

                <div class="col-md-5">
                    <label>Support URL</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['business_profile']['support_url'] ?? '-'}}</p>
                </div>

                <div class="col-md-5">
                    <label>Support Address</label>
                </div>
                <div class="col-md-7">
                    <p>City: {{$accountDetails['business_profile']['support_address']['city']}}</p>
                    <p>Country: {{$accountDetails['business_profile']['support_address']['country']}}</p>
                    <p>Address Line#1: {{$accountDetails['business_profile']['support_address']['line1']}}</p>
                    <p>Address Line#2: {{$accountDetails['business_profile']['support_address']['line2'] ?? '-'}}</p>
                    <p>Postal Code: {{$accountDetails['business_profile']['support_address']['postal_code']}}</p>
                    <p>State: {{$accountDetails['business_profile']['support_address']['state']}}</p>
                </div>

            </div>
        </div>
    </div>
    <div class="col-md-2"></div>
    <div class="col-md-5 card shadow mb-3">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h3 class="fs-5 fw-bold mb-0">
                        Bank Details
                    </h3>
                </div>

            </div>
        </div>
        <div class="card-body">
            <div class="row mb-1">
                <div class="col-md-5">
                    <label>Bank Name</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['bank_details']['bank_name']}}</p>
                </div>

                <div class="col-md-5">
                    <label>Country</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['bank_details']['country']}}</p>
                </div>

                <div class="col-md-5">
                    <label>Currency</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['bank_details']['currency']}}</p>
                </div>

                <div class="col-md-5">
                    <label>Routing Number</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['bank_details']['routing_no']}}</p>
                </div>

                <div class="col-md-5">
                    <label>Last 4</label>
                </div>
                <div class="col-md-7">
                    <p>{{$accountDetails['bank_details']['last_4']}}</p>
                </div>
            </div>
        </div>
    </div>
    @endif
    </div>
@endif
</div>
</div>
</div>
</div>
