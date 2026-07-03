<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.reviewBuyer')] class extends Component {};
?>

<div class="container col-12 col-md-9 col-lg-8 col-xl-7 mt-3">
    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
        <div class="rs1-heading w-100 text-center">
            This information will be used to create an account for you.
        </div>
        <div class="rs1-wrapper w-100 mt-4">
            <div class="w-100 rs1-account-details text-center">
                Account Details
            </div>
            <div class="rs1-details-wrapper d-flex justify-content-center align-items-center flex-col gap-3 w-100">
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Selected Type:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        Buyer
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        First Name:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        Jordan
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Last Name:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        Olivas
                    </div>
                </div>
            </div>
            <div class="w-100 d-flex p-3 pt-0 justify-content-md-end justify-content-center align-items-center">
                <a href="{{ route('edit-details') }}"
                    class="col-12 col-md-auto rs1-footer-button d-flex justify-content-center align-items-center flex-row"
                    href="">
                    <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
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
            </div>
        </div>
        <div
            class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
            <a class="rs1-back-button w-100 text-center" href="">
                Back
            </a>
            <a href="{{ route('review-invoice') }}" class="rs1-next-button w-100 text-center" href="">
                Next: Review Invoice
            </a>
        </div>
        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
            Steps add krny hein Muhammad Ullah bro :-p
        </div>
    </div>
</div>
