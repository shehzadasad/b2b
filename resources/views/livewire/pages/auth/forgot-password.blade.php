<?php
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use \Illuminate\Support\Carbon;
new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        try {
            $code = mt_rand(1000, 9999);

            $user = \App\Models\User::where('email', $this->email)->first();
            if ($user) {

                $checkexisting = \App\Models\PasswordReset::where('email', $user->email)->orderby('created_at', 'desc')->first();
                if ($checkexisting) {
                    if ($checkexisting->number_email_sent > 4 && Carbon::parse($checkexisting->email_sent_at)->addDay() > Carbon::now()) {
                        $this->dispatch('alert_pop', 'error', 'You already have maximum tried for today.');
                    } else {
                        if (Carbon::parse($checkexisting->email_sent_at)->addDay() < Carbon::now()) {
                            $checkexisting->number_email_sent = 0;
                        } else {
                            $checkexisting->number_email_sent = $checkexisting->number_email_sent + 1;
                        }
                        $checkexisting->token = $user->id;
                        $checkexisting->email_sent_at = Carbon::now();
                        $checkexisting->save();
                        $email = \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\ForgotPassword($user, route('password.reset',encrypt($user->id))));
                        $this->dispatch('alert_pop', 'success', 'Email send successfully');
//                        $this->redirect(route('password.reset',encrypt($checkexisting->id)));
                    }

                } else {
                    $checkexisting = new \App\Models\PasswordReset();
                    $checkexisting->email = $user->email;
                    $checkexisting->number_email_sent = 1;
                    $checkexisting->created_at = Carbon::now();
                    $checkexisting->email_sent_at = Carbon::now();
                    $checkexisting->code = $code;
                    $checkexisting->token = $user->id;
                    $checkexisting->save();

                    $email = \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\ForgotPassword($user, route('password.reset',encrypt($user->id))));
                    $this->dispatch('alert_pop', 'success', 'Email send successfully');
//                    $this->redirect(route('password.reset',encrypt($checkexisting->id)));

                }

            } else {
                $this->dispatch('alert_pop', 'error', 'Email address not found');
            }
        }catch (\Exception $exception){
            $this->dispatch('alert_pop', 'error', 'Please try again later!');
        }

    }
}; ?>

<div>

    @include('auth.includes.heading_and_support_text',
['heading'=>'Reset Password',
'supporting_text'=>'Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.'])


    <!-- Session Status -->

    <form wire:submit="sendPasswordResetLink">
        <!-- Email Address -->
        <div>
            <x-text-input wire:model="email" placeholder="Email Address" id="email" class="block mt-1 w-full" type="email" name="email" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="d-flex justify-content-between mt-4">
            <a href="{{route('login')}}" class="sign-in-text">
                {{ __('Login to account') }}
            </a>
            <button type="submit" class=" btn continue-btn">
                {{ __('Reset') }}
            </button>
        </div>
    </form>
</div>
