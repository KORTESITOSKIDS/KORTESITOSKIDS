<?php

namespace Tests\Feature\Api\Webhooks;

use App\Actions\WhatsApp\CheckBotAnswer;
use Tests\TestCase;

class WhatsAppAnswerCheckTest extends TestCase
{
    private const DATA = [[[
        'name' => 'Primer corte',
        'price' => 35000,
        'currency' => 'COP',
        'price_text' => '$35.000 COP',
        'duration' => '1 hora',
        'description' => 'Para bebés desde los 6 meses, con calma y un mechón de recuerdo.',
    ]]];

    public function test_a_text_with_figures_from_the_data_passes(): void
    {
        $this->assertTrue($this->passes('Lo hacemos desde los 6 meses 😊 Cuesta $35.000 COP y dura 1 hora.'));
        $this->assertTrue($this->passes('El Primer corte cuesta 35000 pesos.'));
    }

    public function test_an_invented_figure_is_blocked(): void
    {
        $this->assertFalse($this->passes('Lo hacemos desde los 3 meses.'));
        $this->assertFalse($this->passes('El Primer corte cuesta $30.000 COP.'));
        $this->assertFalse($this->passes('Llámanos al 3001234567.'));
    }

    public function test_links_placeholders_and_long_texts_are_blocked(): void
    {
        $this->assertFalse($this->passes('Reserva en https://kortesitoskids.com'));
        $this->assertFalse($this->passes('Mira www.kortesitoskids.com'));
        $this->assertFalse($this->passes('El servicio {{service}} cuesta {{price}}.'));
        $this->assertFalse($this->passes('[Reservar](kortesitoskids.com)'));
        $this->assertFalse($this->passes(str_repeat('a', CheckBotAnswer::MAX_LENGTH + 1)));
        $this->assertFalse($this->passes('  '));
    }

    public function test_promising_a_discount_is_blocked_but_denying_it_passes(): void
    {
        $this->assertFalse($this->passes('¡El Primer corte es gratis!'));
        $this->assertFalse($this->passes('Tenemos una promoción especial para bebés.'));
        $this->assertFalse($this->passes('Hoy tiene 2x1.'));
        $this->assertTrue($this->passes('Por ahora no tenemos descuentos ni promociones.'));
        $this->assertTrue($this->passes('Cuesta $35.000 COP. No es gratis, pero vale la pena 😊'));
    }

    private function passes(string $text): bool
    {
        return app(CheckBotAnswer::class)->passes($text, self::DATA);
    }
}
