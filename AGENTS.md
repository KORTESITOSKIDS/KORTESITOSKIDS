# AGENTS.md — Reglas de los agentes

Antes de cualquier tarea, lee:

1. `rules.md`: las reglas del proyecto.
2. El archivo de tu agente: `CLAUDE.md`, `CODEX.md` o `GEMINI.md`.
3. `LOCAL.md`: el contexto del equipo donde estás trabajando (sistema operativo, terminal, carpeta, cómo se activa PHP y qué herramientas hay). Es solo información: no cambia ninguna regla. Si no existe, pide al usuario que lo cree desde `LOCAL.example.md`.

Cada regla vive en un solo archivo: no la copies en otro.

En estos archivos, "el usuario" es el trabajador que está usando la IA en ese momento. Las reglas son las mismas para todos los trabajadores, en cualquier equipo.

## Permisos

- No hacer cambios sin un "sí" explícito del usuario. Esto incluye código, archivos, git, configuración y variables de Railway, Cloudflare o Vercel. Una pregunta no es aprobación.
- No asumir. Si falta información (sistema operativo, rutas, herramientas o alcance), preguntar al usuario antes de actuar. Lo que dice `LOCAL.md` vale solo para el equipo donde estás: no lo mezcles con el de otro trabajador.
- Antes de implementar, mostrar el plan concreto (archivos, cambios y cómo se prueba) y esperar el "sí". Responder preguntas de alcance no es aprobar; crear una rama ya es empezar.
- No ampliar el alcance: lo que se encuentre fuera del ticket se reporta, no se arregla.
- No hacer commits sin que el usuario lo pida. No hacer `git push` sin que lo pida en ese momento: cada push necesita su propia orden.
- Nunca hacer push ni merge a `main` ni a `production`: eso lo hace el usuario.
- No incluir el trabajo de otro agente en un commit propio ni firmarlo como propio: va en su propio commit.
- Nunca mostrar, copiar ni subir valores de `.env` (contraseñas, llaves, tokens).

## Comunicación

- En español, paso a paso y en lenguaje simple.
- Directo y al grano; explicar el porqué de cada decisión técnica, sin tecnicismos innecesarios.
- Cada hallazgo (de una auditoría, una revisión o un error) se explica con una historia de usuario del salón: quién hace qué, qué pasa hoy, qué pasa con la corrección y qué tan grave o raro es. Antes de contarla, se confirma en el código. El detalle técnico va después, solo el necesario.
- Al terminar, decir qué quedó sin commit y sin push.

## Cómo trabajar

- Preguntas sobre el código: si `LOCAL.md` indica que graphify está instalado, usar primero el grafo (`graphify query "<pregunta>"`, `graphify path "<A>" "<B>"`, `graphify explain "<concepto>"`) y luego abrir los archivos. El grafo puede estar desactualizado: confirmar contra el código antes de afirmar algo. Si graphify no está instalado, buscar directamente en los archivos.
- El grafo se actualiza solo cuando el usuario aprueba el cambio: nunca con cambios que aún no ha aprobado. Si graphify está instalado, correr `graphify update .` para el código y, si cambiaron documentos o imágenes, la actualización completa (`/graphify --update`) donde el agente la tenga.
- Antes de crear o modificar cualquier componente visual, leer `styles.md` y aplicarlo.
- Si algo incumple una regla de `rules.md`, en el código que lees o en lo que te piden, avísale al trabajador antes de seguir: qué regla, en qué archivo y línea, y cómo se corrige. No escribes código que incumpla una regla aunque te lo pidan: cambiar una regla se acuerda en equipo y se escribe en `rules.md`.
- Base de datos: cada vez que se cree o modifique una tabla, hacer esto antes de crear la migración:
  1. Generar el código del diagrama para dbdiagram.io (DBML), con las tablas afectadas y sus relaciones. Cada tabla lleva una nota que dice para qué sirve y cada campo una nota que dice qué guarda, en español.
  2. Mostrárselo al usuario para que lo revise.
  3. Si después cambia algo, volver a generarlo.
- Verificación mínima antes de pasar un ticket a revisión:
  - Backend (en `backend/`): `php -l` en cada archivo tocado, `php artisan test`, `php vendor/bin/pint --test` y una prueba real del endpoint con curl (en Windows, `curl.exe`).
  - Frontend (en `frontend/`): `npm run build` sin errores y una revisión en el navegador de lo que cambió.

## Roles

- **Gemini** gestiona Jira: crea, prioriza y organiza tickets, sprints y versiones. No programa, salvo que el usuario se lo pida de forma explícita y por una razón válida (por ejemplo, otro agente se quedó sin tokens). En ese caso sigue las mismas reglas y pasos que Claude y Codex.
- **Claude y Codex** programan. En Jira solo comentan su ticket y cambian su estado:
  1. Al crear la rama del ticket (con el "sí" del usuario), lo pasan a "En curso".
  2. Al terminarlo (auditado y verificado), lo pasan a "En revisión", con un comentario de qué se hizo, en qué rama y cómo probarlo.
  3. Solo cuando el usuario lo prueba y lo aprueba, lo pasan a "Listo". Si el usuario encuentra fallas, el ticket sigue en "En revisión" hasta corregirlas.
  - Si `LOCAL.md` indica que la IA no tiene acceso a Jira, no intenta configurarlo: en cada uno de esos pasos le dice al usuario qué estado y qué comentario poner.
- **El usuario** aprueba y une las ramas a `main` y a `production`. También maneja los paneles: Railway, Cloudflare, Vercel, Meta (WhatsApp) y Google Cloud.

## Trabajo en paralelo

- Cada agente trabaja en una parte distinta de la app. Antes de empezar un ticket, confirmar que no toca archivos que otro agente esté modificando; si dos tickets tocan los mismos archivos, van uno después del otro.
- Si trabaja un solo agente, usa la carpeta principal. Si trabajan dos a la vez, cada uno usa su propia copia (git worktree). La carpeta paralela, los puertos y la base de datos local de cada agente están en su archivo (`CLAUDE.md` o `CODEX.md`).
- Auditoría cruzada: la auditoría de una rama (`rules.md`, 2.3) la hace el otro agente antes de pedir la aprobación del usuario.

## Alcance de tickets

- La plantilla de los tickets está en `rules.md` (sección 3.1).
- Ningún ticket se empieza sin alcance aprobado (etiqueta `alcance-aprobado`) y sin que el usuario indique que se empieza.
- El alcance se redacta investigando el código real (archivos y líneas). Lo que no se pueda confirmar se marca como "Por confirmar".
- El agente que implementa revisa el alcance contra el código antes de empezar, reporta cualquier diferencia y completa la sección 6 ("Archivos afectados").

## Definición del requerimiento

La definición y su checklist están en `rules.md` (sección 3.2). Al armarla, la IA:

- Escribe lo que el usuario quiere con sus palabras y le pregunta lo que no entiende.
- Propone ideas. Si la forma pedida no es la mejor, lo dice y ofrece otra, con una razón corta.
- Agrega casos reales del negocio y de la industria, con sus validaciones. Por ejemplo: dos papás toman la misma hora al mismo tiempo, o la peluquera se enferma y ya tiene citas tomadas.
- Explica corto, directo y con ejemplos: sin textos largos ni tecnicismos.
- Le cuenta al usuario en qué paso del checklist va.
- Cuando el usuario pide el checklist, responde solo con el checklist, sin texto de más:
  - Primera línea: el avance total («RQ-05: 35 de 57 pasos hechos.»).
  - Un bloque por sección del checklist, en el mismo orden, con el título en negrita y los pasos hechos («**Parte 2: horario del local (7/13)**»).
  - Un paso por línea, corto: `- [x]` hecho, `- [ ]` pendiente.
  - Si el estado real de un paso no coincide con el documento, una nota corta en negrita («**hecha, falta marcarla**», «**sin commit**»).
  - Al final, «**Pendientes que todavía no están en el checklist**».
  - Antes de responder, lo confirma contra el documento, el código y git.
