<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OatfiInvoiceTermsAndCondition extends Model
{
    use HasFactory,SoftDeletes;
    protected $table="oatfi_invoice_terms_and_conditions";


    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id', 'id');
    }
}
