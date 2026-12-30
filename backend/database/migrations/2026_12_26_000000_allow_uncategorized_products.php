<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->setCategoryNullable(true);
    }

    public function down(): void
    {
        if (DB::table('products')->whereNull('product_category_id')->exists()) {
            throw new RuntimeException('Assign a category to each product before reverting this migration.');
        }

        $this->setCategoryNullable(false);
    }

    private function setCategoryNullable(bool $nullable): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('products', function (Blueprint $table) use ($nullable) {
                $table->foreignUuid('product_category_id')->nullable($nullable)->change();
            });

            return;
        }

        // Preserve check constraints and expression indexes during the SQLite rebuild.
        Schema::withoutForeignKeyConstraints(function () use ($nullable) {
            DB::transaction(function () use ($nullable) {
                $definition = DB::table('sqlite_schema')->where('type', 'table')->where('name', 'products')->value('sql');
                $objects = DB::table('sqlite_schema')->where('tbl_name', 'products')
                    ->whereIn('type', ['index', 'trigger'])->whereNotNull('sql')->pluck('sql');

                $definition = preg_replace(
                    '/"product_category_id" varchar(?: not null)?(?=,)/',
                    '"product_category_id" varchar'.($nullable ? '' : ' not null'),
                    $definition,
                    1,
                    $changed,
                );
                $definition = preg_replace('/^CREATE TABLE "products"/', 'CREATE TABLE "products_rebuilt"', $definition, 1, $renamed);
                if ($changed !== 1 || $renamed !== 1) {
                    throw new RuntimeException('The SQLite products table does not match the expected schema.');
                }

                DB::statement($definition);
                DB::statement('INSERT INTO "products_rebuilt" SELECT * FROM "products"');
                DB::statement('DROP TABLE "products"');
                DB::statement('ALTER TABLE "products_rebuilt" RENAME TO "products"');
                foreach ($objects as $sql) {
                    DB::statement($sql);
                }
            });
        });
    }
};
