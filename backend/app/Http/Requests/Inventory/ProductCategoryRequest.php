<?php

namespace App\Http\Requests\Inventory;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class ProductCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:50', $this->uniqueName(...)],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Escribe el nombre de la categoría.',
            'name.string' => 'Escribe el nombre de la categoría.',
            'name.max' => 'El nombre de la categoría puede tener hasta 50 caracteres.',
            'active' => 'Elige si la categoría está visible u oculta.',
        ];
    }

    private function uniqueName(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = DB::table('product_categories')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($value))])
            ->when($this->route('productCategory'), fn ($query, $category) => $query->where('id', '<>', $category->id))
            ->exists();

        if ($taken) {
            $fail('Ya existe una categoría de inventario con ese nombre.');
        }
    }
}
