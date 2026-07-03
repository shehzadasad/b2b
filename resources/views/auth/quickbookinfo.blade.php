@extends('layouts.reviewBuyer')
@section('content')
<div class="d-flex justify-content-center align-items-center col-12">
    <div class="col-12 col-md-9 col-lg-8 col-xl-7 d-flex justify-content-center align-items-center flex-col">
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
                        First Name:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{ (isset($company_data['first_name']) && $company_data['first_name'] !== '') ?
                        $company_data['first_name'] : '-' }}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Last Name:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{ (isset($company_data['last_name']) && $company_data['last_name'] !== '') ?
                        $company_data['last_name'] : '-' }}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Phone Number:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{ (isset($company_data['phone_number']) && $company_data['phone_number'] !== '') ?
                        $company_data['phone_number'] : '-' }}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Email Address:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{ $company_data['email'] ?? '-' }}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Company Name:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{ $company_data['company_name'] ?? '-' }}
                    </div>
                </div>
                @php
                $options = [];
                for ($i = 1; $i <= 12; $i++) { $options[$i]=date('F', mktime(0, 0, 0, $i, 10, 2024)); } $optionsYear=[];
                    for ($i=date('Y'); $i>= 1990; $i--) {
                    $optionsYear[$i] = $i;
                    }
                    @endphp
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Start Month:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                            {{($company_data['start_month'])??'-'}}
                        </div>
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Start Year:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                            {{$company_data['start_year']??'-'}}
                        </div>
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Tax ID:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center tax_id">
                            {{ $company_data['tax_id'] ?? '' }}
                        </div>
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Business Type:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ (isset($company_data['business_type']) && $company_data['business_type'] !== '') ?
                            $company_data['business_type'] : '-' }}
                        </div>
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Annual Revenue:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center"
                            id="annualy">
                            {{ $company_data['annual_revenue'] ?? '-' }}
                        </div>
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Average Monthly Spend:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center"
                            id="avg_monthly">
                            {{ $company_data['avg_monthly_spend'] ?? '-' }}
                        </div>
                    </div>


                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Address:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $company_data['address'] ?? '-' }}
                        </div>
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            City:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $company_data['city'] ?? '-' }}
                        </div>
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            State:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $company_data['state'] ?? '-' }}
                        </div>
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Zip:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $company_data['zip'] ?? '-' }}
                        </div>
                    </div>
                    <div
                        class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                        <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                            Country:
                        </div>
                        <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                            {{ $company_data['country'] ?? '-' }}
                        </div>
                    </div>
            </div>

            <div class="w-100 d-flex p-3 pt-0 justify-content-md-end justify-content-center align-items-center">
                <a href="{{ route('onboarding.quickbookinfo.edit', ['id' => encrypt($company_data['user_id'])]) }}">
                    <button type="button" class=" col-12 col-md-auto rs1-footer-button d-flex justify-content-center align-items-center
                        flex-row" href="">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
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
                    </button>
                </a>
            </div>

            @if(!$company_data['all_set'])
            <div class="w-100 d-flex p-3 pt-0 justify-content-center align-items-center">
                <div class="w-100 alert p-2 alert-danger d-flex align-items-center" role="alert">
                    <div>
                        <b>Note:</b> Please complete missing information to proceed further.
                    </div>
                </div>
            </div>
            @endif

        </div>
        <div
            class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
            <a href="{{ route('register') }}" class="rs1-back-button w-100 text-center" href="">
                Back
            </a>
            @if($company_data['all_set'])
            <a href="{{ route('onboarding.quickbooksetpassword', encrypt($company_data['user_id'])) }}"
                class="w-100 text-center rs1-next-button">
                Next: Create Password
            </a>
            @else

            <button disabled="true" class="w-100 disabled-button text-cetner rs1-back-button">
                Next: Create Password
            </button>
            @endif
        </div>

        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
            @php

            $tiksvg = ' <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                    d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                    fill="#FF007A" />
                <path
                    d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                    stroke="#FF007A" stroke-width="1.5" />
                <path fill-rule="evenodd" clip-rule="evenodd"
                    d="M17.8107 7.39016L10.6507 14.3002L8.75073 12.2702C8.40073 11.9402 7.85073 11.9202 7.45073 12.2002C7.06073 12.4902 6.95073 13.0002 7.19073 13.4102L9.44073 17.0702C9.66073 17.4102 10.0407 17.6202 10.4707 17.6202C10.8807 17.6202 11.2707 17.4102 11.4907 17.0702C11.8507 16.6002 18.7207 8.41016 18.7207 8.41016C19.6207 7.49016 18.5307 6.68016 17.8107 7.38016V7.39016Z"
                    fill="white" />
            </svg>';

            @endphp
            <footer class="footer-wrapper">
                <div class="process-steps-wrapper d-flex justify-content-between">
                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            {!! $tiksvg !!}
                            <p class="on-going-hr-line hr-line"></p>
                        </div>
                        <p class="number-steps-ongoing number-steps-text mt-3 mb-0">
                            STEP
                            1</p>
                        <p class="description-steps-ongoing description-steps-text">
                            QuickBooks Sign Up</p>
                    </div>


                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            <p class="ongoing-step m-0"></p>

                            <p class="on-going-hr-line hr-line"></p>
                        </div>
                        <p class="number-steps-ongoing number-steps-text mt-3 mb-0">
                            STEP
                            2</p>
                        <p class="description-steps-ongoing description-steps-text">
                            Review Information
                        </p>
                    </div>

                    <div style="margin-left: -5px"
                        class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            <p class="upcoming-step m-0"></p>
                        </div>
                        <p class="number-steps-upcoming number-steps-text mt-3 mb-0">STEP 3</p>
                        <p class="description-steps-upcoming description-steps-text">Setup Password & Submit</p>
                    </div>
                </div>
            </footer>

        </div>
    </div>
</div>
@endsection
@push('js')
<script>
    document.addEventListener('DOMContentLoaded', function() {
    const taxElement = document.querySelector('.tax_id');
    const value = taxElement.textContent;
            var cleanedValue = value.replace(/\D/g, '');
            if (cleanedValue.length > 2) {
                cleanedValue = cleanedValue.slice(0, 2) + '-' + cleanedValue.slice(2);
            }
    taxElement.textContent = cleanedValue ? cleanedValue : "-" ;

    const avgMonthly = document.getElementById('avg_monthly');
        const annualy = document.getElementById('annualy');
        // Function to format number
        function formatNumber(n) {
            // format number 1000000 to $1,234,567
            return "$" + n.replace(/\D/g, "").replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
        avgMonthly.textContent = formatNumber(avgMonthly.textContent) !== "$"? formatNumber(avgMonthly.textContent) : "-";
        annualy.textContent = formatNumber(annualy.textContent) !== "$"? formatNumber(annualy.textContent) : "-";

});
</script>
@endpush