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
        // Backfill campaign_logs.user_id from their campaign so tenant-scoped
        // queries can use a plain indexed column instead of correlated subqueries.
        DB::table('campaign_logs')
            ->whereNull('user_id')
            ->update([
                'user_id' => DB::raw('(SELECT campaigns.user_id FROM campaigns WHERE campaigns.id = campaign_logs.campaign_id)'),
            ]);

        Schema::table('campaigns', function (Blueprint $table) {
            // Used every minute by campaigns:process-recurring.
            $table->index(['status', 'dispatch_at']);

            // Used by the campaigns list (user + newest first).
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('campaign_logs', function (Blueprint $table) {
            // Used by the single-SMS history page and recipient queries.
            $table->index(['user_id', 'created_at']);
            // Used by the dashboard message-trend chart.
            $table->index(['user_id', 'sent_at']);
            // Used to dedupe manual (subscriber-less) campaign recipients.
            $table->index(['campaign_id', 'phone_number']);
        });

        Schema::table('subscriber_tag', function (Blueprint $table) {
            // Reverse many-to-many lookups (tag_id-first) and tag-delete cascades.
            $table->index('tag_id');
        });

        Schema::table('transactions', function (Blueprint $table) {
            // Used by the hourly abandoned-transaction sweep.
            $table->index(['status', 'type', 'created_at']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            // No longer written since the billing rework; drop the dead column.
            $table->dropColumn('metadata');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->json('metadata')->nullable()->after('reference');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['status', 'type', 'created_at']);
        });

        Schema::table('subscriber_tag', function (Blueprint $table) {
            $table->dropIndex(['tag_id']);
        });

        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropIndex(['campaign_id', 'phone_number']);
            $table->dropIndex(['user_id', 'sent_at']);
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'created_at']);
            $table->dropIndex(['status', 'dispatch_at']);
        });

        // Backfilled user_ids are not reverted (values remain correct).
    }
};
