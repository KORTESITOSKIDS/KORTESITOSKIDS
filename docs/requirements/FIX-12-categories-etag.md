# FIX-12 — Las categorías de la web responden «sin cambios» al volver a la pantalla

Ticket: KOR2004-43. Alcance aprobado el 2026-12-31. La rama sale de `main` y se une a `main`.

## 1. Qué es y para qué
La portada vuelve a pedir servicios y categorías cada vez que la pantalla recupera el foco (regla 4.1). Servicios responde «no cambió nada» (304) sin enviar datos y sin consultar la base. Categorías no: cada vez consulta la base y envía la lista completa.

- **Hoy:** Camila va a WhatsApp, vuelve a la portada y se le descargan otra vez todas las categorías.
- **Con el arreglo:** el servidor responde «no cambió nada» sin tocar la base. Si Ana renombró una categoría, Camila ve el nombre nuevo.

## 2. Alcance: qué incluye y qué no

**Incluye**
- La lista pública de categorías (`GET /categories`) se guarda en `QueryCache` y responde con `conditionalSuccess()`, igual que servicios.
- Esa caché se borra en cada acción que cambia la lista pública.
- El frontend envía la versión que ya tiene (`If-None-Match`) y guarda la nueva.

**No incluye**
- La lista del panel (`/admin/categories`).
- Cambiar cuándo se revisa: al abrir la pantalla y al recuperar el foco, como hoy.
- Servicios, que ya funciona así.

## 3. Cómo funciona

| Momento | Hoy | Con el arreglo |
|---|---|---|
| Primera visita | 200 con la lista | 200 con la lista y su versión (ETag) |
| Volver a la pantalla sin cambios | 200 con la lista completa y una consulta a la base | 304 sin datos; la lista sale de la caché |
| Volver después de un cambio en el panel | 200 con la lista nueva | Igual |

Una categoría solo se ve en la web si está activa y tiene al menos un servicio activo (`Category::publiclyVisible()`). Por eso la caché también se borra cuando cambia un servicio.

| Acción | Dónde se borra la caché |
|---|---|
| Crear, renombrar, activar o desactivar una categoría, o cambiar su foto | `SaveCategory`, junto a la de servicios |
| Borrar una categoría | `DeleteCategory`, junto a la de servicios |
| Reordenar las categorías | `SaveCategoryOrder`, nueva |
| Crear, activar o desactivar un servicio, o cambiar su categoría | `SaveService`, junto a la de servicios |
| Mover un servicio a otra categoría | `MoveService`, junto a la de servicios |

## 5. Casos reales y validaciones

| Caso | Qué pasa |
|---|---|
| Camila vuelve a la portada y nada cambió | 304 sin datos; la portada queda igual |
| Ana renombra «Cortes» a «Cortes de pelo» | La siguiente revisión trae 200 con el nombre nuevo |
| Ana reordena las categorías | La siguiente revisión trae el orden nuevo |
| Ana desactiva el único servicio activo de «Peinados» | «Peinados» deja de verse en la web |
| Ana mueve el último servicio de «Peinados» a «Cortes» | «Peinados» deja de verse y «Cortes» sigue |
| Redis no responde | `QueryCache` consulta la base directamente, como ya hace con servicios |

## 6. Opciones: cuál elegimos y por qué
- **A. Caché y ETag, como servicios (elegida).** La revisión no envía datos ni consulta la base. Es el mismo método que ya funciona en servicios.
- **B. Solo el ETag.** Más corto, pero cada revisión seguiría consultando la base.

El riesgo de A es que una acción olvide borrar la caché: la web mostraría categorías viejas hasta 60 segundos (`cache.query_ttl`). Las pruebas cubren cada acción.

## 7. Organización en `backend/` y `frontend/src/`

**Backend**
- `app/Support/Cache/QueryCache.php`: el grupo `CATEGORIES`.
- `app/Http/Controllers/Api/Categories/CategoryController.php`: `index()` usa la caché y `conditionalSuccess()`.
- `app/Actions/Categories/SaveCategory.php`, `DeleteCategory.php` y `SaveCategoryOrder.php`, y `app/Actions/Services/SaveService.php` y `MoveService.php`: borran la caché de categorías.
- `tests/Feature/Api/Categories/CategoryCatalogTest.php`: el 200 con ETag, el 304 y cada cambio de la sección 5.

**Frontend**
- `services/categoryService.js`: `getCategories(etag)` con `getConditional`, como `getPublicServices`.
- `stores/category.js`: la lista pública pasa la versión a `getCategories`.

No hay cambios en la base de datos.

## 8. Preguntas abiertas
Ninguna.

## 9. Checklist

**Preparación**
- [x] Alcance aprobado y ticket KOR2004-43 creado (2026-12-31)
- [x] Definición aprobada por el humano y la IA (2026-12-31)
- [x] Diagrama DBML: no aplica (sin tablas nuevas ni cambios en tablas)
- [x] Rama `FIX-12-categories-etag` creada desde `main` en `../KortesitosKids-fix12`, y ticket en «En curso» (2026-12-31)
- [x] Revisar que no choca con otro agente (2026-12-31: FIX-11 de Codex no toca estos archivos)

**Paso 1: backend**
- [x] Caché y ETag en la lista pública (2026-12-31)
- [x] La caché se borra en las 5 acciones (2026-12-31)
- [x] Pruebas del 200, el 304 y los cambios de la sección 5 (2026-12-31: 4 pruebas nuevas; con el código de `main` fallan las 4, y si una de las 5 acciones no borra la caché, falla una)

**Paso 2: frontend**
- [x] La lista pública envía y guarda su versión (2026-12-31)

**Paso 3: verificación**
- [x] `php -l`, `php artisan test`, Pint y `npm run build` (2026-12-31: 212 de 212 pruebas del backend, 22 de 22 del frontend)
- [x] curl: 200 con ETag y después 304 (2026-12-31: 1.206 bytes la primera vez, 0 bytes al volver)
- [x] Navegador de prueba: al perder y recuperar el foco, categorías responde 304 (2026-12-31: envía su versión, recibe 304 y las 10 categorías siguen en pantalla)

**Paso 4: cierre**
- [ ] Auditoría cruzada (Codex)
- [ ] Ticket en «En revisión»
- [ ] Pull request a `main` (lo une el usuario)
- [ ] Probado y aprobado por el usuario: ticket en «Listo»
