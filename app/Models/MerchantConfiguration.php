<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MerchantConfiguration extends Model
{
    use HasFactory;

    protected $table = 'merchant_configuration';

    protected $fillable = [
        'user_id',
        'company_id',
        'direct_pay',
         'payment_offer', 'financing_terms', 'financing_fees','manual_check','email_config'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
}
