<?php

namespace App\Http\Controllers\CustomApi;


use App\Http\Resources\InvoiceNetTermsResource;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\User;
use App\Traits\RainForest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Traits\OatfiConnect;
use App\Traits\CustomerIo;
class CustomerInvoiceController extends BaseApiController
{
    use RainForest, OatfiConnect,CustomerIo;

    public function invoicesList(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|max:255',
            'email' => 'nullable|email|max:255'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400);
        }

        $session = $this->getSessionToken($request);

        if ($session) {
            $id = $request->business_id;
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();

            if (!$company) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // Company not found
            }

            $customer_company_id = $company->id;


            $invoices = Invoice::where('customer_company_id', $customer_company_id)
                ->paginate(20);
            $data = $invoices->map(function ($invoice) {
                return new InvoiceResource($invoice);
            });
            $pagination = [
                'total' => $invoices->total(),
                'per_page' => $invoices->perPage(),
                'current_page' => $invoices->currentPage(),
                'last_page' => $invoices->lastPage(),
                'from' => $invoices->firstItem(),
                'to' => $invoices->lastItem()
            ];

            return response()->json([
                'status' => 'success',
                'message' => 'Users found',
                'invoices' => $data,
                'pagination' => $pagination
            ]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }

    public function getInvoice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|max:255',
            'email' => 'nullable|email|max:255',
            'invoice_id' => 'required|max:255'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400);
        }

        $session = $this->getSessionToken($request);

        if ($session) {
            $id = $request->business_id;
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();

            if (!$company) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // Company not found
            }

            $customer_company_id = $company->id;

            $invoice = Invoice::where('customer_company_id', $customer_company_id)
                ->where('uuid', $request->invoice_id)
                ->where('merchant_company_id', $session->company_id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice not found',
                ], 404); // Invoice not found
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Invoice found',
                'invoice' => new InvoiceResource($invoice),
            ]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }

    public function RejectInvoice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|max:255',
            'email' => 'nullable|email|max:255',
            'invoice_id' => 'required|max:255'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400);
        }

        $session = $this->getSessionToken($request);

        if ($session) {
            $id = $request->business_id;
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();

            if (!$company) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // Company not found
            }

            $customer_company_id = $company->id;

            $invoice = Invoice::where('customer_company_id', $customer_company_id)
                ->where('uuid', $request->invoice_id)
                ->where('merchant_company_id', $session->company_id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice not found',
                ], 404); // Invoice not found
            }


            $invoice->customer_status = Invoice::CUSTOMER_STATUS['rejected'];
            $invoice->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Invoice Rejected Successfully',
                'invoice' => new InvoiceResource($invoice),
            ]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }

    public function AcceptedInvoice(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|max:255',
            'email' => 'nullable|email|max:255',
            'invoice_id' => 'required|max:255'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400);
        }

        $session = $this->getSessionToken($request);

        if ($session) {
            $id = $request->business_id;
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();

            if (!$company) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // Company not found
            }

            $customer_company_id = $company->id;

            $invoice = Invoice::where('customer_company_id', $customer_company_id)
                ->where('uuid', $request->invoice_id)
                ->where('merchant_company_id', $session->company_id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice not found',
                ], 404); // Invoice not found
            }


            $invoice->customer_status = Invoice::CUSTOMER_STATUS['open_viewed'];
            $invoice->save();

            return response()->json([
                'status' => 'success',
                'message' => 'Invoice Accepted Successfully',
                'invoice' => new InvoiceResource($invoice),
            ]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }

    public function getPaymentMethods(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|max:255',
            'email' => 'nullable|email|max:255',
            'invoice_id' => 'required|max:255'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400);
        }

        $session = $this->getSessionToken($request);

        if ($session) {
            $id = $request->business_id;
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();

            if (!$company) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // Company not found
            }

            $customer_company_id = $company->id;

            $invoice = Invoice::where('customer_company_id', $customer_company_id)
                ->where('uuid', $request->invoice_id)
                ->where('merchant_company_id', $session->company_id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice not found',
                ], 404); // Invoice not found
            }

            $payment_methods = array();
            if ($invoice->type == "both") {
                $payment_methods = ['direct-payment','net-terms'];
            } elseif ($invoice->type == "direct-payment") {
                $payment_methods = ['net-terms'];
            } else {
                $payment_methods = ['direct-payment'];
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Invoice Payment methods found',
                'payment_methods' => $payment_methods,
            ]);

        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }
    public function directPay(Request $request)
    {


        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|max:255',
            'email' => 'nullable|email|max:255',
            'invoice_id' => 'required|max:255',
            'payment_method' => 'required|in:card,bank',
            'redirect_url' => 'nullable|url',
            'webhook_url' => 'nullable|url'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400);
        }

        $is_redirect_or_webhook = false;
        if ($request->has('redirect_url')){
            $validator = Validator::make($request->all(), [
                'redirect_url' => 'required|url',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'redirect url must be valid url',
                    'errors' => $validator->errors()
                ], 400);
            }
            $is_redirect_or_webhook = true;
        }
        if ($request->has('webhook_url')){
            $validator = Validator::make($request->all(), [
                'webhook_url' => 'required|url',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'webhook url must be valid url',
                    'errors' => $validator->errors()
                ], 400);
            }
            $is_redirect_or_webhook = true;
        }

        if (!$is_redirect_or_webhook){
            return response()->json([
                'status' => 'error',
                'message' => 'redirect url or webhook url is required',
            ], 400);
        }

        $session = $this->getSessionToken($request);


        if ($session) {
            $id = $request->business_id;
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();

            if (!$company) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // Company not found
            }

            $customer_company_id = $company->id;

            $invoice = Invoice::where('customer_company_id', $customer_company_id)
                ->where('uuid', $request->invoice_id)
                ->where('merchant_company_id', $session->company_id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice not found',
                ], 404); // Invoice not found
            }

            $payment_methods = array();
            if ($invoice->type == "both") {
                $payment_methods = ['direct-payment','net-terms'];
            } elseif ($invoice->type == "direct-payment") {
                $payment_methods = ['net-terms'];
            } else {
                $payment_methods = ['direct-payment'];
            }

            if (!in_array('direct-payment', $payment_methods)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid Payment Method',
                ], 400); // Invalid Payment Method

            }


            $checkTerms = $invoice->oatfi_invoice_loan;
            if ($checkTerms) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Loan already applied',
                ], 400); // Loan already applied
            }else{

                if($invoice->customer_status==\App\Models\Invoice::CUSTOMER_STATUS['paid']){
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Invoice already paid',
                    ], 400); // Invoice already paid
                }else {
                    $response = $this->internalAmountReainforest($invoice, $request->payment_method, $request);
                    return $response;
                }
            }
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }

    private function internalAmountReainforest($invoice, $selected_payment_method, $request)
    {
        $oatfiMerchant = $invoice->merchant_company;

        $rainforestMerchant = $oatfiMerchant->getrainforestconnect;

        $payment_details= getInvoicePaymentDetail($invoice->id);

        $existing = false;
        if ($rainforestMerchant) {
            if (strtolower($rainforestMerchant->rain_forest_merchant_status) == "active" && strtolower($rainforestMerchant->rain_forest_merchant_application_status) == "completed") {


                $invoice->custom_api_redirect_url = $request->redirect_url;
                $invoice->custom_api_webhook_url = $request->webhook_url;
                $invoice->save();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Payment initiated successfully',
                    'payment_link'=> route('custom.api.invoice.checkout.process', ['uuid' => $invoice->uuid, 'method' => $selected_payment_method]),
                ]);

            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Rainforest Merchant onboarding not completed',
                ], 404); // Rainforest Merchant not found
            }
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Rainforest Merchant not found',
            ], 404);
        }
    }

    public function applyNetTerms(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|max:255',
            'email' => 'nullable|email|max:255',
            'invoice_id' => 'required|max:255',
            'duration' => 'required|integer|in :30,60,90',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400);
        }

        $session = $this->getSessionToken($request);

        if ($session) {
            $id = $request->business_id;
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();

            if (!$company) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // Company not found
            }

            $customer_company_id = $company->id;

            $invoice = Invoice::where('customer_company_id', $customer_company_id)
                ->where('uuid', $request->invoice_id)
                ->where('merchant_company_id', $session->company_id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice not found',
                ], 404); // Invoice not found
            }

            $payment_methods = array();
            if ($invoice->type == "both") {
                $payment_methods = ['direct-payment','net-terms'];
            } elseif ($invoice->type == "direct-payment") {
                $payment_methods = ['net-terms'];
            } else {
                $payment_methods = ['direct-payment'];
            }

            if (!in_array('net-terms', $payment_methods)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid Payment Method',
                ], 400); // Invalid Payment Method

            }


            $response = $this->InternalNetTermsAndConditions($invoice,$request);

            return $response;


        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }


    private function InternalNetTermsAndConditions($invoice, $request)
    {
        $duration = $request->duration;

        if ($duration > 0) {
            /* check for limit increase */

            $oatfiMerchant = $invoice->oatfiMerchant();
            $oatfiCustomer = $invoice->oatfiCustomer();

            if ($oatfiCustomer && $oatfiMerchant) {

//                    $checkOnboarding = companyOnboarding($invoice->customer_company->id,false);
//                    if (!$checkOnboarding) {
//                        return response()->json([
//                            'status' => 'error',
//                            'message' => 'Please complete your onboarding process before applying for net terms'
//                        ], 400);
//                    }


                if ($invoice->created_by=="merchant" || ($invoice->customer_company->by_pass_underwriting==0 || @$invoice->merchant_company->by_pass_underwriting==0)) {
                    $limitcheckOatfi = $this->checkUnderwritingStatus($oatfiCustomer->oatfi_business_id, true);


                    if (isset($limitcheckOatfi->status) && $limitcheckOatfi->status != 'APPROVED') {

                        return response()->json([
                            'status' => 'error',
                            'message' => 'You cannot apply for net terms on this invoice as your underwriting is not approved which makes your credit limit less than invoice amount. In case of any confusions please reach out at b2b@harvv.com'
                        ], 400);

                    }elseif(!isset($limitcheckOatfi->status)){
                        return response()->json([
                            'status' => 'error',
                            'message' => 'You cannot apply for net terms on this invoice as your underwriting is not approved which makes your credit limit less than invoice amount. In case of any confusions please reach out at  b2b@harvv.com'
                        ], 400);
                    }

                    $limitcheckOatfiMerchant = $this->checkUnderwritingStatus($oatfiMerchant->oatfi_business_id, true);
                    if (isset($limitcheckOatfiMerchant->status) && $limitcheckOatfiMerchant->status != 'APPROVED') {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Please request your seller to complete their UW before you can be allowed to apply for net terms on this invoice'
                        ], 400);
                    }elseif(!isset($limitcheckOatfiMerchant->status)){
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Please request your seller to complete their UW before you can be allowed to apply for net terms on this invoice'
                        ], 400);
                    }
                }else{

                    $limitcheckOatfi = $this->checkUnderwritingStatus($oatfiCustomer->oatfi_business_id, true);


                    if (isset($limitcheckOatfi->status) && $limitcheckOatfi->status != 'APPROVED') {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'You cannot apply for net terms on this invoice as your underwriting is not approved which makes your credit limit less than invoice amount. In case of any confusions please reach out at  b2b@harvv.com'
                        ], 400);

                    }elseif(!isset($limitcheckOatfi->status)){

                        return response()->json([
                            'status' => 'error',
                            'message' => 'You cannot apply for net terms on this invoice as your underwriting is not approved which makes your credit limit less than invoice amount. In case of any confusions please reach out at  b2b@harvv.com'
                        ], 400);
                    }
                }


                if (isset($limitcheckOatfi->creditLimit) && $limitcheckOatfi->creditLimit >= $invoice->total_amount * 100) {
                    if ($invoice->oatfi_invoice) {
                        $uuid = $invoice->oatfi_invoice->oatfi_id;
                        $createOatfi = $this->updateOatfiInvoice($uuid, $invoice, $duration, $oatfiMerchant, $oatfiCustomer);
                        if (isset($createOatfi->invoiceExternalId)) {
                            $invoice->oatfi_invoice->duration_days = $duration;
                            $invoice->oatfi_invoice->save();
                            $invoice->customer_status = Invoice::CUSTOMER_STATUS['open_applied_for_terms'];
                            $invoice->merchant_status = Invoice::MERCHANT_STATUS['open_applied_for_terms'];
                            //                        $invoice->customer_total_amount = round($invoice->total_amount, 2);
                            $invoice->save();
                            $factoring =  $this->InternalapplyforFactoring($invoice,$invoice->oatfi_invoice,true);
                            return $factoring;
                        } else {
                            return response()->json([
                                'status' => 'error',
                                'message' => 'There is some issue.Please try again later.',
                            ], 400);
                        }
                    }
                    else {
                        $uuid = \Illuminate\Support\Str::uuid();
                        $createOatfi = $this->createOatfiInvoice($uuid, $invoice, $duration, $oatfiMerchant, $oatfiCustomer);
                        if (isset($createOatfi->invoices)) {
                            if (isset($createOatfi->invoices[0]->externalId)) {
                                $oatfiUserInvoiceDetail = new \App\Models\OatfiUserInvoiceDetail();
                                $oatfiUserInvoiceDetail->customer_user_id = $invoice->customer_user_id;
                                $oatfiUserInvoiceDetail->merchant_user_id = $invoice->merchant_user_id;

                                $oatfiUserInvoiceDetail->customer_company_id = $invoice->customer_company_id;
                                $oatfiUserInvoiceDetail->merchant_company_id = $invoice->merchant_company_id;

                                $oatfiUserInvoiceDetail->invoice_id = $invoice->id;
                                $oatfiUserInvoiceDetail->duration_days = $duration;
                                $oatfiUserInvoiceDetail->repayment_date = \Illuminate\Support\Carbon::now()
                                    ->addDays($duration)
                                    ->format('Y-m-d');
                                $oatfiUserInvoiceDetail->oatfi_id = $createOatfi->invoices[0]->externalId;
                                $oatfiUserInvoiceDetail->json_response = json_encode($createOatfi);
                                $oatfiUserInvoiceDetail->save();

                                $invoice->customer_status = Invoice::CUSTOMER_STATUS['open_applied_for_terms'];
                                $invoice->merchant_status = Invoice::MERCHANT_STATUS['open_applied_for_terms'];
                                //                        $invoice->customer_total_amount = round($invoice->total_amount, 2);
                                $invoice->save();

                                $factoring = $this->InternalapplyforFactoring($invoice,$oatfiUserInvoiceDetail);

                                return $factoring;
                            } else {
                                return response()->json([
                                    'status' => 'error',
                                    'message' => 'There is some issue.Please try again later.',
                                ], 400);
                            }
                        } else {
                            if (isset($createOatfi->message)) {
                                return response()->json([
                                    'status' => 'error',
                                    'message' => $createOatfi->message,
                                ], 400);
                            } else {
                                return response()->json([
                                    'status' => 'error',
                                    'message' => 'There is some issue.Please try again later.',
                                ], 400);
                            }
                        }
                    }
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'You cannot apply for net terms on this invoice as your credit limit is less than invoice amount. In case of any confusions please reach out at b2b@harvv.com',
                    ], 400);

                }
            } else {
                if (!$oatfiCustomer) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Customer onboarding not completed',
                    ], 404); // Customer not found
                } else {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Merchant onboarding not completed',
                    ], 404); // Merchant not found
                }
            }
        } else {
           return  response()->json([
                'status' => 'error',
                'message' => 'Invalid Duration',
            ], 400); // Invalid Duration
        }
    }



   private function InternalapplyforFactoring($invoice,$oatfi_invoice,$updated_terms_conditions = false)
    {
        try {
            if ($oatfi_invoice) {
                $customer = $invoice->oatfiCustomer();
                if(!$invoice->oatfi_invoice_terms_conditions_last || $updated_terms_conditions) {
                    $factorings = $this->applyforFactoringOatfi($customer);

                    \Illuminate\Support\Facades\Log::info('oatfi_invoice' . json_encode(@$factorings->invoices));

                    if (isset($factorings->invoices)) {
                        foreach ($factorings->invoices as $row) {
                            if ($row->externalId == $oatfi_invoice->oatfi_id) {
                                if (!$invoice->oatfi_invoice_terms_conditions_last || $updated_terms_conditions) {
                                    $new = new \App\Models\OatfiInvoiceTermsAndCondition();
                                    $new->invoice_id = $invoice->id;
                                    $new->oatfi_user_invoice_detail_id = $oatfi_invoice->id;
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



                                    try {
                                        $attributesArray = ['userId' => $invoice->customer->id, 'company_id' => $invoice->customer_company->id, 'invoice_id' => $invoice->id, 'terms' => $new->toArray(),
                                        'harvv_linked_id' => $invoice->harvv_linked_id ?? '',
                                        'payment_link' => $invoice->payment_link ?? '',
                                        'seller_company_name' => $invoice->merchant_company()->first()->company_name ?? '',
                                        'buyer_company_name' => $invoice->customer_company()->first()->company_name ?? '',
                                        'term_chosen_by_customer' => $invoice->offered_package_json_data ?? '',
                                        'cc_emails' => $invoice->cc_emails ?? '',
                                        'bcc_emails' => $invoice->bcc_emails ?? '',
                                        'fee_covered_by_seller' => $invoice->merchant_to_pay_finance_fee_duration ?? '',
                                        'total_amount'=> $invoice->total_amount ?? '',
                                        'fee_amount'=> $new->feeAmount ?? '',
                                        'due_date'=> $invoice->due_date ?? '',
                                    ];

                                        $customerIoResponse = $this->trackEvent($invoice->customer->id, 'net_terms_applied', $attributesArray);
                                    } catch (\Exception $e) {
                                        Log::error('Error during tracking info in customerinvoicecontroller customer.io - ' . $e->getMessage());
                                    }
                                    return response()->json([
                                        'status' => 'success',
                                        'message' => 'Net terms applied successfully',
                                        // 'invoice' => new InvoiceResource($invoice),
                                        'terms' => new InvoiceNetTermsResource($new),
                                    ]);
                                }

                                return response()->json([
                                    'status' => 'success',
                                    'message' => 'Net terms applied successfully',
                                  //  'invoice' => new InvoiceResource($invoice),
                                    'terms' => new InvoiceNetTermsResource($invoice->oatfi_invoice_terms_conditions_last),
                                ]);

                            }
                        }
                    } else {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'There is some issue.Please try again later.',
                        ], 400);
                    }
                }
            }
        } catch (\Exception $exception) {
            return response()->json([
                'status' => 'error',
                'message' => 'There is some issue.Please try again later.',
            ], 400);
        }
    }

    public function applyloan(Request $request)
    {
        $fee_amount_customer = 0;
        $validator = Validator::make($request->all(), [
            'business_id' => 'nullable|max:255',
            'email' => 'nullable|email|max:255',
            'invoice_id' => 'required|max:255'
        ]);
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation errors',
                'errors' => $validator->errors()
            ], 400);
        }

        $session = $this->getSessionToken($request);

        if ($session) {
            $id = $request->business_id;
            $user = $id === null
                ? User::where('email', $request->email)->first()
                : User::where('uuid', $id)->first();

            if (!isset($user) || !$user) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // User not found
            }

            $company = $user->company();

            if (!$company) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Business not found',
                ], 404); // Company not found
            }

            $customer_company_id = $company->id;

            $invoice = Invoice::where('customer_company_id', $customer_company_id)
                ->where('uuid', $request->invoice_id)
                ->where('merchant_company_id', $session->company_id)
                ->first();

            if (!$invoice) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invoice not found',
                ], 404); // Invoice not found
            }

            $payment_methods = array();
            if ($invoice->type == "both") {
                $payment_methods = ['direct-payment','net-terms'];
            } elseif ($invoice->type == "direct-payment") {
                $payment_methods = ['net-terms'];
            } else {
                $payment_methods = ['direct-payment'];
            }

            if (!in_array('net-terms', $payment_methods)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Invalid Payment Method',
                ], 400); // Invalid Payment Method

            }

            $checkOaftermsAndConditions = $invoice->oatfi_invoice_terms_conditions_last;
            if ($checkOaftermsAndConditions) {
                $invoiceTermsDetail = $checkOaftermsAndConditions;
               $fee =  $this->getNetTermsFeeDetailBase($checkOaftermsAndConditions);




                $data['invoice_id'] = $invoice->id;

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
                   return response()->json([
                        'status' => 'error',
                        'message' => 'There was some error while updating the information'
                    ], 400);
                }

                if (!$invoice_uploaded) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'There was some error while updating the information'
                    ], 400);
                }

                $oatfiCustomer = $invoice->oatfiCustomer();
                Log::info('PDF URL api side  - '.$urlPDF);
                $result = $this->loanFundingOatfiPDF($oatfiCustomer, $invoice->oatfi_invoice, $invoiceTermsDetail->principalAmount, $urlPDF);


                //$result = $this->loanFundingOatfi($oatfiCustomer, $this->oatfi_invoice, $invoiceTermsDetail->principalAmount);

                if (isset($result->loanId)) {
                    $loan = new \App\Models\OatfiInvoiceLoanDetail();
                    $loan->invoice_id = $invoice->id;
                    $loan->businessExternalId = $result->businessExternalId;
                    $loan->loanId = $result->loanId;
                    $loan->amount = centsToDollars($result->amount, false);
                    $loan->availableCredit = centsToDollars($result->availableCredit, false);
                    $loan->type = $result->type;
                    $loan->merchant_status = \App\Models\OatfiInvoiceLoanDetail::MERCHANT_STATUS['payout_processing'];
                    $loan->customer_status = \App\Models\OatfiInvoiceLoanDetail::CUSTOMERSTATUS['financed_net_term'];

                    $loan->save();
                    $invoiceTermsDetail->status = 'accepted';
                    $invoiceTermsDetail->save();
                    $invoice->customer_status = Invoice::CUSTOMER_STATUS['open_approved_for_terms'];
                    $invoice->merchant_status = Invoice::MERCHANT_STATUS['paid_net_term'];
                    $invoice->save();


                    /*
                     * For Fee
                     * */
                    if ($fee['customer_oatfi_fee'] > 0) {
                        $newInvoiceoatfifee = new \App\Models\InvoiceOatfiFeeConfiguration();
                        $newInvoiceoatfifee->invoice_id = $invoice->id;
                        $newInvoiceoatfifee->title = 'loan fee';
                        $newInvoiceoatfifee->amount = $fee['customer_oatfi_fee'];
                        $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['customer_loan_fee'];
                        $newInvoiceoatfifee->save();
                        $fee_amount_customer += $fee['customer_oatfi_fee'];
                    }
                    if ($fee['merchant_oatfi_fee'] > 0) {
                        $newInvoiceoatfifee = new \App\Models\InvoiceOatfiFeeConfiguration();

                        $newInvoiceoatfifee->invoice_id = $invoice->id;
                        $newInvoiceoatfifee->title = 'loan fee';
                        $newInvoiceoatfifee->amount = $fee['merchant_oatfi_fee'];
                        $newInvoiceoatfifee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['merchant_loan_fee'];
                        $newInvoiceoatfifee->save();
                    }

                    $additionalFees = $this->getAdditionFeeDetailBase($invoiceTermsDetail);
                    if($additionalFees['harvv_additional_fee_customer'] > 0){
                        $newInvoiceHarvvAdditionalFee = new \App\Models\InvoiceOatfiFeeConfiguration();
                        $newInvoiceHarvvAdditionalFee->invoice_id = $invoice->id;
                        $newInvoiceHarvvAdditionalFee->title = 'harvv additional fee customer';
                        $newInvoiceHarvvAdditionalFee->amount = $additionalFees['harvv_additional_fee_customer'];
                        $newInvoiceHarvvAdditionalFee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_additional_fee_customer'];
                        $newInvoiceHarvvAdditionalFee->save();
                        $fee_amount_customer +=  $additionalFees['harvv_additional_fee_customer'];
                    }

                    if($additionalFees['harvv_additional_fee_merchant'] >0){
                        $newInvoiceHarvvAdditionalFee = new \App\Models\InvoiceOatfiFeeConfiguration();
                        $newInvoiceHarvvAdditionalFee->invoice_id = $invoice->id;
                        $newInvoiceHarvvAdditionalFee->title = 'harvv additional fee merchant';
                        $newInvoiceHarvvAdditionalFee->amount = $additionalFees['harvv_additional_fee_merchant'];
                        $newInvoiceHarvvAdditionalFee->type = \App\Models\InvoiceOatfiFeeConfiguration::TYPE['harvv_additional_fee_merchant'];
                        $newInvoiceHarvvAdditionalFee->save();
                    }

                    try {
                        $attributesArray = ['userId' => $invoice->customer->id, 'company_id' => $invoice->customer_company->id, 'invoice_id' => $invoice->id, 'loan_details' => $loan->toArray(),
                        'harvv_linked_id' => $invoice->harvv_linked_id ?? '',
                        'payment_link' => $invoice->payment_link ?? '',
                        'seller_company_name' => $invoice->merchant_company()->first()->company_name ?? '',
                        'buyer_company_name' => $invoice->customer_company()->first()->company_name ?? '',
                        'term_chosen_by_customer' => $invoice->offered_package_json_data ?? '',
                        'cc_emails' => $invoice->cc_emails ?? '',
                        'bcc_emails' => $invoice->bcc_emails ?? '',
                        'fee_covered_by_seller' => $invoice->merchant_to_pay_finance_fee_duration ?? '',
                        'total_amount'=> $invoice->total_amount ?? '',
                        'fee_amount'=> $fee_amount_customer ?? '',
                        'due_date'=> $invoice->due_date ?? '',
                    ];
                    

                        $customerIoResponse = $this->trackEvent($invoice->customer->id, 'loan_offer_accepted', $attributesArray);
                    } catch (\Exception $e) {
                        Log::error('Error during tracking info in customerinvoiceController customer.io - ' . $e->getMessage());
                    }

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Loan applied successfully',
                        'invoice' => new InvoiceResource($invoice),
                    ]);
                } else {
                    Log::info('error in loan application API for : ' . $invoice->id.'-'.json_encode($result));
                    return response()->json([
                        'status' => 'error',
                        'message' => 'There is some issue while processing your loan request',
                    ], 400);
                }

            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Net terms not applied',
                ], 400);
            }



        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Please provide a valid token'
            ], 401); // Unauthorized: Missing or invalid token
        }

    }

}


