<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drop the tables created by the (now removed) Soulbscription package.
     *
     * Child (referencing) tables are dropped before parents so SQLite's
     * foreign-key cascade handling never touches an already-dropped table.
     */
    public function up(): void
    {
        foreach ([
            'feature_consumptions',
            'feature_tickets',
            'feature_plan',
            'subscription_renewals',
            'subscriptions',
            'features',
            'plans',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Tables cannot be recreated generically; no-op.
    }
};
