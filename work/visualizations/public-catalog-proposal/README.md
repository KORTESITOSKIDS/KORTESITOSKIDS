# Propuesta visual del catálogo público — RQ-04

Prototipo sobre el commit `85d88cc` de `RQ-04-service-catalog`. Utiliza ocho servicios ficticios, las ilustraciones existentes del proyecto, navegación por categoría y los componentes actuales del catálogo, detalle y selección de reserva.

## Reproducción aislada

Desde la raíz del repositorio, en macOS con las dependencias del frontend instaladas:

```sh
proposal_dir=$(mktemp -d)
proposal_patch="$PWD/work/visualizations/public-catalog-proposal/preview.patch"
git archive 85d88cc frontend | tar -xf - -C "$proposal_dir"
ln -s "$PWD/frontend/node_modules" "$proposal_dir/frontend/node_modules"
(cd "$proposal_dir" && git apply --unidiff-zero "$proposal_patch")
(cd "$proposal_dir/frontend" && VITE_API_URL=/api npm run build -- --base=/catalog-preview/)
```

Servir el directorio compilado `dist` bajo `/catalog-preview/`, con las rutas públicas de la aplicación disponibles en el mismo origen. Las vistas se abren en `/catalog-preview/index.html#/`, `/catalog-preview/index.html#/services` y `/catalog-preview/index.html#/book`. En la propuesta, los servicios y categorías son datos ficticios proporcionados por los servicios del frontend. Las rutas hash y la desactivación de PWA pertenecen a la demostración.

## Verificado

- Navegación de inicio a catálogo y detalle, filtrado por categoría y selección de servicio al reservar.
- Distribución sin desplazamiento horizontal involuntario en 320, 375, 768 y 1440 px.
- Compilación del frontend y variante de auditoría con la API real del entorno aislado.

## Pendiente para la implementación definitiva

- Conectar las vistas al catálogo real de Pinia, manteniendo el cliente HTTP y las rutas de la aplicación.
- Diferenciar errores de carga y catálogos vacíos, mostrar aviso y reintento.
- Definir la actualización de la caché pública después de cambios administrativos.
- Definir el criterio de servicios destacados y confirmar la visibilidad de servicios sin categoría.
- La selección de trabajadores se completa con RQ-05.

La propuesta es un parche para una copia temporal. La rama conserva su código funcional de aplicación y la API existente.
