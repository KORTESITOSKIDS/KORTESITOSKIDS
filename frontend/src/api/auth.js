// Simulated login: no password, the demo just picks a role.
import { copy, db, wait } from './db'

export async function loginAs({ role, workerId }) {
  await wait(200)
  if (role === 'admin') return { role: 'admin', name: 'Administrador' }
  const worker = db().workers.find((w) => w.id === workerId)
  if (!worker) throw new Error('Trabajador no encontrado.')
  return { role: 'worker', workerId: worker.id, name: worker.name }
}

// Active workers listed on the login screen.
export async function getLoginWorkers() {
  await wait(100)
  return copy(db().workers.filter((w) => w.active).map((w) => ({ id: w.id, name: w.name, role: w.role })))
}
