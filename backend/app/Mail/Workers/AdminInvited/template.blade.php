<x-mail::message title="Nuevo administrador invitado" preheader="{{ $inviter }} invitó a {{ $name }} como administrador.">
{{ $inviter }} invitó a **{{ $name }}** ({{ $email }}) como administrador de Kortesitos Kids.

<x-mail::button :url="$url">
Ver el equipo
</x-mail::button>

<x-slot:subcopy>
Si no reconoces esta invitación, cancélala desde Equipo en el panel.
</x-slot:subcopy>
</x-mail::message>
