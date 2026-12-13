<x-mail::message design="password-reset" title="Restablece tu contraseña" preheader="El enlace para crear una nueva contraseña vence en {{ $minutes }} minutos.">
Usa este enlace para crear una nueva contraseña para tu cuenta de Kortesitos Kids.

<x-mail::button :url="$url">
Crear nueva contraseña
</x-mail::button>

**Vence en {{ $minutes }} minutos.** El enlace se puede usar una sola vez.

<x-slot:subcopy>
Si no pediste esto, puedes ignorar este correo.
</x-slot:subcopy>
</x-mail::message>
