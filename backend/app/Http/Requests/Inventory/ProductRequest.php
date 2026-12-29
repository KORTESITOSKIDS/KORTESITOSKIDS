<?php

namespace App\Http\Requests\Inventory;

use App\Enums\ProductType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    private const MAX_PRICE = 2147483647;

    private const MAX_UNITS = 1000000;

    public function rules(): array
    {
        $integer = $this->isJson() ? 'integer:strict' : 'integer';
        $creating = $this->route('product') === null;

        return [
            'name' => ['bail', 'required', 'string', 'max:100', $this->uniqueName(...)],
            'type' => ['required', Rule::enum(ProductType::class)],
            'category' => ['bail', $creating ? 'required' : 'present', 'nullable', 'string', Rule::exists('product_categories', 'slug')],
            'purchase_price' => ['bail', 'required', $integer, 'between:0,'.self::MAX_PRICE],
            'sale_price' => ['bail', Rule::requiredIf(fn () => $this->input('type') === ProductType::Sale->value), 'nullable', $integer, 'between:1,'.self::MAX_PRICE],
            'min_stock' => ['bail', 'required', $integer, 'between:0,'.self::MAX_UNITS],
            'active' => ['required', 'boolean'],
            'initial_stock' => [$creating ? 'sometimes' : 'prohibited', 'bail', 'nullable', $integer, 'between:0,'.self::MAX_UNITS],
            'expected_version' => $creating ? ['exclude'] : ['bail', 'required', $integer, 'between:1,2147483647'],
        ];
    }

    public function messages(): array
    {
        $price = '$ '.number_format(self::MAX_PRICE, 0, ',', '.');
        $units = number_format(self::MAX_UNITS, 0, ',', '.');

        return [
            'name.required' => 'Escribe el nombre del producto.',
            'name.string' => 'Escribe el nombre del producto.',
            'name.max' => 'El nombre del producto puede tener hasta 100 caracteres.',
            'type.required' => 'Elige si el producto es de venta o un insumo.',
            'type.enum' => 'Elige si el producto es de venta o un insumo.',
            'category.required' => 'Elige la categoría del producto.',
            'category.present' => 'Elige la categoría del producto.',
            'category.string' => 'Elige una categoría válida.',
            'category.exists' => 'La categoría seleccionada ya no existe.',
            'purchase_price.required' => 'Escribe el precio de compra.',
            'purchase_price.integer' => 'Escribe el precio de compra en pesos enteros.',
            'purchase_price.between' => "Escribe un precio de compra entre $ 0 y {$price}.",
            'sale_price.required' => 'Escribe el precio de venta.',
            'sale_price.integer' => 'Escribe el precio de venta en pesos enteros.',
            'sale_price.between' => "Escribe un precio de venta entre $ 1 y {$price}.",
            'min_stock.required' => 'Escribe la cantidad mínima.',
            'min_stock.integer' => 'La cantidad mínima va en unidades enteras.',
            'min_stock.between' => "Escribe una cantidad mínima entre 0 y {$units} unidades.",
            'active' => 'Elige si el producto está activo o retirado.',
            'initial_stock.integer' => 'La cantidad inicial va en unidades enteras.',
            'initial_stock.between' => "Escribe una cantidad disponible entre 0 y {$units} unidades.",
            'initial_stock.prohibited' => 'La cantidad disponible solo cambia con movimientos.',
            'expected_version.required' => 'Recarga la página para consultar la versión del producto.',
            'expected_version.integer' => 'La versión del producto no es válida.',
            'expected_version.between' => 'La versión del producto no es válida.',
        ];
    }

    private function uniqueName(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = DB::table('products')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($value))])
            ->when($this->route('product'), fn ($query, $product) => $query->where('id', '<>', $product->id))
            ->exists();

        if ($taken) {
            $fail('Ya existe un producto con ese nombre.');
        }
    }
}
