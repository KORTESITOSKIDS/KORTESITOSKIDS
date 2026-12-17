# FIX-06 — Definición previa de cada requerimiento

## 1. Qué es y para qué
Antes de programar un requerimiento o un arreglo, el humano y la IA escriben juntos qué se va a hacer y un checklist. Así los choques de alcance se ven antes del código (como el de RQ-03 con RQ-04 en la página de categorías) y el auditor revisa contra una lista.

## 2. Alcance: qué incluye y qué no
Incluye:
- `rules.md`: la carpeta `docs/requirements/` (sección 0), el paso de definición en el flujo (2.3 y 2.6) y la sección 3.2 con la plantilla, el checklist y desde cuándo aplica.
- `AGENTS.md`: cómo se comporta la IA al armar la definición y la revisión en el navegador dentro de la verificación mínima.
- Este archivo, como primera definición.

No incluye:
- Definiciones para lo que ya está en curso (RQ-03, RQ-04, RQ-15).
- Cambios en `CODEX.md` ni `GEMINI.md`: los dos agentes leen `rules.md` y `AGENTS.md` antes de cada tarea.
- Cambios en la plantilla del ticket de Jira (3.1).

## 7. Organización
Solo documentos: `rules.md`, `AGENTS.md` y `docs/requirements/FIX-06-requirement-definition.md`. No toca código.

## 9. Checklist
- [x] Definición aprobada por el humano y la IA
- [x] Diagrama DBML: no aplica
- [x] Backend: no aplica
- [x] Frontend: no aplica
- [x] Regla escrita en `rules.md` y `AGENTS.md`
- [x] Verificación: no aplica (solo documentos)
- [x] Auditoría propia: se agregaron esta definición, la transición y la revisión en el navegador
- [ ] Auditoría cruzada
- [ ] Ticket [FIX-06] creado en Jira y en «En revisión»
