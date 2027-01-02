# RQ-09 — Reservas en línea

Ticket: KOR2004-17. Alcance aprobado en Jira, ampliado en las conversaciones del 2026-12-31 y del 2027-01-01: tiempo real, apartado del horario, solo la semana actual, cancelar y mover citas, ausencias del equipo y avisos por WhatsApp. La rama `RQ-09-booking` sale de `RQ-19-google-reviews`, que ya trae RQ-07 (los colores nuevos), RQ-05 y las reseñas de Google. Se une a `main` después de RQ-19 y de RQ-05, porque las ausencias tocan las carpetas del equipo. Las correcciones que lleguen a RQ-19 se traen a esta rama. Antes de la Parte 6 se trae `RQ-08-whatsapp-bot`, porque RQ-09 agrega el envío de plantillas a su cliente de WhatsApp; por eso RQ-09 también llega a `main` después de RQ-08.

## 1. Qué es y para qué
Que cualquier cliente reserve una cita desde la web, con cuenta o sin ella, eligiendo servicio, peluquero, día y hora, sin dobles reservas. Como en la elección de asientos de un cine, cada horario se ve libre, en proceso o reservado, y cambia en vivo cuando otra persona lo aparta. Le llega un recordatorio por WhatsApp 2 horas antes.

Las administradoras ven las citas en el panel, las cancelan o las mueven, y al cliente le llega un aviso por WhatsApp. También marcan las ausencias del equipo, para que nadie reserve con un peluquero que no va a estar.

Hoy las citas se piden por WhatsApp o en persona. El prototipo ya tiene las pantallas de reserva, pero con datos de prueba: falta todo el backend.

## 2. Alcance: qué incluye y qué no

**Incluye**
- Reserva sin cuenta: servicio → peluquero → día y hora → datos → confirmación en pantalla.
- Reserva con sesión iniciada: se salta el paso de los datos y la cita queda en su cuenta. Si la cuenta no tiene WhatsApp, se pide solo ese dato.
- El peluquero se elige siempre.
- Horarios libres según la duración del servicio, las franjas del peluquero (RQ-05), sus ausencias, el horario del local con sus días especiales, y las citas y apartados que ya existen.
- Solo la semana actual: desde 2 horas después de ahora hasta el domingo de esta semana (de lunes a domingo, en hora de Bogotá).
- Apartado del horario por 10 minutos mientras la persona confirma, con cuenta regresiva y aviso al último minuto.
- Tiempo real con WebSockets (Laravel Reverb): los demás ven el horario «En proceso» o «Reservado» al instante.
- El servidor no deja reservar horas pasadas, fuera de la semana actual ni dobles reservas, aunque dos personas confirmen en el mismo segundo.
- Autorización de tratamiento de datos (Ley 1581) para quien reserva sin cuenta.
- Recordatorio por WhatsApp 2 horas antes para toda cita.
- El envío de plantillas de WhatsApp: un método nuevo (`sendTemplate`) en el cliente de WhatsApp de RQ-08, que también usará RQ-10.
- La cita guarda el precio y la duración del momento de reservar.
- La página de un servicio abre la reserva con ese servicio elegido (`/book?service=<slug>`).
- Lista de citas en el panel, solo para administradoras: cancelar una cita o moverla a otro día, otra hora u otro peluquero, hasta el momento en que empieza.
- Historial de cada cita: una copia por cada versión (confirmada, movida o cancelada), con quién y cuándo, que se ve en el detalle de la cita en el panel.
- Aviso automático por WhatsApp al cliente cuando su cita se cancela o se mueve.
- Ausencias de un peluquero en el panel del equipo, solo para administradoras: un día, varios días seguidos o unas horas de un día.

**No incluye**
- Pagos o anticipos, lista de espera y citas recurrentes.
- «Sin preferencia»: el cliente siempre elige al peluquero.
- La confirmación por WhatsApp y por correo al reservar: es de RQ-10, que se hace después en su propia rama.
- Que el cliente o el peluquero cancelen o muevan una cita: solo las administradoras.
- Reservar para la semana siguiente o más adelante.
- La agenda del peluquero (RQ-11) y el resumen del administrador (RQ-12).
- Agendar por el chat del bot: el bot solo comparte el enlace (RQ-08).

## 3. Cómo funciona

### 3.1 Los pasos
1. **Servicio:** los servicios activos que hace al menos un peluquero activo, con precio y duración. Si se llega desde la página de un servicio, este paso se salta.
2. **Peluquero:** solo quienes hacen ese servicio, con foto y cargo. Hay que elegir uno para seguir.
3. **Día y hora:** una fila con los días que quedan de la semana y, debajo, los horarios del día elegido. Un día sin horarios se ve apagado y dice por qué («Cerrado: Año Nuevo», «Laura no atiende este día»). La causa de una ausencia nunca se muestra. Si ya no queda ningún horario esta semana: «Ya no quedan horarios esta semana. Podrás reservar la semana siguiente desde el lunes.»
4. **Datos** (solo sin sesión, o con sesión sin WhatsApp): nombre, WhatsApp con indicativo y correo. Debajo del WhatsApp: «A este número te escribiremos por WhatsApp sobre tu cita y te recordaremos 2 horas antes.» Una casilla: la autorización de datos (obligatoria, con la política). Al lado, «¿Ya tienes cuenta? Ingresa».
5. **Confirmación en pantalla:** servicio, peluquero, fecha, hora, precio, dirección y «Cómo llegar».

El resumen de lo elegido va arriba en el celular y a la derecha en el computador. Volver un paso no borra lo elegido.

### 3.2 Horarios libres
Un horario se ofrece solo si:
- el servicio completo cabe en una franja del peluquero ese día de la semana;
- el peluquero no tiene una ausencia en ese tiempo;
- el local está abierto todo ese tiempo, contando los días especiales;
- no se cruza con una cita confirmada ni con un apartado vigente de ese peluquero;
- empieza al menos 2 horas después de ahora y antes de que termine el domingo de esta semana.

Los horarios van de 30 en 30 minutos, porque las duraciones posibles son 30, 60, 90 y 120. Todo se calcula en hora de Bogotá con `App\Support\BusinessTime`; la cita se guarda en UTC (regla 1.7).

### 3.3 El apartado de 10 minutos
- Al tocar un horario, el servidor lo aparta 10 minutos para esa sesión y lo marca como «En proceso» para los demás.
- Cada sesión tiene un solo apartado: elegir otro horario suelta el anterior.
- Se suelta al confirmar (se vuelve cita), al volver atrás, al cambiar de horario, al salir de la reserva o al vencer.
- Si la persona cierra la pestaña, el horario queda en proceso hasta que vencen los 10 minutos.
- Al abrir la reserva de nuevo (o recargar), empieza desde cero y se suelta el apartado anterior.
- La anticipación mínima se revisa al apartar: un apartado vigente se puede confirmar dentro de sus 10 minutos.

### 3.4 Tiempo real
- Al abrir el paso «Día y hora», la pantalla pide los horarios una vez y escucha el canal público de ese día.
- Cada cambio (apartado, suelto, reservado, cancelado, movido o tapado por una ausencia) se publica con el peluquero, la hora, el estado y, si es un apartado, a qué hora vence. Nunca lleva nombres, teléfonos, correos ni la causa de una ausencia.
- Nadie escribe en el canal: apartar, soltar, confirmar, cancelar, mover y guardar ausencias van por la API, y el servidor publica después de validar.
- Un apartado vencido se libera solo en cada pantalla, porque conoce la hora de vencimiento.
- Si se cae la conexión, al reconectar la pantalla pide los horarios una vez.
- Si Reverb no está disponible, la reserva sigue funcionando sin el estado en vivo y la base sigue impidiendo las dobles reservas.

### 3.5 Quién es quién
- Quien no tiene cuenta se identifica por la cookie de sesión que la app ya usa con Sanctum. El apartado se guarda en su sesión.
- Solo la sesión que apartó un horario puede confirmarlo o soltarlo.
- Al iniciar sesión a mitad del camino, Laravel cambia el número de la sesión pero conserva lo guardado: el apartado sigue.
- Quien tiene cuenta ya aceptó la autorización de datos al registrarse (`terms_accepted_at`): no se le vuelve a pedir.
- La lista de citas y las ausencias son solo para administradoras (`role:admin` en las rutas, regla 4.2).

### 3.6 Dobles reservas
La base de datos no deja guardar dos citas o apartados que se crucen para el mismo peluquero: es la garantía final. Antes de revisar el horario, cada apartado toma el turno del peluquero, así que si dos personas eligen el mismo horario en el mismo segundo, gana la primera. La otra recibe «Esta hora ya fue reservada. Elige otra.» si chocó con una cita confirmada, u «Otra persona está reservando esta hora. Elige otra.» si chocó con un apartado (409), y vuelve al paso 3 con los horarios actualizados, sin perder sus datos. Confirmar y mover una cita usan el mismo turno y la misma protección.

### 3.7 Citas en el panel
- Una sección nueva del panel, «Citas», con las citas de hoy en adelante, ordenadas por fecha y hora. Se filtran por peluquero y por día, y las páginas se arman en el servidor.
- Cada cita muestra cliente, WhatsApp, servicio, peluquero, fecha, hora, precio y estado.
- **Cancelar:** pide confirmación. La cita queda cancelada (no se borra), el horario se libera en vivo, el recordatorio se descarta y al cliente le llega el aviso.
- **Mover:** se elige otro peluquero que haga el servicio, otro día u otra hora, con las reglas de la reserva (semana actual, franja del peluquero, sin ausencias, local abierto y sin choques), menos las 2 horas de anticipación: una administradora puede mover una cita hasta el momento en que empieza, pero nunca a una hora que ya pasó. La cita conserva su precio y su duración. El recordatorio se recalcula y al cliente le llega el aviso con la hora nueva.
- Una cita que ya empezó o que ya se canceló no se puede cancelar ni mover.
- Si dos administradoras cambian la misma cita a la vez, la segunda recibe un aviso y ve cómo quedó (campo `version` de la cita, como en servicios y productos).

### 3.8 Historial de cada cita
- Cada vez que una cita se confirma, se mueve o se cancela, se guarda una copia de cómo quedó: estado, peluquero, día y hora, y recordatorio, con quién hizo el cambio y cuándo.
- Se guarda en la misma operación que el cambio: la cita y su historial nunca quedan distintos.
- Nunca se edita ni se borra. No repite los datos del cliente, el servicio ni el precio, porque no cambian y ya están en la cita.
- Los apartados no entran: el historial empieza cuando la cita se confirma.
- En el detalle de cada cita del panel, la sección «Historial» muestra la lista de versiones, de la más reciente a la primera («Movida por Ana: Valentina, viernes 10:00»).

### 3.9 Ausencias
- En la ficha de cada peluquero del panel del equipo, junto a sus franjas (RQ-05).
- Tres formas: un día completo, varios días seguidos (desde y hasta) o unas horas de un día.
- Una ausencia se puede borrar, por ejemplo si Laura vuelve antes. Para cambiarla se borra y se crea otra.
- Sirve para cualquier fecha futura, no solo la semana actual: así se marcan las vacaciones con tiempo.
- Guardar una ausencia no cancela nada solo. Si el peluquero ya tenía citas en ese tiempo, se muestran para que la administradora mueva o cancele cada una.
- Se calcula en hora de Bogotá y se guarda en UTC (regla 1.7).

### 3.10 WhatsApp
- **Recordatorio:** 2 horas antes, para toda cita. Si quedan 2 horas o menos al confirmar, no se programa.
- Antes de enviar el recordatorio se revisa que la cita siga confirmada y a la misma hora. Si se canceló, se descarta; si se movió, se recalcula con la misma regla. Los reintentos no envían dos veces.
- **Aviso al cancelar y al mover:** se envía en segundo plano. Si falla, la cancelación o el cambio quedan igual y el fallo queda en el registro del servidor.
- Ninguno llama a Claude ni cambia el modo de la conversación del bot.
- Los tres mensajes son plantillas aprobadas por Meta, porque el cliente reservó desde la web y no le ha escrito al salón en las últimas 24 horas. El cliente de WhatsApp de RQ-08 solo responde dentro del chat, así que RQ-09 le agrega `sendTemplate` y decide a quién, con qué datos y cuándo. Mientras Meta no apruebe las plantillas, todo funciona igual y los mensajes no salen.
- En testting solo se envía a los números de prueba de Meta.

## 4. Casos de uso
- Camila, sin cuenta, elige «Corte clásico», a Laura y el viernes a las 10:00. Llena sus datos en 2 minutos y confirma. El viernes a las 8:00 le llega el WhatsApp.
- Mientras Camila llena sus datos, otra mamá mira a Laura ese viernes y ve las 10:00 en gris con «En proceso».
- Camila se demora más de 10 minutos: ve un aviso y vuelve a «Día y hora» con sus datos guardados; si las 10:00 siguen libres, las toma otra vez.
- Camila entra con su cuenta: elige servicio, peluquero y hora, y confirma sin escribir nada.
- Camila abre «Corte clásico» desde su página y toca «Reservar»: la reserva empieza en el paso del peluquero.
- A las 9:50, el primer horario que Camila ve es el de las 12:00 (2 horas de anticipación, de 30 en 30 minutos).
- El sábado a las 6 de la tarde, Camila solo ve el domingo. El lunes a las 12 de la noche se abre la semana nueva.
- El domingo por la tarde ya no quedan horarios: ve «Ya no quedan horarios esta semana. Podrás reservar la semana siguiente desde el lunes.»
- El 1 de enero (día especial cerrado) aparece apagado con «Cerrado: Año Nuevo».
- Camila escribe por WhatsApp que no puede ir. Ana busca su cita en «Citas» y la cancela: a Camila le llega «Tu cita se canceló», el recordatorio se descarta y las 10:00 quedan libres en vivo.
- Ana mueve la cita de Camila del viernes a las 10:00 al sábado a las 11:00 con Valentina: a Camila le llega el aviso con la hora nueva y el recordatorio se recalcula.
- Laura avisa a las 9:00 que está enferma y tiene la cita de Camila a las 10:00. Aunque falta menos de 2 horas, Ana la pasa a Valentina a la misma hora y a Camila le llega el aviso.
- Ana abre la cita de Camila y en «Historial» ve: confirmada por Camila con Laura, movida por Ana a Valentina y cancelada por Sofía.
- Laura se enferma el jueves. Ana marca el jueves completo como ausencia: ese día desaparece de la reserva de Laura y Ana ve las 3 citas que Laura tenía para moverlas o cancelarlas.
- Laura va al médico el martes de 2 a 4. Ana marca esas horas y Laura sigue atendiendo el resto del día.

## 5. Casos reales y validaciones
- Dos personas apartan el mismo horario a la vez: gana la primera y la otra ve «Otra persona está reservando esta hora. Elige otra.» (409).
- Alguien aparta un horario que ya tiene una cita confirmada: «Esta hora ya fue reservada. Elige otra.» (409).
- El apartado venció antes de confirmar: «Se acabó el tiempo para confirmar. Elige el horario otra vez.» (409).
- Un horario que ya pasó, dentro de las 2 horas o después del domingo de esta semana: «Ese horario ya no se puede reservar.» (422).
- El servicio se desactivó, el peluquero se desactivó o ya no hace el servicio entre el paso 1 y la confirmación: 422 con un mensaje que lo dice, y vuelve al paso que corresponde.
- La franja del peluquero, una ausencia nueva o el horario del local cambian después de apartar: se revisa otra vez al confirmar.
- Falta la autorización de datos: el campo se marca en rojo y un aviso resume qué falta (regla 1.4).
- WhatsApp inválido para su país: se valida con `App\Rules\PhoneNumber`.
- Alguien aparta muchos horarios borrando las cookies: un límite por conexión lo frena (429).
- El precio del servicio cambia entre apartar y confirmar: la cita guarda el precio del momento de confirmar.
- Mover una cita a un horario ocupado: «Esta hora ya fue reservada. Elige otra.» si hay una cita, u «Otra persona está reservando esta hora. Elige otra.» si hay un apartado (409).
- Mover una cita a una hora que ya pasó: «Ese horario ya no se puede reservar.» (422).
- Cancelar o mover una cita que ya empezó o que ya se canceló: «Esta cita ya no se puede cambiar.» (422).
- Dos administradoras cambian la misma cita a la vez: la segunda ve «Otra persona cambió esta cita mientras la tenías abierta. Revisa los cambios y vuelve a guardar.» (409).
- Falla el guardado del historial: tampoco se guarda el cambio de la cita, y la administradora ve el error.
- Una ausencia que termina antes de empezar o que ya pasó: 422 con el campo marcado.
- Una ausencia que se cruza con otra del mismo peluquero: «Laura ya tiene una ausencia en ese tiempo.» (409).
- Un trabajador o un cliente intenta ver las citas o marcar una ausencia: 403 (middleware).
- WhatsApp falla al enviar: la cita queda igual y el fallo queda en el registro del servidor.
- Reverb se cae: la reserva sigue, sin el estado en vivo.

## 6. Opciones: cuál elegimos y por qué
- **WebSockets con Laravel Reverb** (2026-12-31, decisión del usuario). Se descartó consultar cada pocos segundos (polling) porque el usuario quiere ver el estado al instante, como en un cine. Se descartó Socket.IO porque necesita un servidor de Node aparte; Reverb es de Laravel y avisa directo desde el backend.
- **Canal público por día** (propuesta). Un canal por día sirve para todos los peluqueros y, como no lleva datos personales, no necesita sesión.
- **Datos al final** (2026-12-31). El ticket los pedía en el paso 2; se cambió para que la persona escriba sus datos solo si encontró horario, como el prototipo y la página de servicio («Después eliges peluquero, día y hora»).
- **Apartado de 10 minutos** (2026-12-31). Da margen a quien reserva con los niños al lado. El costo: si alguien cierra la pestaña, el horario queda en proceso hasta 10 minutos.
- **Mínimo 2 horas de anticipación** (2026-12-31). Da tiempo al local y a la clienta, y evita choques con quien llega sin cita. Encaja con el recordatorio: casi toda cita queda con más de 2 horas.
- **Solo la semana actual** (2026-12-31, decisión del cliente). Se reserva de lunes a domingo de la semana en curso. El costo: al final de la semana quedan pocos días; la semana nueva se abre el lunes a las 12 de la noche. La regla vive en `config/booking.php` por si el cliente la cambia.
- **El peluquero se elige siempre** (2027-01-01, decisión del usuario). Se descartó «Sin preferencia».
- **La confirmación es de RQ-10** (2027-01-01). RQ-10 viene del contrato y pide WhatsApp y correo; la regla 2.2 no deja mezclar requerimientos. RQ-09 se queda con el recordatorio, que sí pide su ticket.
- **Recordatorio para toda cita** (2027-01-01, decisión del usuario). Ayuda a que nadie olvide su cita. Como no hay casilla, el formulario lo dice debajo del WhatsApp y la política de datos lo incluye entre sus finalidades: así cumple el permiso que pide Meta para escribir primero y la Ley 1581. El costo: una plantilla de Meta por cada cita, no solo por las que la pedían.
- **Cancelar y mover dentro de RQ-09, solo para administradoras** (2027-01-01). Ningún otro ticket tenía los botones; el cliente pide el cambio por WhatsApp, como hoy.
- **Aviso automático al cancelar o mover** (2027-01-01). Al cliente le llega el cambio sin que la administradora le escriba. El costo: 2 plantillas más aprobadas por Meta.
- **El envío de plantillas lo agrega RQ-09** (2027-01-01, decisión del usuario). La definición de RQ-08 deja los recordatorios en RQ-09 y su cliente de WhatsApp no envía plantillas; si cada ticket esperara al otro, los mensajes nunca saldrían. Se agrega como un método del cliente que ya existe, para no crear un segundo cliente de WhatsApp.
- **Nombres de las plantillas en inglés** (2027-01-01, regla de idioma). El nombre es técnico; el texto que lee el cliente va en español.
- **Ausencias de días y horas dentro de RQ-09** (2027-01-01). Sin ellas, la reserva ofrecería horarios de alguien que no va a estar. Tocan las carpetas de RQ-05, por eso esta rama llega a `main` después de RQ-05.
- **Guardar una ausencia no cancela citas** (propuesta). Cancelar sin revisar podría dejar a un cliente sin cita por un error; la administradora decide con cada una.
- **Mover con las reglas de la reserva, menos las 2 horas** (2027-01-01, decisión del usuario). Evita que el panel ofrezca horarios que no existen, pero deja resolver lo urgente: si Laura se enferma a las 9:00, su cita de las 10:00 pasa a otro peluquero.
- **Historial de cada cita** (2027-01-01, decisión del usuario). Nada de lo que pasó con una cita se pierde al moverla o cancelarla. Se guarda en una tabla aparte (`appointment_versions`) con solo lo que puede cambiar, para no repetir los datos personales del cliente (Ley 1581). La cita conserva su campo `version` para que dos administradoras no se pisen al guardar.
- **Identificación por la cookie de sesión** (2026-12-31). No necesita cuenta ni datos para apartar, y la sesión ya existe por Sanctum.
- **Precio y duración del momento** (2026-12-31). Si el servicio cambia después, la cita conserva lo que se le mostró a la persona.
- **El bloqueo de dobles reservas en la base de datos.** Dos revisiones en el código al mismo tiempo podrían dejar pasar las dos; la base no. Las pruebas corren en sqlite, así que la concurrencia real se prueba en la base local de Postgres.
- **Los valores en un solo lugar del backend**: semana, anticipación, duración del apartado y paso de 30 minutos, para cambiarlos sin tocar la lógica.

## 7. Organización en `frontend/src/` y `backend/`
Propuesta; se ajusta al implementar.

**Backend**
- Migraciones de las tablas `appointments` (citas y apartados), `appointment_versions` (historial) y `worker_absences` (ausencias), con la extensión `btree_gist` de Postgres para bloquear los choques (diagrama aprobado en el paso 0.2).
- `app/Enums/AppointmentStatus.php`, `app/Models/Appointment.php`, `app/Models/AppointmentVersion.php` y `app/Models/WorkerAbsence.php`.
- `app/Support/BusinessTime.php`: el fin de la semana actual.
- `app/Actions/Booking/`: calcular horarios libres, apartar, soltar, confirmar y programar el recordatorio.
- `app/Actions/Appointments/`: listar, cancelar, mover y guardar cada versión en el historial.
- `app/Actions/Workers/`: guardar y borrar ausencias, y buscar las citas que chocan.
- `app/Http/Controllers/Api/Booking/`, `Api/Appointments/` y `Api/Workers/`, con sus `app/Http/Requests/`.
- `app/Http/Resources/`: el horario, el peluquero para la reserva, la cita, su historial y la ausencia.
- `app/Events/Booking/`: el cambio de un horario que se publica por Reverb.
- `app/Integrations/WhatsApp/WhatsAppClient.php` (de RQ-08): el método `sendTemplate`, con el número del cliente, el nombre de la plantilla y sus datos.
- `app/Jobs/`: el recordatorio y los avisos de cancelación y cambio, que usan `sendTemplate`.
- `routes/api/booking.php` (público), `routes/api/appointments.php` (administradoras) y las ausencias en `routes/api/workers.php`.
- `config/booking.php` (semana, anticipación, apartado y paso) y la configuración de Reverb.
- `tests/Feature/Api/Booking/`, `Api/Appointments/` y `Api/Workers/`: una prueba por endpoint, más las de horarios, apartado, historial, ausencias, recordatorio y concurrencia.
- Las pruebas de Postgres (grupo `pgsql`: la regla de la base contra los choques y varios clientes a la vez) se corren aparte, en una base vacía cuyo nombre termina en `_test`: `TEST_PGSQL_DATABASE=kortesitoskids_test php artisan test --group=pgsql`. `php artisan test` no las incluye.

**Frontend**
- `config/apiEndpoints.js`: los grupos `booking` y `appointments`, y las ausencias en `workers`.
- `config/realtimeClient.js`: el único cliente de WebSockets (Laravel Echo), como `apiClient.js` para HTTP.
- `lib/dateTime.js`: el fin de la semana actual y los formatos nuevos (regla 1.7).
- `services/bookingService.js`, `services/appointmentService.js` y `services/absenceService.js`, con sus stores `booking.js`, `appointment.js` y `absence.js`. Los pasos de la reserva dejan de llamar a los servicios directamente (regla 1.5).
- `components/public/booking/`: los pasos actuales sin «Sin preferencia», los tres estados de cada horario, la cuenta regresiva y el aviso de semana sin horarios.
- `views/public/booking/Booking.vue`.
- `components/admin/appointments/` y `views/admin/appointments/Appointments.vue`: la lista, los filtros, el detalle con su «Historial», cancelar y mover. La ruta `/admin/appointments` y su entrada en el menú del panel.
- `components/admin/workers/`: la sección de ausencias en la ficha del peluquero (`views/admin/workers/TeamMember.vue`). Toca archivos de RQ-05.
- `components/auth/shared/PrivacyPolicyContent.vue` pasa a `components/shared/`, porque también lo usa la reserva (regla 4.1).
- Se corrige el texto «Te enviamos la confirmación a: WhatsApp y correo» del prototipo.
- La política de datos agrega entre sus finalidades los recordatorios y avisos de la cita por WhatsApp.

**Reglas**
- `rules.md` 1.4: `laravel/reverb` en el backend; `laravel-echo` y `pusher-js` en el frontend (solo dentro de `config/realtimeClient.js`).
- `rules.md` 1.5: `realtimeClient.js` es el único cliente de tiempo real y solo lo usa `services/`.
- `rules.md` 1.6: los mensajes de tiempo real no usan la forma de las respuestas de la API.
- `rules.md` 4.1: `realtimeClient.js` en `config/`, y las carpetas `admin/appointments/` (RQ-09) y `admin/workers/` (también RQ-09, por las ausencias).
- `rules.md` 4.2: la carpeta `app/Events/`. Los canales son públicos, así que no hace falta `routes/channels.php`: Laravel solo lo usa para los canales privados.

**Plantillas de WhatsApp** (nombre en inglés, texto en español; el texto se puede ajustar al crearlas en Meta)
- `appointment_reminder`: «Hola {{1}}, te recordamos tu cita de {{2}} con {{3}} el {{4}} a las {{5}}. Te esperamos en Kortesitos Kids.» (nombre, servicio, peluquero, fecha y hora).
- `appointment_moved`: «Hola {{1}}, tu cita de {{2}} cambió: ahora es el {{3}} a las {{4}} con {{5}}.» (nombre, servicio, fecha, hora y peluquero nuevos).
- `appointment_cancelled`: «Hola {{1}}, tu cita de {{2}} del {{3}} a las {{4}} fue cancelada. Puedes reservar otra cuando quieras desde nuestra página.» (nombre, servicio, fecha y hora).
- `appointment_confirmed` es de RQ-10.

**Acuerdo con RQ-08**
- RQ-09 agrega `sendTemplate` al cliente de WhatsApp de RQ-08, sin cambiar sus otros métodos.
- El agente de RQ-08 marca como resuelto su «Por confirmar» sobre quién envía los recordatorios, y avisa antes de cambiar la forma de enviar mensajes del cliente.
- Un solo grupo de hasta 5 números de prueba para el bot y las citas (`WHATSAPP_TEST_RECIPIENT`).

**Tareas del usuario**
- Railway: un servicio con Reverb y una tarea programada para los recordatorios, en testting y en producción, con sus variables.
- Vercel: las variables de conexión de Reverb.
- Meta: crear las 3 plantillas con su nombre en inglés y el idioma español, y revisar su precio antes de producción.
- Jira: el alcance nuevo en la descripción de KOR2004-17 (Claude deja el comentario).
- Avisar a Andrés:
  - Reverb en la regla 1.4.
  - No tocar `components/public/booking/`, `views/public/booking/`, `components/admin/appointments/` ni `views/admin/appointments/`.
  - En `components/public/home/HomeSteps.vue` el paso «Elige tu peluquero» dice «O deja que te asignemos el primero libre.», y eso ya no existe.
- Avisar al agente de RQ-08: el acuerdo de arriba.

## 8. Preguntas abiertas
1. **Mover a la semana siguiente:** al mover se respeta la semana actual, así que si Laura se enferma el viernes, Ana no puede pasar sus citas al lunes siguiente. Propuesta: dejarlo así y revisarlo si el salón lo pide.
2. **Límite de consultas por IP** (observación del 2027-01-01): las rutas públicas de la reserva aceptan 60 consultas por minuto por IP, sumando las cuatro (paso 1.3). Se va a cambiar. Por confirmar: cómo se contará y si el cambio también aplica a los límites de apartar y de confirmar (pasos 1.4 y 1.5), que hoy son provisionales: 10 por minuto por sesión y 30 por IP cada uno.

## 9. Checklist

**Parte 0 — Preparación**
- [x] 0.1 Definición aprobada por el humano y la IA
- [x] 0.2 Diagrama DBML de las tablas de citas, historial y ausencias revisado
- [x] 0.3 Reglas 1.4 (Reverb, `laravel-echo` y `pusher-js`), 1.5 (`realtimeClient.js`), 1.6 (mensajes de tiempo real), 4.1 (`admin/appointments/`) y 4.2 (`app/Events/` y `routes/channels.php`), con acuerdo del equipo
- [x] 0.4 Acuerdo con RQ-08 sobre las 3 plantillas y el envío
- [x] 0.5 Alcance nuevo en Jira

**Parte 1 — Reserva sin cuenta**
- [x] 1.1 Migración, modelo y estados de la cita
- [x] 1.2 Cálculo de horarios libres (franjas, local, días especiales, citas, apartados, semana actual y 2 horas), con sus pruebas
- [x] 1.3 Peluqueros de un servicio y horarios de un día (rutas públicas)
- [x] 1.4 Apartar y soltar un horario, ligado a la sesión, con su límite por conexión
- [x] 1.5 Confirmar la cita, con autorización de datos y precio del momento
- [x] 1.6 Bloqueo de dobles reservas en la base, probado con dos peticiones a la vez en Postgres
- [x] 1.7 Frontend: endpoints, servicio, store y pasos en el orden nuevo, con sus tres estados
- [x] 1.8 La página del servicio abre la reserva con el servicio elegido
- [x] 1.9 Política de datos en `components/shared/`, con los recordatorios y avisos por WhatsApp, y textos corregidos

**Parte 2 — Tiempo real**
- [x] 2.1 Reverb instalado y configurado en local
- [ ] 2.2 Publicar los cambios de cada horario en el canal del día
- [ ] 2.3 Pantalla con libre, en proceso y reservado, cuenta regresiva y aviso al último minuto
- [ ] 2.4 Reconexión y funcionamiento sin Reverb

**Parte 3 — Con sesión iniciada**
- [ ] 3.1 Datos desde la cuenta, sin pedir la autorización otra vez
- [ ] 3.2 Pedir solo el WhatsApp si la cuenta no lo tiene
- [ ] 3.3 El apartado sigue al iniciar sesión a mitad del camino

**Parte 4 — Citas en el panel**
- [ ] 4.1 Lista de citas para administradoras, con filtros y páginas en el servidor
- [ ] 4.2 Cancelar una cita
- [ ] 4.3 Mover una cita con las reglas de la reserva, hasta que empieza
- [ ] 4.4 Historial de cada cita, guardado en la misma operación que el cambio
- [ ] 4.5 Sección «Historial» en el detalle de la cita

**Parte 5 — Ausencias**
- [ ] 5.1 Migración y modelo de las ausencias
- [ ] 5.2 Guardar y borrar ausencias de un día, de varios días y de unas horas
- [ ] 5.3 Los horarios libres descuentan las ausencias
- [ ] 5.4 Lista de las citas que chocan con una ausencia nueva
- [ ] 5.5 Sección de ausencias en la ficha del peluquero

**Parte 6 — WhatsApp**
- [ ] 6.1 Traer `RQ-08-whatsapp-bot` a esta rama y agregar `sendTemplate` a su cliente de WhatsApp
- [ ] 6.2 Recordatorio 2 horas antes para toda cita: revisión antes de enviar, cancelación, cambio de hora y sin duplicados
- [ ] 6.3 Aviso al cancelar y al mover
- [ ] 6.4 Prueba en testting con los números de prueba de Meta

**Cierre**
- [ ] 7.1 Verificación mínima (AGENTS.md): build, pruebas, Pint, curl y navegador de 360 a 1920 px
- [ ] 7.2 Auditoría propia
- [ ] 7.3 Auditoría cruzada
- [ ] 7.4 Ticket en «En revisión»
