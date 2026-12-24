<?php

namespace App\Actions\Inventory;

use App\Enums\MovementType;
use App\Enums\ProductType;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterMovement
{
    // $data['quantity'] is the units moved, except in an adjustment, where it is the counted stock.
    public function handle(User $editor, Product $product, array $data): InventoryMovement
    {
        return DB::transaction(function () use ($editor, $product, $data) {
            $current = Product::query()->with('category')->lockForUpdate()->findOrFail($product->id);
            $type = MovementType::from($data['type']);

            if (! $current->active) {
                throw ValidationException::withMessages(['type' => 'Activa el producto para registrar movimientos.']);
            }

            if ($type === MovementType::Sale && $current->type !== ProductType::Sale) {
                throw ValidationException::withMessages(['type' => 'Los insumos no se venden. Regístralo como uso interno.']);
            }

            if ($type === MovementType::InternalUse && $current->type !== ProductType::Supply) {
                throw ValidationException::withMessages(['type' => 'Los productos de venta no tienen uso interno. Si se dañó o se regaló, regístralo como ajuste.']);
            }

            $delta = $this->delta($type, (int) $data['quantity'], $current->stock);
            if ($current->stock + $delta < 0) {
                throw ValidationException::withMessages(['quantity' => "Solo hay {$current->stock} unidades disponibles."]);
            }

            if ($type === MovementType::Entry) {
                $current->purchase_price = (int) $data['unit_cost'];
            }

            $current->stock += $delta;
            $current->save();

            return InventoryMovement::query()->create([
                'product_id' => $current->id,
                'product_category_id' => $current->product_category_id,
                'created_by' => $editor->id,
                'type' => $type,
                'quantity' => $delta,
                'unit_cost' => $current->purchase_price,
                'unit_price' => $type === MovementType::Sale ? $current->sale_price : null,
                'stock_after' => $current->stock,
                'product_snapshot' => $current->snapshot(),
                'reason' => $data['reason'],
                'moved_on' => $data['moved_on'],
            ])->setRelation('product', $current);
        });
    }

    private function delta(MovementType $type, int $quantity, int $stock): int
    {
        $delta = match ($type) {
            MovementType::Entry => $quantity,
            MovementType::Sale, MovementType::InternalUse => -$quantity,
            MovementType::Adjustment => $quantity - $stock,
        };

        if ($delta === 0) {
            throw ValidationException::withMessages(['quantity' => 'La cantidad contada es igual a la disponible: no hay nada que ajustar.']);
        }

        return $delta;
    }
}
