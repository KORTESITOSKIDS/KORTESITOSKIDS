# REGLAS — Kortesitos Kids

Reglas del proyecto. Aplican a todos los que trabajan en este repositorio, personas o asistentes de IA. Las reglas de comportamiento de los agentes de IA están en `AGENTS.md`.

**Idioma:**
- **Inglés:** el código y todo lo técnico. Esto incluye nombres de archivos, rutas, componentes, variables, funciones, tablas, comentarios y ramas.
- **Español:** la documentación del proyecto, los tickets de Jira, los mensajes de commit (título y cuerpo) y los textos que ve el usuario de la app.

---

## 0. Proyecto

- Requerimientos y tickets: Jira, proyecto KortesitosKids, clave `KOR2004` (https://abrahamstavebenitez-1790191020447.atlassian.net). Es la fuente de verdad de lo que falta por hacer.
- `styles.md`: guía visual (tipografía, colores, formas y diseño responsive).
- `LOCAL.md`: contexto del equipo de cada trabajador (sistema operativo, terminal, carpeta, cómo se activa PHP y qué herramientas tiene). No se sube a git: cada uno lo crea copiando `LOCAL.example.md`. Es solo información y no cambia ninguna regla.
- PHP 8.5 en todos los equipos y en producción. Antes de cualquier comando de PHP o Composer, comprobar con `php -v`. Cómo se activa en cada equipo está en su `LOCAL.md`.

---

## 1. Código

### 1.1 Tamaño de los componentes
- Un componente tiene **como máximo unas 400 líneas de código**. Si crece más, se divide en componentes más pequeños o se mueve la lógica a un composable o helper.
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
| Estilos | Tailwind CSS, con las variables de `styles.md` |
| Fuente | `@fontsource/fredoka` |
| Íconos | `@phosphor-icons/vue` (solo los íconos que pida cada requerimiento) |
| Scroll suave | `lenis` |
| Mapa del local en el panel del administrador (canvas) | `konva` + `vue-konva` (versión core, solo las figuras que se usan) |
| Secciones fijas con scroll (más adelante, solo en la portada) | GSAP + ScrollTrigger |
| PWA (al final) | `vite-plugin-pwa` |

---

## 2. Flujo de Git

### 2.1 Ramas
| Rama | Propósito |
|---|---|
| `production` | Lo que está publicado. Protegida: no se une nada "porque sí". |
| `main` | Todo el código actualizado y auditado. |
| `KK-<número>-<nombre>` | Una rama por requerimiento (su ticket de Jira). |

### 2.2 Nombre de las ramas
Cada requerimiento se implementa en **su propia rama**. La rama se nombra así:
- Primero, la clave de su ticket de Jira (`KK-<número>`), en mayúsculas para que Jira enlace la rama con el ticket.
- Después, un nombre corto en minúsculas, separado por guiones.

```
KK-1-login
KK-2-service-catalog
KK-3-booking-flow
```

Un requerimiento = una rama. No se mezclan requerimientos en la misma rama.

### 2.3 Flujo de un requerimiento
1. Se crea `KK-<número>-<nombre>` y el requerimiento se implementa ahí.
2. **No se abre un pull request hasta que la rama y su implementación estén auditadas.**
3. La auditoría se hace **en esa misma rama**: lo que se encuentre se corrige ahí.
4. Una vez auditada y corregida, la rama se une a `main` (pull request).
5. `main` tiene todo el código actualizado. Las versiones pasan de `main` a `production`.

```
KK-1-login  --(auditoría + correcciones en la rama)-->  main  -->  production
```

### 2.4 Reglas de `production`
- A `production` **nunca** se une nada a la ligera. Solo recibe código que ya pasó por `main`, o la corrección de un error como se describe abajo.
- Si se encuentra un error en producción de un requerimiento, se **corrige en la rama de ese requerimiento** (por ejemplo, `KK-1-login`), se audita ahí y luego se une a `production`.
- Después de una corrección en producción, la misma rama también se une a `main`, para que `main` y `production` no se separen.

### 2.5 Mensajes de commit
Cada commit empieza con la clave del ticket, igual que la rama:

```
KK-<número>: <título en español>

<cuerpo opcional en español: el porqué del cambio>
```

```
KK-10: Agrega el formulario de inicio de sesión con redirección por rol
KK-10: Corrige la expiración del enlace para recuperar la contraseña
```

- La clave va en mayúsculas y seguida de dos puntos, para que Jira enlace el commit con el ticket.
- El título va en español y empieza con un verbo en presente que dice qué hace el commit (`Agrega`, `Corrige`, `Elimina`). Tiene un máximo de 72 caracteres y no lleva punto final.
- El cuerpo es opcional y va separado por una línea en blanco. Explica el porqué del cambio; el qué ya se ve en el código.
- Un commit, un cambio lógico. No se mezclan tickets en un commit.

### 2.6 Resumen
- Requerimiento → su propia rama (`KK-N-nombre`) → auditoría y correcciones en la rama → `main` → `production`.
- Cada commit empieza con `KK-N:`.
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

## 4. Pendiente (se define más adelante)
- Estructura de carpetas y convenciones de nombres.
- Lista de revisión de la auditoría.
