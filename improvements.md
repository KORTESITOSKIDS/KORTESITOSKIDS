# Mejoras y hallazgos pendientes

## RQ-04 — Servicios y precios

Rama: `RQ-04-service-catalog`

Hallazgos identificados durante la auditoría del tablero de categorías.

- [ ] **Prioridad alta — Deshacer puede revertir un movimiento posterior.** La API compara la categoría y `updated_at`. Se reprodujo en PostgreSQL que varios traslados dentro del mismo segundo pueden resultar en la misma categoría y fecha, y permitir que una operación antigua sobrescriba una más reciente. Revisar `backend/app/Actions/Services/MoveService.php` y `frontend/src/components/admin/categories/CategoryBoard.vue`. Propuesta: identificar cada movimiento con una versión propia, verificarla al guardar y deshacer, y probar movimientos consecutivos de dos administradores dentro del mismo segundo.

- [ ] **Prioridad media — Resultado incierto del guardado.** Se reprodujo en Chromium que el servidor guarda el cambio y, si se pierde la respuesta HTTP, Pinia devuelve visualmente la tarjeta a la categoría anterior. Actualmente solo se consulta el servicio afectado al recibir un conflicto 409. Revisar `frontend/src/stores/service.js`. Propuesta: verificar el estado del servicio cuando el resultado de una petición es incierto. Si la consulta también falla, indicar que el estado está pendiente de confirmación y ofrecer un reintento.

- [ ] **Prioridad media — Vigencia de la caché del tablero.** `loadAdmin()` conserva el catálogo durante toda la sesión después de la primera consulta. Se reprodujo en Chromium que salir del tablero y regresar puede mostrar asignaciones desactualizadas. Revisar `frontend/src/stores/service.js`. Propuesta acordada: conservar Pinia, añadir una caducidad configurable (60 segundos como valor inicial), aprovechar la consulta en curso y comprobar la vigencia al entrar o recuperar el foco. Las operaciones locales actualizan los servicios afectados utilizando la respuesta del servidor. La caducidad del catálogo cuenta desde la última consulta completa. Evitar que una respuesta de lectura antigua sobrescriba un movimiento en curso. La sincronización instantánea entre dispositivos se evaluará si se necesita posteriormente.

- [ ] **Prioridad alta — Vigencia de los destacados en el catálogo público.** La auditoría confirmó que los cambios de otra sesión solo aparecen tras recargar. La invalidación local funciona al guardar o mover servicios y modificar categorías. Integrar la caché compartida de Redis con TTL de 60 segundos y la comprobación de cambios en Pinia, conforme al plan aprobado del catálogo.

- [ ] **Prioridad media — Edición concurrente de destacados.** Se reprodujo que guardar un precio desde un formulario antiguo puede sobrescribir la selección de destacado de otra sesión. Revisar `frontend/src/components/admin/services/ServiceEditor.vue`. Enviar `featured` en ediciones únicamente cuando el administrador haya cambiado esa opción y evaluar los conflictos de edición simultánea.

- [ ] **Prioridad media — Auditoría específica de movimientos.** La tarjeta muestra el autor y la hora de la última edición general (`updated_by`, `updated_at`). Editar un precio o un nombre sustituye esos datos. Revisar `backend/app/Actions/Services/SaveService.php`, `backend/app/Http/Resources/ServiceResource.php` y `frontend/src/components/admin/categories/BoardServiceList.vue`. Propuesta: guardar los datos del último traslado de forma independiente y resolverlo junto con la versión de Deshacer. Presentar y aprobar el DBML antes de crear una migración.

- [ ] **Prioridad media — Límites de carga de imágenes.** La validación de Laravel admite 10 MB, pero la configuración de PHP también debe admitir ese tamaño y el resto del formulario. En la verificación anterior se observó un límite local de PHP inferior. Comprobar el entorno y el despliegue antes del cierre. Revisar además el límite de dimensiones de imágenes antes de decodificarlas en `backend/app/Actions/Images/StoreWebpImage.php` para controlar el consumo de memoria.

- [x] **Editor de servicios.** La creación y edición utilizan `ManageService.vue` y el mismo `ServiceEditor.vue`, con conexión mediante Pinia, carga de imágenes y validaciones compartidas. Se eliminó el formulario provisional.

- [ ] **Pendiente de integración — Catálogo público y video opcional.** Completar el catálogo público y definir la carga de video opcional, según el alcance acordado.

La revisión anterior del tablero pasó 174 pruebas de backend, Pint, compilación y pruebas HTTP y de navegador en una demo aislada. Los casos adicionales reproducidos necesitan corrección y verificación propia.
