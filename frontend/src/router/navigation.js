// Navigation items shared by headers, the sidebar and the bottom tab bar.
import {
  PhAddressBook,
  PhCalendarBlank,
  PhChartBar,
  PhHouse,
  PhListChecks,
  PhMapTrifold,
  PhPackage,
  PhScissors,
  PhStorefront,
  PhTag,
  PhUsersThree,
} from '@phosphor-icons/vue'

export const publicNav = [
  { to: '/', label: 'Inicio', icon: PhHouse, exact: true },
  { to: '/services', label: 'Servicios', icon: PhScissors, also: ['/categories'] },
  { to: '/about', label: 'Nosotros', icon: PhStorefront },
  { to: '/book', label: 'Reservar', icon: PhCalendarBlank },
]

// Phone tab bar: Inicio in the middle; PublicLayout adds the account tab at the end.
export const publicTabs = ['/services', '/about', '/', '/book'].map((to) => publicNav.find((item) => item.to === to))

export const workerNav = [
  { to: '/worker', label: 'Agenda', icon: PhListChecks, exact: true },
  { to: '/worker/schedule', label: 'Horario', icon: PhCalendarBlank },
]

export const adminNav = [
  { to: '/admin', label: 'Resumen', icon: PhChartBar, exact: true },
  { to: '/admin/floor', label: 'Mapa', icon: PhMapTrifold },
  { to: '/admin/services', label: 'Servicios', icon: PhScissors },
  { to: '/admin/workers', label: 'Equipo', icon: PhUsersThree },
  { to: '/admin/clients', label: 'Clientes', icon: PhAddressBook },
  { to: '/admin/inventory', label: 'Inventario', icon: PhPackage, desktopOnly: true },
  { to: '/admin/business', label: 'Negocio', icon: PhStorefront, desktopOnly: true },
]

// Tabs inside the admin Servicios section.
export const adminServiceTabs = [
  { key: 'services', to: { name: 'admin-services' }, label: 'Servicios', icon: PhScissors },
  { key: 'categories', to: { name: 'admin-categories' }, label: 'Categorías', icon: PhTag },
]

// «also»: other sections that belong to the item, like a category page under «Servicios».
export const isActive = (currentPath, item) =>
  typeof item.to === 'string'
  && (item.exact ? currentPath === item.to : [item.to, ...(item.also ?? [])].some((path) => currentPath.startsWith(path)))
