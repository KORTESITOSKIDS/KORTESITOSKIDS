<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $repeated = DB::table('categories')
            ->selectRaw('LOWER(name) AS name')
            ->groupByRaw('LOWER(name)')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('name');

        if ($repeated->isNotEmpty()) {
            throw new RuntimeException('Rename the repeated categories first: '.$repeated->implode(', '));
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['name']);
        });

        DB::statement('CREATE UNIQUE INDEX categories_name_lower_unique ON categories (LOWER(name))');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX categories_name_lower_unique');

        Schema::table('categories', function (Blueprint $table) {
            $table->unique('name');
        });
    }
};
