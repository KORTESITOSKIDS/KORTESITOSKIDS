<?php

namespace App\Actions\Inventory;

use App\Enums\MovementType;
use App\Enums\ProductType;
use App\Exceptions\ApiException;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterMovement
{
    private const RECEIPT_USED = 'Esta ventana ya registró un movimiento. Revisa el historial antes de registrar otro.';

    // $data['quantity'] is the units moved, except in an adjustment, where it is the counted stock.
    public function handle(User $editor, Product $product, array $data): InventoryMovement
    {
        try {
            return DB::transaction(fn () => $this->register($editor, $product, $data));
        } catch (UniqueConstraintViolationException) {
            // The same receipt reached two products at once.
            throw new ApiException(409, self::RECEIPT_USED);
        }
    }

    private function register(User $editor, Product $product, array $data): InventoryMovement
    {
        $current = Product::query()->with('category')->lockForUpdate()->findOrFail($product->id);
        $type = MovementType::from($data['type']);

        // A retry after a lost answer brings the same receipt: the first save stands.
        $saved = InventoryMovement::query()->where('request_key', $data['request_key'])->first();
        if ($saved) {
            if (! $this->sameMovement($saved, $current, $type, $data)) {
                throw new ApiException(409, self::RECEIPT_USED);
            }

            return $saved->setRelation('product', $current);
        }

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

        $priceBefore = $current->purchase_price;
        if ($type === MovementType::Entry) {
            $current->purchase_price = (int) $data['unit_cost'];
        }
        // A new cost changes what the edit form shows; stock is not in that form.
        if ($current->isDirty('purchase_price')) {
            $current->version++;
        }

        $current->stock += $delta;
        $current->save();

        return InventoryMovement::record($current, $editor, [
            'product_category_id' => $current->product_category_id,
            'request_key' => $data['request_key'],
            'type' => $type,
            'quantity' => $delta,
            'unit_cost' => $current->purchase_price,
            'unit_price' => $type === MovementType::Sale ? $current->sale_price : null,
            'stock_after' => $current->stock,
            'reason' => $data['reason'],
            'moved_on' => $data['moved_on'],
        ], purchasePriceBefore: $type === MovementType::Entry ? $priceBefore : null)->setRelation('product', $current);
    }

    private function sameMovement(InventoryMovement $saved, Product $product, MovementType $type, array $data): bool
    {
        $units = $type === MovementType::Adjustment ? $saved->stock_after : abs($saved->quantity);

        return $saved->product_id === $product->id
            && $saved->type === $type
            && $units === (int) $data['quantity']
            && ($type !== MovementType::Entry || $saved->unit_cost === (int) $data['unit_cost'])
            && $saved->moved_on->toDateString() === $data['moved_on']
            && $saved->reason === $data['reason'];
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
