<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerInviteMerchant extends Model
{
    use HasFactory, SoftDeletes;

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function merchant()
    {
        return $this->belongsTo(User::class, 'merchant_user_id');
    }

    public function customer_company()
    {
        return $this->belongsTo(Company::class, 'customer_company_id');
    }
    public function merchant_company()
    {
        return $this->belongsTo(Company::class, 'merchant_company_id');
    }

    public function pending_invoce()
    {
        return $this->hasOne(PendingInvoice::class, 'customer_invite_merchant_id');
    }

}
