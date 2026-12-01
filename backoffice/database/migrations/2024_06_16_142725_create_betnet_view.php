<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateBetnetView extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement("
            CREATE VIEW betnet_view AS
            SELECT
                ROW_NUMBER() OVER (ORDER BY provider) AS id,
                provider,
                SUM(CASE WHEN `action` = 'bet' THEN amount ELSE 0 END) AS total_bet_amount,
                SUM(CASE WHEN `action` = 'win' THEN amount ELSE 0 END) AS total_win_amount,
                (SUM(CASE WHEN `action` = 'win' THEN amount ELSE 0 END) - SUM(CASE WHEN `action` = 'bet' THEN amount ELSE 0 END)) AS net_loss
            FROM
                games_history
            WHERE
                demo = 0
            GROUP BY
                provider;
        ");
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement('DROP VIEW IF EXISTS betnet_view');
    }
}

