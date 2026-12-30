<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('sku', 20)->unique();
            $table->foreignUuid('product_category_id')->index('products_category_idx')->constrained('product_categories')->restrictOnDelete();
            $table->string('name', 100);
            $table->rawColumn('type', "varchar(10) constraint products_type_allowed check (type in ('sale', 'supply'))");
            $table->rawColumn('purchase_price', 'integer constraint products_purchase_price_valid check (purchase_price >= 0)');
            $table->rawColumn('sale_price', "integer constraint products_sale_price_valid check ((type = 'sale' and sale_price is not null and sale_price > 0) or (type = 'supply' and sale_price is null))")->nullable();
            $table->rawColumn('stock', 'integer constraint products_stock_valid check (stock >= 0)')->default(0);
            $table->rawColumn('min_stock', 'integer constraint products_min_stock_valid check (min_stock >= 0)')->default(0);
            $table->boolean('active')->default(true);
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        DB::statement('CREATE UNIQUE INDEX products_name_lower_unique ON products (LOWER(name))');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
