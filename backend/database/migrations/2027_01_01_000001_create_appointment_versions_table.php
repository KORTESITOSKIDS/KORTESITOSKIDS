<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_versions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('appointment_id')->constrained('appointments')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->enum('action', ['confirmed', 'moved', 'cancelled']);
            $table->enum('status', ['confirmed', 'cancelled']);
            $table->foreignUuid('worker_id')->constrained('workers')->restrictOnDelete();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('reminder_at')->nullable();
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
            $table->unique(['appointment_id', 'version']);
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // The history is append-only; the only change allowed is clearing changed_by when that user is deleted.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION appointment_versions_append_only() RETURNS trigger LANGUAGE plpgsql AS $$
            BEGIN
                IF TG_OP = 'UPDATE' AND NEW.changed_by IS NULL
                    AND (to_jsonb(NEW) - 'changed_by') = (to_jsonb(OLD) - 'changed_by') THEN
                    RETURN NEW;
                END IF;
                RAISE EXCEPTION 'appointment_versions is append-only';
            END;
            $$
            SQL);
        DB::statement(<<<'SQL'
            CREATE TRIGGER appointment_versions_no_change BEFORE UPDATE OR DELETE ON appointment_versions
            FOR EACH ROW EXECUTE FUNCTION appointment_versions_append_only()
            SQL);
        DB::statement(<<<'SQL'
            CREATE TRIGGER appointment_versions_no_truncate BEFORE TRUNCATE ON appointment_versions
            FOR EACH STATEMENT EXECUTE FUNCTION appointment_versions_append_only()
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_versions');

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP FUNCTION IF EXISTS appointment_versions_append_only()');
        }
    }
};
