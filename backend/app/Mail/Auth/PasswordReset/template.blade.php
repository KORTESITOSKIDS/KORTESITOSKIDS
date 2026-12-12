<x-mail::message title="Crea tu contraseña nueva" preheader="Este enlace vence en {{ $minutes }} minutos.">
Toca el botón para crear una contraseña nueva para tu cuenta.

<x-mail::button :url="$url">
Crear contraseña nueva
</x-mail::button>

El enlace vence en {{ $minutes }} minutos y sirve una sola vez.

<x-slot:subcopy>
Si no pediste esto, puedes ignorar este correo.
</x-slot:subcopy>
</x-mail::message>
