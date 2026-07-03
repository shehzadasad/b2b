<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserStripeAccountDetail extends Model
{
    use HasFactory;

    public function stripeAccountLinks()
    {
        return $this->hasMany(UserStripeAccountLink::class, 'stripe_account_id', 'stripe_account_id');
    }
}
