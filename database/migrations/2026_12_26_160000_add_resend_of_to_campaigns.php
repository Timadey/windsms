<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            // The promo campaign whose Do Not Disturb numbers this one reaches.
            $table->foreignId('resend_of_id')->nullable()->constrained('campaigns')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', fn (Blueprint $table) => $table->dropConstrainedForeignId('resend_of_id'));
    }
};
