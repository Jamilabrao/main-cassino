<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;
use App\Models\GamesApi;

class GamesHistory extends Model
{
    use HasFactory;

    protected $table = 'games_history';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id');
    }

    public function game()
    {
        $slug = $this->game;

        return GamesApi::where('slug', 'like', "%$slug%")->first();

    }


}
