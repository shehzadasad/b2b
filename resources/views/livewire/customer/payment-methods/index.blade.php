<div>
    <div class="card border-0 shadow">
        <div class="card-header">
            <div class="row align-items-center">
                <div class="col">
                    <h2 class="fs-5 fw-bold mb-0">
                        @if ($add == false)
                            Payment Methods
                        @else
                            Create Payment Method
                        @endif
                    </h2>
                </div>
                @if ($add == false)
                    <div class="col text-end">
                        <a href="javascript:void(0)" class="btn btn-sm" wire:click="addFn">
                            <i class="fa fa-plus"></i>
                        </a>
                    </div>
                @endif

            </div>
            @if ($add == false)
                <div class="row">
                    <div class="col">
                        <div class="table-settings my-2">
                            <div class="row justify-content-between align-items-center">
                                <div class="col-12 col-lg-12 d-md-flex">
                                    <div class="input-group  me-lg-3 fmxw-300">
                                        <span class="input-group-text">
                                            <svg class="icon icon-xs" x-description="Heroicon name: solid/search"
                                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                                fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd"
                                                    d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                                                    clip-rule="evenodd"></path>
                                            </svg>
                                        </span>
                                        <label for="search"></label><input type="text" class="form-control"
                                            wire:model="q" wire:key="searchusers" value="{{ $q }}"
                                            id="search" placeholder="Search Payment Method">
                                    </div>

                                    <button class="btn btn-sm px-3 btn-outline-primary ms-3"
                                        wire:click="searchFn">Filter</button>
                                    <button class="btn btn-sm px-3 btn-outline-secondary ms-3"
                                        wire:click="resetSearchFn">Reset</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
        @if ($add == false)
            <div class="card-body border-0 shadow table-wrapper table-responsive">
                @include('layouts.includes.loader')
                <div class="row">
                    <div class="col-12">
                        <table class="table border-0 table-borderless">
                            <thead style="background: #F9FAFB">
                                <tr class="border-bottom">
                                    <th class="border-gray-200">
                                        @include('layouts.includes.table_sorting', [
                                            'text' => '#',
                                            'field' => 'id',
                                        ])
                                    </th>
                                    <th class="border-gray-200">Brand</th>
                                    <th class="border-gray-200">Last4</th>
                                    <th class="border-gray-200">Expiry</th>
                                    <th class="border-gray-200">Created Date</th>
                                    <th class="border-gray-200">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($payment_methods as $payment_method)
                                    <tr>
                                        <td><a href="#" class="fw-bold">{{ $payment_method->id }}</a></td>
                                        <td>{{ $payment_method['card_brand'] ? $payment_method['card_brand'] : '-' }}
                                        </td>
                                        <td>{{ $payment_method['last4'] ? $payment_method['last4'] : '-' }}</td>
                                        <td>{{ $payment_method['expiry'] ? $payment_method['expiry'] : '-' }}</td>
                                        <td><span
                                                class="fw-normal">{{ UsDateFormat($payment_method['created_at']) }}</span>
                                        </td>
                                        <td>
                                            @if ($payment_method['is_default'] == 0)
                                                <a href="javascript:void(0)"
                                                    data-pm-id="{{ encrypt($payment_method->id) }}"
                                                    onclick="window.markDefault(this)"
                                                    class="btn btn-sm btn-success">Mark Default</a>
                                            @else
                                                -
                                            @endif
                                        </td>

                                    </tr>
                                @endforeach
                            </tbody>

                        </table>
                    </div>
                </div>
                <div class="row mt-4 ">
                    <div class="col-12 d-flex justify-content-end">
                        {!! $payment_methods->links() !!}
                    </div>
                </div>
            </div>
        @else
            <div class="card-body">
                @include('layouts.includes.loader')
                <form wire:submit.prevent="save" action="#" method="POST">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <div class="form-group">
                                <label>Card Number</label>
                                <input wire:model="card_number" class="form-control" placeholder="Enter Card Number">
                                @error('card_number')
                                    <span class="error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-group">
                                <label>Card Expiry</label>
                                <input wire:model="card_expiry" class="form-control"
                                    placeholder="Enter in MM/YY format">
                                @error('card_expiry')
                                    <span class="error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-group">
                                <label>CVV</label>
                                <input wire:model="cvv" class="form-control" placeholder="Enter CVV">
                                @error('cvv')
                                    <span class="error">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>


                    </div>

                    <div class="mt-3 float-end">
                        <button type="button" wire:click="addFn" class="btn btn-danger mt-2 animate-up-2">Cancel
                        </button>
                        <button type="submit" class="btn btn-gray-800 mt-2 animate-up-2">Add</button>
                    </div>
                </form>
            </div>
        @endif

    </div>
</div>
@push('css')
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
@endpush

@script
    <script>
        document.addEventListener('livewire:initialized', () => {
            // This function will now be defined and ready to be used after Livewire has loaded
            window.markDefault = function(element) {
                if (confirm('Are you sure you want to mark this card as default?')) {
                    var encryptedId = element.getAttribute('data-pm-id');
                    $wire.dispatch('markDefaultFn', {
                        id: encryptedId
                    });
                }
            };

        });
    </script>
@endscript
