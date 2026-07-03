<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */


    public function toArray(Request $request): array
    {

        $items = [];
        foreach ($this->items as $item) {
            $items[] = [
                "id" => $item->id,
                "name" => $item->name,
                "description" => $item->description,
                "qty" => $item->qty,
                "is_taxable" => $item->is_taxable,
                "unit_price" => $item->unit_price,
                "created_at" => UsDateFormat($item->created_at,true),
                "updated_at" => UsDateFormat($item->updated_at,true),
            ];
        }

        return [
            "uuid" => $this->uuid,
            "description" => $this->description,
            "po_number" => $this->po_number,
            "lead_time" => $this->lead_time,
            "lead_time_unit" => $this->lead_time_unit,

            "repayment_method" => $this->type,
            "direct_payment_fee_by" => $this->direct_payment_fee_by,
            "net_term_durations" => $this->offered_package_json_data,
            'merchant_pay_net_terms_fee_duration'=>$this->merchant_to_pay_finance_fee_duration,

            "line_items"=>$items,


            "invoice_created_date" => UsDateFormat($this->created_at,true),
            "due_date" => UsDateFormat($this->due_date,true),

            "status" => $this->status,
            "customer_status" => $this->customer_status,
            "merchant_status" => $this->merchant_status,
            "created_at" => UsDateFormat($this->created_at,true),
            "updated_at" => UsDateFormat($this->updated_at,true),
            "customer_business" => new CompanyResource($this->customer_company),
            "merchant_business" => new CompanyResource($this->merchant_company),
            "customer" => new UserResource($this->customer),
            "merchant" => new UserResource($this->merchant),
            "customer_fees"=> new InvoiceFeeResource($this,"customer"),
            "merchant_fees"=> new InvoiceFeeResource($this,"merchant"),
            "net_terms" => new InvoiceNetTermsResource($this->net_terms),
        ];
    }
}
