<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('reverses_id')->nullable()->unique();
            $table->rawColumn('type', "varchar(15) constraint inventory_movements_type_allowed check (type in ('entry', 'sale', 'internal_use', 'adjustment'))");
            $table->rawColumn('quantity', 'integer constraint inventory_movements_quantity_valid check (quantity <> 0)');
            $table->rawColumn('unit_cost', 'integer constraint inventory_movements_unit_cost_valid check (unit_cost >= 0)');
            $table->rawColumn('unit_price', "integer constraint inventory_movements_unit_price_valid check ((type = 'sale' and unit_price is not null and unit_price > 0) or (type <> 'sale' and unit_price is null))")->nullable();
            $table->rawColumn('stock_after', 'integer constraint inventory_movements_stock_after_valid check (stock_after >= 0)');
            $table->jsonb('product_snapshot');
            $table->string('reason', 255);
            $table->date('moved_on');
            $table->timestamp('created_at')->nullable();
            $table->index(['product_id', 'moved_on'], 'inventory_movements_product_day_idx');
            $table->index(['type', 'moved_on'], 'inventory_movements_type_day_idx');
        });

        // Added after the primary key exists, because it points to the same table.
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->foreign('reverses_id')->references('id')->on('inventory_movements')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_movements');
    }
};
