<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    use HasFactory;

    protected $table = "webhooks";

    protected $fillable = [
        'register',
        'login',
        'payment',
        'payment_paid',
        'withdraw',
        'withdraw_paid',
        'created_at',
        'updated_at'
    ];
}
