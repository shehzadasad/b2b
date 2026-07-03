<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use \App\Models\Invoice;
use \App\Models\InvoiceItem;

new #[Layout('layouts.app')] class extends Component {

}
?>

<div>
    <div class="card border-0 shadow vh-100">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <h2 class="fs-5 fw-bold mb-0">Important Message</h2>
                </div>
            </div>
        </div>
        <div class=" card-body shadow">
            <div class="alert alert-info text-center">
                <p> Thank you so much for completing the onboarding application and showing your interest in our
                    solution.</p>
                <p>You will have to wait in order to unlock the sandbox environment. QP Financing team will soon reach
                    out to you for setting up an implementation call ! Thanks</p>
            </div>
        </div>
    </div>
</div>

