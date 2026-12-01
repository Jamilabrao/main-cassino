<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WithdrawAffiliate extends Model
{
    use HasFactory;

    protected $table = 'withdraw_affiliate';

    protected $fillable = [
        'email',
        'transactionId',
        'amount',
        'keyPix',
        'status',
        'description',
        'created_at',
        'updated_at'
    ];
}
