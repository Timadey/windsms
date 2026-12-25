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
            $table->decimal('provider_charge', 10, 2)->nullable()->after('message_sent');
            $table->decimal('credits_charged', 10, 2)->default(0)->after('provider_charge');
            $table->unsignedInteger('message_parts')->default(1)->after('credits_charged');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaign_logs', function (Blueprint $table) {
            $table->dropColumn(['provider_charge', 'credits_charged', 'message_parts']);
        });
    }
};
