<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\User;
use App\Models\InvoiceItem;
use App\Mail\NotifiyingCustomerOnInvoiceCreation;
use Illuminate\Support\Facades\Log;

new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\OatfiConnect;
    use \App\Traits\CustomerIo;

    public $user;

    public $is_check_30_days = false,
        $is_check_60_days = false,
        $is_check_90_days = false;
    public $is_merchant_fee_days = 30;
    public $invoice_description, $due_date;
    public $merchants = [];
    public $line_items = [];
    public $chosen_merchant;

    public $discount_amount = 0;

    public $tax_amount = 0;

    public $types = [];
    public $selected_type = '';

    public $company;
    public $invite;
    public $invite_token;
    public $discountType = '$';
    public $taxType = '$';
    public $direct_payment_fee_by = "merchant";
    public $save_invoice_data = false;
    public $show_modal = false;

    public function mount($invite_token)
    {
        $this->invite_token = $invite_token;
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        $this->selected_type = 'FACTORINGFUNDINGLOAN';
        $this->invite = \App\Models\CustomerInviteMerchant::where('invite_token', $invite_token)->first();
    }

    public function save_preview()
    {
        $this->save_invoice_data = true;
        $this->save();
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
        $this->validate([
            'due_date' => 'required|date',
            'invoice_description' => 'required|string',
        ]);

        if (count($this->line_items) == 0) {
            $this->dispatch('alert_pop', 'error', 'Please add line items');
        } else {
            $this->validate([
                'line_items.*.name' => 'required|string',
                'line_items.*.price' => 'required|numeric',
                'line_items.*.qty' => 'required|integer',
            ]);

            if ($this->is_check_30_days || $this->is_check_60_days || $this->is_check_90_days) {
                if ($this->save_invoice_data) {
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
                                    $total = $total + $item['price'] * $item['qty'];
                                    $item_arra[] = $innerItem;

                                    $ptotal = $item['price'] * $item['qty'];
                                    $sub_total = $sub_total + $ptotal;

                                    if ($innerItem['include_tax']) {
                                        if ($this->taxType == '$') {
                                            $total_tax = $total_tax + ($this->tax_amount * $item['qty']);
                                        } else {
                                            $total_tax = $total_tax + ($ptotal * $this->tax_amount) / 100;
                                        }
                                    }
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

                            if ($this->is_merchant_fee_days > 0) {
                                $data['merchant_to_pay_finance_fee_duration'] = $this->is_merchant_fee_days;
                            }
                            $data['direct_payment_fee_by'] = $this->direct_payment_fee_by;

                            $selected_merchant = User::where('email', $this->invite->email)->first();
                            if (!$selected_merchant) {
                                $newInvoice = new \App\Models\PendingInvoice();
                                $newInvoice->customer_user_id = $this->user->id;
                                $newInvoice->customer_company_id = $this->company->id;
                                $newInvoice->customer_email = $this->user->email;
                                $newInvoice->sent_by = 'customer';
                                $newInvoice->customer_invite_merchant_id = $this->invite->id;
                                $newInvoice->json_data = json_encode($data);
                                $newInvoice->save();

                                $link = route('customer.invite.new.merchant', $this->invite->invite_token);
                                $sendemail = \Illuminate\Support\Facades\Mail::to($this->invite->email)->send(new \App\Mail\CustomerToSellerInvoice\NewMerchantPendingInvoiceMail($newInvoice, $link, $total, true));

                                notify()->success('Invoice added successfully');
                                return redirect(route('customer.pending.invoice.seller'));
                            } else {
                                $selected_company = $selected_merchant->company();
                                if ($selected_company) {
                                    $newInvoice = new \App\Models\PendingInvoice();
                                    $newInvoice->merchant_user_id = $selected_merchant->id;
                                    $newInvoice->merchant_company_id = $selected_company->id;
                                    $newInvoice->customer_user_id = $this->user->id;
                                    $newInvoice->customer_company_id = $this->company->id;
                                    $newInvoice->customer_email = $this->user->email;
                                    $newInvoice->sent_by = 'customer';
                                    $newInvoice->customer_invite_merchant_id = $this->invite->id;
                                    $newInvoice->json_data = json_encode($data);
                                    $newInvoice->save();

                                    $link = route('merchant.customers.pending.invoices.detail', encrypt($newInvoice->id));
                                    $sendemail = \Illuminate\Support\Facades\Mail::to($selected_merchant->email)->send(new \App\Mail\CustomerToSellerInvoice\ExistingMerchantPendingInvoiceMail($newInvoice, $link, $total, true));

                                    notify()->success('Invoice added successfully');
                                    return redirect(route('customer.pending.invoice.seller'));
                                } else {
                                    $this->dispatch('alert_pop', 'error', 'The selected merchant does not have any company.');
                                }
                            }
                        });
                    } catch (\Exception $exception) {
                        Log::error('Got an error while creating invoice - ' . $exception->getMessage());
                        $this->dispatch('alert_pop', 'error', $exception->getMessage());
                    }
                } else {
                    $this->show_modal = true;
                    $this->dispatch('openModal');
                }
            } else {
                $this->dispatch('alert_pop', 'error', 'Please select terms you want customer to opt for in financing');
            }
        }
    }
};
?>
<div>
    {!! generateBreadcrumb(
        [['name' => 'Invoices', 'url' => '#'], ['name' => 'Create Invoice (New Seller)', 'url' => '#']],
        2,
    ) !!}
    @if (!$invite)
        <div class="card border-0 shadow">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <div class="alert alert-info">
                            Sorry the invite link is invalid or has expired.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div class="card border-0 shadow">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col">
                        <p style="font-size: 30px;
                    font-weight: 600;
                    color:#101828
                    "
                           class="py-0 mb-0">
                            Add New Invoice
                        </p>
                        <p class="py-0 mt-0 mb-0">This invoice will be send to <b>{{ $invite->first_name }}
                                {{ $invite->last_name }} ({{ $invite->email ?? '' }})</b></p>
                    </div>
                </div>
            </div>

            <div class="card-body">
                @include('layouts.includes.loader')

                <form wire:submit.prevent="save" action="#" method="POST">

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <div class="form-group">
                                <label
                                    style="font-size: 14px;
                            font-weight: 600; color:#344054">Invoice
                                    Description</label>
                                <textarea class="form-control" placeholder="Enter your invoice description..."
                                          name="description" rows="4"
                                          wire:model="invoice_description"></textarea>
                                @error('invoice_description')
                                <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                        <div class="w-100">
                            <div class="col-md-6 mb-3">
                                <div class="form-group">
                                    <label
                                        style="font-size: 14px;
                                font-weight: 600; color:#344054">
                                        Please Select the due date for your invoice:
                                    </label>
                                    <div class="input-group"><span class="input-group-text"><svg
                                                class="icon icon-xs text-gray-600" fill="currentColor"
                                                viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                                <path fill-rule="evenodd"
                                                      d="M6 2a1 1 0 00-1 1v1H4a2 2 0 00-2 2v10a2 2 0 002 2h12a2 2 0 002-2V6a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v1H7V3a1 1 0 00-1-1zm0 5a1 1 0 000 2h8a1 1 0 100-2H6z"
                                                      clip-rule="evenodd"></path>
                                            </svg> </span><input class="form-control br-left-0" type="date"
                                                                 placeholder="dd/mm/yyyy" required=""
                                                                 wire:model="due_date">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label
                                    style="font-size: 14px;
                                        font-weight: 600; color:#344054">
                                    Please select preferred terms for seller's review:</label>
                                <ul class="list-unstyled list-inline d-sm-flex">
                                    <li class="mx-3">
                                        <div class="form-check">
                                            <input id="30_days" style="cursor: pointer" class="form-check-input"
                                                   type="checkbox" value="" wire:model.live="is_check_30_days">
                                            <label for="30_days"
                                                   style="font-size: 14px;
                                        font-weight: 500; color:#344054; cursor: pointer"
                                                   class="form-check-label">30
                                                Days</label>
                                        </div>
                                    </li>
                                    <li class="mx-3">
                                        <div class="form-check">
                                            <input id="60_days" style="cursor: pointer" class="form-check-input"
                                                   type="checkbox" value="" wire:model.live="is_check_60_days">
                                            <label for="60_days"
                                                   style="cursor: pointer; font-size: 14px;
                                        font-weight: 500; color:#344054"
                                                   class="form-check-label">60 Days</label>
                                        </div>
                                    </li>
                                    <li class="mx-3">
                                        <div class="form-check">
                                            <input id="90_days" style="cursor: pointer" class="form-check-input"
                                                   type="checkbox" value="" wire:model.live="is_check_90_days">
                                            <label for="90_days"
                                                   style="cursor: pointer; font-size: 14px;
                                        font-weight: 500; color:#344054"
                                                   class="form-check-label">90 Days</label>
                                        </div>
                                    </li>
                                </ul>


                            </div>
                            <div class="col-md-6 mb-3">
                                @if ($is_check_30_days || $is_check_60_days || $is_check_90_days)

                                    <label
                                        style="font-size: 14px;
                                         font-weight: 600; color:#344054">Please
                                        select your preferred fees you want seller to cover for their review:</label>
                                    <ul class="list-unstyled list-inline d-sm-flex">
                                        @if ($is_check_30_days || $is_check_60_days || $is_check_90_days)
                                            <li class="mx-3">
                                                <div class="form-check">
                                                    <input style="cursor: pointer;" id="30_days_d"
                                                           class="form-check-input" type="radio" value="30"
                                                           name="is_merchant_days" wire:model="is_merchant_fee_days">
                                                    <label for="30_days_d"
                                                           style="cursor: pointer; font-size: 14px;
                                        font-weight: 500; color:#344054"
                                                           class="form-check-label">30 Days</label>
                                                </div>
                                            </li>
                                        @endif
                                        @if ($is_check_60_days || $is_check_90_days)
                                            <li class="mx-3">
                                                <div class="form-check">
                                                    <input style="cursor: pointer;" id="60_days_d"
                                                           class="form-check-input" type="radio" value="60"
                                                           name="is_merchant_days" wire:model="is_merchant_fee_days">
                                                    <label for="60_days_d"
                                                           style="cursor: pointer; font-size: 14px;
                                        font-weight: 500; color:#344054"
                                                           class="form-check-label">60 Days</label>
                                                </div>
                                            </li>
                                        @endif
                                        @if ($is_check_90_days)
                                            <li class="mx-3">
                                                <div class="form-check">
                                                    <input style="cursor: pointer;" id="90_days_d"
                                                           class="form-check-input" type="radio" value="90"
                                                           name="is_merchant_days" wire:model="is_merchant_fee_days">
                                                    <label for="90_days_d"
                                                           style="cursor: pointer; font-size: 14px;
                                        font-weight: 500; color:#344054"
                                                           class="form-check-label">90 Days</label>
                                                </div>
                                            </li>
                                        @endif

                                        @if ($user->is_none_allowed)
                                            <li class="mx-3">
                                                <div class="form-check">
                                                    <input style="cursor: pointer;" class="form-check-input"
                                                           type="radio" value="0" name="is_merchant_days"
                                                           wire:model="is_merchant_fee_days">
                                                    <label
                                                        style="cursor: pointer; font-size: 14px;
                                        font-weight: 500; color:#344054"
                                                        class="form-check-label">None</label>
                                                </div>
                                            </li>
                                        @endif
                                    </ul>

                                @endif
                                <div style="margin-top: -1.5%" class="">
                                    <label style="font-size: 14px;
                            font-weight: 600; color:#344054">
                                        Determine Who Covers Processing Fees for Direct Payments:</label>
                                    <ul class="list-unstyled list-inline d-sm-flex">
                                        <li class="mx-3">
                                            <div class="form-check form-check-inline">
                                                <input style="cursor: pointer;" id="direct_payment_fee_by_customer"
                                                       class="form-check-input"
                                                       type="radio"
                                                       value="customer"
                                                       {{ $direct_payment_fee_by == 'customer' ? 'checked' : ''}}
                                                       name="direct_payment_fee_by"
                                                       wire:model="direct_payment_fee_by">
                                                <label for="direct_payment_fee_by_customer"
                                                       style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">
                                                    Buyer (You)
                                                </label>
                                            </div>
                                        </li>
                                        <li class="mx-3">
                                            <div class="form-check form-check-inline">
                                                <input style="cursor: pointer;" id="direct_payment_fee_by_merchant"
                                                       class="form-check-input"
                                                       type="radio"
                                                       value="merchant"
                                                       {{ $direct_payment_fee_by == 'merchant' ? 'checked' : ''}}
                                                       name="direct_payment_fee_by"
                                                       wire:model="direct_payment_fee_by">
                                                <label for="direct_payment_fee_by_merchant"
                                                       style="cursor: pointer; font-size: 14px;font-weight: 500; color:#344054">

                                                    Seller (Merchant)
                                                </label>
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div style="margin-top: -1%" class="w-100">
                            @foreach ($line_items as $key => $row)
                                <div class="col-md-12 mb-4">
                                    <div class="card border shadow mb-1">
                                        <div
                                            class="card-header p-3 d-flex justify-content-between align-items-center flex-row">
                                            <h1
                                                style="font-size: 20px;
                                    font-weight: 600;
                                    color:#101828
                                    ">
                                                Product # {{ $key + 1 }}</h1>
                                            <div>
                                                <button type="button"
                                                        style="border-radius: 8px;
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
                                                        <label
                                                            style="font-size: 14px;
                                                font-weight: 600; color:#344054">Name</label>
                                                        <input wire:model="line_items.{{ $key }}.name"
                                                               class="form-control" placeholder="Enter Product Name">
                                                    </div>
                                                    @error('line_items.' . $key . '.name')
                                                    <span class="invalid-feedback">This field required</span>
                                                    @enderror

                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">

                                                        <label
                                                            style="font-size: 14px;
                                                font-weight: 600; color:#344054"
                                                            for="annual_revenue">Price per
                                                            Item</label>
                                                        <div class="input-group">
                                                            <span class="input-group-text">
                                                                $
                                                            </span>
                                                            <input type="text" inputmode="numeric"
                                                                   class="form-control br-left-0"
                                                                   placeholder="Price per Item"
                                                                   wire:model="line_items.{{ $key }}.price">
                                                        </div>
                                                    </div>
                                                    @error('line_items.' . $key . '.price')
                                                    <span class="invalid-feedback">This field required</span>
                                                    @enderror

                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px;
                                                font-weight: 600; color:#344054">Quantity</label>
                                                        <input wire:model="line_items.{{ $key }}.qty"
                                                               class="form-control" min="1" type="text"
                                                               inputmode="numeric" placeholder="0" pattern="[0-9]+">
                                                    </div>
                                                    @error('line_items.' . $key . '.qty')
                                                    <span class="invalid-feedback">This field required</span>
                                                    @enderror

                                                </div>
                                                <div class="col-lg-3 mb-3">
                                                    <div class="form-group">
                                                        <label
                                                            style="font-size: 14px;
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
                                        </div>
                                        <div class="row ms-2">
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
                            @endforeach
                            <div class="col-md-12 mb-3">
                                <button type="button"
                                        style="border-radius: 8px;
                        border: 1px solid #FF007A;
                        background: #FF007A;
                        padding: 10px 14px;
                        box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                                        class="d-flex justify-content-center align-items-center flex-row"
                                        wire:click="addRow">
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
                        <div class="col-md-6 mb-3">
                            <div class="form-group">
                                <label
                                    style="font-size: 14px;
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
                                        <svg class="ms-2" width="20" height="20" viewBox="0 0 20 20"
                                             fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M5 7.5L10 12.5L15 7.5" stroke="#344054" stroke-width="1.66667"
                                                  stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a wire:click="setTaxType('$')" style="cursor: pointer"
                                               class="dropdown-item">$</a></li>
                                        <li><a wire:click="setTaxType('%')" style="cursor: pointer"
                                               class="dropdown-item">%</a></li>
                                    </ul>
                                    <input type="text" placeholder="0" inputmode="numeric"
                                           wire:model="tax_amount" class="form-control br-left-0 @if($taxType == '$') br-right-0 @endif"
                                           aria-label="Text input with dropdown button">
                                    @if($taxType == '$')
                                        <span class="input-group-text terms-add" id="basic-addon2">Per Unit</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="form-group">
                                <label
                                    style="font-size: 14px;
                            font-weight: 600; color:#344054">Discount
                                    Amount</label>
                                <div class="input-group">
                                    <button style="color:#344054; font-size: 14px; font-weight: 500;"
                                            class="invoice-reject-button dropdown-toggle d-flex justify-content-center align-items-center flex-row"
                                            type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <div>
                                            {{ $discountType }}
                                        </div>
                                        <svg class="ms-2" width="20" height="20" viewBox="0 0 20 20"
                                             fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M5 7.5L10 12.5L15 7.5" stroke="#344054" stroke-width="1.66667"
                                                  stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a wire:click="setDiscountType('$')" style="cursor: pointer"
                                               class="dropdown-item">$</a></li>
                                        <li><a wire:click="setDiscountType('%')" style="cursor: pointer"
                                               class="dropdown-item">%</a></li>
                                    </ul>
                                    <input type="text" placeholder="0" inputmode="numeric"
                                           wire:model="discount_amount" class="form-control br-left-0 @if($discountType == '$') br-right-0 @endif"
                                           aria-label="Text input with dropdown button">
                                    @if($discountType == '$')
                                        <span class="input-group-text terms-add" id="basic-addon2">Per Unit</span>
                                    @endif
                                    {{-- {!! textInputWithoutlabel('Tax', 'tax', $required = true, $placeholder = 'Enter tax
                                here', 'text') !!} --}}
                                </div>
                            </div>
                        </div>
                    </div>
                    <div
                        class="w-100 mt-3 d-flex justify-content-center justify-content-md-end align-items-center flex-md-row flex-col">
                        <a class="col-12 col-md-auto invoice-reject-button" href="{{ route('invoices.index') }}">
                            Back
                        </a>
                        <button
                            class="col-12 invoice-accept-button col-md-auto d-flex mt-2 mt-md-0 ms-md-3 justify-content-center align-items-center flex-row"
                            type="submit" wire:loading.attr="disabled">
                            Preview & Send Invoice
                        </button>
                    </div>


                </form>
            </div>

        </div>
        @if($show_modal)
            <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false"
                 tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header ps-4 pe-4 border-0">
                            <h5 style="color:#19213D;
                        font-size: 18px;
                        font-weight: 600;"
                                class="d-flex justify-content-center align-items-center gap-3">
                                <div
                                    class="pip-eye-wrapper d-flex justify-content-center align-items-center">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24"
                                         viewBox="0 0 24 24" fill="none">
                                        <path
                                            d="M2.42012 12.7132C2.28394 12.4975 2.21584 12.3897 2.17772 12.2234C2.14909 12.0985 2.14909 11.9015 2.17772 11.7766C2.21584 11.6103 2.28394 11.5025 2.42012 11.2868C3.54553 9.50484 6.8954 5 12.0004 5C17.1054 5 20.4553 9.50484 21.5807 11.2868C21.7169 11.5025 21.785 11.6103 21.8231 11.7766C21.8517 11.9015 21.8517 12.0985 21.8231 12.2234C21.785 12.3897 21.7169 12.4975 21.5807 12.7132C20.4553 14.4952 17.1054 19 12.0004 19C6.8954 19 3.54553 14.4952 2.42012 12.7132Z"
                                            stroke="#344054" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round"/>
                                        <path
                                            d="M12.0004 15C13.6573 15 15.0004 13.6569 15.0004 12C15.0004 10.3431 13.6573 9 12.0004 9C10.3435 9 9.0004 10.3431 9.0004 12C9.0004 13.6569 10.3435 15 12.0004 15Z"
                                            stroke="#344054" stroke-width="2" stroke-linecap="round"
                                            stroke-linejoin="round"/>
                                    </svg>
                                </div>
                                <div>
                                    Preview Invoices
                                </div>
                            </h5>
                            <svg aria-label="Close" data-bs-dismiss="modal" style="cursor: pointer"
                                 width="24" height="24" viewBox="0 0 24 24" fill="none"
                                 xmlns="http://www.w3.org/2000/svg">
                                <path d="M17 7L7 17M7 7L17 17" stroke="black" stroke-width="2"
                                      stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div class="modal-body p-md-4 pt-md-0 p-0">
                            <div class="col-12 d-flex justify-content-center align-items-center">
                                <div class="col-12 d-flex justify-content-center align-items-center">
                                    <div class="card border-0 p-0 col-12">
                                        @include('layouts.includes.loader')
                                        <div class="card-body p-2 p-md-0 border-0 col-12">
                                            <div class="w-100 p-md-3 p-2 border rounded">

                                                {{-- Invoice Header --}}

                                                <div @if (isset($invoice_template_json->accent_color) &&
                                        !empty($invoice_template_json->accent_color))
                                                         style="background: {{
                                        $invoice_template_json->accent_color }}"
                                                     @else
                                                         style="background: #FF007A" @endif
                                                     class="rounded p-3 d-flex justify-content-center
                                        flex-col flex-lg-row align-items-center w-100">
                                                    <div
                                                        class="col-lg-6 gap-3 d-flex justify-content-center justify-content-lg-start align-items-center flex-col flex-lg-row">
                                                        <div style="width: 200pt; height:80pt"
                                                             class="cwl-wrapper d-flex flex-col justify-content-center align-items-center gap-2">
                                                            {{-- @if (isset($invoice_template_json->logo_url) && !empty($invoice_template_json->logo_url))
                                                            <img src="{{ $invoice_template_json->logo_url }}" alt="" style="height: 40px;">
                                                            <div class="d-flex flex-row align-items-center justify-content-center gap-2">
                                                                <div class="cwl-powered-by">
                                                                  Powered By
                                                                </div>
                                                                <img src="{{ url('/assets/img/brand/qp.png') }}"
                                                                      style="height: 20px; width:60px" alt="">
                                                            </div>
                                                            @else --}}
                                                            <img src="{{ url('/assets/img/brand/qp.png') }}"
                                                                 style="height: 30pt" alt="">
                                                            {{-- @endif--}}
                                                        </div>
                                                        <div
                                                            class="w-100 d-flex justify-content-center justify-content-lg-start align-items-center flex-col">
                                                            <div style="font-size: 20px;
                                                font-weight: 700;"
                                                                 class="w-100 text-white text-lg-start text-center">
                                                                INVOICE
                                                            </div>
                                                            <div style="font-size: 14px;
                                                font-weight: 400;"
                                                                 class="text-white w-100 text-lg-start text-center">

                                                                {{$company->addressSingle->short_address}}
                                                                , {{$company->addressSingle->city}}
                                                                , {{$company->addressSingle->state}}
                                                                ,<br>{{$company->addressSingle->zip}}
                                                                , {{$company->addressSingle->country}}
                                                            </div>
                                                            <div style="font-size: 14px;
                                                font-weight: 400;"
                                                                 class="text-white w-100 text-lg-start text-center">

                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div
                                                        class="col-lg-6 mt-2 mt-lg-0 d-flex justify-content-center justify-content-lg-end align-items-center flex-col">
                                                        <div
                                                            class="w-100 d-flex justify-content-center justify-content-lg-end align-items-center">

                                                            @if (isset($invoice_template_json->logo_url) &&
                                                            !empty($invoice_template_json->logo_url))
                                                                <img
                                                                    src="{{ $invoice_template_json->logo_url }}"
                                                                    alt="" class="invoice-custom-logo">
                                                            @else
                                                                <div
                                                                    style="background: #fff; width:min-content"
                                                                    class="p-2 rounded-pill d-flex justify-content-center align-items-center">

                                                                    <svg width="15" height="16"
                                                                         viewBox="0 0 132 260"
                                                                         fill="none"
                                                                         xmlns="http://www.w3.org/2000/svg">
                                                                        <path
                                                                            d="M0 27.8721V160L40.3029 131.49L132 67.7661L131.992 63.6904L91.6892 35.6821V46.9487L40.3029 82.6592V0L0 27.8721Z"
                                                                            fill="url(#paint0_linear_61_3)"/>
                                                                        <path
                                                                            d="M132 232.128V100L91.6971 128.51L0 192.234L0.00787167 196.31L40.3108 224.318V213.051L91.6971 177.341V260L132 232.128Z"
                                                                            fill="url(#paint1_linear_61_3)"/>
                                                                        <defs>
                                                                            <linearGradient
                                                                                id="paint0_linear_61_3"
                                                                                x1="87.4243"
                                                                                y1="289.769"
                                                                                x2="-27.4222"
                                                                                y2="68.9572"
                                                                                gradientUnits="userSpaceOnUse">
                                                                                <stop
                                                                                    stop-color="#EC008C"/>
                                                                                <stop offset="1"
                                                                                      stop-color="#FC6767"/>
                                                                            </linearGradient>
                                                                            <linearGradient
                                                                                id="paint1_linear_61_3"
                                                                                x1="87.4243"
                                                                                y1="289.769"
                                                                                x2="-27.4222"
                                                                                y2="68.9572"
                                                                                gradientUnits="userSpaceOnUse">
                                                                                <stop
                                                                                    stop-color="#EC008C"/>
                                                                                <stop offset="1"
                                                                                      stop-color="#FC6767"/>
                                                                            </linearGradient>
                                                                        </defs>
                                                                    </svg>
                                                                    <div style="color: #000;
                                                      font-size: 10px;
                                                      font-weight: 600;" class="">
                                                                        Harvv
                                                                    </div>

                                                                </div>
                                                            @endif
                                                        </div>
                                                        {{-- <div
                                                            class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                                                            <div style="background: #fff;"
                                                                 class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                                                <div style="font-size: 10px;
                                                                              font-weight: 600;
                                                                              @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color)) color: {{ $invoice_template_json->accent_color }};
                                                                              @else
                                                                                 color:#FF007A; @endif" class="w-100">
                                                                    Invoice ID: # 0000

                                                                </div>
                                                            </div>
                                                        </div> --}}
                                                        {{-- <div
                                                            class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                                                            <div style="background: #fff;"
                                                                 class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                                                <div style="font-size: 10px;
                                                                              font-weight: 600;
                                                                              @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color)) color: {{ $invoice_template_json->accent_color }};
                                                                              @else
                                                                                 color:#FF007A; @endif">
                                                                    #0000

                                                                </div>
                                                            </div>
                                                        </div> --}}
                                                    </div>
                                                </div>

                                                {{-- Bill Summary --}}

                                                <div
                                                    class="col-12 mt-2 p-3 d-flex justify-content-lg-between justify-content-start flex-col flex-lg-row align-items-start">
                                                    <div
                                                        class="col-12 col-lg-4 d-flex justify-content-start align-items-start flex-col">
                                                        <div
                                                            class="w-100 d-flex justify-content-start align-items-start flex-col">
                                                            <div style="font-size: 18px;
                                                            font-weight: 600;
                                                            color:#19213D"
                                                                 class="w-100 text-start">
                                                                Invoice Address
                                                            </div>
                                                            <div style="font-size: 12px;
                                                        font-weight: 600;
                                                        color:#344054"
                                                                 class="w-100 mt-2 text-start">

                                                                {{  $this->company->company_name }}<br>
                                                                {{  $this->company->addressSingle->short_address }}<br>
                                                                {{
                                                                $this->company->addressSingle->address
                                                                }}
                                                                , {{
                                        $this->company->addressSingle->city
                                        ?? '' }},
                                                                {{
                                                                $this->company->addressSingle->state
                                                                ?? '' }}
                                                                ,<br>{{
                                        $this->company->addressSingle->zip
                                        ?? '' }}
                                                                , {{
                                        $this->company->addressSingle->country
                                        ?? '' }}
                                                            </div>

                                                        </div>
                                                    </div>

                                                    <div
                                                        class="col-12 col-lg-4 mt-2 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
                                                        <div
                                                            class="w-100 d-flex justify-content-start align-items-start flex-col">
                                                            <div style="font-size: 18px;
                                                        font-weight: 600;"
                                                                 class="w-100 text-start">
                                                                Details:
                                                            </div>
                                                            <div style="font-size: 12px;
                                                        font-weight: 600;
                                                        color:#344054"
                                                                 class="w-100 mt-2 text-start">
                                                                Creation Date :
                                                                {{ \Illuminate\Support\Carbon::now()->format('Y-m-d') }}
                                                            </div>
                                                            <div style="font-size: 12px;
                                                        font-weight: 600;
                                                        color:#344054"
                                                                 class="w-100 mt-1 text-start">
                                                                Due Date :
                                                                {{
                                                                \Illuminate\Support\Carbon::parse($this->due_date)->format('Y-m-d')
                                                                }}
                                                            </div>

                                                        </div>
                                                    </div>

                                                    <div
                                                        class="col-12 col-lg-4 mt-2 ms-lg-5 mt-lg-0 d-flex justify-content-start align-items-start flex-col">
                                                        <div
                                                            class="w-100 d-flex justify-content-start align-items-start flex-col">
                                                            <div style="font-size: 18px;
                                                        font-weight: 600;
                                                        color:#19213D"
                                                                 class="w-100 text-start">
                                                                Terms Offered:
                                                            </div>
                                                            <div
                                                                class="w-100 d-flex mt-2 justify-content-start align-items-center flex-row">
                                                                @if (@$this->is_check_30_days)
                                                                    <div
                                                                        class="rounded-full p-2 {{ $this->is_check_30_days ? 'selected-duration' : '' }}">
                                                                        30
                                                                    </div>
                                                                @endif
                                                                @if (@$this->is_check_60_days)
                                                                    <div style=""
                                                                         class="rounded-full p-2 {{ $this->is_check_60_days ? 'selected-duration' : '' }}">
                                                                        60
                                                                    </div>
                                                                @endif
                                                                @if (@$this->is_check_90_days)
                                                                    <div style=""
                                                                         class="rounded-full p-2 {{ $this->is_check_90_days ? 'selected-duration' : '' }}">
                                                                        90
                                                                    </div>
                                                                @endif
                                                            </div>


                                                            <div
                                                                class="w-100 mt-2 d-flex justify-content-start align-items-center flex-row">
                                                                <div style="font-size: 12px;
                                                    font-style: normal;
                                                    font-weight: 600;
                                                    color:#182230"
                                                                     class="w-100 text-start">
                                                                    Merchant To Pay Finance Fee:
                                                                </div>
                                                                <div
                                                                    class="w-100 d-flex justify-content-start align-items-center flex-row">
                                                                    @if (isset($invoice_json->merchant_to_pay_finance_fee_duration) &&
                                                                            $invoice_json->merchant_to_pay_finance_fee_duration > 0)
                                                                        <div
                                                                            class="ms-2 rounded-full fs-12 selected-duration">
                                                                            {{ $invoice_json->merchant_to_pay_finance_fee_duration }}
                                                                            Days
                                                                        </div>
                                                                    @else
                                                                        <div
                                                                            class="ms-2 rounded-full fs-12 selected-duration">
                                                                            None
                                                                        </div>
                                                                    @endif
                                                                </div>
                                                            </div>

                                                        </div>
                                                    </div>
                                                </div>


                                                <div
                                                    class="w-100 d-flex justify-content-center justify-content-md-between align-items-center flex-col flex-md-row">
                                                    <div style="
                                                border: 1px solid #ABEFC6;
                                                background: #ECFDF3;
                                                padding: 2px 8px 2px 6px;"
                                                         class="d-flex rounded-pill justify-content-center justify-content-md-start align-items-center flex-row">
                                                        <div style="color: #344054;
                                                    font-size: 12px;
                                                    font-weight: 500;">
                                                            Invoice Status:
                                                        </div>
                                                        <div style="
                                                    border: 1px solid #ABEFC6;
                                                    background: #ECFDF3;
                                                    color:#067647;
                                                    font-size: 12px;
                                                    font-weight: 500;
                                                    padding: 2px 8px 2px 6px;"
                                                             class="ms-2 rounded-pill">
                                                            Pending
                                                        </div>
                                                    </div>
                                                    <div style="
                                                border: 1px solid #B9E6FE;
                                                background: #F0F9FF;
                                                padding: 2px 8px 2px 6px;"
                                                         class="d-flex mt-2 mt-md-0 rounded-pill justify-content-center justify-content-md-start align-items-center flex-row">
                                                        <div style="color: #344054;
                                                font-size: 12px;
                                                font-weight: 500;">
                                                            Funding Status:
                                                        </div>

                                                        <div style="
                                                    border: 1px solid #B9E6FE;
                                                    background: #F0F9FF;
                                                    color:#026AA2;
                                                    font-size: 12px;
                                                    font-weight: 500;
                                                    padding: 2px 8px 2px 6px;"
                                                             class="ms-2 rounded-pill">
                                                            --
                                                        </div>

                                                    </div>
                                                </div>
                                                <div style="border-radius:12px;
                                            border: 0.6px solid #EBEFF6;
                                            background:  #FFF;
                                            box-shadow: 0px 2px 8px 0px rgba(25, 33, 61, 0.04), 0px 1px 3px 0px rgba(25, 33, 61, 0.05);"
                                                     class="w-100 p-3 mt-4 table-responsive">
                                                    <table class="table border-0 table-borderless">
                                                        <thead>
                                                        <tr class="border-bottom">
                                                            <th>
                                                        <span style="border-radius: 2px;
                                                            @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                                                                    background: {{ $invoice_template_json->accent_color }};
                                                                    color:#fff;
                                                                    @else
                                                                    background: #FEE4E2;
                                                                    color:#19213D;
                                                                        @endif" class="p-2">
                                                            Item
                                                        </span>
                                                            </th>
                                                            <th>
                                                        <span style="border-radius: 2px;
                                                                @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                                                                            background: {{ $invoice_template_json->accent_color }};
                                                                            color:#fff;
                                                                            @else
                                                                            background: #FEE4E2;
                                                                            color:#19213D;
                                                                                @endif"
                                                              class="p-2">
                                                            Quantity
                                                        </span>
                                                            </th>
                                                            <th>
                                                        <span style="border-radius: 2px;
                                                                @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                                                                            background: {{ $invoice_template_json->accent_color }};
                                                                            color:#fff;
                                                                            @else
                                                                            background: #FEE4E2;
                                                                            color:#19213D;
                                                                                @endif"
                                                              class="p-2">
                                                            Taxable
                                                        </span>
                                                            </th>
                                                            <th>
                                                        <span style="border-radius: 2px;
                                                                @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                                                                            background: {{ $invoice_template_json->accent_color }};
                                                                            color:#fff;
                                                                            @else
                                                                            background: #FEE4E2;
                                                                            color:#19213D;
                                                                                @endif"
                                                              class="p-2">
                                                            Price
                                                        </span>
                                                            </th>
                                                            <th>
                                                        <span style="border-radius: 2px;
                                                                    @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                                                                                background: {{ $invoice_template_json->accent_color }};
                                                                                color:#fff;
                                                                                @else
                                                                                background: #FEE4E2;
                                                                                color:#19213D;
                                                                                    @endif"
                                                              class="p-2">
                                                            Total
                                                        </span>
                                                            </th>
                                                        </tr>
                                                        </thead>
                                                        <tbody>
                                                        @php
                                                            $sub_total=0;
                                                             $total_tax=0;
                                                             @endphp
                                                        @foreach ($line_items as $item)
                                                            <tr class="border-bottom">
                                                                <td style="color:#19213D;
                                                        font-size: 14px;
                                                        font-weight: 600;
                                                        width: 400pt" class="py-4">
                                                                    {{ $item['name'] }}
                                                                </td>
                                                                <td style="color:#5D6481;
                                                        font-size: 14px;
                                                        font-weight: 400;" class="py-4">
                                                                    {{ $item['qty'] }}
                                                                </td>
                                                                <td style="color:#5D6481;
                                                            font-size: 14px;
                                                            font-weight: 400;" class="py-4">
                                                                    {{ @$item['include_tax'] ? 'Yes' : 'No'}}
                                                                </td>
                                                                <td style="color:#5D6481;
                                                            font-size: 14px;
                                                            font-weight: 400;" class="py-4">
                                                                    {{ formatCurrency($item['price']) }}
                                                                </td>
                                                                <td style="color:#19213D;
                                                        font-size: 14px;
                                                        font-weight: 600;" class="py-4">
                                                                    @php


                                                                        $item_total =  ($item['price'] * $item['qty']);

                                                                         $sub_total = $sub_total + $item_total;

                                                                        if (@$item['include_tax']) {
                                                                         if ($taxType == '$') {
                                                                             $total_tax = $total_tax + round($tax_amount * $item['qty'],2);
                                                                         }else{
                                                                             $total_tax = $total_tax +  ($item_total * $tax_amount) / 100;
                                                                         }
                                                                        }
                                                                    @endphp
                                                                    {{ formatCurrency($item_total) }}

                                                                </td>
                                                            </tr>

                                                        @endforeach

                                                        </tbody>
                                                    </table>
                                                </div>

                                                {{-- Invoice Bill Summary --}}

                                                @php
                                                    $actual_total = $sub_total;
                                                @endphp

                                                <div
                                                    class="col-12 pt-3 pb-1 mt-2 d-flex justify-content-center justify-content-md-between align-items-start flex-md-row flex-col">
                                                    <div style="border-radius: 12px;
                                                border: 1px solid #D0D5DD;
                                                background: #FFF;"
                                                         class="col-12 py-3 px-4 col-md-6">
                                                        <div
                                                            class="w-100 d-flex justify-content-start align-items-center flex-col">
                                                            <div
                                                                class="w-100 d-flex justify-content-start align-items-center flex-col">
                                                                <div style="font-size: 18px;
                                                            font-weight: 600;
                                                            color:#19213D"
                                                                     class="w-100 text-start">
                                                                    Invoice Description:
                                                                </div>
                                                                <div style="font-size: 14px;
                                                            font-weight: 500;
                                                            color:#182230"
                                                                     class="w-100 mt-2 text-start">

                                                                    {{ $invoice_description ?? 'No
                                                                    description available!' }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div style="border-radius: 12px;
                                                @if(isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color))
                                                background: {{ $invoice_template_json->accent_color }};
                                                filter: drop-shadow(0px 0px 4px {{ $invoice_template_json->accent_color }});
                                                @else
                                                background: #FF007A;
                                                filter: drop-shadow(0px 0px 4px #FF007A);
                                                @endif"
                                                         class="col-12 py-3 mt-4 mt-md-0 px-4 col-md-5">
                                                        <div
                                                            style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                                            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                                            <div style="font-size: 14px;
                                                    font-weight: 600;
                                                    color:#fff">
                                                                Sub-Total
                                                            </div>
                                                            <div style="font-size: 14px;
                                                    font-weight: 400;
                                                    color:#fff">
                                                                {{ formatCurrency($sub_total) }}
                                                            </div>
                                                        </div>


                                                        <div
                                                            style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                                            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                                            <div style="font-size: 14px;
                                                        font-weight: 600;
                                                        color:#fff">
                                                                Discount
                                                                @php
                                                                    $discountValue = 0;
                                                                  if ($discount_amount > 0) {
                                                                      if ($discountType == '$') {
                                                                          $discountValue = $discount_amount;
                                                                      } else {
                                                                          $discountValue = ($sub_total * $discount_amount) / 100;
                                                                      }
                                                                  }
                                                                @endphp


                                                            </div>
                                                            <div style="font-size: 14px;
                                                    font-weight: 400;
                                                    color:#fff">
                                                                {{ formatCurrency($discountValue) }}
                                                            </div>
                                                        </div>


                                                        <div
                                                            style="border-bottom: 0.6px solid rgba(255, 255, 255, 0.50);"
                                                            class="w-100 p-3 d-flex justify-content-between align-items-center flex-row">
                                                            <div style="font-size: 14px;
                                                        font-weight: 600;
                                                        color:#fff">
                                                                TAX
                                                            </div>
                                                            <div style="font-size: 14px;
                                                        font-weight: 400;
                                                        color:#fff">

                                                                {{ formatCurrency($total_tax) }}
                                                            </div>
                                                        </div>


                                                        <div
                                                            class="w-100 py-4 px-3 d-flex justify-content-between align-items-center flex-row">
                                                            <div style="font-size: 14px;
                                                    font-weight: 600;
                                                    color:#fff">
                                                                Total Amount
                                                            </div>
                                                            <div style="font-size: 14px;
                                                        font-weight: 400;
                                                        color:#fff">
                                                                @php
                                                                    $total_amount = floatval($sub_total) + floatval($total_tax) - floatval($discountValue);
                                                                @endphp

                                                                {{ formatCurrency($total_amount) }}
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>


                                                {{-- Invoice Footer --}}

                                                <div
                                                    class="pt-3 pb-1 mt-2 col-12 d-flex justify-content-start align-items-start flex-md-row flex-col">
                                                    <div class="col-12 col-md-4">
                                                        <div
                                                            class="w-100 d-flex justify-content-start align-items-start flex-col">
                                                            <div style="font-size: 18px;
                                                                font-weight: 600;
                                                                color:#19213D" class="w-100 text-start">
                                                                {{$company->company_name ?? ''}}

                                                            </div>
                                                            <div style="font-size: 12px;
                                                                font-weight: 400;
                                                                color:#5D6481" class="w-100 mt-2 text-start">
                                                                {{$company->addressSingle->short_address}}
                                                                , {{$company->addressSingle->city}}
                                                                , {{$company->addressSingle->state}}
                                                                ,<br>{{$company->addressSingle->zip}}
                                                                , {{$company->addressSingle->country}}

                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-4 mt-3 mt-md-0">
                                                        <div
                                                            class="w-100 d-flex justify-content-start align-items-start flex-col">
                                                            <div style="font-size: 18px;
                                                font-weight: 600;
                                                color:#19213D" class="w-100 text-start">
                                                                Harvv
                                                            </div>
                                                            <div style="font-size: 12px;
                                                font-weight: 400;
                                                color:#5D6481" class="w-100 mt-2 text-start">
                                                                www.harvv.com
                                                            </div>
                                                            <div style="font-size: 12px;
                                                font-weight: 400;
                                                color:#5D6481" class="w-100 mt-2 text-start">
                                                                b2b@harvv.com / +1 (844) 900-3096
                                                            </div>
                                                            <div style="font-size: 12px;
                                                font-weight: 400;
                                                color:#5D6481" class="w-100 mt-2 text-start">
                                                                2451 W. Grapevine Circle Suite 565
                                                                Grapevine, TX 76051
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-12 col-md-4 mt-3 mt-md-0">
                                                        <div
                                                            class="w-100 d-flex justify-content-end align-items-center flex-col">
                                                            @if (isset($invoice_template_json->logo_url) &&
                                                            !empty($invoice_template_json->logo_url))
                                                                <img
                                                                    src="{{ $invoice_template_json->logo_url }}"
                                                                    style="height: 40px" alt=""
                                                                    class="invoice-custom-logo">
                                                            @else
                                                                <div style="font-size: 18px;
                                                font-weight: 600;
                                                color:#19213D"
                                                                     class="d-flex justify-content-center align-items-center flex-row w-100 text-start">
                                                                    <svg width="32" height="32"
                                                                         viewBox="0 0 132 260"
                                                                         fill="none"
                                                                         xmlns="http://www.w3.org/2000/svg">
                                                                        <path
                                                                            d="M0 27.8721V160L40.3029 131.49L132 67.7661L131.992 63.6904L91.6892 35.6821V46.9487L40.3029 82.6592V0L0 27.8721Z"
                                                                            fill="url(#paint0_linear_61_3)"/>
                                                                        <path
                                                                            d="M132 232.128V100L91.6971 128.51L0 192.234L0.00787167 196.31L40.3108 224.318V213.051L91.6971 177.341V260L132 232.128Z"
                                                                            fill="url(#paint1_linear_61_3)"/>
                                                                        <defs>
                                                                            <linearGradient
                                                                                id="paint0_linear_61_3"
                                                                                x1="87.4243"
                                                                                y1="289.769"
                                                                                x2="-27.4222"
                                                                                y2="68.9572"
                                                                                gradientUnits="userSpaceOnUse">
                                                                                <stop
                                                                                    stop-color="#EC008C"/>
                                                                                <stop offset="1"
                                                                                      stop-color="#FC6767"/>
                                                                            </linearGradient>
                                                                            <linearGradient
                                                                                id="paint1_linear_61_3"
                                                                                x1="87.4243"
                                                                                y1="289.769"
                                                                                x2="-27.4222"
                                                                                y2="68.9572"
                                                                                gradientUnits="userSpaceOnUse">
                                                                                <stop
                                                                                    stop-color="#EC008C"/>
                                                                                <stop offset="1"
                                                                                      stop-color="#FC6767"/>
                                                                            </linearGradient>
                                                                        </defs>
                                                                    </svg>
                                                                    <div style="font-size: 20px;
                                                      font-weight: 600; color:#000" class="">
                                                                        Harvv
                                                                    </div>
                                                                </div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="invoice-reject-button"
                                    data-bs-dismiss="modal">Back
                            </button>
                            <button type="button" class="invoice-accept-button" wire:click="save_preview">Send Invoice
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endif
</div>
@push('css')
    <style>
        .small {
            font-size: 10px !important;
        }
    </style>
@endpush
@script

<script>


    $wire.on('openModal', function () {
        setTimeout(() => {
            var myModal = new bootstrap.Modal(document.getElementById('staticBackdrop'));
            myModal.show();
        }, 1000);
    });
</script>
@endscript
