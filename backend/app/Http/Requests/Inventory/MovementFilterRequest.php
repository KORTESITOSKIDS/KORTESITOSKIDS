<?php

namespace App\Http\Requests\Inventory;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Filters of a movement list. Everything is optional and the answer keeps its pages.
class MovementFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'required', 'integer', 'between:1,2147483647'],
            'movement_id' => ['sometimes', 'required', 'uuid'],
            'product' => ['sometimes', 'required', 'string', 'regex:/^PRD-\d{8}$/i'],
            'author' => ['sometimes', 'required', 'uuid'],
            'type' => ['sometimes', 'required', Rule::enum(MovementType::class)],
            'from' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'to' => array_values(array_filter(['sometimes', 'required', 'date_format:Y-m-d', $this->filled('from') ? 'after_or_equal:from' : null])),
        ];
    }

    // One message per filter, whatever rule fails; only the date order has its own.
    public function messages(): array
    {
        return [
            'page' => 'Elige una página válida.',
            'movement_id' => 'Escribe un serial completo y válido.',
            'product' => 'Elige un producto válido.',
            'author' => 'Elige un responsable válido.',
            'type' => 'Elige un tipo de movimiento válido.',
            'from' => 'Elige una fecha inicial válida.',
            'to' => 'Elige una fecha final válida.',
            'to.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
        ];
    }

    public function apply(Builder $query): Builder
    {
        $filters = $this->validated();

        return $query
            // The serial of a movement is its UUID.
            ->when($filters['movement_id'] ?? null, fn (Builder $query, string $id) => $query->whereKey(strtolower($id)))
            ->when($filters['product'] ?? null, fn (Builder $query, string $sku) => $query->whereHas('product', fn (Builder $product) => $product->where('sku', strtoupper($sku))))
            ->when($filters['author'] ?? null, fn (Builder $query, string $author) => $query->where('created_by', strtolower($author)))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['from'] ?? null, fn (Builder $query, string $day) => $query->where('moved_on', '>=', $day))
            ->when($filters['to'] ?? null, fn (Builder $query, string $day) => $query->where('moved_on', '<=', $day));
    }
}
