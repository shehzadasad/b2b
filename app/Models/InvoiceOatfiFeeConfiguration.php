<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceOatfiFeeConfiguration extends Model
{
    use HasFactory,SoftDeletes;

    public const TYPE = array(
        'customer_loan_fee'=>"customer_fee",
        'merchant_loan_fee'=>"merchant_fee",
        "fee"=>"fee",
        "tax"=>"tax",
        "product_tax"=>"product_tax",
        "discount"=>"discount",
        "harvv_late_fee"=>"harvv_late_fee",
        "rainforest_fee_customer"=>"rainforest_fee_customer",
        "rainforest_fee_merchant"=>"rainforest_fee_merchant",
        "harvv_additional_fee_customer"=>"harvv_additional_fee_customer",
        "harvv_additional_fee_merchant"=>"harvv_additional_fee_merchant"
    );
}
