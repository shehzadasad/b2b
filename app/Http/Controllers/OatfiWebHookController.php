<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Invoice;
use App\Models\OatfiInvoiceLoanDetail;
use App\Models\OatfiUserInvoiceDetail;
use App\Models\OatfiWebHook;
use App\Models\UnderWritingStatus;
use App\Models\UserOatfiConnect;
use App\Traits\OatfiConnect;
use Illuminate\Http\Request;

use App\Traits\CustomerIo;
use Illuminate\Support\Facades\Log;



class OatfiWebHookController extends Controller
{
    use CustomerIo,OatfiConnect;
    public function oatfiWebhook(Request $request)
    {
        $json = json_encode($request->all());
        $data = json_decode($json);


        try {
            if (isset($data->type) && $data->type == "invoice.updated") {
                $new = new OatfiWebHook();
                $new->type = "invoice";
                $new->webhook_data = $json;
                if (isset($data->data) && isset($data->data->externalId)) {
                    $invoice_data = $data->data;
                    if (isset($invoice_data->externalId)) {
                        $oatfiInvoice = OatfiUserInvoiceDetail::where('oatfi_id', $invoice_data->externalId)->first();
                        if ($oatfiInvoice) {
                            $new->model_id = $oatfiInvoice->invoice_id;
                            $new->model = "App\Models\Invoice";

                            $invoice = Invoice::where('id', $oatfiInvoice->invoice_id)->first();
                            if ($invoice) {
                                $invoice->oatfi_webhook_status = @$invoice_data->status;
//                                if ( @$invoice_data->status == "PAID_IN_FULL") {
//                                    $invoice->customer_status = "PAID";
//                                }
                                $invoice->save();
                                if($invoice->oatfi_webhook_status=="PAID_IN_FULL"){
                                    $oatfiLoan = $invoice->oatfi_invoice_loan;
                                    if ($oatfiLoan){
                                        $loanDetail = $this->getLoanOatfi($oatfiLoan->loanId);
                                        if (isset($loanDetail->loanId)) {
                                            $oatfiLoan->status = @$loanDetail->status;
                                            $oatfiLoan->transferId = @$loanDetail->transferId;
                                            $oatfiLoan->save();
                                        }
                                    }

                                }
                                try {
                                    $invoice_full_details = $this->getInvoicePaymentDetail($oatfiInvoice->invoice_id);
                                    $companyUserObject = CompanyUser::where('user_id',$oatfiInvoice->merchant_user_id)->first();
                                    $attributesArray2 = ['userId' =>  $oatfiInvoice->merchant_user_id, 'company_id' => $companyUserObject->company_id, 'company_name' => $companyUserObject->company->company_name, 'invoice_id'=> $oatfiInvoice->invoice_id,'funding_status' => @$invoice_data->status,
                                    'harvv_linked_id' => $invoice->harvv_linked_id ?? '',
                                    'payment_link' => $invoice->payment_link ?? '',
                                    'seller_company_name' => $invoice->merchant_company()->first()->company_name ?? '',
                                    'buyer_company_name' => $invoice->customer_company()->first()->company_name ?? '',
                                    'term_chosen_by_customer' => $invoice->offered_package_json_data ?? '',
                                    'cc_emails' => $invoice->cc_emails ?? '',
                                    'bcc_emails' => $invoice->bcc_emails ?? '',
                                    'fee_covered_by_seller' => $invoice->merchant_to_pay_finance_fee_duration ?? '',
                                    'total_amount'=> $invoice->total_amount ?? '',
                                    'fee_amount'=> $invoice_full_details['total_fee'] ?? '',
                                    'due_date'=> $invoice->due_date ?? '',
                                ];

                                    $customerIoResponse2 = $this->trackEvent($oatfiInvoice->merchant_user_id, 'funding_status_updated', $attributesArray2);
                                }catch(\Exception $exception){
                                    Log::error('Error while tracking info in oatfiWebhookController invoice.updated customer.io - '.$exception->getMessage());
                                }
                            }
                        }
                    }
                }
                $new->save();
            } elseif (isset($data->type) && $data->type == "payment.updated") {
                $new = new OatfiWebHook();
                $new->type = "oatfi_invoice_loan_details";
                $new->webhook_data = $json;
                if (isset($data->data) && isset($data->data->loanId)) {
                    $invoice_data = $data->data;
                    if (isset($invoice_data->loanId)) {
                        $oatfiLoan = OatfiInvoiceLoanDetail::where('loanId', $invoice_data->loanId)->first();
                        if ($oatfiLoan) {
                            $new->model_id = $oatfiLoan->id;
                            $new->model = "App\Models\OatfiInvoiceLoanDetail";
                            $oatfiLoan->oatfi_webhook_status = @$invoice_data->status;
                            $oatfiLoan->save();
                          
                          try{
                                $obj = OatfiUserInvoiceDetail::where('invoice_id',$oatfiLoan->invoice_id)->first();
                                $companyUserObject = CompanyUser::where('user_id',$obj->merchant_user_id)->first();

                                $user_emails = $companyUserObject->company->users->filter()->pluck('email');                                
                                $invoice_data_table = Invoice::where('id', $oatfiLoan->invoice_id)->first();
                                $invoice_full_details2 = $this->getInvoicePaymentDetail($oatfiLoan->invoice_id);
                                $attributesArray2 = ['userId' =>  $obj->merchant_user_id, 'company_id' => $companyUserObject->company_id, 'company_name' => $companyUserObject->company->company_name, 'invoice_id'=> $oatfiLoan->invoice_id,'funding_status' => @$invoice_data->status,
                                'harvv_linked_id' => $invoice_data_table->harvv_linked_id ?? '',
                                'payment_link' => $invoice_data_table->payment_link ?? '',
                                'seller_company_name' => $invoice_data_table->merchant_company()->first()->company_name ?? '',
                                'buyer_company_name' => $invoice_data_table->customer_company()->first()->company_name ?? '',
                                'term_chosen_by_customer' => $invoice_data_table->offered_package_json_data ?? '',
                                'cc_emails' => $invoice_data_table->cc_emails ?? '',
                                'bcc_emails' => $invoice_data_table->bcc_emails ?? '',
                                'fee_covered_by_seller' => $invoice_data_table->merchant_to_pay_finance_fee_duration ?? '',
                                'total_amount'=> $invoice_data_table->total_amount ?? '',
                                'fee_amount'=> $invoice_full_details2['total_fee'] ?? '',
                                'due_date'=> $invoice_data_table->due_date ?? '','user_emails' => $user_emails
                            ];
                                $customerIoResponse2 = $this->trackEvent($obj->merchant_user_id, 'funding_status_updated', $attributesArray2);
                            }catch(\Exception $exception){
                                Log::error('Error while tracking info in OatfiWebHookController payment.updated customer.io - '.$exception->getMessage());
                            }

                            $oatfiConnect = UserOatfiConnect::where('oatfi_business_id', $invoice_data->businessExternalId)->first();
                            if ($oatfiConnect && $invoice_data->status =='SUCCEEDED') {
                                try {
                                    $companyObject = Company::findorfail($oatfiConnect->company_id);

                                    $user_emails = $companyObject->users->filter()->pluck('email');                                

                                        $attributesArray2 = [
                                            'userId' => @$oatfiConnect->user_id,'company_id'=>@$oatfiConnect->company_id,'company_name' => @$companyObject->company_name,
                                            'remaining_limit' => number_format($invoice_data->totalAvailableCredit / 100, 2),
                                            'credit_limit'=>@$companyObject->oatfi_underwriting->creditLimit_cents,'credit_limit_flag'=>'increased', 'user_emails' => $user_emails,

                                    ];

                                        $customerIoResponse2 = $this->trackEvent(@$oatfiConnect->user_id, 'remaining_limit_updated', $attributesArray2);

                                        $attributesArray3 = ['remaining_limit'=>$invoice_data->totalAvailableCredit];

                                        $updateCompany = $this->updateCompany(@$companyObject->company_name,$attributesArray3);

                                }catch(\Exception $exception){
                                    Log::error('Error in oatfi webhook tracking info in customer.io - '.$exception->getMessage());
                                }

                            }
                        }
                    }
                }
                $new->save();
            } elseif (isset($data->type) && $data->type == "underwrite.updated") {
                $new = new OatfiWebHook();
                $new->type = "under_writing_statuses";
                $new->webhook_data = $json;
                if (isset($data->data) && isset($data->data->businessExternalId)) {
                    $webhook_data = $data->data;
                    if (isset($webhook_data->businessExternalId)) {
                        $oatfiConnect = UserOatfiConnect::where('oatfi_business_id', $webhook_data->businessExternalId)->first();
                        if ($oatfiConnect) {
                            $uwUser = UnderWritingStatus::where('user_id', $oatfiConnect->user_id)->first();
                            if ($uwUser) {
                                $new->model_id = $uwUser->id;
                                $new->model = "App\Models\UnderWritingStatus";
                                $uwUser->status = @$webhook_data->status;
                                if ($uwUser->status == "APPROVED") {
                                    if (!empty($webhook_data->creditLimit) && $webhook_data->creditLimit !== 0) {
                                        $uwUser->creditLimit_cents = @$webhook_data->creditLimit;
                                    }
                                }
                                $uwUser->uw_json = json_encode(@$webhook_data);
                                $uwUser->save();
                            } else {
                                $newUW = new UnderWritingStatus();
                                $newUW->status = @$webhook_data->status;
                                $newUW->user_id = @$oatfiConnect->user_id;
                                if ($uwUser->status == "APPROVED") {
                                    if (!empty($webhook_data->creditLimit) && $webhook_data->creditLimit !== 0) {
                                        $uwUser->creditLimit_cents = @$webhook_data->creditLimit;
                                    }
                                }
                                $newUW->uw_json = json_encode(@$webhook_data);

                                $newUW->save();
                                $new->model_id = $newUW->id;
                                $new->model = "App\Models\UnderWritingStatus";
                            }

                            try {
                                $companyObject = Company::findorfail($oatfiConnect->company_id);
                                $user_emails = $companyObject->users->filter()->pluck('email');
                                if (@$webhook_data->status == 'APPROVED') {
                                    $attributesArray = ['userId' => @$oatfiConnect->user_id,'company_id'=>@$oatfiConnect->company_id ,'company_name' => @$companyObject->company_name,'user_emails'=> $user_emails];

                                    $customerIoResponse = $this->trackEvent(@$oatfiConnect->user_id, 'underwriting_approved', $attributesArray);

                                    $attributesArray2 = ['userId' => @$oatfiConnect->user_id,'company_id'=>@$oatfiConnect->company_id,'company_name' => @$companyObject->company_name, 'new_limit' => @$webhook_data->creditLimit,'user_emails'=> $user_emails];

                                    $customerIoResponse2 = $this->trackEvent(@$oatfiConnect->user_id, 'credit_limit_updated', $attributesArray2);

                                    $attributesArray3 = ['underwriting_status'=>@$webhook_data->status,'credit_limit'=>@$webhook_data->creditLimit];

                                    $updateCompany = $this->updateCompany(@$companyObject->company_name,$attributesArray3);

                                } else if (@$webhook_data->status == 'DECLINED') {
                                    $attributesArray = ['userId' => @$oatfiConnect->user_id,'company_id'=>@$oatfiConnect->company_id ,'company_name' => @$companyObject->company_name,'user_emails'=> $user_emails];

                                    $customerIoResponse = $this->trackEvent(@$oatfiConnect->user_id, 'underwriting_denied', $attributesArray);

                                    $attributesArray3 = ['underwriting_status'=>@$webhook_data->status];

                                    $updateCompany = $this->updateCompany(@$companyObject->company_name,$attributesArray3);
                                }
                            }catch(\Exception $exception){
                                Log::error('Error in oatfi webhook tracking info in customer.io - '.$exception->getMessage());
                            }

                        }
                    }
                }
                $new->save();
            } elseif (isset($data->type) && $data->type == "underwrite.upload.data") {
                $new = new OatfiWebHook();
                $new->type = "under_writing_statuses";
                $new->webhook_data = $json;
                try {
                    if (isset($data->data) && isset($data->data->businessExternalIds)) {
                        $webhook_data = $data->data;
                        if (isset($webhook_data->businessExternalIds)) {

                            $business_ids = $webhook_data->businessExternalIds;
                            if (is_array($business_ids) || is_object($business_ids)) {
                                foreach ($business_ids as $business_id) {

                                    $oatfiConnect = UserOatfiConnect::where('oatfi_business_id', $business_id)->first();
                                    if ($oatfiConnect) {
                                        $uwUser = UnderWritingStatus::where('user_id', $oatfiConnect->user_id)
                                            ->where('company_id', $oatfiConnect->company_id)
                                            ->first();
                                        if ($uwUser) {
                                            $new->model_id = $uwUser->id;
                                            $new->model = "App\Models\UnderWritingStatus";
                                            $uwUser->supplementalDataRequested = 1;
                                            $uwUser->save();
                                        } else {
//                                            $newUW = new UnderWritingStatus();
//                                            $newUW->user_id = @$oatfiConnect->user_id;
//                                            $newUW->supplementalDataRequested = 1;
//                                            $newUW->save();
//                                            $new->model_id = $newUW->id;
//                                            $new->model = "App\Models\UnderWritingStatus";
                                        }

                                        try{
                                            $companyObject = Company::findorfail(@$oatfiConnect->company_id);

                                            $user_emails = $companyObject->users->filter()->pluck('email');                                

                                            $attributesArray = ['userId' => @$oatfiConnect->user_id, 'company_id' => @$oatfiConnect->company_id ,'company_name' => @$companyObject->company_name, 'user_emails' => $user_emails];

                                            $customerIoResponse = $this->trackEvent(@$oatfiConnect->user_id, 'additional_data_required', $attributesArray);

                                            $attributesArray2 = ['additional_data_required'=>1];

                                            $updateCompany = $this->updateCompany(@$companyObject->company_name,$attributesArray2);

                                        }catch(\Exception $e){
                                            Log::error('Error during tracking info in customer.io - '.$e->getMessage());
                                        }
                                    }


                                }
                            }
                        }
                    }
                }catch (\Exception $exception){

                }
                $new->save();
            }
            elseif (isset($data->type) && $data->type == "credit.limit.updated") {
                $new = new OatfiWebHook();
                $new->type = @$data->type;
                $new->webhook_data = $json;
                if (isset($data->data) && isset($data->data->businessExternalId)) {
                    $webhook_data = $data->data;
                    if (isset($webhook_data->businessExternalId)) {
                        $oatfiConnect = UserOatfiConnect::where('oatfi_business_id', $webhook_data->businessExternalId)->first();
                        if ($oatfiConnect) {
                            $uwUser = UnderWritingStatus::where('user_id', $oatfiConnect->user_id)->first();
                            if ($uwUser) {
                                $new->model_id = $uwUser->id;
                                $new->model = "App\Models\UnderWritingStatus";
                                if (!empty($webhook_data->newCreditLimit) && $webhook_data->newCreditLimit !== 0) {
                                    $uwUser->creditLimit_cents = @$webhook_data->newCreditLimit;
                                }
                                $uwUser->save();
                            }

                            try {
                                $companyObject = Company::findorfail($oatfiConnect->company_id);
                                $user_emails = $companyObject->users->filter()->pluck('email');
                                $flag = null;
                                if($webhook_data->newCreditLimit < $webhook_data->oldCreditLimit){
                                    $flag = 'decreased';
                                }elseif($webhook_data->newCreditLimit > $webhook_data->oldCreditLimit){
                                    $flag = 'increased';
                                }else{
                                    $flag = 'same';
                                }

                                    $attributesArray2 = ['userId' => @$oatfiConnect->user_id,'company_id'=>@$oatfiConnect->company_id,'company_name' => @$companyObject->company_name, 'new_limit' => @$webhook_data->newCreditLimit,'old_limit'=>@$webhook_data->oldCreditLimit,'credit_limit_flag'=>$flag, 'user_emails' => $user_emails];

                                    $customerIoResponse2 = $this->trackEvent(@$oatfiConnect->user_id, 'credit_limit_updated', $attributesArray2);

                                    $attributesArray3 = ['credit_limit'=>@$webhook_data->newCreditLimit,'remaining_limit'=>@$webhook_data->newCreditLimit];

                                    $updateCompany = $this->updateCompany(@$companyObject->company_name,$attributesArray3);
                            }catch(\Exception $exception){
                                Log::error('Error in oatfi webhook tracking info in customer.io - '.$exception->getMessage());
                            }

                        }
                    }
                }
                $new->save();
            }

            elseif (isset($data->type) && $data->type == "funding.updated") {
                $new = new OatfiWebHook();
                $new->type = @$data->type;
                $new->webhook_data = $json;
                if (isset($data->data) && isset($data->data->businessExternalId)) {
                    $webhook_data = $data->data;
                    if (isset($webhook_data->businessExternalId)) {
                        $oatfiConnect = UserOatfiConnect::where('oatfi_business_id', $webhook_data->businessExternalId)->first();
                        if ($oatfiConnect) {
                            $oatfi_loan_details = OatfiInvoiceLoanDetail::where('businessExternalId', $webhook_data->businessExternalId)->where('loanId',$webhook_data->loanId)->first();
                            try {
                                $companyObject = Company::findorfail($oatfiConnect->company_id);

                                $user_emails = $companyObject->users->filter()->pluck('email');                                

                                    $attributesArray2 = ['userId' => @$oatfiConnect->user_id,'company_id'=>@$oatfiConnect->company_id,'company_name' => @$companyObject->company_name,
                                    'remaining_limit' => number_format($oatfi_loan_details->availableCredit / 100, 2),
                                    'credit_limit'=>@$companyObject->oatfi_underwriting->creditLimit_cents,'credit_limit_flag'=>'decreased', 'user_emails' => $user_emails];

                                    $customerIoResponse2 = $this->trackEvent(@$oatfiConnect->user_id, 'remaining_limit_updated', $attributesArray2);

                                    $attributesArray3 = ['remaining_limit'=>$oatfi_loan_details->availableCredit];

                                    $updateCompany = $this->updateCompany(@$companyObject->company_name,$attributesArray3);

                            }catch(\Exception $exception){
                                Log::error('Error in oatfi webhook tracking info in customer.io - '.$exception->getMessage());
                            }

                        }
                    }
                }
                $new->save();
            }            
            else {
                $new = new OatfiWebHook();
                $new->type = @$data->type;
                $new->webhook_data = $json;
                $new->save();
            }
        } catch (\Exception $exception) {
            $new = new OatfiWebHook();
            $new->type = @$data->type;
            $new->webhook_data = $json;
            $new->save();
        }

        return response('', 200);
    }
}
