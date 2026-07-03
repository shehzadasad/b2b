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
                        Seller/Merchant
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        First Name:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite->first_name??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Last Name:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite->last_name??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Phone Number:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite_json->full_phone_number??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Email Address:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite->email??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Company Name:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite_json->company_name??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Start Month:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{numberToMonth($invite_json->start_month)??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Start Year:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite_json->start_year??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        TaxId:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite_json->tax_id??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Business Type:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite_json->business_type??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Annual Revenue:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{formatCurrency($invite_json->annual_revenue)??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Average Monthly Spend:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{formatCurrency($invite_json->avg_monthly_spend)??''}}
                    </div>
                </div>

                @php
                    if ($invite_json->address){
                    $expload = explode(',', $invite_json->address);
                    }
                @endphp

                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Address:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$expload[0]??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        City:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite_json->city??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        State:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite_json->state??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Zip:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite_json->zip??''}}
                    </div>
                </div>
                <div class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-row">
                    <div class="w-100 rs1-details-left d-flex justify-content-start align-items-center">
                        Country:
                    </div>
                    <div class="w-100 rs1-details-right d-flex justify-content-start align-items-center">
                        {{$invite_json->country??''}}
                    </div>
                </div>
            </div>
            @if($invite_through =="invoice")

                @if($invite->pending_invoce && $invite->pending_invoce->status=='pending')
                    <div class="w-100 d-flex p-3 pt-0 justify-content-md-end justify-content-center align-items-center">
                        <a href="{{route('customer.invite.new.merchant.edit',$invite->invite_token)}}"
                           class="col-12 col-md-auto rs1-footer-button d-flex justify-content-center align-items-center flex-row"
                           href="">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                 xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_3683_51774)">
                                    <path
                                        d="M9.16602 3.33344H5.66602C4.26588 3.33344 3.56582 3.33344 3.03104 3.60593C2.56063 3.84561 2.17818 4.22806 1.9385 4.69847C1.66602 5.23324 1.66602 5.93331 1.66602 7.33344V14.3334C1.66602 15.7336 1.66602 16.4336 1.9385 16.9684C2.17818 17.4388 2.56063 17.8213 3.03104 18.061C3.56582 18.3334 4.26588 18.3334 5.66602 18.3334H12.666C14.0661 18.3334 14.7662 18.3334 15.301 18.061C15.7714 17.8213 16.1538 17.4388 16.3935 16.9684C16.666 16.4336 16.666 15.7336 16.666 14.3334V10.8334M6.66599 13.3334H8.06145C8.4691 13.3334 8.67292 13.3334 8.86474 13.2874C9.0348 13.2466 9.19737 13.1792 9.34649 13.0878C9.51468 12.9848 9.65881 12.8406 9.94706 12.5524L17.916 4.58344C18.6064 3.89309 18.6064 2.7738 17.916 2.08344C17.2257 1.39309 16.1064 1.39308 15.416 2.08344L7.44704 10.0524C7.15879 10.3406 7.01466 10.4848 6.91159 10.653C6.82021 10.8021 6.75287 10.9647 6.71204 11.1347C6.66599 11.3265 6.66599 11.5304 6.66599 11.938V13.3334Z"
                                        stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                        stroke-linejoin="round"/>
                                </g>
                                <defs>
                                    <clipPath id="clip0_3683_51774">
                                        <rect width="20" height="20" fill="white"/>
                                    </clipPath>
                                </defs>
                            </svg>
                            <div class="ms-1">
                                Edit
                            </div>
                        </a>
                    </div>
                @endif

            @else

               @if($invite->status=="pending")
                <div class="w-100 d-flex p-3 pt-0 justify-content-md-end justify-content-center align-items-center">
                    <a href="{{route('customer.invite.new.merchant.edit',$invite->invite_token)}}"
                       class="col-12 col-md-auto rs1-footer-button d-flex justify-content-center align-items-center flex-row"
                       href="">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                             xmlns="http://www.w3.org/2000/svg">
                            <g clip-path="url(#clip0_3683_51774)">
                                <path
                                    d="M9.16602 3.33344H5.66602C4.26588 3.33344 3.56582 3.33344 3.03104 3.60593C2.56063 3.84561 2.17818 4.22806 1.9385 4.69847C1.66602 5.23324 1.66602 5.93331 1.66602 7.33344V14.3334C1.66602 15.7336 1.66602 16.4336 1.9385 16.9684C2.17818 17.4388 2.56063 17.8213 3.03104 18.061C3.56582 18.3334 4.26588 18.3334 5.66602 18.3334H12.666C14.0661 18.3334 14.7662 18.3334 15.301 18.061C15.7714 17.8213 16.1538 17.4388 16.3935 16.9684C16.666 16.4336 16.666 15.7336 16.666 14.3334V10.8334M6.66599 13.3334H8.06145C8.4691 13.3334 8.67292 13.3334 8.86474 13.2874C9.0348 13.2466 9.19737 13.1792 9.34649 13.0878C9.51468 12.9848 9.65881 12.8406 9.94706 12.5524L17.916 4.58344C18.6064 3.89309 18.6064 2.7738 17.916 2.08344C17.2257 1.39309 16.1064 1.39308 15.416 2.08344L7.44704 10.0524C7.15879 10.3406 7.01466 10.4848 6.91159 10.653C6.82021 10.8021 6.75287 10.9647 6.71204 11.1347C6.66599 11.3265 6.66599 11.5304 6.66599 11.938V13.3334Z"
                                    stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                    stroke-linejoin="round"/>
                            </g>
                            <defs>
                                <clipPath id="clip0_3683_51774">
                                    <rect width="20" height="20" fill="white"/>
                                </clipPath>
                            </defs>
                        </svg>
                        <div class="ms-1">
                            Edit
                        </div>
                    </a>
                </div>
                @endif
            @endif

        </div>
        <div
            class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
            {{--            <a class="rs1-back-button w-100 text-center" href="">--}}
            {{--                Back--}}
            {{--            </a>--}}
            @if($invite_through =="invoice")

                @if($invite->pending_invoce && $invite->pending_invoce->status=='pending')
                    <a class="rs1-next-button w-100 text-center"
                       wire:click="previewInvoice('{{$invite->invite_token}}')" href="javascript:void(0)">
                        Next: Review Invoice
                    </a>
                @else
                    <b class="text-danger">The buyer has cancled the invitation </b>
                @endif

            @else

                @if($invite->status=="pending")
                <a class="rs1-next-button w-100 text-center"
                   href="{{route('customer.invite.new.merchant.set.password',$invite->invite_token)}}">
                    Next: Setup Password
                </a>
                @endif
            @endif


        </div>
        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">


            @php
                if (!isset($step)) {
                    $step = 1;
                }

                $tiksvg = ' <svg
                            width="25"
                            height="24"
                            viewBox="0 0 25 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <path
                                d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                                fill="#FF007A"
                            />
                            <path
                                d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                                stroke="#FF007A"
                                stroke-width="1.5"
                            />
                            <path
                                fill-rule="evenodd"
                                clip-rule="evenodd"
                                d="M17.8107 7.39016L10.6507 14.3002L8.75073 12.2702C8.40073 11.9402 7.85073 11.9202 7.45073 12.2002C7.06073 12.4902 6.95073 13.0002 7.19073 13.4102L9.44073 17.0702C9.66073 17.4102 10.0407 17.6202 10.4707 17.6202C10.8807 17.6202 11.2707 17.4102 11.4907 17.0702C11.8507 16.6002 18.7207 8.41016 18.7207 8.41016C19.6207 7.49016 18.5307 6.68016 17.8107 7.38016V7.39016Z"
                                fill="white"
                            />
                        </svg>';

            @endphp
            <footer class="footer-wrapper">
                <div class="process-steps-wrapper d-flex justify-content-between">
                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            @if($step==1)
                                <p class="{{($step==1)?'ongoing-step':'upcoming-step'}} m-0"></p>
                            @else
                                {!! $tiksvg !!}
                            @endif
                            <p class="{{($step>=1)?'on-going-hr-line':'upcoming-hr-line'}} hr-line"></p>
                        </div>
                        <p class="{{($step>=1)?'number-steps-ongoing':'number-steps-upcoming'}} number-steps-text mt-3 mb-0">
                            STEP
                            1</p>
                        <p class="{{($step>=1)?'description-steps-ongoing':'description-steps-upcoming'}} description-steps-text">
                            Review Information for Signup</p>
                    </div>

                    @if($invite_through =="invoice")
                        <div
                            class="align-items-center d-flex justify-content-center flex-column process-step-container">
                            <div class="position-relative d-flex align-items-end">
                                @if($step > 2)
                                    {!! $tiksvg !!}
                                @else
                                    <p class="{{($step==2)?'ongoing-step':'upcoming-step'}} m-0"></p>
                                @endif
                                <p class="{{($step>=2)?'on-going-hr-line':'upcoming-hr-line'}} hr-line"></p>
                            </div>
                            <p class="{{($step>=2)?'number-steps-ongoing':'number-steps-upcoming'}} number-steps-text mt-3 mb-0">
                                STEP
                                2</p>
                            <p class="{{($step>=2)?'description-steps-ongoing':'description-steps-upcoming'}} description-steps-text">
                                Review Invoice Information
                            </p>
                        </div>
                    @endif


                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            <p class="upcoming-step m-0"></p>
                        </div>
                        <p class="number-steps-upcoming number-steps-text mt-3 mb-0">
                            STEP {{$invite_through =="invoice"?3:2}}</p>
                        <p class="description-steps-upcoming description-steps-text">Setup Password Approve/Submit</p>
                    </div>
                </div>
            </footer>


        </div>
    </div>
</div>
