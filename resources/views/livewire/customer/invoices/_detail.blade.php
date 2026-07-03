<?php
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use \App\Models\Invoice;
use \App\Models\InvoiceItem;
use \App\Models\UserStripeAccountDetail;
use \App\Traits\OatfiConnect;
use Stripe\Stripe;
use App\Jobs\TransferFundsToMerchantJob;

new #[Layout('layouts.app')] class extends Component {

    use \App\Traits\OatfiConnect;
    use \App\Traits\CustomerIo;

    public $user;
    public $invoice;
    public $tax_amount = 0;
    public $discount_amount = 0;
    public $late_fee_amount = 0;
    public $oatfi_invoice;
    public $oatfi_invoice_loan;
    public $oatfi_invoice_terms;
    public $duration;
    public $duration_json;
    public $invoice_id;
    public $fee_amount = 0;
    public $customer_oatfi_fee = 0;
    public $merchant_oatfi_fee = 0;

    public $invoiceViewFlag = true;


    public $company;

    public function mount($id = null)
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();
        try {
            if ($id) {
                $this->invoice_id = $invoice_id = decrypt($id);

                $this->invoice = Invoice::findorfail($invoice_id);
                $this->duration_json = json_decode($this->invoice->offered_package_json_data);
                $this->reloadData();
            }
        } catch (\Exception $exception) {
            return redirect()->back(); // Redirect back on failure
        }
    }

    public function reloadData()
    {
        $this->invoice = Invoice::find($this->invoice_id);
        if (!$this->invoice) {
            $this->dispatch('alert_pop', 'error', 'No invoice found');
            $this->redirect(route('customer.invoices.index'));
        } else {
            $this->oatfi_invoice = $this->invoice->oatfi_invoice;
            if ($this->oatfi_invoice) {
                $this->duration = $this->oatfi_invoice->duration_days;
                $this->oatfi_invoice_terms = $this->invoice->oatfi_invoice_terms_conditions_last;
                $this->oatfi_invoice_loan = $this->invoice->oatfi_invoice_loan;

                if ($this->oatfi_invoice_loan) {
                    $loanDetail = $this->getLoanOatfi($this->oatfi_invoice_loan->loanId);
                    if (isset($loanDetail->loanId)) {
                        $this->oatfi_invoice_loan->dueDate = convertMillisecondsToCarbon($loanDetail->dueDate);
                        $this->oatfi_invoice_loan->originalPrincipalBalance = centsToDollars($loanDetail->originalPrincipalBalance, false);
                        $this->oatfi_invoice_loan->drawDate = convertMillisecondsToCarbon($loanDetail->drawDate);
                        $this->oatfi_invoice_loan->repaidAmount = centsToDollars($loanDetail->repaidAmount, false);
                        $this->oatfi_invoice_loan->paymentMethodId = $loanDetail->paymentMethodId;
                        $this->oatfi_invoice_loan->status = $loanDetail->status;
                        $this->oatfi_invoice_loan->outstandingBalance_principalBalance = centsToDollars($loanDetail->outstandingBalance->principalBalance, false);
                        $this->oatfi_invoice_loan->outstandingBalance_feeBalance = centsToDollars($loanDetail->outstandingBalance->feeBalance, false);
                        $this->oatfi_invoice_loan->outstandingBalance_totalBalance = centsToDollars($loanDetail->outstandingBalance->totalBalance, false);
                        $this->oatfi_invoice_loan->transferId = @$loanDetail->transferId;
                        $this->oatfi_invoice_loan->loan_json = json_encode($loanDetail);
                        $this->oatfi_invoice_loan->save();

                        if ($this->oatfi_invoice_loan->merchant_transfer_fund_status == 0) {
                            try {
//                                this will be replaced with any other payment method than stripe.
//                                TransferFundsToMerchantJob::dispatch($this->invoice_id, $this->oatfi_invoice_loan->id);
//                                \Illuminate\Support\Facades\Log::info('TransferFundsToMerchantJob dispatched successfully.');
                            } catch (\Exception $exception) {

                            }
                        }

                    }
                }
            }

            $this->applyforFactoring();
            $this->calculateOatfiFee();
//            echo "<pre>";
//            print_r($result);
//            die;
//            $this->oatfi_invoice = $this->invoice->oatfi_invoice;
//
//            $result = $this->getInvoice();
//            echo "<pre>";
//            print_r($result);
//            die;

//            if (isset($this->oatfi_invoice->oatfi_id) && !empty($this->oatfi_invoice->oatfi_id)) {
//                $this->duration = $this->oatfi_invoice->duration_days;
//                $this->oatfi_invoice_loan = $this->invoice->oatfi_invoice_loan;
//                if (!$this->oatfi_invoice_loan) {
//                    $this->createFactoringLoan();
//                }
//            }
        }
        // $this->createFactoringLoanInternal();
//        if ($this->invoice->type == "FACTORINGFUNDINGLOAN") {
//
//        }
    }

    function applyForFinancing()
    {
        if ($this->invoice->id) {

            if ($this->duration > 0) {
                /* check for limit increase */
                $underwriting = \App\Models\UnderWritingStatus::where('company_id',$this->invoice->customer_company_id)->first();
                if($underwriting){
                    $credit_limit = $underwriting->creditLimit_cents/100;
                    if($credit_limit<$this->invoice->total_amount){
                        $this->dispatch('alert_pop', 'error', 'Your credit limit remaining is less than the total invoice amount.');
                    }
                }

                $oatfiMerchant = $this->invoice->oatfiMerchant();
                $oatfiCustomer = $this->invoice->oatfiCustomer();

                if ($oatfiCustomer && $oatfiMerchant) {
                    if ($this->invoice->oatfi_invoice) {

                        $uuid = $this->invoice->oatfi_invoice->oatfi_id;
                        $createOatfi = $this->updateOatfiInvoice($uuid, $this->invoice, $this->duration, $oatfiMerchant, $oatfiCustomer);
                        if (isset($createOatfi->invoiceExternalId)) {
                            $this->invoice->oatfi_invoice->duration_days = $this->duration;
                            $this->invoice->oatfi_invoice->save();
                            $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['open_applied_for_terms'];
                            $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['open_applied_for_terms'];
                            //                        $this->invoice->customer_total_amount = round($this->invoice->total_amount, 2);
                            $this->invoice->save();
                            $this->applyforFactoring(true);
                        } else {
                            $this->dispatch('alert_pop', 'error', 'There is some issue.Please try again later.');
                        }
                    } else {

                        $uuid = \Illuminate\Support\Str::uuid();
                        $createOatfi = $this->createOatfiInvoice($uuid, $this->invoice, $this->duration, $oatfiMerchant, $oatfiCustomer);
                        if (isset($createOatfi->invoices)) {
                            if (isset($createOatfi->invoices[0]->externalId)) {
                                $oatfiUserInvoiceDetail = new \App\Models\OatfiUserInvoiceDetail();
                                $oatfiUserInvoiceDetail->customer_user_id = $this->invoice->customer_user_id;
                                $oatfiUserInvoiceDetail->merchant_user_id = $this->invoice->merchant_user_id;

                                $oatfiUserInvoiceDetail->customer_company_id = $this->invoice->customer_company_id;
                                $oatfiUserInvoiceDetail->merchant_company_id = $this->invoice->merchant_company_id;

                                $oatfiUserInvoiceDetail->invoice_id = $this->invoice->id;
                                $oatfiUserInvoiceDetail->duration_days = $this->duration;
                                $oatfiUserInvoiceDetail->repayment_date = \Illuminate\Support\Carbon::now()->addDays($this->duration)->format('Y-m-d');
                                $oatfiUserInvoiceDetail->oatfi_id = $createOatfi->invoices[0]->externalId;
                                $oatfiUserInvoiceDetail->json_response = json_encode($createOatfi);
                                $oatfiUserInvoiceDetail->save();

                                $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['open_applied_for_terms'];
                                $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['open_applied_for_terms'];
                                //                        $this->invoice->customer_total_amount = round($this->invoice->total_amount, 2);
                                $this->invoice->save();

                                $this->applyforFactoring();

                                //                            $this->dispatch('alert_pop', 'success', '');
                                return redirect(route('customer.invoices.detail', encrypt($this->invoice->id)));
                            } else {
                                $this->dispatch('alert_pop', 'error', 'There is some issue.Please try again later.');
                            }

                        } else {
                            if (isset($createOatfi->message)) {
                                $this->dispatch('alert_pop', 'error', $createOatfi->message);
                            } else {
                                $this->dispatch('alert_pop', 'error', 'There is some issue.Please try again later.');
                            }
                        }

                    }
                } else {
                    $this->dispatch('alert_pop', 'error', 'Please complete your onboarding process first.');
                }
            } else {
                $this->dispatch('alert_pop', 'error', 'Please select duration.');
            }
        } else {
            $this->dispatch('alert_pop', 'error', 'Please enter correct invoice number.');
        }
    }

    function applyforFactoring($updated_terms_conditions = false)
    {
        try {
            if ($this->oatfi_invoice) {
                $customer = $this->invoice->oatfiCustomer();
                if (!$this->invoice->oatfi_invoice_terms_conditions_last || $updated_terms_conditions) {
                    $factorings = $this->applyforFactoringOatfi($customer);


                    \Illuminate\Support\Facades\Log::info('oatfi_invoice' . json_encode(@$factorings->invoices));

                    if (isset($factorings->invoices)) {
                        foreach ($factorings->invoices as $row) {
                            if ($row->externalId == $this->oatfi_invoice->oatfi_id) {
                                if (!$this->invoice->oatfi_invoice_terms_conditions_last || $updated_terms_conditions) {
                                    $new = new \App\Models\OatfiInvoiceTermsAndCondition();
                                    $new->invoice_id = $this->invoice->id;
                                    $new->oatfi_user_invoice_detail_id = $this->oatfi_invoice->id;
                                    $new->externalId = $row->externalId;
                                    $new->dueDate = convertMillisecondsToCarbon($row->dueDate);
                                    $new->invoiceAmount = centsToDollars($row->invoiceAmount, false);
                                    $new->principalAmount = centsToDollars($row->principalAmount, false);
                                    $new->feeAmount = centsToDollars($row->feeAmount, false);
                                    $new->totalAmount = centsToDollars($row->totalAmount, false);
                                    $new->termsLink = $row->termsLink;
                                    $new->loanDueDate = convertMillisecondsToCarbon($row->loanDueDate);
                                    $new->json_response = json_encode($row);
                                    $new->merchant_status = \App\Models\OatfiInvoiceLoanDetail::MERCHANT_STATUS['open_not_viewed'];
                                    $new->customer_status = \App\Models\OatfiInvoiceLoanDetail::CUSTOMERSTATUS['open_not_viewed'];
                                    $new->save();
                                    $this->oatfi_invoice_terms = $new;


                                    try {
                                        $attributesArray = ['userId' => $this->user->id, 'company_id' => $this->company->id,'invoice_id'=>$this->invoice->id,'terms'=>$new->toArray(),
                                        'harvv_linked_id' => $this->invoice->harvv_linked_id ?? '',
                                        'payment_link' => $this->invoice->payment_link ?? '',
                                        'seller_company_name' => $this->invoice->merchant_company()->first()->company_name ?? '',
                                        'buyer_company_name' => $this->invoice->customer_company()->first()->company_name ?? '',
                                        'term_chosen_by_customer' => $this->invoice->offered_package_json_data ?? '',
                                        'cc_emails' => $this->invoice->cc_emails ?? '',
                                        'bcc_emails' => $this->invoice->bcc_emails ?? '',
                                        'fee_covered_by_seller' => $this->invoice->merchant_to_pay_finance_fee_duration ?? '',
                                        'total_amount'=> $this->invoice->total_amount ?? '',
                                        'fee_amount'=> centsToDollars($row->feeAmount, false) ?? '',
                                        'due_date'=> $this->invoice->due_date ?? '',
                                    ];

                                        $customerIoResponse = $this->trackEvent($this->user->id, 'net_terms_applied', $attributesArray);
                                    }catch(\Exception $e){
                                        Log::error('Error during tracking info in customer.io - '.$e->getMessage());
                                    }
                                }
//                            else {
//                                $new = $this->invoice->oatfi_invoice_terms_conditions_last;
//                            }

//                    return redirect(route('customer.invoice.detail', [encrypt($this->invoice->id)]));
                            }
                        }
                    }else{
                        $this->dispatch('alert_pop', 'error',@$factorings->message);
                    }
                }
            }

        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }

    public function acceptTermsAndConditionFn()
    {
        $invoiceTermsDetail = $this->invoice->oatfi_invoice_terms_conditions_last;
        if ($invoiceTermsDetail) {
            $oatfiCustomer = $this->invoice->oatfiCustomer();
            $result = $this->loanFundingOatfi($oatfiCustomer, $this->oatfi_invoice, $invoiceTermsDetail->principalAmount);
            if (isset($result->loanId)) {


                $loan = new \App\Models\OatfiInvoiceLoanDetail();
                $loan->invoice_id = $this->invoice->id;
                $loan->businessExternalId = $result->businessExternalId;
                $loan->loanId = $result->loanId;
                $loan->amount = centsToDollars($result->amount, false);
                $loan->availableCredit = centsToDollars($result->availableCredit, false);
                $loan->type = $result->type;
                $loan->merchant_status = \App\Models\OatfiInvoiceLoanDetail::MERCHANT_STATUS['payout_processing'];
                $loan->customer_status = \App\Models\OatfiInvoiceLoanDetail::CUSTOMERSTATUS['financed_net_term'];

                $loan->save();
                $this->oatfi_invoice_terms->status = "accepted";
                $this->oatfi_invoice_terms->save();
                $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['open_approved_for_terms'];
                $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['paid_net_term'];
                $this->invoice->save();

                /*
                 * For Fee
                 * */
                if ($this->customer_oatfi_fee > 0) {
                    $newInvoiceoatfifee = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newInvoiceoatfifee->invoice_id = $this->invoice->id;
                    $newInvoiceoatfifee->title = "loan fee";
                    $newInvoiceoatfifee->amount = $this->customer_oatfi_fee;
                    $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['customer_loan_fee'];
                    $newInvoiceoatfifee->save();
                    $harvv_fee_amount = $this->customer_oatfi_fee;
                }
                if ($this->merchant_oatfi_fee > 0) {
                    $newInvoiceoatfifee = new \App\Models\InvoiceOatfiFeeConfiguration();

                    $newInvoiceoatfifee->invoice_id = $this->invoice->id;
                    $newInvoiceoatfifee->title = "loan fee";
                    $newInvoiceoatfifee->amount = $this->merchant_oatfi_fee;
                    $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['merchant_loan_fee'];
                    $newInvoiceoatfifee->save();
                }

                

                try {
                    $attributesArray = ['userId' => $this->user->id, 'company_id' => $this->company->id,'invoice_id'=>$this->invoice->id,'loan_details'=>$loan->toArray(),
                    'harvv_linked_id' => $this->invoice->harvv_linked_id ?? '',
                    'payment_link' => $this->invoice->payment_link ?? '',
                    'seller_company_name' => $this->invoice->merchant_company()->first()->company_name ?? '',
                    'buyer_company_name' => $this->invoice->customer_company()->first()->company_name ?? '',
                    'term_chosen_by_customer' => $this->invoice->offered_package_json_data ?? '',
                    'cc_emails' => $this->invoice->cc_emails ?? '',
                    'bcc_emails' => $this->invoice->bcc_emails ?? '',
                    'fee_covered_by_seller' => $this->invoice->merchant_to_pay_finance_fee_duration ?? '',
                    'total_amount'=> $this->invoice->total_amount ?? '',
                    'fee_amount'=> $harvv_fee_amount ?? '',
                    'due_date'=> $this->invoice->due_date ?? '',
                ];

                    $customerIoResponse = $this->trackEvent($this->user->id, 'loan_offer_accepted', $attributesArray);
                } catch (\Exception $e) {
                    Log::error('Error during tracking info in customer.io - ' . $e->getMessage());
                }
                $this->reloadData();
                $this->dispatch('alert_pop', 'success', 'Loan applied successfully');
            } else {
                $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
            }
        }

    }

    function getInvoice()
    {
        $createOatfi = $this->getInvoiceByIdOatfi($this->oatfi_invoice->oatfi_id);
        return $createOatfi;
    }

    //    TODO  CHANGES TO COMPANY ID NEED IF WE USE STRIPE AS PAYMENT
    //    public function payNowClick()
    //    {
    //        try {
    //            $stripe = new \Stripe\StripeClient(config('custom.stripe_key'));
    //
    //            $this->merchant_user_id = $this->invoice->merchant_company_id;
    //
    //            $accountId = null;
    //            $accountDetail = UserStripeAccountDetail::where('user_id', $this->merchant_user_id)->first();
    //
    //            if (!$accountDetail) {
    //                $this->dispatch('alert_pop', 'error', 'Your merchant onboarding is not completed yet.Please contact with merchant.');
    //
    //            } else {
    //
    //                if ($this->user->stripe_customer_id == null) {
    //
    //                    $full_name = $this->user->first_name . ' ' . $this->user->last_name;
    //
    //                    $stripe_customer = $stripe->customers->create([
    //                        'name' => $full_name,
    //                        'email' => $this->user->email,
    //                    ]);
    //
    //                    if ($stripe_customer) {
    //                        $this->user->stripe_customer_id = $stripe_customer['id'];
    //                        $this->user->save();
    //                    }
    //                }
    //                $accountId = $accountDetail['stripe_account_id'];
    //
    //                $lineItems = [];
    //
    //                foreach ($this->invoice->items as $item) {
    //                    $lineItems[] = [
    //                        'price_data' => [
    //                            'currency' => 'usd',
    //                            'unit_amount' => $item['price'] * 100,
    //                            'product_data' => [
    //                                'name' => $item['name'],
    //                                'description' => $item['description'],
    //                            ],
    //                        ],
    //                        'quantity' => $item['qty'],
    //                    ];
    //                }
    //
    //                $checkoutObj = $stripe->checkout->sessions->create([
    //                    'line_items' => $lineItems,
    //                    'payment_intent_data' => [
    //                        'transfer_data' => [
    //                            'destination' => $accountId,
    //                        ],
    //                    ],
    //                    'metadata' => [
    //                        'client_reference_id' => 'INV-' . $this->invoice->id,
    //                    ],
    //                    'customer' => $this->user->stripe_customer_id,
    //                    'mode' => 'payment',
    //                    'success_url' => url('customer/invoices'),
    //                ]);
    //
    //                return redirect($checkoutObj['url']);
    //            }
    //        } catch (\Exception $exception) {
    //            $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
    //        }
    //    }

    public function calculateOatfiFee()
    {
        if ($this->invoice->merchant_to_pay_finance_fee_duration > 0) {
            if ($this->oatfi_invoice_terms) {
                $customer_selected_days = $this->oatfi_invoice->duration_days;

                if ($customer_selected_days == $this->invoice->merchant_to_pay_finance_fee_duration) {
                    $this->merchant_oatfi_fee = $this->oatfi_invoice_terms->feeAmount;
                    $this->customer_oatfi_fee = 0;
                } else {
                    $perdayFee = round($this->oatfi_invoice_terms->feeAmount / $customer_selected_days, 4);

                    $this->merchant_oatfi_fee = round($this->invoice->merchant_to_pay_finance_fee_duration * $perdayFee, 4);

                    $this->customer_oatfi_fee = round(($customer_selected_days - $this->invoice->merchant_to_pay_finance_fee_duration) * $perdayFee, 4);

                }

            }
        }else{
            $this->customer_oatfi_fee = @$this->oatfi_invoice_terms->feeAmount;
        }
    }

    public function rejectInvoice()
    {
        if ($this->invoice) {
            $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['rejected'];
            $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['rejected'];
            $this->invoice->save();
            $this->dispatch('alert_pop', 'success', 'Invoice rejected successfully');
        }
    }

    public function rejectTermsAndConditionFn()
    {
        if ($this->oatfi_invoice_terms) {
            $this->oatfi_invoice_terms->merchant_status = \App\Models\OatfiInvoiceLoanDetail::MERCHANT_STATUS['na'];
            $this->oatfi_invoice_terms->customer_status = \App\Models\OatfiInvoiceLoanDetail::CUSTOMERSTATUS['na'];
            $this->oatfi_invoice_terms->status = "rejected";
            $this->oatfi_invoice_terms->save();
            $this->dispatch('alert_pop', 'success', 'Loan terms and conditions rejected');
        }
    }

    public function calculateFee()
    {

    }

    public function save()
    {
        try {

            $this->dispatch('alert_pop', 'success', 'Information added successfully');
            $this->addFn();
            $this->invoices = Invoice::where('merchant_user_id', loggedInUser()->id)->whereNull('deleted_at')->get();

        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
        }
    }

    public function viewOriginalInvoice($invoiceViewFlag){
        $this->invoiceViewFlag = !$invoiceViewFlag;
    }

}; ?>
<div>
    <div class="invoice-container-wrap">
        <div class="invoice-container">
            @include('layouts.includes.loader')
            <main>
                <div class="themeholy-invoice invoice_style11">
                    <div class="download-inner" id="download_section">
                        <header class="themeholy-header header-layout8">
                            <div class="row align-items-center justify-content-between">
                                <div class="col-auto">
                                    <div class="header-logo">
                                        <a href="javascript:void(0)"><img class="logo-qp"
                                                                          src="{{url('/assets/img/brand/qp.png')}}"
                                                                          alt="Invar"></a>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <button class="btn btn-primary" wire:click="viewOriginalInvoice('{{ $invoiceViewFlag }}')">
                                        @if($invoiceViewFlag===true)
                                            View Original Invoice
                                        @else
                                            View Updated Invoice
                                        @endif
                                    </button>
                                    <h1 class="big-title">Invoice</h1>
                                </div>
                            </div>
                        @if($invoiceViewFlag===true)
                            @include('livewire.customer.invoices.includes.new_invoice_details')
                        @else
                            @include('livewire.customer.invoices.includes.original_invoice_details')
                        @endif

                    </div>

                </div>
            </main>
        </div>
    </div>
</div>


@push('css')
    <link href="{{ asset('css/app.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/style.css') }}" rel="stylesheet">
    <style>
        p {
            margin: 0;
            padding: 0;
            margin-bottom: 5px !important;
        }

        .logo-qp {
            flex-shrink: 0;
            width: 125px;
            height: 36px;
            position: relative;
            object-fit: cover;
        }
    </style>
@endpush
