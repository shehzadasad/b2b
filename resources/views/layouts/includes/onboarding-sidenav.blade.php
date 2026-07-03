@php
$subscription = optional(auth()->user()->subscription);
@endphp
<nav id="sidebarMenu" class="sidebar h-100 d-lg-block bg-white collapse" data-simplebar>
    <div style="height: 100vh; overflow:auto; border-right:1px solid #EAECF0"
        class="sidebar-inner d-md-flex justify-content-md-between justify-content-start align-items-center flex-col px-2 pt-3 w-100">
        <div
            class="user-card d-flex d-md-none align-items-center justify-content-between justify-content-md-center pb-4">
            <div class="d-flex align-items-center">
                <div class="avatar-lg me-4">
                    <img src="{{ url('assets/img/favicon/favicon.ico') }}"
                        class="card-img-top rounded-circle border-white" alt="">
                </div>
                <div class="d-block">
                    <h2 class="h5 mb-3">Hi, {{ loggedInUser()->first_name }}</h2>
                    <a href="{{ route('logout') }}" class="btn btn-primary btn-sm d-inline-flex align-items-center">
                        <svg class="icon icon-xxs me-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                            xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1">
                            </path>
                        </svg>
                        Sign Out
                    </a>
                </div>
            </div>
            <div class="collapse-close d-md-none">
                <a href="#sidebarMenu" data-bs-toggle="collapse" data-bs-target="#sidebarMenu"
                    aria-controls="sidebarMenu" aria-expanded="true" aria-label="Toggle navigation">
                    <svg class="icon icon-xs" fill="currentColor" viewBox="0 0 20 20"
                        xmlns="http://www.w3.org/2000/svg">
                        <path fill-rule="evenodd"
                            d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414Z"
                            clip-rule="evenodd"></path>
                    </svg>
                </a>
            </div>
        </div>
        <ul class="nav w-100 flex-column pt-3 pt-md-0">
            <li class="nav-item">
                <a href="{{ route('dashboard') }}" class="nav-link d-flex align-items-center">
                    <span class="sidebar-icon">
                        <svg width="32" height="32" viewBox="0 0 132 260" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M0 27.8721V160L40.3029 131.49L132 67.7661L131.992 63.6904L91.6892 35.6821V46.9487L40.3029 82.6592V0L0 27.8721Z"
                                fill="url(#paint0_linear_61_3)" />
                            <path
                                d="M132 232.128V100L91.6971 128.51L0 192.234L0.00787167 196.31L40.3108 224.318V213.051L91.6971 177.341V260L132 232.128Z"
                                fill="url(#paint1_linear_61_3)" />
                            <defs>
                                <linearGradient id="paint0_linear_61_3" x1="87.4243" y1="289.769" x2="-27.4222"
                                    y2="68.9572" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#EC008C" />
                                    <stop offset="1" stop-color="#FC6767" />
                                </linearGradient>
                                <linearGradient id="paint1_linear_61_3" x1="87.4243" y1="289.769" x2="-27.4222"
                                    y2="68.9572" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#EC008C" />
                                    <stop offset="1" stop-color="#FC6767" />
                                </linearGradient>
                            </defs>
                        </svg>
                    </span>
                    <span class="sidebar-text sidebar-text-QP">
                        Harvv
                    </span>
                </a>
            </li>


            @if (loggedInUser()->login_type == 'merchant')
            <li class="nav-item {{ Route::currentRouteName() == 'merchant.onboarding' ? 'active' : '' }}">
                <a href="{{ route('merchant.onboarding') }}" class="nav-link d-flex">
                    @else
            <li class="nav-item {{ Route::currentRouteName() == 'customer.onboarding' ? 'active' : '' }}">
                <a href="{{ route('customer.onboarding') }}" class="nav-link d-flex">
                    @endif

                    <span class="sidebar-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M14 2.26953V6.40007C14 6.96012 14 7.24015 14.109 7.45406C14.2049 7.64222 14.3578 7.7952 14.546 7.89108C14.7599 8.00007 15.0399 8.00007 15.6 8.00007H19.7305M16 13H8M16 17H8M10 9H8M14 2H8.8C7.11984 2 6.27976 2 5.63803 2.32698C5.07354 2.6146 4.6146 3.07354 4.32698 3.63803C4 4.27976 4 5.11984 4 6.8V17.2C4 18.8802 4 19.7202 4.32698 20.362C4.6146 20.9265 5.07354 21.3854 5.63803 21.673C6.27976 22 7.11984 22 8.8 22H15.2C16.8802 22 17.7202 22 18.362 21.673C18.9265 21.3854 19.3854 20.9265 19.673 20.362C20 19.7202 20 18.8802 20 17.2V8L14 2Z"
                                stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>

                    <span class="sidebar-text">Onboarding</span>
                </a>
            </li>

            @if (loggedInUser()->login_type == 'merchant')
            <li class="nav-item disabled {{ Route::currentRouteName() == 'customers.index' ? 'active' : '' }}">
                <a href="{{ route('customers.index') }}" class="nav-link d-flex">
                    <span class="sidebar-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M22 21V19C22 17.1362 20.7252 15.5701 19 15.126M15.5 3.29076C16.9659 3.88415 18 5.32131 18 7C18 8.67869 16.9659 10.1159 15.5 10.7092M17 21C17 19.1362 17 18.2044 16.6955 17.4693C16.2895 16.4892 15.5108 15.7105 14.5307 15.3045C13.7956 15 12.8638 15 11 15H8C6.13623 15 5.20435 15 4.46927 15.3045C3.48915 15.7105 2.71046 16.4892 2.30448 17.4693C2 18.2044 2 19.1362 2 21M13.5 7C13.5 9.20914 11.7091 11 9.5 11C7.29086 11 5.5 9.20914 5.5 7C5.5 4.79086 7.29086 3 9.5 3C11.7091 3 13.5 4.79086 13.5 7Z"
                                stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>

                    <span class="sidebar-text w-100 d-flex justify-content-between align-items-center flex-row">
                        <span>
                            Customers
                        </span>
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path
                                d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                stroke="#FF007A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                </a>
            </li>
            @endif

            @if (loggedInUser()->login_type == 'customer')
            <li class="nav-item {{ Route::currentRouteName() == 'merchants.index' ? 'active' : '' }}">
                <a href="{{ route('merchants.index') }}" class="nav-link d-flex">
                    <span class="sidebar-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M5.52 2.64L3.96 4.72C3.65102 5.13198 3.49652 5.33797 3.50011 5.51039C3.50323 5.66044 3.57358 5.80115 3.69175 5.89368C3.82754 6 4.08503 6 4.6 6H19.4C19.915 6 20.1725 6 20.3083 5.89368C20.4264 5.80115 20.4968 5.66044 20.4999 5.51039C20.5035 5.33797 20.349 5.13198 20.04 4.72L18.48 2.64M5.52 2.64C5.696 2.40533 5.784 2.288 5.89552 2.20338C5.9943 2.12842 6.10616 2.0725 6.22539 2.03845C6.36 2 6.50667 2 6.8 2H17.2C17.4933 2 17.64 2 17.7746 2.03845C17.8938 2.0725 18.0057 2.12842 18.1045 2.20338C18.216 2.288 18.304 2.40533 18.48 2.64M5.52 2.64L3.64 5.14666C3.40254 5.46328 3.28381 5.62159 3.1995 5.79592C3.12469 5.95062 3.07012 6.11431 3.03715 6.28296C3 6.47301 3 6.6709 3 7.06666L3 18.8C3 19.9201 3 20.4802 3.21799 20.908C3.40973 21.2843 3.71569 21.5903 4.09202 21.782C4.51984 22 5.07989 22 6.2 22L17.8 22C18.9201 22 19.4802 22 19.908 21.782C20.2843 21.5903 20.5903 21.2843 20.782 20.908C21 20.4802 21 19.9201 21 18.8V7.06667C21 6.6709 21 6.47301 20.9628 6.28296C20.9299 6.11431 20.8753 5.95062 20.8005 5.79592C20.7162 5.62159 20.5975 5.46328 20.36 5.14667L18.48 2.64M16 10C16 11.0609 15.5786 12.0783 14.8284 12.8284C14.0783 13.5786 13.0609 14 12 14C10.9391 14 9.92172 13.5786 9.17157 12.8284C8.42143 12.0783 8 11.0609 8 10"
                                stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            </path>
                        </svg>
                    </span>

                    <span class="sidebar-text">
                        Merchants
                    </span>
                </a>
            </li>
            @endif

            @if (loggedInUser()->login_type == 'merchant')
            <li class="nav-item">
                <span class="nav-link collapsed d-flex justify-content-between align-items-center"
                    data-bs-toggle="collapse" data-bs-target="#invoices">
                    <span>
                        <span class="sidebar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M9 10.5L11 12.5L15.5 8M20 21V7.8C20 6.11984 20 5.27976 19.673 4.63803C19.3854 4.07354 18.9265 3.6146 18.362 3.32698C17.7202 3 16.8802 3 15.2 3H8.8C7.11984 3 6.27976 3 5.63803 3.32698C5.07354 3.6146 4.6146 4.07354 4.32698 4.63803C4 5.27976 4 6.11984 4 7.8V21L6.75 19L9.25 21L12 19L14.75 21L17.25 19L20 21Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                </path>
                            </svg>
                        </span>
                        <span class="sidebar-text">Invoices</span>
                    </span>
                    <span class="link-arrow">
                        <svg class="icon icon-sm" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                clip-rule="evenodd">
                            </path>
                        </svg>
                    </span>
                </span>
                <div class="multi-level collapse" role="list" id="invoices" aria-expanded="false">
                    <ul class="flex-column nav">
                        <li class="nav-item disabled {{ Route::currentRouteName() == 'invoices.add' ? 'active' : '' }}">
                            <a href="{{ route('invoices.add') }}" class="nav-link d-flex">
                                <span
                                    class="sidebar-text w-100 d-flex justify-content-between align-items-center flex-row">
                                    <span>
                                        Add Invoice
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>
                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'invoices.index' ? 'active' : '' }}">
                            <a href="{{ route('invoices.index') }}" class="nav-link d-flex">
                                <span
                                    class="sidebar-text w-100 d-flex justify-content-between align-items-center flex-row">
                                    <span>
                                        Invoices
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>
                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'invoices.pending' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('invoices.pending') }}">
                                <span
                                    class="sidebar-text w-100 d-flex gap-2 justify-content-between align-items-center flex-row">
                                    <span>
                                        Pending Invoices <span class="ms-1" style="font-style: italic">(Buyers)</span>
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>
                        <li
                            class="nav-item {{ Route::currentRouteName() == 'merchant.customers.pending.invoices' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('merchant.customers.pending.invoices') }}">
                                <span class="sidebar-text">Pending Invoices <span class="ms-1"
                                        style="font-style: italic">(Seller)</span></span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            @endif

            @if (loggedInUser()->login_type == 'customer')
            <li class="nav-item">
                <span class="nav-link collapsed d-flex justify-content-between align-items-center"
                    data-bs-toggle="collapse" data-bs-target="#invoices">
                    <span>
                        <span class="sidebar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M9 10.5L11 12.5L15.5 8M20 21V7.8C20 6.11984 20 5.27976 19.673 4.63803C19.3854 4.07354 18.9265 3.6146 18.362 3.32698C17.7202 3 16.8802 3 15.2 3H8.8C7.11984 3 6.27976 3 5.63803 3.32698C5.07354 3.6146 4.6146 4.07354 4.32698 4.63803C4 5.27976 4 6.11984 4 7.8V21L6.75 19L9.25 21L12 19L14.75 21L17.25 19L20 21Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                </path>
                            </svg>
                        </span>
                        <span class="sidebar-text">Invoices</span>
                    </span>
                    <span class="link-arrow">
                        <svg class="icon icon-sm" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                clip-rule="evenodd">
                            </path>
                        </svg>
                    </span>
                </span>
                <div class="multi-level collapse" role="list" id="invoices" aria-expanded="false">
                    <ul class="flex-column nav">
                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'customer.create.invoice.for.seller' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('customer.create.invoice.for.seller') }}">
                                <span
                                    class="sidebar-text w-100 gap-2 d-flex justify-content-between align-items-center flex-row">
                                    <span>
                                        Create Invoice <span class="ms-1" style="font-style: italic">(for
                                            Seller)</span>
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>
                        <li
                            class="nav-item {{ Route::currentRouteName() == 'customer.invoices.index' ? 'active' : '' }}">
                            <a href="{{ route('customer.invoices.index') }}" class="nav-link">
                                <span class="sidebar-text">
                                    Invoices
                                </span>
                            </a>
                        </li>
                        <li
                            class="nav-item {{ Route::currentRouteName() == 'customer.invoices.pending' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('customer.invoices.pending') }}">
                                <span class="sidebar-text">Pending Invoices <span class="ms-1"
                                        style="font-style: italic">(Buyers)</span></span>
                            </a>
                        </li>
                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'customer.pending.invoice.seller' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('customer.pending.invoice.seller') }}">
                                <span
                                    class="sidebar-text w-100 d-flex gap-2 justify-content-between align-items-center flex-row">
                                    <span>
                                        Pending Invoices <span class="ms-1" style="font-style: italic">(Seller)</span>
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            @endif

            @if (loggedInUser()->login_type == 'merchant')
            <li class="nav-item {{ Route::currentRouteName() == 'view-subscriptions' ? 'active' : '' }}">
                <a href="{{ route('view-subscriptions') }}" class="nav-link d-flex">
                    @else
            <li class="nav-item {{ Route::currentRouteName() == 'customer.view-subscriptions' ? 'active' : '' }}">
                <a href="{{ route('customer.view-subscriptions') }}" class="nav-link d-flex">
                    @endif
                    <span class="sidebar-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M22 10H2M11 14H6M2 8.2L2 15.8C2 16.9201 2 17.4802 2.21799 17.908C2.40973 18.2843 2.71569 18.5903 3.09202 18.782C3.51984 19 4.07989 19 5.2 19L18.8 19C19.9201 19 20.4802 19 20.908 18.782C21.2843 18.5903 21.5903 18.2843 21.782 17.908C22 17.4802 22 16.9201 22 15.8V8.2C22 7.0799 22 6.51984 21.782 6.09202C21.5903 5.7157 21.2843 5.40974 20.908 5.21799C20.4802 5 19.9201 5 18.8 5L5.2 5C4.0799 5 3.51984 5 3.09202 5.21799C2.7157 5.40973 2.40973 5.71569 2.21799 6.09202C2 6.51984 2 7.07989 2 8.2Z"
                                stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </span>
                    <span class="sidebar-text">View Subscription</span>
                </a>
            </li>

            @if (loggedInUser()->login_type == 'merchant')
            <li class="nav-item">
                <span class="nav-link collapsed d-flex justify-content-between align-items-center"
                    data-bs-toggle="collapse" data-bs-target="#submenu-pages">
                    <span>
                        <span class="sidebar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M12 15C13.6569 15 15 13.6569 15 12C15 10.3431 13.6569 9 12 9C10.3431 9 9 10.3431 9 12C9 13.6569 10.3431 15 12 15Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                </path>
                                <path
                                    d="M18.7273 14.7273C18.6063 15.0015 18.5702 15.3056 18.6236 15.6005C18.6771 15.8954 18.8177 16.1676 19.0273 16.3818L19.0818 16.4364C19.2509 16.6052 19.385 16.8057 19.4765 17.0265C19.568 17.2472 19.6151 17.4838 19.6151 17.7227C19.6151 17.9617 19.568 18.1983 19.4765 18.419C19.385 18.6397 19.2509 18.8402 19.0818 19.0091C18.913 19.1781 18.7124 19.3122 18.4917 19.4037C18.271 19.4952 18.0344 19.5423 17.7955 19.5423C17.5565 19.5423 17.3199 19.4952 17.0992 19.4037C16.8785 19.3122 16.678 19.1781 16.5091 19.0091L16.4545 18.9545C16.2403 18.745 15.9682 18.6044 15.6733 18.5509C15.3784 18.4974 15.0742 18.5335 14.8 18.6545C14.5311 18.7698 14.3018 18.9611 14.1403 19.205C13.9788 19.4489 13.8921 19.7347 13.8909 20.0273V20.1818C13.8909 20.664 13.6994 21.1265 13.3584 21.4675C13.0174 21.8084 12.5549 22 12.0727 22C11.5905 22 11.1281 21.8084 10.7871 21.4675C10.4461 21.1265 10.2545 20.664 10.2545 20.1818V20.1C10.2475 19.7991 10.1501 19.5073 9.97501 19.2625C9.79991 19.0176 9.55521 18.8312 9.27273 18.7273C8.99853 18.6063 8.69437 18.5702 8.39947 18.6236C8.10456 18.6771 7.83244 18.8177 7.61818 19.0273L7.56364 19.0818C7.39478 19.2509 7.19425 19.385 6.97353 19.4765C6.7528 19.568 6.51621 19.6151 6.27727 19.6151C6.03834 19.6151 5.80174 19.568 5.58102 19.4765C5.36029 19.385 5.15977 19.2509 4.99091 19.0818C4.82186 18.913 4.68775 18.7124 4.59626 18.4917C4.50476 18.271 4.45766 18.0344 4.45766 17.7955C4.45766 17.5565 4.50476 17.3199 4.59626 17.0992C4.68775 16.8785 4.82186 16.678 4.99091 16.5091L5.04545 16.4545C5.25503 16.2403 5.39562 15.9682 5.4491 15.6733C5.50257 15.3784 5.46647 15.0742 5.34545 14.8C5.23022 14.5311 5.03887 14.3018 4.79497 14.1403C4.55107 13.9788 4.26526 13.8921 3.97273 13.8909H3.81818C3.33597 13.8909 2.87351 13.6994 2.53253 13.3584C2.19156 13.0174 2 12.5549 2 12.0727C2 11.5905 2.19156 11.1281 2.53253 10.7871C2.87351 10.4461 3.33597 10.2545 3.81818 10.2545H3.9C4.2009 10.2475 4.49273 10.1501 4.73754 9.97501C4.98236 9.79991 5.16883 9.55521 5.27273 9.27273C5.39374 8.99853 5.42984 8.69437 5.37637 8.39947C5.3229 8.10456 5.18231 7.83244 4.97273 7.61818L4.91818 7.56364C4.74913 7.39478 4.61503 7.19425 4.52353 6.97353C4.43203 6.7528 4.38493 6.51621 4.38493 6.27727C4.38493 6.03834 4.43203 5.80174 4.52353 5.58102C4.61503 5.36029 4.74913 5.15977 4.91818 4.99091C5.08704 4.82186 5.28757 4.68775 5.50829 4.59626C5.72901 4.50476 5.96561 4.45766 6.20455 4.45766C6.44348 4.45766 6.68008 4.50476 6.9008 4.59626C7.12152 4.68775 7.32205 4.82186 7.49091 4.99091L7.54545 5.04545C7.75971 5.25503 8.03183 5.39562 8.32674 5.4491C8.62164 5.50257 8.9258 5.46647 9.2 5.34545H9.27273C9.54161 5.23022 9.77093 5.03887 9.93245 4.79497C10.094 4.55107 10.1807 4.26526 10.1818 3.97273V3.81818C10.1818 3.33597 10.3734 2.87351 10.7144 2.53253C11.0553 2.19156 11.5178 2 12 2C12.4822 2 12.9447 2.19156 13.2856 2.53253C13.6266 2.87351 13.8182 3.33597 13.8182 3.81818V3.9C13.8193 4.19253 13.906 4.47834 14.0676 4.72224C14.2291 4.96614 14.4584 5.15749 14.7273 5.27273C15.0015 5.39374 15.3056 5.42984 15.6005 5.37637C15.8954 5.3229 16.1676 5.18231 16.3818 4.97273L16.4364 4.91818C16.6052 4.74913 16.8057 4.61503 17.0265 4.52353C17.2472 4.43203 17.4838 4.38493 17.7227 4.38493C17.9617 4.38493 18.1983 4.43203 18.419 4.52353C18.6397 4.61503 18.8402 4.74913 19.0091 4.91818C19.1781 5.08704 19.3122 5.28757 19.4037 5.50829C19.4952 5.72901 19.5423 5.96561 19.5423 6.20455C19.5423 6.44348 19.4952 6.68008 19.4037 6.9008C19.3122 7.12152 19.1781 7.32205 19.0091 7.49091L18.9545 7.54545C18.745 7.75971 18.6044 8.03183 18.5509 8.32674C18.4974 8.62164 18.5335 8.9258 18.6545 9.2V9.27273C18.7698 9.54161 18.9611 9.77093 19.205 9.93245C19.4489 10.094 19.7347 10.1807 20.0273 10.1818H20.1818C20.664 10.1818 21.1265 10.3734 21.4675 10.7144C21.8084 11.0553 22 11.5178 22 12C22 12.4822 21.8084 12.9447 21.4675 13.2856C21.1265 13.6266 20.664 13.8182 20.1818 13.8182H20.1C19.8075 13.8193 19.5217 13.906 19.2778 14.0676C19.0339 14.2291 18.8425 14.4584 18.7273 14.7273Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                </path>
                            </svg>
                        </span>
                        <span class="sidebar-text">Settings</span>
                    </span>
                    <span class="link-arrow">
                        <svg class="icon icon-sm" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                clip-rule="evenodd">
                            </path>
                        </svg>
                    </span>
                </span>
                <div class="multi-level collapse" role="list" id="submenu-pages" aria-expanded="false">
                    <ul class="flex-column nav">
                        <li class="nav-item {{ Route::currentRouteName() == 'setting.users' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('setting.users') }}">
                                <span class="sidebar-text">
                                    Users
                                </span>
                            </a>
                        </li>
                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'setting.onboarding' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('setting.onboarding') }}">
                                <span
                                    class="sidebar-text w-100 d-flex justify-content-between align-items-center flex-row">
                                    <span>
                                        Business Onboarding
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>
                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'setting.api.key' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('setting.api.key') }}">
                                <span
                                    class="sidebar-text w-100 d-flex justify-content-between align-items-center flex-row">
                                    <span>
                                        Referal Link
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>

                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'setting.white-label' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('setting.white-label') }}">
                                <span
                                    class="sidebar-text w-100 d-flex justify-content-between align-items-center flex-row">
                                    <span>
                                        White Label
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            @endif

            @if (loggedInUser()->login_type == 'customer')
            <li class="nav-item ">
                <span class="nav-link collapsed d-flex justify-content-between align-items-center"
                    data-bs-toggle="collapse" data-bs-target="#submenu-pages">
                    <span>
                        <span class="sidebar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M12 15C13.6569 15 15 13.6569 15 12C15 10.3431 13.6569 9 12 9C10.3431 9 9 10.3431 9 12C9 13.6569 10.3431 15 12 15Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                </path>
                                <path
                                    d="M18.7273 14.7273C18.6063 15.0015 18.5702 15.3056 18.6236 15.6005C18.6771 15.8954 18.8177 16.1676 19.0273 16.3818L19.0818 16.4364C19.2509 16.6052 19.385 16.8057 19.4765 17.0265C19.568 17.2472 19.6151 17.4838 19.6151 17.7227C19.6151 17.9617 19.568 18.1983 19.4765 18.419C19.385 18.6397 19.2509 18.8402 19.0818 19.0091C18.913 19.1781 18.7124 19.3122 18.4917 19.4037C18.271 19.4952 18.0344 19.5423 17.7955 19.5423C17.5565 19.5423 17.3199 19.4952 17.0992 19.4037C16.8785 19.3122 16.678 19.1781 16.5091 19.0091L16.4545 18.9545C16.2403 18.745 15.9682 18.6044 15.6733 18.5509C15.3784 18.4974 15.0742 18.5335 14.8 18.6545C14.5311 18.7698 14.3018 18.9611 14.1403 19.205C13.9788 19.4489 13.8921 19.7347 13.8909 20.0273V20.1818C13.8909 20.664 13.6994 21.1265 13.3584 21.4675C13.0174 21.8084 12.5549 22 12.0727 22C11.5905 22 11.1281 21.8084 10.7871 21.4675C10.4461 21.1265 10.2545 20.664 10.2545 20.1818V20.1C10.2475 19.7991 10.1501 19.5073 9.97501 19.2625C9.79991 19.0176 9.55521 18.8312 9.27273 18.7273C8.99853 18.6063 8.69437 18.5702 8.39947 18.6236C8.10456 18.6771 7.83244 18.8177 7.61818 19.0273L7.56364 19.0818C7.39478 19.2509 7.19425 19.385 6.97353 19.4765C6.7528 19.568 6.51621 19.6151 6.27727 19.6151C6.03834 19.6151 5.80174 19.568 5.58102 19.4765C5.36029 19.385 5.15977 19.2509 4.99091 19.0818C4.82186 18.913 4.68775 18.7124 4.59626 18.4917C4.50476 18.271 4.45766 18.0344 4.45766 17.7955C4.45766 17.5565 4.50476 17.3199 4.59626 17.0992C4.68775 16.8785 4.82186 16.678 4.99091 16.5091L5.04545 16.4545C5.25503 16.2403 5.39562 15.9682 5.4491 15.6733C5.50257 15.3784 5.46647 15.0742 5.34545 14.8C5.23022 14.5311 5.03887 14.3018 4.79497 14.1403C4.55107 13.9788 4.26526 13.8921 3.97273 13.8909H3.81818C3.33597 13.8909 2.87351 13.6994 2.53253 13.3584C2.19156 13.0174 2 12.5549 2 12.0727C2 11.5905 2.19156 11.1281 2.53253 10.7871C2.87351 10.4461 3.33597 10.2545 3.81818 10.2545H3.9C4.2009 10.2475 4.49273 10.1501 4.73754 9.97501C4.98236 9.79991 5.16883 9.55521 5.27273 9.27273C5.39374 8.99853 5.42984 8.69437 5.37637 8.39947C5.3229 8.10456 5.18231 7.83244 4.97273 7.61818L4.91818 7.56364C4.74913 7.39478 4.61503 7.19425 4.52353 6.97353C4.43203 6.7528 4.38493 6.51621 4.38493 6.27727C4.38493 6.03834 4.43203 5.80174 4.52353 5.58102C4.61503 5.36029 4.74913 5.15977 4.91818 4.99091C5.08704 4.82186 5.28757 4.68775 5.50829 4.59626C5.72901 4.50476 5.96561 4.45766 6.20455 4.45766C6.44348 4.45766 6.68008 4.50476 6.9008 4.59626C7.12152 4.68775 7.32205 4.82186 7.49091 4.99091L7.54545 5.04545C7.75971 5.25503 8.03183 5.39562 8.32674 5.4491C8.62164 5.50257 8.9258 5.46647 9.2 5.34545H9.27273C9.54161 5.23022 9.77093 5.03887 9.93245 4.79497C10.094 4.55107 10.1807 4.26526 10.1818 3.97273V3.81818C10.1818 3.33597 10.3734 2.87351 10.7144 2.53253C11.0553 2.19156 11.5178 2 12 2C12.4822 2 12.9447 2.19156 13.2856 2.53253C13.6266 2.87351 13.8182 3.33597 13.8182 3.81818V3.9C13.8193 4.19253 13.906 4.47834 14.0676 4.72224C14.2291 4.96614 14.4584 5.15749 14.7273 5.27273C15.0015 5.39374 15.3056 5.42984 15.6005 5.37637C15.8954 5.3229 16.1676 5.18231 16.3818 4.97273L16.4364 4.91818C16.6052 4.74913 16.8057 4.61503 17.0265 4.52353C17.2472 4.43203 17.4838 4.38493 17.7227 4.38493C17.9617 4.38493 18.1983 4.43203 18.419 4.52353C18.6397 4.61503 18.8402 4.74913 19.0091 4.91818C19.1781 5.08704 19.3122 5.28757 19.4037 5.50829C19.4952 5.72901 19.5423 5.96561 19.5423 6.20455C19.5423 6.44348 19.4952 6.68008 19.4037 6.9008C19.3122 7.12152 19.1781 7.32205 19.0091 7.49091L18.9545 7.54545C18.745 7.75971 18.6044 8.03183 18.5509 8.32674C18.4974 8.62164 18.5335 8.9258 18.6545 9.2V9.27273C18.7698 9.54161 18.9611 9.77093 19.205 9.93245C19.4489 10.094 19.7347 10.1807 20.0273 10.1818H20.1818C20.664 10.1818 21.1265 10.3734 21.4675 10.7144C21.8084 11.0553 22 11.5178 22 12C22 12.4822 21.8084 12.9447 21.4675 13.2856C21.1265 13.6266 20.664 13.8182 20.1818 13.8182H20.1C19.8075 13.8193 19.5217 13.906 19.2778 14.0676C19.0339 14.2291 18.8425 14.4584 18.7273 14.7273Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                </path>
                            </svg>
                        </span>
                        <span class="sidebar-text">Settings</span>
                    </span>
                    <span class="link-arrow">
                        <svg class="icon icon-sm" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                clip-rule="evenodd">
                            </path>
                        </svg>
                    </span>
                </span>
                <div class="multi-level collapse" role="list" id="submenu-pages" aria-expanded="false">
                    <ul class="flex-column nav">
                        <li class="nav-item {{ Route::currentRouteName() == 'setting.users' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('setting.users') }}">
                                <span class="sidebar-text">
                                    Users
                                </span>
                            </a>
                        </li>
                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'customer.setting.onboarding' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('customer.setting.onboarding') }}">
                                <span
                                    class="sidebar-text w-100 d-flex justify-content-between align-items-center flex-row">
                                    <span>
                                        Business Onboarding
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            @endif

            @if (loggedInUser()->login_type == 'merchant')
            <li class="nav-item">
                <span class="nav-link collapsed d-flex justify-content-between align-items-center"
                    data-bs-toggle="collapse" data-bs-target="#integrations">
                    <span>
                        <span class="sidebar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M22 9H2M14 17.5L16.5 15L14 12.5M10 12.5L7.5 15L10 17.5M2 7.8L2 16.2C2 17.8802 2 18.7202 2.32698 19.362C2.6146 19.9265 3.07354 20.3854 3.63803 20.673C4.27976 21 5.11984 21 6.8 21H17.2C18.8802 21 19.7202 21 20.362 20.673C20.9265 20.3854 21.3854 19.9265 21.673 19.362C22 18.7202 22 17.8802 22 16.2V7.8C22 6.11984 22 5.27977 21.673 4.63803C21.3854 4.07354 20.9265 3.6146 20.362 3.32698C19.7202 3 18.8802 3 17.2 3L6.8 3C5.11984 3 4.27976 3 3.63803 3.32698C3.07354 3.6146 2.6146 4.07354 2.32698 4.63803C2 5.27976 2 6.11984 2 7.8Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </span>
                        <span class="sidebar-text">Integrations</span>
                    </span>
                    <span class="link-arrow">
                        <svg class="icon icon-sm" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                clip-rule="evenodd"></path>
                        </svg></span>
                </span>
                <div class="multi-level collapse" role="list" id="integrations" aria-expanded="false">
                    <ul class="flex-column nav">
                        <li class="nav-item {{ Route::currentRouteName() == 'integration.plaid' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('integration.plaid') }}">
                                <span class="sidebar-text">Plaid</span>
                            </a>
                        </li>
                        <li class="nav-item {{ Route::currentRouteName() == 'integration.oatfi' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('integration.oatfi') }}">
                                <span class="sidebar-text">Account
                                    Information</span>
                            </a>
                        </li>
                        <li class="nav-item {{ Route::currentRouteName() == 'quickbook.invoices' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('quickbook.invoices') }}">
                                <span class="sidebar-text">QuickBooks</span>
                            </a>
                        </li>
                        <li class="nav-item {{ Route::currentRouteName() == 'integration.odoo' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('integration.odoo') }}">
                                <span class="sidebar-text">Odoo</span>
                            </a>
                        </li>
                        <li
                            class="nav-item {{ Route::currentRouteName() == 'integration.payment.accounts' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('integration.payment.accounts') }}">
                                <span class="sidebar-text">Payment Method</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            @endif

            @if (loggedInUser()->login_type == 'customer')
            <li class="nav-item">
                <span class="nav-link collapsed d-flex justify-content-between align-items-center"
                    data-bs-toggle="collapse" data-bs-target="#integrations">
                    <span>
                        <span class="sidebar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M22 9H2M14 17.5L16.5 15L14 12.5M10 12.5L7.5 15L10 17.5M2 7.8L2 16.2C2 17.8802 2 18.7202 2.32698 19.362C2.6146 19.9265 3.07354 20.3854 3.63803 20.673C4.27976 21 5.11984 21 6.8 21H17.2C18.8802 21 19.7202 21 20.362 20.673C20.9265 20.3854 21.3854 19.9265 21.673 19.362C22 18.7202 22 17.8802 22 16.2V7.8C22 6.11984 22 5.27977 21.673 4.63803C21.3854 4.07354 20.9265 3.6146 20.362 3.32698C19.7202 3 18.8802 3 17.2 3L6.8 3C5.11984 3 4.27976 3 3.63803 3.32698C3.07354 3.6146 2.6146 4.07354 2.32698 4.63803C2 5.27976 2 6.11984 2 7.8Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                </path>
                            </svg>
                        </span>
                        <span class="sidebar-text">Integrations</span>
                    </span>
                    <span class="link-arrow">
                        <svg class="icon icon-sm" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                clip-rule="evenodd">
                            </path>
                        </svg>
                    </span>
                </span>
                <div class="multi-level collapse" role="list" id="integrations" aria-expanded="false">
                    <ul class="flex-column nav">
                        <li class="nav-item {{ Route::currentRouteName() == 'integration.plaid' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('integration.plaid') }}">
                                <span class="sidebar-text">Plaid</span>
                            </a>
                        </li>
                        <li class="nav-item {{ Route::currentRouteName() == 'integration.oatfi' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('integration.oatfi') }}">
                                <span class="sidebar-text">Account Information</span>
                            </a>
                        </li>
                        <li class="nav-item {{ Route::currentRouteName() == 'quickbook.invoices' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('quickbook.invoices') }}">
                                <span class="sidebar-text"></span> QuickBooks
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            @endif

            @if (loggedInUser()->login_type == 'merchant')
            <li class="nav-item">
                <span class="nav-link collapsed d-flex justify-content-between align-items-center"
                    data-bs-toggle="collapse" data-bs-target="#invitations">
                    <span>
                        <span class="sidebar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M8.59 13.51L15.42 17.49M15.41 6.51L8.59 10.49M21 5C21 6.65685 19.6569 8 18 8C16.3431 8 15 6.65685 15 5C15 3.34315 16.3431 2 18 2C19.6569 2 21 3.34315 21 5ZM9 12C9 13.6569 7.65685 15 6 15C4.34315 15 3 13.6569 3 12C3 10.3431 4.34315 9 6 9C7.65685 9 9 10.3431 9 12ZM21 19C21 20.6569 19.6569 22 18 22C16.3431 22 15 20.6569 15 19C15 17.3431 16.3431 16 18 16C19.6569 16 21 17.3431 21 19Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                </path>
                            </svg>
                        </span>
                        <span class="sidebar-text">Invitations</span>
                    </span>
                    <span class="link-arrow">
                        <svg class="icon icon-sm" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                clip-rule="evenodd">
                            </path>
                        </svg>
                    </span>
                </span>
                <div class="multi-level collapse" role="list" id="invitations" aria-expanded="false">
                    <ul class="flex-column nav">
                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'merchant.invitations' ? 'active' : '' }}">
                            <a href="{{ route('merchant.invitations') }}" class="nav-link d-flex">
                                <span
                                    class="sidebar-text w-100 d-flex justify-content-between align-items-center flex-row">
                                    <span>
                                        Invited Buyers
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>
                        <li
                            class="nav-item {{ Route::currentRouteName() == 'merchants.invited.by.customer' ? 'active' : '' }}">
                            <a href="{{ route('merchants.invited.by.customer') }}" class="nav-link d-flex">
                                <span class="sidebar-text">Invitations from Buyers</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            @endif

            @if (loggedInUser()->login_type == 'customer')
            <li class="nav-item ">
                <span class="nav-link collapsed d-flex justify-content-between align-items-center"
                    data-bs-toggle="collapse" data-bs-target="#invitations">
                    <span>
                        <span class="sidebar-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M8.59 13.51L15.42 17.49M15.41 6.51L8.59 10.49M21 5C21 6.65685 19.6569 8 18 8C16.3431 8 15 6.65685 15 5C15 3.34315 16.3431 2 18 2C19.6569 2 21 3.34315 21 5ZM9 12C9 13.6569 7.65685 15 6 15C4.34315 15 3 13.6569 3 12C3 10.3431 4.34315 9 6 9C7.65685 9 9 10.3431 9 12ZM21 19C21 20.6569 19.6569 22 18 22C16.3431 22 15 20.6569 15 19C15 17.3431 16.3431 16 18 16C19.6569 16 21 17.3431 21 19Z"
                                    stroke="#667085" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                </path>
                            </svg>
                        </span>
                        <span class="sidebar-text">Invitations</span>
                    </span>
                    <span class="link-arrow">
                        <svg class="icon icon-sm" fill="currentColor" viewBox="0 0 20 20"
                            xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd"
                                d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                clip-rule="evenodd">
                            </path>
                        </svg>
                    </span>
                </span>
                <div class="multi-level collapse" role="list" id="invitations" aria-expanded="false">
                    <ul class="flex-column nav">
                        <li
                            class="nav-item disabled {{ Route::currentRouteName() == 'customer.merchants.invited' ? 'active' : '' }}">
                            <a class="nav-link" href="{{ route('customer.merchants.invited') }}">
                                <span
                                    class="sidebar-text w-100 d-flex justify-content-between align-items-center flex-row">
                                    <span>
                                        Invited Sellers
                                    </span>
                                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                        fill="none">
                                        <path
                                            d="M5.91735 8.33333H5.83317V6.66667C5.83317 4.36548 7.69865 2.5 9.99984 2.5C12.301 2.5 14.1665 4.36548 14.1665 6.66667V8.33333H14.0823M9.99984 11.6667V13.3333M15.8332 12.5C15.8332 15.7217 13.2215 18.3333 9.99984 18.3333C6.77818 18.3333 4.1665 15.7217 4.1665 12.5C4.1665 9.27834 6.77818 6.66667 9.99984 6.66667C13.2215 6.66667 15.8332 9.27834 15.8332 12.5Z"
                                            stroke="#FF007A" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round" />
                                    </svg>
                                </span>
                            </a>
                        </li>

                        <li class="nav-item {{ Route::currentRouteName() == 'customer.invitations' ? 'active' : '' }}">
                            <a href="{{ route('customer.invitations') }}" class="nav-link d-flex">
                                <span class="sidebar-text">Invitations from Sellers</span>
                            </a>
                        </li>

                    </ul>
                </div>
            </li>
            @endif
        </ul>
        <div class="d-flex w-100 align-items-center justify-content-center flex-col mb-4 mt-4 mt-md-0">
            <div class="cus-nav-footer-div1 d-flex justify-content-center align-items-center w-100 flex-col">
                <div class="cus-image-wrapper">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="21" viewBox="0 0 20 21" fill="none">
                        <path
                            d="M7.50004 9.17139L9.16671 10.8381L12.9167 7.08805M16.6667 17.9214V6.92139C16.6667 5.52126 16.6667 4.82119 16.3942 4.28641C16.1545 3.81601 15.7721 3.43355 15.3017 3.19387C14.7669 2.92139 14.0668 2.92139 12.6667 2.92139H7.33337C5.93324 2.92139 5.23318 2.92139 4.6984 3.19387C4.22799 3.43355 3.84554 3.81601 3.60586 4.28641C3.33337 4.82119 3.33337 5.52126 3.33337 6.92139V17.9214L5.62504 16.2547L7.70837 17.9214L10 16.2547L12.2917 17.9214L14.375 16.2547L16.6667 17.9214Z"
                            stroke="#7F56D9" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </div>
                <div class="cus-nav-footer-text1 mt-2 w-100 text-center">
                    @if (loggedInUser()->login_type == 'customer' && loggedInUser()->type == 'customer')
                    You are Logged In as a Buyer
                    @elseif(loggedInUser()->login_type == 'customer' && loggedInUser()->type == 'merchant')
                    You are Logged In as a Buyer
                    @else
                    You are Logged In as a Seller
                    @endif
                </div>
                <div class="mt-2 w-100 text-center">
                    <a href="{{ route('switch.account') }}" class="cus-nav-footer-text2">
                        @if (loggedInUser()->login_type == 'customer' && loggedInUser()->type == 'customer')
                        Switch to Seller View
                        @elseif(loggedInUser()->login_type == 'customer' && loggedInUser()->type == 'merchant')
                        Switch to Seller View
                        @else
                        Switch to Buyer View
                        @endif
                    </a>
                </div>
            </div>

            <div
                class="cus-nav-footer-div2 mt-4 d-flex justify-content-center align-items-md-start align-items-center w-100 flex-row">
                <div class="btn-group dropup w-100">
                    <button type="button"
                        class="w-100 d-flex justify-content-center align-items-center flex-row dropdown-toggle"
                        data-bs-toggle="dropdown" aria-expanded="false">
                        <img style="height: 40px; width:40px" class="avatar rounded-circle" alt="Image placeholder"
                            src="{{ url('assets/img/favicon/favicon.ico') }}">
                        <div class="w-100 ms-2 d-flex justify-content-center align-items-center flex-col">
                            <div class="cus-user-name w-100 text-start">
                                {{ auth()->user()->first_name ? auth()->user()->first_name . ' ' .
                                auth()->user()->last_name : 'User Name' }}
                            </div>
                            <div class="d-none d-md-flex cus-user-email w-100 text-start">
                                {{ auth()->user()->email ? (strlen(auth()->user()->email) > 25 ?
                                substr(auth()->user()->email, 0, 25) . '...' : auth()->user()->email) : 'Email' }}
                            </div>
                            <div class="d-flex d-md-none cus-user-email w-100 text-start">
                                {{ auth()->user()->email ? auth()->user()->email : 'Email' }}
                            </div>
                        </div>
                    </button>
                    <ul class="dropdown-menu col-12">
                        <li>
                            <a class="dropdown-item d-flex align-items-center" href="{{ route('profile') }}">
                                <svg class="dropdown-icon text-gray-400 me-2" fill="currentColor" viewBox="0 0 20 20"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path fill-rule="evenodd"
                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-6-3a2 2 0 11-4 0 2 2 0 014 0zm-2 4a5 5 0 00-4.546 2.916A5.986 5.986 0 0010 16a5.986 5.986 0 004.546-2.084A5 5 0 0010 11z"
                                        clip-rule="evenodd">
                                    </path>
                                </svg>
                                My Profile
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('logout') }}" class="dropdown-item d-flex align-items-center">
                                <svg class="dropdown-icon text-danger me-2" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1">
                                    </path>
                                </svg>Logout
                            </a>
                        </li>
                    </ul>
                </div>
                <div>
                    <a href="{{ route('logout') }}" style="cursor: pointer; text-decoration:none">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="21" viewBox="0 0 20 21" fill="none">
                            <path
                                d="M13.3333 14.5881L17.5 10.4214M17.5 10.4214L13.3333 6.25472M17.5 10.4214H7.5M7.5 2.92139H6.5C5.09987 2.92139 4.3998 2.92139 3.86502 3.19387C3.39462 3.43355 3.01217 3.81601 2.77248 4.28641C2.5 4.82119 2.5 5.52126 2.5 6.92139V13.9214C2.5 15.3215 2.5 16.0216 2.77248 16.5564C3.01217 17.0268 3.39462 17.4092 3.86502 17.6489C4.3998 17.9214 5.09987 17.9214 6.5 17.9214H7.5"
                                stroke="#475467" stroke-width="1.66667" stroke-linecap="round"
                                stroke-linejoin="round" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>