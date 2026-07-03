<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OdooUserConfiguration extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $connection = 'third_db';
    protected $table = 'odoo_user_configurations';
}
