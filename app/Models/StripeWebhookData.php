<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StripeWebhookData extends Model
{
    protected $table = 'stripe_webhooks_data';
    use HasFactory;
}
