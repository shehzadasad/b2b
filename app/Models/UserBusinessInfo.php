<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserBusinessInfo extends Model
{
    use HasFactory,SoftDeletes;
    protected $table="user_business_infos";


    public const IndustryType = array(
        "LLC"=>"LLC",
        "SOLE_PROPRIETOR"=>"SOLE_PROPRIETOR",
        "PARTNERSHIP"=>"PARTNERSHIP",
        "CORPORATION"=>"CORPORATION",
        "COOPERATIVE"=>"COOPERATIVE",
        "NON_PROFIT"=>"NON_PROFIT",
        "NOT_SURE"=>"NOT_SURE",
        "NOT_REGISTERED_YET"=>"NOT_REGISTERED_YET",
        "TRUSTS"=>"TRUSTS",
        "UNINCORPORATED_ASSOCIATIONS"=>"UNINCORPORATED_ASSOCIATIONS"
    );


}
