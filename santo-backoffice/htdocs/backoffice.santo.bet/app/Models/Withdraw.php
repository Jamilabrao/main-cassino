<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Withdraw extends Model
{
    use HasFactory;

    protected $table = 'withdraw';

    protected $fillable = [
        'id',
        'email',
        'transactionId',
        'amount',
        'pix',
        'status',
        'date',
        'description',
        'tax_withdraw'
    ];

    public $timestamps = false;

    public function user()
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

}
