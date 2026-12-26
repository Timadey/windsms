<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The campaign being written. One each, so it is always where they left it.
        Schema::create('campaign_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('data');
            $table->timestamps();
        });

        Schema::table('campaigns', function (Blueprint $table) {
            // Different wordings of the message; each person gets one of them.
            $table->json('versions')->nullable();
            // Was an enum of tags and manual; "all" contacts is new.
            $table->string('recipient_type', 20)->default('tags')->change();
        });

        Schema::table('campaign_logs', function (Blueprint $table) {
            // Which of the campaign's versions this person got.
            $table->unsignedTinyInteger('version')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaign_drafts');
        Schema::table('campaigns', fn (Blueprint $table) => $table->dropColumn('versions'));
        Schema::table('campaign_logs', fn (Blueprint $table) => $table->dropColumn('version'));
    }
};
