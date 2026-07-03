<?php

namespace App\Models\OdooDatabaseModels;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OdooPaymentTerm extends Model
{
    use HasFactory;

    protected $connection = 'third_db';
    protected $table = 'odoo_payment_terms';
}
