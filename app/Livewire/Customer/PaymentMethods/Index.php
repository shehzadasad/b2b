<?php

namespace App\Livewire\Customer\PaymentMethods;

use App\Models\StripeUserPaymentMethod;
use Exception;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Livewire\WithPagination;
use Stripe\Stripe;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $perPage = 12;
    public $currentPage = 1;
    public $q = '';

    public $add = false;

    public $card_number = '';
    public $card_expiry = '';

    public $cvv = '';

    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    public function rules()
    {

        return [
            'card_number' => ['required','numeric', 'digits_between:13,19'],
            'card_expiry' => [
                'required',
                function ($attribute, $value, $fail) {
                    // Check if the value matches either 'mm/yy' or 'mm/yyyy' format
                    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2}|\d{4})$/', $value)) {
                        $fail('The '.$attribute.' format is invalid. Please use either mm/yy (e.g., 08/26) or mm/yyyy (e.g., 08/2026).');
                    } else {
                        // Separate month and year
                        $parts = explode('/', $value);
                        $month = $parts[0];
                        $year = strlen($parts[1]) === 2 ? '20' . $parts[1] : $parts[1];

                        // Create a Carbon date object for comparison
                        $expiryDate = \Carbon\Carbon::create($year, $month, 1)->endOfMonth();

                        // Check if expiry date is valid (after or equal to today's date)
                        if (!$expiryDate->isSameDay(\Carbon\Carbon::today()) && $expiryDate->isPast()) {
                            $fail('The '.$attribute.' must be a date after or equal to today.');
                        }
                    }
                },
            ],
            'cvv' => ['required', 'numeric', 'digits:3']
        ];
    }


    public \App\Models\User $user;

    protected $listeners = [
        'markDefaultFn' => 'markDefault'
        ];



    public function mount()
    {
        $this->user = loggedInUser();
    }

    public function setsortBy($field)
    {
        if ($this->sortBy === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortDirection = 'asc';
        }
        $this->sortBy = $field;

    }

    public function resetSearchFn()
    {
        $this->reset('q');
        $this->sortBy = "created_at";
        $this->sortDirection = "desc";
        $this->resetPage();
    }

    public function searchFn()
    {
        $this->resetPage();

    }

    public function addFn()
    {
        $this->add = !$this->add;
    }

    public function save()
    {
        $validatedData = $this->validate();

        $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));

        $stripeCustomerId = $this->user->stripe_customer_id;

        if(!isset($stripeCustomerId)){
            $full_name = $this->user->first_name . ' ' . $this->user->last_name;

            $stripe_customer = $stripe->customers->create([
                'name' => $full_name,
                'email' => $this->user->email,
            ]);

            if ($stripe_customer) {
                $this->user->stripe_customer_id = $stripe_customer['id'];
                $this->user->save();
            }
        }

        /* create payment method and link with the user */

        list($expiryMonth, $expiryYear) = explode('/', $this->card_expiry);

        try{
        $paymentMethodResponse = $stripe->paymentMethods->create([
            'type' => 'card',
            'card' => [
              'number' => $this->card_number,
              'exp_month' => $expiryMonth,
              'exp_year' => $expiryYear,
              'cvc' =>$this->cvv,
            ],
          ]);

          $stripe->paymentMethods->attach(
            $paymentMethodResponse['id'],
            ['customer' => $this->user->stripe_customer_id]
          );

          // updating previous ones if any
          StripeUserPaymentMethod::where('user_id', $this->user->id)->update(['is_default' => 0]);

          //setting as default
            // Retrieve the customer object from Stripe
            $customer = $stripe->customers->retrieve($this->user->stripe_customer_id);

            // Update the customer's default payment method
            $customer->invoice_settings = [
                'default_payment_method' => $paymentMethodResponse['id']
            ];
            $customer->save();

        /* create record in user stripe payment method */

        $obj = new StripeUserPaymentMethod();
        $obj->user_id = $this->user->id;
        $obj->stripe_customer_id = $this->user->stripe_customer_id;
        $obj->stripe_payment_method = $paymentMethodResponse['id'];
        $obj->last4 = $paymentMethodResponse['card']['last4'];
        $obj->expiry = $this->card_expiry;
        $obj->card_brand = $paymentMethodResponse['card']['brand'];
        $obj->is_default = 1;
        $obj->save();

        $this->dispatch('alert_pop', 'success', 'Information added successfully');
        $this->addFn();

        }catch(Exception $e){
            Log::error('Got an error while creating/linking payment method - '.$e->getMessage());
            $this->dispatch('alert_pop', 'error', 'There was an error. Please try again later');
        }

    }

    public function markDefault($id){
        try{
            $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));

            // updating previous ones if any
            StripeUserPaymentMethod::where('user_id', $this->user->id)->update(['is_default' => 0]);
            $id = decrypt($id);
            $pmObject = StripeUserPaymentMethod::where('id',$id)->first();

            $customer = $stripe->customers->retrieve($this->user->stripe_customer_id);

            // Update the customer's default payment method
            $customer->invoice_settings = [
                'default_payment_method' => $pmObject['stripe_payment_method']
            ];
            $customer->save();

            $pmObject->is_default = 1;
            $pmObject->save();

            // refreshing the list
            $this->render();

            $this->dispatch('alert_pop', 'success', 'Information added successfully');


        }catch (\Exception $e) {
            Log::error("Error marking card default: {$e->getMessage()}");
            $this->dispatch('alert_pop', 'error','There was an error. Please try again later');
        }
    }

    public function render()
    {

        $this->q = trim($this->q);
        $data['payment_methods'] = StripeUserPaymentMethod::where('user_id', $this->user->id)
            ->when($this->q, function ($query) {
                $q = $this->q;
                $query->where(function ($query) use ($q){
                    $query->where('id', 'like', "%{$q}%");
                });

            })
            ->orderBy($this->sortBy, $this->sortDirection)
            ->paginate($this->perPage);


        return view('livewire.customer.payment-methods.index',$data)->layout('layouts.app');
    }
}
