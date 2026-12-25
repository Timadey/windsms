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
        Schema::create('credit_bands', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('min_units');
            $table->decimal('price_per_unit', 10, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('min_units');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('credit_bands');
    }
};
