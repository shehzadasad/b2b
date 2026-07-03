<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class QuickbookWebHook extends Model
{
    use HasFactory,SoftDeletes;

    protected $table="quickbook_web_hooks";

}
