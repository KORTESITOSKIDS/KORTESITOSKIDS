# REGLAS — Kortesitos Kids

Reglas del proyecto. Aplican a todos los que trabajan en este repositorio, personas o asistentes de IA. Las reglas de comportamiento de los agentes de IA están en `AGENTS.md`.

**Idioma:**
- **Inglés:** el código y todo lo técnico. Esto incluye nombres de carpetas, archivos, rutas, componentes, variables, funciones, tablas, comentarios y ramas.
- **Español:** la documentación del proyecto, los tickets de Jira, los mensajes de commit (título y cuerpo) y los textos que ve el usuario de la app.

---

## 0. Proyecto

- Requerimientos y tickets: Jira, proyecto KortesitosKids, clave `KOR2004` (https://abrahamstavebenitez-1790191020447.atlassian.net). Es la fuente de verdad de lo que falta por hacer.
- `styles.md`: guía visual (tipografía, colores, formas y diseño responsive).
- `LOCAL.md`: contexto del equipo de cada trabajador (sistema operativo, terminal, carpeta, cómo se activa PHP y qué herramientas tiene). No se sube a git: cada uno lo crea copiando `LOCAL.example.md`. Es solo información y no cambia ninguna regla.
- PHP 8.5 en todos los equipos y en producción. Antes de cualquier comando de PHP o Composer, comprobar con `php -v`. Cómo se activa en cada equipo está en su `LOCAL.md`.

---

## 1. Código

### 1.1 Tamaño de los archivos
- Un componente tiene **como máximo 400 líneas**. Una vista o un layout, **como máximo 300**. Cualquier otro archivo de código, como máximo 400.
- Se cuentan todas las líneas del archivo (script, template, estilos, comentarios y líneas en blanco), las que muestra el editor.
- Si un componente se pasa, se divide en componentes más pequeños o su lógica se mueve a un composable o helper. Si una vista se pasa, sus bloques pasan a componentes: la vista carga los datos y arma la pantalla.
- Un componente, una responsabilidad.

### 1.2 Comentarios
- Los comentarios son **prudentes y precisos**: explican el *porqué* o una regla que no es obvia, no lo que el código ya dice.
- Nada de código comentado, comentarios de relleno ni explicaciones largas.

### 1.3 Estilos
- Colores, fuentes y tamaños salen **solo** de las variables definidas en `styles.md` / `variables.css`. Nunca se escribe un color, una fuente o un tamaño fijo dentro de un componente.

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

### 1.5 Conexión con el backend
- Toda ruta del backend que usa el frontend se escribe en `src/config/apiEndpoints.js`, agrupada por tema. Ningún otro archivo escribe una ruta del backend.
- La app tiene un solo cliente HTTP: `src/config/apiClient.js`. No se crea otro, y nadie llama a `axios` ni a `fetch` directamente.
- Solo los archivos de `src/services/` usan `apiClient`, y solo los stores (`src/stores/`) llaman a las funciones de `services/`. Las vistas y los componentes usan los stores.
- Las rutas siguen el estilo REST: la ruta nombra la cosa (`/services`) y el método dice la acción (`GET`, `POST`, `PUT`, `DELETE`).

---

## 2. Flujo de Git

### 2.1 Ramas
| Rama | Propósito |
|---|---|
| `production` | Lo que está publicado. Protegida: no se une nada "porque sí". |
| `main` | Todo el código actualizado y auditado. |
| `RQ-<número>-<nombre>` | Una rama por requerimiento, con el número del requerimiento. |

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

### 2.3 Flujo de un requerimiento
1. Se crea `RQ-<número>-<nombre>` y el requerimiento se implementa ahí.
2. **No se abre un pull request hasta que la rama y su implementación estén auditadas.**
3. La auditoría se hace **en esa misma rama**: lo que se encuentre se corrige ahí.
4. Una vez auditada y corregida, la rama se une a `main` (pull request).
5. `main` tiene todo el código actualizado. Las versiones pasan de `main` a `production`.

```
RQ-02-login  --(auditoría + correcciones en la rama)-->  main  -->  production
```

### 2.4 Reglas de `production`
- A `production` **nunca** se une nada a la ligera. Solo recibe código que ya pasó por `main`, o la corrección de un error como se describe abajo.
- Si se encuentra un error en producción de un requerimiento, se **corrige en la rama de ese requerimiento** (por ejemplo, `RQ-02-login`), se audita ahí y luego se une a `production`.
- Después de una corrección en producción, la misma rama también se une a `main`, para que `main` y `production` no se separen.

### 2.5 Mensajes de commit
Cada commit empieza con el número del requerimiento, igual que la rama:

```
RQ-<número>: <título en español>

<cuerpo opcional en español: el porqué del cambio>
```

```
RQ-02: Agrega el formulario de inicio de sesión con redirección por rol
RQ-02: Corrige la expiración del enlace para recuperar la contraseña
```

- El número va en mayúsculas, con dos dígitos y seguido de dos puntos.
- El título va en español y empieza con un verbo en presente que dice qué hace el commit (`Agrega`, `Corrige`, `Elimina`). Tiene un máximo de 72 caracteres y no lleva punto final.
- El cuerpo es opcional y va separado por una línea en blanco. Explica el porqué del cambio; el qué ya se ve en el código.
- Un commit, un cambio lógico. No se mezclan requerimientos en un commit.

### 2.6 Resumen
- Requerimiento → su propia rama (`RQ-N-nombre`) → auditoría y correcciones en la rama → `main` → `production`.
- Cada commit empieza con `RQ-N:`.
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

---

## 4. Estructura del proyecto

### 4.1 Frontend (`frontend/src/`)

```
main.js · App.vue
config/         apiClient.js (el único cliente HTTP) · apiEndpoints.js (todas las rutas del backend)
services/       un archivo por tema (<tema>Service.js): las funciones que llaman al backend
router/         index.js (rutas y permisos) · navigation.js (menús)
layouts/        PublicLayout · PanelLayout
views/          una vista por ruta, agrupadas por zona: public/, auth/, worker/, admin/
components/     ui/ (genéricos), layout/ (marco y marca) y una carpeta por tema
stores/         un store de Pinia por tema: llama a services/ y guarda los datos
composables/    lógica reutilizable con estado de Vue
lib/            funciones puras de la interfaz (formatos, textos, imágenes, mapas)
assets/styles/  main.css · variables.css
```

Carpetas de tema en `components/` y su ticket:

| Carpeta | Ticket |
|---|---|
| `auth/` | RQ-02 |
| `categories/` | RQ-03 |
| `services/` | RQ-04 |
| `workers/` | RQ-05, RQ-16 |
| `business/` | RQ-06 |
| `bot/` | RQ-08 |
| `booking/` | RQ-09 |
| `agenda/` | RQ-11 |
| `summary/` | RQ-12 |
| `clients/` | RQ-13 |
| `floor/` | RQ-14 |

- Una vista por ruta, en `views/<zona>/`.
- Un componente va en la carpeta de su tema. Si es genérico y no conoce el negocio, va en `ui/`; `ui/` no importa `services/` ni stores.
- Los datos del servidor viven en Pinia, con un store por tema (`stores/category.js` → `useCategoryStore`). Cada store se crea con el ticket de su tema; no hay un store único para todo.
- El store llama a `services/`, guarda el resultado y lleva su estado de carga (`loading`) y de error (`error`). Las vistas y los componentes leen del store con `storeToRefs` y llaman a sus acciones.
- Lo que casi no cambia (negocio, categorías, servicios) se pide una vez y se reutiliza. Lo que cambia en vivo (agenda, resumen, mapa) se vuelve a pedir cada vez que se abre la pantalla.
- Al cerrar sesión se vacían todos los stores.
- Lo que solo le importa a un componente (un modal abierto, lo que se escribe en un formulario) se queda en el componente, no en el store.
- Un error al cargar se guarda en el store y se muestra en la pantalla. Un error al guardar vuelve al formulario y se muestra junto a su botón.
- Todo lo que carga datos muestra tres estados: cargando, vacío y error.
- Cada carpeta de tema corresponde a un ticket, para que dos personas puedan trabajar a la vez sin tocar los mismos archivos.
- Se importa con `@/` (por ejemplo `@/components/ui/AppButton.vue`), nunca con `../`.
- La conexión con el backend sigue la sección 1.5.

### 4.2 Backend (`backend/`)

Estructura estándar de Laravel. Cada carpeta se crea con el primer ticket que la necesita, no antes.

```
app/Enums/                      valores fijos (estado de una cita, rol)
app/Http/Controllers/Api/       un controlador por tema
app/Http/Controllers/Webhooks/  mensajes que llegan de WhatsApp
app/Http/Requests/              validación de cada formulario
app/Http/Resources/             forma del JSON que recibe el frontend
app/Http/Middleware/            permiso por rol
app/Models/                     una tabla = un modelo
app/Actions/                    reglas del negocio, una clase por acción (CreateAppointment, AssignWalkIn)
app/Integrations/               servicios externos: WhatsApp, Anthropic, Google
app/Jobs/                       tareas en segundo plano (envío de confirmaciones)
app/Policies/                   quién puede hacer qué
routes/api.php                  todas las rutas de la API
tests/Feature/Api/              una prueba por endpoint
```

- El backend no tiene interfaz propia: la interfaz vive en `frontend/`. `resources/views` solo guarda plantillas de correo.

### 4.3 Nombres

| Qué | Formato | Ejemplo |
|---|---|---|
| Componentes, vistas y layouts | `PascalCase.vue` (las vistas terminan en `View`) | `ServiceCard.vue`, `HomeView.vue` |
| Otros archivos `.js` | `camelCase.js` | `apiClient.js`, `format.js` |
| Servicios del frontend | `<tema>Service.js`, con el tema en singular | `categoryService.js`, `serviceService.js` |
| Stores | `stores/<tema>.js`, que exporta `use<Tema>Store` | `stores/session.js` → `useSessionStore` |
| Composables | `use<Algo>.js` | `useLenis.js` |
| Carpetas | minúsculas, en inglés | `components/categories/` |
| Backend | convenciones de Laravel: modelo en singular, tabla en plural | `Service` → `services` |

---

## 5. Pendiente (se define más adelante)
- Lista de revisión de la auditoría.
