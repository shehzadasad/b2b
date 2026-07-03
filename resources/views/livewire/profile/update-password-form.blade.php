<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component {
    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Update the password for the currently authenticated user.
     */
     public function updatePassword(): void
{
    try {
        $validated = $this->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ]);
    } catch (ValidationException $e) {
        $this->reset('current_password', 'password', 'password_confirmation');

        // Flash the error messages to the session for use in the view
        $this->setErrorBag($e->validator->errors());

        return;
    }

    Auth::user()->update([
        'password' => Hash::make($validated['password']),
    ]);

    $this->reset('current_password', 'password', 'password_confirmation');

    $this->dispatch('alert_pop', 'success', 'Information updated successfully');
}

}; ?>


<form wire:submit="updatePassword" class="w-100">
    @include('layouts.includes.loader')
    <div class="form-group mb-3">
        <label for="update_password_current_password" style="font-size: 14px; font-weight: 600; color:#344054">
            Current Password
        </label>
        <input type="password" placeholder="Enter current password..." wire:model="current_password"
            id="update_password_current_password" name="current_password" required autocomplete="current-password"
            class="form-control">
        @error('current_password')
        <div class="mt-2 invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>

    <div class="form-group mb-3">
        <label for="update_password_password" style="font-size: 14px; font-weight: 600; color:#344054">
            New Password
        </label>
        <input type="password" placeholder="Enter new password..." wire:model="password" id="update_password_password"
            name="password" required autocomplete="new-password" class="form-control">
        @error('password')
        <div class="mt-2 invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>

    <div class="form-group mb-3">
        <label for="update_password_password_confirmation" style="font-size: 14px; font-weight: 600; color:#344054">
            Confirm Password
        </label>
        <input type="password" placeholder="Confirm new password..." wire:model="password_confirmation"
            id="update_password_password_confirmation" name="password_confirmation" required autocomplete="new-password"
            class="form-control">
        @error('password_confirmation')
        <div class="mt-2 invalid-feedback">
            {{ $message }}
        </div>
        @enderror
    </div>

    <div class="col-12 mt-4 text-end">
        <button type="submit" class="col-md-auto col-12 invoice-accept-button">
            Update Password
        </button>
    </div>

</form>