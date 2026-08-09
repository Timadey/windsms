<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->decimal('credit_balance_before', 10, 2)->nullable()->after('message_parts');
            $table->decimal('credit_balance_after', 10, 2)->nullable()->after('credit_balance_before');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropColumn(['credit_balance_before', 'credit_balance_after']);
        });
    }
};
