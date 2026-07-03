<?php

use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\UserStripeAccountDetail;
use App\Models\OdooUserConfiguration;
use Stripe\Stripe;
use App\Jobs\MerchantFundTransfer;
use App\Services\OdooService;
use App\Traits\QuickbookConnect;


new #[Layout('layouts.app')] class extends Component {
    use \App\Traits\OatfiConnect;
    use \App\Traits\CustomerIo;
    use \App\Traits\RainForest,QuickbookConnect;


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
    public $fee_amount_customer = 0;
    public $customer_oatfi_fee = 0;
    public $merchant_oatfi_fee = 0;


    public $harvv_additional_fee = 0;
    public $harvv_additional_fee_customer = 0;
    public $harvv_additional_fee_merchant = 0;

    public $invoiceViewFlag = true;

    public $company;

    public $merchant_company;

    public $repay_amount;
    public $repay_trans_id;
    public $is_paid = false;

    public $invoice_template_json;

    public $selected_payment_method = null;
    public $session_id = null;
    public $payin_conf_id = null;
    public $paywithrainforst = false;
    public $apply_for_financing = false;
    public $payment_details=null;
    public $rainforest_fee=0;
    public $rainforest_fee_pay_by="merchant";


    public function mount($id = null)
    {
        $this->user = loggedInUser();
        $this->company = $this->user->company();

//        $result = $this->rain_forst_simulate_payin('sbx_mid_2kcXuOYaldtJB7ryTsMDHiS5Sy7','sbx_session_42f3fc62781b2afe13c7d06940ee1c6d83c47156f92a2bd418c581723b6d06bb');
//
//        echo "<pre>";
//        print_r($result);
//        die;


        try {
            if ($id) {
                $this->invoice_id = $invoice_id = decrypt($id);
                $this->invoice = Invoice::findorfail($invoice_id);
                if($this->invoice){
                    $merchant_company = $this->invoice->merchant_company()->first();
                }
                $this->duration_json = json_decode($this->invoice->offered_package_json_data);
                if ($this->invoice->invoice_template_json != null) {
                    $this->invoice_template_json = json_decode($this->invoice->invoice_template_json);
                }
                $this->payment_details = getInvoicePaymentDetail($invoice_id);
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

                        if ($this->oatfi_invoice_loan->status == 'PAID_OFF' || $this->oatfi_invoice_loan->status == 'SUCCEEDED') {
                            $this->is_paid = true;
                        }

                        if ($this->oatfi_invoice_loan->merchant_transfer_fund_status == 0) {
                            try {
                                //                                this will be replaced with any other payment method than stripe.
                                //                                MerchantFundTransfer::dispatch($this->invoice_id, $this->oatfi_invoice_loan->id);
                                //                                \Illuminate\Support\Facades\Log::info('MerchantFundTransfer dispatched successfully.');
                            } catch (\Exception $exception) {
                            }
                        }
                    }
                }
            }

            if ($this->invoice->customerRepayment) {
                $status_array = array(
                    'processing', 'verified', 'paid', 'SUCCEEDED', 'COMPLETED','PROCESSING'
                );
                $lowercaseArray = array_map('strtolower', $status_array);

                if (in_array(strtolower($this->invoice->customerRepayment->status), $lowercaseArray)) {
                    $this->is_paid = true;
                }
                if ($this->invoice->customerRepayment->payment_method == "rainforest") {
                    $session = $this->rain_forest_payin_receipt_session($this->invoice->customerRepayment->rainforest_payin_id);
                    if (isset($session->data) && isset($session->data->session_key)) {
                        $this->session_id = $session->data->session_key;
                    }
                }
            }else{
               if($this->invoice->customer_status==Invoice::CUSTOMER_STATUS['paid']){
                     $this->is_paid = true;
               }
            }
            $this->applyforFactoring();
            $this->calculateOatfiFee();
            $this->calculateHarvvAdditionalMerchantFee();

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

    public function setPaymentMethod($method,$is_amax=false,$is_card_change=false)
    {
        $this->selected_payment_method = $method;

        $oatfiMerchant = $this->invoice->merchant_company;

        $rainforestMerchant = $oatfiMerchant->getrainforestconnect;

        $existing = false;
        if ($rainforestMerchant) {
            if (strtolower($rainforestMerchant->rain_forest_merchant_status) == "active" && strtolower($rainforestMerchant->rain_forest_merchant_application_status) == "completed") {

                $amount = $this->payment_details['total_balance'];



                if ($this->invoice->direct_payment_fee_by != "merchant") {
                    $billing_profile = $this->rain_for∂est_get_billing_profile($rainforestMerchant->rain_forest_billing_profile_id);

                    if (isset($billing_profile->data) && isset($billing_profile->data->billing_profile_id)) {
                        if ($this->selected_payment_method == "card") {
                            // For card payments
                            $RateValue = $billing_profile->data->card_rate / 100000; // Convert basis points to fraction

                            $amaxcharges = 0;
                            if ($is_amax && isset($billing_profile->data->card_amex_rate_surcharge) && $billing_profile->data->card_amex_rate_surcharge > 0){
                                $amaxcharges = $billing_profile->data->card_amex_rate_surcharge / 100000;
                            }

                            $RateValue  = $RateValue + $amaxcharges;
                            $FlatValue = $billing_profile->data->card_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;
                            $fee = round($fee,2);
                            $amount = ($amount + $FlatValue) / (1 - $RateValue);
                        } else {
                            // For ACH payments
                            $RateValue = $billing_profile->data->ach_rate / 100000; // Convert basis points to fraction
                            $FlatValue = $billing_profile->data->ach_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;

                            // Apply ACH fee cap if exceeded
                            if ($billing_profile->data->ach_rate_cap > 0) {
                                $achCap =  $billing_profile->data->ach_rate_cap/100;
                                if($fee > $achCap) {
                                    $fee = $achCap;
                                    $amount = $amount + $fee;
                                }else {
                                    $amount = $amount + $fee;
                                }
                            } else {
                                $amount = ($amount + $FlatValue) / (1 - $RateValue);
                            }
                        }
                        $this->rainforest_fee = round($fee,2);

                        $this->rainforest_fee_pay_by="customer";
                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                        return;
                    }

                } else{
                    $this->rainforest_fee_pay_by="merchant";
                    $billing_profile = $this->rain_for∂est_get_billing_profile($rainforestMerchant->rain_forest_billing_profile_id);


                    if (isset($billing_profile->data) && isset($billing_profile->data->billing_profile_id)) {
                        if ($this->selected_payment_method == "card") {
                            // For card payments
                            $RateValue = $billing_profile->data->card_rate / 100000; // Convert basis points to fraction
                            $FlatValue = $billing_profile->data->card_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;
                        } else {
                            // For ACH payments
                            $RateValue = $billing_profile->data->ach_rate / 100000; // Convert basis points to fraction
                            $FlatValue = $billing_profile->data->ach_fee / 100; // Convert cents to dollars
                            $fee = ($amount * $RateValue) + $FlatValue;

                            // Apply ACH fee cap if exceeded
                            if ($billing_profile->data->ach_rate_cap > 0 && $fee > ($billing_profile->data->ach_rate_cap/100)) {
                                $fee = $billing_profile->data->ach_rate_cap/100;
                            }
                        }
                        $this->rainforest_fee = round($fee,2);
                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                        return;
                    }
                }


                $rainforest_idempotency_key = generateUniqueKey();

                $amount = round($amount, 2);
                $this->rainforest_fee = round($amount - $this->payment_details['total_balance'],2);

                $payinConfig = $this->rain_forest_create_payin_config($rainforestMerchant->rain_forest_merchant_id, $amount, $rainforest_idempotency_key);


                if (isset($payinConfig->data)) {
                    if (isset($payinConfig->data->payin_config_id)) {
                        $newrepay = new \App\Models\LoanRepaymentCustomerTransaction();
                        $newrepay->invoice_id = $this->invoice->id;
                        // $newrepay->oatfi_loan_id = $this->oatfi_invoice_loan->loanId;
                        $newrepay->amount = $amount;
                        $newrepay->customer_company_id = $this->invoice->customer_company_id;
                        $newrepay->customer_user_id = $this->invoice->customer_user_id;
                        $newrepay->rainforest_config_id = $payinConfig->data->payin_config_id;
                        $newrepay->rainforest_idempotency_key = $rainforest_idempotency_key;
                        $newrepay->payment_method = 'rainforest';
                        $newrepay->status = 'created';
                        $newrepay->save();
                        $checkExisting = $newrepay;
                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                        return;
                    }
                } else {
                    $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                    return;
                }


                if (isset($checkExisting) && $checkExisting) {
                    $session = $this->rain_forest_payin_session($rainforestMerchant->rain_forest_merchant_id);
                    if (isset($session->data) && isset($session->data->session_key)) {
                        $checkExisting->rainforest_session_id = $session->data->session_key;
                        $checkExisting->save();
                        $this->session_id = $session->data->session_key;
                        $this->payin_conf_id = $checkExisting->rainforest_config_id;
                        if (!$is_card_change){
                            $this->dispatch('payinshow');
                        }else{
                            $this->dispatch('update_payin_config',$this->payin_conf_id);
                        }


                    } else {
                        $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                        return;
                    }
                } else {
                    $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
                    return;
                }

            } else {
                $this->dispatch('alert_pop', 'error', 'Your merchant onboarding is not completed yet.Please contact with merchant');
                return;
            }
        } else {
            $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
        }
    }

    public function calculateCardPayment($type="OTHER")
    {

        if ($type=='AMEX'){
            $this->setPaymentMethod("card",true,true);
        }else{
            $this->setPaymentMethod("card",false,true);
        }

    }
    
    public function IOEvent()
    {
        try {
            $payload = [
                    'seller_user_id' => $this->invoice->merchant_user_id ?? null,
                    'seller_company_id' => $this->invoice->merchant_company_id ?? null,
                    'seller_company_name' =>  $this->invoice->merchant_company()->first()->company_name ?? '',
                    'buyer_user_id' => $this->invoice->customer_user_id ?? null,
                    'buyer_company_id' => $this->invoice->customer_company_id ?? null,
                    'buyer_company_name' => $this->invoice->customer_company()->first()->company_name ?? '',
                    'invoice_id' => $this->invoice->id,
                    'harvv_invoice_id' => $this->invoice->harvv_linked_id ?? null,
                    'invoice_link' => $this->invoice->payment_link ?? null,
                    'invoice_amount' => $this->invoice->total_amount,
                    'paid_amount' => $this->payment_details['total_paid'] ?? null,
                    'processing_fees' =>  $this->payment_details['total_fee'] ?? null,
                    'fees_covered_by' => $this->invoice->direct_payment_fee_by ?? null,
                    'payment_type' => $this->selected_payment_method ?? null,
                    'timestamp' =>  now()->toISOString(),
                ];

                $this->trackEvent($this->invoice->merchant_user_id, 'invoice_payment_initiated', $payload);
            } catch (\Exception $exception) {
                Log::error('Error while tracking invoice_payment_initiated in Customer.io - ' . $exception->getMessage());
            }

    }


    public
    function setrainforstoption()
    {
        $this->paywithrainforst = true;
        $this->apply_for_financing = false;
    }

    public function setApplyForFinancing()
    {
        $this->paywithrainforst = false;
        $this->apply_for_financing = true;
    }

    function applyForFinancing()
    {
        if ($this->invoice->id) {
            if ($this->duration > 0) {
                /* check for limit increase */

                $oatfiMerchant = $this->invoice->oatfiMerchant();
                $oatfiCustomer = $this->invoice->oatfiCustomer();

                if ($oatfiCustomer && $oatfiMerchant) {

//                    $checkOnboarding = companyOnboarding($this->company->id,false);
//                    if (!$checkOnboarding) {
//                        $this->dispatch('alert_pop', 'error', 'Please complete your onboarding process first.');
//                        return false;
//                    }


                    if ($this->invoice->created_by=="merchant" || ($this->company->by_pass_underwriting==0 || @$this->invoice->merchant_company->by_pass_underwriting==0)) {
                        $limitcheckOatfi = $this->checkUnderwritingStatus($oatfiCustomer->oatfi_business_id, true);


                        if (isset($limitcheckOatfi->status) && $limitcheckOatfi->status != 'APPROVED') {
                            $this->dispatch('alert_pop', 'error', 'You cannot apply for net terms on this invoice as your underwriting is not approved which makes your credit limit less than invoice amount. In case of any confusions please reach out at b2b@harvv.com');
                            return false;
                        }elseif(!isset($limitcheckOatfi->status)){
                            $this->dispatch('alert_pop', 'error', 'You cannot apply for net terms on this invoice as your underwriting is not approved which makes your credit limit less than invoice amount. In case of any confusions please reach out at b2b@harvv.com');
                            return false;
                        }

                        $limitcheckOatfiMerchant = $this->checkUnderwritingStatus($oatfiMerchant->oatfi_business_id, true);
                        if (isset($limitcheckOatfiMerchant->status) && $limitcheckOatfiMerchant->status != 'APPROVED') {
                            $this->dispatch('alert_pop', 'error', 'Please request your seller to complete their UW before you can be allowed to apply for net terms on this invoice');
                            return false;
                        }elseif(!isset($limitcheckOatfiMerchant->status)){
                            $this->dispatch('alert_pop', 'error', 'Please request your seller to complete their UW before you can be allowed to apply for net terms on this invoice');
                            return false;
                        }
                    }else{

                        $limitcheckOatfi = $this->checkUnderwritingStatus($oatfiCustomer->oatfi_business_id, true);


                        if (isset($limitcheckOatfi->status) && $limitcheckOatfi->status != 'APPROVED') {
                            $this->dispatch('alert_pop', 'error', 'You cannot apply for net terms on this invoice as your underwriting is not approved which makes your credit limit less than invoice amount. In case of any confusions please reach out at b2b@harvv.com');
                            return false;
                        }elseif(!isset($limitcheckOatfi->status)){
                            $this->dispatch('alert_pop', 'error', 'You cannot apply for net terms on this invoice as your underwriting is not approved which makes your credit limit less than invoice amount. In case of any confusions please reach out at b2b@harvv.com');
                            return false;
                        }
                    }


                    if (isset($limitcheckOatfi->creditLimit) && $limitcheckOatfi->creditLimit >= $this->invoice->total_amount * 100) {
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
                        }
                        else {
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
                                    $oatfiUserInvoiceDetail->repayment_date = \Illuminate\Support\Carbon::now()
                                        ->addDays($this->duration)
                                        ->format('Y-m-d');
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
                        $this->dispatch('alert_pop', 'error', 'You cannot apply for net terms on this invoice as your remaining credit limit is less than invoice amount. Please connect your bank account/s and invoicing/accounting tools to get your limits increased (if not already one). In case of any confusions please reach out at b2b@harvv.com');
                    }
                } else {
                    if (!$oatfiCustomer) {
                        $this->dispatch('alert_pop', 'error', 'Please complete your onboarding process first.');
                    } else {
                        $this->dispatch('alert_pop', 'error', 'Your merchant need to complete onboarding process first.');
                    }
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
                if(!$this->invoice->oatfi_invoice_terms_conditions_last || $updated_terms_conditions) {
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
                                        $attributesArray = ['userId' => $this->user->id, 'company_id' => $this->company->id, 'invoice_id' => $this->invoice->id, 'terms' => $new->toArray(),
                                        'harvv_linked_id' => $this->invoice->harvv_linked_id ?? '',
                                        'payment_link' => $this->invoice->payment_link ?? '',
                                        'seller_company_name' => $this->invoice->merchant_company()->first()->company_name ?? '',
                                        'buyer_company_name' => $this->invoice->customer_company()->first()->company_name ?? '',
                                        'term_chosen_by_customer' => $this->invoice->offered_package_json_data ?? '',
                                        'cc_emails' => $this->invoice->cc_emails ?? '',
                                        'bcc_emails' => $this->invoice->bcc_emails ?? '',
                                        'fee_covered_by_seller' => $this->invoice->merchant_to_pay_finance_fee_duration ?? '',
                                        'total_amount'=> $this->invoice->total_amount ?? '',
                                        'fee_amount'=> $new->feeAmount ?? '',
                                        'due_date'=> $this->invoice->due_date ?? '',
                                    ];

                                        $customerIoResponse = $this->trackEvent($this->user->id, 'net_terms_applied', $attributesArray);
                                    } catch (\Exception $e) {
                                        Log::error('Error during tracking info in customer invoice detail customer.io - ' . $e->getMessage());
                                    }
                                }
                                //                            else {
                                //                                $new = $this->invoice->oatfi_invoice_terms_conditions_last;
                                //                            }

                                //                    return redirect(route('customer.invoice.detail', [encrypt($this->invoice->id)]));
                            }
                        }
                    } else {
                        $this->dispatch('alert_pop', 'error', @$factorings->message);
                    }
                }
            }
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', $exception->getMessage());
        }
    }

    public
    function createPDFOatfi()
    {
    }

    public function calculateFee()
    {

    }

    public function acceptTermsAndConditionFn()
    {
        $invoiceTermsDetail = $this->invoice->oatfi_invoice_terms_conditions_last;
        if ($invoiceTermsDetail) {
            $data['invoice_id'] = $this->invoice->id;

            $uuid = \Illuminate\Support\Str::uuid();
            $filePath = "invoices/" . $uuid . ".pdf";

            $invoice_uploaded = true;
            try {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('livewire.customer.invoices.oatfi_invice_pdf', $data);
                $pdf->setPaper('A4')->setOption('font', '');

                \Illuminate\Support\Facades\Storage::disk('azure')->put($filePath, $pdf->output());

                $urlPDF = \Illuminate\Support\Facades\Storage::disk('azure')->url($filePath);
                if (file_get_contents($urlPDF)) {
                    $invoiceTermsDetail->oatfi_fee_pdf_invoice = $urlPDF;
                    $invoiceTermsDetail->save();
                } else {
                    $invoice_uploaded = false;
                }

            } catch (\Exception $e) {
                $invoice_uploaded = false;
                $this->dispatch('alert_pop', 'error', $e->getMessage());
                return;
            }

            if (!$invoice_uploaded) {
                $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
                return;
            }

            $oatfiCustomer = $this->invoice->oatfiCustomer();
            Log::info('PDF URL - '.$urlPDF);
            $result = $this->loanFundingOatfiPDF($oatfiCustomer, $this->oatfi_invoice, $invoiceTermsDetail->principalAmount, $urlPDF);


            //$result = $this->loanFundingOatfi($oatfiCustomer, $this->oatfi_invoice, $invoiceTermsDetail->principalAmount);

            if (isset($result->loanId)) {
                $loan = new \App\Models\OatfiInvoiceLoanDetail();
                $loan->invoice_id = $this->invoice->id;
                $loan->businessExternalId = $result->businessExternalId;
                $loan->loanId = $result->loanId;
                $loan->amount = centsToDollars($result->amount, false);
                $loan->availableCredit = centsToDollars($result->availableCredit, false);
                $loan->type = (isset($result->type))?$result->type:'FACTORING';
                $loan->merchant_status = \App\Models\OatfiInvoiceLoanDetail::MERCHANT_STATUS['payout_processing'];
                $loan->customer_status = \App\Models\OatfiInvoiceLoanDetail::CUSTOMERSTATUS['financed_net_term'];

                $loan->save();
                $this->oatfi_invoice_terms->status = 'accepted';
                $this->oatfi_invoice_terms->save();
                $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['open_approved_for_terms'];
                $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['paid_net_term'];
                $this->invoice->save();

                if ($this->invoice->odoo_invoice_id != null) {
                    /* update status to paid in odoo */
                    $configuration = OdooUserConfiguration::where('company_id', $this->invoice->merchant_company_id)->first();
                    if ($configuration) {
                        $odooService = new OdooService();
                        $updateInvoice = $odooService->createPaymentForInvoice($configuration['db_name'], $configuration['company_url'], $configuration['user_email'], $configuration['api_token'], (int)$this->invoice->odoo_invoice_id, $this->invoice->total_amount);
                        if ($updateInvoice) {
                            /* updating is_odoo_reconciled status to true */
                            $this->invoice->is_odoo_reconciled = true;
                            $this->invoice->save();
                            Log::info('Invoice status updated to paid in Odoo for invoice system id - ' . $this->invoice->id);
                        }
                    }
                }

                /*
                 * For Fee
                 * */
                if ($this->customer_oatfi_fee > 0) {
                    $newInvoiceoatfifee = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newInvoiceoatfifee->invoice_id = $this->invoice->id;
                    $newInvoiceoatfifee->title = 'loan fee';
                    $newInvoiceoatfifee->amount = $this->customer_oatfi_fee;
                    $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['customer_loan_fee'];
                    $newInvoiceoatfifee->save();
                    $this->fee_amount_customer = $this->fee_amount_customer + $this->customer_oatfi_fee;
                }
                if ($this->merchant_oatfi_fee > 0) {
                    $newInvoiceoatfifee = new \App\Models\InvoiceOatfiFeeConfiguration();

                    $newInvoiceoatfifee->invoice_id = $this->invoice->id;
                    $newInvoiceoatfifee->title = 'loan fee';
                    $newInvoiceoatfifee->amount = $this->merchant_oatfi_fee;
                    $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['merchant_loan_fee'];
                    $newInvoiceoatfifee->save();
                }

                if($this->harvv_additional_fee_customer > 0){
                    $newInvoiceHarvvAdditionalFee = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newInvoiceHarvvAdditionalFee->invoice_id = $this->invoice->id;
                    $newInvoiceHarvvAdditionalFee->title = 'harvv additional fee customer';
                    $newInvoiceHarvvAdditionalFee->amount = $this->harvv_additional_fee_customer;
                    $newInvoiceHarvvAdditionalFee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_additional_fee_customer'];
                    $newInvoiceHarvvAdditionalFee->save();
                    $this->fee_amount_customer=  $this->fee_amount_customer + $this->harvv_additional_fee_customer;
                }

                if($this->harvv_additional_fee_merchant){
                    $newInvoiceHarvvAdditionalFee = new \App\Models\InvoiceOatfiFeeConfiguration();
                    $newInvoiceHarvvAdditionalFee->invoice_id = $this->invoice->id;
                    $newInvoiceHarvvAdditionalFee->title = 'harvv additional fee merchant';
                    $newInvoiceHarvvAdditionalFee->amount = $this->harvv_additional_fee_merchant;
                    $newInvoiceHarvvAdditionalFee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_additional_fee_merchant'];
                    $newInvoiceHarvvAdditionalFee->save();
                }


                try {
                    $attributesArray = ['userId' => $this->user->id, 'company_id' => $this->company->id, 'invoice_id' => $this->invoice->id, 'loan_details' => $loan->toArray(),
                    'harvv_linked_id' => $this->invoice->harvv_linked_id ?? '',
                    'payment_link' => $this->invoice->payment_link ?? '',
                    'seller_company_name' => $this->invoice->merchant_company()->first()->company_name ?? '',
                    'buyer_company_name' => $this->invoice->customer_company()->first()->company_name ?? '',
                    'term_chosen_by_customer' => $this->invoice->offered_package_json_data ?? '',
                    'cc_emails' => $this->invoice->cc_emails ?? '',
                    'bcc_emails' => $this->invoice->bcc_emails ?? '',
                    'fee_covered_by_seller' => $this->invoice->merchant_to_pay_finance_fee_duration ?? '',
                    'total_amount'=> $this->invoice->total_amount ?? '',
                    'fee_amount'=>  $this->fee_amount_customer ?? '',
                    'due_date'=> $this->invoice->due_date ?? '',
                ];

                    $customerIoResponse = $this->trackEvent($this->user->id, 'loan_offer_accepted', $attributesArray);
                } catch (\Exception $e) {
                    Log::error('Error during tracking info in customer invoice detail customer.io - ' . $e->getMessage());
                }
                $this->reloadData();
                $this->dispatch('alert_pop', 'success', 'Financing applied successfully');
            } else {
                $this->dispatch('alert_pop', 'error', 'There is some issue while processing your loan request'.json_encode($result));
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
        $today = now();
        $dueDate = $this->invoice->due_date;
        $isDueDateCrossed = $today->greaterThanOrEqualTo($dueDate);
        if (!$this->oatfi_invoice_loan) {
            if ($this->invoice->merchant_to_pay_finance_fee_duration > 0) {
                if ($this->oatfi_invoice_terms) {
                    $customer_selected_days = $this->oatfi_invoice->duration_days;

                    if ($customer_selected_days <= $this->invoice->merchant_to_pay_finance_fee_duration) {
                        $this->merchant_oatfi_fee = $this->oatfi_invoice_terms->feeAmount;
                        $this->customer_oatfi_fee = 0;
                    } else {
                        $perdayFee = round($this->oatfi_invoice_terms->feeAmount / $customer_selected_days, 4);

                        $this->merchant_oatfi_fee = round($this->invoice->merchant_to_pay_finance_fee_duration * $perdayFee, 4);

                        $this->customer_oatfi_fee = round(($customer_selected_days - $this->invoice->merchant_to_pay_finance_fee_duration) * $perdayFee, 4);
                    }
                }
            } else {
                $this->customer_oatfi_fee = @$this->oatfi_invoice_terms->feeAmount;
            }
        } else {
            $mfee = 0;
            $cfee = 0;
            foreach ($this->invoice->invoice_fee_config as $inv_conf) {
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['merchant_loan_fee']) {
                    $mfee = $mfee + $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['customer_loan_fee']) {
                    $cfee = $cfee + $inv_conf->amount;
                }
            }
            $this->merchant_oatfi_fee = $mfee;
            $this->customer_oatfi_fee = $cfee;
        }

        $this->repay_amount = $this->payment_details['total_balance'];
    }

    public function calculateHarvvAdditionalMerchantFee(){
        if (!$this->oatfi_invoice_loan) {
            if(isset($this->invoice->merchant_company->fee_value) && isset($this->invoice->merchant_company->harvv_fee_flag) && $this->invoice->merchant_company->fee_value>0){
                if($this->invoice->merchant_company->fee_type == '%'){
                    $this->harvv_additional_fee = ($this->oatfi_invoice_terms->principalAmount * $this->invoice->merchant_company->fee_value) / 100;
                }else{
                    $this->harvv_additional_fee = $this->invoice->merchant_company->fee_value;
                }
                    if($this->invoice->merchant_company->harvv_fee_flag == 'buyer'){
                        /* merchant fee already set to zero */
                        $this->harvv_additional_fee_customer = $this->harvv_additional_fee;
                    }else if($this->invoice->merchant_company->harvv_fee_flag == 'both'){
                        if($this->invoice->merchant_to_pay_finance_fee_duration > 0){
                            if ($this->oatfi_invoice_terms) {
                                $customer_selected_days = $this->invoice->oatfi_invoice->duration_days;
                                if ($customer_selected_days <= $this->invoice->merchant_to_pay_finance_fee_duration) {
                                    /* customer fee already set to zero */
                                    $this->harvv_additional_fee_merchant = $this->harvv_additional_fee;
                                } else {
                                    $perdayFee = round($this->harvv_additional_fee / $customer_selected_days, 4);

                                    $this->harvv_additional_fee_merchant = round($this->invoice->merchant_to_pay_finance_fee_duration * $perdayFee, 4);

                                    $this->harvv_additional_fee_customer = round(($customer_selected_days - $this->invoice->merchant_to_pay_finance_fee_duration) * $perdayFee, 4);
                                }
                            }
                        }else{
                            $this->harvv_additional_fee_customer = $this->harvv_additional_fee;
                            /* merchant fee already set to zero */
                        }
                    }else{
                        $this->harvv_additional_fee_merchant = $this->harvv_additional_fee;
                        /* customer fee already set to zero */
                    }
            }
        } else {
            $mfee = 0;
            $cfee = 0;
            foreach ($this->invoice->invoice_fee_config as $inv_conf) {
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_additional_fee_merchant']) {
                    $mfee = $mfee + $inv_conf->amount;
                }
                if ($inv_conf->type == \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_additional_fee_customer']) {
                    $cfee = $cfee + $inv_conf->amount;
                }
            }
            $this->harvv_additional_fee_merchant = $mfee;
            $this->harvv_additional_fee_customer = $cfee;
        }

        if ($this->oatfi_invoice_terms){
            $this->oatfi_invoice_terms->totalAmount+= $this->harvv_additional_fee_customer;
        }

    }

    public function rejectInvoice()
    {
        if ($this->invoice) {
            if ($this->invoice->oatfi_invoice) {
                $result = $this->rejectInvoiceOatfi($this->invoice->oatfi_invoice->oatfi_id);
            }

            $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['rejected'];
            $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['rejected'];
            $this->invoice->save();
            $this->dispatch('alert_pop', 'success', 'Invoice rejected successfully');
        }
    }
    public function acceptInvoiceFn()
    {
        if ($this->invoice) {
            $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['open_viewed'];
            $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['open_viewed'];
            $this->invoice->save();

            try {
                $attributesArray = ['userId' => $this->invoice->customer->id,'buyer_email' => $this->invoice->customer->email, 'seller_email' => $this->invoice->merchant->email, 'buyer_company_id' => $this->invoice->customer_company->id, 'seller_company_id' => $this->invoice->merchant_company->id, 'buyer_company_name' => $this->invoice->customer_company->company_name, 'seller_company_name' => $this->invoice->merchant_company->company_name,'invoice' => $this->invoice];
                $customerIoResponse = $this->trackEvent($this->invoice->customer->id, 'pending_invoice_accepted', $attributesArray);
               } catch (\Exception $exception) {
                        Log::error('Error while tracking pending_invoice_accepted in customer.io - ' . $exception->getMessage());
                }

            $this->dispatch('alert_pop', 'success', 'Invoice Accepted successfully');
        }
    }

    public function rejectTermsAndConditionFn()
    {
        if ($this->oatfi_invoice_terms) {
            $this->oatfi_invoice_terms->merchant_status = \App\Models\OatfiInvoiceLoanDetail::MERCHANT_STATUS['na'];
            $this->oatfi_invoice_terms->customer_status = \App\Models\OatfiInvoiceLoanDetail::CUSTOMERSTATUS['na'];
            $this->oatfi_invoice_terms->status = 'rejected';
            $this->oatfi_invoice_terms->save();
            $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['open_viewed'];
            $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['open_viewed'];
            $this->invoice->save();
            $this->dispatch('alert_pop', 'success', 'Financing terms and conditions rejected');
        }
    }


    public
    function directPaid($detail)
    {
        $json = json_encode($detail);
        $detail = json_decode($json);

        if (isset($detail->data)) {
            $checkExisting = \App\Models\LoanRepaymentCustomerTransaction::where('rainforest_idempotency_key', $detail->data->idempotency_key)->first();
            if ($checkExisting) {
                $checkExisting->rainforest_payin_id = $detail->data->payin_id;
                $checkExisting->status = $detail->data->status;
                $checkExisting->trans_json = json_encode($detail->data);
                $checkExisting->save();
                $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['paid'];
                $this->invoice->save();

                if ((strtolower($checkExisting->status)=="processing" || strtolower($checkExisting->status)=="succeeded")){
                    $this->invoice->merchant_status = Invoice::MERCHANT_STATUS['paid_direct_payment'];
                    $this->invoice->save();

                  
                }

                if ((strtolower($checkExisting->status)=="processing" || strtolower($checkExisting->status)=="succeeded") && $this->rainforest_fee > 0){
                    $newInvoiceoatfifee = new \App\Models\InvoiceOatfiFeeConfiguration();
                    if ($this->invoice->direct_payment_fee_by != "merchant") {
                        $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['rainforest_fee_customer'];
                    }else{
                        $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['rainforest_fee_merchant'];

                    }

                    $newInvoiceoatfifee->invoice_id = $this->invoice->id;
                    $newInvoiceoatfifee->title = 'rain forest fee';
                    $newInvoiceoatfifee->amount = $this->rainforest_fee;

                    $newInvoiceoatfifee->save();

                    if ($this->invoice->odoo_invoice_id > 0) {
                        $odooConnect = \App\Models\OdooUserConfiguration::where('company_id', $this->invoice->merchant_company_id)->first();
                        if ($odooConnect) {
                            $odooservice = new OdooService();
                            $odooservice->createPaymentForInvoice($odooConnect->db_name, $odooConnect->company_url, $odooConnect->user_email, $odooConnect->api_token, $this->invoice->odoo_invoice_id, $this->payment_details['odoo_invoicee_total']);
                        }
                    }
                    if ($this->invoice->quickbook_invoice_id > 0) {
                        try{
                            $this->createPaymentForInvoice($this->invoice->id);
                        } catch (\Exception $e) {
                            \Illuminate\Support\Facades\Log::info('error for qb payment for invoice. '.$this->invoice->id.'-'.$e->getMessage());
                        }

                    }

                }
                notify('Invoice has been paid successfully');
                return redirect(route('customer.invoices.detail', encrypt($this->invoice->id)));

            } else {
                $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
            }

        } else {
            $this->dispatch('alert_pop', 'error', 'There is some issue with payment account.Please try again later');
        }

    }


    public
    function repayNow()
    { 
        try {
            $this->repay_amount = round($this->payment_details['total_balance'], 2);
            if (empty($this->repay_trans_id)) {
                $this->dispatch('alert_pop', 'error', 'Please enter Transfer ID');
                return;
            } else {
                $newrepay = new \App\Models\LoanRepaymentCustomerTransaction();
                $newrepay->invoice_id = $this->invoice->id;
                $newrepay->oatfi_loan_id = $this->oatfi_invoice_loan->loanId;
                $newrepay->amount = $this->repay_amount;
                $newrepay->customer_company_id = $this->invoice->customer_company_id;
                $newrepay->customer_user_id = $this->invoice->customer_user_id;
                $newrepay->trans_id = $this->repay_trans_id;
                $newrepay->trans_json = json_encode(['trans_id' => $this->repay_trans_id, 'amount' => $this->repay_amount]);
                $newrepay->save();
                $this->invoice->customer_status = Invoice::CUSTOMER_STATUS['open_verifying_payment'];
                $this->invoice->save();

                $this->oatfi_invoice_loan->customer_repayment_status = 1;
                $this->oatfi_invoice_loan->save();

                  /* customerio process */
                  try {
                        $processing_fee = $this->repay_amount;
                        $processing_fee_dollars = $processing_fee / 100;
                        $percentage_repay_amount = ($this->repay_amount/$this->invoice->total_amount) * 100;

                        $buyer_user_emails = $this->invoice->customer_company->users->filter()->pluck('email');
                        $seller_user_emails = $this->invoice->merchant_company->users->filter()->pluck('email');

                        $attributesArray = [
                            'userId' => $this->invoice->customer->id ?? null,
                            'buyer_email' => $this->invoice->customer->email ?? null,
                            'seller_email' => $this->invoice->merchant->email ?? null, 
                            'buyer_company_id' => $this->invoice->customer_company->id ?? null, 
                            'seller_company_id' => $this->invoice->merchant_company->id ?? null, 
                            'buyer_company_name' => $this->invoice->customer_company->company_name ?? null, 
                            'seller_company_name' => $this->invoice->merchant_company->company_name ?? null, 'total_repayment_amount_in_percent_of_total_inv_amount' => $percentage_repay_amount ?? null, 'repayment_amount' =>  $this->repay_amount ?? null,
                            'payment_method' => $this->selected_payment_method ?? null,  
                            'processing_fees' => $processing_fee_dollars ?? null, 
                            'buyer_user_emails' => $buyer_user_emails ?? null, 
                            'seller_user_emails' => $seller_user_emails ?? null
                        ];

                        $customerIoResponse = $this->trackEvent($this->invoice->customer->id, 'invoice_repayment', $attributesArray);
                    } catch (\Exception $exception) {
                        Log::error('Error while tracking info in invoice_repayment customer.io - ' . $exception->getMessage());
                    }

                    
                $this->dispatch('alert_pop', 'success', 'Payment Information Saved Successfully');
            }
        } catch (\Exception $exception) {
            $this->dispatch('alert_pop', 'error', 'There was some error while updating the information');
        }
    }

    public
    function viewOriginalInvoice($invoiceViewFlag)
    {
        $this->invoiceViewFlag = !$invoiceViewFlag;
    }
}; ?>

<div>
    {!! generateBreadcrumb(
    [
    ['name' => 'Invoices', 'url' => 'customer.invoices.index'],
    ['name' => 'Invoices', 'url' => 'customer.invoices.index'],
    ['name' => 'Invoice Detail', 'url' => '#'],
    ],
    3,
    ) !!}
    <div class="col-12 d-flex justify-content-center align-items-center">
        <div class="col-lg-11 col-xl-9 col-12 d-flex justify-content-center align-items-center">

            <div style="border-radius: 12px;
                        padding:24px;
                        border: 1px solid #EAECF0;
                        background: #FFF" class="w-100 d-flex mt-4 justify-content-center flex-col align-items-center">
                <div
                    class="w-100 mb-3 d-flex justify-content-md-between justify-content-center flex-md-row flex-col align-items-center">
                    <div
                            class="d-flex justify-content-md-start justify-content-center align-items-center flex-row gap-2"
                                style="font-size: 30px;
                            font-style: normal;
                            font-weight: 600;
                            color:#101828">
                            <div>
                                Invoice#{{ pad_number_with_zeros($invoice->id) ?? '' }}
                            </div>
                            @if($invoice->payment_link !== null)
                            <div title="Copy Payment Link to Clipboard">
                                    <svg class="copyToClipboardSVG" style="cursor: pointer"
                                        onclick="copy(`{{ $invoice->payment_link }}`)"
                                        width="25"
                                        height="25"
                                        viewBox="0 0 20 20" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <g clip-path="url(#clip0_3096_64871)">
                                            <path
                                                d="M4.1665 12.5013C3.38993 12.5013 3.00165 12.5013 2.69536 12.3744C2.28698 12.2053 1.96253 11.8808 1.79337 11.4724C1.6665 11.1662 1.6665 10.7779 1.6665 10.0013V4.33464C1.6665 3.40121 1.6665 2.9345 1.84816 2.57798C2.00795 2.26438 2.26292 2.00941 2.57652 1.84962C2.93304 1.66797 3.39975 1.66797 4.33317 1.66797H9.99984C10.7764 1.66797 11.1647 1.66797 11.471 1.79484C11.8794 1.96399 12.2038 2.28845 12.373 2.69683C12.4998 3.00311 12.4998 3.3914 12.4998 4.16797M10.1665 18.3346H15.6665C16.5999 18.3346 17.0666 18.3346 17.4232 18.153C17.7368 17.9932 17.9917 17.7382 18.1515 17.4246C18.3332 17.0681 18.3332 16.6014 18.3332 15.668V10.168C18.3332 9.23455 18.3332 8.76784 18.1515 8.41132C17.9917 8.09771 17.7368 7.84275 17.4232 7.68296C17.0666 7.5013 16.5999 7.5013 15.6665 7.5013H10.1665C9.23308 7.5013 8.76637 7.5013 8.40985 7.68296C8.09625 7.84275 7.84128 8.09771 7.68149 8.41132C7.49984 8.76784 7.49984 9.23455 7.49984 10.168V15.668C7.49984 16.6014 7.49984 17.0681 7.68149 17.4246C7.84128 17.7382 8.09625 17.9932 8.40985 18.153C8.76637 18.3346 9.23308 18.3346 10.1665 18.3346Z"
                                                stroke="#FF007A" stroke-width="1.66667"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"/>
                                        </g>
                                        <defs>
                                            <clipPath id="clip0_3096_64871">
                                            <rect width="20" height="20" fill="white"/>
                                            </clipPath>
                                        </defs>
                                    </svg>
                            </div>
                            @endif
                            </div>
                    <div
                        class="w-100 mt-3 mt-md-0 d-flex justify-content-md-end justify-content-center align-items-center flex-md-row flex-col">
                        <a href="{{ route('customer.invoices.index') }}" style="padding: 13px 14px; border-radius: 8px;
                                    border: 1px solid#D0D5DD;
                                    background: #FFF;
                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                           class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20"
                                 fill="none">
                                <path d="M16.6667 10H3.33334M3.33334 10L8.33334 15M3.33334 10L8.33334 5"
                                      stroke="#344054" stroke-width="1.66667" stroke-linecap="round"
                                      stroke-linejoin="round"/>
                            </svg>

                            <div style="color:#344054;
                                        font-size: 14px;
                                        font-style: normal;
                                        font-weight: 600;
                                        line-height: 20px;" class="ms-1">
                                Back
                            </div>
                        </a>

                        <div style="padding: 5px 14px; border-radius: 8px;
                                    border: 1px solid#D0D5DD;
                                    background: #FFF;
                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                            class="col-12 ms-md-2 mt-md-0 mt-2 col-md-auto d-flex justify-content-center align-items-center flex-row">
                            <div style="color:#344054;
                                    font-size: 14px;
                                    font-style: normal;
                                    font-weight: 600;
                                    line-height: 20px;">
                                @if ($invoiceViewFlag === true)
                                View Original Invoice
                                @else
                                View Updated Invoice
                                @endif
                            </div>
                            <div class="ms-2 mt-2">
                                <label class="switch">
                                    <input wire:click="viewOriginalInvoice('{{ $invoiceViewFlag }}')" type="checkbox">
                                    <span class="slider round"></span>
                                </label>
                            </div>
                        </div>
                        @if($invoice->uuid!=null)
                        <a href="{{route('invoice.pdf.generate',array($invoice->uuid,'is_original'=>!$invoiceViewFlag))}}" style="padding: 13px 14px; border-radius: 8px;
                                    border: 1px solid#D0D5DD;
                                    background: #FFF;
                                    box-shadow: 0px 1px 2px 0px rgba(16, 24, 40, 0.05);"
                           class="col-12 col-md-auto d-flex justify-content-center align-items-center flex-row ms-2">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
                                <path d="M10 3.33334V13.3333M10 13.3333L6.66667 10M10 13.3333L13.3333 10"
                                      stroke="#344054" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M3.33334 16.6667H16.6667"
                                      stroke="#344054" stroke-width="1.66667" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>

                            <div style="color:#344054;
                                        font-size: 14px;
                                        font-style: normal;
                                        font-weight: 600;
                                        line-height: 20px;" class="ms-1">
                                Download PDF
                            </div>
                        </a>
                        @endif
                    </div>
                </div>
                @include('layouts.includes.loader')
                <div style="border-radius: 12px;
                            border: 1px solid #EAECF0;
                            background:#FFF;" class="w-100 p-3">

                    @php
                    $invoice_template_json = (object)$invoice_template_json;
                    @endphp
                    {{-- Invoice Header --}}
                    <div @if (isset($invoice_template_json->accent_color) &&
                        !empty($invoice_template_json->accent_color) &&
                        !property_exists($invoice_template_json,'is_white_label')) style="background: {{
                        $invoice_template_json->accent_color }}"
                        @else
                        style="background: #FF007A" @endif
                        class="rounded p-3 d-flex justify-content-center flex-col flex-lg-row align-items-center w-100">

                        <div
                            class="col-lg-6 d-flex gap-3 justify-content-center justify-content-lg-start align-items-center flex-col flex-lg-row">

                            <div style="width: 200pt; height:80pt"
                                class="cwl-wrapper d-flex flex-col justify-content-center align-items-center gap-2">
                                @if (isset($invoice_template_json->logo_url) && !empty($invoice_template_json->logo_url)
                                && !property_exists($invoice_template_json,'is_white_label'))
                                <img src="{{ $invoice_template_json->logo_url }}" alt="" style="height: 40px;">
                                <div class="d-flex flex-row align-items-center justify-content-center gap-2">
                                    <div class="cwl-powered-by">
                                        Powered By
                                    </div>
                                    <img src="{{ url('/assets/img/brand/qp.png') }}" style="height: 20px; width:60px"
                                        alt="">
                                </div>
                                @elseif(isset($invoice_template_json->logo_url) &&
                                !empty($invoice_template_json->logo_url) &&
                                property_exists($invoice_template_json,'is_white_label'))
                                <img src="{{ $invoice_template_json->logo_url }}" style="height: 30pt" alt="">
                                @else
                                <img src="{{ url('/assets/img/brand/qp.png') }}" style="height: 30pt" alt="">
                                @endif
                            </div>
                            <div
                                class="w-100 d-flex justify-content-center justify-content-lg-start align-items-center flex-col">
                                <div style="font-size: 20px;
                                            font-weight: 700;" class="w-100 text-white text-lg-start text-center">
                                    INVOICE
                                </div>
                                {{-- <div style="font-size: 14px;
                                            font-weight: 400;" class="text-white w-100 text-lg-start text-center">
                                    Company Name
                                </div> --}}
                                <div style="font-size: 14px;
                                            font-weight: 400;" class="text-white w-100 text-lg-start text-center">
                                    {{ $invoice->merchant->first_name ?? '' }}
                                    {{ $invoice->merchant->last_name ?? '' }}<br>
                                    {{ $invoice->merchant_company->addressSingle->short_address }},
                                    {{ $invoice->merchant_company->addressSingle->city }}
                                    , {{ $invoice->merchant_company->addressSingle->state }}
                                    ,<br>{{ $invoice->merchant_company->addressSingle->zip }}
                                    , {{ $invoice->merchant_company->addressSingle->country }}
                                </div>
                            </div>
                        </div>
                        <div
                            class="col-lg-6 mt-2 mt-lg-0 d-flex justify-content-center justify-content-lg-end align-items-center flex-col">
                            <div class="w-100 d-flex justify-content-center justify-content-lg-end align-items-center">

                                @if (isset($invoice_template_json->logo_url) && !empty($invoice_template_json->logo_url)
                                && !property_exists($invoice_template_json,'is_white_label'))
                                <img src="{{ $invoice_template_json->logo_url }}" alt="" class="invoice-custom-logo">
                                @else
                                <div style="background: #fff; width:min-content"
                                    class="p-2 rounded-pill d-flex justify-content-center align-items-center">

                                    <svg width="15" height="16" viewBox="0 0 132 260" fill="none"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path
                                            d="M0 27.8721V160L40.3029 131.49L132 67.7661L131.992 63.6904L91.6892 35.6821V46.9487L40.3029 82.6592V0L0 27.8721Z"
                                            fill="url(#paint0_linear_61_3)" />
                                        <path
                                            d="M132 232.128V100L91.6971 128.51L0 192.234L0.00787167 196.31L40.3108 224.318V213.051L91.6971 177.341V260L132 232.128Z"
                                            fill="url(#paint1_linear_61_3)" />
                                        <defs>
                                            <linearGradient id="paint0_linear_61_3" x1="87.4243" y1="289.769"
                                                x2="-27.4222" y2="68.9572" gradientUnits="userSpaceOnUse">
                                                <stop stop-color="#EC008C" />
                                                <stop offset="1" stop-color="#FC6767" />
                                            </linearGradient>
                                            <linearGradient id="paint1_linear_61_3" x1="87.4243" y1="289.769"
                                                x2="-27.4222" y2="68.9572" gradientUnits="userSpaceOnUse">
                                                <stop stop-color="#EC008C" />
                                                <stop offset="1" stop-color="#FC6767" />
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
                            <div
                                class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                                <div style="background: #fff;"
                                     class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                    <div style="font-size: 10px;
                                                  font-weight: 600;
                                                    @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) color: {{ $invoice_template_json->accent_color }};
                      @else
                          color:#FF007A; @endif
                                                  " class="w-100">
                                        Invoice ID: {{ pad_number_with_zeros($invoice->id) ?? '' }}
                                    </div>
                                </div>
                            </div>
                            <div
                                class="w-100 mt-2 d-flex justify-content-center justify-content-lg-end align-items-center">
                                <div style="background: #fff;"
                                    class="p-2 rounded-pill d-flex justify-content-center align-items-center">
                                    <div style="font-size: 10px;
                                                  font-weight: 600;
                                            @if (isset($invoice_template_json->accent_color) && !empty($invoice_template_json->accent_color) && !property_exists($invoice_template_json,'is_white_label')) color: {{ $invoice_template_json->accent_color }};
                      @else
                          color:#FF007A; @endif
                                                  ">
                                        #{{ pad_number_with_zeros($invoice->id) ?? '' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    @if ($invoiceViewFlag === true)
                    @include('livewire.customer.invoices.includes.new_invoice_details')
                    @else
                    @include('livewire.customer.invoices.includes.original_invoice_details')
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
@push('css')
<script type="module" src="{{env('RAINFOREST_URL_BUNDLE')}}"></script>
@endpush

@push('js')

<script>

document.addEventListener('livewire:initialized', () => {
        Livewire.on('payinshow', () => {

            setTimeout(() => {
                var component = document.querySelector('rainforest-payment');

                component.addEventListener('card-brand-updated', (e) => {
                    // get payload value
                    var brand = e.detail[0];
                    if(brand == 'AMERICAN_EXPRESS') {
                         @this.call('calculateCardPayment','AMEX');
                        // component.removeAttribute('payin-config-id');
                        // component.setAttribute('payin-config-id', newPayinConfigId);
                    }else{
                         @this.call('calculateCardPayment','OTHER');
                    }
                });
                component.addEventListener('attempted', function (data) {
                    console.log('attend');
                    console.log(data);
                    @this.call('IOEvent');
                });
                component.addEventListener('declined', function (data) {
                    console.log('error');
                    console.log(data);
                });
                component.addEventListener('error', function (data) {
                    console.log('error');
                    console.log(data);
                });
                component.addEventListener('approved', function (data) {
                @this.call('directPaid', data.detail[0]);
                });

                Livewire.on('update_payin_config', ($newId) => {
                    component.removeAttribute('payin-config-id');
                    component.setAttribute('payin-config-id', $newId);
                });
            }, 2000);

        })
    });

            const copy = (apiKey) => {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(apiKey)
                    .then(() => {
                        alert('Copied successfully!');
                    })
                    .catch(err => {
                        alert('Error: ' + err);
                    });
            } else {
                // Fallback for browsers that do not support the Clipboard API
                const textArea = document.createElement('textarea');
                textArea.value = apiKey;
                // Avoid scrolling to bottom
                textArea.style.position = 'fixed';
                textArea.style.top = '0';
                textArea.style.left = '0';
                textArea.style.width = '2em';
                textArea.style.height = '2em';
                textArea.style.padding = '0';
                textArea.style.border = 'none';
                textArea.style.outline = 'none';
                textArea.style.boxShadow = 'none';
                textArea.style.background = 'transparent';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();

                try {
                    const successful = document.execCommand('copy');
                    const msg = successful ? 'Copied successfully!' : 'Copy failed';
                    alert(msg);
                } catch (err) {
                    alert('Error: ' + err);
                }

                document.body.removeChild(textArea);
            }
        };
</script>

@endpush
