<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPayment extends Model
{
    protected $fillable = [
            'user_id', 'subscription_id', 'paymob_order_id', 'amount', 'currency','payment_status', 'paymob_response'
        ];
}
