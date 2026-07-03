<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MerchantCustomer extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];


    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id', 'id');
    }

    public function customer_company()
    {
        return $this->belongsTo(Company::class, 'customer_company_id', 'id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_user_id', 'id');
    }
}
