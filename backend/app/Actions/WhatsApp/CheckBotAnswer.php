<?php

namespace App\Actions\WhatsApp;

class CheckBotAnswer
{
    public const MAX_LENGTH = 600;

    private const MONEY_WORDS = '/\b(?:descuentos?|promociones|promoción|promocion|ofertas?|gratis|gratuitos?|gratuitas?|rebajas?|2x1)\b|%/iu';

    private const NEGATION = '/\b(?:no|ni|sin|nunca)\b/iu';

    /** Claude's text goes out only if every figure comes from the data and it promises nothing the app does not have. */
    public function passes(string $text, array $data): bool
    {
        $text = trim($text);
        if ($text === '' || mb_strlen($text) > self::MAX_LENGTH || preg_match('~https?://|www\.|\{\{|\}\}|\[|\]~iu', $text)) {
            return false;
        }

        foreach (preg_split('/(?<=[.!?¡¿])\s+|\R/u', $text, -1, PREG_SPLIT_NO_EMPTY) as $sentence) {
            if (preg_match(self::MONEY_WORDS, $sentence) && ! preg_match(self::NEGATION, $sentence)) {
                return false;
            }
        }

        $allowed = $this->figures(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

        return array_diff($this->figures($text), $allowed) === [];
    }

    /** @return list<string> */
    private function figures(string $text): array
    {
        preg_match_all('/\d+(?:[.,]\d{3})*/u', $text, $matches);

        return array_values(array_unique(array_map(fn (string $figure): string => str_replace(['.', ','], '', $figure), $matches[0])));
    }
}
