# RQ-05 — Equipo de trabajo

Ticket: KOR2004-13. Alcance acordado en el comentario 10257 de Jira (2026-12-19, actualizado el 2026-12-21).

## 1. Qué es y para qué
El administrador arma su equipo desde la app: invita a cada persona, define su tipo y arma las franjas en que trabaja. Así las reservas (RQ-09) ofrecen solo horas reales, con personas que de verdad están en el local.

Hoy no existe esta parte: el prototipo tiene pantallas con datos de ejemplo, y las cuentas del equipo solo se crean con un comando de consola, sin fila en `workers`.

## 2. Alcance: qué incluye y qué no

Se hace en dos partes, en este orden:

| Orden | Parte | Qué incluye |
|---|---|---|
| 1 | **RQ-05, parte 1: cuentas** | Invitaciones, registro del equipo, tipos, datos propios, desactivar y reactivar |
| 2 | **Calendario del local** (otro ticket) | Horario semanal del local en tabla y fechas especiales |
| 3 | **RQ-05, parte 2: franjas** | Franjas de cada trabajador y lienzo semanal |

Incluye:
- Invitar administradores y trabajadores por correo, con un enlace único.
- Página de registro solo para el equipo.
- Tipos de trabajador propios, como «Manicurista».
- «Mi cuenta» del equipo: cambiar el propio WhatsApp y la contraseña.
- Desactivar y reactivar personas del equipo.
- Franjas de trabajo semanales, dentro del horario del local, en un lienzo.
- Página de cada persona en «Equipo», con sus datos, sus franjas y, solo para consultar, los servicios que hace.
- Foto de cada persona del equipo y descripción breve de cada trabajador, que carga el administrador (pasaron de RQ-16 el 2026-12-21).
- Filtros en la lista de «Equipo»: buscar por nombre o correo, por rol y, dentro de «Trabajadores», por tipo (pedido el 2026-12-21).
- Rediseño de la lista de «Equipo» (aprobado el 2026-12-22): secciones «Por aceptar», «Activos» y «Desactivados» (plegada); el estado solo cuando no es el normal; una sola fila de filtros (Todos, Administradores y cada tipo); en el celular, filas compactas y los botones junto al título; tarjetas en 2 y 3 columnas en tablet y computador; iniciales con colores de la marca; «Reenviar» en la fila de una invitación vencida.
- Mejoras de la página de cada persona (aprobado el 2026-12-22): la foto se toca para verla en grande y cambiarla desde ahí; logo de WhatsApp; botones para copiar el correo, el WhatsApp y el ID de la cuenta; «Miembro desde» e «Invitado por».

No incluye:
- Asignar servicios: se hace solo en el editor de servicios (RQ-04).
- El horario del local y las fechas especiales: van en «Calendario del local».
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

### 3.2 Aceptar
1. La persona abre el enlace. La app quita el código de la dirección, como en «Restablecer contraseña».
2. Ve su nombre, su correo y su rol. Escribe su WhatsApp, crea una contraseña de 8 a 64 caracteres (la misma regla de los clientes, acordada el 2026-12-21) y acepta los términos del equipo. Un cliente que pasa al equipo conserva su WhatsApp y su contraseña; si no tiene contraseña porque usaba Google, crea una.
3. La cuenta se enciende con su rol y entra a su panel.
4. Desde ahí entra siempre con «Iniciar sesión», con correo y contraseña. El equipo no usa Google.
5. Si en ese navegador otra pestaña tenía abierta la sesión de otra persona, esa pestaña se recarga sola y deja de mostrar sus datos. Lo mismo pasa al iniciar o cerrar sesión (decidido el 2026-12-22).

### 3.3 Tipos
- Peluquero y Barbero ya existen. El administrador crea otros y les cambia el nombre.
- Un tipo que alguien usa no se borra: se apaga, y ya no se puede elegir para personas nuevas.

### 3.4 Franjas (parte 2)
- Una franja es un bloque de horas en que la persona está en el local ese día. No limita la cantidad de servicios.
- El horario del local es el lienzo. El administrador marca las franjas de cada trabajador dentro de él; lo que está fuera se ve gris y no se puede elegir.
- Se repiten cada semana. Propuesta, que se decide al llegar a la parte 2: máximo dos por día, en bloques de 30 minutos. Un día sin franjas es día libre.
- El trabajador ve su horario, sin poder cambiarlo.

### 3.5 Datos propios
- Cada persona del equipo cambia su WhatsApp y su contraseña en «Mi cuenta».
- Nombre, tipo y franjas los cambia el administrador.

### 3.6 Desactivar y reactivar
- Desactivar apaga la cuenta: la persona queda fuera en su próxima acción y no aparece en reservas.
- La app avisa cuántas citas pendientes tiene y no las cancela (el aviso funciona cuando existan citas, con RQ-09).
- Nunca se borra a alguien que ya aceptó: se conserva su historial. Si vuelve, se reactiva con sus mismas franjas.

### 3.7 Administradores
- Puede haber varios. No atienden clientes, por eso no tienen tipo ni franjas.
- Para invitar a otro administrador se pide la contraseña otra vez, y se avisa por correo a los demás administradores.
- Siempre queda al menos un administrador activo: el último no se puede desactivar, ni desde el panel ni con el comando.

### 3.8 Foto y descripción (lote 7)
- Foto: la tiene cualquier persona del equipo y se guarda en `users.avatar`, el mismo campo de la foto de Google.
- Solo un administrador sube fotos: la de cualquier persona en su página de «Equipo», y la suya en «Mi cuenta». El trabajador ve su foto en «Mi cuenta», pero no la cambia.
- La foto es el botón (2026-12-22): al tocarla se ve en grande, y quien puede cambiarla tiene «Cambiar foto» ahí mismo. Sin foto, el administrador va directo a la ventana para agregarla. Un ícono de cámara avisa que se puede cambiar. En la página de la persona mide 112 px en el celular y 128 px desde tablet.
- La foto se sube cuando la persona ya aceptó la invitación, para que no queden fotos sueltas si se cancela.
- Formato: JPG, PNG o WebP de hasta 10 MB. El servidor la reduce a máximo 600 px y la guarda en WebP con calidad 80 % (`rules.md` 4.5). Al cambiarla o quitarla se borra la anterior de R2, solo si la subimos nosotros. Sin foto se ve la inicial.
- Descripción: solo los trabajadores, porque los administradores no atienden clientes. Máximo 160 caracteres, en «Editar datos». Por ejemplo, «Especialista en cortes para bebés. Paciente y divertida».
- En RQ-05 solo se ven en el panel. A los clientes las muestra RQ-16, en «Sobre nosotros» y en la reserva. Antes de publicar una foto, el dueño debe tener la autorización escrita del trabajador (decisión anotada en RQ-16).

### 3.9 Datos de la persona (2026-12-22)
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

## 5. Casos reales y validaciones

| Caso | Qué hace la app |
|---|---|
| El enlace venció | Muestra «Esta invitación venció» y el administrador la reenvía |
| Se usa un enlace viejo después de reenviar | No sirve |
| Alguien adivina o comparte un enlace usado | No sirve: es de un solo uso y solo se guarda su huella |
| La persona tiene otra sesión abierta al abrir el enlace | Al aceptar, entra con su cuenta nueva y la otra sesión se cierra |
| Una cuenta pendiente intenta entrar con Google, con «Olvidé mi contraseña» o con el comando para activar cuentas | No puede: está apagada hasta aceptar, y el comando no la activa (probado el 2026-12-21) |
| Alguien del equipo intenta entrar con Google | «Las cuentas del equipo entran con correo y contraseña»; Google no une la cuenta ni cambia su foto |
| Se intenta crear un trabajador con el comando | El comando solo crea administradores; los trabajadores se invitan desde «Equipo» |
| Se intenta desactivar con el comando a alguien con la invitación pendiente | No deja: la invitación se cancela desde «Equipo» |
| Se invita a un correo que ya está en el equipo | No deja: ya es parte del equipo |
| Dos administradores invitan el mismo correo a la vez | Solo una invitación se crea |
| Se intenta desactivar al último administrador | No deja |
| Se desactiva a un administrador con invitaciones pendientes | Sus invitaciones pendientes se cancelan |
| Una franja se sale del horario del local o se cruza con otra | No deja guardarla |
| El local acorta su horario | Avisa qué franjas quedaron por fuera, sin cambiarlas sola |
| Un tipo está en uso | No se puede borrar, solo apagar |
| Se envían muchas invitaciones el mismo día | Hay un límite diario, para no gastar los 300 correos diarios de Brevo |
| La foto pesa más de 10 MB o no es JPG, PNG o WebP | No deja subirla |
| La descripción pasa de 160 caracteres | No deja guardarla |
| Se sube la foto de alguien que no ha aceptado la invitación | No deja: se sube cuando acepte |
| Un trabajador quiere cambiar su foto | No ve el botón; se la cambia un administrador |

## 6. Opciones: cuál elegimos y por qué

| Tema | Elegimos | Descartamos | Por qué |
|---|---|---|---|
| Crear cuentas | Invitación con enlace | Contraseña temporal por correo | La persona crea su propia contraseña y confirma que el correo es suyo |
| Ingreso del equipo | Correo y contraseña | Google | Cuentas de trabajo bajo control del local |
| Registro | Página propia del equipo | Registro de clientes | Pide otros datos y no debe ser público |
| Cuándo se crea la cuenta | Al invitar, apagada | Al aceptar | El administrador puede armar sus franjas antes de que acepte |
| Servicios | Solo en el editor de servicios | También en «Equipo» | Un solo lugar decide quién hace qué |
| Franjas | Del trabajador, dentro del horario del local | Todos con el horario del local | Laura trabaja 8 horas y Camila 4 |
| Lienzo | EventCalendar (MIT), tras una prueba | Hecho por nosotros o FullCalendar | Trae gratis la vista de todo el equipo y el arrastre; FullCalendar cobra esa vista |
| Horario del local | Tabla semanal y otra de fechas especiales | Una sola tabla mezclada | Reglas claras y difícil confundir un festivo con el horario normal |
| Otras pestañas al cambiar la sesión | Aviso entre las pestañas del navegador (`BroadcastChannel`) y recarga | Esperar a que se vuelva a la pestaña, o un WebSocket | Limpia la pestaña en el momento, sin servidor ni librerías; las pestañas del mismo navegador son las únicas que comparten la sesión |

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

**Backend, parte 2**
- `…_create_worker_shifts_table.php`, `app/Models/WorkerShift.php`, `app/Actions/Workers/SaveWorkerShifts.php` y sus rutas y pruebas

**Frontend, parte 1**
- `config/apiEndpoints.js`, `services/workerService.js`, `stores/worker.js`
- `views/admin/workers/Workers.vue` (lista) y la vista de cada persona
- `components/admin/workers/`: lista, «Invitar» en `BottomSheet`, datos, tipos y estados de carga. Reemplaza el prototipo `WorkerForm.vue` (usa `AppModal` y cajas de error propias) y quita las estrellas de `WorkerAdminList.vue` hasta RQ-16
- `views/auth/invitation/` y `components/auth/invitation/`: registro del equipo, en `AuthLayout`
- «Mi cuenta» del equipo, reutilizando `components/auth/account/`
- Página de la persona (2026-12-22): `components/shared/ProfilePhoto.vue` (la foto que se toca), `components/ui/overlays/ImageViewer.vue` (el visor), `components/ui/controls/CopyButton.vue` (copiar con aviso)
- `router/router.js` y, si hace falta, `router/navigation.js`
- Otras pestañas (2026-12-22): `composables/useSessionSync.js`, que usa `stores/session.js`

**Frontend, parte 2**
- Un solo componente con el lienzo, el único que importa EventCalendar, en `components/admin/workers/`
- Pestaña «Horario» en la página de cada trabajador, y su vista de solo lectura en el panel del trabajador

**Documentos**
- `rules.md` 4.4: el correo del trabajador lleva un enlace, no una contraseña temporal
- `rules.md` 1.4: agregar EventCalendar tras la prueba
- `rules.md` 1.7: las franjas y el horario del local se guardan como hora de Bogotá, porque se repiten cada semana y no son fechas

**Diagrama aprobado (2026-12-21).** `business_hours` y `business_special_dates` las crea «Calendario del local».

```dbml
Table businesses {
  id bigint [pk, increment, note: 'Identificador del local']
  updated_by uuid [null, note: 'Administrador que hizo el último cambio']
  Note: 'CAMBIA. Datos del local. Se quita el campo hours (texto libre): el horario pasa a business_hours y los festivos a business_special_dates'
}

Table business_hours {
  id uuid [pk, note: 'Identificador de la fila']
  business_id bigint [not null, note: 'Local al que pertenece el horario']
  weekday smallint [not null, note: 'Día de la semana: 1 = lunes, 7 = domingo']
  opens_at time [null, note: 'Hora en que abre, en hora de Bogotá. Vacía si ese día está cerrado']
  closes_at time [null, note: 'Hora en que cierra, en hora de Bogotá. Vacía si ese día está cerrado']
  updated_by uuid [null, note: 'Administrador que hizo el último cambio']
  created_at timestamp [note: 'Cuándo se creó la fila']
  updated_at timestamp [note: 'Cuándo se cambió por última vez']
  indexes {
    (business_id, weekday) [unique, note: 'Una sola fila por día']
  }
  Note: 'NUEVA. Horario del local: siete filas, una por día. Es el lienzo donde se marcan las franjas del equipo'
}

Table business_special_dates {
  id uuid [pk, note: 'Identificador de la fecha']
  business_id bigint [not null, note: 'Local al que pertenece la fecha']
  date date [not null, note: 'Día del calendario, por ejemplo 2027-12-25']
  opens_at time [null, note: 'Hora en que abre ese día, en hora de Bogotá. Vacía si está cerrado']
  closes_at time [null, note: 'Hora en que cierra ese día, en hora de Bogotá. Vacía si está cerrado']
  reason varchar(100) [not null, note: 'Motivo que se ve, por ejemplo «Navidad» o «Cierre temprano»']
  updated_by uuid [null, note: 'Administrador que hizo el último cambio']
  created_at timestamp [note: 'Cuándo se creó la fecha']
  updated_at timestamp [note: 'Cuándo se cambió por última vez']
  indexes {
    (business_id, date) [unique, note: 'Una sola fila por fecha']
  }
  Note: 'NUEVA. Festivos y días especiales que marca el administrador. Ese día reemplaza al horario semanal, para todo el equipo'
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
  updated_at timestamp [note: 'Cuándo se cambió por última vez']
  indexes {
    (worker_id, weekday, starts_at) [unique, note: 'No se repite la misma franja']
  }
  Note: 'NUEVA. Franjas de trabajo que arma el administrador dentro del horario del local. Se repiten cada semana. Hasta dos por día. Un día sin filas es día libre'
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
- **Calendario del local:** Gemini crea su ticket. El local debe decir si abre los festivos y en qué horario.

## 9. Checklist

**Definición**
- [x] Diagrama DBML revisado (aprobado el 2026-12-21)
- [x] Alcance actualizado en Jira (comentario 10257)
- [x] Definición aprobada por el humano y la IA (2026-12-21): reglas de Jira 1 a 5 confirmadas; la de las franjas se decide en la parte 2. Las pantallas usan los colores del estilo Pasarela (aprobado por el cliente) sobre la estructura actual del panel; los colores llegan por las variables, que cambia el agente de estilos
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
- [ ] Verificación mínima (AGENTS.md): `php -l`, pruebas, Pint, curl, build y navegador

**Calendario del local (su propio ticket)**
- [ ] Ticket creado por Gemini, con su definición en `docs/requirements/`
- [ ] Terminado y unido antes de la parte 2

**Parte 2: franjas**
- [ ] RQ-04 cerrado (su PR #28 ya está en `main`; faltan los 2 commits del 19 dic)
- [ ] Decidir la regla de las franjas (propuesta: máximo 2 por día, en bloques de 30 minutos)
- [ ] Prueba de EventCalendar (celular, hora de Bogotá, horas cerradas, nuestros colores) y `rules.md` 1.4
- [ ] `rules.md` 1.7: nota sobre la hora de Bogotá
- [ ] Backend: migración `worker_shifts`, modelo, guardar la semana y sus validaciones
- [ ] Backend: aviso de franjas fuera del horario del local
- [ ] Backend: una prueba por endpoint
- [ ] Frontend: lienzo, pestaña «Horario» y vista de solo lectura del trabajador, con sus tres estados
- [ ] Frontend: «Falta horario» en la lista del equipo
- [ ] Verificación mínima (AGENTS.md): `php -l`, pruebas, Pint, curl, build y navegador

**Cierre**
- [ ] Auditoría propia
- [ ] Auditoría cruzada
- [ ] Ticket en «En revisión»
