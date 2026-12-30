// Labels, filters and sections of the team screens (RQ-05).
import { normalize } from '@/lib/text'

export const roleLabel = (person) =>
  person.role === 'admin' ? 'Administrador' : (person.worker_type?.name ?? 'Trabajador')

export const isInvited = (person) => person.status === 'pending' || person.status === 'expired'

// A filter is '' (everyone), 'admin' or 'type:<code>' (the workers of one type).
const matches = (person, filter) =>
  !filter ||
  (filter === 'admin'
    ? person.role === 'admin'
    : person.role === 'worker' && `type:${person.worker_type?.code}` === filter)

// The search ignores accents and capitals and looks at the name and the email.
export function filterTeam(team, { search = '', filter = '' } = {}) {
  const words = normalize(search.trim())

  return team.filter(
    (person) => (!words || normalize(`${person.name} ${person.email}`).includes(words)) && matches(person, filter),
  )
}

// Each chip counts the people it shows with the current search; only types someone has get a chip.
export function teamFilterChips(team, search) {
  const found = filterTeam(team, { search })
  const types = new Map()
  for (const person of team) {
    if (person.role === 'worker' && person.worker_type) types.set(person.worker_type.code, person.worker_type.name)
  }

  return [
    { value: '', label: 'Todos' },
    { value: 'admin', label: 'Administradores' },
    ...[...types]
      .sort(([, a], [, b]) => a.localeCompare(b, 'es'))
      .map(([code, name]) => ({ value: `type:${code}`, label: name })),
  ].map((chip) => ({ ...chip, count: found.filter((person) => matches(person, chip.value)).length }))
}

// In the address the filter is ?role=admin or ?type=<code>.
export function filterFromQuery(query) {
  if (query.role === 'admin') return 'admin'
  return typeof query.type === 'string' && query.type ? `type:${query.type}` : ''
}

export const filterQuery = (filter) => ({
  role: filter === 'admin' ? 'admin' : undefined,
  type: filter.startsWith('type:') ? filter.slice(5) : undefined,
})

const SECTIONS = [
  { key: 'invited', title: 'Por aceptar', has: isInvited },
  { key: 'active', title: 'Activos', has: (person) => person.status === 'active' },
  { key: 'inactive', title: 'Desactivados', has: (person) => person.status === 'inactive' },
]

// The server already sorts the team; each section keeps that order.
export const groupTeam = (people) =>
  SECTIONS.map(({ has, ...section }) => ({ ...section, people: people.filter(has) })).filter(
    (section) => section.people.length,
  )
