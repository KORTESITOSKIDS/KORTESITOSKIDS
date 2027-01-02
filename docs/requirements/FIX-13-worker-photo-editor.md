# FIX-13 — Ajustar la foto del equipo, nueva o ya guardada

Ticket: KOR2004-44. Alcance aprobado el 2027-01-01; la Parte 2 (ajustar la foto guardada), el 2027-01-02. La rama sale de `RQ-07-public-site` y se une a `main` después de ella.

## 1. Qué es y para qué
Hoy la foto de un trabajador se sube tal cual y la app la muestra dentro de un círculo, recortada por el centro. Si la foto es de cuerpo entero o la persona no está en el centro, el círculo muestra el pecho o la pared, y no hay forma de corregirlo.

Con este arreglo, al elegir una foto nueva aparece un editor: la persona la mueve, la acerca y la gira hasta que la cara quede dentro del círculo, y se guarda exactamente eso.

Parte 2: una foto que ya está guardada también se puede ajustar con el mismo editor, sin buscar el archivo otra vez. R2 deja mostrar la foto, pero no deja que el navegador la lea para recortarla (no envía el permiso CORS), así que el backend se la entrega a la app.

## 2. Alcance: qué incluye y qué no

**Incluye**
- Vista previa con el círculo que se verá en la app.
- Mover la foto con el dedo o el mouse.
- Acercar o alejar con una barra, con dos dedos y con la rueda del mouse.
- Girar la foto 90°.
- Volver al encuadre original («Restablecer»).
- Guardar con «Guardar foto» o cancelar cerrando la ventana: la foto anterior se queda.
- Teclado: flechas para mover, + y − para acercar.
- Las dos pantallas que usan la misma ventana: la foto del trabajador (panel, Equipo) y la foto del administrador en «Mi cuenta».
- La subida de hoy no cambia: el backend sigue revisando el archivo, enderezándolo, reduciéndolo a 600 px y guardándolo en R2 como WebP al 80 %.
- Parte 2: «Ajustar foto» abre el editor con la foto guardada. Al guardar se sube como una foto nueva y se borra la anterior, como hoy.

**No incluye**
- Recuperar lo que ya se recortó: si una foto se guardó con el editor, solo queda ese cuadrado; se puede acercar, mover y girar, pero no alejar (guardar también la original se descartó el 2027-01-02).
- Ajustar una foto de Google: no está en R2; se cambia eligiendo una nueva.
- Filtros, brillo o recortes con otra forma.
- Cambios en la base de datos o en las imágenes de servicios y categorías.
- Librerías nuevas: se hace con lo que ya trae el navegador.

## 5. Casos reales y validaciones

| Caso | Qué pasa |
|---|---|
| Foto de cuerpo entero | Se acerca hasta la cara y el círculo muestra solo la cara |
| Foto tomada de lado con el celular | Se ve derecha en el editor; si aun así está acostada, «Girar» la endereza |
| La persona suelta la foto fuera del círculo | La foto vuelve a cubrir el círculo: nunca queda un borde vacío |
| Foto muy pequeña y muy acercada | Se guarda con su tamaño real, sin estirarla |
| Se equivocó de foto | «Cambiar imagen» abre otra y el encuadre vuelve a empezar |
| Cierra la ventana sin guardar | No se sube nada y sigue la foto anterior |
| PNG con fondo transparente | El fondo queda blanco |
| Foto subida antes del editor (completa, 600 px) | «Ajustar foto» permite encuadrarla entera |
| Foto ya recortada con el editor | Se puede acercar, mover y girar dentro de lo guardado |
| Foto de Google | No aparece «Ajustar foto»; si se pide igual, el backend responde 404 |
| La foto se borró de R2 por error | El backend responde 404 con «No encontramos la foto guardada. Sube una nueva.» |
| Dos administradores ajustan la misma foto | Vale la última que se guarda, como hoy al subir una foto |

## 7. Organización en `frontend/src/` y `backend/`

**Parte 1**

- `components/ui/forms/ImageCropper.vue` (nuevo): el editor, con el círculo, la barra de zoom, «Girar» y «Restablecer».
- `composables/useImageCrop.js` (nuevo): mover, acercar con dos dedos o con la rueda, y el teclado.
- `lib/images.js`: los límites del encuadre y `cropImage()`, que dibuja el cuadrado elegido y lo devuelve como JPG.
- `components/ui/forms/ImageUpload.vue`: un espacio opcional para mostrar el editor en lugar de la vista previa mientras hay una foto nueva.
- `components/shared/PhotoSheet.vue`: usa el editor y sube la foto recortada.

**Parte 2**
- Backend: `GET /admin/workers/photo/{member}` (solo administradores) y `GET /auth/account/photo` (el administrador, su propia foto). `app/Actions/Images/ReadStoredImage.php` lee la foto de R2 y la devuelve dentro de la respuesta de siempre (`data.image`, como `data:image/webp;base64,…`). Métodos nuevos en `TeamController` y `AccountController`; pruebas en `TeamMemberPhotoTest.php` y `AccountPhotoTest.php`.
- Frontend: `workerService.js` y `authService.js` piden la foto; `stores/worker.js` y `stores/session.js` la devuelven como archivo (`lib/images.js`); `PhotoSheet.vue` muestra «Ajustar foto» (también `ImageUpload.vue`, con un espacio para ese botón); `TeamMember.vue` y `AccountPhoto.vue` le dicen de dónde sale la foto.
- Sin cambios en la base de datos.

## 9. Checklist

**Preparación**
- [x] Alcance aprobado por el usuario (2027-01-01: solo fotos nuevas)
- [x] Definición aprobada por el humano y la IA (2027-01-01)
- [x] Diagrama DBML: no aplica (sin tablas nuevas ni cambios en tablas)
- [x] Rama `FIX-13-worker-photo-editor` creada desde `RQ-07-public-site` en `../KortesitosKids-fix13`
- [x] Ticket [FIX-13] creado en Jira (KOR2004-44) y en «En curso» (2027-01-01)
- [x] Revisar que no choca con otro agente (2027-01-01: Codex no tiene cambios en estos archivos)

**Paso 1: editor de la foto**
- [x] Límites del encuadre y `cropImage()` en `lib/images.js`
- [x] `useImageCrop.js`: mover, dos dedos, rueda (también en Firefox) y teclado
- [x] `ImageCropper.vue`: círculo, barra de zoom, «Girar» y «Restablecer». Recuadro de 240 px en el celular y 272 px en el computador, para que todo quepa sin scroll
- [x] `ImageUpload.vue`: espacio para el editor
- [x] `PhotoSheet.vue`: usa el editor y sube la foto recortada. Mientras se edita no muestra el texto de ayuda (queda para lectores de pantalla)

**Paso 2: verificación**
- [x] `npm run build` sin errores (2027-01-01)
- [x] Navegador en celular y computador: mover, acercar, girar, restablecer, guardar y cancelar (2027-01-01, 32 comprobaciones)
- [x] La foto guardada se ve en el círculo igual que en el editor (revisado píxel por píxel)
- [x] Foto vertical del celular y PNG transparente
- [x] Prueba del usuario en la app real, en local (2027-01-01): funciona bien

**Parte 2: ajustar la foto guardada**
- [x] Alcance aprobado por el usuario (2027-01-02: opción A, sin guardar la original)
- [x] Ticket KOR2004-44 actualizado (2027-01-02: Parte 2, etiqueta `backend`, asignado a Abraham Stave)
- [x] Backend: rutas, `ReadStoredImage` y métodos de los controladores
- [x] Backend: pruebas (entrega, sin foto, foto de Google, archivo perdido, permisos)
- [x] Frontend: servicios, stores y archivo desde la respuesta
- [x] Frontend: «Ajustar foto» en `PhotoSheet.vue`, `TeamMember.vue` y `AccountPhoto.vue`
- [x] Verificación: `php -l`, `php artisan test` (460 de 462: las 2 del bot fallan igual sin este cambio), Pint, curl y `npm run build` (2027-01-02)
- [x] Navegador en la app real en local: ajustar una foto guardada y guardarla (2027-01-02, 9 comprobaciones)

**Cierre**
- [ ] Auditoría cruzada
- [ ] Ticket en «En revisión»
