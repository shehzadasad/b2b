{{-- Nav --}}
@include('layouts.includes.header')
@include('layouts.includes.nav')

<style>
    .datatablefilter-popover {
        width: 100%;
        max-width: 100%;
        max-height:400px;
        overflow-y: auto;
        padding: 10px;
        border: none;
        box-shadow: 0 0 10px 0 rgba(0, 0, 0, 0.1);
        border-radius: 10px;
    }
</style>
{{-- SideNav --}}
@if (auth()->check())
    @php
        $user = loggedInUser();
        $company = $user->company();
            $showSideBar = true;
        if ($company) {
            if ($company->integration_json == null) {
                $company->integration_json = json_encode(\App\Models\Company::integration_Config);
                $company->save();
                $userIntegrations = json_decode($company->integration_json, true);
            } else {
                $userIntegrations = json_decode($company->integration_json, true);
            }




            if (!$user->allow_user) {
                if ($user->login_type == 'merchant') {
                    if (isset($userIntegrations['package_subscription'])) {
                        if (!$userIntegrations['package_subscription']['optional']) {
                            if (!$userIntegrations['package_subscription']['completed']) {
                                $showSideBar = false;
                            }
                        }
                    }
                }
                if (isset($userIntegrations['plaid'])) {
                    if (!$userIntegrations['plaid']['optional']) {
                        if (!$userIntegrations['plaid']['completed']) {
                            $showSideBar = false;
                        }
                    }
                }
                if (isset($userIntegrations['quick_book'])) {
                    if (!$userIntegrations['quick_book']['optional']) {
                        if (!$userIntegrations['quick_book']['completed']) {
                            $showSideBar = false;
                        }
                    }
                }
            }
        }
        $showDraftInvoices = false;
        $showApiKey = false;
        if (!$showSideBar && $user->allow_user != 1) {
            $showDraftInvoices = false;
            $showApiKey = false;
        }

        if (!$showSideBar && $user->allow_user == 1) {
            if (isset($userIntegrations['quick_book']) && $userIntegrations['quick_book']['completed']) {
                $showDraftInvoices = true;
            }
            $showApiKey = true;
        }

        if ($showSideBar) {
            if (isset($userIntegrations['quick_book']) && $userIntegrations['quick_book']['completed']) {
                $showDraftInvoices = true;
            }
            $showApiKey = true;
        }


    @endphp

    @if ($user->login_type == 'customer')
        @if ($showSideBar)
            @include('layouts.includes.customer-sidenav')
        @else
            @include('layouts.includes.onboarding-sidenav')
        @endif
    @else
        @if ($showSideBar)
            @include('layouts.includes.sidenav')
        @else
            @include('layouts.includes.onboarding-sidenav')
        @endif
    @endif
@endif
<main class="content bg-white">
    <div class="min-vh-100">
        {{-- TopBar --}}
        @include('layouts.includes.topbar')

        <div class="bg-soft">
            @yield('content')
            {{ $slot ?? '' }}
        </div>
    </div>

    {{-- Footer --}}
    @include('layouts.includes.footer')
</main>
