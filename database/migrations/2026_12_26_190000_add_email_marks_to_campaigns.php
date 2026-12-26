<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->timestamp('report_emailed_at')->nullable();
            // Refunds the report already told the owner about.
            $table->unsignedInteger('report_refunded_count')->default(0);
            $table->unsignedBigInteger('report_refunded_kobo')->default(0);
            $table->timestamp('refunds_emailed_at')->nullable();
        });

        // Nobody wants emails now about campaigns from before this existed.
        DB::table('campaigns')->where('status', 'completed')->update(['report_emailed_at' => now(), 'refunds_emailed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('campaigns', fn (Blueprint $table) => $table->dropColumn([
            'report_emailed_at', 'report_refunded_count', 'report_refunded_kobo', 'refunds_emailed_at',
        ]));
    }
};
