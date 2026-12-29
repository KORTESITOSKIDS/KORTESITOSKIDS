<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Actions\Inventory\RegisterMovement;
use App\Actions\Inventory\ReverseMovement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\MovementFilterRequest;
use App\Http\Requests\Inventory\MovementRequest;
use App\Http\Requests\Inventory\ReversalRequest;
use App\Http\Resources\InventoryMovementResource;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class MovementController extends Controller
{
    private const RELATIONS = ['reversal', 'reversedMovement'];

    // The whole inventory, by the day each movement happened.
    public function index(MovementFilterRequest $request): JsonResponse
    {
        return $this->page($request, InventoryMovement::query()->latest('moved_on'));
    }

    // One product, in the order it was registered, so the remaining stock reads in sequence.
    public function product(MovementFilterRequest $request, Product $product): JsonResponse
    {
        return $this->page($request, InventoryMovement::query()->whereBelongsTo($product));
    }

    // Who has registered movements, for the person-in-charge filter.
    public function authors(): JsonResponse
    {
        $authors = User::query()
            ->whereIn('id', InventoryMovement::query()->select('created_by')->whereNotNull('created_by'))
            ->orderByRaw('LOWER(name)')->orderBy('id')
            ->get(['id', 'name', 'avatar']);

        return ApiResponse::success($authors->map->only(['id', 'name', 'avatar'])->values());
    }

    private function page(MovementFilterRequest $request, Builder $query): JsonResponse
    {
        $movements = $request->apply($query)->with(self::RELATIONS)
            ->latest('created_at')->orderByDesc('id')->paginate(10);

        return ApiResponse::success(InventoryMovementResource::collection($movements->getCollection()), meta: [
            'page' => $movements->currentPage(),
            'per_page' => $movements->perPage(),
            'total' => $movements->total(),
        ]);
    }

    public function store(MovementRequest $request, Product $product, RegisterMovement $register): JsonResponse
    {
        $movement = $register->handle($request->user(), $product, $request->validated());

        // A repeated receipt answers with the movement it already saved.
        return $movement->wasRecentlyCreated
            ? ApiResponse::success($this->result($movement), 'Movimiento registrado.', 201)
            : ApiResponse::success($this->result($movement), 'Este movimiento ya estaba registrado.');
    }

    public function reverse(ReversalRequest $request, InventoryMovement $movement, ReverseMovement $reverse): JsonResponse
    {
        $reversal = $reverse->handle($request->user(), $movement, $request->validated('reason'));
        // A reversed purchase can bring back the price it replaced: the notice says so.
        $message = $reversal->product->wasChanged('purchase_price')
            ? 'Movimiento anulado. El precio de compra volvió a $ '.number_format($reversal->product->purchase_price, 0, ',', '.').'.'
            : 'Movimiento anulado.';

        return ApiResponse::success($this->result($reversal), $message, 201);
    }

    // The product comes back too, so the screen updates its stock without asking again.
    private function result(InventoryMovement $movement): array
    {
        return [
            'movement' => new InventoryMovementResource($movement->load(self::RELATIONS)),
            'product' => new ProductResource($movement->product->load('category', 'editor:id,name')),
        ];
    }
}
