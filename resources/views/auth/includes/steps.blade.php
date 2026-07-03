<?php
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
?>

<footer class="footer-wrapper">
    <div class="process-steps-wrapper d-flex justify-content-between">
        <!-- Step 1 -->
        <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
            <div class="position-relative d-flex align-items-end">
                @if ($step > 1)
                {!! $tiksvg !!}
                @else
                <p class="{{ $step == 1 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                @endif
                <p class="{{ $step >= 1 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
            </div>
            <p class="{{ $step >= 1 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                STEP 1
            </p>
            <p
                class="{{ $step >= 1 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text text-center">
                Setup
                <br>
                Credentials
            </p>
        </div>

        <!-- Step 2 -->
        <div style="margin-left: 15pt"
            class="align-items-center d-flex justify-content-center flex-column process-step-container">
            <div class="position-relative d-flex align-items-end">
                @if ($step > 2)
                {!! $tiksvg !!}
                @else
                <p class="{{ $step == 2 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                @endif
                <p class="{{ $step >= 2 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
            </div>
            <p class="{{ $step >= 2 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                STEP 2
            </p>
            <p
                class="text-center {{ $step >= 2 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                Email
                <br>
                Verification
            </p>
        </div>

        <!-- Step 3 -->
        <div style="margin-left: 15pt"
            class="align-items-center d-flex justify-content-center flex-column process-step-container">
            <div class="position-relative d-flex align-items-end">
                @if ($step > 3)
                {!! $tiksvg !!}
                @else
                <p class="{{ $step == 3 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                @endif
                <p class="{{ $step >= 3 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
            </div>
            <p class="{{ $step >= 3 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                STEP 3
            </p>
            <p
                class="text-center {{ $step >= 3 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                Business
                <br>
                Information
            </p>
        </div>

        <!-- Step 4 -->
        <div style="margin-left: 15pt"
            class="align-items-center d-flex justify-content-center flex-column process-step-container">
            <div class="position-relative d-flex align-items-end">
                @if ($step > 4)
                {!! $tiksvg !!}
                @else
                <p class="{{ $step == 4 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                @endif
                <p class="{{ $step >= 4 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
            </div>
            <p class="{{ $step >= 4 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                STEP 4
            </p>
            <p
                class="text-center {{ $step >= 4 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                Contact
                <br>
                Information
            </p>
        </div>

        <!-- Step 5 -->
        <div style="margin-left: 15pt"
            class="align-items-center d-flex justify-content-center flex-column process-step-container">
            <div class="position-relative d-flex align-items-end">
                @if ($step > 5)
                {!! $tiksvg !!}
                @else
                <p class="{{ $step == 5 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                @endif
            </div>
            <p class="{{ $step >= 5 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                STEP 5
            </p>
            <p
                class="text-center {{ $step >= 5 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                Review
                <br>
                Information
            </p>
        </div>
    </div>
</footer>