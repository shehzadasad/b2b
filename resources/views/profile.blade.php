<x-app-layout>
    @include('layouts.includes.loader')
    {!! generateBreadcrumb([['name' => 'Settings', 'url' => '#'], ['name' => 'Profile', 'url' => '#']], 2) !!}
    <div style="border-radius: 12px;"
        class="d-flex p-3 pt-0 bg-white justify-content-md-start justify-content-center flex-col col-12 align-items-center">
        <div class="w-100 main-heading text-md-start text-center">
            Profile
        </div>
        <div class="w-100 white-label-configuration-sub-text text-md-start text-center">
            You can update your profile here
        </div>
        <div class="mt-4 w-100 company-logo-wrapper d-flex justify-content-center align-items-center flex-col">
            <div class="cl-heading w-100 text-start">
                Personal Information
            </div>
            <div class="cl-sub-heading w-100 text-start">
                Update your personal details.
            </div>
            <div class="w-100 mt-3">
                <livewire:profile.update-profile-information-form />
            </div>
        </div>

        <div class="mt-4 w-100 company-logo-wrapper d-flex justify-content-center align-items-center flex-col">
            <div class="cl-heading w-100 text-start">
                Password
            </div>
            <div class="cl-sub-heading w-100 text-start">
                Please enter your current password to change your password.
            </div>
            <div class="w-100 mt-3">
                <livewire:profile.update-password-form />
            </div>
        </div>

        <div class="mt-4 w-100 company-logo-wrapper d-flex justify-content-center align-items-center flex-col">
            <div class="cl-heading w-100 text-start">
                Company Logo
            </div>
            <div class="cl-sub-heading w-100 text-start">
                Please upload your company logo.
            </div>
            <div class="w-100 mt-3">
                <livewire:profile.upload-company-logo />
            </div>
        </div>
    </div>
</x-app-layout>