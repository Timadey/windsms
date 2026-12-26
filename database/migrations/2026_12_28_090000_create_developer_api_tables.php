<?php

use App\Support\Api\PublicId;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('mode', 4);
            $table->char('hash', 64)->unique();
            $table->string('prefix', 12);
            $table->string('last_four', 4);
            $table->timestamp('last_used_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('api_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_id', 40)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('api_key_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 4);
            $table->string('method', 7);
            $table->string('path');
            $table->unsignedSmallInteger('status');
            $table->string('error_code', 60)->nullable();
            $table->string('ip', 45)->nullable();
            $table->unsignedInteger('ms');
            $table->text('request_body')->nullable();
            $table->text('response_body')->nullable();
            $table->timestamp('created_at')->index();
            $table->index(['user_id', 'mode', 'id']);
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 4);
            $table->string('key');
            $table->char('request_hash', 64);
            $table->string('owner', 40); // The request that is, or was, being answered.
            $table->unsignedSmallInteger('status')->nullable();
            $table->longText('response')->nullable();
            $table->timestamp('locked_until');
            $table->timestamp('created_at')->index();
            $table->unique(['user_id', 'mode', 'key']);
        });

        Schema::create('webhook_endpoints', function (Blueprint $table) {
            $table->id();
            $table->string('public_id', 40)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 4);
            $table->string('url', 500);
            $table->string('description', 200)->nullable();
            $table->text('secret');
            $table->text('previous_secret')->nullable();
            $table->timestamp('previous_secret_until')->nullable();
            $table->json('events');
            $table->boolean('enabled')->default(true);
            $table->timestamp('failing_since')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'mode']);
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->string('id', 40)->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 4);
            $table->string('type', 40);
            $table->text('payload'); // Exactly what is signed and sent.
            $table->timestamp('created_at')->index();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('webhook_event_id', 40);
            $table->foreign('webhook_event_id')->references('id')->on('webhook_events')->cascadeOnDelete();
            $table->foreignId('webhook_endpoint_id')->constrained()->cascadeOnDelete();
            $table->string('status', 10)->default('pending'); // pending, delivered or failed
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('status_code')->nullable();
            $table->string('response', 500)->nullable();
            $table->unsignedInteger('ms')->nullable();
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('created_at');
            $table->index('webhook_event_id');
            $table->index(['webhook_endpoint_id', 'id']);
            $table->index(['status', 'next_attempt_at']);
        });

        Schema::table('sms_batches', function (Blueprint $table) {
            $table->string('source', 10)->default('dashboard');
            $table->string('send_id', 40)->nullable()->index();
            $table->foreignId('api_key_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_test')->default(false);
        });
        DB::table('sms_batches')->whereNotNull('campaign_id')->update(['source' => 'campaign']);

        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->string('public_id', 40)->nullable()->unique(); // Only messages sent through the API have one.
            $table->string('reference', 64)->nullable();
            $table->boolean('is_test')->default(false);
            $table->index(['user_id', 'is_test', 'id']);
            $table->index(['user_id', 'reference']);
        });

        Schema::table('sender_ids', fn (Blueprint $table) => $table->string('public_id', 40)->nullable()->unique());
        DB::table('sender_ids')->orderBy('id')->pluck('id')->each(
            fn ($id) => DB::table('sender_ids')->where('id', $id)->update(['public_id' => PublicId::make('sid')]),
        );

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('api_disabled_at')->nullable();
            $table->timestamp('api_limit_lifted_at')->nullable(); // The new-account limit.
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['api_disabled_at', 'api_limit_lifted_at']));
        Schema::table('sender_ids', function (Blueprint $table) {
            $table->dropUnique(['public_id']);
            $table->dropColumn('public_id');
        });
        // Test messages would otherwise look like real ones.
        DB::table('campaign_logs')->where('is_test', true)->delete();
        DB::table('sms_batches')->where('is_test', true)->delete();
        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'is_test', 'id']);
            $table->dropIndex(['user_id', 'reference']);
            $table->dropUnique(['public_id']);
            $table->dropColumn(['public_id', 'reference', 'is_test']);
        });
        Schema::table('sms_batches', function (Blueprint $table) {
            $table->dropIndex(['send_id']);
            $table->dropConstrainedForeignId('api_key_id');
            $table->dropColumn(['source', 'send_id', 'is_test']);
        });
        foreach (['webhook_deliveries', 'webhook_events', 'webhook_endpoints', 'idempotency_keys', 'api_requests', 'api_keys'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
