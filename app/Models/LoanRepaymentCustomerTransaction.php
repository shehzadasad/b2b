<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class LoanRepaymentCustomerTransaction extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS = array(
        'pending' => 'pending',
        'approved' => 'approved',
        'rejected' => 'rejected',
        'cancelled' => 'cancelled',
        'completed' => 'completed',
        'failed' => 'failed',
        'refunded' => 'refunded',
        'processing' => 'processing',
        'created'=>'created',
        'succeeded'=>'succeeded',
        'paid'=>'paid',




    );


    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
