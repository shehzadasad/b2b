<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Illuminate\Support\Facades\Auth;
use Stripe\Exception\StripeException;
use App\Models\User;
use App\Models\UserSubscription;
use Stripe\Stripe;

use App\Traits\CustomerIo;

new #[Layout('layouts.app')] class extends Component {

    public $user;
    public $add = false;
    public string $clientSecret;
    public $active_subscription = null;
    public $stripe_subscription_details = null;
    public $subscriptions = [];
    public $company;

    use CustomerIo;

    public function mount()
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->loadData();


    }

    public function loadData()
    {
        $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));
        if ($this->company->stripe_id == null) {
            $full_name = $this->company->company_name;

            $stripe_customer = $stripe->customers->create([
                'name' => $full_name,
                'email' => $this->user->email,
            ]);

            if ($stripe_customer) {
                $this->company->stripe_id = $stripe_customer['id'];
                $this->company->save();
            }
        }
        $customerObj = $stripe->customers->retrieve($this->company->stripe_id, ['expand' => ['subscriptions']]);


        if ($customerObj && sizeof($customerObj->subscriptions->data) != 0) {
            $stripe_status = $customerObj->subscriptions->data[0]->status;

            $user_subscription = null;
            $this->stripe_subscription_details = $customerObj->subscriptions->data[0]->toArray();
            if ($stripe_status == 'active') {
                $recordExist = UserSubscription::where('company_id', $this->company->id)->where('stripe_subscription_id', $customerObj->subscriptions->data[0]->id)->where('stripe_customer_id', $this->company->stripe_id)->first();
                if ($recordExist) {
                    $recordExist->status = 'ACTIVE';
                    $recordExist->save();
                    $this->active_subscription = $recordExist;
                    updateUserIntegrationConfig($this->company->id, 'package_subscription', 'completed', true);
                    $this->company->save();
                } else {
                    $user_subscription = new UserSubscription();
                    $user_subscription->user_id = $this->user->id;
                    $user_subscription->company_id = $this->company->id;
                    $user_subscription->stripe_customer_id = $this->company->stripe_id;
                    $user_subscription->stripe_subscription_id = $customerObj->subscriptions->data[0]->id;
                    $user_subscription->stripe_price_id = $customerObj->subscriptions->data[0]->plan['id'];
                    $user_subscription->status = 'ACTIVE';
                    $user_subscription->save();
                    $this->active_subscription = $user_subscription;
                    updateUserIntegrationConfig($this->company->id, 'package_subscription', 'completed', true);
                    $this->company->save();

                    try {
                        $attributesArray = ['userId' => $this->user->id, 'company_id' => $this->company->id];

                        $customerIoResponse = $this->trackEvent($this->user->id, 'subscription_chosen', $attributesArray);

                        $price = $stripe->prices->retrieve($customerObj->subscriptions->data[0]->plan['id']);
                        $product = $stripe->products->retrieve($price->product, []);

                        $plan_name = @$product->name;

                        $attributesArray2 = ['stripe_plan' => $plan_name];

                        $updateCompany = $this->updateCompany($this->company->company_name, $attributesArray2);

                    } catch (\Exception $e) {
                        Log::error('Error during tracking info in customer.io - ' . $e->getMessage());
                    }
                }
            }
        }
        // Get active subscriptions
        //$subscriptions = $customerObj->subscriptions->all();
        try {
            $subscriptions = $customerObj->subscriptions->all();
        } catch (\Stripe\Exception\ApiErrorException $e) {
            dd($e->getMessage());
        }

        // session create
        try {
            $session = $stripe->customerSessions->create([
                'customer' => $this->company->stripe_id,
                'components' => ['pricing_table' => ['enabled' => true]],
            ]);

            $this->clientSecret = $session->client_secret;
        } catch (StripeException $e) {
            dd($e->getMessage()); // Handle error for debugging (replace with proper error handling)
        }
    }

    public function confirmDelete($recordId)
    {
        dd('delete');
    }

}; ?>
@push('js')
    <script async src="https://js.stripe.com/v3/pricing-table.js"></script>
@endpush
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
                        @if($active_subscription)
                            Subscriptions
                        @else
                            Inactive Account Alert!
                        @endif
                    </h2>
                </div>
            </div>
        </div>
        <div class="card-body">
            @if(!$active_subscription)
                <div class="col-md-12">
                    <p>Sorry, you don't have an active subscription. Please subscribe a plan from following
                        packages:</p>
                </div>
                <stripe-pricing-table pricing-table-id="prctbl_1OoqAwBwrcDavfN825zk7Jpe"
                                      publishable-key="pk_live_51JCLwqBwrcDavfN8vYQ7PqswGDkduGxMjMEXRBIZJANW22ngRhcD8nmJie8QJ3YhJjIpBm8xFnTl683fgQGqNkRw00XlGfz3Ey"
                                      customer-session-client-secret="{{$clientSecret}}">
                    @else
                        {{-- wire:click="confirmDelete({{ $active_subscription->id }})"
                        <a class="btn btn-sm btn-danger" href="javascript:void(0)"
                            wire:confirm.prompt="Are you sure?\n\nType DELETE to confirm|DELETE" disabled><i
                                class="fa fa-trash"></i>Delete</a> --}}

                        <div class="table-responsive">
                            <table class="table border-0 table-borderless">
                                <thead style="background: #F9FAFB">
                                <tr class="border-bottom">
                                    <th>
                                        <span
                                            style="border-radius: 2px;
                                        color: #475467">
                                            Subscription ID
                                        </span>
                                    </th>
                                    <th>
                                        <span
                                            style="border-radius: 2px;
                                        color: #475467">
                                            Creation Date
                                        </span>
                                    </th>
                                    <th>
                                        <span
                                            style="border-radius: 2px;
                                        color: #475467">
                                            Plan Amount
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
                                <tr class="border-bottom">
                                    <td
                                        style="color:#5D6481;
                                       font-size: 14px;
                                       font-weight: 400;">
                                        {{ $stripe_subscription_details['id'] }}</td>
                                    <td
                                        style="color:#5D6481;
                                       font-size: 14px;
                                       font-weight: 400;">
                                        {{ UsDateFormat($stripe_subscription_details['created']) }}</td>
                                    <td
                                        style="color:#5D6481;
                                       font-size: 14px;
                                       font-weight: 400;">
                                        @php $formattedAmount = number_format($stripe_subscription_details['plan']['amount']/100, 2); @endphp
                                        {{strtoupper($stripe_subscription_details['plan']['currency'])}} {{$formattedAmount}}
                                    </td>
                                    <td
                                        style="color:#5D6481;
                                       font-size: 14px;
                                       font-weight: 400;">
                                        @php
                                            $convertedStatus = ucfirst($stripe_subscription_details['status']);
                                            echo $convertedStatus;
                                        @endphp
                                        {{ $convertedStatus }}
                                    </td>
                                    <td
                                        style="color:#5D6481;
                                       font-size: 14px;
                                       font-weight: 400;">
                                        <a class="d-flex justify-content-start align-items-center"
                                           wire:click="confirmDelete({{ $active_subscription->id }})"
                                           wire:confirm.prompt="Are you sure?\n\nType DELETE to confirm|DELETE"
                                           href="javascript:void(0)">
                                            <svg class="ms-3" width="20" height="20" viewBox="0 0 20 20"
                                                 fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <path
                                                    d="M13.3333 5.0013V4.33464C13.3333 3.40121 13.3333 2.9345 13.1517 2.57798C12.9919 2.26438 12.7369 2.00941 12.4233 1.84962C12.0668 1.66797 11.6001 1.66797 10.6667 1.66797H9.33333C8.39991 1.66797 7.9332 1.66797 7.57668 1.84962C7.26308 2.00941 7.00811 2.26438 6.84832 2.57798C6.66667 2.9345 6.66667 3.40121 6.66667 4.33464V5.0013M8.33333 9.58464V13.7513M11.6667 9.58464V13.7513M2.5 5.0013H17.5M15.8333 5.0013V14.3346C15.8333 15.7348 15.8333 16.4348 15.5608 16.9696C15.3212 17.44 14.9387 17.8225 14.4683 18.0622C13.9335 18.3346 13.2335 18.3346 11.8333 18.3346H8.16667C6.76654 18.3346 6.06647 18.3346 5.53169 18.0622C5.06129 17.8225 4.67883 17.44 4.43915 16.9696C4.16667 16.4348 4.16667 15.7348 4.16667 14.3346V5.0013"
                                                    stroke="#FF007A" stroke-width="1.66667" stroke-linecap="round"
                                                    stroke-linejoin="round"/>
                                            </svg>
                                        </a>
                                    </td>
                                </tr>
                                </tbody>
                            </table>
                        </div>
            @endif
        </div>
    </div>
</div>

