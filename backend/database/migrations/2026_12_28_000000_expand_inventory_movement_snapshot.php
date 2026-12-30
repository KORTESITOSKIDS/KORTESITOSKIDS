<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_movements', fn (Blueprint $table) => $table->renameColumn('product_snapshot', 'snapshot'));

        // Movements saved before this change get the full snapshot with the best data at hand.
        $this->rewrite(fn (object $row) => $this->expanded($row));
    }

    public function down(): void
    {
        $this->rewrite(function (object $row) {
            $snapshot = json_decode($row->snapshot, true);

            return [
                'sku' => $snapshot['product']['sku'],
                'name' => $snapshot['product']['name'],
                'category' => $snapshot['category']['name'] ?? null,
                'type' => $snapshot['product']['type'],
            ];
        });

        Schema::table('inventory_movements', fn (Blueprint $table) => $table->renameColumn('snapshot', 'product_snapshot'));
    }

    private function rewrite(callable $snapshot): void
    {
        foreach (DB::table('inventory_movements')->lazyById(200) as $row) {
            DB::table('inventory_movements')->where('id', $row->id)->update(['snapshot' => json_encode($snapshot($row))]);
        }
    }

    private function expanded(object $row): array
    {
        $old = json_decode($row->snapshot, true);
        $product = DB::table('products')->find($row->product_id);
        $category = $row->product_category_id ? DB::table('product_categories')->find($row->product_category_id) : null;
        $author = $row->created_by ? DB::table('users')->find($row->created_by) : null;
        $reverses = $row->reverses_id ? DB::table('inventory_movements')->find($row->reverses_id) : null;

        return [
            'movement' => [
                'id' => $row->id,
                'type' => $row->type,
                'quantity' => (int) $row->quantity,
                'unit_cost' => (int) $row->unit_cost,
                'unit_price' => $row->unit_price === null ? null : (int) $row->unit_price,
                'stock_before' => (int) $row->stock_after - (int) $row->quantity,
                'stock_after' => (int) $row->stock_after,
                'reason' => $row->reason,
                'moved_on' => Carbon::parse($row->moved_on)->toDateString(),
                'created_at' => $row->created_at ? Carbon::parse($row->created_at, 'UTC')->toJSON() : null,
                'reverses' => $reverses ? [
                    'id' => $reverses->id,
                    'type' => $reverses->type,
                    'quantity' => (int) $reverses->quantity,
                    'moved_on' => Carbon::parse($reverses->moved_on)->toDateString(),
                ] : null,
            ],
            'product' => [
                'sku' => $old['sku'],
                'name' => $old['name'],
                'type' => $old['type'],
                'purchase_price' => (int) $row->unit_cost,
                'sale_price' => $row->unit_price === null ? ($product->sale_price === null ? null : (int) $product->sale_price) : (int) $row->unit_price,
                'min_stock' => (int) $product->min_stock,
                'active' => (bool) $product->active,
            ],
            'category' => $old['category'] === null ? null : [
                'slug' => $category?->slug,
                'name' => $old['category'],
                'active' => $category ? (bool) $category->active : false,
            ],
            'author' => $author ? ['id' => $author->id, 'name' => $author->name, 'email' => $author->email] : null,
        ];
    }
};
