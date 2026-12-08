// Navigation items shared by headers, the sidebar and the bottom tab bar.
import {
  PhAddressBook,
  PhCalendarBlank,
  PhChartBar,
  PhHouse,
  PhListChecks,
  PhMapTrifold,
  PhScissors,
  PhStorefront,
  PhTag,
  PhUsersThree,
} from '@phosphor-icons/vue'

export const publicNav = [
  { to: '/', label: 'Inicio', icon: PhHouse, exact: true },
  { to: '/services', label: 'Servicios', icon: PhScissors },
  { to: '/about', label: 'Nosotros', icon: PhStorefront },
  { to: '/book', label: 'Reservar', icon: PhCalendarBlank },
]

export const workerNav = [{ to: '/worker', label: 'Agenda', icon: PhListChecks, exact: true }]

export const adminNav = [
  { to: '/admin', label: 'Resumen', icon: PhChartBar, exact: true },
  { to: '/admin/floor', label: 'Mapa', icon: PhMapTrifold },
  { to: '/admin/services', label: 'Servicios', icon: PhScissors },
  { to: '/admin/categories', label: 'Categorías', icon: PhTag, desktopOnly: true },
  { to: '/admin/workers', label: 'Equipo', icon: PhUsersThree },
  { to: '/admin/clients', label: 'Clientes', icon: PhAddressBook },
  { to: '/admin/business', label: 'Negocio', icon: PhStorefront, desktopOnly: true },
]

export const isActive = (currentPath, item) =>
  item.exact ? currentPath === item.to : currentPath.startsWith(item.to)
