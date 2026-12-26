<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the campaign summary and the monthly count be read from an index alone,
 * without opening every message. Each new index starts with the same columns
 * as the one it replaces.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->index(['campaign_id', 'status', 'delivery_status', 'billing_status', 'version', 'price_kobo'], 'campaign_logs_summary_index');
            $table->index(['user_id', 'sent_at', 'status', 'delivery_status'], 'campaign_logs_month_index');
        });
        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropIndex(['campaign_id', 'status']);
            $table->dropIndex(['user_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->index(['campaign_id', 'status']);
            $table->index(['user_id', 'sent_at']);
        });
        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropIndex('campaign_logs_summary_index');
            $table->dropIndex('campaign_logs_month_index');
        });
    }
};
