<?php

namespace Tests\Feature\Api\Webhooks;

use App\Actions\WhatsApp\HandOffToStaff;
use App\Models\Category;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WhatsAppClarifyTest extends TestCase
{
    use RefreshDatabase;

    private const CLAUDE_URL = 'https://api.anthropic.com/v1/messages';

    private const META_URL = 'https://graph.facebook.com/v25.0/100000000001/messages';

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

        $this->service('Corte de flequillo', 15000);
        $this->service('Corte de flequillo para bebé', 15000);

        Http::preventStrayRequests();
    }

    public function test_an_exact_service_name_quotes_only_that_service(): void
    {
        $this->fakeClaude([$this->priceCall('Corte de flequillo'), $this->text('El servicio {{service}} cuesta {{price}}.')]);

        $this->customer('¿Cuánto vale el corte de flequillo?')->assertNoContent(200);
        $this->work();

        $this->assertSentBody('El servicio Corte de flequillo cuesta $15.000 COP.');
    }

    public function test_a_partial_name_lists_each_matching_service_with_its_price(): void
    {
        $this->fakeClaude([$this->priceCall('flequillo')]);

        $this->customer('¿Cuánto vale el flequillo?')->assertNoContent(200);
        $this->work();

        $this->assertSentBody("Encontré varios servicios:\n• Corte de flequillo: \$15.000 COP\n• Corte de flequillo para bebé: \$15.000 COP");
    }

    public function test_a_full_list_invites_the_customer_to_name_another_service(): void
    {
        $this->service('Corte bob', 35000);
        $this->service('Corte clásico', 30000);
        $this->service('Corte en capas', 35000);
        $this->fakeClaude([$this->priceCall('corte')]);

        $this->customer('¿Cuánto vale el corte?')->assertNoContent(200);
        $this->work();

        $this->assertSentBody("Encontré varios servicios:\n• Corte bob: \$35.000 COP\n• Corte clásico: \$30.000 COP"
            ."\n• Corte de flequillo: \$15.000 COP\n• Corte de flequillo para bebé: \$15.000 COP\n• Corte en capas: \$35.000 COP"
            ."\n\nSi no está el que buscas, dime su nombre.");
    }

    public function test_no_match_offers_the_visible_categories(): void
    {
        $girls = Category::forceCreate(['name' => 'Niñas', 'slug' => 'ninas', 'active' => true]);
        $this->service('Trenza niña', 40000)->forceFill(['category_id' => $girls->id])->save();
        $this->fakeClaude([$this->priceCall('corte de niño')]);

        $this->customer('cuanto bale el corte de niño')->assertNoContent(200);
        $this->work();

        $this->assertSentBody("No encontré ese servicio.\n\nEstas son nuestras categorías:\n• Niñas\n\n¿Cuál quieres ver?");
    }

    public function test_a_shortened_query_uses_the_full_name_the_customer_wrote(): void
    {
        $this->service('Primer corte', 35000);
        $this->fakeClaude([$this->priceCall('corte'), $this->text('El servicio {{service}} cuesta {{price}}.')]);

        $this->customer('Quiero informacion del primer corte')->assertNoContent(200);
        $this->work();

        $this->assertSentBody('El servicio Primer corte cuesta $35.000 COP.');
    }

    public function test_the_longest_name_in_the_message_wins(): void
    {
        $this->fakeClaude([$this->priceCall('flequillo'), $this->text('El servicio {{service}} cuesta {{price}}.')]);

        $this->customer('¿Cuánto vale el corte de flequillo para bebé?')->assertNoContent(200);
        $this->work();

        $this->assertSentBody('El servicio Corte de flequillo para bebé cuesta $15.000 COP.');
    }

    public function test_two_named_services_keep_the_list(): void
    {
        $this->service('Primer corte', 35000);
        $this->service('Corte bob', 35000);
        $this->fakeClaude([$this->priceCall('corte')]);

        $this->customer('¿Cuánto valen el corte bob y el primer corte?')->assertNoContent(200);
        $this->work();

        $this->assertSentBody("Encontré varios servicios:\n• Corte bob: \$35.000 COP\n• Corte de flequillo: \$15.000 COP"
            ."\n• Corte de flequillo para bebé: \$15.000 COP\n• Primer corte: \$35.000 COP");
    }

    #[DataProvider('greetingTimes')]
    public function test_a_greeting_gets_a_warm_welcome_for_the_time_of_day(string $time, string $greeting): void
    {
        $this->travelTo(Carbon::parse("2027-01-04 {$time}", 'America/Bogota'));
        $this->fakeClaude([$this->text('GREETING')]);

        $this->customer('Hola buenas tardes')->assertNoContent(200);
        $this->work();

        $this->assertSentBody("¡Hola, {$greeting}! 👋 Qué bueno tenerte en Kortesitos Kids.\n"
            ."Te cuento precios, servicios, horarios y dónde estamos, y te ayudo a reservar. ¿En qué te ayudo hoy?\n"
            .'Si prefieres hablar con una persona, escribe «quiero hablar con alguien».');
    }

    public static function greetingTimes(): array
    {
        return [
            'mañana' => ['09:00', 'buenos días'],
            'tarde' => ['15:00', 'buenas tardes'],
            'noche' => ['20:00', 'buenas noches'],
        ];
    }

    public function test_thanks_get_a_short_reply_instead_of_the_welcome(): void
    {
        $this->fakeClaude([$this->text('THANKS')]);

        $this->customer('gracias')->assertNoContent(200);
        $this->work();

        $this->assertSentBody('¡Con gusto! 😊 Si necesitas algo más, aquí estoy.');
    }

    public function test_the_help_text_mentions_bookings_and_how_to_reach_a_person(): void
    {
        $this->fakeClaude([$this->text('GENERAL_HELP')]);

        $this->customer('¿Tienen parqueadero?')->assertNoContent(200);
        $this->work();

        $this->assertSentBody('Puedo ayudarte con los servicios, los precios, la ubicación, los horarios y las reservas de Kortesitos Kids.'
            ." ¿Qué quieres consultar?\nSi prefieres hablar con una persona, escribe «quiero hablar con alguien».");
        $this->assertTrue(HandOffToStaff::requested('quiero hablar con alguien'));
    }

    private function fakeClaude(array $responses): void
    {
        $sequence = Http::sequence();
        foreach ($responses as $response) {
            $sequence->push($response);
        }

        Http::fake([
            self::CLAUDE_URL.'/count_tokens' => Http::response(['input_tokens' => 1000]),
            self::CLAUDE_URL => $sequence,
            self::META_URL => Http::response(['messages' => [['id' => 'wamid.reply']]]),
        ]);
    }

    private function priceCall(string $query): array
    {
        return [
            'stop_reason' => 'tool_use',
            'content' => [['type' => 'tool_use', 'id' => 'toolu_price', 'name' => 'search_service_price', 'input' => ['query' => $query]]],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 40],
        ];
    }

    private function text(string $text): array
    {
        return [
            'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $text]],
            'usage' => ['input_tokens' => 1000, 'output_tokens' => 20],
        ];
    }

    private function assertSentBody(string $body): void
    {
        Http::assertSent(fn (Request $request): bool => $request->url() === self::META_URL
            && data_get($request->data(), 'text.body') === $body);
    }

    private function work(): void
    {
        $this->artisan('queue:work', ['connection' => 'whatsapp', '--once' => true, '--sleep' => 0])->assertSuccessful();
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function service(string $name, int $price): Service
    {
        return Service::forceCreate([
            'name' => $name,
            'reference' => 'SRV-'.Str::upper(Str::random(8)),
            'slug' => Str::slug($name),
            'price' => $price,
            'duration_min' => 30,
            'active' => true,
        ]);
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
