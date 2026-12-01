<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Config;

class betnetView extends Model
{
    use HasFactory;

    protected $table = 'betnet_view';
    protected $primaryKey = 'id';
    public $incrementing = false;
    public $timestamps = false;

        public function getNetLossGgrAttribute()
        {
            $config = Config::first();
            $ggr = $config->ggr_percent / 100;
            return number_format($this->net_loss * $ggr, 2, ',', '.');
        }
}
