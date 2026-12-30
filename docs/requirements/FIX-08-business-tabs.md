# FIX-08 — Pestañas de «Negocio» con teléfono con indicativo

Ticket: KOR2004-36. Alcance aprobado el 2026-12-24 (propuestas visuales y diagrama) y el 2026-12-25 (casilla del teléfono con país en la parte A). La rama sale de `RQ-05-team`, porque usa la pestaña «Horario», y llega a `main` después de RQ-05.

## 1. Qué es y para qué
El teléfono del local pasa a tener indicativo, como el WhatsApp. Los clientes ven «+57 304 450 5010» y en el celular lo tocan para llamar. Además, las pestañas de «Negocio» se rediseñan para que el administrador cometa menos errores y vea cómo quedan los datos en la web.

Hoy el teléfono es texto libre: se puede guardar «llámanos» o un número incompleto. La web lo muestra sin indicativo y no se puede tocar para llamar.

## 2. Alcance: qué incluye y qué no

Se hace en dos partes, en este orden:

| Orden | Parte | Qué incluye |
|---|---|---|
| 1 | **Parte A: teléfono con indicativo** | Base de datos, validación, API, web y la casilla del panel con su ícono |
| 2 | **Parte B: el panel** | Las 8 propuestas de las pestañas e íconos. Va después del FIX-07 (ancho completo) |

Incluye:
- El teléfono del local con país y número, validado según el país («Elige el país del teléfono.», «El número de Colombia tiene 10 dígitos.»).
- La migración convierte el teléfono guardado. Si no lo entiende, se detiene sin cambiar nada. Se puede revertir.
- La regla `PhoneNumber` nombra su campo («Escribe solo los números del teléfono.»). Los otros 5 formularios que la usan quedan igual.
- La API entrega `phone` con país, indicativo y número, igual que el WhatsApp, más `phone_url` para llamar.
- El pie de página y «Sobre nosotros» muestran «+57 304 450 5010», y se puede tocar para llamar.
- En el panel, la casilla del teléfono pide país y número, como la del WhatsApp, y lleva el ícono de teléfono en vez del logo de WhatsApp (pasó de la parte B el 2026-12-25).
- Parte B, propuestas aprobadas el 2026-12-24:
  1. Ubicación: una sola casilla «Coordenadas» donde se pega «3.386705, -76.5405061».
  2. Ubicación: vista previa del mapa y botón «Probar «Cómo llegar»».
  3. Ubicación: el identificador de Google Maps pasa a «Opciones avanzadas».
  4. Contacto: dos grupos, «Teléfono y WhatsApp» y «Redes sociales», con íconos y un botón para probar cada enlace.
  5. Contacto: «Los clientes te escriben al +57 304 450 5010.»
  6. Contacto, en computador: la tarjeta «Así lo ven los clientes».
  7. Sobre nosotros: ícono, dónde se ve en la web, caja que crece y contador.
  8. Un punto en la pestaña con cambios y, en el celular, una barra para guardar.
- Íconos: el teléfono lleva un ícono de teléfono y el WhatsApp su logo verde, en su fila y dentro de la casilla. El círculo del WhatsApp es blanco con borde, porque `styles.md` solo permite el verde dentro del logo.

No incluye:
- Cambios en la pestaña «Horario» (RQ-05).
- Pegar el enlace de Google Maps para que el sistema saque los datos solo.
- Cambios en el teléfono de los clientes o del equipo.
- Que el asistente de WhatsApp lea el teléfono (RQ-08).

## 7. Organización en `frontend/src/` y `backend/`

**Backend, parte A**
- `database/migrations/…_add_phone_country_to_businesses_table.php`: agrega `phone_country_id` y deja `phone` solo con números (hasta 15)
- `app/Models/Business.php`: relación `phoneCountry`
- `app/Rules/PhoneNumber.php`: el mensaje nombra su campo
- `app/Http/Requests/Business/UpdateBusinessRequest.php`: país del teléfono obligatorio y dígitos según el país
- `app/Http/Resources/BusinessResource.php`: `phone` como el WhatsApp, más `phone_url`
- `tests/Feature/Api/Business/`: se ajustan `BusinessShowTest` y `ManageBusinessTest`

**Frontend, parte A**
- `lib/phone.js`: formato «+57 304 450 5010», con el `formatPhone` que ya existe en `lib/format.js`
- `lib/businessForm.js`: la casilla del teléfono pasa a `type: 'phone'` con su país y su ícono
- `components/ui/forms/PhoneField.vue` y `components/admin/business/BusinessFields.vue`: ícono de teléfono o logo de WhatsApp dentro de la casilla; los demás formularios siguen con el de WhatsApp
- `components/layout/footer/AppFooter.vue` y `components/public/business/AboutLocation.vue`: muestran el teléfono con indicativo y llaman con el `phone_url` de la API

**Frontend, parte B** (en `components/admin/business/`, salvo donde se indica)
- `lib/businessForm.js` y `lib/maps.js`: coordenadas en una sola casilla
- `ui/navigation/AppTabs.vue`: punto en la pestaña con cambios
- `BusinessForm.vue` y `BusinessFields.vue`: usan las pestañas nuevas
- Nuevos: `LocationTab.vue`, `LocationPreview.vue`, `ContactTab.vue`, `ContactPreview.vue`, `AboutTab.vue`, `BusinessTextBlock.vue` y `SaveChangesBar.vue`

## 9. Checklist

**Preparación**
- [x] Alcance aprobado y ticket KOR2004-36 creado (2026-12-25)
- [x] Diagrama DBML del teléfono revisado (aprobado el 2026-12-24)
- [x] Rama `FIX-08-business-tabs` creada desde `RQ-05-team` y ticket en «En curso» (2026-12-25)
- [x] Definición aprobada por el humano y la IA (2026-12-25)
- [x] Revisar que no choca con otro agente (2026-12-25: RQ-18 no toca estos archivos y el FIX-07 no ha empezado. 2026-12-30: el RQ-05 no tiene cambios sin commit y solo tocó el «Horario», y el bot de WhatsApp no lee el teléfono del negocio)

**Parte A: teléfono con indicativo** (en testting desde el PR #40, 2026-12-30)
- [x] Migración: `businesses.phone_country_id` y `phone` solo con números (máximo 15). Convierte «304 450 5010» en Colombia + 3044505010; si no entiende el número, se detiene sin cambiar nada. Se puede revertir
- [x] `Business.php`: relación con el país del teléfono
- [x] `PhoneNumber.php`: el mensaje nombra su campo («Escribe solo los números del teléfono.»). Los otros 5 usos quedan igual
- [x] `UpdateBusinessRequest.php`: país obligatorio («Elige el país del teléfono.») y dígitos según el país
- [x] `BusinessResource.php`: `phone` con país, indicativo y número, más `phone_url` para llamar
- [x] Pruebas en `tests/Feature/Api/Business/`
- [x] `lib/phone.js`: formato «+57 304 450 5010»
- [x] Pie de página y «Sobre nosotros»: muestran el indicativo y se pueden tocar para llamar
- [x] `lib/businessForm.js`: el campo Teléfono pide el país, igual que el WhatsApp
- [x] `PhoneField.vue`: ícono dentro del campo (teléfono o logo de WhatsApp), pasó de la parte B el 2026-12-25
- [x] Verificación: `php -l`, pruebas, Pint, migrar/revertir/migrar en una copia, curl, build y navegador (360/768/1366)

**Parte B: pestañas del panel, después del FIX-07**
- [ ] Decidir si la parte B espera al FIX-07 y anotarlo en el ticket, que hoy dice «por confirmar»
- [ ] Traer a la rama los commits nuevos del RQ-05: el choque en `Business.php` ya se resolvió para testting en el PR #40
- [ ] Ubicación: un solo campo de coordenadas («3.386705, -76.5405061»)
- [ ] Ubicación: vista previa del mapa y botón «Probar «Cómo llegar»»
- [ ] Ubicación: el ID de Google pasa a «Opciones avanzadas»
- [ ] Contacto: dos grupos, con íconos y botones para probar
- [ ] Contacto: «Los clientes te escriben al +57 …»
- [ ] Contacto: tarjeta «Así lo ven los clientes»
- [ ] Sobre nosotros: ícono, dónde se muestra, caja que crece y contador
- [ ] Pestañas: punto en las que tienen cambios sin guardar y barra para guardar en el celular
- [ ] Las pestañas nuevas usan el ancho completo (FIX-07) a 1440, 1920 y 2560 px. Si se hacen antes del FIX-07, aplican el ancho completo por su cuenta
- [ ] Verificación: build y navegador (360/390/768/1366 y pantallas grandes)

**Cierre**
- [ ] Auditoría propia
- [ ] Auditoría cruzada (Codex)
- [ ] Teléfono de producción revisado antes de migrar (2026-12-30: producción todavía no tiene la tabla del negocio; se creará con «304 450 5010» y la migración lo convierte)
- [ ] Pull request a testting con la parte B
- [ ] Probado en testting por el usuario
- [ ] Ticket en «En revisión»
