<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.reviewBuyer')] class extends Component {}; ?>


<div class="col-12 d-flex justify-content-center align-items-center flex-col">
    <div class="col-12 col-md-8 col-lg-7 col-xl-6 d-flex justify-content-center align-items-center flex-col">
        <div class="rs1-heading w-100 text-center">
            This information will be used to create an account for you
        </div>
        <div class="rs1-subheading mt-1 text-center">
            Please review and update your registration information. This information will be used to create an account
            for you
        </div>
        <div class="col-12 mt-4">
            <input placeholder="Password" type="password" class="form-control" id="password">
        </div>
        <div class="col-12 mt-3">
            <input placeholder="Confirm Password" type="password" class="form-control" id="c_password">
        </div>
        <div class="col-12 d-flex justify-content-center align-items-center mt-3">
            <a href="{{ route('success-screen') }}" class="rs1-next-button col-12 text-center" href="">
                Submit and Sign Up
            </a>
        </div>
        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
            Steps add krny hein Muhammad Ullah bro :-p
        </div>
    </div>
</div>
