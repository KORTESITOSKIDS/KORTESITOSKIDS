# FIX-11 — Navegación móvil del panel administrativo

Ticket: [KOR2004-42](https://abrahamstavebenitez-1790191020447.atlassian.net/browse/KOR2004-42). La rama `FIX-11-mobile-navigation` parte de `RQ-19-google-reviews`.

## 1. Qué es y para qué

La barra inferior permite acceder desde el celular a todas las opciones del panel administrativo. Antes, Inventario y Negocio quedaban fuera de la navegación móvil.

## 2. Alcance

En los menús con más de cinco opciones, la barra muestra cuatro accesos y el botón **Más**. El botón abre un panel inferior con Clientes, Inventario y Negocio en el menú administrativo. Al elegir una sección, el panel se cierra y **Más** indica que esa sección está activa.

El alcance se limita al frontend. Se conservan las rutas, los permisos y los menús de escritorio, público y trabajador.

## 7. Archivos y cómo probar

- `frontend/src/components/layout/navbar/BottomNav.vue` distribuye las opciones y reutiliza `BottomSheet`.
- `frontend/src/components/ui/navigation/TabBar.vue` permite mostrar el botón **Más** junto a los enlaces.
- `frontend/src/router/navigation.js` habilita Inventario y Negocio en la lista del menú móvil.

En el panel de administración, probar **Más** a 320, 360 y 390 px. Elegir cada destino y comprobar el cierre del panel y el indicador activo. Abrir y cerrar con teclado para verificar el retorno del foco con Escape. Comprobar también los accesos en escritorio y en los menús público y trabajador.

## 9. Checklist

- [x] Registrar el alcance y los criterios de aceptación en Jira.
- [x] Crear la rama del arreglo desde RQ-19.
- [x] Implementar **Más** y habilitar los tres accesos en móvil.
- [x] Verificar la compilación, las pruebas del frontend y la navegación en el navegador.
- [x] Completar la auditoría cruzada.
- [ ] Validar visualmente con el responsable del ticket.
