<div>
    {!! generateBreadcrumb(
        [
            ['name' => 'Invoices', 'url' => '#'],
            ['name' => 'Pending Invoices (Sellers)', 'url' => 'merchant.customers.pending.invoices'],
        ],
        2,
    ) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2
                        style="font-size: 30px;
                    font-style: normal;
                    font-weight: 600;
                    color:#101828">
                        Pending Invoices (Sellers)
                    </h2>
                </div>

            </div>
            <div class="d-flex w-100 justify-content-md-end justify-content-center align-items-center gap-3">

                @include('livewire.merchant.save-filter.save_filter_actions', ['savedFilters' => $savedFilters,'custom_class'=>''])

            </div>

        </div>

        <div class="card-body border-0 mt-0 pt-0 table-wrapper table-responsive mx-2">
            @include('layouts.includes.loader')
            <div class="col-12">
                <livewire:merchant.data-tables.pending-invoice-seller-data-table/>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('livewire:init', () => {
        document.querySelector('.saveFilter').addEventListener('click', saveCurrentUrl);
        function saveCurrentUrl() {
            Livewire.dispatch('merchant_pending_invoice_seller_save_filters', [window.location.href]);
        }
    });
</script>
