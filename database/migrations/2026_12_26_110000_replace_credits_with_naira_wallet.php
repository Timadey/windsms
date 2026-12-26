<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * All amounts are whole kobo. The old credit columns and the credit_bands
 * table are left in place, unused, so this can be deployed without data loss.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Free to spend, and set aside for messages awaiting an outcome.
            $table->unsignedBigInteger('wallet_balance_kobo')->default(0);
            $table->unsignedBigInteger('wallet_held_kobo')->default(0);
        });

        // Every change to wallet_balance_kobo, so the amounts always add up to it.
        Schema::create('wallet_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->bigInteger('amount_kobo');
            $table->unsignedBigInteger('balance_after_kobo');
            $table->string('description');
            $table->foreignId('campaign_id')->nullable()->constrained()->nullOnDelete();
            // One top-up can be credited only once.
            $table->foreignId('transaction_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'id']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('amount_kobo')->nullable();
            $table->decimal('amount', 10, 2)->nullable()->change();
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->unsignedInteger('price_per_page_kobo')->nullable();
            // Set when the money is held; null means nothing is paid for yet.
            $table->unsignedBigInteger('held_kobo')->nullable();
            $table->unsignedBigInteger('cost_kobo')->default(0);
            $table->unsignedBigInteger('refunded_kobo')->default(0);
        });

        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->unsignedInteger('price_kobo')->default(0);
            $table->string('billing_status', 10)->nullable();
            $table->index(['sms_batch_id', 'billing_status']);
        });

        // Deleting a subscriber must not delete the record of a message that is
        // still to be charged or refunded.
        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropForeign(['subscriber_id']);
            $table->foreign('subscriber_id')->references('id')->on('subscribers')->nullOnDelete();
        });

        Schema::table('sms_batches', function (Blueprint $table) {
            $table->dropColumn(['credits_reserved', 'credits_charged', 'provider_charge']);
            $table->unsignedBigInteger('provider_cost_kobo')->nullable();
        });

        // The old per-message retry job is gone, so nothing would pick these up.
        DB::table('campaign_logs')->where('status', 'pending')->whereNull('sms_batch_id')->update([
            'status' => 'failed',
            'error_message' => 'Not sent before the move to Naira billing',
        ]);
    }

    public function down(): void
    {
        Schema::table('sms_batches', function (Blueprint $table) {
            $table->dropColumn('provider_cost_kobo');
            $table->decimal('credits_reserved', 12, 2)->default(0);
            $table->decimal('credits_charged', 12, 2)->default(0);
            $table->decimal('provider_charge', 12, 2)->nullable();
        });

        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropForeign(['subscriber_id']);
            $table->foreign('subscriber_id')->references('id')->on('subscribers')->cascadeOnDelete();
        });

        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropIndex(['sms_batch_id', 'billing_status']);
            $table->dropColumn(['price_kobo', 'billing_status']);
        });

        Schema::table('campaigns', fn (Blueprint $table) => $table->dropColumn(['price_per_page_kobo', 'held_kobo', 'cost_kobo', 'refunded_kobo']));
        Schema::table('transactions', fn (Blueprint $table) => $table->dropColumn('amount_kobo'));
        Schema::dropIfExists('wallet_entries');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['wallet_balance_kobo', 'wallet_held_kobo']));
    }
};
