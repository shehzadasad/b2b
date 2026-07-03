<?php

namespace App\Models\QBDatabaseModels;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuickbookJournal extends Model
{
    use HasFactory;

    protected $connection = 'second_db';
    protected $table = 'quickbook_journals';
}
