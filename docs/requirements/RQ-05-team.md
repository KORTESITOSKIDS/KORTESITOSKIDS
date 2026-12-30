# RQ-05 — Equipo de trabajo

Ticket: KOR2004-13. Alcance acordado en el comentario 10257 de Jira (2026-12-19, actualizado el 2026-12-21). El horario del local entró al RQ-05 el 2026-12-23 (antes era el ticket aparte «Calendario del local»).

## 1. Qué es y para qué
El administrador arma su equipo desde la app: invita a cada persona, define su tipo y arma las franjas en que trabaja, sobre el horario del local y sus días especiales. Así las reservas (RQ-09) ofrecen solo horas reales, con personas que de verdad están en el local.

Hoy no existe esta parte: el prototipo tiene pantallas con datos de ejemplo, y las cuentas del equipo solo se crean con un comando de consola, sin fila en `workers`.

## 2. Alcance: qué incluye y qué no

Se hace en tres partes, en este orden:

| Orden | Parte | Qué incluye |
|---|---|---|
| 1 | **Parte 1: cuentas** (hecha) | Invitaciones, registro del equipo, tipos, datos propios, desactivar y reactivar |
| 2 | **Parte 2: horario del local** | Horario semanal del local y días especiales |
| 3 | **Parte 3: franjas** | Franjas de cada trabajador, por día de la semana |

Incluye:
- Invitar administradores y trabajadores por correo, con un enlace único.
- Página de registro solo para el equipo.
- Tipos de trabajador propios, como «Manicurista».
- «Mi cuenta» del equipo: cambiar el propio WhatsApp y la contraseña.
- Desactivar y reactivar personas del equipo.
- Franjas de trabajo semanales de cada trabajador, dentro del horario del local: hasta 6 por día.
- Página de cada persona en «Equipo», con sus datos, sus franjas y, solo para consultar, los servicios que hace.
- Foto de cada persona del equipo y descripción breve de cada trabajador, que carga el administrador (pasaron de RQ-16 el 2026-12-21).
- Filtros en la lista de «Equipo»: buscar por nombre o correo, por rol y, dentro de «Trabajadores», por tipo (pedido el 2026-12-21).
- Rediseño de la lista de «Equipo» (aprobado el 2026-12-22): secciones «Por aceptar», «Activos» y «Desactivados» (plegada); el estado solo cuando no es el normal; una sola fila de filtros (Todos, Administradores y cada tipo); en el celular, filas compactas y los botones junto al título; tarjetas en 2 y 3 columnas en tablet y computador; iniciales con colores de la marca; «Reenviar» en la fila de una invitación vencida.
- Mejoras de la página de cada persona (aprobado el 2026-12-22): la foto se toca para verla en grande y cambiarla desde ahí; logo de WhatsApp; botones para copiar el correo, el WhatsApp y el ID de la cuenta; «Miembro desde» e «Invitado por».
- Horario semanal del local y días especiales: los marca el administrador en «Negocio» y los ven los clientes y el equipo (parte 2, 2026-12-23).

No incluye:
- Asignar servicios: se hace solo en el editor de servicios (RQ-04).
- Que la app marque sola los festivos: los marca siempre el administrador, a mano.
- Días especiales de varios días seguidos, dos horarios el mismo día y el aviso «Abierto ahora».
- Avisar al cerrar un día que ya tiene citas: RQ-09.
- Que el asistente de WhatsApp lea el horario: RQ-08.
- Inasistencias y cambios de franja para un solo día: ticket aparte, después de RQ-09 y RQ-10 (comentario 10256).
- Reservas en la página del trabajador: RQ-09.
- Mostrar a los clientes las tarjetas del equipo («Sobre nosotros» y la reserva) y las calificaciones: RQ-16.
- Cambiar el rol de una persona, o su correo.
- Recuperar la cuenta de alguien que perdió el acceso a su correo y olvidó su contraseña.
- Comisiones.

## 3. Cómo funciona

### 3.1 Invitar
1. En «Equipo», el administrador toca «Invitar» y escribe nombre, correo y rol (administrador o trabajador). Para un trabajador también elige su tipo.
2. Se crea la cuenta **apagada** y sin contraseña. Si el rol es trabajador, también su fila en `workers`.
3. Se envía el correo con el enlace. El enlace dura 48 horas y sirve una sola vez.
4. El administrador puede **reenviar** (código nuevo; el anterior deja de servir) o **cancelar** (se borra la cuenta apagada; si era de un cliente, sigue siendo cliente).

Cada administrador puede invitar hasta 5 veces por minuto. Ese contador es el mismo de desactivar, reactivar y cambiar la contraseña en «Mi cuenta», y cuenta cada intento, salga bien o mal (2026-12-29, decisión del usuario).

### 3.2 Aceptar
1. La persona abre el enlace. La app quita el código de la dirección, como en «Restablecer contraseña».
2. Ve su nombre, su correo y su rol. Escribe su WhatsApp, crea una contraseña de 8 a 64 caracteres (la misma regla de los clientes, acordada el 2026-12-21) y acepta los términos del equipo. Un cliente que pasa al equipo conserva su WhatsApp y su contraseña; si no tiene contraseña porque usaba Google, crea una.
3. La cuenta se enciende con su rol y entra a su panel.
4. Desde ahí entra siempre con «Iniciar sesión», con correo y contraseña. El equipo no usa Google.
5. Si en ese navegador otra pestaña tenía abierta la sesión de otra persona, esa pestaña se recarga sola y deja de mostrar sus datos. Lo mismo pasa al iniciar o cerrar sesión (decidido el 2026-12-22).

### 3.3 Tipos
- Peluquero y Barbero ya existen. El administrador crea otros y les cambia el nombre.
- Un tipo que alguien usa no se borra: se apaga, y ya no se puede elegir para personas nuevas.

### 3.4 Horario del local (parte 2)
**El administrador**, en «Negocio» → pestaña nueva «Horario». La pestaña «Ubicación y horario» pasa a llamarse «Ubicación».
- **Horario semanal:** los 7 días en un tablero. Al tocar un día se abre su ventana (`BottomSheet`): «Abierto» o «Cerrado» y, si abre, la hora de apertura y la de cierre en una lista cada 30 minutos, de 6:00 am a 10:00 pm. «Usar este horario también el» copia esas horas a otros días, y «Guardar» guarda solo lo de esa ventana (2026-12-24). Puede quedar cerrado los 7 días; la web muestra entonces «Lunes a domingo: Cerrado».
- **Días especiales:** «Agregar día especial» abre una ventana (`BottomSheet`) con la fecha (desde hoy hasta un año adelante), el motivo (hasta 100 caracteres) y «Cerrado» u horas propias de la misma lista. Cada uno es de un solo día y ese día reemplaza al horario semanal, para todo el equipo. Los marca siempre el administrador: la app nunca marca festivos sola.
- **La lista:** arriba, los próximos. Al tocar uno se abre la misma ventana para cambiarlo, con «Quitar este día especial» (pide confirmación). Abajo, la sección plegada «Ya pasaron», solo para mirar: los días que pasaron se guardan, pero no se cambian ni se quitan.
- **Guardar con una pantalla vieja:** si otra persona cambió el horario o el día especial mientras la pantalla estaba abierta, la app avisa y no guarda hasta mostrar la versión nueva (409, como RQ-04).

**Los clientes**, en el footer y en «Sobre nosotros» → «Cómo llegar»:
- El horario semanal agrupado, por ejemplo «Lunes a sábado: 9:00 am a 7:00 pm».
- Debajo, «Días especiales», por ejemplo «Jueves 25 de diciembre: Navidad, cerrado». Cada uno aparece 30 días antes y desaparece cuando pasa. Si no hay ninguno cerca, esa parte no se muestra.
- Desaparece la línea «Festivos: por confirmar».

**Por dentro:**
- Las horas se guardan en hora de Bogotá y los días especiales como día del calendario (`rules.md` 1.7).
- El horario de hoy pasa solo a la tabla nueva (lunes a sábado de 9:00 am a 7:00 pm, domingo de 9:00 am a 5:00 pm) y se quita el campo de texto `hours`.

### 3.5 Franjas (parte 3)
- Una franja es un bloque de horas en que la persona está en el local ese día. No limita la cantidad de servicios.
- Cada trabajador tiene su propio horario por día de la semana, y se repite cada semana hasta que el administrador lo cambie. Un día sin franjas es día libre.
- Hasta 6 franjas por día, en horas de 30 minutos, dentro del horario del local de ese día, sin cruzarse ni quedar pegadas: «9:00 am a 1:00 pm» y «1:00 pm a 3:00 pm» se unen en una sola (decidido el 2026-12-27).
- Se ven en un calendario hecho a mano: en el computador, los 7 días en columnas con las horas hacia abajo, desde la apertura más temprana hasta el cierre más tarde de la semana; en el celular, un día a la vez. Las horas cerradas van rayadas y una franja por fuera, en rojo. Al tocar un día o una franja se cambia el día completo, con las horas de la lista, que solo ofrece las del horario del local: en un panel al lado del calendario desde 1280 px y en una ventana en pantallas más chicas. Sin librería ni arrastre (decidido el 2026-12-28; antes, una fila por día).
- No hay vista de todo el equipo junto por ahora: puede venir en su propio ticket, cuando las reservas la necesiten (decidido el 2026-12-27).
- El trabajador ve su horario, sin poder cambiarlo, y debajo los próximos días especiales (decidido el 2026-12-23).
- En la lista de «Equipo», la tarjeta de un trabajador sin franjas dice «Falta horario», y la de uno con alguna franja por fuera del horario del local, «Revisar horario». Al tocarla se abre su pestaña «Horario». Los administradores, las personas desactivadas y las invitaciones vencidas no llevan marca: en una vencida lo urgente es reenviarla (2026-12-28).

### 3.6 Datos propios
- Cada persona del equipo cambia su WhatsApp y su contraseña en «Mi cuenta».
- Nombre, tipo y franjas los cambia el administrador.

### 3.7 Desactivar y reactivar
- Desactivar apaga la cuenta: la persona queda fuera en su próxima acción y no aparece en reservas. Esa acción cierra su sesión y la app la lleva a «Iniciar sesión» con «Tu cuenta está desactivada.»; en ese mismo aparato otra persona puede entrar (2026-12-28).
- La app avisa cuántas citas pendientes tiene y no las cancela (el aviso funciona cuando existan citas, con RQ-09).
- Nunca se borra a alguien que ya aceptó: se conserva su historial. Si vuelve, se reactiva con sus mismas franjas.
- Desactivar o reactivar a cualquier persona del equipo, administrador o trabajador, pide la contraseña de quien lo hace, en la misma ventana. Hasta 5 intentos por minuto (2026-12-29, decisión del usuario).

### 3.8 Administradores
- Puede haber varios. No atienden clientes, por eso no tienen tipo ni franjas.
- Para invitar a otro administrador se pide la contraseña otra vez, y se avisa por correo a los demás administradores.
- Siempre queda al menos un administrador activo: el último no se puede desactivar, ni desde el panel ni con el comando.

### 3.9 Foto y descripción (lote 7)
- Foto: la tiene cualquier persona del equipo y se guarda en `users.avatar`, el mismo campo de la foto de Google.
- Solo un administrador sube fotos: la de cualquier persona en su página de «Equipo», y la suya en «Mi cuenta». El trabajador ve su foto en «Mi cuenta», pero no la cambia.
- La foto es el botón (2026-12-22): al tocarla se ve en grande, y quien puede cambiarla tiene «Cambiar foto» ahí mismo. Sin foto, el administrador va directo a la ventana para agregarla. Un ícono de cámara avisa que se puede cambiar. En la página de la persona mide 112 px en el celular y 128 px desde tablet.
- La foto se sube cuando la persona ya aceptó la invitación, para que no queden fotos sueltas si se cancela.
- Formato: JPG, PNG o WebP de hasta 10 MB. El servidor la reduce a máximo 600 px y la guarda en WebP con calidad 80 % (`rules.md` 4.5). Al cambiarla o quitarla se borra la anterior de R2, solo si la subimos nosotros. Sin foto se ve la inicial.
- Descripción: solo los trabajadores, porque los administradores no atienden clientes. Máximo 160 caracteres, en «Editar datos». Por ejemplo, «Especialista en cortes para bebés. Paciente y divertida».
- En RQ-05 solo se ven en el panel. A los clientes las muestra RQ-16, en «Sobre nosotros» y en la reserva. Antes de publicar una foto, el dueño debe tener la autorización escrita del trabajador (decisión anotada en RQ-16).

### 3.10 Datos de la persona (2026-12-22)
- «ID de la cuenta»: el `id` (UUID) de la persona, el mismo de la dirección de su página, para buscarla rápido si algo falla en la app.
- Se copian con un botón el correo, el WhatsApp (sin espacios, por ejemplo `+573001234567`) y el ID. Un aviso confirma la copia; si el navegador no deja copiar, el aviso pide hacerlo a mano.
- «Miembro desde»: el día en que aceptó la invitación; si la cuenta se hizo sin invitación (por comando), el día en que se creó.
- «Invitado por»: el nombre del administrador que la invitó, si existe.
- Mientras la invitación está pendiente no salen «Miembro desde» ni «Invitado por», y la foto no se toca.

## 4. Casos de uso
- **Laura, peluquera nueva:** el administrador la invita como trabajadora, tipo Peluquero. Laura acepta el miércoles. Después el administrador la marca en los servicios que hace y arma sus franjas: lunes a viernes de 9:00 am a 1:00 pm y de 2:00 pm a 6:00 pm.
- **Camila, que ya era clienta:** el administrador crea el tipo «Manicurista» y la invita. La app avisa que ese correo es de una clienta. Camila sigue siendo clienta hasta que acepta; entonces su rol cambia y conserva su contraseña y su WhatsApp.
- **Carlos, con el correo mal escrito:** el administrador cancela la invitación y lo invita otra vez con el correo bueno.
- **Un nuevo administrador:** se invita con nombre, correo y rol, sin tipo ni franjas. Los demás administradores reciben un aviso.
- **Laura deja el local:** el administrador la desactiva. Deja de aparecer en reservas y su historial se conserva.
- **Navidad:** el 1 de diciembre, Ana marca «25 de diciembre: Navidad, cerrado». Desde ese momento los clientes lo ven en el footer y en «Cómo llegar», y Laura en su horario. El 26 deja de verse, y Ana lo encuentra en «Ya pasaron».
- **Dos administradores a la vez:** Sofía cambia el domingo para que cierre a las 3:00 pm. Ana, con la pantalla abierta desde antes, cambia el lunes y guarda. La app le avisa que otra persona cambió el horario, y el cambio de Sofía no se pierde.

## 5. Casos reales y validaciones

| Caso | Qué hace la app |
|---|---|
| El enlace venció | Avisa «El enlace venció. Pide al administrador que te lo reenvíe.» y el administrador la reenvía |
| Se usa un enlace viejo después de reenviar | No sirve |
| Alguien adivina o comparte un enlace usado | No sirve: es de un solo uso y solo se guarda su huella |
| La persona tiene otra sesión abierta al abrir el enlace | Al aceptar, entra con su cuenta nueva y la otra sesión se cierra |
| Un cliente que pasa al equipo tenía su sesión abierta en otro aparato | Esa sesión se cierra en su siguiente acción y lleva a «Iniciar sesión»; el aparato donde aceptó sigue dentro y las sesiones de otras personas no cambian (2026-12-29) |
| Una cuenta pendiente intenta entrar con Google, con «Olvidé mi contraseña» o con el comando para activar cuentas | No puede: está apagada hasta aceptar, y el comando no la activa (probado el 2026-12-21) |
| Alguien del equipo intenta entrar con Google | «Las cuentas del equipo entran con correo y contraseña»; Google no une la cuenta ni cambia su foto |
| Se intenta crear un trabajador con el comando | El comando solo crea administradores; los trabajadores se invitan desde «Equipo» |
| Se intenta desactivar con el comando a alguien con la invitación pendiente | No deja: la invitación se cancela desde «Equipo» |
| Se invita a un correo que ya está en el equipo | No deja: ya es parte del equipo |
| Dos administradores invitan el mismo correo a la vez | Solo una invitación se crea |
| Se intenta desactivar al último administrador | No deja |
| Se desactiva a un administrador con invitaciones pendientes | Sus invitaciones pendientes se cancelan |
| Se desactiva o se reactiva a alguien del equipo sin la contraseña, con una equivocada o más de 5 veces en un minuto | No deja: «Escribe tu contraseña para desactivar una cuenta.» (o «reactivar»), «La contraseña no es correcta.» o «Demasiados intentos. Espera un momento e inténtalo de nuevo.» (2026-12-29) |
| La lista del equipo se está actualizando cuando se edita, se desactiva o se reactiva a alguien, o se reenvía o se cancela una invitación | La respuesta que llega tarde no deshace el cambio: se descarta y la lista se pide otra vez (2026-12-29) |
| Una franja se sale del horario del local, se cruza con otra o queda pegada a otra | No deja guardarla |
| El administrador intenta marcar una séptima franja el mismo día | No deja: «Puedes marcar hasta 6 franjas por día.» |
| «Mi horario» no se pudo actualizar y ya había un horario en pantalla | Lo deja a la vista, avisa con «Reintentar» y deja un botón «Reintentar» en la pantalla hasta que cargue (2026-12-30) |
| El local acorta su horario | Avisa qué franjas quedaron por fuera, sin cambiarlas sola |
| Se guarda un día y otro tiene una franja que quedó por fuera | Guarda: solo se revisan las franjas nuevas o cambiadas. La que quedó por fuera sigue en rojo hasta que el administrador la cambie (2026-12-28) |
| Un tipo está en uso | No se puede borrar, solo apagar |
| Un administrador invita más de 5 veces en un minuto, por ejemplo probando contraseñas para invitar a un administrador | No deja: «Demasiados intentos. Espera un momento e inténtalo de nuevo.» Al minuto puede seguir (2026-12-29) |
| Se envían muchas invitaciones el mismo día | Hay un límite diario, para no gastar los 300 correos diarios de Brevo. El aviso a los demás administradores cuando se invita a uno nuevo sale aunque ya se haya llegado al límite, porque es de seguridad; sí cuenta para el límite (2026-12-28) |
| La foto pesa más de 10 MB o no es JPG, PNG o WebP | No deja subirla |
| La descripción pasa de 160 caracteres | No deja guardarla |
| Se sube la foto de alguien que no ha aceptado la invitación | No deja: se sube cuando acepte |
| Un trabajador quiere cambiar su foto | No ve el botón; se la cambia un administrador |
| Un día cierra antes de abrir, o una hora no está en la lista | No deja guardar |
| Dos días especiales en la misma fecha | «Ya hay un día especial el 25 de diciembre.» |
| Un día especial con fecha pasada o a más de un año | No deja guardarlo |
| Se intenta cambiar o quitar un día que ya pasó | No se puede: «Ya pasaron» es solo para mirar |
| Otra persona cambió el horario o el día especial mientras la pantalla estaba abierta | Avisa y no guarda hasta mostrar la versión nueva |
| Otra persona quitó el día especial que se está cambiando | Avisa que ya no existe |

## 6. Opciones: cuál elegimos y por qué

| Tema | Elegimos | Descartamos | Por qué |
|---|---|---|---|
| Crear cuentas | Invitación con enlace | Contraseña temporal por correo | La persona crea su propia contraseña y confirma que el correo es suyo |
| Ingreso del equipo | Correo y contraseña | Google | Cuentas de trabajo bajo control del local |
| Registro | Página propia del equipo | Registro de clientes | Pide otros datos y no debe ser público |
| Desactivar o reactivar a alguien del equipo | Con la contraseña de quien lo hace, sea administrador o trabajador (2026-12-29, decisión del usuario) | Un toque, o la contraseña solo para reactivar administradores | Cambia quién puede entrar a la app: una sesión abierta en el computador del local no basta para sacar a alguien ni para devolverle el acceso. El correo de aviso a los demás administradores queda para después: Brevo ya está en 300 de 300 |
| Cuándo se crea la cuenta | Al invitar, apagada | Al aceptar | El administrador puede armar sus franjas antes de que acepte |
| Servicios | Solo en el editor de servicios | También en «Equipo» | Un solo lugar decide quién hace qué |
| Franjas | Del trabajador, dentro del horario del local | Todos con el horario del local | Laura trabaja 8 horas y Camila 4 |
| Cómo se arman las franjas | Calendario hecho a mano, con un panel al lado o una ventana, que cambia el día completo (2026-12-28) | EventCalendar o FullCalendar; una fila por día (2026-12-27) | Se ve el horario como tal. Sin la vista de todo el equipo no hace falta una librería, y el día completo mantiene juntas sus reglas y la copia a otros días. Solo se pierde el arrastre |
| Vista de todo el equipo | Después, en su propio ticket (2026-12-27) | Dentro del RQ-05 | El ticket pide el horario de cada trabajador, y en el celular no caben 10 personas a lo ancho |
| Franjas por día | Hasta 6, sin cruzarse ni quedar pegadas (2026-12-27) | Hasta 2, o sin límite | Alcanza para cualquier día y protege la pantalla; subir el tope no cambia la tabla |
| Horario del local | Tabla semanal y otra de fechas especiales | Una sola tabla mezclada | Reglas claras y difícil confundir un festivo con el horario normal |
| Otras pestañas al cambiar la sesión | Aviso entre las pestañas del navegador (`BroadcastChannel`) y recarga | Esperar a que se vuelva a la pestaña, o un WebSocket | Limpia la pestaña en el momento, sin servidor ni librerías; las pestañas del mismo navegador son las únicas que comparten la sesión |
| Calendario del local | Dentro del RQ-05 | Ticket aparte | Menos tickets, y las franjas lo necesitan |
| Dónde se edita | Pestaña «Horario» en «Negocio» | Pantalla propia en el menú | Todo lo del local en un lugar; el menú también lo cambia RQ-18 |
| Horas | Lista cada 30 minutos, de 6:00 am a 10:00 pm | Cada 15 minutos, o el reloj del celular | Sin errores al escribir, y sirve igual para las franjas |
| Local cerrado los 7 días | Se permite | Exigir un día abierto | Decisión del usuario |
| Días especiales | Un día a la vez, marcados a mano | Rangos, o festivos marcados por la app | Simple, sin cambiar el diagrama; el local decide qué días abre |
| Dónde se ven | Footer, «Cómo llegar» y el horario del trabajador, desde 30 días antes | En ninguna parte, o desde que se marcan | Clientes y equipo se enteran con tiempo, sin alargar el footer |
| Hasta cuándo se marcan | Desde hoy hasta un año adelante | Sin límite | Evita errores con el año |
| Días que pasaron | Se guardan en «Ya pasaron», solo para mirar | Esconderlos o borrarlos | Responde qué días se cerró y sirve de guía el año siguiente |
| Pantalla vieja | Aviso 409 | Gana el último que guarda | No se pierde el cambio de otra persona |
| Hora guardada | Hora de Bogotá | Hora universal (UTC) | Se repite cada semana y no es un momento exacto |
| Hora del negocio en el servidor | Un solo reloj: `app/Support/BusinessTime.php` | Que cada archivo la calcule | Las franjas y las reservas (RQ-09) la reutilizan; decisión del usuario (2026-12-26) |

## 7. Organización en `frontend/src/` y `backend/`

Nombres propuestos; se confirman al programar cada parte.

**Backend, parte 1**
- `database/migrations/…_create_staff_invitations_table.php`
- `app/Models/StaffInvitation.php`; ajustes en `User.php`, `Worker.php` y `WorkerType.php`
- `app/Actions/Workers/`: `InviteStaff`, `ResendInvitation`, `CancelInvitation`, `AcceptInvitation`, `DeactivateStaff`, `ReactivateStaff`, `SaveWorkerType`
- `app/Http/Controllers/Api/Workers/`: equipo, invitaciones, aceptar invitación y tipos
- `app/Http/Requests/Workers/` y `app/Http/Resources/` del equipo
- `routes/api/workers.php`, cargado desde `routes/api.php`
- `app/Mail/Workers/WorkerInvitation/` (cuenta nueva) y `app/Mail/Workers/WorkerAccessGranted/` (cliente que pasa al equipo)
- Cambios en RQ-02: `SignInWithGoogle.php`, rutas de «Mi cuenta» para el equipo, `CreateUser`, `ActivateUser` y `DeactivateUser`
- `tests/Feature/Api/Workers/`: una prueba por endpoint
- Límite por minuto en «Invitar» (2026-12-29): `POST /admin/workers/invitations` usa el límite `account-password` de RQ-02, por cuenta, el mismo de «Mi cuenta» y de `PUT /admin/workers/status/{member}`
- Sesiones abiertas en otros aparatos (2026-12-29): `app/Http/Middleware/AuthenticateSession.php`, que reemplaza al de Sanctum en `config/sanctum.php`. Cada sesión guarda el rol con el que entró y se cierra si la cuenta cambia de rol

**Backend, parte 2: horario del local**
- Una migración que crea `business_hours` y `business_special_dates`, pasa el horario de hoy y quita `businesses.hours`
- `app/Models/BusinessHour.php` y `BusinessSpecialDate.php`; relaciones en `Business.php`
- `app/Actions/Business/`: `SaveBusinessHours`, `SaveSpecialDate`, `DeleteSpecialDate`
- `app/Http/Controllers/Api/Business/`: `BusinessHoursController` y `SpecialDateController`
- `app/Http/Requests/Business/`: `BusinessHoursRequest` y `SpecialDateRequest`; `UpdateBusinessRequest` deja de recibir `hours`
- `app/Http/Resources/`: `BusinessResource` (horario y días especiales), `BusinessHourResource`, `SpecialDateResource`
- `routes/api/business.php`: `PUT /admin/business/hours`, `POST /admin/business/special-dates`, y `PUT` y `DELETE /admin/business/special-dates/{specialDate}`
- `tests/Feature/Api/Business/`: una prueba por endpoint; se ajustan `BusinessShowTest` y `ManageBusinessTest`
- Hora del negocio (2026-12-26): `app/Support/BusinessTime.php`, el único que lee la zona. Lo usan `Business.php`, los días especiales y los límites diarios de correos (`SendVerificationCode` y `SendPasswordResetLink` de RQ-02, y `SendStaffInvitation`); su prueba es `tests/Feature/Support/BusinessTimeTest.php`

**Backend, parte 3: franjas**
- `2026_12_27_000000_create_worker_shifts_table.php`, `app/Models/WorkerShift.php` y `shifts()` en `Worker.php`
- `app/Enums/Weekday.php`: los nombres de los días, que también usa `BusinessHoursRequest`
- `app/Http/Requests/Workers/WorkerShiftsRequest.php`, `app/Actions/Workers/SaveWorkerShifts.php` y `app/Http/Controllers/Api/Workers/WorkerShiftsController.php`
- `routes/api/workers.php`: `PUT /admin/workers/shifts/{member}`, con la semana completa en cada guardado
- `app/Http/Resources/WorkerShiftResource.php`; `TeamMemberDetailResource` trae `shifts` y `shifts_updated_at`
- Franjas por fuera (2026-12-28): `covers()` en `BusinessHour.php` decide si una franja cabe; cada franja trae `outside_hours`, y `app/Actions/Workers/FindShiftsOutsideHours.php` nombra en el aviso de «Horario guardado.» a las personas activas o pendientes que quedaron por fuera (hasta 3 nombres; si son más, cuántas). Las franjas no se cambian solas y los días especiales no cuentan
- `tests/Feature/Api/Workers/WorkerShiftsTest.php`
- Lista del equipo: `TeamMemberResource` trae `schedule` (`missing`, `outside`, `ok` o vacío), que calcula `scheduleState()` en `Worker.php`; `TeamController` carga las franjas en la misma consulta (2026-12-28)
- `app/Http/Controllers/Api/Workers/OwnScheduleController.php`: `GET /worker/schedule`, con la semana del trabajador, el horario del local y los días especiales del próximo mes; su prueba, `OwnScheduleTest.php`

**Frontend, parte 1**
- `config/apiEndpoints.js`, `services/workerService.js`, `stores/worker.js`
- `views/admin/workers/Workers.vue` (lista) y la vista de cada persona
- `components/admin/workers/`: lista, «Invitar» en `BottomSheet`, datos, tipos y estados de carga. Reemplaza el prototipo `WorkerForm.vue` (usa `AppModal` y cajas de error propias) y quita las estrellas de `WorkerAdminList.vue` hasta RQ-16
- `views/auth/invitation/` y `components/auth/invitation/`: registro del equipo, en `AuthLayout`
- «Mi cuenta» del equipo, reutilizando `components/auth/account/`
- Página de la persona (2026-12-22): `components/shared/ProfilePhoto.vue` (la foto que se toca), `components/ui/overlays/ImageViewer.vue` (el visor), `components/ui/controls/CopyButton.vue` (copiar con aviso)
- `router/router.js` y, si hace falta, `router/navigation.js`
- Otras pestañas (2026-12-22): `composables/useSessionSync.js`, que usa `stores/session.js`
- Desactivar y reactivar con contraseña (2026-12-29): `components/ui/overlays/PasswordConfirmSheet.vue`, la ventana reutilizable que pide la contraseña antes de una acción; la usa `TeamMemberAccess.vue` y el servidor la revisa en `TeamMemberStatusRequest`. «La contraseña no es correcta.» vive una sola vez en `lang/es/validation.php`. El campo de contraseña pasa de `auth/shared/` a `components/ui/forms/PasswordField.vue`, porque lo usan auth y admin
- Cuenta desactivada con la sesión abierta (2026-12-28): `app/Actions/Auth/EndSession.php`, que usan `EnsureUserHasRole` y `RejectIfAuthenticated`; en el frontend, `config/apiClient.js` avisa cada 403 y `stores/session.js` lleva a «Iniciar sesión»

**Frontend, parte 2: horario del local**
- `config/apiEndpoints.js`, `services/businessService.js`, `stores/business.js`
- `lib/businessForm.js` (la pestaña «Ubicación» sin el horario); `lib/businessHours.js` (agrupa los días y elige los próximos días especiales); `lib/dateTime.js` (nombres de los días y la lista de horas)
- `components/admin/business/`: la semana, la lista de días especiales y su ventana, y la pestaña «Horario» en `BusinessForm.vue`
- `components/shared/BusinessHours.vue`: horario y días especiales. Lo usan el footer, «Cómo llegar» y, en la parte 3, el horario del trabajador.
- `AppFooter.vue` y `AboutLocation.vue`; se quita `parseHours` de `lib/format.js`

**Frontend, parte 3: franjas**
- El calendario en `components/shared/` (`ShiftWeekBoard.vue`, `ShiftDayColumn.vue` y `ShiftDayPicker.vue`), con sus cuentas en `lib/workerShifts.js`
- El horario de cada trabajador en `components/admin/workers/`: `TeamMemberSchedule.vue`, el formulario del día en `ShiftDayForm.vue` y `ShiftDayFields.vue`, y dónde se muestra, `ShiftDayPanel.vue` o `ShiftDaySheet.vue`
- Pestaña «Horario» en la página de cada trabajador, y su vista de solo lectura en el panel del trabajador, con los próximos días especiales
- La marca de la lista, `TeamScheduleBadge.vue`, en `TeamMemberCard.vue`

**Documentos**
- `rules.md` 4.4: el correo del trabajador lleva un enlace, no una contraseña temporal
- `rules.md` 1.7: «El horario del local y las franjas de los trabajadores se guardan en hora de Bogotá, porque se repiten cada semana y no son momentos exactos. Los días especiales se guardan como día del calendario, sin hora.»
- `rules.md` 4.1: la carpeta `business/` también la usa RQ-05 (aprobado el 2026-12-26)
- `rules.md` 1.7 y 4.2 (2026-12-26): solo `app/Support/BusinessTime.php` lee la zona del negocio, y la carpeta `app/Support/` entra a la lista

**Diagrama aprobado (2026-12-21; notas del horario del local actualizadas y aprobadas el 2026-12-24).** `business_hours` y `business_special_dates` las crea la parte 2 (horario del local).

```dbml
Table businesses {
  id bigint [pk, increment, note: 'Identificador del local']
  updated_by uuid [null, note: 'Administrador que hizo el último cambio']
  Note: 'CAMBIA. Datos del local. Se quita el campo hours (texto libre): el horario pasa a business_hours y los días especiales a business_special_dates'
}

Table business_hours {
  id uuid [pk, note: 'Identificador de la fila']
  business_id bigint [not null, note: 'Local al que pertenece el horario']
  weekday smallint [not null, note: 'Día de la semana: 1 = lunes, 7 = domingo']
  opens_at time [null, note: 'Hora en que abre, en hora de Bogotá, cada 30 minutos entre 6:00 am y 10:00 pm. Vacía si ese día está cerrado']
  closes_at time [null, note: 'Hora en que cierra, en hora de Bogotá, cada 30 minutos entre 6:00 am y 10:00 pm. Vacía si ese día está cerrado']
  updated_by uuid [null, note: 'Administrador que hizo el último cambio']
  created_at timestamp [note: 'Cuándo se creó la fila']
  updated_at timestamp [note: 'Cuándo se cambió por última vez. Sirve para avisar si otra persona cambió el horario']
  indexes {
    (business_id, weekday) [unique, note: 'Una sola fila por día']
  }
  Note: 'NUEVA. Horario del local: siete filas, una por día. Puede tener los 7 días cerrados. Es el lienzo donde se marcan las franjas del equipo'
}

Table business_special_dates {
  id uuid [pk, note: 'Identificador de la fecha']
  business_id bigint [not null, note: 'Local al que pertenece la fecha']
  date date [not null, note: 'Día del calendario, por ejemplo 2027-12-25. Desde hoy hasta un año adelante']
  opens_at time [null, note: 'Hora en que abre ese día, en hora de Bogotá. Vacía si está cerrado']
  closes_at time [null, note: 'Hora en que cierra ese día, en hora de Bogotá. Vacía si está cerrado']
  reason varchar(100) [not null, note: 'Motivo que se ve, por ejemplo «Navidad» o «Cierre temprano»']
  updated_by uuid [null, note: 'Administrador que hizo el último cambio']
  created_at timestamp [note: 'Cuándo se creó la fecha']
  updated_at timestamp [note: 'Cuándo se cambió por última vez. Sirve para avisar si otra persona lo cambió']
  indexes {
    (business_id, date) [unique, note: 'Una sola fila por fecha']
  }
  Note: 'NUEVA. Días especiales que marca el administrador a mano. Ese día reemplaza al horario semanal, para todo el equipo. Los que pasaron se guardan y se ven en «Ya pasaron»'
}

Table users {
  id uuid [pk, note: 'Identificador de la cuenta']
  name varchar [not null, note: 'Nombre de la persona']
  email varchar [unique, not null, note: 'Correo con el que entra']
  role varchar [not null, note: 'Rol: admin, worker o client']
  active boolean [not null, note: 'Si puede entrar. Queda en falso hasta que acepta la invitación']
  password varchar [null, note: 'Contraseña cifrada. Vacía hasta que acepta la invitación']
  creation_source varchar(24) [not null, note: 'Cómo se creó la cuenta. Para el equipo: invitation']
  created_by uuid [null, note: 'Administrador que creó la cuenta']
  avatar varchar(255) [null, note: 'CAMBIA (lote 7). Foto de la persona: el enlace de Google, o la ruta en R2 de la foto WebP que subió un administrador. Vacía: se ve la inicial']
  Note: 'CAMBIA (lote 7). Cuentas de clientes, trabajadores y administradores. avatar también guarda la foto que sube un administrador'
}

Table staff_invitations {
  id uuid [pk, note: 'Identificador de la invitación']
  user_id uuid [unique, not null, note: 'Cuenta invitada. Una sola invitación por persona']
  role varchar [not null, note: 'Rol que recibe al aceptar: admin o worker']
  code_hash varchar(64) [unique, not null, note: 'Huella del código del enlace. El código real nunca se guarda']
  expires_at timestamp [not null, note: 'Cuándo vence el enlace']
  last_sent_at timestamp [not null, note: 'Cuándo se envió el último correo']
  accepted_at timestamp [null, note: 'Cuándo aceptó. Vacía = pendiente']
  invited_by uuid [null, note: 'Administrador que la envió']
  created_at timestamp [note: 'Cuándo se creó la invitación']
  updated_at timestamp [note: 'Cuándo se cambió por última vez']
  Note: 'NUEVA. Invitaciones para entrar al equipo. Al reenviar cambia el código y el anterior deja de servir'
}

Table worker_types {
  id uuid [pk, note: 'Identificador del tipo']
  code varchar(50) [unique, not null, note: 'Nombre interno, por ejemplo barber']
  name varchar(100) [unique, not null, note: 'Nombre que se ve: Peluquero, Barbero, Manicurista']
  active boolean [not null, note: 'Si se puede elegir para alguien nuevo']
  updated_by uuid [null, note: 'Administrador que hizo el último cambio']
  Note: 'IGUAL. Tipos de trabajador. Los que cree el administrador se guardan aquí'
}

Table workers {
  id uuid [pk, note: 'Identificador del trabajador']
  user_id uuid [unique, not null, note: 'Cuenta de la persona']
  worker_type_id uuid [not null, note: 'Tipo de trabajador']
  bio varchar(160) [null, note: 'NUEVO (lote 7). Descripción breve que verán los clientes']
  updated_by uuid [null, note: 'Administrador que hizo el último cambio']
  Note: 'CAMBIA (lote 7). Personas que atienden clientes, con su descripción. Los administradores no están aquí'
}

Table worker_shifts {
  id uuid [pk, note: 'Identificador de la franja']
  worker_id uuid [not null, note: 'Trabajador al que pertenece la franja']
  weekday smallint [not null, note: 'Día de la semana: 1 = lunes, 7 = domingo']
  starts_at time [not null, note: 'Hora en que empieza, en hora de Bogotá']
  ends_at time [not null, note: 'Hora en que termina, en hora de Bogotá']
  updated_by uuid [null, note: 'Administrador que hizo el último cambio']
  created_at timestamp [note: 'Cuándo se creó la franja']
  updated_at timestamp [note: 'Cuándo se cambió por última vez. Sirve para avisar si otra persona cambió el horario']
  indexes {
    (worker_id, weekday, starts_at) [unique, note: 'No se repite la misma franja']
  }
  Note: 'NUEVA. Franjas de trabajo que arma el administrador dentro del horario del local. Se repiten cada semana. Hasta seis por día, sin cruzarse ni quedar pegadas. Un día sin filas es día libre'
}

Ref: business_hours.business_id > businesses.id [delete: cascade]
Ref: staff_invitations.user_id - users.id [delete: cascade]
Ref: workers.user_id - users.id [delete: restrict]
Ref: workers.worker_type_id > worker_types.id [delete: restrict]
Ref: worker_shifts.worker_id > workers.id [delete: cascade]
Ref: staff_invitations.invited_by > users.id [delete: set null]
Ref: users.created_by > users.id [delete: set null]
Ref: businesses.updated_by > users.id [delete: set null]
Ref: business_hours.updated_by > users.id [delete: set null]
Ref: business_special_dates.business_id > businesses.id [delete: cascade]
Ref: business_special_dates.updated_by > users.id [delete: set null]
Ref: worker_types.updated_by > users.id [delete: set null]
Ref: workers.updated_by > users.id [delete: set null]
Ref: worker_shifts.updated_by > users.id [delete: set null]
```

## 8. Preguntas abiertas
- **Del local:** el texto sobre el uso de los datos del equipo, que se acepta al registrarse. Lo redacta la IA y lo aprueba el negocio antes de publicar.
- **Producción:** revisar si hay cuentas de trabajador creadas con el comando, sin fila en `workers`, antes de migrar.
- **Correos:** límite diario de invitaciones (propuesta: 10). Hoy los límites suman 290 de los 300 de Brevo; hay que repartirlos antes de RQ-10.
- **Días especiales:** el local dice qué festivos abre y en qué horario, para cargarlos en la pantalla antes de publicar. No frena el código.
- **Producción:** revisar el horario que hay hoy en producción antes de migrar. Si alguien lo cambió, se ajustan los datos iniciales.
- **Jira:** Gemini cambia la descripción del ticket (el horario del local ya no está en «No incluye») y el tamaño a L.

## 9. Checklist

**Definición**
- [x] Diagrama DBML revisado (aprobado el 2026-12-21)
- [x] Alcance actualizado en Jira (comentario 10257)
- [x] Definición aprobada por el humano y la IA (2026-12-21): reglas de Jira 1 a 5 confirmadas; la de las franjas se decide en la parte 3. Las pantallas usan los colores del estilo Pasarela (aprobado por el cliente) sobre la estructura actual del panel; los colores llegan por las variables, que cambia el agente de estilos
- [x] Ticket en «En curso» (2026-12-21, rama `RQ-05-team`)

**Parte 1: cuentas**
- [x] Revisar que no choca con otro agente (RQ-04 y RQ-18), 2026-12-21: RQ-04 no comparte archivos con la parte 1. RQ-18 también cambia `routes/api.php`, `apiEndpoints.js`, `router.js` y `navigation.js`; se decide cómo antes de tocarlos
- [x] Backend: migración `staff_invitations`, modelo y ajustes en `User`, `Worker` y `WorkerType` (2026-12-21; `Worker` ganó sus servicios en el lote 4)
- [x] Backend: invitar, reenviar y cancelar, con sus validaciones (2026-12-21; un cliente sin verificar se reutiliza, como en el registro de RQ-02)
- [x] Backend: aceptar la invitación, con sus validaciones (2026-12-21; el enlace solo sirve una vez y máximo 10 intentos por minuto)
- [x] Backend: correos `WorkerInvitation`, `WorkerAccessGranted` y `AdminInvited` (aviso a los demás administradores), con límite diario: 3 por persona y 10 en total, con la hora de Bogotá (2026-12-21). Cancelar no reinicia el límite
- [x] Backend: lista y datos del equipo, tipos, desactivar y reactivar, último administrador (2026-12-21; nadie puede desactivarse a sí mismo; un tipo en uso no se borra)
- [x] Backend: «Mi cuenta» del equipo (WhatsApp y contraseña de 8 a 64 caracteres) (2026-12-21; el nombre lo cambia el administrador; el máximo de 64 también aplica a la «Mi cuenta» de los clientes)
- [x] Backend: Google bloqueado para el equipo; comandos `CreateUser`, `ActivateUser` y `DeactivateUser` ajustados (lote 6, 2026-12-21: `app:create-user` solo crea administradores, con contraseña de 8 a 64; para el equipo, los comandos usan `DeactivateStaff` y `ReactivateStaff`, las mismas reglas del panel)
- [x] Backend: una prueba por endpoint (2026-12-21: invitar, aceptar, equipo, tipos y «Mi cuenta»)
- [x] Frontend: servicio, store y rutas del equipo (2026-12-21)
- [x] Frontend: lista del equipo y página de cada persona, con sus tres estados (2026-12-21; reemplaza el prototipo `WorkerAdminList.vue`)
- [x] Frontend: «Invitar» en `BottomSheet` y con avisos (2026-12-21; la lista de tipos para elegir se agregó al servidor)
- [x] Frontend: reenviar, cancelar y crear o renombrar tipos (2026-12-21; también apagar y borrar un tipo que nadie tiene)
- [x] Frontend: página de registro del equipo (2026-12-21; los términos usan la política de datos de los clientes hasta que el local apruebe la del equipo)
- [x] Frontend: «Mi cuenta» del equipo (2026-12-21; dentro del panel, desde el menú de la foto)
- [x] Backend: foto y descripción (lote 7, 2026-12-21: `bio` en `workers`; la foto en `users.avatar`, en WebP de máximo 600 px; rutas `/admin/workers/photo/{member}` y `/auth/account/photo`, y la del estado pasa a `/admin/workers/status/{member}` para dejar el id al final)
- [x] Frontend: foto y descripción en la página de cada persona, y la foto del administrador en «Mi cuenta» (lote 7, 2026-12-21; una sola ventana compartida, `components/shared/PhotoSheet.vue`)
- [x] Frontend: foto más grande en «Mi cuenta» y en la página de cada persona: 80 px en celular y 96 px desde tablet (2026-12-21)
- [x] Frontend: filtros en «Equipo» (2026-12-21; se filtra en la pantalla, sin cambios en el servidor; los filtros quedan en la dirección: `?search=&role=&type=`, con el tipo por su `code`)
- [x] Frontend: rediseño de la lista de «Equipo» (2026-12-22): secciones por estado, una sola fila de filtros (en la dirección: `?search=` más `?role=admin` o `?type=<code>`), tarjetas en 2 y 3 columnas, iniciales con color según el nombre (`shared/UserAvatar`) y «Reenviar» en la lista; sin cambios en el servidor
- [x] Página de cada persona (2026-12-22): foto que se toca para verla y cambiarla (también en «Mi cuenta»), logo de WhatsApp, copiar correo, WhatsApp e ID, «Miembro desde» e «Invitado por» (`member_since` e `invited_by` en el detalle; 2 pruebas nuevas en `TeamMemberTest`); probado en el navegador a 360, 768 y 1366 px
- [x] Frontend: otras pestañas del mismo navegador se recargan cuando cambia la persona con sesión (2026-12-22, decisión del usuario; cubre aceptar la invitación, iniciar y cerrar sesión; `composables/useSessionSync.js`; probado en el navegador con dos pestañas, 11 de 11, y con el código anterior fallaba)
- [ ] Texto de uso de datos del equipo aprobado por el local
- [x] `rules.md` 4.4 actualizado (lote 6, 2026-12-21: tabla de correos del equipo y el final de las invitaciones)
- [ ] Revisar producción antes de migrar: cuentas de trabajador sin su fila en `workers`
- [x] Verificación mínima (AGENTS.md): `php -l`, pruebas, Pint, curl, build y navegador (2026-12-22, y de nuevo después de cada corrección)

**Parte 2: horario del local**
- [x] Decisiones tomadas con el usuario (2026-12-23): las de la sección 6
- [ ] Alcance actualizado en Jira (comentario 10257); descripción y tamaño, por Gemini
- [x] `rules.md` 1.7: nota de la hora de Bogotá, acordada por el equipo (2026-12-26, aprobada por el usuario)
- [x] `rules.md` 4.1: la carpeta `business/` también la usa RQ-05, acordado por el equipo (2026-12-26, aprobado por el usuario)
- [ ] Revisar el horario de producción antes de migrar
- [x] Revisar que no choca con otro agente (sección del negocio y `dateTime.js`) (2026-12-24: ninguna rama toca el negocio; `dateTime.js` choca con RQ-04 en el mismo lugar y se dejan las funciones de los dos)
- [x] Backend: migración, modelos y horario semanal, con sus validaciones y el aviso 409 (lote 1, 2026-12-24)
- [x] Backend: días especiales, con sus validaciones y el aviso 409 (lote 2, 2026-12-24)
- [x] Backend: una prueba por endpoint (lotes 1 y 2, 2026-12-24)
- [x] Frontend: pestaña «Horario» en «Negocio», con sus tres estados (lote 3, 2026-12-24, `b4e0fbb`)
- [x] Frontend: el footer y «Cómo llegar» muestran la semana agrupada por días (lote 1, 2026-12-24)
- [x] Frontend: días especiales en el footer y en «Cómo llegar» (lote 4, 2026-12-24)
- [x] Verificación mínima (AGENTS.md): `php -l`, pruebas, Pint, curl, build y navegador (2026-12-26: 318 pruebas, curl de la semana y de los días especiales, navegador a 360, 390, 768 y 1366 px)
- [x] Backend: la hora del negocio en un solo lugar, `app/Support/BusinessTime.php`, con `rules.md` 1.7 y 4.2 (2026-12-26, decisión del usuario; auditado, 322 pruebas)

**Parte 3: franjas**
- [x] RQ-04 unido a `main` (PR #30 y #32, 2026-12-25; traído a esta rama en `1df3ab4`)
- [x] Decidir si el administrador ve los horarios de todo el equipo juntos (2026-12-27: no por ahora; cada horario va en la página de su trabajador, sin EventCalendar)
- [x] Decidir la regla de las franjas (2026-12-27: hasta 6 por día, en horas de 30 minutos, sin cruzarse ni quedar pegadas)
- [x] No aplica (2026-12-27): prueba de EventCalendar y `rules.md` 1.4. EventCalendar se descartó
- [x] Backend: migración `worker_shifts`, modelo, guardar la semana y sus validaciones (2026-12-27: 336 pruebas, curl y la migración hacia adelante y hacia atrás)
- [x] Backend: aviso de franjas fuera del horario del local (2026-12-28: 342 pruebas y curl)
- [x] Backend: una prueba por endpoint (2026-12-28: `WorkerShiftsTest` y `OwnScheduleTest`)
- [x] Frontend: pestaña «Horario» en la página del trabajador (calendario con su panel o su ventana) y su vista de solo lectura con los próximos días especiales, con sus tres estados (2026-12-28: 345 pruebas, curl, build y navegador a 360, 768, 1024, 1280, 1366 y 1920 px)
- [x] Frontend: «Falta horario» en la lista del equipo (2026-12-28: también «Revisar horario» y abre la pestaña «Horario»; sin marca en invitaciones vencidas; 348 pruebas, curl y navegador a 360 y 1366 px)
- [x] Verificación mínima (AGENTS.md): `php -l`, pruebas, Pint, curl, build y navegador (2026-12-28: 350 pruebas, migraciones en una base vacía, curl de franjas, permisos y cuenta desactivada, navegador a 320, 360, 390, 768, 1024, 1280 y 1366 px)

**Cierre**
- [x] Hallazgos 3, 4 y 5 de la auditoría de la parte 1 (2026-12-28: 3, el límite de la invitación con nombre, `invitation`; 4 se deja así porque el aviso es de seguridad; 5, el documento dice el texto real)
- [ ] Auditoría propia
- [ ] Auditoría cruzada
- [x] Ticket en «En revisión» (2026-12-30: con 11 hallazgos pendientes, anotados en Jira; el PR a `main` los espera)
