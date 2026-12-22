// Labels of the team screens (RQ-05).
export const roleLabel = (person) =>
  person.role === 'admin' ? 'Administrador' : (person.worker_type?.name ?? 'Trabajador')

export const isInvited = (person) => person.status === 'pending' || person.status === 'expired'
