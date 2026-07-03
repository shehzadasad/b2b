<div>
    {!! generateBreadcrumb(
    [
    ['name' => 'Invoices', 'url' => 'customer.invoices.index'],
    ],
    1,
    ) !!}
    <div class="card border-0 shadow">
        <div class="card-header border-0 pb-0 mb-0">
            <div
                class="d-flex justify-content-md-between justify-content-center flex-col flex-md-row w-100 align-items-center">
                <div class="w-100 text-md-start text-center">
                    <h2 class="c-card-header">
                        Invoices
                    </h2>
                </div>
            </div>

            <div class="d-flex w-100 justify-content-md-end justify-content-center align-items-center gap-3">
                @include('livewire.merchant.save-filter.save_filter_actions', ['savedFilters' =>
                $savedFilters,'custom_class'=>''])
            </div>

        </div>

        <div class="card-body border-0 mt-3 pt-0 table-wrapper table-responsive mx-2">
            @include('layouts.includes.loader')
            <div class="col-12">
                <livewire:customer.data-tables.invoices-data-table />
            </div>
        </div>

    </div>
</div>
<script>
    document.addEventListener('livewire:init', () => {
        document.querySelector('.saveFilter').addEventListener('click', saveCurrentUrl);
        function saveCurrentUrl() {
            Livewire.dispatch('customer_invoice_save_filters', [window.location.href]);
        }

        setTimeout(function (){
            document.querySelectorAll('.copyLinkButton').forEach(function (button) {
                button.addEventListener('click', function() {
                    // Retrieve the link from the data-link attribute
                    const link = this.getAttribute('data-link');

                    if (!link) {
                        alert('No link available to copy!');
                        return;
                    }

                    // Create a temporary input element
                    const tempInput = document.createElement('input');
                    tempInput.value = link;
                    document.body.appendChild(tempInput);

                    // Select the text and copy it
                    tempInput.select();
                    tempInput.setSelectionRange(0, 99999); // For mobile devices
                    document.execCommand('copy');

                    // Remove the temporary input element
                    document.body.removeChild(tempInput);

                    alert('Link copied to clipboard!');
                });
            });
        }, 1000);
    });
</script>