<x-mail::message>
# Tu código de verificación

Escribe este código en la app para confirmar tu correo:

<x-mail::code>
{{ $code }}
</x-mail::code>

El código vence en {{ $minutes }} minutos.

<x-slot:subcopy>
Si no pediste este código, puedes ignorar este correo.
</x-slot:subcopy>
</x-mail::message>
