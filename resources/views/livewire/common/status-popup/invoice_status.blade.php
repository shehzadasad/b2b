<head>
    <style>
        .container-step {
            padding: 50px 20px;
        }

        .btn-show-steps {
            padding: 8px 20px;
            font-size: 16px;
            position: relative;
        }

        .steps-container {
            position: absolute;
            top: calc(100% + 12px);
            left: 50%;
            transform: translateX(-50%);
            width: 90vw;
            max-width: 400px;
            background: #000;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.5);
            opacity: 0;
            visibility: hidden;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            z-index: 100;
        }

        .btn-show-steps:hover .steps-container {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) translateY(2px);
        }

        .steps {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 25px;
            position: relative;
            margin: 0;
        }

        .line-container {
            position: absolute;
            top: 29px;
            left: 35px;
            right: 35px;
            height: 2px;
            background: #333;
            z-index: 1;
        }

        .progress-line {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: #0d6efd;
            width: 0;
            transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .step {
            position: relative;
            z-index: 3;
            text-align: center;
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            max-width: 70px;
        }

        .step-icon {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #000;
            border: 2px solid #333;
            margin-bottom: 8px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            flex-shrink: 0;
            position: relative;
        }

        .step-icon::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 7px;
            height: 7px;
            background: #fff;
            border-radius: 50%;
            opacity: 1;
        }

        .step.active .step-icon {
            border-color: #0d6efd;
            background: #0d6efd;
            transform: scale(1.3);
            box-shadow: 0 0 15px rgba(13, 110, 253, 0.4);
        }

        .step.completed .step-icon {
            border-color: #198754;
            background: #198754;
            box-shadow: 0 0 15px rgba(25, 135, 84, 0.4);
        }

        .step-label {
            font-weight: 500;
            font-size: 9px;
            color: #fff;
            margin: 0;
            text-align: center;
            /*white-space: normal;*/
            white-space:pre-wrap;
            word-wrap: break-word;

        }

        .step.active .step-label {
            color: #0d6efd;
            opacity: 1;
        }

        .step.completed .step-label {
            color: #198754;
            opacity: 1;
        }

        /* Arrow pointing up */
        .steps-container::before {
            content: '';
            position: absolute;
            top: -6px;
            left: 50%;
            transform: translateX(-50%);
            border-left: 6px solid transparent;
            border-right: 6px solid transparent;
            border-bottom: 6px solid #000;
        }

        /* Responsive adjustments */
        @media (max-width: 400px) {
            .steps {
                padding: 18px 20px;
            }

            .line-container {
                top: 27px;
                left: 30px;
                right: 30px;
            }

            .step {
                max-width: 55px;
            }

            .step-icon {
                width: 16px;
                height: 16px;
                margin-bottom: 6px;
            }

            .step-icon::after {
                width: 6px;
                height: 6px;
            }

            .step-label {
                font-size: 9px;
            }
        }
        .btn-link {
          cursor: pointer;
        }
    </style>
</head>

<div class="container text-center">
    <section class="btn-show-steps btn-link ">
        {!! getSVStatusBadge($value) !!}
        @php
          $statuesForPop = popupInvoiceStatusBar($value);
        @endphp
        <div class="steps-container">
            <div class="steps">
                <div class="line-container">
                    <div class="progress-line"></div>
                </div>
                @foreach($statuesForPop['status_keys'] as $key=>$status)
                    @php

                    $class = '';
                    if($key < $statuesForPop['current_index']){
                        $class = 'completed';
                    }elseif($key == $statuesForPop['current_index']){
                        $class = 'active';
                    }

                    @endphp
                    <div class="step {{$class}}" data-step="{{$key}}">
                        <div class="step-icon"></div>
                    </div>

                    <div class="step-label text-capitalize">{{$status}}</div>
                @endforeach
{{--                <div class="step completed" data-step="1">--}}
{{--                    <div class="step-icon"></div>--}}
{{--                    <div class="step-label">Pending</div>--}}
{{--                </div>--}}
{{--                <div class="step active" data-step="2">--}}
{{--                    <div class="step-icon"></div>--}}
{{--                    <div class="step-label">Initiated</div>--}}
{{--                </div>--}}
{{--                <div class="step" data-step="3">--}}
{{--                    <div class="step-icon"></div>--}}
{{--                    <div class="step-label">Progress</div>--}}
{{--                </div>--}}
{{--                <div class="step" data-step="4">--}}
{{--                    <div class="step-icon"></div>--}}
{{--                    <div class="step-label">Paid</div>--}}
{{--                </div>--}}
            </div>
        </div>
    </section>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        function updateProgress() {
            const progressLine = document.querySelector('.progress-line');
            const steps = document.querySelectorAll('.step');
            const currentStep = 2; // Set this to whichever step is current (1-4)

            // Calculate progress percentage based on current step
            const progress = ((currentStep - 1) / (steps.length - 1)) * 100;
            progressLine.style.width = `${progress}%`;
        }

        // Initial update
        requestAnimationFrame(() => {
            updateProgress();
        });

        // Update on window resize
        window.addEventListener('resize', updateProgress);
    });
</script>
