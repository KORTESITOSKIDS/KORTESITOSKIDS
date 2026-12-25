<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->integer('position')->default(0);
        });

        // Existing categories keep their current alphabetical order.
        DB::table('categories')->orderByRaw('LOWER(name)')->orderBy('id')->pluck('id')
            ->each(fn (string $id, int $index) => DB::table('categories')->where('id', $id)->update(['position' => $index + 1]));
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};
