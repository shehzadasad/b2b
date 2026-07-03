<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\MerchantApiKey;

new #[Layout('layouts.app')] class extends Component {}; ?>

<div class="row">
    {!! generateBreadcrumb(
        [
            ['name' => 'Settings', 'url' => '#'],
            [
                'name' => 'Business Onboarding',
                'url' => loggedInUser()->login_type === 'merchant' ? 'setting.onboarding' : 'customer.setting.onboarding',
            ],
        ],
        2,
    ) !!}
    <h2 style="color:#101828;
      font-size: 30px;
      font-weight: 600;">Onboarding Process</h2>
    <div class="col-12">
        <livewire:merchant.setting.onboarding.under_writing_status />
    </div>
    <div class="col-12">
        <livewire:merchant.setting.onboarding.businessinfo />
    </div>
    <div class="col-12">
        <livewire:merchant.setting.onboarding.address />
    </div>
</div>
