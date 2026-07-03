<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserRainForestConnect extends Model
{
    use HasFactory, SoftDeletes;
    protected $table = 'user_rain_forest_connects';
    protected $guarded = [];


    // create function to convert a column to lowercase
    public function setRainForestMerchantStatusAttribute($value)
    {
        $this->attributes['rain_forest_merchant_status'] = strtolower($value);
    }
    public function setRainForestMerchantApplicationStatusAttribute($value)
    {
        $this->attributes['rain_forest_merchant_application_status'] = strtolower($value);
    }
}
