<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_cost_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('route', 20);
            $table->string('provider', 30);
            $table->unsignedInteger('expected_kobo');
            $table->unsignedInteger('observed_kobo');
            $table->string('status', 10)->default('open'); // open, confirmed, dismissed, resolved
            $table->timestamps();
            $table->index(['route', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_cost_alerts');
    }
};
