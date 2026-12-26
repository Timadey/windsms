<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_batches', function (Blueprint $table) {
            $table->index('submitted_at');
            $table->index(['user_id', 'submitted_at']);
        });
        Schema::table('wallet_entries', fn (Blueprint $table) => $table->index(['type', 'created_at']));
    }

    public function down(): void
    {
        Schema::table('sms_batches', function (Blueprint $table) {
            $table->dropIndex(['submitted_at']);
            $table->dropIndex(['user_id', 'submitted_at']);
        });
        Schema::table('wallet_entries', fn (Blueprint $table) => $table->dropIndex(['type', 'created_at']));
    }
};
