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

        $sales = $this->rows(MovementType::Sale, $range)->map(fn ($row) => [
            'sku' => $row->sku,
            'name' => $row->name,
            'units' => (int) $row->units,
            'total' => (int) $row->total,
            'cost' => (int) $row->cost,
            'profit' => (int) $row->total - (int) $row->cost,
        ]);

        $consumption = $this->rows(MovementType::InternalUse, $range)->map(fn ($row) => [
            'sku' => $row->sku,
            'name' => $row->name,
            'type' => $row->type,
            'units' => (int) $row->units,
            'cost' => (int) $row->cost,
        ]);

        return [
            'month' => $month,
            'sales' => $sales->values(),
            'consumption' => $consumption->values(),
            'totals' => [
                'units_sold' => $sales->sum('units'),
                'total_sold' => $sales->sum('total'),
                'cost_sold' => $sales->sum('cost'),
                'profit' => $sales->sum('profit'),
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
            ->selectRaw('-SUM(inventory_movements.quantity * COALESCE(inventory_movements.unit_price, 0)) AS total')
            ->selectRaw('-SUM(inventory_movements.quantity * inventory_movements.unit_cost) AS cost')
            ->orderByRaw('LOWER(products.name)')
            ->toBase()
            ->get();
    }
}
