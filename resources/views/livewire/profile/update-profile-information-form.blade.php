<?php

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component {
    public string $first_name = '';
    public string $last_name = '';
    public string $email = '';

    /**
     * Mount the component.
     */
    public function mount(): void
    {
        $this->first_name = loggedInUser()->first_name;
        $this->last_name = loggedInUser()->last_name;
    }

    /**
     * Update the profile information for the currently authenticated user.
     */
    public function updateProfileInformation(): void
    {
        $user = loggedInUser();

        try {
            $validated = $this->validate([
                'first_name' => ['required', 'string', 'max:255'],
                'last_name' => ['required', 'string', 'max:255'],
            ]);

            $user->first_name = $this->first_name;
            $user->last_name = $this->last_name;

            $user->save();

            $this->dispatch('alert_pop', 'success', 'Information updated successfully');
        } catch (\Exception $exception) {
            // Flash validation errors to the session for use in the view
            $this->setErrorBag($exception->validator->errors());

            $this->dispatch('alert_pop', 'error', 'There was some error, please try again');
        }
    }
}; 
?>

<form wire:submit="updateProfileInformation" class="w-100">
    @include('layouts.includes.loader')
    <div class="form-group mb-3">
        <label for="first_name" style="font-size: 14px; font-weight: 600; color:#344054">
            First Name
        </label>
        <input type="text" placeholder="Enter first name..." wire:model="first_name" id="first_name" name="first_name"
            required autocomplete="first_name" class="form-control">
        @error('first_name')
        <div class="mt-2 invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>

    <div class="form-group mb-3">
        <label for="last_name" style="font-size: 14px; font-weight: 600; color:#344054">
            Last Name
        </label>
        <input type="text" placeholder="Enter last name..." wire:model="last_name" id="last_name" name="last_name"
            required autocomplete="last" class="form-control">
        @error('last_name')
        <div class="mt-2 invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>

    <div class="col-12 mt-4 text-end">
        <button type="submit" class="col-md-auto col-12 invoice-accept-button">
            Save Changes
        </button>
    </div>
</form>