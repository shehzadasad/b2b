<?php

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    #[Locked]
    public string $id = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Mount the component.
     */
    public function mount($id): void
    {
        $this->id = $id;
    }

    /**
     * Reset the password for the given user.
     */
    public function resetPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        try {
            $user = \App\Models\User::where('id', decrypt($this->id))->first();
            if ($user) {
                $user->password = Hash::make($this->password);
                $user->save();
                $this->dispatch('alert_pop', 'success', 'Password updated successfully');
                sleep(1);
                $this->redirectRoute('login');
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
'supporting_text'=>'Please choose your new password to get access to the portal'])

    <form wire:submit="resetPassword">
        <!-- Email Address -->
        <!-- Password -->
        <div class="mt-4">
            <x-text-input wire:model="password" placeholder="Password" id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">

            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="block mt-1 w-full"
                          type="password"  placeholder="Confirm Password"
                          name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="d-flex justify-content-between mt-4">
            <a href="{{route('login')}}" class="sign-in-text">
                {{ __('Login to account') }}
            </a>
            <button type="submit" class=" btn continue-btn">
                {{ __('Update') }}
            </button>
        </div>
    </form>
</div>
