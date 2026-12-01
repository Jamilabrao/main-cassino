<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory;

    protected $fillable = [
        'action',
        'image',
        'type',
        'order_value',
        'created_at',
        'updated_at'
    ];

}
