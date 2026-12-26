<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // While set: no sending, no new campaigns and no top ups.
            $table->timestamp('wallet_frozen_at')->nullable();
        });

        Schema::create('payment_disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->string('paystack_id', 40)->unique();
            $table->unsignedBigInteger('amount_kobo');
            $table->string('category', 40)->nullable(); // chargeback, fraud
            $table->timestamp('due_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolution', 40)->nullable(); // declined means we won
            // When an admin unfroze the customer after it.
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_disputes');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('wallet_frozen_at'));
    }
};
