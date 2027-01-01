<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->enum('status', ['held', 'confirmed', 'cancelled']);
            $table->foreignUuid('worker_id')->constrained('workers')->restrictOnDelete();
            $table->foreignUuid('service_id')->constrained('services')->restrictOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('client_name', 100)->nullable();
            $table->string('client_phone', 15)->nullable();
            $table->foreignId('client_phone_country_id')->nullable()->constrained('countries')->restrictOnDelete();
            $table->string('client_email')->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->rawColumn('duration_min', 'smallint constraint appointments_duration_allowed check (duration_min in (30, 60, 90, 120))');
            $table->rawColumn('price', 'integer constraint appointments_price_positive check (price > 0)')->nullable();
            $table->timestamp('hold_expires_at')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->boolean('reminder_opt_in')->default(false);
            $table->timestamp('reminder_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignUuid('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['worker_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
            $table->index('user_id');
            $table->index('reminder_at');
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_ends_after_start CHECK (ends_at > starts_at)');
        DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_held_expires CHECK (status <> 'held' OR hold_expires_at IS NOT NULL)");
        DB::statement(<<<'SQL'
            ALTER TABLE appointments ADD CONSTRAINT appointments_booked_data CHECK (status = 'held' OR (
                client_name IS NOT NULL AND client_phone IS NOT NULL AND client_phone_country_id IS NOT NULL
                AND price IS NOT NULL AND confirmed_at IS NOT NULL
            ))
            SQL);
        DB::statement("ALTER TABLE appointments ADD CONSTRAINT appointments_cancelled_at CHECK (status <> 'cancelled' OR cancelled_at IS NOT NULL)");

        // Two held or confirmed appointments of the same worker can never overlap.
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        DB::statement(<<<'SQL'
            ALTER TABLE appointments ADD CONSTRAINT appointments_no_overlap
            EXCLUDE USING gist (worker_id WITH =, tsrange(starts_at, ends_at, '[)') WITH &&)
            WHERE (status IN ('held', 'confirmed'))
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
