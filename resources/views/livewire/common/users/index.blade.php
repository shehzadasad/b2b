<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.app')] class extends Component {}; ?>


<div class="row">
    {!! generateBreadcrumb([['name' => 'Settings', 'url' => '#'], ['name' => 'Users', 'url' => 'setting.users']], 2) !!}
    <div class="col-12">
        <livewire:common.users.users />
    </div>
    <div class="col-12">
        <livewire:common.users.invite_users />
    </div>
</div>
