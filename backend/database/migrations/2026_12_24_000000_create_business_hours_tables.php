<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    // The hours the free text showed until now: 1 = lunes, 7 = domingo, in Bogotá time.
    private const WEEK = [
        1 => ['09:00', '19:00'],
        2 => ['09:00', '19:00'],
        3 => ['09:00', '19:00'],
        4 => ['09:00', '19:00'],
        5 => ['09:00', '19:00'],
        6 => ['09:00', '19:00'],
        7 => ['09:00', '17:00'],
    ];

    private const OLD_TEXT = "Lunes a sábado: 9:00 am a 7:00 pm\nDomingos: 9:00 am a 5:00 pm\nFestivos: por confirmar";

    public function up(): void
    {
        Schema::create('business_hours', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->smallInteger('weekday');
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'weekday']);
        });

        Schema::create('business_special_dates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->date('date');
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
            $table->string('reason', 100);
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'date']);
        });

        $now = now();
        foreach (DB::table('businesses')->pluck('id') as $businessId) {
            foreach (self::WEEK as $weekday => [$opensAt, $closesAt]) {
                DB::table('business_hours')->insert([
                    'id' => (string) Str::uuid7(),
                    'business_id' => $businessId,
                    'weekday' => $weekday,
                    'opens_at' => $opensAt,
                    'closes_at' => $closesAt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Schema::table('businesses', fn (Blueprint $table) => $table->dropColumn('hours'));
    }

    public function down(): void
    {
        Schema::table('businesses', fn (Blueprint $table) => $table->text('hours')->nullable());
        DB::table('businesses')->update(['hours' => self::OLD_TEXT]);

        Schema::dropIfExists('business_special_dates');
        Schema::dropIfExists('business_hours');
    }
};
