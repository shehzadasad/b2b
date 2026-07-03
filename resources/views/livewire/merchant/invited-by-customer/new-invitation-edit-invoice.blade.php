<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\InvoiceItem;

new #[Layout('layouts.invited_seller_layout')] class extends Component {
    use \App\Traits\OatfiConnect;

    public $invoice;
    public $invite;
    public $duration = 60;

    public $invite_json;
    public $po_number;
    public $lead_time;
    public $lead_time_unit = 'days';
    public $is_check_30_days = false,
        $is_check_60_days = false,
        $is_check_90_days = false;
    public $is_merchant_fee_days = 30;
    public $invoice_description, $due_date;
    public $line_items = [];
    public $selected_type = '';
    public $invoiceJson;

    public $discount_amount = 0;
    public $tax_amount = 0;
    public $discountType = '$';
    public $taxType = '$';
    public $direct_payment_fee_by = "merchant";

    public function mount($invite_token = null)
    { 
        $this->invite = \App\Models\CustomerInviteMerchant::where('invite_token', $invite_token)->first();
        if ($this->invite) {
            $this->invite_through = $this->invite->invite_through;
            $this->invite_json = json_decode($this->invite->json_data);
            $this->invoice = \App\Models\PendingInvoice::where('customer_invite_merchant_id', $this->invite->id)->first();

            if ($this->invoice) {
                $this->invoiceJson = json_decode($this->invoice->json_data);
                $this->invoice_description = $this->invoiceJson->description;
                $this->due_date = $this->invoiceJson->due_date;

                foreach ($this->invoiceJson->items as $item) {
                    $this->line_items[] = ['name' => $item->name, 'description' => $item->description, 'include_tax' => $item->include_tax, 'price' => $item->price, 'qty' => $item->qty];
                }
                $this->is_check_30_days = $this->invoiceJson->durations->is_check_30_days;
                $this->is_check_60_days = $this->invoiceJson->durations->is_check_60_days;
                $this->is_check_90_days = $this->invoiceJson->durations->is_check_90_days;
                $this->is_merchant_fee_days = $this->invoiceJson->merchant_to_pay_finance_fee_duration ?? 0;
                $this->discountType = $this->invoiceJson->discount->type ?? '$';
                $this->taxType = $this->invoiceJson->tax->type ?? '$';
                $this->discount_amount = $this->invoiceJson->discount->value ?? 0;
                $this->tax_amount = $this->invoiceJson->tax->value ?? 0;
                $this->direct_payment_fee_by = $this->invoiceJson->direct_payment_fee_by ?? "merchant";

            }
        }
    }
    public function addRow()
    {
        $this->line_items[] = ['name' => '', 'description' => '', 'include_tax' => false, 'price' => '', 'qty' => ''];
    }

    public function setTaxType($type)
    {
        $this->taxType = $type;
    }
    public function setDiscountType($type)
    {
        $this->discountType = $type;
    }

    public function removeRow($index)
    {
        unset($this->line_items[$index]);
        $this->line_items = array_values($this->line_items);
    }

    public function save()
    {
        $validated = $this->validate(
            [
                'due_date' => 'required|date',
                'invoice_description' => 'required|string',
            ],
            [
                'due_date.required' => 'Please select due date',
                'invoice_description.required' => 'Please enter invoice description',
            ],
        );

        if (count($this->line_items) == 0) {
            $this->dispatch('alert_pop', 'error', 'Please add line items');
        } else {
            $this->validate([
                'line_items.*.name' => 'required|string',
                'line_items.*.price' => 'required|numeric',
                'line_items.*.qty' => 'required|integer',
            ]);
            if ($this->lead_time > 0 && empty($this->po_number)) {
                    $this->dispatch('alert_pop', 'error', 'Please enter PO number');
                    return false;
                }
            if ($this->is_check_30_days || $this->is_check_60_days || $this->is_check_90_days) {
                try {
                    \Illuminate\Support\Facades\DB::transaction(function () {
                        $data['durations'] = [
                            'is_check_30_days' => $this->is_check_30_days,
                            'is_check_60_days' => $this->is_check_60_days,
                            'is_check_90_days' => $this->is_check_90_days,
                        ];

                        $data['description'] = $this->invoice_description;
                        $data['due_date'] = $this->due_date;
                        $data['type'] = $this->selected_type;

                        $total = 0;
                        $item_arra = [];
                        $total_tax = 0;
                        $sub_total = 0;
                        if (sizeof($this->line_items) > 0) {
                            foreach ($this->line_items as $item) {
                                $innerItem = [];
                                $innerItem['name'] = $item['name'];
                                $innerItem['price'] = $item['price'];
                                $innerItem['qty'] = $item['qty'];
                                $innerItem['include_tax'] = $item['include_tax'];

                                $innerItem['description'] = $item['description'];
                                $innerItem['sub_total'] = $item['price'] * $item['qty'];

                                $ptotal = $item['price'] * $item['qty'];
                                $sub_total = $sub_total + $ptotal;

                                if ($innerItem['include_tax']) {
                                    if ($this->taxType == '$') {
                                        $total_tax = $total_tax + ($this->tax_amount * $item['qty']);
                                    } else {
                                        $total_tax = $total_tax + ($ptotal * $this->tax_amount) / 100;
                                    }
                                }

                                $item_arra[] = $innerItem;
                            }
                        }
                        $data['items'] = $item_arra;

                        $data['discount'] = [
                            'type' => $this->discountType,
                            'value' => $this->discount_amount,
                            'amount' => 0,
                        ];

                        $data['tax'] = [
                            'type' => $this->taxType,
                            'value' => $this->tax_amount,
                            'amount' => $total_tax,
                        ];
                        $total = $sub_total;
                        if ($this->discount_amount > 0) {
                            if ($this->discountType == '$') {
                                $data['discount']['amount'] = $this->discount_amount;
                                $total = $sub_total - $this->discount_amount;
                            } else {
                                $data['discount']['amount'] = ($sub_total * $this->discount_amount) / 100;
                                $total = $sub_total - ($sub_total * $this->discount_amount) / 100;
                            }
                        }

                        $total = $total + $total_tax;

                        $data['total'] = $total;
                        $data['direct_payment_fee_by'] = $this->direct_payment_fee_by;
                        if ($this->is_merchant_fee_days > 0) {
                            $data['merchant_to_pay_finance_fee_duration'] = $this->is_merchant_fee_days;
                        } else {
                            $data['merchant_to_pay_finance_fee_duration'] = 0;
                        }

                        if ($this->invoice) {
                            $newInvoice = $this->invoice;
                            $newInvoice->json_data = json_encode($data);
                            if(!empty($this->po_number) && !empty($this->lead_time)  && !empty($this->lead_time_unit)){
                                $newInvoice->po_number = $this->po_number;
                                $newInvoice->lead_time = $this->lead_time;
                                $newInvoice->lead_time_unit = $this->lead_time_unit;
                            }

                            $newInvoice->save();
                            notify()->success('Invoice updated successfully');
                            return redirect(route('customer.invite.new.merchant.review.invoice', $this->invite->invite_token));
                        }
                    });
                } catch (\Exception $exception) {
                    \Illuminate\Support\Facades\Log::error('Got an error while creating invoice - ' . $exception->getMessage());
                    $this->dispatch('alert_pop', 'error', $exception->getMessage());
                }
            } else {
                $this->dispatch('alert_pop', 'error', 'Please select terms you want customer to opt for in financing');
            }
        }
    }
};
?>

<div class="container col-12 col-md-9 mt-3">
    <div class="w-100 d-flex justify-content-center align-items-center flex-col">
        <div class="rs1-heading w-100 text-center">
            Review Invoice
        </div>
        <div class="rs1-subheading mt-1 col-md-6 col-12 text-center">
            Please review and update your registration information. This information will be used to create an account
            for you
        </div>



        <form style="border-radius: 12px;
                padding:24px;
                border: 1px solid #EAECF0;
                background: #FFF" wire:submit.prevent="save" action="#" method="POST" class="w-100 col-12 mt-4 p-3">
            <div>
                @include('layouts.includes.loader')
                <div class="row col-12">
                    <div class="col-md-12 mb-3">
                        <div class="form-group">
                            <label style="font-size: 14px;
                                    font-weight: 600; color:#344054">Invoice
                                Description</label>
                            <textarea class="form-control" placeholder="Enter your invoice description..."
                                name="description" rows="4" wire:model="invoice_description"></textarea>
                            @error('invoice_description')
                            <span class="invalid-feedback">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>
                    <div class="w-100">
                        <div class="col-md-6 mb-3">
                            <div class="form-group">
                                <label style="font-size: 14px;
                                        font-weight: 600; color:#344054">
                                    Please Select the due date for your invoice:
                                </label>
                                <div class="input-group"><span class="input-group-text"><svg
                                            class="icon icon-xs text-gray-600" fill="currentColor" viewBox="0 0 20 20"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path fill-rule="evenodd"
                                                d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                                                clip-rule="evenodd"></path>
                                        </svg> </span><input class="form-control br-left-0" type="date"
                                        placeholder="dd/mm/yyyy" required="" wire:model="due_date">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label style="font-size: 14px;
                                    font-weight: 600; color:#344054" for="po_number">PO Number</label>
                            <input type="text" id="po_number" wire:model="po_number" class="form-control"
                                placeholder="Enter PO Number">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label style="font-size: 14px;
                                    font-weight: 600; color:#344054" for="lead_time">Lead Time</label>
                            <div class="d-flex">
                                <input type="number" id="lead_time" wire:model.live.debounce.500ms="lead_time"
                                    class="form-control" placeholder="Enter Lead Time">
                                <select id="lead_time_unit" wire:model.live.debounce.500ms="lead_time_unit"
                                    class="form-select ms-2">
                                    <option value="days">Days</option>
                                    <option value="weeks">Weeks</option>
                                    <option value="months">Months</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label style="font-size: 14px;
                                    font-weight: 600; color:#344054">
                            Please select preferred terms for seller's review:</label>
                        <ul class="list-unstyled list-inline d-sm-flex">
                            @if (($lead_time < 30 && $lead_time_unit=='days' ) || ($lead_time < 4 &&
                                $lead_time_unit=='weeks' )) <li class="mx-3">
                                <div class="form-check">
                                    <input id="30_days" style="cursor: pointer" class="form-check-input" type="checkbox"
                                        value="" wire:model.live="is_check_30_days">
                                    <label for="30_days" style="font-size: 14px;
                                                font-weight: 500; color:#344054; cursor: pointer"
                                        class="form-check-label">30 Days</label>
                                </div>
                                </li>
                                @endif
                                @if (
                                ($lead_time < 8 && $lead_time_unit=='weeks' ) || ($lead_time < 60 &&
                                    $lead_time_unit=='days' ) || ($lead_time < 2 && $lead_time_unit=='months' )) <li
                                    class="mx-3">
                                    <div class="form-check">
                                        <input id="60_days" style="cursor: pointer" class="form-check-input"
                                            type="checkbox" value="" wire:model.live="is_check_60_days">
                                        <label for="60_days" style="cursor: pointer; font-size: 14px;
                                                font-weight: 500; color:#344054" class="form-check-label">60
                                            Days</label>
                                    </div>
                                    </li>
                                    @endif
                                    @if (
                                    ($lead_time < 12 && $lead_time_unit=='weeks' ) || ($lead_time < 90 &&
                                        $lead_time_unit=='days' ) || ($lead_time < 3 && $lead_time_unit=='months' )) <li
                                        class="mx-3">
                                        <div class="form-check">
                                            <input id="90_days" style="cursor: pointer" class="form-check-input"
                                                type="checkbox" value="" wire:model.live="is_check_90_days">
                                            <label for="90_days" style="cursor: pointer; font-size: 14px;
                                                font-weight: 500; color:#344054" class="form-check-label">90
                                                Days</label>
                                        </div>
                                        </li>
                                        @endif
                        </ul>


                    </div>
                    @if ($is_check_30_days || $is_check_60_days || $is_check_90_days)
                    <div style="margin-top: -1%" class="col-12 mb-3">
                        <label style="font-size: 14px;
                            font-weight: 600; color:#344054">Please
                            select your preferred fees you want seller to cover for
                            their review:</label>
                        <ul class="list-unstyled list-inline d-sm-flex">
                            @if ($is_check_30_days || $is_check_60_days || $is_check_90_days)
                            <li class="mx-3">
                                <div class="form-check">
                                    <input style="cursor: pointer;" id="30_days_d" class="form-check-input" type="radio"
                                        value="30" name="is_merchant_days" wire:model="is_merchant_fee_days">
                                    <label for="30_days_d" style="cursor: pointer; font-size: 14px;
                                            font-weight: 500; color:#344054" class="form-check-label">30
                                        Days</label>
                                </div>
                            </li>
                            @endif
                            @if ($is_check_60_days || $is_check_90_days)
                            <li class="mx-3">
                                <div class="form-check">
                                    <input style="cursor: pointer;" id="60_days_d" class="form-check-input" type="radio"
                                        value="60" name="is_merchant_days" wire:model="is_merchant_fee_days">
                                    <label for="60_days_d" style="cursor: pointer; font-size: 14px;
                                            font-weight: 500; color:#344054" class="form-check-label">60
                                        Days</label>
                                </div>
                            </li>
                            @endif
                            @if ($is_check_90_days)
                            <li class="mx-3">
                                <div class="form-check">
                                    <input style="cursor: pointer;" id="90_days_d" class="form-check-input" type="radio"
                                        value="90" name="is_merchant_days" wire:model="is_merchant_fee_days">
                                    <label for="90_days_d" style="cursor: pointer; font-size: 14px;
                                            font-weight: 500; color:#344054" class="form-check-label">90
                                        Days</label>
                                </div>
                            </li>
                            @endif


                            <li class="mx-3">
                                <div class="form-check">
                                    <input style="cursor: pointer;" class="form-check-input" type="radio" value="0"
                                        name="is_merchant_days" wire:model="is_merchant_fee_days">
                                    <label style="cursor: pointer; font-size: 14px;
                                            font-weight: 500; color:#344054" class="form-check-label">None</label>
                                </div>
                            </li>

                        </ul>
                    </div>
                    @endif
                    <div class="col-12">
                        <label style="font-size: 14px;
                        font-weight: 600; color:#344054">Who will pay financing fees in case of direct payment:</label>
                        <ul class="list-unstyled list-inline d-sm-flex">
                            <li class="mx-3">
                                <div class="form-check form-check-inline">
                                    <input style="cursor: pointer;" id="direct_payment_fee_by_customer"
                                        class="form-check-input" type="radio" value="customer" {{
                                        $direct_payment_fee_by=='customer' ? 'checked' : '' }}
                                        name="direct_payment_fee_by" wire:model="direct_payment_fee_by">
                                    <label for="direct_payment_fee_by_customer"
                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                        Buyer (Customer)
                                    </label>
                                </div>
                            </li>
                            <li class="mx-3">
                                <div class="form-check form-check-inline">
                                    <input style="cursor: pointer;" id="direct_payment_fee_by_merchant"
                                        class="form-check-input" type="radio" value="merchant" {{
                                        $direct_payment_fee_by=='merchant' ? 'checked' : '' }}
                                        name="direct_payment_fee_by" wire:model="direct_payment_fee_by">
                                    <label for="direct_payment_fee_by_merchant"
                                        style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">

                                        Seller (You)
                                    </label>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <div style="margin-top: -1%" class="w-100">
                        @foreach ($line_items as $key => $row)
                        <div class="col-md-12 mb-4">
                            <div class="card border shadow mb-1">
                                <div class="card-header p-3 d-flex justify-content-between align-items-center flex-row">
                                    <h1 style="font-size: 20px;
                                            font-weight: 600;
                                            color:#101828
                                            ">
                                        Product # {{ $key + 1 }}</h1>
                                    <div>
                                        <button type="button" style="border-radius: 8px;
                                                    color:#fff;
                                                    font-weight:600;
                                                    font-size:14px;
                                                    border: 1px solid #FF007A;
                                                    background: #FF007A;
                                                    padding: 10px 14px;
                                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                            wire:click="removeRow({{ $key }})">
                                            Remove
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-lg-3 mb-3">
                                            <div class="form-group">
                                                <label style="font-size: 14px;
                                                        font-weight: 600; color:#344054">Name</label>
                                                <input wire:model="line_items.{{ $key }}.name" class="form-control"
                                                    placeholder="Enter Product Name">
                                            </div>
                                            @error('line_items.' . $key . '.name')
                                            <span class="invalid-feedback">This field required</span>
                                            @enderror

                                        </div>
                                        <div class="col-lg-3 mb-3">
                                            <div class="form-group">

                                                <label style="font-size: 14px;
                                                        font-weight: 600; color:#344054" for="annual_revenue">Price per
                                                    Item</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">
                                                        $
                                                    </span>
                                                    <input type="text" inputmode="numeric"
                                                        class="form-control br-left-0" placeholder="Price per Item"
                                                        wire:model="line_items.{{ $key }}.price">
                                                </div>
                                            </div>
                                            @error('line_items.' . $key . '.price')
                                            <span class="invalid-feedback">This field required</span>
                                            @enderror

                                        </div>
                                        <div class="col-lg-3 mb-3">
                                            <div class="form-group">
                                                <label style="font-size: 14px;
                                                        font-weight: 600; color:#344054">Quantity</label>
                                                <input wire:model="line_items.{{ $key }}.qty" class="form-control"
                                                    min="1" type="text" inputmode="numeric" placeholder="0"
                                                    pattern="[0-9]+">
                                            </div>
                                            @error('line_items.' . $key . '.qty')
                                            <span class="invalid-feedback">This field required</span>
                                            @enderror

                                        </div>
                                        <div class="col-lg-3 mb-3">
                                            <div class="form-group">
                                                <label style="font-size: 14px;
                                                        font-weight: 600; color:#344054">Description</label>
                                                <input wire:model="line_items.{{ $key }}.description"
                                                    class="form-control" type="text"
                                                    placeholder="Enter product description...">
                                            </div>
                                            @error('line_items.' . $key . '.description')
                                            <span class="invalid-feedback">This field required</span>
                                            @enderror

                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="w-100 text-start">
                                            <div class="form-check">
                                                <input id="tax_{{ $key }}" style="cursor: pointer"
                                                    wire:model="line_items.{{ $key }}.include_tax"
                                                    class="form-check-input" type="checkbox" value="">
                                                <label for="tax_{{ $key }}"
                                                    style="color:#344054; font-size: 14px; font-weight: 500;cursor: pointer;"
                                                    class="form-check-label">Include Tax</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endforeach
                        <div class="col-md-12 mb-3">
                            <button type="button" style="border-radius: 8px;
                                border: 1px solid #FF007A;
                                background: #FF007A;
                                padding: 10px 14px;
                                box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                class="d-flex justify-content-center align-items-center flex-row" wire:click="addRow">
                                <div style="color: #fff;font-weight:600; font-size:14px"
                                    class="d-flex justify-content-center align-items-center">
                                    +
                                </div>
                                <div class="d-flex justify-content-center align-items-center"
                                    style="margin-left:5px; color:#fff; font-weight:600; font-size:14px">
                                    Add Line Item
                                </div>
                            </button>
                        </div>

                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label style="font-size: 14px;
                            font-weight: 600; color:#344054">Tax
                                Amount
                            </label>
                            <div class="input-group">
                                <button style="color:#344054; font-size: 14px; font-weight: 500;"
                                    class="invoice-reject-button dropdown-toggle d-flex justify-content-center align-items-center flex-row"
                                    type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <div>
                                        {{ $taxType }}
                                    </div>
                                    <svg class="ms-2" width="20" height="20" viewBox="0 0 20 20" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path d="M5 7.5L10 12.5L15 7.5" stroke="#344054" stroke-width="1.66667"
                                            stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a wire:click="setTaxType('$')" style="cursor: pointer"
                                            class="dropdown-item">$</a></li>
                                    <li><a wire:click="setTaxType('%')" style="cursor: pointer"
                                            class="dropdown-item">%</a></li>
                                </ul>
                                <input type="number" placeholder="0" inputmode="numeric" wire:model="tax_amount"
                                    class="form-control br-left-0" aria-label="Text input with dropdown button">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="form-group">
                            <label style="font-size: 14px;
                            font-weight: 600; color:#344054">Discount
                                Amount</label>
                            <div class="input-group">
                                <button style="color:#344054; font-size: 14px; font-weight: 500;"
                                    class="invoice-reject-button dropdown-toggle d-flex justify-content-center align-items-center flex-row"
                                    type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <div>
                                        {{ $discountType }}
                                    </div>
                                    <svg class="ms-2" width="20" height="20" viewBox="0 0 20 20" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path d="M5 7.5L10 12.5L15 7.5" stroke="#344054" stroke-width="1.66667"
                                            stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a wire:click="setDiscountType('$')" style="cursor: pointer"
                                            class="dropdown-item">$</a></li>
                                    <li><a wire:click="setDiscountType('%')" style="cursor: pointer"
                                            class="dropdown-item">%</a></li>
                                </ul>
                                <input type="number" placeholder="0" inputmode="numeric" wire:model="discount_amount"
                                    class="form-control br-left-0" aria-label="Text input with dropdown button">
                                {{-- {!! textInputWithoutlabel('Tax', 'tax', $required = true, $placeholder = 'Enter tax
                                here', 'text') !!} --}}
                            </div>
                        </div>
                    </div>
                </div>
                <div style="border-radius: 12px; border: 1px solid #D0D5DD; background: #F9FAFB; box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                    class="w-100 d-flex justify-content-start align-items-center flex-col p-3">
                    <div class="w-100 d-flex justify-content-start align-items-center">
                        <div style="
                    border-radius: 8px;
                    border: 1px solid #EAECF0;
                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05)" class="p-2">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_2791_26186)">
                                    <path
                                        d="M9.99935 13.3327V9.99935M9.99935 6.66602H10.0077M18.3327 9.99935C18.3327 14.6017 14.6017 18.3327 9.99935 18.3327C5.39698 18.3327 1.66602 14.6017 1.66602 9.99935C1.66602 5.39698 5.39698 1.66602 9.99935 1.66602C14.6017 1.66602 18.3327 5.39698 18.3327 9.99935Z"
                                        stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </g>
                                <defs>
                                    <clipPath id="clip0_2791_26186">
                                        <rect width="20" height="20" fill="white" />
                                    </clipPath>
                                </defs>
                            </svg>
                        </div>
                    </div>
                    <div class="w-100 mt-3 d-flex justify-content-start align-items-center flex-col">
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            1. By offering terms in your invoice to buyer, you are agreeing that this
                            invoice will
                            be automatically applied for factoring and purchased by Oatfi through Harvv.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            2. Invoice terms, amount, and due-date is subject to change for buyer as per
                            selected
                            term by the buyer.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            3. You are agreeing to the general <a class="text-decoration-underline terms-add"
                                href="https://dashboard.oatfi.com/receivables-purchase-general-terms"
                                style="margin-left:2px; margin-right:2px;" target="_blank">Terms
                                &
                                Conditions</a> by Oatfi.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            4. Your settled amount, as a result of buyer opting for any term for payment of
                            invoice,
                            will vary depending on your financing fee configuration & buyer's selected term
                            and any
                            additional fees charged by Harvv as agreed in your contract.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            5. All the payments will be handled through Harvv <span
                                style="font-style: italic;margin-left:2px; margin-right:2px;">(or their
                                payment partner)</span> and you are agreeing to the general <a
                                class="text-decoration-underline terms-add" style="margin-left:2px; margin-right:2px;"
                                href="https://harvv.com/terms-and-conditions" target="_blank">Terms &
                                Conditions</a> and <a class="text-decoration-underline terms-add"
                                style="margin-left:2px; margin-right:2px;" target="_blank"
                                href="https://harvv.com/payment-processing-agreement">Payment
                                Processing Terms</a> by Harvv.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            6. If a line item is a deposit, it is considered "Shipped," and the Buyer is
                            responsible for
                            repayment. If the Seller materially breaches their contract or PO delivery date by
                            at least 30
                            days, the Seller must pay QisstPay/Harvv, and we will reimburse the Buyer.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            7. For unshipped items (excluding deposit line items), late payment fees are the
                            Buyer's
                            responsibility. However, the Seller is liable for the initial repayment amount until
                            the item is
                            shipped. If the contract is materially breached or more than 30 days late, the
                            Seller must repay
                            Harvv/QisstPay, which may be done via autodraft or deduction from payouts.
                        </p>
                        <p style="color:#344054; font-size: 14px; font-weight: 500;" class="w-100 text-start">
                            8. A rollover of terms can only be approved at the sole discretion of QisstPay/Harvv
                            and must be
                            requested on or before the due date.
                        </p>
                        {{-- <div class="w-100 text-start"> --}}
                            {{-- <div class="form-check"> --}}
                                {{-- <input id="terms" style="cursor: pointer" class="form-check-input" --}} {{--
                                    type="checkbox" --}} {{-- value=""> --}}
                                {{-- <label for="terms" --}} {{--
                                    style="color:#344054; font-size: 14px; font-weight: 500;cursor: pointer;" --}} {{--
                                    class="form-check-label">I accept the mentioned terms & --}}
                                    {{-- conditions</label> --}}
                                {{-- </div> --}}
                            {{-- </div> --}}
                    </div>
                </div>
            </div>
            <div
                class="w-100 mt-4 d-flex justify-content-md-between gap-md-3 gap-2 justify-content-center align-items-center flex-md-row flex-col">
                <a class="rs1-back-button w-100 text-center"
                    href="{{ route('customer.invite.new.merchant.review.invoice', $invite->invite_token) }}">
                    Back
                </a>

                <button type="submit" class="rs1-next-button w-100 text-center">
                    Save
                </button>
            </div>
        </form>




























        <div class="w-100 mt-4 d-flex justify-content-center align-items-center">
            @php
            if (!isset($step)) {
            $step = 2;
            }

            $tiksvg = ' <svg width="25" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                    d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                    fill="#FF007A" />
                <path
                    d="M1.46435 12C1.46435 5.7868 6.50114 0.75 12.7143 0.75C18.9276 0.75 23.9643 5.7868 23.9643 12C23.9643 18.2132 18.9276 23.25 12.7143 23.25C6.50114 23.25 1.46435 18.2132 1.46435 12Z"
                    stroke="#FF007A" stroke-width="1.5" />
                <path fill-rule="evenodd" clip-rule="evenodd"
                    d="M17.8107 7.39016L10.6507 14.3002L8.75073 12.2702C8.40073 11.9402 7.85073 11.9202 7.45073 12.2002C7.06073 12.4902 6.95073 13.0002 7.19073 13.4102L9.44073 17.0702C9.66073 17.4102 10.0407 17.6202 10.4707 17.6202C10.8807 17.6202 11.2707 17.4102 11.4907 17.0702C11.8507 16.6002 18.7207 8.41016 18.7207 8.41016C19.6207 7.49016 18.5307 6.68016 17.8107 7.38016V7.39016Z"
                    fill="white" />
            </svg>';

            @endphp
            <footer class="footer-wrapper">
                <div class="process-steps-wrapper d-flex justify-content-between">
                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            @if ($step == 1)
                            <p class="{{ $step == 1 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                            @else
                            {!! $tiksvg !!}
                            @endif
                            <p class="{{ $step >= 1 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                        </div>
                        <p
                            class="{{ $step >= 1 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                            STEP
                            1</p>
                        <p
                            class="{{ $step >= 1 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                            Review Information for Signup</p>
                    </div>


                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            @if ($step > 2)
                            {!! $tiksvg !!}
                            @else
                            <p class="{{ $step == 2 ? 'ongoing-step' : 'upcoming-step' }} m-0"></p>
                            @endif
                            <p class="{{ $step >= 2 ? 'on-going-hr-line' : 'upcoming-hr-line' }} hr-line"></p>
                        </div>
                        <p
                            class="{{ $step >= 2 ? 'number-steps-ongoing' : 'number-steps-upcoming' }} number-steps-text mt-3 mb-0">
                            STEP
                            2</p>
                        <p
                            class="{{ $step >= 2 ? 'description-steps-ongoing' : 'description-steps-upcoming' }} description-steps-text">
                            Review Invoice Information
                        </p>
                    </div>



                    <div class="align-items-center d-flex justify-content-center flex-column process-step-container">
                        <div class="position-relative d-flex align-items-end">
                            <p class="upcoming-step m-0"></p>
                        </div>
                        <p class="number-steps-upcoming number-steps-text mt-3 mb-0">STEP 3</p>
                        <p class="description-steps-upcoming description-steps-text">Setup Password Approve/Submit</p>
                    </div>
                </div>
            </footer>

        </div>
    </div>

</div>



@push('css')
<style>
    .logo-qp {
        flex-shrink: 0;
        width: 125px;
        height: 36px;
        position: relative;
        object-fit: cover;
    }
</style>
@endpush