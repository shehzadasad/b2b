<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
class User extends Authenticatable
{
    use HasFactory, Notifiable,SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    /*    protected $fillable = [
           'name',
           'email',
           'password',
       ]; */
    protected $guarded = [];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }


    public function subscription()
    {
        return $this->hasOne(UserSubscription::class)->orderBy('id','desc');
    }


    public function addresses()
    {
        return $this->hasMany(UserAddress::class, 'user_id');
    }

    public function addressSingle()
    {
        return $this->hasOne(UserAddress::class, 'user_id');
    }




    public function userStripeAccountDetail()
    {
        return $this->hasOne(UserStripeAccountDetail::class,'user_id');
    }

    public function business()
    {
        return $this->hasOne(UserBusinessInfo::class,'user_id');
    }

    public function stripePaymentMethods()
    {
        return $this->hasMany(StripeUserPaymentMethod::class);
    }

    public function company()
    {
        $result =  $this->belongsToMany(Company::class, 'company_users')
            ->withPivot('type') // Include pivot fields if needed
            ->withTimestamps();
        return $result->first();
    }

    public function user_assigned_company(){
        return $this->hasOneThrough(Company::class,CompanyUser::class,'user_id','id','id','company_id');
    }



    public function user_company($customer_id)
    {
        return CompanyUser::with('company')->where('user_id',$customer_id)->first();
    }
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }
}
