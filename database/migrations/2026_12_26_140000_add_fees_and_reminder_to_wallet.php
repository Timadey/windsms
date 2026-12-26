<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            // Paid on top of amount_kobo, which is what reaches the wallet.
            $table->unsignedBigInteger('fee_kobo')->default(0);
            $table->string('paid_with', 60)->nullable();
            // Where the user was going when they ran short of money.
            $table->string('return_to', 40)->nullable();
        });

        Schema::table('wallet_entries', function (Blueprint $table) {
            $table->unsignedInteger('message_count')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            // Email a reminder when the balance falls below this. Null is off.
            $table->unsignedBigInteger('low_balance_kobo')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('transactions', fn (Blueprint $table) => $table->dropColumn(['fee_kobo', 'paid_with', 'return_to']));
        Schema::table('wallet_entries', fn (Blueprint $table) => $table->dropColumn('message_count'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('low_balance_kobo'));
    }
};
