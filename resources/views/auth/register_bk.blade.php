@extends('layouts.guest')
@push('css')
<style>
    .seller-note-text-div {
        font-size: 12px;

        padding: 5px 10px;
    }
</style>
@endpush
@section('content')
@include('auth.includes.heading_and_support_text', [
'heading' => 'Welcome to Harvv’s B2B Financing Portal',
'supporting_text' => 'Choose your relevant account type',
])

<form id="registrationForm" action="{{ route('register.post') }}"
    class="mt-4 d-flex w-100 justify-content-center align-items-center flex-col" id="registerForm" method="POST">
    @csrf
    <div class="checkbox-wrapper d-flex flex-column gap-3">
        <div class="d-flex justify-content-between flex-column checkbox-container mb-4">
            <div class="d-flex justify-content-between align-items-center py-3 w-100 px-4 border-bottom-normal">
                <p class="checkbox-label d-flex align-items-center m-0">
                    <span class="wallet-container d-flex justify-content-center">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M13.3333 6.66677V3.75065C13.3333 3.05753 13.3333 2.71097 13.1873 2.498C13.0598 2.31192 12.8622 2.18551 12.6398 2.14767C12.3852 2.10435 12.0706 2.24958 11.4413 2.54003L4.04918 5.95176C3.48792 6.2108 3.20729 6.34032 3.00175 6.5412C2.82005 6.71878 2.68135 6.93556 2.59625 7.17496C2.5 7.44576 2.5 7.75483 2.5 8.37299V12.5001M13.75 12.0834H13.7583M2.5 9.33343L2.5 14.8334C2.5 15.7669 2.5 16.2336 2.68166 16.5901C2.84144 16.9037 3.09641 17.1587 3.41002 17.3184C3.76654 17.5001 4.23325 17.5001 5.16667 17.5001H14.8333C15.7668 17.5001 16.2335 17.5001 16.59 17.3184C16.9036 17.1587 17.1586 16.9037 17.3183 16.5901C17.5 16.2336 17.5 15.7669 17.5 14.8334V9.33343C17.5 8.40001 17.5 7.9333 17.3183 7.57678C17.1586 7.26318 16.9036 7.00821 16.59 6.84842C16.2335 6.66677 15.7668 6.66677 14.8333 6.66677L5.16667 6.66677C4.23325 6.66677 3.76654 6.66677 3.41002 6.84842C3.09641 7.00821 2.84144 7.26318 2.68166 7.57678C2.5 7.9333 2.5 8.40001 2.5 9.33343ZM14.1667 12.0834C14.1667 12.3136 13.9801 12.5001 13.75 12.5001C13.5199 12.5001 13.3333 12.3136 13.3333 12.0834C13.3333 11.8533 13.5199 11.6668 13.75 11.6668C13.9801 11.6668 14.1667 11.8533 14.1667 12.0834Z"
                                stroke="#DC6803" stroke-width="1.66667" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </span>
                    Offer Credit To Your Customers

                    {{--
                <div class="alert alert-primary seller-note-text-div mt-3">
                    Note: Seller can behave as buyer by default.
                </div> --}}
                </p>
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" name="account_type" value="merchant" id="seller"
                        onchange="handleCheckboxChange('seller')" />
                    <label class="custom-control-label" for="seller"></label>
                </div>
            </div>
            <p class="checkbox-details p-4 m-0">
                Create and manage invoices, accept payments, and access financing
                options for your business.
                <br class="mb-3">
                <span style="font-weight: bold; font-style:italic">
                    Note: Seller can behave as buyer by default.
                </span>
            </p>
        </div>
        <div class="d-flex justify-content-between flex-column checkbox-container mb-4">
            <div class="d-flex justify-content-between align-items-center w-100 py-3 px-4 border-bottom-normal">
                <p class="checkbox-label d-flex align-items-center m-0">
                    <span class="buyer-save-container d-flex justify-content-center">
                        <svg width="16" height="18" viewBox="0 0 16 18" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M5.50004 7.75L7.16671 9.41667L10.9167 5.66667M14.6667 16.5V5.5C14.6667 4.09987 14.6667 3.3998 14.3942 2.86502C14.1545 2.39462 13.7721 2.01217 13.3017 1.77248C12.7669 1.5 12.0668 1.5 10.6667 1.5H5.33337C3.93324 1.5 3.23318 1.5 2.6984 1.77248C2.22799 2.01217 1.84554 2.39462 1.60586 2.86502C1.33337 3.3998 1.33337 4.09987 1.33337 5.5V16.5L3.62504 14.8333L5.70837 16.5L8.00004 14.8333L10.2917 16.5L12.375 14.8333L14.6667 16.5Z"
                                stroke="#7F56D9" stroke-width="1.66667" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </span>
                    Apply for Credit
                </p>
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input" name="account_type" id="buyer" value="customer"
                        onchange="handleCheckboxChange('buyer')" />
                    <label class="custom-control-label" for="buyer"></label>
                </div>
            </div>
            <p class="checkbox-details p-4 m-0">
                Pay your invoices on time and access financing options.
            </p>
        </div>
        <p class="px-2">
            <input name="term-and_conditions" type="checkbox" checked> By continuing you agree to our <a
                class="sign-in-text" target="_blank" href="https://harvv.com/terms-and-conditions.html">Terms of
                Service.</a>
        </p>
    </div>
    <input type="hidden" name="merchant_token" value="{{ request()->get('token') }}">
    <input type="hidden" name="ref_id" value="{{ request()->get('ref_id') }}">
    <input type="hidden" name="pending_invoice_id" value="{{ request()->get('pending_invoice_id') }}">
    <input type="hidden" id="apiResponseInput" name="apiResponse" value="">
    <input type="hidden" id="customer_io_anonymous_id" name="customer_io_anonymous_id"
        wire:model="customer_io_anonymous_id">
    <input type="hidden" name="user_type" value="{{ $type }}">
    <img src="{{ captcha_src() }}" alt="captcha" style="width:250px;height:100px">
    <div class="mt-2"></div>
    <input type="text" name="captcha" class="mt-3 form-control @error('captcha') is-invalid @enderror"
        placeholder="Please Insert Captcha">
    @error('captcha')
    <div class="invalid-feedback">Incorrect captcha</div>
    @enderror

    <button type="button" class="w-100 invoice-accept-button mt-3" id="continue-btn">Continue</button>

    <div style="font-size: 14px; font-weight: 600; color:#344054" class="w-100 text-center mt-3">
        Or
    </div>

    <div class="col-12 mt-3 d-flex justify-content-center align-items-center">
        <svg style="cursor: pointer" id="qbo-signup-btn" width="201" height="48" viewBox="0 0 201 48" fill="none"
            xmlns="http://www.w3.org/2000/svg">
            <path
                d="M0 4C0 1.79086 1.79086 0 4 0H197C199.209 0 201 1.79086 201 4V44C201 46.2091 199.209 48 197 48H4C1.79086 48 0 46.2091 0 44V4Z"
                fill="#0077C5" />
            <path
                d="M30.4805 18C29.4005 16.98 27.7805 16.48 26.3605 16.48C23.8005 16.48 21.1805 17.76 21.1805 20.64C21.1805 23.28 23.0405 24.12 24.7605 24.66C26.5405 25.22 28.0205 25.64 28.0205 27.12C28.0205 28.64 26.6405 29.22 25.4605 29.22C24.3405 29.22 23.0605 28.62 22.3605 27.66L20.5605 29.34C21.6805 30.66 23.5805 31.36 25.4205 31.36C28.2005 31.36 30.5805 29.88 30.5805 26.84C30.5805 24.06 28.2605 23.26 26.4405 22.7C24.8405 22.2 23.7405 21.82 23.7405 20.52C23.7405 19.14 25.0805 18.58 26.2405 18.58C27.2405 18.58 28.3005 19.1 28.8405 19.8L30.4805 18ZM33.0249 31H35.4249V21.4H33.0249V31ZM32.6849 18.14C32.6849 18.9 33.3249 19.58 34.2049 19.58C35.0849 19.58 35.7649 18.96 35.7649 18.14C35.7649 17.32 35.0849 16.7 34.2049 16.7C33.3249 16.7 32.6849 17.38 32.6849 18.14ZM45.8165 21.4V22.84H45.7765C45.0765 21.68 43.8165 21.12 42.4765 21.12C39.5765 21.12 37.7765 23.38 37.7765 26.16C37.7765 28.88 39.6365 31.16 42.5165 31.16C43.8365 31.16 44.9565 30.66 45.6565 29.72H45.6965V30.42C45.6965 32.32 44.9765 33.72 42.6565 33.72C41.4565 33.72 40.2165 33.24 39.2965 32.36L37.9165 34.22C39.1565 35.24 41.1165 35.8 42.6765 35.8C46.4165 35.8 48.0965 33.6 48.0965 30.14V21.4H45.8165ZM42.9765 23.08C44.7165 23.08 45.8165 24.48 45.8165 26.14C45.8165 27.74 44.7365 29.18 42.9565 29.18C41.2365 29.18 40.2165 27.66 40.2165 26.14C40.2165 24.44 41.2365 23.08 42.9765 23.08ZM50.9732 31H53.3732V25.72C53.3732 24.44 54.0932 23.12 55.6132 23.12C57.1532 23.12 57.4132 24.54 57.4132 25.68V31H59.8132V25C59.8132 23.04 58.7732 21.12 56.2732 21.12C54.8532 21.12 53.7132 21.98 53.2932 22.94H53.2532V21.4H50.9732V31ZM67.6538 31H70.0538V21.4H67.6538V31ZM67.3138 18.14C67.3138 18.9 67.9538 19.58 68.8338 19.58C69.7138 19.58 70.3938 18.96 70.3938 18.14C70.3938 17.32 69.7138 16.7 68.8338 16.7C67.9538 16.7 67.3138 17.38 67.3138 18.14ZM72.9654 31H75.3654V25.72C75.3654 24.44 76.0854 23.12 77.6054 23.12C79.1454 23.12 79.4054 24.54 79.4054 25.68V31H81.8054V25C81.8054 23.04 80.7654 21.12 78.2654 21.12C76.8454 21.12 75.7054 21.98 75.2854 22.94H75.2454V21.4H72.9654V31ZM91.586 31H94.026L96.186 24.28H96.226L98.406 31H100.846L104.166 21.4H101.666L99.626 28.28H99.586L97.506 21.4H94.946L92.886 28.28H92.846L90.846 21.4H88.246L91.586 31ZM105.72 31H108.12V21.4H105.72V31ZM105.38 18.14C105.38 18.9 106.02 19.58 106.9 19.58C107.78 19.58 108.46 18.96 108.46 18.14C108.46 17.32 107.78 16.7 106.9 16.7C106.02 16.7 105.38 17.38 105.38 18.14ZM111.332 23.32V27.8C111.332 29.64 111.912 31.2 114.452 31.2C114.992 31.2 115.632 31.1 116.052 30.94L115.972 29.06C115.692 29.2 115.272 29.26 114.952 29.26C113.892 29.26 113.692 28.64 113.692 27.78V23.32H116.092V21.4H113.692V18.62H111.332V21.4H109.652V23.32H111.332ZM123.169 21.12C121.749 21.12 120.689 21.94 120.309 22.74H120.269V15.88H117.869V31H120.269V25.76C120.269 24.48 121.009 23.18 122.529 23.18C124.069 23.18 124.309 24.58 124.309 25.72V31H126.709V25C126.709 23.04 125.669 21.12 123.169 21.12ZM134.628 31H137.148V16.84H134.628V31ZM140.153 31H142.553V25.72C142.553 24.44 143.273 23.12 144.793 23.12C146.333 23.12 146.593 24.54 146.593 25.68V31H148.993V25C148.993 23.04 147.953 21.12 145.453 21.12C144.033 21.12 142.893 21.98 142.473 22.94H142.433V21.4H140.153V31ZM152.094 23.32V27.8C152.094 29.64 152.674 31.2 155.214 31.2C155.754 31.2 156.394 31.1 156.814 30.94L156.734 29.06C156.454 29.2 156.034 29.26 155.714 29.26C154.654 29.26 154.454 28.64 154.454 27.78V23.32H156.854V21.4H154.454V18.62H152.094V21.4H150.414V23.32H152.094ZM167.35 21.4H164.95V26.68C164.95 27.96 164.23 29.28 162.71 29.28C161.17 29.28 160.91 27.86 160.91 26.72V21.4H158.51V27.4C158.51 29.36 159.55 31.28 162.05 31.28C163.47 31.28 164.61 30.42 165.03 29.46H165.07V31H167.35V21.4ZM170.271 31H172.671V21.4H170.271V31ZM169.931 18.14C169.931 18.9 170.571 19.58 171.451 19.58C172.331 19.58 173.011 18.96 173.011 18.14C173.011 17.32 172.331 16.7 171.451 16.7C170.571 16.7 169.931 17.38 169.931 18.14ZM175.883 23.32V27.8C175.883 29.64 176.463 31.2 179.003 31.2C179.543 31.2 180.183 31.1 180.603 30.94L180.523 29.06C180.243 29.2 179.823 29.26 179.503 29.26C178.443 29.26 178.243 28.64 178.243 27.78V23.32H180.643V21.4H178.243V18.62H175.883V21.4H174.203V23.32H175.883Z"
                fill="white" />
        </svg>
    </div>

</form>

<p class="have-acc-text">
    Already have an account? <a href="{{ route('login') }}" class="sign-in-text">Sign in</a>
</p>

@if ($type == 'merchant' || $type == 'customer')
@include('layouts.includes.loader')
@endif
@endsection
@push('steps')
@include('auth.includes.steps')
@endpush

@push('css')
<style>
    .checkbox-container {
        cursor: pointer;
    }

    .checkbox-container * {
        pointer-events: none;
        /* Prevents any child elements from becoming clickable */
    }

    .custom-control-input {
        pointer-events: auto;
        /* Allows the checkbox to be clickable */
    }
</style>
@endpush
@include('auth.includes.customer_io_tracking')
@push('js')

<script>
    function setFormAction(actionUrl) {
        document.getElementById('registrationForm').action = actionUrl;
    }

    document.addEventListener('DOMContentLoaded', function() {
        document.getElementById('continue-btn').addEventListener('click', function(event) {
            setFormAction('{{ route('register.post') }}');
            document.getElementById('registrationForm').submit();
        });

        
        document.getElementById('qbo-signup-btn').addEventListener('click', function(event) {
            setFormAction('{{ route('onboarding.quickbooks') }}');
             document.getElementById('registrationForm').submit();
        });
    });

        let country = null;

        function handleCheckboxChange(checkedCheckboxId) {
            const checkboxA = document.getElementById("seller");
            const checkboxB = document.getElementById("buyer");

            const checkboxContainerA =
                checkboxA.parentElement.parentElement.parentElement;
            console.log(
                checkboxA.parentElement.parentElement,
                "checkboxContainerA"
            );
            const checkboxContainerB =
                checkboxB.parentElement.parentElement.parentElement;
            if (checkedCheckboxId === "seller") {
                checkboxA.checked = true;
                checkboxB.checked = false;
                checkboxB.parentElement.parentElement.classList.remove(
                    "border-bottom"
                );
                checkboxA.parentElement.parentElement.classList.add("border-bottom");
                checkboxContainerA.classList.add("checked");
                checkboxContainerB.classList.remove("checked");

            } else if (checkedCheckboxId === "buyer") {
                checkboxB.checked = true;
                checkboxA.checked = false;
                checkboxA.parentElement.parentElement.classList.remove(
                    "border-bottom"
                );
                checkboxB.parentElement.parentElement.classList.add("border-bottom");
                checkboxContainerB.classList.add("checked");
                checkboxContainerA.classList.remove("checked");
            }
        }


        document.addEventListener('DOMContentLoaded', function() {
            var checkboxContainers = document.querySelectorAll('.checkbox-container');

            checkboxContainers.forEach(function(container) {
                container.addEventListener('click', function() {
                    // Find the checkbox inside this container
                    var checkbox = this.querySelector('.custom-control-input');

                    handleCheckboxChange(checkbox.id);
                    // Toggle the checkbox
                    // checkbox.checked = !checkbox.checked;
                });

                // Prevent the checkbox click from bubbling up to the div
                container.querySelectorAll('.custom-control-input').forEach(function(checkbox) {
                    checkbox.addEventListener('click', function(e) {
                        e.stopPropagation();
                    });
                });
            });
        });



        document.addEventListener('DOMContentLoaded', function() {

            let anonymousId = localStorage.getItem('anonymousId');
            // Generate a new anonymous ID if it doesn't exist
            if (!anonymousId) {
                anonymousId = generateUniqueId(); // Implement your unique ID generation logic
                localStorage.setItem('anonymousId', anonymousId);
            }

            const customerIoAnonymousIdInput = document.getElementById('customer_io_anonymous_id');
            customerIoAnonymousIdInput.value = anonymousId;

            let attributesArray = [];

            let attributesArrayResult = pullDeviceIpInfo();
            if (attributesArrayResult) {
                attributesArray = attributesArrayResult;
            }


            // Function to fetch IP location and handle form submission
            fetch('https://api.geoapify.com/v1/ipinfo?apiKey=cbcf40f228ad46d7a71f2b746cb76bcc')
                .then(response => response.json())
                .then(data => {
                    //console.log('IP DATA',data);
                    // Convert the entire data object to a JSON string
                    const apiResponseJson = JSON.stringify(data);
                    const apiResponseInput = document.getElementById('apiResponseInput');
                    apiResponseInput.value = apiResponseJson;
                    // Extract country information from the response
                    country = data.country.name;

                    // Display IP location (optional)
                    console.log(`User is located in ${country}`);

                    let event_name = 'RegisterPageStep1';

                    let flag = 'PageView';
                    //if (country.toLowerCase() === 'united states') {
                    trackCustomerEvent(event_name, attributesArray, flag);
                    // }

                    let attributesObject = {};


                    let event_name2 = 'sign_up_started';

                    let flag2 = 'AnonymousEvent';
                    //if (country.toLowerCase() === 'united states') {
                    trackCustomerEvent(event_name2, attributesObject, flag2);
                    //}


                })
                .catch(error => {
                    console.error('Error fetching IP location:', error);
                    // Handle error (e.g., fallback behavior or display message)
                    alert('Error fetching IP location. Please try again later.');
                });

            // Add click event listener to the button
            document.getElementById('continue-btn').addEventListener('click', function(event) {
                event.preventDefault();

                let anonymousId = localStorage.getItem('anonymousId');
                // Generate a new anonymous ID if it doesn't exist
                if (!anonymousId) {
                    anonymousId = generateUniqueId(); // Implement your unique ID generation logic
                    localStorage.setItem('anonymousId', anonymousId);
                }

                const checkboxA = document.getElementById("seller");
                const checkboxB = document.getElementById("buyer");

                let type = null;

                if (checkboxA.checked === true) {
                    type = 'seller';
                } else if (checkboxB.checked === true) {
                    type = 'buyer';
                }

                // Check IP location (example condition: allow submission if country is 'Pakistan')
                /*if (country.toLowerCase() === 'united states') {


                    let anonymousId = localStorage.getItem('anonymousId');
                // Generate a new anonymous ID if it doesn't exist
                if (!anonymousId) {
                    anonymousId = generateUniqueId(); // Implement your unique ID generation logic
                    localStorage.setItem('anonymousId', anonymousId);
                }

                const checkboxA = document.getElementById("seller");
                const checkboxB = document.getElementById("buyer");

                let type = null;

                if(checkboxA.checked === true){
                    type = 'seller';
                }else if(checkboxB.checked === true){
                    type = 'buyer';
                }

                let attributesObject = {
                type: type
                };

                const requestBody = {
                id: anonymousId,
                eventName: 'sign_up_started',
                attributesArray: attributesObject,
                flag: 'AnonymousEvent'
                };

                console.log('requestBody',JSON.stringify(requestBody));

                let apiUrl = parentUrl+'api/customer-io-events';

                fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json' // Specify content type as JSON
                },
                body: JSON.stringify(requestBody) // Convert the request body to JSON string
                })
                .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json(); // Parse the JSON from the response
                })
                .then(data => {
                console.log('POST request successful:', data);
                })
                .catch(error => {
                console.error('Error making POST request:', error);
                });

                        // Perform form submission (replace 'formId' with your form's ID)
                        document.getElementById('registerForm').submit();
                    } else {
                        // Handle other conditions or display message (optional)
                        alert('Sorry, this service is not available in your country.');
                    }*/
                if (country.toLowerCase() === 'united states') {

                    document.getElementById('registerForm').submit();
                } else {
                    document.getElementById('registerForm').submit();
                }
            });

        });
</script>
@if ($type == 'merchant' || $type == 'customer')
@if ($type == 'merchant')
<script>
    handleCheckboxChange('seller');
</script>
@else
<script>
    handleCheckboxChange('buyer');
</script>
@endif
<script>
    document.addEventListener('DOMContentLoaded', function() {
                var interval = setInterval(() => {
                    document.getElementById('continue-btn').click();
                    clearInterval(interval);
                }, 3000);
            });
</script>
@endif
<script>
    function initApollo() {
            var n = Math.random().toString(36).substring(7),
                o = document.createElement("script");
            o.src = "https://assets.apollo.io/micro/website-tracker/tracker.iife.js?nocache=" + n, o.async = !0, o.defer = !
                0,
                o.onload = function() {
                    window.trackingFunctions.onLoad({
                        appId: "663369ec3b5900043a7724e9"
                    })
                },
                document.head.appendChild(o)
        }
        initApollo();
</script>
@endpush