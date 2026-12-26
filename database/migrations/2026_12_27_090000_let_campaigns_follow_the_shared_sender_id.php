<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The shared name was fixed as "Windnotes" and copied into each campaign.
     * Empty now means "whatever the shared name is when it is sent".
     */
    public function up(): void
    {
        DB::table('campaigns')->where('sender_id', 'Windnotes')
            ->whereNotExists(fn ($query) => $query->from('sender_ids')
                ->whereColumn('sender_ids.user_id', 'campaigns.user_id')
                ->where('sender_ids.sender_id', 'Windnotes'))
            ->update(['sender_id' => null]);
    }

    public function down(): void
    {
        // The older code also reads empty as the shared name.
    }
};
