<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // How much an admin has taken out of the customer's wallet for it.
        Schema::table('payment_disputes', fn (Blueprint $table) => $table->unsignedBigInteger('recovered_kobo')->default(0));
    }

    public function down(): void
    {
        Schema::table('payment_disputes', fn (Blueprint $table) => $table->dropColumn('recovered_kobo'));
    }
};
