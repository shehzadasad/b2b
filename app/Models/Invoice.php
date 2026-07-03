<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Invoice extends Model
{
    use HasFactory;
    use SoftDeletes;

    public static $invoiceType = array('BNPLFUNDINGLOAN' => "BNPL FUNDING LOAN", 'FACTORINGFUNDINGLOAN' => "FACTORIN GFUNDING LOAN");

    protected $fillable = [
        'harvv_linked_id'
    ];

    const CUSTOMER_STATUS = [
        'open_not_viewed' => 'Open (Not Viewed)',
        'rejected' => 'Rejected',
        'open_viewed' => 'Open (Viewed)',
        'open_approved_for_terms' => 'Open (Approved for Terms)',
        'payment_overdue' => 'Payment Overdue',
        'paid' => 'Paid',
        'open_applied_for_terms' => 'Open (Applied for Terms)',
        'open_verifying_payment'=>'Open (Verifying Payment)'
    ];


    const MERCHANT_STATUS = [
        'open_not_viewed' => 'Open (Not Viewed)',
        'rejected' => 'Rejected',
        'open_viewed' => 'Open (Viewed)',
        'open_applied_for_terms' => 'Open (Applied for Terms)',
        'paid_net_term' => 'Paid (Net Term)',
        'paid_direct_payment' => 'Paid (Direct Payment)',
        'settled' => 'SETTLED',
    ];
    /**
     * @var mixed|string
     */

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {

            \Log::info('Starting invoice creation', [
                'timestamp' => now(),
                'pending_invoice_id' => $model->pending_invoice_id,
                'merchant_company_id' => $model->merchant_company_id
            ]);

            // Generate UUID only if it's not set
            if (!$model->uuid) {
                $uuid = Str::uuid()->toString();
                $model->uuid = $uuid;
            }

            if ($model->pending_invoice_id) {
                $pendingInvoice = PendingInvoice::find($model->pending_invoice_id);

                \Log::info('Found pending invoice', [
                    'pending_invoice_exists' => (bool)$pendingInvoice,
                    'pending_harvv_linked_id' => $pendingInvoice?->harvv_linked_id ?? null
                ]);

                if ($pendingInvoice) {
                    $model->harvv_linked_id = $pendingInvoice->harvv_linked_id;
                    \Log::info('Assigned harvv_linked_id from pending invoice', [
                        'harvv_linked_id' => $model->harvv_linked_id
                    ]);
                }
            } else {
                $model->harvv_linked_id = $model->generateHarvvLinkedId($model->merchant_company_id);
                \Log::info('Generated new harvv_linked_id', [
                    'harvv_linked_id' => $model->harvv_linked_id
                ]);
            }
        });
    }

    protected function generateHarvvLinkedId($companyId)
    {
        $maxPendingInvoice = PendingInvoice::where('merchant_company_id', $companyId)
            ->get()
            ->max(function($invoice) {
                return (int) substr($invoice->harvv_linked_id, -4);
            }) ?? 0;

        $maxInvoice = static::where('merchant_company_id', $companyId)
            ->whereNull('pending_invoice_id')
            ->get()
            ->max(function($invoice) {
                return (int) substr($invoice->harvv_linked_id, -4);
            }) ?? 0;

        $nextNumber = max($maxPendingInvoice, $maxInvoice) + 1;
        $paddedCompanyId = str_pad($companyId, 4, '0', STR_PAD_LEFT);
        $paddedCount = str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

        return "H{$paddedCompanyId}-I{$paddedCount}";
    }

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    /**
     * Get the customer user associated with the invoice.
     */
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }
    /**
     * Get the customer company with the invoice.
     */
    public function customer_company()
    {
        return $this->belongsTo(Company::class, 'customer_company_id');
    }
    /**
     * Get the customer company with the invoice.
     */
    public function merchant_company()
    {
        return $this->belongsTo(Company::class, 'merchant_company_id');
    }

    /**
     * Get the merchant user associated with the invoice.
     */
    public function merchant()
    {
        return $this->belongsTo(User::class, 'merchant_user_id');
    }

    public function oatfiMerchant()
    {
        return $this->hasOne(UserOatfiConnect::class, 'company_id', 'merchant_company_id')->withDefault()->first();
    }

    public function oatfiCustomer()
    {
        return $this->hasOne(UserOatfiConnect::class, 'company_id', 'customer_company_id')->withDefault()->first();
    }

    public function oatfi_invoice()
    {
        return $this->hasOne(OatfiUserInvoiceDetail::class, 'invoice_id')->latest();
    }

    public function oatfi_invoice_terms_conditions_last()
    {
        return $this->hasOne(OatfiInvoiceTermsAndCondition::class, 'invoice_id')->latest();
    }

    public function oatfi_invoice_loan()
    {
        return $this->hasOne(OatfiInvoiceLoanDetail::class, 'invoice_id')->latest();
    }

    public function invoice_fee_config()
    {
        return $this->hasMany(InvoiceOatfiFeeConfiguration::class);
    }

    public function trasactionLog()
    {
        return $this->morphMany(TransactionLog::class, 'logable');
    }
    public function merchant_transfer()
    {
        return $this->hasOne(MerchantTransfer::class,'invoice_id');
    }

    public function customerRepayment()
    {
        return $this->hasOne(LoanRepaymentCustomerTransaction::class)->latest();
    }

    public function harvvLateFees()
    {
        return $this->hasMany(InvoiceOatfiFeeConfiguration::class)
            ->where('type', InvoiceOatfiFeeConfiguration::TYPE['harvv_late_fee'])
            ->selectRaw('invoice_id, COALESCE(SUM(amount), 0) as total_amount')
            ->groupBy('invoice_id');
    }

    public function getHarvvLateFeesTotalAttribute()
    {
        return $this->harvvLateFees()->sum('amount');
    }
}
