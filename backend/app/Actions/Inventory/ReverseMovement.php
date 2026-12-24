<?php

namespace App\Actions\Inventory;

use App\Exceptions\ApiException;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReverseMovement
{
    // Adds a mirror row with the same type, prices and day, so stock and the monthly report both go back.
    public function handle(User $editor, InventoryMovement $movement, string $reason): InventoryMovement
    {
        try {
            return DB::transaction(function () use ($editor, $movement, $reason) {
                $product = Product::query()->lockForUpdate()->findOrFail($movement->product_id);
                $original = InventoryMovement::query()->withExists('reversal')->findOrFail($movement->id);

                if ($original->reverses_id !== null) {
                    throw ValidationException::withMessages(['movement' => 'Una anulación no se puede anular. Registra el movimiento correcto.']);
                }

                if ($original->reversal_exists) {
                    throw new ApiException(409, 'Este movimiento ya fue anulado.');
                }

                if ($product->stock - $original->quantity < 0) {
                    throw ValidationException::withMessages(['movement' => "No se puede anular: solo quedan {$product->stock} unidades."]);
                }

                $product->stock -= $original->quantity;
                $product->save();

                return InventoryMovement::query()->create([
                    'product_id' => $product->id,
                    // Undoes the sale in the category it was counted in.
                    'product_category_id' => $original->product_category_id,
                    'created_by' => $editor->id,
                    'reverses_id' => $original->id,
                    'type' => $original->type,
                    'quantity' => -$original->quantity,
                    'unit_cost' => $original->unit_cost,
                    'unit_price' => $original->unit_price,
                    'stock_after' => $product->stock,
                    'product_snapshot' => $original->product_snapshot,
                    'reason' => Str::limit('Anulación: '.$reason, 255, ''),
                    'moved_on' => $original->moved_on->toDateString(),
                ])->setRelation('product', $product->load('category'));
            });
        } catch (UniqueConstraintViolationException) {
            throw new ApiException(409, 'Este movimiento ya fue anulado.');
        }
    }
}
