<div style="border-radius: 12px; padding: 24px; border: 1px solid #EAECF0; background: #FFF;" class="w-100 mt-4">
    <div class="w-100 d-flex gap-3 justify-content-center align-items-center flex-col">
        <div class="w-100 d-flex justify-content-start align-items-center flex-col">
            <div style="color:#000; font-size: 16px; font-weight: 600; line-height: 24px;"
                class="w-100 text-md-start text-center">
                Please verify and accept the invoice to enable payment options:
            </div>
        </div>
        <div class="w-100 gap-3 d-flex justify-content-center flex-md-row flex-col align-items-center">
            <button wire:click="rejectInvoice"
                class="w-100 invoice-reject-button d-flex gap-2 justify-content-center align-items-center flex-row"
                type="submit">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M15 5L5 15M5 5L15 15" stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                        stroke-linejoin="round" />
                </svg>
                <div>
                    Reject
                </div>
            </button>
            <button wire:click="acceptInvoiceFn"
                class="invoice-accept-button w-100 d-flex gap-2 justify-content-center align-items-center flex-row"
                type="submit">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M16.6663 5L7.49967 14.1667L3.33301 10" stroke="white" stroke-width="1.66667"
                        stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <div class="ms-1">
                    Accept
                </div>
            </button>
        </div>
    </div>
</div>