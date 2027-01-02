<?php

namespace App\Actions\WhatsApp;

use App\Models\Business;
use App\Models\Category;
use App\Models\Service;
use Illuminate\Database\Eloquent\Collection;

class RunBotTool
{
    public const SERVICE_PRICE = 'search_service_price';

    public const BUSINESS_INFO = 'get_business_info';

    public const CATEGORY_SERVICES = 'list_category_services';

    public const BOOKING_LINK = 'get_booking_link';

    public const SEARCH_LIMIT = 5;

    private const CATEGORY_SERVICE_LIMIT = 10;

    /** @return list<string> */
    public function categoryNames(): array
    {
        return Category::query()->publiclyVisible()->ordered()->pluck('name')->all();
    }

    public function bookingUrl(?string $serviceSlug = null): ?string
    {
        $website = rtrim((string) config('app.frontend_url'), '/');
        if (! str_starts_with($website, 'https://')) {
            return null;
        }

        return $website.'/book'.($serviceSlug === null ? '' : '?'.http_build_query(['service' => $serviceSlug], '', '&', PHP_QUERY_RFC3986));
    }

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

    public function handle(mixed $name, mixed $input, string $message = ''): ?array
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

        return $valid ? $tool['run']($value, $message) : null;
    }

    private function tools(): array
    {
        $tools = [
            self::SERVICE_PRICE => [
                'field' => 'query',
                'description' => 'Busca un servicio público por nombre o referencia y devuelve su precio vigente en COP, su duración y su descripción.',
                'schema' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 120],
                'run' => $this->searchServicePrice(...),
            ],
            self::BUSINESS_INFO => [
                'field' => 'topic',
                'description' => 'Consulta la dirección y el mapa (location), el horario general (hours), el horario de hoy en Bogotá (today_hours), '
                    .'el teléfono y las redes sociales (contact) o la presentación del local (about).',
                'schema' => ['type' => 'string', 'enum' => ['location', 'hours', 'today_hours', 'contact', 'about']],
                'run' => $this->businessInfo(...),
            ],
            self::BOOKING_LINK => [
                'field' => 'service',
                'description' => 'Busca un servicio público por nombre o referencia para reservarlo y devuelve su precio y su enlace de reserva.',
                'schema' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 120],
                'run' => $this->bookingLink(...),
            ],
        ];

        $categories = Category::query()->publiclyVisible()->ordered()->pluck('name', 'slug');
        if ($categories->isNotEmpty()) {
            $tools[self::CATEGORY_SERVICES] = [
                'field' => 'category',
                'description' => 'Lista los servicios públicos de una categoría con su precio vigente en COP. Categorías: '
                    .$categories->map(fn (string $name, string $slug): string => "{$slug} ({$name})")->implode(', ').'.',
                'schema' => ['type' => 'string', 'enum' => $categories->keys()->all()],
                'run' => $this->categoryServices(...),
            ];
        }

        return $tools;
    }

    private function categoryServices(string $slug): array
    {
        $category = Category::query()->publiclyVisible()->where('slug', $slug)->first(['id', 'name']);
        if ($category === null) {
            return [];
        }

        $services = Service::query()->where('category_id', $category->id)->filtered(['status' => 'visible']);

        return [
            'category' => $category->name,
            'total' => (clone $services)->count(),
            'services' => $services->alphabetical()
                ->limit(self::CATEGORY_SERVICE_LIMIT)
                ->get(['name', 'price'])
                ->map(fn (Service $service): array => [
                    'name' => $service->name,
                    'price' => $service->price,
                    'currency' => 'COP',
                ])
                ->all(),
        ];
    }

    private function bookingLink(string $query, string $message): array
    {
        $services = $this->matchingServices($query, ['name', 'price', 'slug'], $message);

        return [
            'booking_url' => $this->bookingUrl(),
            'services' => $services->map(fn (Service $service): array => [
                'name' => $service->name,
                'price' => $service->price,
                'currency' => 'COP',
                'booking_url' => $this->bookingUrl($service->slug),
            ])->all(),
        ];
    }

    private function searchServicePrice(string $query, string $message): array
    {
        return $this->matchingServices($query, ['name', 'price', 'duration_min', 'description'], $message)
            ->map(fn (Service $service): array => [
                'name' => $service->name,
                'price' => $service->price,
                'currency' => 'COP',
                'price_text' => BotReplies::price($service->price),
                'duration' => $this->duration($service->duration_min),
                'description' => trim((string) $service->description),
            ])
            ->all();
    }

    /** An exact name wins over partial matches; a full name the customer wrote wins over a shortened query. */
    private function matchingServices(string $query, array $columns, string $message): Collection
    {
        $query = $this->fullNameInMessage($query, $message) ?? $query;
        $exact = Service::query()->filtered(['status' => 'visible'])
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($query)])
            ->get($columns);

        return $exact->count() === 1 ? $exact : Service::query()
            ->filtered(['status' => 'visible', 'search' => $query])
            ->alphabetical()
            ->limit(self::SEARCH_LIMIT)
            ->get($columns);
    }

    private function fullNameInMessage(string $query, string $message): ?string
    {
        $message = mb_strtolower($message);
        $names = Service::query()->filtered(['status' => 'visible'])->pluck('name')
            ->map(fn (string $name): string => mb_strtolower($name))
            ->filter(fn (string $name): bool => str_contains($name, mb_strtolower($query)) && str_contains($message, $name));
        $full = $names->reject(fn (string $name): bool => $names->contains(fn (string $other): bool => $other !== $name && str_contains($other, $name)));

        return $full->count() === 1 ? $full->first() : null;
    }

    private function businessInfo(string $topic): array
    {
        $business = Business::query()->where('is_visible', true)->first();
        if ($business === null) {
            return [];
        }

        return match ($topic) {
            'contact' => $this->contact($business),
            'about' => ['description' => trim((string) $business->description)],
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

    private function contact(Business $business): array
    {
        return array_filter([
            'phone' => trim((string) $business->phone),
            'instagram_url' => trim((string) $business->instagram_url),
            'tiktok_url' => trim((string) $business->tiktok_url),
            'facebook_url' => trim((string) $business->facebook_url),
        ]);
    }

    private function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;
        $text = match ($hours) {
            0 => '',
            1 => '1 hora',
            default => "{$hours} horas",
        };

        return $rest === 0 ? $text : ($text === '' ? "{$rest} minutos" : "{$text} y {$rest} minutos");
    }
}
