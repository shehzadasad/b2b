<?php

namespace App\Models\QBDatabaseModels;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuickbookTaxCode extends Model
{
    use HasFactory;

    protected $connection = 'second_db';
    protected $table = 'quickbook_tax_codes';
}
