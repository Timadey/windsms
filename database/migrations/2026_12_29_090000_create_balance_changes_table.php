<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The audit record. It has no foreign keys and keeps names and emails,
        // so it outlives the accounts it is about.
        Schema::create('balance_changes', function (Blueprint $table) {
            $table->id();
            $table->uuid('request_key')->unique();
            $table->unsignedBigInteger('admin_id');
            $table->string('admin_email');
            $table->unsignedBigInteger('user_id');
            $table->string('user_name');
            $table->string('user_email');
            $table->unsignedBigInteger('wallet_entry_id')->unique();
            $table->bigInteger('amount_kobo');
            $table->bigInteger('balance_before_kobo');
            $table->bigInteger('balance_after_kobo');
            $table->string('reason');
            $table->text('note')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at');
            $table->index(['admin_id', 'created_at']);
            $table->index(['user_id', 'id']);
        });

        // The database itself refuses to change or delete a line.
        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION balance_changes_are_final() RETURNS trigger AS $$
                BEGIN
                    RAISE EXCEPTION 'balance_changes is append only';
                END;
                $$ LANGUAGE plpgsql;
                CREATE TRIGGER balance_changes_final BEFORE UPDATE OR DELETE OR TRUNCATE ON balance_changes
                    FOR EACH STATEMENT EXECUTE FUNCTION balance_changes_are_final();
                SQL);
        } elseif (DB::getDriverName() === 'sqlite') {
            foreach (['UPDATE', 'DELETE'] as $action) {
                DB::unprepared("CREATE TRIGGER balance_changes_no_{$action} BEFORE {$action} ON balance_changes BEGIN SELECT RAISE(ABORT, 'balance_changes is append only'); END;");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('balance_changes');

        if (DB::getDriverName() === 'pgsql') {
            DB::unprepared('DROP FUNCTION IF EXISTS balance_changes_are_final()');
        }
    }
};
