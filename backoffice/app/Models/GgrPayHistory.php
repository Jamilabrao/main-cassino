<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GgrPayHistory extends Model
{
    use HasFactory;

    protected $table = 'ggr_payment_history';

    protected $fillable = [
        'offer_id',
        'offer_state',
        'saldo_ggr',
        'amount',
        'final_balance',
        'created_at',
        'updated_at'
    ];

}
