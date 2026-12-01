<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE webhooks RENAME COLUMN webhook_signup TO register');
        DB::statement('ALTER TABLE webhooks RENAME COLUMN webhook_deposit TO payment');
        DB::statement('ALTER TABLE webhooks RENAME COLUMN webhook_deposit_paid TO payment_paid');

        Schema::table('webhooks', function (Blueprint $table) {
            $table->string('withdraw')->nullable()->default('https://')->after('payment_paid');
            $table->string('withdraw_paid')->nullable()->default('https://')->after('withdraw');
            $table->string('login')->nullable()->after('register')->default('https://');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE webhooks RENAME COLUMN register TO webhook_signup');
        DB::statement('ALTER TABLE webhooks RENAME COLUMN payment TO webhook_deposit');
        DB::statement('ALTER TABLE webhooks RENAME COLUMN payment_paid TO webhook_deposit_paid');

        Schema::table('webhooks', function (Blueprint $table) {
            $table->dropColumn('withdraw');
            $table->dropColumn('withdraw_paid');
            $table->dropColumn('login');
        });
    }
};
