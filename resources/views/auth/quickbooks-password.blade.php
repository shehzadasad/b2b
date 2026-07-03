@extends('layouts.reviewBuyer')

@section('content')

<div class="d-flex justify-content-center align-items-center col-12">
    <div class="col-12 col-md-9 col-lg-8 col-xl-7 d-flex justify-content-center align-items-center flex-col">
        <div class="d-flex justify-content-center align-items-center flex-col">
            <div class="rs1-heading w-100 text-center">
                Set Up Your Password
            </div>
            <div class="rs1-subheading mt-1 text-center">
                Please create a password for your account. Ensure it meets the required criteria.
            </div>
            <div class="col-12 mt-3">
                <form action="{{ route('onboarding.quickbookpassword.submit') }}" method="POST"
                    class="needs-validation w-100">
                    @csrf
                    <input type="hidden" name="id" value="{{ $userId }}">
                    <div class="form-group">
                        <input type="password" id="password" placeholder="Enter Password" name="password"
                            class="form-control" required minlength="8" required maxlength="100">
                        @error('password')
                        <div class="invalid-feedback mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="form-group mt-3">
                        <input type="password" id="password_confirmation" name="password_confirmation"
                            class="form-control" placeholder="Confirm Password" required minlength="8" maxlength="100">
                        @error('password_confirmation')
                        <div class="invalid-feedback mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 d-flex justify-content-center align-items-center mt-3">
                        <button class="rs1-next-button col-12 text-center">
                            Submit and Sign Up
                            </span>
                        </button>
                    </div>
                </form>

                <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
                    @php

                    $tiksvg = ' <svg width="25" height="24" viewBox="0 0 25 24" fill="none"
                        xmlns="http://www.w3.org/2000/svg">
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
                            <div
                                class="align-items-center d-flex justify-content-center flex-column process-step-container">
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


                            <div
                                class="align-items-center d-flex justify-content-center flex-column process-step-container">
                                <div class="position-relative d-flex align-items-end">
                                    {!! $tiksvg !!}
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
                                    <p class="ongoing-step m-0"></p>
                                </div>
                                <p class="number-steps-ongoing number-steps-text mt-3 mb-0">STEP 3</p>
                                <p class="description-steps-ongoing description-steps-text">Setup Password & Submit</p>
                            </div>
                        </div>
                    </footer>

                </div>
            </div>

        </div>
    </div>


</div> @endsection