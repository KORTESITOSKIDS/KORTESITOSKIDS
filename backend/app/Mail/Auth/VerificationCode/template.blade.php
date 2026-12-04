<x-mail::message design="verification" title="Confirma tu correo" preheader="Usa este código para completar tu registro.">
Escribe este código en la app.

<x-mail::code>
{{ $code }}
<x-slot:expiry>
Vence en {{ $minutes }} minutos.
</x-slot:expiry>
</x-mail::code>

<x-slot:subcopy>
Si no solicitaste este código, puedes ignorar este correo.
</x-slot:subcopy>
</x-mail::message>
