<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use \App\Models\Invoice;
use \App\Models\User;
use \App\Models\InvoiceItem;
use \App\Mail\NotifiyingCustomerOnInvoiceCreation;
use Illuminate\Support\Facades\Log;

new #[Layout('layouts.app')] class extends Component {

}
?>
<div>
    <div class="card border-0 shadow">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <h2 class="fs-5 fw-bold mb-0">
                        Create New Invoice

                    </h2>
                </div>
                <div class="col text-end">
                    <a href="{{route('invoices.index')}}" class="btn btn-sm">
                        <i class="fa fa-chevron-left"></i> Back
                    </a>
                </div>
            </div>
        </div>

        <div class="card-body">
            @include('layouts.includes.loader')
            <form wire:submit.prevent="save" action="#" method="POST">
            
                

            </form>
        </div>

    </div>
</div>
@push('css')
    <style>
        .small {
            font-size: 10px !important;
        }
    </style>
@endpush
