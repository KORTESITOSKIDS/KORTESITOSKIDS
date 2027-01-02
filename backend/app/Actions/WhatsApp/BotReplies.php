<?php

namespace App\Actions\WhatsApp;

class BotReplies
{
    public const PERSON_HINT = 'Si prefieres hablar con una persona, escribe «quiero hablar con alguien».';

    public const HELP = "Puedo ayudarte con los servicios, los precios, la ubicación, los horarios y las reservas de Kortesitos Kids. ¿Qué quieres consultar?\n"
        .self::PERSON_HINT;

    public const THANKS = '¡Con gusto! 😊 Si necesitas algo más, aquí estoy.';

    public const DISCOUNTS = 'Por ahora no tenemos descuentos ni promociones 😊 Los precios son los del catálogo. '
        .'¿Quieres que te cuente el de algún servicio?';

    public const NO_DATA = 'Ese dato no lo tengo. Si quieres, te comunico con una persona del equipo: escribe «quiero hablar con alguien».';

    public const BOOKING_INFO = 'Sí 😊 Puedes reservar tu cita aquí: eliges el servicio, el peluquero, el día y la hora.';

    private const SOCIAL = ['instagram_url' => 'Instagram', 'tiktok_url' => 'TikTok', 'facebook_url' => 'Facebook'];

    public static function greeting(): string
    {
        $hour = now(config('app.business_timezone'))->hour;
        $time = match (true) {
            $hour < 12 => 'buenos días',
            $hour < 18 => 'buenas tardes',
            default => 'buenas noches',
        };

        return "¡Hola, {$time}! 👋 Qué bueno tenerte en Kortesitos Kids.\n"
            ."Te cuento precios, servicios, horarios y dónde estamos, y te ayudo a reservar. ¿En qué te ayudo hoy?\n"
            .self::PERSON_HINT;
    }

    public static function price(int $price): string
    {
        return '$'.number_format($price, 0, ',', '.').' COP';
    }

    public static function contact(array $data): string
    {
        $lines = empty($data['phone']) ? [] : ["• Teléfono: {$data['phone']}"];
        foreach (self::SOCIAL as $field => $label) {
            if (! empty($data[$field])) {
                $lines[] = "• {$label}: {$data[$field]}";
            }
        }

        return $lines === [] ? 'Por ahora no tengo datos de contacto publicados.' : "Puedes encontrarnos aquí:\n".implode("\n", $lines);
    }

    public static function about(array $data): string
    {
        return empty($data['description']) ? 'Por ahora no tengo esa información publicada.' : $data['description'];
    }
}
