<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('gateways', 'webhook_secret')) {
            Schema::table('gateways', function (Blueprint $table) {
                $table->string('webhook_secret', 512)->nullable()->after('gateway_secret');
            });
        }

        DB::statement('ALTER TABLE gateways MODIFY gateway_id VARCHAR(512) NOT NULL, MODIFY gateway_secret VARCHAR(512) NOT NULL');
    }

    public function down(): void
    {
        if (Schema::hasColumn('gateways', 'webhook_secret')) {
            Schema::table('gateways', function (Blueprint $table) {
                $table->dropColumn('webhook_secret');
            });
        }
    }
};
