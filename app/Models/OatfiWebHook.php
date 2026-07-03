<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OatfiWebHook extends Model
{
    use HasFactory,SoftDeletes;
    protected $table="oatfi_web_hooks";
}
