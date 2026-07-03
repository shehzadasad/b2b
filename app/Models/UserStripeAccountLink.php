<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserStripeAccountLink extends Model
{
    use HasFactory;

    public function userStripeAccountDetail()
    {
        return $this->belongsTo(UserStripeAccountDetail::class);
    }
}
