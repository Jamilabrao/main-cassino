<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GamesApi extends Model
{
    use HasFactory;

    protected $table = 'games_api';

    protected $fillable = [
        'order_value',
        'status'
    ];
}
