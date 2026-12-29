<?php

namespace App\Actions\Inventory;

use App\Enums\MovementType;
use App\Models\InventoryMovement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class BuildMonthlyReport
{
    // $month is "2026-12". Reversals carry the opposite quantity, so a reversed sale adds up to zero.
    public function handle(string $month): array
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);
        $range = [$start->toDateString(), $start->endOfMonth()->toDateString()];
        $prices = $this->prices($range);

        $sales = $this->rows(MovementType::Sale, $range)->map(fn ($row) => [
            'sku' => $row->sku,
            'name' => $row->name,
            'units' => (int) $row->units,
            'total' => (int) $row->total,
            'cost' => (int) $row->cost,
            'profit' => (int) $row->total - (int) $row->cost,
            'price' => $prices->get($row->sku),
        ])->sortByDesc('profit')->values();

        $consumption = $this->rows(MovementType::InternalUse, $range)->map(fn ($row) => [
            'sku' => $row->sku,
            'name' => $row->name,
            'type' => $row->type,
            'units' => (int) $row->units,
            'cost' => (int) $row->cost,
        ])->sortByDesc('cost')->values();

        return [
            'month' => $month,
            'sales' => $sales,
            'consumption' => $consumption,
            'categories' => $this->categories($range),
            'totals' => [
                'units_sold' => $sales->sum('units'),
                'total_sold' => $sales->sum('total'),
                'cost_sold' => $sales->sum('cost'),
                'profit' => $sales->sum('profit'),
                'units_consumed' => $consumption->sum('units'),
                'consumption_cost' => $consumption->sum('cost'),
            ],
        ];
    }

    private function rows(MovementType $type, array $range): Collection
    {
        return InventoryMovement::query()
            ->join('products', 'products.id', '=', 'inventory_movements.product_id')
            ->where('inventory_movements.type', $type->value)
            ->whereBetween('inventory_movements.moved_on', $range)
            ->groupBy('products.id', 'products.sku', 'products.name', 'products.type')
            ->havingRaw('SUM(inventory_movements.quantity) <> 0')
            ->selectRaw('products.sku, products.name, products.type')
            ->selectRaw('-SUM(inventory_movements.quantity) AS units')
            // BIGINT: units × price can exceed the 32-bit integer of PostgreSQL.
            ->selectRaw('-SUM(CAST(inventory_movements.quantity AS BIGINT) * COALESCE(inventory_movements.unit_price, 0)) AS total')
            ->selectRaw('-SUM(CAST(inventory_movements.quantity AS BIGINT) * inventory_movements.unit_cost) AS cost')
            ->orderByRaw('LOWER(products.name)')
            ->toBase()
            ->get();
    }

    // What each category sold, by the category the product had on the day of the sale.
    // A deleted category keeps its rows under the name saved in the movement.
    private function categories(array $range): Collection
    {
        return InventoryMovement::query()
            ->leftJoin('product_categories', 'product_categories.id', '=', 'inventory_movements.product_category_id')
            ->where('inventory_movements.type', MovementType::Sale->value)
            ->whereBetween('inventory_movements.moved_on', $range)
            ->selectRaw('product_categories.slug, product_categories.name, inventory_movements.snapshot, inventory_movements.quantity, inventory_movements.unit_price, inventory_movements.unit_cost')
            ->toBase()
            ->get()
            ->groupBy(function ($row) {
                $snapshotName = json_decode($row->snapshot, true)['category']['name'] ?? null;

                return $row->slug !== null ? 'category:'.$row->slug : ($snapshotName === null ? 'uncategorized' : 'deleted:'.$snapshotName);
            })
            ->map(function (Collection $rows) {
                $first = $rows->first();
                $snapshotName = json_decode($first->snapshot, true)['category']['name'] ?? null;
                $total = (int) $rows->sum(fn ($row) => -$row->quantity * $row->unit_price);
                $cost = (int) $rows->sum(fn ($row) => -$row->quantity * $row->unit_cost);

                return [
                    'slug' => $first->slug,
                    'name' => $first->name ?? $snapshotName ?? 'Sin categoría',
                    'category_deleted' => $first->slug === null && $snapshotName !== null,
                    'units' => (int) -$rows->sum('quantity'),
                    'total' => $total,
                    'cost' => $cost,
                    'profit' => $total - $cost,
                ];
            })
            ->filter(fn ($category) => $category['units'] !== 0)
            ->sortByDesc('profit')
            ->values();
    }

    // First and last price of the month, and the day of the first sale with the last one.
    private function prices(array $range): Collection
    {
        return InventoryMovement::query()
            ->join('products', 'products.id', '=', 'inventory_movements.product_id')
            ->where('inventory_movements.type', MovementType::Sale->value)
            ->whereBetween('inventory_movements.moved_on', $range)
            ->whereNull('inventory_movements.reverses_id')
            ->whereDoesntHave('reversal')
            ->orderBy('inventory_movements.moved_on')
            ->orderBy('inventory_movements.created_at')
            ->orderBy('inventory_movements.id')
            ->select('products.sku', 'inventory_movements.unit_price', 'inventory_movements.moved_on')
            ->toBase()
            ->get()
            ->groupBy('sku')
            ->map(function (Collection $sales) {
                $last = (int) $sales->last()->unit_price;
                $change = $sales->reverse()->takeWhile(fn ($sale) => (int) $sale->unit_price === $last)->last();
                $changed = $sales->pluck('unit_price')->unique()->count() > 1;

                return [
                    'first' => (int) $sales->first()->unit_price,
                    'last' => $last,
                    'since' => $changed ? substr($change->moved_on, 0, 10) : null,
                ];
            });
    }
}
