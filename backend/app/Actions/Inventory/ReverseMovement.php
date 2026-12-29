<?php

namespace App\Actions\Inventory;

use App\Enums\MovementType;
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
                $restored = $original->type === MovementType::Entry ? $this->priceBeforePurchase($original, $product) : null;
                if ($restored !== null && $restored !== $product->purchase_price) {
                    $product->purchase_price = $restored;
                    // Like a purchase: an edit form opened before must reload.
                    $product->version++;
                }
                $product->save();

                return InventoryMovement::record($product, $editor, [
                    // Undoes the sale in the category it was counted in.
                    'product_category_id' => $original->product_category_id,
                    'type' => $original->type,
                    'quantity' => -$original->quantity,
                    'unit_cost' => $original->unit_cost,
                    'unit_price' => $original->unit_price,
                    'stock_after' => $product->stock,
                    'reason' => Str::limit('Anulación: '.$reason, 255, ''),
                    'moved_on' => $original->moved_on->toDateString(),
                ], $original)->setRelation('product', $product->load('category'));
            });
        } catch (UniqueConstraintViolationException) {
            throw new ApiException(409, 'Este movimiento ya fue anulado.');
        }
    }

    // The price this purchase replaced, while it still sets the current price; null keeps the price.
    private function priceBeforePurchase(InventoryMovement $purchase, Product $product): ?int
    {
        // The price was edited after this purchase: that edit stands.
        if ($product->purchase_price !== $purchase->unit_cost) {
            return null;
        }

        $purchases = InventoryMovement::query()
            ->where('product_id', $product->id)
            ->where('type', MovementType::Entry)
            ->whereNull('reverses_id')
            ->withExists('reversal')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $position = $purchases->search(fn (InventoryMovement $row) => $row->id === $purchase->id);

        // A later purchase that still stands sets the current price.
        if ($position === false || $purchases->slice($position + 1)->contains(fn (InventoryMovement $row) => ! $row->reversal_exists)) {
            return null;
        }

        $price = $purchase->snapshot['movement']['purchase_price_before'] ?? null;
        // A reversed purchase right before it does not count either: go back to the price it replaced.
        foreach ($purchases->take($position)->reverse() as $earlier) {
            $replaced = $earlier->snapshot['movement']['purchase_price_before'] ?? null;
            if ($price === null || $replaced === null || ! $earlier->reversal_exists || $earlier->unit_cost !== $price) {
                break;
            }
            $price = $replaced;
        }

        return $price;
    }
}
