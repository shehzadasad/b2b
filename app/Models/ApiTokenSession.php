<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ApiTokenSession extends Model
{
    use HasFactory,SoftDeletes;
    protected $guarded = [];
    protected $connection = 'api_db';


    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = Str::uuid()->toString();
            }
        });
    }


    public function company()
    {
        return $this->belongsTo(Company::class,'company_id','id');
    }
}
