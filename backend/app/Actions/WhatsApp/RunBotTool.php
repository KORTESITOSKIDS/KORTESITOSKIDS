<?php

namespace App\Actions\WhatsApp;

use App\Models\Service;

class RunBotTool
{
    private const NAME = 'search_service_price';

    public function definition(): array
    {
        return [
            'name' => self::NAME,
            'description' => 'Busca en el catálogo público por el nombre o la referencia del servicio y devuelve su precio vigente en COP.',
            'input_schema' => [
                'type' => 'object',
                'properties' => ['query' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 120]],
                'required' => ['query'],
                'additionalProperties' => false,
            ],
        ];
    }

    public function handle(mixed $name, mixed $input): ?array
    {
        if ($name !== self::NAME || ! is_array($input) || array_keys($input) !== ['query'] || ! is_string($input['query'])) {
            return null;
        }

        $query = trim($input['query']);
        if (mb_strlen($query) < 2 || mb_strlen($query) > 120) {
            return null;
        }

        return Service::query()
            ->filtered(['status' => 'visible', 'search' => $query])
            ->alphabetical()
            ->limit(5)
            ->get(['name', 'price'])
            ->map(fn (Service $service): array => [
                'name' => $service->name,
                'price' => $service->price,
                'currency' => 'COP',
            ])
            ->all();
    }
}
