<?php

namespace App\Actions\WhatsApp;

use App\Models\Business;
use App\Models\Service;

class RunBotTool
{
    public const SERVICE_PRICE = 'search_service_price';

    public const BUSINESS_INFO = 'get_business_info';

    public function definitions(): array
    {
        $definitions = [];

        foreach ($this->tools() as $name => $tool) {
            $field = $tool['field'];
            $definitions[] = [
                'name' => $name,
                'description' => $tool['description'],
                'input_schema' => [
                    'type' => 'object',
                    'properties' => [$field => $tool['schema']],
                    'required' => [$field],
                    'additionalProperties' => false,
                ],
            ];
        }

        return $definitions;
    }

    public function handle(mixed $name, mixed $input): ?array
    {
        $tool = is_string($name) ? ($this->tools()[$name] ?? null) : null;
        if ($tool === null || ! is_array($input) || array_keys($input) !== [$tool['field']]) {
            return null;
        }

        $value = $input[$tool['field']];
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);
        $schema = $tool['schema'];
        $valid = isset($schema['enum'])
            ? in_array($value, $schema['enum'], true)
            : mb_strlen($value) >= $schema['minLength'] && mb_strlen($value) <= $schema['maxLength'];

        return $valid ? $tool['run']($value) : null;
    }

    private function tools(): array
    {
        return [
            self::SERVICE_PRICE => [
                'field' => 'query',
                'description' => 'Busca un servicio público por nombre o referencia y devuelve su precio vigente en COP.',
                'schema' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 120],
                'run' => $this->searchServicePrice(...),
            ],
            self::BUSINESS_INFO => [
                'field' => 'topic',
                'description' => 'Consulta la dirección y el mapa (location), el horario general (hours) o el horario de hoy en Bogotá (today_hours).',
                'schema' => ['type' => 'string', 'enum' => ['location', 'hours', 'today_hours']],
                'run' => $this->businessInfo(...),
            ],
        ];
    }

    private function searchServicePrice(string $query): array
    {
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

    private function businessInfo(string $topic): array
    {
        $business = Business::query()->where('is_visible', true)->first();
        if ($business === null) {
            return [];
        }

        return match ($topic) {
            'location' => $this->location($business),
            'today_hours' => BusinessHours::today((string) $business->hours),
            'hours' => ['hours' => trim((string) $business->hours)],
        };
    }

    private function location(Business $business): array
    {
        $address = trim((string) $business->address);
        $destination = $business->latitude !== null && $business->longitude !== null
            ? "{$business->latitude},{$business->longitude}"
            : $address;

        $parameters = ['api' => 1, 'destination' => $destination];
        if (filled($business->google_place_id)) {
            $parameters['destination_place_id'] = $business->google_place_id;
        }

        return [
            'address' => $address,
            'maps_url' => $destination === '' ? null : 'https://www.google.com/maps/dir/?'.http_build_query($parameters, '', '&', PHP_QUERY_RFC3986),
        ];
    }
}
