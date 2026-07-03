<?php

namespace App\Models\QBDatabaseModels;

use App\Models\OatfiUserInvoiceDetail;
use App\Models\UserOatfiConnect;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class QuickbookInvoice extends Model
{
    use HasFactory, SoftDeletes;

    protected $connection = 'second_db';
    protected $table = 'quickbook_invoices';

    public function oatfiMerchant()
    {
        return $this->hasOne(UserOatfiConnect::class, 'company_id', 'merchant_company_id')->withDefault()->first();
    }

    public function oatfiCustomer()
    {
        return $this->hasOne(UserOatfiConnect::class, 'company_id', 'customer_company_id')->withDefault()->first();
    }

}
