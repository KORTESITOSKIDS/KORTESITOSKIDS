<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->char('iso_code', 2)->unique();
            $table->string('dial_code', 5);
            $table->unsignedSmallInteger('min_digits');
            $table->unsignedSmallInteger('max_digits');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('countries')->insert(array_map(fn (array $country) => [
            'name' => $country[0],
            'iso_code' => $country[1],
            'dial_code' => $country[2],
            'min_digits' => $country[3],
            'max_digits' => $country[4],
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], [
            ['Colombia', 'CO', '+57', 10, 10],
            ['Venezuela', 'VE', '+58', 10, 10],
            ['Ecuador', 'EC', '+593', 8, 9],
            ['Perú', 'PE', '+51', 8, 9],
            ['México', 'MX', '+52', 10, 10],
            ['Estados Unidos', 'US', '+1', 10, 10],
            ['España', 'ES', '+34', 9, 9],
            ['Chile', 'CL', '+56', 9, 9],
            ['Argentina', 'AR', '+54', 10, 11],
        ]));
    }

    public function down(): void
    {
        Schema::dropIfExists('countries');
    }
};
