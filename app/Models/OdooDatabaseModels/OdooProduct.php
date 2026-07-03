<?php

namespace App\Models\OdooDatabaseModels;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OdooProduct extends Model
{
    use HasFactory;

    protected $connection = 'third_db';
    protected $table = 'odoo_products';
}
