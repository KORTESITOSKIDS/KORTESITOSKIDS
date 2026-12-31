<x-mail::message title="Te invitaron al equipo" preheader="El enlace para aceptar vence en {{ $hours }} horas.">
Hola, {{ $name }}. {{ $inviter }} te invitó a unirte al equipo de Kortesitos Kids como {{ $role }}.

Usarás la misma cuenta y la misma contraseña que ya tienes. Al aceptar, tu cuenta pasa a ser del equipo.

<x-mail::button :url="$url">
Aceptar la invitación
</x-mail::button>

**Vence en {{ $hours }} horas.** El enlace se puede usar una sola vez.

<x-slot:subcopy>
Si no esperabas este correo, puedes ignorarlo.
</x-slot:subcopy>
</x-mail::message>
