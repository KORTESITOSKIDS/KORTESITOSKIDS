<x-mail::message title="Te invitaron al equipo" preheader="El enlace para crear tu cuenta vence en {{ $hours }} horas.">
Hola, {{ $name }}. {{ $inviter }} te invitó a unirte al equipo de Kortesitos Kids como {{ $role }}.

Con este enlace confirmas tu correo y creas tu contraseña.

<x-mail::button :url="$url">
Crear mi cuenta
</x-mail::button>

**Vence en {{ $hours }} horas.** El enlace se puede usar una sola vez.

<x-slot:subcopy>
Si no esperabas este correo, puedes ignorarlo.
</x-slot:subcopy>
</x-mail::message>
