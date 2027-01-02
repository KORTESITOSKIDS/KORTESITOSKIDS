<?php

namespace App\Actions\WhatsApp;

use App\Exceptions\AiBudgetExhausted;
use App\Integrations\Anthropic\ClaudeClient;

class GenerateWhatsAppReply
{
    private const UNAVAILABLE = 'Ahora mismo no pude consultar el catálogo. Inténtalo de nuevo en un momento.';

    private const BOOKING_WITHOUT_LINK = 'Puedes reservar tu cita en nuestra página web.';

    private const DIRECTIONS_LABEL = 'Cómo llegar';

    private const BOOKING_LABEL = 'Reservar';

    private const MAX_TOOL_CALLS = 2;

    private const BUTTON_TEXT_LIMIT = 1024;

    public function __construct(private ClaudeClient $client, private RunBotTool $tool, private CheckBotAnswer $check) {}

    /**
     * @param  list<string>  $history
     * @return array{body: string, button_url: ?string, button_label: ?string, handoff: bool}
     */
    public function handle(string $body, array $history = []): array
    {
        try {
            return $this->generate($body, $history);
        } catch (AiBudgetExhausted) {
            return $this->reply((string) config('services.anthropic.budget_message'));
        }
    }

    /** @return array{body: string, button_url: ?string, button_label: ?string, handoff: bool} */
    private function generate(string $body, array $history): array
    {
        $messages = $this->conversation($body, $history);
        $tools = $this->tool->definitions();
        $first = $this->client->message(BotPrompt::SYSTEM, $messages, $tools);

        if ($first === null) {
            return $this->reply(self::UNAVAILABLE);
        }

        if (($first['stop_reason'] ?? null) === 'end_turn') {
            $text = data_get($first, 'content.0.text');
            if ($text === 'HANDOFF') {
                return ['body' => HandOffToStaff::MESSAGE, 'button_url' => null, 'button_label' => null, 'handoff' => true];
            }

            if ($text === 'BOOK' || $text === 'BOOKING_INFO') {
                $bookingUrl = $this->tool->bookingUrl();
                $invite = $text === 'BOOK' ? 'Puedes reservar tu cita aquí: eliges el servicio, el peluquero, el día y la hora.' : BotReplies::BOOKING_INFO;

                return $this->reply($bookingUrl === null ? self::BOOKING_WITHOUT_LINK : $invite, $bookingUrl, self::BOOKING_LABEL);
            }

            return $this->reply(match ($text) {
                'CLARIFY_SERVICE' => '¿Qué servicio quieres consultar? Puedes decirme su nombre o referencia.',
                'CLARIFY_BUSINESS' => '¿Quieres saber dónde estamos o conocer nuestros horarios?',
                'CATEGORIES' => $this->categoriesReply(),
                'GREETING' => BotReplies::greeting(),
                'THANKS' => BotReplies::THANKS,
                'DISCOUNTS' => BotReplies::DISCOUNTS,
                'NO_DATA' => BotReplies::NO_DATA,
                default => BotReplies::HELP,
            });
        }

        if (($first['stop_reason'] ?? null) !== 'tool_use') {
            return $this->reply(self::UNAVAILABLE);
        }

        $results = $this->toolResults($first['content'], $body);
        if ($results === null) {
            return $this->reply(self::UNAVAILABLE);
        }

        $priceResults = array_filter($results, fn (array $result): bool => $result['name'] === RunBotTool::SERVICE_PRICE);
        $answer = null;
        if (count($priceResults) === 1 && count(reset($priceResults)['data']) === 1) {
            $messages[] = ['role' => 'assistant', 'content' => $first['content']];
            $messages[] = ['role' => 'user', 'content' => array_map(fn (array $result): array => [
                'type' => 'tool_result',
                'tool_use_id' => $result['id'],
                'content' => json_encode(
                    $result['name'] === RunBotTool::SERVICE_PRICE ? $result['data'][0] : $result['data'],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
                ),
            ], $results)];
            $final = $this->client->message(BotPrompt::SYSTEM, $messages, $tools, 'none');
            $answer = $this->answer($final, reset($priceResults)['data'][0], $results);
        }

        $bookingUrl = $this->bookingButtonUrl($results);
        $replies = array_map(fn (array $result): string => match ($result['name']) {
            RunBotTool::SERVICE_PRICE => $this->priceReply($result['data'], $answer),
            RunBotTool::CATEGORY_SERVICES => $this->categoryReply($result['data']),
            RunBotTool::BOOKING_LINK => $this->bookingReply($result['data']),
            default => match (trim($result['input']['topic'])) {
                'contact' => BotReplies::contact($result['data']),
                'about' => BotReplies::about($result['data']),
                default => $this->businessReply($result['input']['topic'], $result['data'], mapsInText: $bookingUrl !== null),
            },
        }, $results);
        $body = implode("\n\n", array_unique($replies));

        return $bookingUrl === null
            ? $this->reply($body, $this->mapsUrl($results), self::DIRECTIONS_LABEL)
            : $this->reply($body, $bookingUrl, self::BOOKING_LABEL);
    }

    /** @return array{body: string, button_url: ?string, button_label: ?string, handoff: bool} */
    private function reply(string $body, ?string $buttonUrl = null, ?string $buttonLabel = null): array
    {
        if ($buttonUrl === null) {
            return ['body' => $body, 'button_url' => null, 'button_label' => null, 'handoff' => false];
        }

        if (mb_strlen($body) > self::BUTTON_TEXT_LIMIT) {
            return ['body' => $body."\n{$buttonLabel}: {$buttonUrl}", 'button_url' => null, 'button_label' => null, 'handoff' => false];
        }

        return ['body' => $body, 'button_url' => $buttonUrl, 'button_label' => $buttonLabel, 'handoff' => false];
    }

    private function bookingButtonUrl(array $results): ?string
    {
        foreach ($results as $result) {
            if ($result['name'] === RunBotTool::BOOKING_LINK) {
                $services = $result['data']['services'];

                return count($services) === 1 ? $services[0]['booking_url'] : $result['data']['booking_url'];
            }
        }

        return null;
    }

    private function mapsUrl(array $results): ?string
    {
        foreach ($results as $result) {
            if ($result['name'] === RunBotTool::BUSINESS_INFO && trim($result['input']['topic']) === 'location'
                && ! empty($result['data']['maps_url'])) {
                return $result['data']['maps_url'];
            }
        }

        return null;
    }

    /** Earlier messages travel as context inside the customer's turn, so Claude keeps answering with tools and code words. */
    private function conversation(string $body, array $history): array
    {
        $current = mb_substr($body, 0, 4096);
        if ($history === []) {
            return [['role' => 'user', 'content' => $current]];
        }

        return [['role' => 'user', 'content' => "Mensajes anteriores del chat, solo como contexto:\n".implode("\n", $history)
            ."\n\nÚltimo mensaje del cliente, el que respondes:\n".$current]];
    }

    private function toolResults(array $content, string $message): ?array
    {
        $calls = array_values(array_filter($content, fn (mixed $block): bool => data_get($block, 'type') === 'tool_use'));
        if ($calls === [] || count($calls) > self::MAX_TOOL_CALLS) {
            return null;
        }

        $results = [];
        foreach ($calls as $call) {
            $id = $call['id'] ?? null;
            $name = $call['name'] ?? null;
            $input = $call['input'] ?? null;
            if (! is_string($id) || $id === '' || isset($results[$id])) {
                return null;
            }

            $data = $this->tool->handle($name, $input, $message);
            if ($data === null) {
                return null;
            }

            $results[$id] = ['id' => $id, 'name' => $name, 'input' => $input, 'data' => $data];
        }

        return array_values($results);
    }

    /** Claude's own words for one service, only when every figure checks out against the data. */
    private function answer(?array $final, array $service, array $results): ?string
    {
        $text = data_get($final, 'content.0.text');
        if (($final['stop_reason'] ?? null) !== 'end_turn' || ! is_string($text)) {
            return null;
        }

        $text = trim(strtr($text, ['{{service}}' => $service['name'], '{{price}}' => $service['price_text']]));

        return $this->check->passes($text, array_column($results, 'data')) ? $text : null;
    }

    private function priceReply(array $results, ?string $answer): string
    {
        if ($results === []) {
            return "No encontré ese servicio.\n\n".$this->categoriesReply();
        }

        if (count($results) > 1) {
            $reply = "Encontré varios servicios:\n".$this->serviceLines($results);

            return count($results) < RunBotTool::SEARCH_LIMIT ? $reply : $reply."\n\nSi no está el que buscas, dime su nombre.";
        }

        $description = $results[0]['description'] ?? '';

        return $answer ?? "{$results[0]['name']} cuesta {$this->price($results[0]['price'])}.".($description === '' ? '' : "\n{$description}");
    }

    private function categoryReply(array $data): string
    {
        if (empty($data['services'])) {
            return $this->categoriesReply();
        }

        $reply = "En {$data['category']} tenemos:\n".$this->serviceLines($data['services']);
        $rest = $data['total'] - count($data['services']);

        return $rest > 0 ? $reply."\n\nY {$rest} más. Pregúntame por el que te interese." : $reply;
    }

    private function categoriesReply(): string
    {
        $names = $this->tool->categoryNames();
        if ($names === []) {
            return 'Por ahora no tengo servicios publicados.';
        }

        return "Estas son nuestras categorías:\n".implode("\n", array_map(fn (string $name): string => "• {$name}", $names))
            ."\n\n¿Cuál quieres ver?";
    }

    private function serviceLines(array $services): string
    {
        return implode("\n", array_map(fn (array $service): string => "• {$service['name']}: {$this->price($service['price'])}", $services));
    }

    private function price(int $price): string
    {
        return BotReplies::price($price);
    }

    private function bookingReply(array $data): string
    {
        $services = $data['services'];
        $hasLink = (count($services) === 1 ? $services[0]['booking_url'] : $data['booking_url']) !== null;

        if ($services === []) {
            return $hasLink ? 'No encontré ese servicio, pero puedes ver todos y reservar aquí.' : 'No encontré ese servicio. '.self::BOOKING_WITHOUT_LINK;
        }

        if (count($services) === 1) {
            return "{$services[0]['name']} cuesta {$this->price($services[0]['price'])}.\n"
                .($hasLink ? 'Toca «Reservar» para elegir peluquero, día y hora.' : self::BOOKING_WITHOUT_LINK);
        }

        return "Encontré varios servicios:\n".$this->serviceLines($services)."\n\n"
            .($hasLink ? 'Toca «Reservar» y elige el que quieras.' : self::BOOKING_WITHOUT_LINK);
    }

    private function businessReply(string $topic, array $data, bool $mapsInText = false): string
    {
        $topic = trim($topic);

        if ($topic === 'location') {
            $address = $data['address'] ?? '';
            if ($address === '') {
                return 'Por ahora no tengo una dirección publicada.';
            }

            return $mapsInText && ! empty($data['maps_url'])
                ? "Estamos en {$address}.\n".self::DIRECTIONS_LABEL.": {$data['maps_url']}"
                : "Estamos en {$address}.";
        }

        if ($topic === 'today_hours') {
            if ($data === []) {
                return 'Por ahora no tengo un horario publicado para hoy.';
            }

            $reply = $data['period'] === null
                ? "Hoy ({$data['day']}) estamos cerrados."
                : "Hoy ({$data['day']}) atendemos de {$data['period']}";

            return $data['reason'] === null ? $reply : $reply." Motivo del horario especial: {$data['reason']}.";
        }

        $sections = [];
        if (! empty($data['hours'])) {
            $days = array_map(fn (array $day): string => $day['day'].': '.($day['period'] ?? 'Cerrado'), $data['hours']);
            $sections[] = "Nuestro horario semanal:\n".implode("\n", $days);
        }

        if (! empty($data['special_dates'])) {
            $dates = array_map(fn (array $date): string => ucfirst($date['date']).': '.($date['period'] ?? 'Cerrado')
                ." ({$date['reason']})", $data['special_dates']);
            $sections[] = "Próximos días especiales:\n".implode("\n", $dates);
        }

        return $sections === [] ? 'Por ahora no tengo un horario publicado.' : implode("\n\n", $sections);
    }
}
