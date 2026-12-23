# Mejoras y hallazgos pendientes

## RQ-04 — Servicios y precios

Rama: `RQ-04-service-catalog`

Hallazgos identificados durante la auditoría del tablero de categorías.

- [x] **Prioridad alta — Deshacer puede revertir un movimiento posterior.** Incorporada la columna `services.version` con valor inicial 1. Laravel exige `expected_version` y compara la versión bajo el bloqueo de la fila. Las modificaciones reales y las desasignaciones al eliminar categorías incrementan la versión. Pinia conserva la versión devuelta por el movimiento y el tablero rechaza un Deshacer antiguo, incluso cuando la categoría y la fecha coinciden. PostgreSQL local confirmó versiones 2, 3 y 4 en el mismo segundo, conflicto HTTP 409 al intentar deshacer la versión 2 y éxito al deshacer la versión 4. La prueba se revirtió y el catálogo conservó los 30 servicios y cinco videos.

- [ ] **Prioridad media — Resultado incierto del guardado.** Reproducido nuevamente en la auditoría. La petición de traslado confirma en el servidor la categoría B y versión 2, pero al perderse la respuesta HTTP Pinia conserva la categoría A y versión 1 sin consultar el detalle (cero consultas de recuperación). Actualmente solo se consulta el servicio afectado al recibir un conflicto 409. Revisar `frontend/src/stores/service.js`. Propuesta: verificar el estado del servicio cuando el resultado de una petición es incierto. Si la consulta también falla, indicar que el estado está pendiente de confirmación y ofrecer un reintento.

- [ ] **Prioridad media — Vigencia de la caché del tablero.** Se reprodujo en Chromium que salir del tablero y regresar podía mostrar asignaciones desactualizadas. `useCachedQuery.js` revalida al entrar, comparte las consultas en curso y protege las tarjetas frente a respuestas antiguas mientras se mueven. `useFocusRevalidation.js` añade la actualización al recuperar el foco del tablero cuando no hay una edición o movimiento local en curso. Pendiente realizar la prueba completa de este flujo con dos administradores en el navegador.

- [x] **Prioridad alta — Una redirección antigua puede sustituir la pantalla actual por un 404.** Corregido con `useRouteRequest.js`, utilizado en las vistas de detalle de servicio y categoría. La operación verifica la pantalla activa y la revisión vigente antes de redirigir. Chromium confirmó que `/about` conserva su contenido después de liberar las respuestas retrasadas de ambas vistas, mientras que un servicio inexistente sigue mostrando 404 cuando su pantalla permanece activa.

- [x] **Prioridad media — Las consultas HTTP carecen de un tiempo máximo de espera.** Corregido en `apiClient.js` con diez segundos de espera para lecturas GET y HEAD, respetando los límites explícitos por petición. Las escrituras y cargas de archivos conservan su política. Chromium confirmó el fin de una lectura detenida a los diez segundos y un reintento exitoso.

- [x] **Prioridad media — La interfaz oculta datos disponibles si falla la revalidación.** Corregido en el carrusel de categorías, los destacados, el menú de servicios y el selector de trabajadores. Los resultados disponibles siguen visibles junto al reintento. Chromium confirmó que los diez enlaces de categorías se mantienen durante un fallo inmediato y durante un fallo por tiempo máximo de espera, y que el reintento vuelve a cargar los datos.

- [x] **Prioridad alta — Vigencia de los destacados en el catálogo público.** La caché compartida de Redis se invalida desde Laravel y Pinia revalida al navegar y recuperar el foco, reutilizando ETag. Se comprobó el cambio de precio previamente. En la auditoría reciente, una sesión administrativa realizó cambios por la API y una pestaña pública real de Chromium reflejó la desactivación, reactivación, retiro de un destacado y desaparición del detalle de un servicio oculto al recuperar el foco. Se retiró el servicio y la cuenta temporales. La revalidación periódica mientras el usuario permanece en la pantalla queda como una decisión de alcance.

- [x] **Prioridad alta — Migración pendiente en la base local compartida.** Aplicada `2026_12_19_000000_add_featured_to_services_table.php` en PostgreSQL local con autorización del usuario. Se conservaron los 30 servicios registrados. Una prueba de creación y edición que incluía `featured` pasó dentro de una transacción revertida, y el conteo final siguió siendo 30.

- [x] **Prioridad alta — Recuperación de Redis tras una invalidación fallida.** Corregido el 21 de diciembre. La versión del grupo se persiste en PostgreSQL dentro de la transacción de escritura. Durante una interrupción se recuperan los datos directamente de PostgreSQL y, cuando Redis vuelve a responder, se utiliza la versión nueva. Verificado contra Redis local y mediante una prueba del catálogo que oculta una categoría durante la interrupción.

- [x] **Prioridad alta — Configuración de Redis en entornos nuevos.** Corregido el 21 de diciembre. Predis es el cliente predeterminado y `.env.example` documenta las variables de conexión. La lectura continúa desde PostgreSQL ante fallos de acceso a Redis, incluido el cliente phpredis sin su extensión. La invalidación depende exclusivamente de la transacción de PostgreSQL. La verificación del despliegue en Railway sigue pendiente en `rq-04.md`.

- [x] **Prioridad media — Consultas simultáneas al vencer el caché.** Corregido el 21 de diciembre con un bloqueo de Laravel por clave y una segunda comprobación tras adquirirlo. La misma prueba de cuatro procesos con Redis local pasó de cuatro reconstrucciones a una. Ante el agotamiento de la espera de tres segundos se permite una lectura directa para conservar la disponibilidad.

- [x] **Prioridad alta — Ediciones concurrentes de servicios.** La columna `version` protege los traslados y se incrementa con las ediciones, pero `SaveService.php` aún acepta un formulario antiguo sin comprobar su versión. Reproducido en PostgreSQL local: el primer administrador cambió un precio de 20.000 a 21.000 COP y desactivó un servicio (versión 2). El segundo guardó un formulario anterior para modificar el destacado (versión 3), restableciendo el precio de 20.000 COP y reactivando el servicio. Se revirtió la prueba. Propuesta: enviar la versión cargada en el editor, validarla bajo bloqueo de fila antes de persistir y ofrecer una recuperación del conflicto sin perder los cambios locales del formulario. Resuelto el 23 de diciembre: el editor envía `expected_version` y `SaveService.php` responde 409 si cambió; el editor avisa y recarga el servicio. Detalle en `rq-04.md`, «Ediciones al mismo tiempo».

- [ ] **Prioridad media — Auditoría específica de movimientos.** La tarjeta muestra el autor y la hora de la última edición general (`updated_by`, `updated_at`). Editar un precio o un nombre sustituye esos datos. Revisar `backend/app/Actions/Services/SaveService.php`, `backend/app/Http/Resources/ServiceResource.php` y `frontend/src/components/admin/categories/BoardServiceList.vue`. El control de versiones de Deshacer ya está implementado. Falta guardar los datos del último traslado de forma independiente, previa revisión del DBML.

- [ ] **Prioridad media — Límites de carga en producción.** El servidor de prueba local admite 10 MB por archivo y 24 MB por solicitud. `StoreWebpImage.php` verifica el peso y limita las dimensiones a 16 megapíxeles antes de decodificar. Queda comprobar los límites equivalentes del backend desplegado y la disponibilidad de FFmpeg y FFprobe.

- [ ] **Prioridad media — Respaldo visual de archivos inaccesibles.** La auditoría del catálogo local comprobó que las 30 URLs de imágenes de servicios y 9 de categorías responden HTTP 404. Las cinco URLs de video responden HTTP 206. Las rutas de imagen están registradas en los datos de prueba y sus archivos no están disponibles. El listado administrativo tiene una recuperación de imágenes con `@error`; varias tarjetas públicas y el detalle solo eligen el respaldo cuando falta la URL, por lo que una URL existente pero rota puede dejar un espacio vacío. Propuesta: reutilizar una recuperación de imagen común en las pantallas públicas y corregir las referencias de los datos de prueba.

- [x] **Editor de servicios.** La creación y edición utilizan `ManageService.vue` y el mismo `ServiceEditor.vue`, con conexión mediante Pinia, carga de imágenes y validaciones compartidas. Se eliminó el formulario provisional.

- [x] **Integración del catálogo público.** La lista general y el selector de reservas consumen los stores existentes, con filtros, revalidación, reintentos y selección desde el detalle. Las pruebas de navegación y recuperación de una lectura fallida pasaron en Chromium.

- [x] **Criterio de publicación de servicios sin categoría.** Decidido el 21 de diciembre: los servicios activos sin categoría y los de categorías ocultas aparecen en «Todos», sin exponer la categoría oculta. Los servicios nuevos inician desactivados. Implementado en `ServiceCatalogController.php`, la página del servicio y el editor.

- [x] **Video opcional.** Implementado en el editor y detalle público con FFmpeg y FFprobe, duración máxima de 10 segundos, validación de formato real y peso, salida MP4 de hasta 3 MB e invalidación del catálogo. Verificado con conversión real, almacenamiento simulado y navegador. La carga en R2 desde el despliegue está pendiente.

- [ ] **Análisis antivirus de archivos.** Evaluar una solución bajo demanda en una mejora posterior. Se acordó posponer el servicio permanente ClamAV por su consumo de recursos.

La revisión anterior del tablero pasó 174 pruebas de backend, Pint, compilación y pruebas HTTP y de navegador en una demo aislada. Los casos adicionales reproducidos necesitan corrección y verificación propia.
