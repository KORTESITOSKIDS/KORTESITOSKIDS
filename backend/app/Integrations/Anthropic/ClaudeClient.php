<?php

namespace App\Integrations\Anthropic;

use App\Actions\WhatsApp\ReserveAiBudget;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ClaudeClient
{
    private const MODEL = 'claude-haiku-5-5';

    private const MAX_OUTPUT_TOKENS = 256;

    private const LONG_PROMPT_THRESHOLD = 100_000;

    public function __construct(private ReserveAiBudget $budget) {}

    public static function pilotEnabled(): bool
    {
        return config('services.anthropic.whatsapp_pilot_enabled') === true;
    }

    public function message(string $system, array $messages, array $tools, string $toolChoice = 'auto'): ?array
    {
        $apiKey = config('services.anthropic.key');
        $model = config('services.anthropic.model');

        if (! self::pilotEnabled() || ! is_string($apiKey) || $apiKey === '' || $model !== self::MODEL) {
            return null;
        }

        $this->budget->checkAvailable($this->cost(0, self::MAX_OUTPUT_TOKENS));

        $prompt = [
            'model' => $model,
            'system' => $system,
            'messages' => $messages,
            'thinking' => ['type' => 'disabled'],
            'tools' => $tools,
            'tool_choice' => ['type' => $toolChoice],
        ];
        $countResponse = $this->request('messages/count_tokens', $apiKey, $prompt, 3);
        $estimatedInput = $countResponse?->successful() ? $countResponse->json('input_tokens') : null;
        if (! is_int($estimatedInput) || $estimatedInput < 1 || $estimatedInput > self::LONG_PROMPT_THRESHOLD) {
            return null;
        }

        // The token-count endpoint reports an estimate.
        $inputWithMargin = $estimatedInput + max(128, intdiv($estimatedInput + 9, 10));
        $reserved = $this->cost($inputWithMargin, self::MAX_OUTPUT_TOKENS);
        $month = $this->budget->reserve($reserved);
        $response = $this->request('messages', $apiKey, $prompt + ['max_tokens' => self::MAX_OUTPUT_TOKENS], 8);

        if ($response === null) {
            return null;
        }

        if (! $response->successful()) {
            if (in_array($response->status(), [400, 401, 402, 403, 404, 413, 429], true)) {
                $this->budget->settle($month, $reserved, 0);
            }

            return null;
        }

        $message = $response->json();
        $input = data_get($message, 'usage.input_tokens');
        $output = data_get($message, 'usage.output_tokens');
        if (! is_int($input) || $input < 0 || $input > 1_000_000 || ! is_int($output) || $output < 0 || $output > 128_000) {
            Log::warning('Anthropic did not confirm token usage for the WhatsApp pilot.');

            return null;
        }

        $spent = $this->cost($input, $output);
        $this->budget->settle($month, $reserved, $spent);
        if ($spent > $reserved) {
            Log::warning('Anthropic usage exceeded the WhatsApp pilot reservation.');
        }

        return is_array($message) && is_array($message['content'] ?? null) ? $message : null;
    }

    private function cost(int $input, int $output): int
    {
        // Haiku 5.5 rates in tenths of a microdollar, rounded up per request.
        $costInTenths = ($input + 5 * $output) * ($input > self::LONG_PROMPT_THRESHOLD ? 5 : 1);

        return intdiv($costInTenths + 9, 10);
    }

    private function request(string $path, string $apiKey, array $payload, int $timeout): ?Response
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders(['x-api-key' => $apiKey, 'anthropic-version' => '2023-06-01'])
                ->withOptions(['allow_redirects' => false])
                ->connectTimeout(2)
                ->timeout($timeout)
                ->post("https://api.anthropic.com/v1/{$path}", $payload);
        } catch (ConnectionException) {
            Log::warning('WhatsApp pilot could not reach Anthropic.', ['path' => $path]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Anthropic rejected the WhatsApp pilot request.', ['path' => $path, 'status' => $response->status()]);
        }

        return $response;
    }
}
