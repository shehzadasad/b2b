<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PendingInvoice extends Model
{
    use HasFactory,SoftDeletes;

    protected $fillable = [
        'harvv_linked_id'
    ];


    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            // Generate UUID only if it's not set
            if (!$model->uuid) {
                $uuid = Str::uuid()->toString();
                $model->uuid = $uuid;
            }

            $model->harvv_linked_id = $model->generateHarvvLinkedId($model->merchant_company_id);
        });
    }

    protected function generateHarvvLinkedId($companyId)
{
    $maxPendingInvoice = static::where('merchant_company_id', $companyId)
        ->get()
        ->max(function($invoice) {
            return (int) substr($invoice->harvv_linked_id, -4);
        }) ?? 0;

    $maxInvoice = Invoice::where('merchant_company_id', $companyId)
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
    public function merchant()
    {
        return $this->belongsTo(User::class, 'merchant_user_id');
    }
    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function customer_invite_merchant()
    {
        return $this->belongsTo(CustomerInviteMerchant::class, 'customer_invite_merchant_id');
    }
}
