<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('route', 20)->default('promotional');
            $table->string('provider', 30);
            $table->string('provider_batch_id')->nullable();
            $table->string('sender_id', 20);
            $table->text('message');
            $table->unsignedInteger('message_parts');
            $table->unsignedInteger('recipient_count')->default(0);
            $table->string('status', 20)->default('queued');
            $table->decimal('credits_reserved', 12, 2)->default(0);
            $table->decimal('credits_charged', 12, 2)->default(0);
            $table->decimal('provider_charge', 12, 2)->nullable();
            $table->unsignedInteger('submit_attempts')->default(0);
            $table->unsignedInteger('poll_attempts')->default(0);
            $table->timestamp('next_action_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['status', 'next_action_at']);
            $table->index(['campaign_id', 'status']);
            $table->index(['provider', 'provider_batch_id']);
        });

        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->foreignId('sms_batch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('provider_message_id')->nullable()->index();
            $table->string('delivery_status', 20)->nullable();
            $table->string('provider_status')->nullable();
            $table->timestamp('delivered_at')->nullable();
        });

        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('route', 20)->default('promotional');
            $table->integer('delivered_count')->default(0);
            $table->integer('undelivered_count')->default(0);
            // Set once every recipient has been placed in a batch.
            $table->timestamp('planned_at')->nullable();
        });

        Schema::table('sender_ids', function (Blueprint $table) {
            // The corporate route needs separate approval from the supplier.
            $table->timestamp('corporate_approved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sender_ids', fn (Blueprint $table) => $table->dropColumn('corporate_approved_at'));

        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['route', 'delivered_count', 'undelivered_count', 'planned_at']);
        });

        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sms_batch_id');
            $table->dropIndex(['provider_message_id']);
            $table->dropColumn(['provider_message_id', 'delivery_status', 'provider_status', 'delivered_at']);
        });

        Schema::dropIfExists('sms_batches');
    }
};
