<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceNetTermsResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $terms = $this;

        $merchant_oatfi_fee = 0;
        $customer_oatfi_fee=0;

        $newBaseClass = new \App\Http\Controllers\CustomApi\BaseApiController();
        $netTermsFee = $newBaseClass->getNetTermsFeeDetailBase($terms);


        $merchant_oatfi_fee = $netTermsFee['merchant_oatfi_fee'];
        $customer_oatfi_fee = $netTermsFee['customer_oatfi_fee'];

        // for additional fee
        $additionalsFee = $newBaseClass->getAdditionFeeDetailBase($terms);
        $merchant_oatfi_fee += $additionalsFee['harvv_additional_fee_merchant'];
        $customer_oatfi_fee += $additionalsFee['harvv_additional_fee_customer'];



        return [
            "due_date" => UsDateFormat($this->dueDate,true),
            "invoice_amount" => $this->invoiceAmount,
            "principal_amount" => $this->principalAmount,
            "fee_amount" => $this->feeAmount,
            "total_amount" => $this->totalAmount,
            "terms_link" => $this->termsLink,
            "loan_due_date" => UsDateFormat($this->loanDueDate,true),
            "customer_to_pay_fee" => $customer_oatfi_fee,
            "merchant_to_pay_fee" => $merchant_oatfi_fee,
            "customer_to_repay_amount" => $this->totalAmount - $merchant_oatfi_fee,
        ];
    }
}
