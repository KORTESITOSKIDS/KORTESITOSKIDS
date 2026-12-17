<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worker_types', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name', 100)->unique();
            $table->boolean('active')->default(true);
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();

        DB::table('worker_types')->insert([
            ['id' => (string) Str::uuid7(), 'code' => 'hairdresser', 'name' => 'Peluquero', 'created_at' => $now, 'updated_at' => $now],
            ['id' => (string) Str::uuid7(), 'code' => 'barber', 'name' => 'Barbero', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('worker_types');
    }
};
