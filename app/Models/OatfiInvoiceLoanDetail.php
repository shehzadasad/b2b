<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OatfiInvoiceLoanDetail extends Model
{
    use HasFactory, SoftDeletes;

    const CUSTOMERSTATUS = [
        'na' => 'NA',
        'open_not_viewed' => 'Open (Not Viewed)',
        'open_viewed' => 'Open (Viewed)',
        'financed' => 'Financed',
        'repaid' => 'Repaid',
        'overdue' => 'Overdue',
        'repaid_overdue' => 'Repaid (overdue)',
        'financed_net_term' => 'Financed (Net Term)'
    ];

    const MERCHANT_STATUS = [
        'na' => 'NA',
        'open_not_viewed' => 'Open (Not Viewed)',
        'open_viewed' => 'Open (Viewed)',
        'payout_processing' => 'Payout Processing',
        'settled' => 'Settled'
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
