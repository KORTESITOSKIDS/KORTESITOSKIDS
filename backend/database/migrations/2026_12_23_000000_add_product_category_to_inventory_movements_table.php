<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreignUuid('product_category_id')->nullable()->after('product_id')
                ->constrained('product_categories')->nullOnDelete();
            $table->index(['product_category_id', 'moved_on'], 'inventory_movements_category_day_idx');
        });

        // Older rows take the category their product has today.
        DB::table('inventory_movements')->update([
            'product_category_id' => DB::table('products')
                ->whereColumn('products.id', 'inventory_movements.product_id')
                ->select('product_category_id'),
        ]);
    }

    public function down(): void
    {
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropIndex('inventory_movements_category_day_idx');
            $table->dropConstrainedForeignId('product_category_id');
        });
    }
};
