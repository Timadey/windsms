<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Postgres kept the old "tags or manual" rule when recipient_type stopped
 * being an enum, which refused campaigns to all contacts.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE campaigns DROP CONSTRAINT IF EXISTS campaigns_recipient_type_check');
        }
    }

    public function down(): void
    {
        //
    }
};
