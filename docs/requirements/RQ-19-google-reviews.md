# RQ-19 — Reseñas de Google

Ticket: KOR2004-27. Alcance aprobado. La rama `RQ-19-google-reviews` sale de `main`; el backend se hizo primero y luego se unió `RQ-07-public-site` para usar el diseño Pasarela. Se une a `main` después de RQ-07.

## 1. Qué es y para qué
La web muestra la calificación y las reseñas reales del negocio en Google, sin pagar por la API y cumpliendo sus políticas. Un papá que entra al Inicio ve «4,9 · 120 reseñas en Google» y, al bajar, lo que otras familias escribieron. Si quiere, abre el perfil en Google o deja su propia reseña.

## 2. Alcance: qué incluye y qué no

**Incluye**
- Backend (hecho, commit `125d4d6`): `GET /api/reviews` con Places API (New), tope diario de 30 consultas, límite de 5 por hora por visitante y «sin reseñas» cuando Google falla o se acaba el tope.
- Inicio: la calificación y el número de reseñas en la barra de datos, y la sección «Lo que dicen de nosotros» con hasta 5 reseñas positivas (4 y 5 estrellas) en un montón de tarjetas, «Ver todas en Google» y «Dejar una reseña».
- Nosotros: la insignia con la calificación sobre la ilustración.
- Se quita el marcador de testimonios de `stores/business.js` y `businessService.js`.

**No incluye**
- Más reseñas que las que da Google, ni guardarlas en la base de datos o en el navegador.
- La cuenta de Google Cloud, la clave, el tope de Google Cloud y la alerta de presupuesto (los configura el dueño).
- Las calificaciones de los trabajadores (RQ-16).

## 3. Cómo funciona
- La consulta sale solo cuando la sección de reseñas (o la insignia de Nosotros) aparece en pantalla.
- La respuesta queda en memoria mientras la pestaña está abierta: Inicio, Nosotros e Inicio otra vez gastan una sola consulta. Al recargar o cerrar la pestaña se borra.
- La barra de datos del Inicio usa la misma respuesta que la sección.
- Si no hay reseñas, se ocultan la calificación y las tarjetas, y queda el enlace «Ver reseñas en Google», que no gasta consultas.
- Si el negocio no tiene identificador de Google, no se muestra nada.
- Si falla nuestro servidor: un aviso y «Reintentar» (regla 4.1).

## 4. Casos de uso
- Un papá abre el Inicio y no baja: no se consulta a Google.
- Baja hasta «Lo que dicen de nosotros»: se consulta una vez; la barra de arriba también muestra la calificación.
- Pasa a Nosotros: la insignia usa la misma respuesta, sin otra consulta.
- Toca «Dejar una reseña»: se abre Google para escribirla.

## 5. Casos reales y validaciones
- Se acabó el tope de 30 del día: se ve «Ver reseñas en Google» en lugar de las reseñas.
- Google no responde: igual que el tope.
- Una reseña muy larga: se corta a pocas líneas, con «Ver en Google».
- Una reseña sin foto del autor: se muestra su inicial sobre un color pastel.
- Una reseña sin nombre: «Cliente de Google» (lo pone el backend).
- Alguien recarga muchas veces: el servidor lo frena a las 20 por minuto.

## 6. Opciones: cuál elegimos y por qué
- **Las 5 reseñas en un montón de tarjetas** (2026-12-31, cambio de diseño). Primero se hizo la cuadrícula de 4 del diseño; después se eligió el componente Stack de Vue Bits: una reseña de frente y las demás en abanico detrás, que se pasan arrastrando o con las flechas. Se descartó el Circular Carousel de Vue Bits porque solo admite imágenes y gira el texto. Stack usa `motion-v`, ya aprobada para Vue Bits.
- **Solo reseñas positivas** (2026-12-31, pedido del usuario para cuidar la imagen del local): el servidor envía solo las de 4 y 5 estrellas. La calificación y el total siguen siendo los de Google, el texto dice «Algunas opiniones de clientes» y «Ver todas en Google» lleva al perfil completo, para no dar una impresión engañosa. Las estrellas usan el dorado `--color-star`.
- **Políticas de Google** (auditoría del 2026-12-31, verificadas en la página de políticas de Places): un aviso de cómo se filtran y ordenan las reseñas («Mostramos algunas reseñas de 4 y 5 estrellas, en el orden de relevancia de Google Maps»), la atribución «Google Maps» sin traducir en la sección, cada tarjeta, la barra y la insignia, un enlace «Ver en Google Maps» en cada reseña y «Traducida por Google» cuando Google traduce una reseña.
- **Límite por visitante: 5 por hora** (antes 20 por minuto), para que una sola persona no gaste las 30 consultas del día. Sin clave de Google no se gasta el tope.
- **La insignia de Nosotros es decorativa**: mientras carga o si falla no muestra nada ni avisa. La sección del Inicio sí avisa y ofrece «Reintentar».
- **Place ID**: el panel solo acepta el identificador (empieza por ChIJ…), no la dirección de Maps; al cambiarlo u ocultar el negocio, la web vuelve a pedir las reseñas.
- **`motion-v` en `useCardStack`**: se aclaró la regla 1.4 para permitir el composable propio de un componente de Vue Bits.
- **Una consulta por visita** (memoria de la pestaña), no por página: gasta menos del tope sin guardar nada.
- **La insignia de Nosotros consulta al abrir la página**, porque está a la vista. El tope de 30 protege el costo.

## 7. Organización en `frontend/src/` y `backend/`
- `config/apiEndpoints.js`: `reviews.show`.
- `services/reviewService.js` y `stores/review.js` (`useReviewStore`).
- `composables/useWhenVisible.js`: avisa una vez cuando un elemento aparece en pantalla.
- `components/public/reviews/`: `GoogleReviews.vue` (sección del Inicio), `ReviewCard.vue`, `ReviewStars.vue` y `GoogleRatingBadge.vue` (Nosotros).
- `components/ui/display/CardStack.vue`, `composables/useCardStack.js` y `lib/cardStackMotion.js`: el montón de tarjetas, adaptado de Stack de Vue Bits (JavaScript, variables de `styles.md`, flechas, contador y aviso para lectores de pantalla).
- Se tocan `HomeInfoBar.vue`, `Home.vue`, `AboutIntro.vue`, `stores/business.js`, `services/businessService.js` y la tabla de `rules.md` 4.1.

## 8. Preguntas abiertas
- Ninguna.

## 9. Checklist
- [x] Definición aprobada por el humano y la IA (2026-12-31: una consulta por visita, insignia en Nosotros; las 5 reseñas en el montón de tarjetas)
- [x] Diagrama DBML revisado: no aplica (no hay tablas nuevas; no se guardan reseñas)
- [x] Backend: conexión con Google, ruta, límites y pruebas (`125d4d6`)
- [x] Unir RQ-07 para el diseño Pasarela (`90518fe`)
- [x] Ticket en «En curso» (2026-12-31)
- [x] Frontend: endpoint, servicio, store y consulta al aparecer en pantalla (2026-12-31; pruebas en `tests/reviewStore.test.js`)
- [x] Frontend: sección del Inicio, calificación en la barra e insignia de Nosotros, con sus tres estados (2026-12-31; la barra usa texto pequeño en computador para que quepan los cuatro datos, como el diseño)
- [x] Frontend: quitar el marcador de testimonios (2026-12-31)
- [x] Verificación mínima (AGENTS.md): build, pruebas, curl y navegador (2026-12-31: build; 34 de 34 en el frontend; 462 de 466 en el backend, con las 2 fallas de RQ-08 que ya estaban y 2 omitidas; Pint; curl: 200 con `no-store` y «sin reseñas» sin clave, 429 desde la petición 21; navegador a 360, 390, 768, 1024, 1280, 1440 y 1920 px con `/api/reviews` simulado)
- [x] Probar con la clave real de Google (2026-12-31: una consulta real; 4,5 con 521 reseñas y 5 reseñas con foto, sin la clave en la respuesta. En este equipo PHP no tiene lista de certificados (`curl.cainfo`), así que la prueba se hizo con la de Git; en Railway no hace falta)
- [x] Cambio a montón de tarjetas con las 5 reseñas (2026-12-31; probado en el navegador a 360, 390 y 1280 px con la respuesta real: flechas, arrastre con mouse y dedo, enlaces que abren sin pasar la tarjeta, arrastre desde un enlace que no lo abre, teclado y movimiento reducido)
- [x] Solo reseñas de 4 y 5 estrellas y estrellas doradas (2026-12-31; 2 pruebas nuevas en el backend; navegador a 360, 390 y 1280 px con la respuesta real: quedan 3 de 5)
- [x] Correcciones de la auditoría por roles (2026-12-31: 5 auditores; políticas de Google, límite por visitante, regla 1.7, espacio reservado al cargar, número junto a las estrellas, carga diferida del montón, validación del Place ID y pruebas nuevas)
- [ ] Auditoría cruzada
- [x] Ticket en «En revisión» (2026-12-31: KOR2004-27, con el comentario de la rama)
