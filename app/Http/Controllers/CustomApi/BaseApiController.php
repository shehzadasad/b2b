<?php

namespace App\Http\Controllers\CustomApi;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;

class BaseApiController extends Controller
{

    protected function getToken($request){
        $token = $request->header('Authorization');
        $token = str_replace('Bearer ', '', $token);
        $token = \App\Models\ApiToken::where('token', $token)->first();
        return $token;
    }

    protected function getSessionToken(Request $request)
    {
        $token = $request->header('Authorization');
        $token = str_replace('Bearer ', '', $token);
        $token = \App\Models\ApiTokenSession::where('token', $token)->first();
        return $token;
    }

    protected function getCompany($company_id){

        $company = Company::where('id', $company_id)->first();
        return $company;

    }


    public function getNetTermsFeeDetailBase($terms){

        $data['merchant_oatfi_fee'] = 0;
        $data['customer_oatfi_fee']=0;
        $invoice = $terms->invoice;
        if ($invoice->merchant_to_pay_finance_fee_duration > 0) {
            if ($terms) {
                $customer_selected_days = $invoice->oatfi_invoice->duration_days;

                if ($customer_selected_days <= $invoice->merchant_to_pay_finance_fee_duration) {
                    $data['merchant_oatfi_fee'] = $terms->feeAmount;
                    $data['customer_oatfi_fee'] = 0;
                } else {
                    $perdayFee = round($terms->feeAmount / $customer_selected_days, 4);

                    $data['merchant_oatfi_fee'] = round($invoice->merchant_to_pay_finance_fee_duration * $perdayFee, 4);

                    $data['customer_oatfi_fee'] = round(($customer_selected_days - $invoice->merchant_to_pay_finance_fee_duration) * $perdayFee, 4);
                }
            }
        } else {
            $data['customer_oatfi_fee'] =$terms->feeAmount;
        }

        return $data;

    }

    public function getAdditionFeeDetailBase($oatfi_invoice_terms)
    {
        $invoice = $oatfi_invoice_terms->invoice;
        $data['harvv_additional_fee_customer'] = 0;
        $data['harvv_additional_fee_merchant'] = 0;
        if(isset($invoice->merchant_company->fee_value) && isset($invoice->merchant_company->harvv_fee_flag) && $invoice->merchant_company->fee_value>0){

            if($invoice->merchant_company->fee_type == '%'){
                $harvv_additional_fee = ($oatfi_invoice_terms->principalAmount * $invoice->merchant_company->fee_value) / 100;
            }else{
                $harvv_additional_fee = $invoice->merchant_company->fee_value;
            }
            if($invoice->merchant_company->harvv_fee_flag == 'buyer'){
                /* merchant fee already set to zero */
                $data['harvv_additional_fee_customer'] = $harvv_additional_fee;
            }else if($invoice->merchant_company->harvv_fee_flag == 'both'){
                if($invoice->merchant_to_pay_finance_fee_duration > 0){
                    if ($oatfi_invoice_terms) {
                        $customer_selected_days = $invoice->oatfi_invoice->duration_days;
                        if ($customer_selected_days <= $invoice->merchant_to_pay_finance_fee_duration) {
                            /* customer fee already set to zero */
                            $data['harvv_additional_fee_merchant'] = $harvv_additional_fee;
                        } else {
                            $perdayFee = round($harvv_additional_fee / $customer_selected_days, 4);

                            $data['harvv_additional_fee_merchant'] = round($invoice->merchant_to_pay_finance_fee_duration * $perdayFee, 4);

                            $data['harvv_additional_fee_customer'] = round(($customer_selected_days - $invoice->merchant_to_pay_finance_fee_duration) * $perdayFee, 4);
                        }
                    }
                }else{
                    $data['harvv_additional_fee_customer'] = $harvv_additional_fee;
                    /* merchant fee already set to zero */
                }
            }else{
                $data['harvv_additional_fee_merchant'] = $harvv_additional_fee;
                /* customer fee already set to zero */
            }
        }
        return $data;
    }





}
