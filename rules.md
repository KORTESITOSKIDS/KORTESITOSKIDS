# REGLAS — Kortesitos Kids

Reglas del proyecto. Aplican a todos los que trabajan en este repositorio, personas o asistentes de IA. Las reglas de comportamiento de los agentes de IA están en `AGENTS.md`.

**Idioma:**
- **Inglés:** el código y todo lo técnico. Esto incluye nombres de carpetas, archivos, rutas, componentes, variables, funciones, tablas, comentarios y ramas.
- **Español:** la documentación del proyecto, los tickets de Jira, los mensajes de commit (título y cuerpo) y los textos que ve el usuario de la app.

---

## 0. Proyecto

- Requerimientos y tickets: Jira, proyecto KortesitosKids, clave `KOR2004` (https://abrahamstavebenitez-1790191020447.atlassian.net). Es la fuente de verdad de lo que falta por hacer.
- `styles.md`: guía visual (tipografía, colores, formas y diseño responsive).
- `docs/requirements/`: la definición y el checklist de cada requerimiento y arreglo (sección 3.2).
- `LOCAL.md`: contexto del equipo de cada trabajador (sistema operativo, terminal, carpeta, cómo se activa PHP y qué herramientas tiene). No se sube a git: cada uno lo crea copiando `LOCAL.example.md`. Es solo información y no cambia ninguna regla.
- PHP 8.5 en todos los equipos y en producción. Antes de cualquier comando de PHP o Composer, comprobar con `php -v`. Cómo se activa en cada equipo está en su `LOCAL.md`.

---

## 1. Código

### 1.1 Tamaño de los archivos
- Un componente tiene **como máximo 400 líneas**. Una vista o un layout, **como máximo 300**. Cualquier otro archivo de código, como máximo 400.
- Se cuentan todas las líneas del archivo (script, template, estilos, comentarios y líneas en blanco), las que muestra el editor.
- Si un componente se pasa, se divide en componentes más pequeños o su lógica se mueve a un composable o helper. Si una vista se pasa, sus bloques pasan a componentes (quién pide los datos está en la sección 4.1).
- Un componente, una responsabilidad.

### 1.2 Comentarios
- No se dejan comentarios sin sentido: se comenta solo donde hace falta.
- Un comentario es **básico y puntual**: una línea corta, no una explicación.
- Nada de código comentado ni comentarios de relleno.

### 1.3 Estilos
- Colores, fuentes y tamaños salen **solo** de las variables definidas en `styles.md` / `variables.css`. Nunca se escribe un color, una fuente o un tamaño fijo dentro de un componente.
- Excepción: los correos. Los programas de correo no leen variables de CSS, así que los colores de los correos viven en un solo archivo, el tema `backend/app/Mail/Layout/html/themes/kortesitos.css`, copiados de `variables.css`.
- Excepción: el reporte del inventario en Excel (RQ-18). Excel tampoco lee variables de CSS, así que sus colores y su fuente viven en un solo archivo, `frontend/src/lib/inventoryWorkbook/theme.js`, copiados de la paleta Pasarela de `styles.md`.

### 1.4 Librerías aprobadas
Para estos propósitos solo se usan las librerías de esta lista. Agregar otra requiere acuerdo previo.

| Propósito | Librería |
|---|---|
| Framework / compilación | Vue 3, Vite |
| Rutas | Vue Router |
| Estado compartido entre pantallas | `pinia` |
| Peticiones al backend | `axios` (solo dentro de `apiClient.js`) |
| Estilos | Tailwind CSS, con las variables de `styles.md` |
| Fuente | `@fontsource/fredoka` |
| Íconos | `@phosphor-icons/vue` (solo los íconos que pida cada requerimiento) |
| Scroll suave | `lenis` |
| Mapa del local en el panel del administrador (canvas) | `konva` + `vue-konva` (versión core, solo las figuras que se usan) |
| Secciones fijas con scroll (más adelante, solo en la portada) | GSAP + ScrollTrigger |
| PWA (al final) | `vite-plugin-pwa` |
| Arrastre en el tablero compartido de categorías en escritorio (RQ-04 y RQ-18) | `vue-draggable-plus` |
| Ingreso con Google | `google/auth` en el backend (verifica el token); script oficial de Google Identity Services en el frontend, sin paquete npm |
| Avisos de la app (toasts) | `vue-sonner` (solo dentro de `components/ui/overlays/AppToaster.vue` y `composables/useToast.js`) |
| Animaciones de los componentes tomados de Vue Bits | `motion-v` 1.x, con `@vueuse/core` (solo dentro de esos componentes o del composable propio de uno de ellos, como `useCardStack`) |
| Carruseles que se arrastran (RQ-03) | `embla-carousel-vue`, con `embla-carousel-wheel-gestures` para el trackpad (solo dentro de `components/ui/navigation/AppCarousel.vue`) |
| Reporte del inventario en Excel (RQ-18) | `write-excel-file` (solo dentro de `lib/spreadsheet.js`, que la carga al pulsar «Descargar Excel») |
| Tiempo real en la reserva (RQ-09) | `laravel/reverb` en el backend; `laravel-echo` y `pusher-js` en el frontend (solo dentro de `config/realtimeClient.js`) |

Avisos:
- Las pantallas muestran avisos solo con `useToast()` (`success`, `error`, `info`, `warning`, `promise`). Nadie importa `vue-sonner` directamente.
- Toda respuesta al usuario (resultados, errores de validación y errores al cargar) se muestra solo con un aviso. Un intento con errores muestra un solo aviso que resume qué falta; cada campo con error se marca con borde rojo, recibe el foco y lleva su texto oculto para lectores de pantalla. No se usan cajas, badges ni alertas propias.
- El texto del aviso es el `message` del backend; los textos de respaldo viven en `useToast.js`.

Ventanas:
- Toda ventana emergente se muestra solo con `components/ui/overlays/BottomSheet.vue`: desde abajo en el celular y centrada en el computador. Cada pantalla solo le pone su contenido. Los menús anclados del topbar usan `components/ui/overlays/AppDropdown.vue`.

Componentes de Vue Bits:
- Antes de usarse, cada uno se adapta: JavaScript, variables de `styles.md`, íconos Phosphor, textos en español, el límite de líneas de 1.1 y una línea con el crédito de su licencia.
- Si un componente trae otra librería, esa librería se aprueba primero.
- Las vistas no importan `motion-v`: solo la usan esos componentes y, si uno se divide para no pasar de 400 líneas, su composable propio.
- Toda animación respeta la opción de reducir el movimiento del dispositivo.

### 1.5 Conexión con el backend
- Toda ruta del backend que usa el frontend se escribe en `src/config/apiEndpoints.js`, agrupada por tema. Ningún otro archivo escribe una ruta del backend.
- La app tiene un solo cliente HTTP: `src/config/apiClient.js`. No se crea otro, y nadie llama a `axios` ni a `fetch` directamente.
- Solo los archivos de `src/services/` usan `apiClient`, y solo los stores (`src/stores/`) llaman a las funciones de `services/`. Las vistas y los componentes usan los stores.
- El tiempo real tiene un solo cliente: `src/config/realtimeClient.js`. Solo los archivos de `src/services/` lo usan, igual que `apiClient`, y nadie importa `laravel-echo` ni `pusher-js` directamente.
- Las rutas siguen el estilo REST: la ruta nombra la cosa (`/services`) y el método dice la acción (`GET`, `POST`, `PUT`, `DELETE`).
- El parámetro de una ruta va siempre al final: `/admin/workers/photo/{member}`, nunca `/admin/workers/{member}/photo`.
- Las consultas se escriben con `async/await`, nunca con `.then()` encadenados.
- Varias consultas que no dependen entre sí se lanzan juntas y se esperan con un solo `await Promise.all([...])`, para que salgan en paralelo. Si la pantalla puede mostrar lo que sí cargó, se usa `Promise.allSettled` y cada parte muestra su propio error. Las secciones independientes de una vista (4.1) no se agrupan así: cada una pide lo suyo y, como se montan a la vez, sus consultas también salen en paralelo.
- Una consulta que necesita el resultado de otra lleva su propio `await` después de esa.

```js
const [categories, services, workers] = await Promise.all([
  getCategories(),
  getServices(),
  getWorkers(),
])
```

### 1.6 Respuestas del backend
Toda respuesta de la API para el frontend tiene la misma forma:

```json
{ "success": true,  "message": "Sesión iniciada.", "code": 200, "data": { } }
{ "success": false, "message": "Correo o contraseña incorrectos.", "code": 422, "errors": { "email": ["…"] } }
```

- `code` es siempre igual al código HTTP de la respuesta: nunca un `200` con `"success": false`. Sirve para desarrollar y depurar; no se muestra en pantalla.
- `message` es lo único que ve el usuario.
- `data` lleva lo que se devuelve. `errors` solo aparece con errores de validación por campo.
- Las categorías se identifican ante el cliente solo por su slug, en la web y en el panel (`/admin/categories/{slug}`). Los servicios usan su slug en la web (`/services/{slug}`) y su referencia en el panel (`/admin/services/{reference}`), porque la referencia nunca cambia. Sus respuestas no incluyen `id` ni campos como `category_id`: un servicio indica su categoría con `category_slug`. El slug cambia cuando cambia el nombre y no se guardan los anteriores. Lo que no tiene slug ni referencia (trabajadores, clientes, citas, países) se identifica por su `id`, que es un UUID.
- Las listas con páginas llevan los elementos en `data` y la paginación en `meta`: `{ "page": 1, "per_page": 20, "total": 57 }`.
- Los controladores responden solo con `App\Http\Responses\ApiResponse` (`success()`, `conditionalSuccess()` y `error()`). Nadie arma el JSON a mano.
- Los errores se convierten a esta forma en `bootstrap/app.php`. Los controladores no usan `try/catch` para responder errores.
- Para responder un error con un mensaje propio, el código lanza `App\Exceptions\ApiException(<código>, '<mensaje>')` y `bootstrap/app.php` lo convierte a esta forma.
- Un error 500 nunca muestra el detalle técnico; el detalle queda en el registro del servidor.
- No usan esta forma: los webhooks (responden lo que exige el servicio externo, por ejemplo Meta), `/up`, `/sanctum/csrf-cookie`, los mensajes de tiempo real (Reverb), que llevan solo los datos del cambio y ningún dato personal, y las respuestas 304 de GET condicionales, que llevan ETag y ningún cuerpo. `conditionalSuccess()` calcula el ETag de la representación vigente y permite reutilizar los datos conservados por el cliente cuando coincide con `If-None-Match`.

| Código | Cuándo | Mensaje por defecto |
|---|---|---|
| 200 | Todo bien | Operación exitosa. |
| 201 | Se creó algo (registro, cita) | Creado con éxito. |
| 304 | La representación solicitada mediante ETag sigue vigente | — |
| 401 | No ha iniciado sesión | Inicia sesión para continuar. |
| 403 | No tiene permiso | No tienes permiso para esto. |
| 403 | La cuenta está desactivada | Tu cuenta está desactivada. |
| 404 | No existe, o la ruta no acepta ese método (405) | No encontramos lo que buscas. |
| 409 | Choca con algo que ya existe | Ya existe un registro con esos datos. |
| 413 | El archivo es demasiado grande | El archivo es demasiado grande. |
| 419 | La sesión o la protección CSRF venció | Tu sesión expiró. Intenta de nuevo. |
| 422 | Datos inválidos | El primer error de validación. |
| 429 | Demasiados intentos | Demasiados intentos. Espera un momento e inténtalo de nuevo. |
| 500 | Error inesperado | Ocurrió un error inesperado. |
| 503 | La app está en mantenimiento | Estamos en mantenimiento. Vuelve en unos minutos. |

- Cada acción puede usar un mensaje propio más preciso (por ejemplo, 409 en una reserva: "Ese horario ya no está disponible.").
- Ante un 419, el frontend pide de nuevo la cookie CSRF y repite la petición una sola vez.
- Usar otro código requiere agregarlo primero a esta tabla.

### 1.7 Fechas y horas
- En el frontend, todo lo de fechas y horas vive en un solo archivo: `src/lib/dateTime.js`. Ningún otro archivo arma, convierte ni formatea una fecha, una hora o una duración, ni usa `new Date()`, `Date.now()` o `Intl.DateTimeFormat`.
- La app usa la hora de Bogotá (`America/Bogota`): "hoy", "ahora" y cada hora en pantalla se calculan en esa zona, sin importar la zona del dispositivo.
- El backend guarda y envía las fechas en UTC. La zona del negocio sale solo de `config('app.business_timezone')`; ningún otro archivo escribe `America/Bogota`.
- El horario del local y las franjas de los trabajadores se guardan en hora de Bogotá, porque se repiten cada semana y no son momentos exactos. Los días especiales se guardan como día del calendario, sin hora.
- En el backend, la hora del negocio sale solo de `app/Support/BusinessTime.php`: ningún otro archivo lee `config('app.business_timezone')`.
- Un formato nuevo se agrega a `dateTime.js` y se reutiliza; nunca se crea dentro de un componente.
- No aplica a la duración de las animaciones ni de los avisos.

---

## 2. Flujo de Git

### 2.1 Ramas
| Rama | Propósito |
|---|---|
| `production` | Lo que está publicado. Protegida: no se une nada "porque sí". |
| `main` | Todo el código actualizado y auditado. |
| `RQ-<número>-<nombre>` | Una rama por requerimiento, con el número del requerimiento. |
| `FIX-<número>-<nombre>` | Una rama por arreglo, con el número del arreglo. |

### 2.2 Nombre de las ramas
Cada requerimiento se implementa en **su propia rama**. La rama se nombra así:
- Primero, el número del requerimiento tal como aparece en el título de su ticket (`[RQ-02]` → `RQ-02`), en mayúsculas y con dos dígitos.
- Después, un nombre corto en minúsculas, separado por guiones.

```
RQ-02-login
RQ-04-service-catalog
RQ-09-booking-flow
```

Un requerimiento = una rama. No se mezclan requerimientos en la misma rama.

**Ampliaciones.** Lo que se agrega a un requerimiento ya pactado, sin ser un arreglo, lleva el número de ese requerimiento y un subnúmero: `RQ-07.1`, `RQ-18.1`. Tiene su propio ticket en Jira, con la plantilla de la sección 3.1, y su propia rama y commits con la misma forma:

```
RQ-07.1-site-content
RQ-07.1: Agrega los trabajos destacados editables desde el panel
```

**Arreglos.** Un cambio pedido sobre algo ya hecho, que no es un requerimiento nuevo, es un arreglo. Lleva su propio ticket `[FIX-NN]` en Jira, con la plantilla de la sección 3.1 (encabezado "Arreglo FIX-NN"), y su propia rama, nombrada igual que la de un requerimiento:

```
FIX-01-remove-footer-wordmark
```

- Sigue el mismo flujo que un requerimiento (2.3).
- Si depende de una rama que todavía no está en `main`, sale de esa rama y se une a `main` después de ella.

### 2.3 Flujo de un requerimiento
1. Se crea `RQ-<número>-<nombre>`. Su primer commit es la definición del requerimiento (sección 3.2): **no se escribe código hasta que el humano y la IA la aprueban.**
2. El requerimiento se implementa en esa rama, marcando el checklist de la definición paso a paso.
3. **No se abre un pull request hasta que la rama y su implementación estén auditadas.**
4. La auditoría se hace **en esa misma rama**: lo que se encuentre se corrige ahí.
5. Una vez auditada y corregida, la rama se une a `main` (pull request).
6. `main` tiene todo el código actualizado. Las versiones pasan de `main` a `production`.

```
RQ-02-login  --(auditoría + correcciones en la rama)-->  main  -->  production
```

### 2.4 Reglas de `production`
- A `production` **nunca** se une nada a la ligera. Solo recibe código que ya pasó por `main`, o la corrección de un error como se describe abajo.
- Si se encuentra un error en producción de un requerimiento, se **corrige en la rama de ese requerimiento** (por ejemplo, `RQ-02-login`), se audita ahí y luego se une a `production`.
- Después de una corrección en producción, la misma rama también se une a `main`, para que `main` y `production` no se separen.

### 2.5 Mensajes de commit
Cada commit empieza con el número del requerimiento o del arreglo, igual que la rama:

```
RQ-<número>: <título en español>

<cuerpo opcional en español: el porqué del cambio>
```

```
RQ-02: Agrega el formulario de inicio de sesión con redirección por rol
RQ-02: Corrige la expiración del enlace para recuperar la contraseña
FIX-01: Quita las letras de colores grandes del pie de página
```

- El número va en mayúsculas, con dos dígitos y seguido de dos puntos.
- El título va en español y empieza con un verbo en presente que dice qué hace el commit (`Agrega`, `Corrige`, `Elimina`). Tiene un máximo de 72 caracteres y no lleva punto final.
- El cuerpo es opcional y va separado por una línea en blanco. Explica el porqué del cambio; el qué ya se ve en el código.
- Un commit, un cambio lógico. No se mezclan requerimientos en un commit.

### 2.6 Resumen
- Requerimiento → su propia rama (`RQ-N-nombre`) → definición aprobada → implementación → auditoría y correcciones en la rama → `main` → `production`.
- Arreglo → su propia rama (`FIX-N-nombre`) → el mismo camino.
- Ampliación → su propia rama (`RQ-N.M-nombre`) → el mismo camino.
- Cada commit empieza con `RQ-N:`, `RQ-N.M:` o `FIX-N:`.
- No se trabaja directamente en `main` ni en `production`.
- No hay PR antes de la auditoría.

---

## 3. Tickets de Jira

### 3.1 Plantilla de requerimiento
Todo ticket de requerimiento en Jira tiene exactamente esta estructura:

```markdown
### 📋 Requerimiento RQ-01

* **Módulo:** …
* **Área:** Backend / Frontend / Infra (una o varias)
* **Prioridad:** Alta / Media / Baja
* **Tamaño:** S / M / L
* **Estado:** Pendiente / Alcance aprobado
* **Dependencias:** RQ-xx o —
* **Origen:** documento o conversación, con fecha (p. ej. Conversación 2026-11-30)

---

### 1. Objetivo
### 2. Situación actual
### 3. Incluye
### 4. No incluye
### 5. Criterios de aceptación
### 6. Archivos afectados
### 7. Cómo se prueba
### 8. Tamaño y riesgo
### 9. Decisiones tomadas
```

### 3.2 Definición del requerimiento
Ningún requerimiento ni arreglo se programa sin una definición escrita que el humano y la IA entiendan igual.

- El checklist es obligatorio en todo requerimiento y arreglo: sin checklist aprobado no se escribe código.
- Vive en `docs/requirements/<rama>.md` (por ejemplo `docs/requirements/RQ-04-service-catalog.md`) y es el primer commit de la rama.
- Se arma conversando: el humano dice qué quiere y la IA lo escribe, pregunta, propone y corrige hasta que los dos están de acuerdo.
- Se escribe en `.md` para que las casillas del checklist se vean en VS Code y en GitHub.
- Cada paso del checklist se marca (`- [x]`) en el commit que lo completa. Un paso que no aplica se marca con «no aplica».
- Si la definición cambia el alcance del ticket, el ticket de Jira se actualiza.
- Un arreglo usa la versión corta: secciones 1, 2, 7 y 9, más las que necesite.
- Aplica a lo que empieza después de esta regla: lo que ya está en curso no necesita definición.

```markdown
# RQ-NN — <nombre>

## 1. Qué es y para qué
## 2. Alcance: qué incluye y qué no
## 3. Cómo funciona
## 4. Casos de uso
## 5. Casos reales y validaciones
## 6. Opciones: cuál elegimos y por qué
## 7. Organización en `frontend/src/` y `backend/`
## 8. Preguntas abiertas
## 9. Checklist
- [ ] Definición aprobada por el humano y la IA
- [ ] Diagrama DBML revisado (o «no aplica»)
- [ ] Backend: migración, rutas, validación, acciones y pruebas
- [ ] Frontend: servicio, store, componentes, vista y sus tres estados
- [ ] Verificación mínima (AGENTS.md): build, pruebas, curl y navegador
- [ ] Auditoría cruzada
- [ ] Ticket en «En revisión»
```

---

## 4. Estructura del proyecto

### 4.1 Frontend (`frontend/src/`)

```
main.js · App.vue
config/         apiClient.js (el único cliente HTTP) · apiEndpoints.js (todas las rutas del backend) · realtimeClient.js (el único cliente de tiempo real)
services/       un archivo por tema (<tema>Service.js): las funciones que llaman al backend
router/         router.js (rutas y permisos) · navigation.js (menús)
layouts/        PublicLayout · AuthLayout (inicio de sesión y registro, sin cabecera ni pie) · PanelLayout
views/          una vista por ruta, agrupadas por zona y sección: public/, auth/, worker/, admin/
components/     ui/ (genéricos), shared/ (piezas compartidas), layout/ (marco y marca) y carpetas por zona: public/, auth/, worker/, admin/
stores/         un store de Pinia por tema: llama a services/ y guarda los datos
composables/    lógica reutilizable con estado de Vue
lib/            funciones puras de la interfaz (formatos, textos, imágenes, mapas) · dateTime.js (todas las fechas y horas, sección 1.7)
assets/styles/  main.css · variables.css
```

Carpetas de `components/` por zona y sección:

| Carpeta | Contenido y ticket |
|---|---|
| `admin/` | `summary/` (RQ-12), `appointments/` (RQ-09), `categories/` (RQ-03), `services/` (RQ-04), `workers/` (RQ-05, RQ-16, RQ-09), `clients/` (RQ-13), `floor/` (RQ-14), `business/` (RQ-05, RQ-06), `inventory/` (RQ-18) |
| `worker/` | `agenda/` (RQ-11) |
| `public/` | `home/` (RQ-07), `categories/` (RQ-03), `services/` (RQ-04), `workers/` (RQ-05, RQ-16), `booking/` (RQ-09), `bot/` (RQ-08), `business/` (RQ-05, RQ-06), `reviews/` (RQ-19) |
| `auth/` | `login/`, `register/`, `verification/`, `password/`, `account/`, `shared/` (RQ-02) |
| `shared/` | Piezas con lógica o datos del negocio usadas en más de una zona o en `layout/` (`WorkerAvatar`, `UserAvatar`, `StatusBadge`, `BusinessHours`, `BusinessLoadError`) |
| `layout/` | Marco y marca en subcarpetas: `brand/` (`BrandMark`, `AppLoadingScreen`, `startup-screen`), `header/` (`shared/`, `public/` y `panel/`), `footer/` y `navbar/` (`BottomNav`, `PanelDock`) |
| `ui/` | Componentes genéricos sin conocimiento del negocio en subcarpetas: `forms/`, `overlays/` (`AppDropdown`, `AppModal`, `BottomSheet`, `AppToaster`, `ConfirmSheet`), `navigation/` (`Dock`, `TabBar`, `AppTabs`, `RouteTabs`, `AppCarousel`), `controls/` (`AppButton`, `BellToggle`, `SwipeRow`) y `display/` (`PageTitle`, `SectionHeading`, `RetryState`, `StarRating`, `StepProgress`, `CardStack`) |

- Una vista por ruta, en `views/<zona>/<sección>/<Vista>.vue` (`views/admin/categories/Categories.vue` usa `components/admin/categories/`).
- Una vista arma su pantalla con componentes. Si sus partes no dependen entre sí, como el inicio (categorías, servicios destacados, sobre nosotros, testimonios), la vista solo las ordena: cada parte es una sección en la carpeta de su ticket, que pide sus datos a su store al montarse, muestra sus propios estados y reserva su espacio mientras carga. Si la pantalla trata de una sola cosa, como la página de una categoría, la vista pide esos datos y se los pasa a sus componentes.
- Un componente va en `components/<zona>/<sección>/` según quién lo usa. Si es genérico y no conoce el negocio, va en `ui/` (`ui/` no importa `services/` ni stores). Si conoce el negocio y lo usan varias zonas (o `layout/`), va en `shared/`.
- `public/` y `worker/` nunca importan desde `admin/`, ni `admin/` desde `worker/`.
- Dentro de `auth/`, los componentes mantienen sus subcarpetas por funcionalidad y su propia carpeta `shared/`.
- Los datos del servidor viven en Pinia, con un store por tema (`stores/category.js` → `useCategoryStore`). Cada store se crea con el ticket de su tema; no hay un store único para todo.
- El store llama a `services/`, guarda el resultado y lleva su estado de carga (`loading`) y de error (`error`). Las vistas y los componentes leen del store con `storeToRefs` y llaman a sus acciones.
- Los datos que cambian poco se conservan en Pinia. Los módulos que usan revalidación (servicios, categorías e inventario) vuelven a consultar al abrir su pantalla y al recuperar el foco de una pantalla de consulta activa mediante `useFocusRevalidation`. Los datos disponibles se conservan durante la actualización. Si dos secciones piden lo mismo a la vez, el store hace una sola petición. Una consulta anterior a un cambio local no puede sobrescribir ese cambio. Lo que cambia en vivo (agenda, resumen, mapa) se vuelve a pedir cada vez que se abre la pantalla.
- Al cerrar sesión se vacían todos los stores.
- Lo que solo le importa a un componente (un modal abierto, lo que se escribe en un formulario) se queda en el componente, no en el store.
- Un error al cargar se guarda en el store, se avisa con `useToast()` y la pantalla muestra un botón para reintentar. Un error al guardar también se avisa con `useToast()` y marca los campos con error.
- Todo lo que carga datos muestra tres estados: cargando, vacío y error.
- Cada subcarpeta `<zona>/<sección>/` corresponde a su ticket, para que dos personas puedan trabajar a la vez sin tocar los mismos archivos; si dos tickets tocan `shared/` o la misma sección, van uno después del otro.
- Se importa con `@/` (por ejemplo `@/components/ui/controls/AppButton.vue`), nunca con `../`.
- La conexión con el backend sigue la sección 1.5.

### 4.2 Backend (`backend/`)

Estructura estándar de Laravel. Cada carpeta se crea con el primer ticket que la necesita, no antes.

```
app/Enums/                      valores fijos (estado de una cita, rol)
app/Http/Controllers/Api/<Tema>/  una carpeta por tema, un controlador por funcionalidad (Auth/LoginController)
app/Http/Controllers/Webhooks/  mensajes que llegan de WhatsApp
app/Http/Requests/<Tema>/       validación de cada formulario, en la carpeta de su tema
app/Rules/                      validaciones que usan varios formularios (PhoneNumber)
app/Http/Resources/             forma del JSON que recibe el frontend
app/Http/Middleware/            sesión y permiso por rol
app/Models/                     una tabla = un modelo
app/Actions/<Tema>/             reglas del negocio, una clase por acción (Auth/SendVerificationCode)
app/Exceptions/                 ApiException: un error con un mensaje propio para el usuario
app/Mail/<Tema>/<Correo>/       un correo = una carpeta con su clase y su plantilla (sección 4.4)
app/Mail/Layout/                el marco común de los correos: encabezado, pie, piezas y colores
app/Integrations/               servicios externos: WhatsApp, Anthropic, Google
app/Events/<Tema>/              cambios que se publican en tiempo real por Reverb (Booking/…)
app/Jobs/                       tareas en segundo plano (envío de confirmaciones)
app/Policies/                   quién puede hacer qué
app/Support/                    piezas reutilizables sin tabla: la hora del negocio (BusinessTime) y la caché de consultas (Cache/)
routes/api.php                  carga un archivo de rutas por tema
routes/api/<tema>.php           las rutas de un tema (auth.php)
routes/channels.php             los canales de tiempo real (solo públicos y sin datos personales)
lang/es/                        textos en español de validación
tests/Feature/Api/<Tema>/       una prueba por endpoint
```

- El backend no tiene interfaz propia: la interfaz vive en `frontend/`. Las plantillas de correo viven con su correo en `app/Mail/`; no se usa `resources/views`.
- La sesión y los permisos se validan solo con middleware en las rutas (`auth:sanctum` y `role:<rol>`). Los controladores no revisan sesión, tokens ni roles.

### 4.3 Nombres

| Qué | Formato | Ejemplo |
|---|---|---|
| Componentes, vistas y layouts | `PascalCase.vue`. Las vistas llevan el nombre de la pantalla, sin sufijo `View` | `ServiceCard.vue`, `Login.vue` |
| Otros archivos `.js` | `camelCase.js` | `apiClient.js`, `format.js` |
| Servicios del frontend | `<tema>Service.js`, con el tema en singular | `categoryService.js`, `serviceService.js` |
| Stores | `stores/<tema>.js`, que exporta `use<Tema>Store` | `stores/session.js` → `useSessionStore` |
| Composables | `use<Algo>.js` | `useLenis.js` |
| Carpetas | minúsculas, en inglés | `components/admin/categories/` |
| Backend | convenciones de Laravel: modelo en singular, tabla en plural | `Service` → `services` |

### 4.4 Correos

Todos los correos comparten un marco (encabezado con la marca, tarjeta y pie) y cada correo tiene su propia carpeta con todo lo suyo.

```
app/Mail/
├─ Layout/                    marco común: html/, text/ y html/themes/kortesitos.css
└─ <Tema>/                    Auth, Workers…
   └─ <Correo>/               VerificationCode, PasswordReset…
      ├─ <Correo>Mail.php     asunto y datos
      └─ template.blade.php   el texto del correo, en Markdown
```

- Un correo nuevo se crea en dos pasos:
  1. `php artisan make:mail <Tema>/<Correo>/<Correo>Mail` crea la clase en su carpeta.
  2. En esa misma carpeta se crea `template.blade.php`, y la clase lo usa con `markdown: 'emails::<Tema>.<Correo>.template'`.
- La plantilla usa el marco `<x-mail::message>` y sus piezas: `button` (la acción principal), `code` (un código o una contraseña temporal), `panel` (un dato destacado), `table` y `subcopy` (la nota final). No lleva HTML propio ni colores: el aspecto vive en `app/Mail/Layout/`.
- El asunto y los textos van en español. Cada correo dice una sola cosa y tiene una sola acción principal.
- Los correos de seguridad (códigos y contraseñas) dicen cuánto dura lo que envían y terminan con «Si no pediste esto, puedes ignorar este correo».
- Las invitaciones al equipo también dicen cuánto dura su enlace, pero terminan con «Si no esperabas este correo, puedes ignorarlo», porque la persona no las pidió.
- El plan gratuito de Brevo envía 300 correos al día. Antes de agregar un correo, se calcula cuántos enviará al día.

| Correo | Carpeta | Ticket |
|---|---|---|
| Código de verificación | `app/Mail/Auth/VerificationCode/` | RQ-02 |
| Recuperar la contraseña | `app/Mail/Auth/PasswordReset/` | RQ-02 |
| Invitación al equipo, con un enlace para crear la contraseña | `app/Mail/Workers/WorkerInvitation/` | RQ-05 |
| Invitación al equipo para alguien que ya tenía cuenta | `app/Mail/Workers/WorkerAccessGranted/` | RQ-05 |
| Aviso a los demás administradores cuando se invita a un administrador | `app/Mail/Workers/AdminInvited/` | RQ-05 |

### 4.5 Imágenes y videos

- En R2 las imágenes de la app se guardan en WebP y los videos se guardan en MP4.
- El administrador puede subir JPG, PNG o WebP: el servidor reduce la imagen al tamaño máximo de su tipo y la convierte a WebP con calidad 80 % antes de guardarla.
- La subida de imágenes verifica el tipo real, la extensión permitida y el peso máximo de 10 MB. Antes de decodificar, se rechazan las dimensiones que superan 16 megapíxeles.
- La subida de videos acepta únicamente archivos MP4 de hasta 10 MB y 10 segundos. Laravel valida el tipo y la extensión, FFprobe comprueba el contenido y FFmpeg genera un MP4 H.264 nuevo, con resolución máxima de 720p, 30 FPS, reducción de peso objetivo del 80 % y tamaño final máximo de 3 MB. Se descartan los metadatos y pistas adicionales. El archivo original se mantiene temporal y solo se guarda en R2 el resultado procesado.
- Los archivos se nombran con UUID generados por el servidor. Los controles del navegador complementan las validaciones obligatorias del backend.
- Las imágenes de los correos van en PNG o JPG, porque algunos programas de correo no muestran WebP.

---

## 5. Pendiente (se define más adelante)
- Lista de revisión de la auditoría.
