<div>
    {!! generateBreadcrumb(
        [['name' => 'Invoices', 'url' => '#'], ['name' => 'Pending Invoices (Buyers)', 'url' => 'invoices.pending']],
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
                        Pending Invoices (Buyers)
                    </h2>
                </div>
                <div class="d-flex w-100 justify-content-md-end justify-content-center align-items-center">

                    @include('livewire.merchant.save-filter.save_filter_actions', ['savedFilters' => $savedFilters])

                    <a href="{{ route('invoices.add') }}" style="text-decoration: none" class="">
                        <button
                            style="border-radius: 8px;
                        border: 1px solid #FF007A;
                        background: #FF007A;
                        padding: 10px 14px;
                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                            class="d-flex justify-content-center align-items-center flex-row">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path
                                    d="M11.6666 1.89063V5.33274C11.6666 5.79945 11.6666 6.03281 11.7574 6.21107C11.8373 6.36787 11.9648 6.49535 12.1216 6.57525C12.2999 6.66608 12.5332 6.66608 12.9999 6.66608H16.442M13.3333 10.8327H6.66659M13.3333 14.166H6.66659M8.33325 7.49935H6.66659M11.6666 1.66602H7.33325C5.93312 1.66602 5.23306 1.66602 4.69828 1.9385C4.22787 2.17818 3.84542 2.56063 3.60574 3.03104C3.33325 3.56582 3.33325 4.26588 3.33325 5.66602V14.3327C3.33325 15.7328 3.33325 16.4329 3.60574 16.9677C3.84542 17.4381 4.22787 17.8205 4.69828 18.0602C5.23306 18.3327 5.93312 18.3327 7.33325 18.3327H12.6666C14.0667 18.3327 14.7668 18.3327 15.3016 18.0602C15.772 17.8205 16.1544 17.4381 16.3941 16.9677C16.6666 16.4329 16.6666 15.7328 16.6666 14.3327V6.66602L11.6666 1.66602Z"
                                    stroke="white" stroke-width="1.66667" stroke-linecap="round"
                                    stroke-linejoin="round" />
                            </svg>
                            <span style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                                Add New Invoices
                            </span>
                        </button>
                    </a>
                </div>
            </div>

        </div>

        <div class="card-body border-0 mt-0 pt-0 table-wrapper table-responsive mx-2">
            @include('layouts.includes.loader')
            <div class="col-12">
                <livewire:merchant.data-tables.pending-invoice-buyer-data-table/>
            </div>
        </div>

    </div>
</div>

<script>
    document.addEventListener('livewire:init', () => {
        document.querySelector('.saveFilter').addEventListener('click', saveCurrentUrl);
        function saveCurrentUrl() {
            Livewire.dispatch('merchant_pending_invoice_buyer_save_filters', [window.location.href]);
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
