<div>
    {!! generateBreadcrumb([['name' => 'Customers', 'url' => 'customers.index']], 1) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0">
            {{-- <div class="row align-items-center">
                <div class="col">
                    <h2 class="fs-5 fw-bold mb-0">{{ !$add ? 'Customers' : 'Add Customer' }}</h2>
                </div>
                <div class="col justify-end text-end">
                    <a href="javascript:void(0)" class="btn btn-sm btn-primary text-end" wire:click="addFn">
                        @if (!$add)
                        <i class="fa fa-plus"></i> Add Customer
                        @else
                            Cancel
                        @endif
                    </a>
                </div>
            </div> --}}

            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2
                        style="font-size: 30px;
                    font-style: normal;
                    font-weight: 600;
                    color:#101828">
                        Customers
                    </h2>
                </div>

                {{-- Modal --}}
                <div class="modal fade" id="staticBackdrop" wire:ignore.self data-bs-backdrop="static"
                    data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form wire:submit.prevent="addCustomerFn" action="#" method="POST">
                                @if (!$is_added)
                                    <div class="modal-body p-4">
                                        <div style="background-image: url('/assets/images/bg_pat.png'); background-repeat: no-repeat;
                                    background-size: cover;"
                                            class="w-100 d-flex justify-content-center align-items-center flex-col">
                                            <img src="{{ url('/assets/images/add_cus.png') }}" style="height: 40pt"
                                                class="img-fluid" alt="">
                                            <div style="font-size: 18px;
                                        font-weight: 600; color:#101828"
                                                class="w-100 text-center mt-3">
                                                Add Customer
                                            </div>
                                            <div style="color:  #475467;
                                        font-size: 14px;
                                        font-weight: 400;"
                                                class="w-100 text-center mt-1">
                                                Please enter the email address of customer you want to invite to Harvv
                                                Financing
                                                Solution
                                            </div>
                                        </div>
                                        <div class="w-100 mt-3 d-flex justify-content-center align-items-center">
                                            <div class="col-11">
                                                {!! textInputWithoutlabel('Email', 'email', true, 'Enter email here', 'email', null, null, [
                                                    'class' => 'col-12 w-100',
                                                ]) !!}
                                            </div>

                                        </div>
                                    </div>
                                @else
                                    <div class="modal-body p-4">
                                        <div class="w-100 d-flex justify-content-center align-items-center flex-col">
                                            <div
                                                class="d-flex justify-content-center align-items-center flex-md-row flex-col">
                                                <div style="width: 48px;
                                                height: 48px;
                                                padding: 12px;
                                                background:#DCFAE6;"
                                                    class=" rounded-circle">
                                                    <svg width="24" height="24" viewBox="0 0 24 24"
                                                        fill="none" xmlns="http://www.w3.org/2000/svg">
                                                        <path
                                                            d="M7.5 12L10.5 15L16.5 9M22 12C22 17.5228 17.5228 22 12 22C6.47715 22 2 17.5228 2 12C2 6.47715 6.47715 2 12 2C17.5228 2 22 6.47715 22 12Z"
                                                            stroke="#079455" stroke-width="2" stroke-linecap="round"
                                                            stroke-linejoin="round" />
                                                    </svg>
                                                </div>
                                                <div
                                                    class="d-flex ms-md-2 mt-2 mt-md-0 justify-content-center justify-content-md-start align-items-center flex-col">
                                                    <div style="color:#101828;
                                                    font-size: 18px;
                                                    font-weight: 600;"
                                                        class="w-100 text-md-start text-center">
                                                        Customer Added Successfully!
                                                    </div>
                                                    <div style="color: var(--colors-text-text-tertiary-600, #475467);
                                                    font-size: 14px;
                                                    font-weight: 400;"
                                                        class="w-100 text-md-start text-center mt-1">
                                                        You can check the customer list page
                                                    </div>
                                                </div>
                                            </div>
                                            <button
                                                style="border-radius: 8px;
                                            padding: 10px 16px;
                                            border: 1px solid #FF007A;
                                            background:#FF007A;
                                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                            color: #FFF;
                                            font-size: 16px;
                                            font-weight: 600;"
                                                class="w-100 mt-3" data-bs-dismiss="modal">
                                                Ok
                                            </button>
                                        </div>
                                    </div>
                                @endif
                                @if (!$is_added)
                                    <div class="modal-footer">
                                        <div
                                            class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col flex-md-row">
                                            <button
                                                style="border-radius: 8px;
                                        padding: 10px 16px;
                                        border: 1px solid #D0D5DD;
                                        background: #FFF;
                                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                        color: #344054;
                                        font-size: 16px;
                                        font-weight: 600;"
                                                class="w-100 me-md-2" data-bs-dismiss="modal" type="button">
                                                Cancel
                                            </button>

                                            <button class="w-100 mt-2 mt-md-0" type="submit"
                                                wire:loading.attr="disabled"
                                                style="border-radius: 8px;
                                        padding: 10px 16px;
                                        border: 1px solid #FF007A;
                                        background:#FF007A;
                                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);
                                        color: #FFF;
                                        font-size: 16px;
                                        font-weight: 600;">
                                                <span wire:loading>
                                                    <span class="spinner-border spinner-border-sm" role="status"
                                                        aria-hidden="true"></span>
                                                    Loading...
                                                </span>
                                                <span wire:loading.remove>
                                                    Add Customer
                                                </span>
                                            </button>

                                        </div>
                                        {{-- <button type="button" class="btn btn-secondary"
                                                data-bs-dismiss="modal">Close</button>
                                            <button type="button" class="btn btn-primary">Understood</button> --}}
                                    </div>
                                @endif
                            </form>
                        </div>
                    </div>
                </div>

                <div class="d-flex w-100 justify-content-md-end justify-content-center align-items-center">
                    {{-- wire:click="addFn" href="javascript:void(0)" --}}

                    @include('livewire.merchant.save-filter.save_filter_actions', ['savedFilters' => $savedFilters])
                    <button
                        style="border-radius: 8px;
                            border: 1px solid #FF007A;
                            background: #FF007A;
                            padding: 10px 14px;
                            box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                        class="d-flex justify-content-center align-items-center flex-row" type="button"
                        data-bs-toggle="modal" data-bs-target="#staticBackdrop">
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M15.8334 17.5V12.5M13.3334 15H18.3334M10.0001 12.5H6.66675C5.11361 12.5 4.33704 12.5 3.72447 12.7537C2.90771 13.092 2.2588 13.741 1.92048 14.5577C1.66675 15.1703 1.66675 15.9469 1.66675 17.5M12.9167 2.7423C14.1383 3.23679 15.0001 4.43443 15.0001 5.83333C15.0001 7.23224 14.1383 8.42988 12.9167 8.92437M11.2501 5.83333C11.2501 7.67428 9.7577 9.16667 7.91675 9.16667C6.0758 9.16667 4.58341 7.67428 4.58341 5.83333C4.58341 3.99238 6.0758 2.5 7.91675 2.5C9.7577 2.5 11.2501 3.99238 11.2501 5.83333Z"
                                stroke="white" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                        <span style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                            Add Customer
                        </span>
                    </button>
                </div>
            </div>

            {{-- <div class="row">
                <div class="col">
                    <div class="table-settings my-2">
                        <div class="row">
                                <div class="col d-flex">
                                    @if (!$add)
                                    <div class="input-group  me-lg-3 fmxw-300">
                                    <span class="input-group-text">
                                        <svg class="icon icon-xs" x-description="Heroicon name: solid/search"
                                             xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"
                                             aria-hidden="true">
                                            <path fill-rule="evenodd"
                                                  d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                                                  clip-rule="evenodd"></path>
                                        </svg>
                                    </span>
                                        <label for="search"></label><input type="text" class="form-control" wire:model="q" wire:key="searchusers" value="{{$q}}" id="search"
                                                                           placeholder="Search Customer">
                                    </div>
                                <button class="btn btn-sm px-3 btn-outline-primary ms-3"
                                    wire:click="searchFn">Filter</button>
                                <button class="btn btn-sm px-3 btn-outline-secondary ms-3"
                                    wire:click="resetSearchFn">Reset</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div> --}}



        </div>

        <div class="card-body border-0 mt-0 pt-0 table-wrapper table-responsive mx-2">
            {{-- @if (!$add) --}}
                {{-- -@include('layouts.includes.loader') --}}
                <div class="col-12">
                    <livewire:merchant.data-tables.customers-data-table/>
                </div>
            {{-- @else --}}
            {{-- <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-sm-6">
                            <!-- Email input field -->
                            {!! textInput('Email', 'email') !!}

                            <!-- Buttons -->
                            <div class="mt-3 text-center">
                                <a class="btn btn-sm btn-primary" wire:click="addCustomerFn" href="javascript:void(0)">Invite</a>
                                <a class="btn btn-sm btn-info" wire:click="addFn" href="javascript:void(0)">Cancel</a>
                            </div>
                        </div>
                    </div>
            </div> --}}


            {{-- @endif --}}
        </div>
    </div>
</div>
@push('js')
    <script>
        document.addEventListener('livewire:init', () => {
            var modalElement = document.getElementById('staticBackdrop');

            // Listen for the hidden.bs.modal event
            modalElement.addEventListener('hidden.bs.modal', function(event) {
                // window.livewire.emit('modalHidden');
                Livewire.dispatch('modalHidden');

            });
        });
    </script>

    <script>
        document.addEventListener('livewire:init', () => {
            document.querySelector('.saveFilter').addEventListener('click', saveCurrentUrl);
            function saveCurrentUrl() {
                Livewire.dispatch('merchant_customers_save_filters', [window.location.href]);
            }
        });
    </script>
@endpush
