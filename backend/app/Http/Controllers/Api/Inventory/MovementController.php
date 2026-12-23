<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Actions\Inventory\RegisterMovement;
use App\Actions\Inventory\ReverseMovement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\MovementRequest;
use App\Http\Requests\Inventory\ReversalRequest;
use App\Http\Resources\InventoryMovementResource;
use App\Http\Resources\ProductResource;
use App\Http\Responses\ApiResponse;
use App\Models\InventoryMovement;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MovementController extends Controller
{
    private const RELATIONS = ['author:id,name', 'reversal.author:id,name', 'reversedMovement'];

    // The whole inventory, by the day each movement happened.
    public function index(Request $request): JsonResponse
    {
        return $this->page($request, InventoryMovement::query()->latest('moved_on'));
    }

    // One product, in the order it was registered, so the remaining stock reads in sequence.
    public function product(Request $request, Product $product): JsonResponse
    {
        return $this->page($request, InventoryMovement::query()->whereBelongsTo($product));
    }

    private function page(Request $request, Builder $query): JsonResponse
    {
        $filters = $request->validate([
            'page' => ['sometimes', 'required', 'integer', 'between:1,2147483647'],
            'movement_id' => ['sometimes', 'required', 'uuid'],
        ]);

        if (isset($filters['movement_id'])) {
            $query->whereKey(strtolower($filters['movement_id']));
        }
        $movements = $query->with(self::RELATIONS)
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

        return ApiResponse::success($this->result($movement), 'Movimiento registrado.', 201);
    }

    public function reverse(ReversalRequest $request, InventoryMovement $movement, ReverseMovement $reverse): JsonResponse
    {
        $reversal = $reverse->handle($request->user(), $movement, $request->validated('reason'));

        return ApiResponse::success($this->result($reversal), 'Movimiento anulado.', 201);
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
