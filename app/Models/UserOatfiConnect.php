<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserOatfiConnect extends Model
{
    use HasFactory,SoftDeletes;
    protected $table="user_oatfi_connects";
    protected $connection = 'mysql';
}
