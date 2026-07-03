<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MerchantCustomerInvite extends Model
{
    use HasFactory,SoftDeletes;

    protected $guarded = [];

    public function merchant()
    {
        return $this->belongsTo(User::class,'merchant_user_id');
    }
    public function customer()
    {
        return $this->belongsTo(User::class,'customer_user_id');
    }
}
