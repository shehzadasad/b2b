<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory,SoftDeletes;

    public const integration_Config = array(
        'package_subscription' => array(
            'completed' => false,
            'optional' => false,
            'step'=>1
        ),
        'plaid' => array(
            'completed' => false,
            'optional' => false,
            'step'=>2
        ),
        'quick_book' => array(
            'completed' => false,
            'optional' => true,
            'step'=>3,
        ),
        'odoo' => array(
            'completed' => false,
            'optional' => true,
            'step'=>4,
        ),
        'rainforest' => array(
            'completed' => false,
            'optional' => false,
            'step'=>5,
        )
    );

    public function subscription()
    {
        return $this->hasOne(UserSubscription::class,'company_id')->orderBy('id','desc');
    }

    public function oatfi_info()
    {
        return $this->hasOne(UserOatfiConnect::class, 'company_id');
    }
    public function oatfi_underwriting()
    {
        return $this->hasOne(UnderWritingStatus::class,'company_id');
    }
    public function activesubscription()
    {
        return $this->hasOne(UserSubscription::class,'company_id')->where('status','ACTIVE')->orderBy('id','desc');
    }
    public function getPlaid()
    {
        return $this->hasOne(UserPlaidConnect::class,'company_id');
    }
    public function getQuickBook()
    {
        return $this->hasOne(UserQuickbookConnect::class,'company_id');
    }
    public function customers()
    {
        return $this->belongsToMany(User::class, 'merchant_customers', 'company_id', 'customer_user_id');
    }

    public function merchants()
    {
        return $this->belongsToMany(User::class, 'merchant_customers', 'customer_company_id', 'merchant_user_id');
    }

    public function addressSingle()
    {
        return $this->hasOne(UserAddress::class, 'company_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'company_users')
            ->withPivot('type');
    }
    public function owner()
    {
        return $this->belongsToMany(User::class, 'company_users')
            ->withPivot('type')
            ->wherePivot('type', 'owner')
            ->first();
    }
    public function merchant_invited_by_customer_customer()
    {
        return $this->hasMany(CustomerInviteMerchant::class, 'customer_company_id');
    }
    public function merchant_invited_by_customer_merchant()
    {
        return $this->hasMany(CustomerInviteMerchant::class, 'merchant_company_id');
    }

    public function invoice_template()
    {
        return $this->hasOne(WhiteLabelConfiguration::class, 'company_id')->orderBy('id','desc');
    }

    public function getrainforestconnect()
    {
        return $this->hasOne(UserRainForestConnect::class,'company_id');
    }

}
