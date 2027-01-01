<?php

namespace Tests\Feature\Api\Webhooks;

use App\Actions\WhatsApp\RunBotTool;
use App\Models\Business;
use App\Models\Category;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class WhatsAppCategoryTest extends TestCase
{
    use RefreshDatabase;

    private const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';

    private const COUNT_URL = self::CLAUDE_URL.'/count_tokens';

    private const META_URL = 'https://graph.facebook.com/v25.0/100000000001/messages';

    private const MAPS_URL = 'https://www.google.com/maps/dir/?api=1&destination=3.4%2C-76.5';

    private Category $girls;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.whatsapp.pilot_enabled' => true,
            'services.whatsapp.test_recipients' => ['573000000001'],
            'services.whatsapp.phone_number_id' => '100000000001',
            'services.whatsapp.access_token' => 'pilot-test-access-token',
            'services.whatsapp.app_secret' => 'pilot-test-app-secret',
            'services.whatsapp.graph_version' => 'v25.0',
            'services.anthropic.whatsapp_pilot_enabled' => true,
            'services.anthropic.key' => 'pilot-test-claude-key',
            'services.anthropic.model' => 'claude-haiku-5-5',
            'services.anthropic.monthly_budget_usd' => '5',
        ]);

        Business::current()->update(['address' => 'Dirección de prueba', 'latitude' => 3.4, 'longitude' => -76.5, 'google_place_id' => null]);

        $this->girls = $this->category('Niñas');
        $this->service('Trenza niña', 40000, $this->girls);
        $this->service('Corte niña', 35000, $this->girls);
        $this->service('Color niña', 50000, $this->girls, active: false);
        $this->service('Corte bebé', 30000, $this->category('Bebés'));
        $this->service('Alisado', 90000, $this->category('Oculta', active: false));
        $this->service('Uñas', 20000, $this->category('Vacía'), active: false);

        Http::preventStrayRequests();
    }

    public function test_a_category_question_lists_its_visible_services_with_prices(): void
    {
        $this->fakeClaude($this->toolUse([$this->categoryCall('ninas')]));

        $this->customer('¿Qué tienen para niñas?')->assertNoContent(200);
        $this->work();

        Http::assertSent(fn (Request $request): bool => $request->url() === self::CLAUDE_URL
            && array_column($request['tools'], 'name') === ['search_service_price', 'get_business_info', 'get_booking_link', 'list_category_services']
            && data_get($request['tools'], '3.input_schema.properties.category.enum') === ['ninas', 'bebes']);
        $this->assertTextSent("En Niñas tenemos:\n• Corte niña: \$35.000 COP\n• Trenza niña: \$40.000 COP");
    }

    public function test_only_visible_categories_can_be_requested(): void
    {
        $tool = app(RunBotTool::class);

        $this->assertNull($tool->handle('list_category_services', ['category' => 'oculta']));
        $this->assertNull($tool->handle('list_category_services', ['category' => 'vacia']));
        $this->assertNull($tool->handle('list_category_services', ['category' => 'ninas', 'include' => 'all']));
        $this->assertSame(['Niñas', 'Bebés'], $tool->categoryNames());

        $this->fakeClaude($this->toolUse([$this->categoryCall('oculta')]));

        $this->customer('¿Qué alisados tienen?')->assertNoContent(200);
        $this->work();

        $this->assertTextSent('Ahora mismo no pude consultar el catálogo. Inténtalo de nuevo en un momento.');
        Http::assertNotSent(fn (Request $request): bool => $request->url() === self::META_URL
            && str_contains((string) data_get($request->data(), 'text.body'), 'Alisado'));
    }

    public function test_asking_what_services_exist_lists_the_categories_in_the_website_order(): void
    {
        $this->fakeClaude([
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => 'CATEGORIES']],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 5],
        ]);

        $this->customer('¿Qué servicios tienen?')->assertNoContent(200);
        $this->work();

        $this->assertTextSent("Estas son nuestras categorías:\n• Niñas\n• Bebés\n\n¿Cuál quieres ver?");
    }

    public function test_a_large_category_shows_ten_services_and_how_many_more(): void
    {
        foreach (range(1, 10) as $number) {
            $this->service(sprintf('Peinado %02d', $number), 25000, $this->girls);
        }
        $this->fakeClaude($this->toolUse([$this->categoryCall('ninas')]));

        $this->customer('¿Qué tienen para niñas?')->assertNoContent(200);
        $this->work();

        $lines = array_map(fn (int $number): string => sprintf('• Peinado %02d: $25.000 COP', $number), range(1, 9));
        $this->assertTextSent("En Niñas tenemos:\n• Corte niña: \$35.000 COP\n".implode("\n", $lines)
            ."\n\nY 2 más. Pregúntame por el que te interese.");
    }

    public function test_a_category_and_location_question_arrives_in_one_message_with_the_button(): void
    {
        $this->fakeClaude($this->toolUse([
            $this->categoryCall('bebes'),
            ['type' => 'tool_use', 'id' => 'toolu_business', 'name' => 'get_business_info', 'input' => ['topic' => 'location']],
        ]));

        $this->customer('¿Qué tienen para bebés y dónde están?')->assertNoContent(200);
        $this->work();

        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'type') === 'interactive'
            && data_get($request->data(), 'interactive.body.text') === "En Bebés tenemos:\n• Corte bebé: \$30.000 COP\n\nEstamos en Dirección de prueba."
            && data_get($request->data(), 'interactive.action.parameters.url') === self::MAPS_URL);
        Http::assertSentCount(3);
    }

    private function category(string $name, bool $active = true): Category
    {
        return Category::forceCreate(['name' => $name, 'slug' => Str::slug($name), 'active' => $active]);
    }

    private function service(string $name, int $price, Category $category, bool $active = true): Service
    {
        return Service::forceCreate([
            'category_id' => $category->id,
            'name' => $name,
            'reference' => 'SRV-'.Str::upper(Str::random(8)),
            'slug' => Str::slug($name),
            'price' => $price,
            'duration_min' => 30,
            'active' => $active,
        ]);
    }

    private function categoryCall(string $slug): array
    {
        return ['type' => 'tool_use', 'id' => "toolu_{$slug}", 'name' => 'list_category_services', 'input' => ['category' => $slug]];
    }

    private function toolUse(array $calls): array
    {
        return ['stop_reason' => 'tool_use', 'content' => $calls, 'usage' => ['input_tokens' => 1000, 'output_tokens' => 40]];
    }

    private function fakeClaude(array $response): void
    {
        Http::fake([
            self::COUNT_URL => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => Http::response($response),
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]]),
        ]);
    }

    private function assertTextSent(string $text): void
    {
        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'type') === 'text'
            && data_get($request->data(), 'text.body') === $text);
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['connection' => 'whatsapp', '--once' => true, '--sleep' => 0])->assertSuccessful();
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function customer(string $text): TestResponse
    {
        $body = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [['changes' => [[
                'field' => 'messages',
                'value' => [
                    'metadata' => ['phone_number_id' => '100000000001'],
                    'messages' => [[
                        'from' => '573000000001',
                        'id' => 'wamid.question',
                        'timestamp' => '1798502400',
                        'type' => 'text',
                        'text' => ['body' => $text],
                    ]],
                ],
            ]]]],
        ], JSON_THROW_ON_ERROR);

        return $this->call('POST', '/api/webhooks/whatsapp', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, 'pilot-test-app-secret'),
        ], content: $body);
    }
}
