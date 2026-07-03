<?php

use App\Livewire\Forms\LoginForm;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component {
    public LoginForm $form;
    public $pageName = 'Login';
}; ?>
<div>


    @include('auth.includes.heading_and_support_text', [
        'heading' => ' QuickBooks Disconnected',
        'supporting_text' =>
            'Your QuickBooks integration has been disconnected. You will no longer to be able to send/receive invoices directly between your QuickBooks account and Harvv account.',
    ])

    <p class="text-center mt-2">
        If you’d like to re-connect Harvv and your QuickBooks account,
        <a href="{{ route('quickbook.invoices') }}" class="sign-in-text">login to the portal.</a>
    </p>
    @if (Auth::check())
        <div class="mt-1 d-flex gap-15 justify-content-between">
            <a href="{{ route('quickbook.invoices') }}" class="w-100 btn text-center continue-btn">
                Go to Portal
            </a>
        </div>
    @endif

</div>
