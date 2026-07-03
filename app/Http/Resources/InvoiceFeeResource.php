<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceFeeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */

    protected $type;

    public function __construct($resource, $type = 'customer')
    {
        // Pass the resource to the parent constructor
        parent::__construct($resource);
        $this->type = $type;
    }
    public function toArray(Request $request,$type='customer'): array
    {
        $customerFee = getInvoicePaymentDetail($this->id);
        $calulatedFee = array();
        if ($this->type == 'merchant') {
            $feeArray = getInvoicePaymentDetail($this->id, false, true);
            $calulatedFee = array(
              'subtotals'=> $feeArray['subtotals'],
                'total'=> $feeArray['total'],
                'total_fee'=> $feeArray['total_fee'],
                'total_tax'=> $feeArray['total_tax'],
                'total_discount'=> $feeArray['total_discount']
            );
        }else{
            $feeArray = getInvoicePaymentDetail($this->id, false, true);
            $calulatedFee = array(
                'subtotals'=> $feeArray['subtotals'],
                'total'=> $feeArray['total'],
                'total_fee'=> $feeArray['total_fee'],
                'total_tax'=> $feeArray['total_tax'],
                'total_discount'=> $feeArray['total_discount']
            );
        }

        return $calulatedFee;




    }
}
