import assert from 'node:assert/strict'
import { mkdtemp, rm } from 'node:fs/promises'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { setImmediate } from 'node:timers/promises'
import { after, before, test } from 'node:test'
import { createPinia, setActivePinia } from 'pinia'
import { createServer } from 'vite'

let server
let cacheDir
let apiClient
let useServiceStore
let toastTexts

before(async () => {
  cacheDir = await mkdtemp(join(tmpdir(), 'kortesitoskids-move-test-'))
  server = await createServer({
    root: fileURLToPath(new URL('..', import.meta.url)),
    configFile: false,
    envDir: false,
    cacheDir,
    resolve: { alias: { '@': fileURLToPath(new URL('../src', import.meta.url)) } },
    server: { middlewareMode: true, ws: false, watch: null },
    appType: 'custom',
  })
  ;({ default: apiClient } = await server.ssrLoadModule('/src/config/apiClient.js'))
  ;({ useServiceStore } = await server.ssrLoadModule('/src/stores/service.js'))
  toastTexts = await server.ssrLoadModule('/src/composables/useToast.js')
})

after(async () => {
  await server?.close()
  if (cacheDir) await rm(cacheDir, { recursive: true, force: true })
})

const response = (config, data) => ({ data: { data, message: 'Operación exitosa.' }, status: 200, statusText: 'OK', headers: {}, config })
const lostResponse = (config) => ({ config, message: 'Network Error' })

// The server keeps its own copy of the service; a lost answer never reaches the store.
function boardServer({ savesMove, detailFails = false }) {
  const saved = { reference: 'SRV-1', category_slug: 'adultos', version: 1, updated_at: '2026-12-24T12:00:00Z' }
  const calls = []
  let detail = null
  const adapter = async (config) => {
    calls.push(`${config.method} ${config.url}`)
    if (config.url === '/admin/services/board') return response(config, [{ ...saved }])
    if (config.method === 'patch') {
      if (savesMove) Object.assign(saved, { category_slug: JSON.parse(config.data).category_slug, version: saved.version + 1 })
      throw lostResponse(config)
    }
    assert.equal(config.url, '/admin/services/SRV-1')
    if (detailFails) throw lostResponse(config)
    if (detail) return detail.promise.then(() => response(config, { ...saved }))
    return response(config, { ...saved })
  }
  const holdDetail = () => {
    let release
    detail = { promise: new Promise((done) => { release = done }) }
    return () => release()
  }
  return { saved, calls, adapter, holdDetail }
}

test('a lost answer to a saved move keeps the card where the server put it, with undo data', async () => {
  setActivePinia(createPinia())
  const store = useServiceStore()
  const backend = boardServer({ savesMove: true })
  apiClient.defaults.adapter = backend.adapter
  await store.loadAdmin()

  const release = backend.holdDetail()
  const moving = store.move('SRV-1', 'ninas')
  await setImmediate()
  assert.equal(store.services[0].category_slug, 'ninas')
  assert.equal(store.moving.has('SRV-1'), true)
  release()

  const result = await moving
  assert.deepEqual(result, {
    message: toastTexts.SERVICE_MOVE_CONFIRMED, previousCategory: 'adultos', categorySlug: 'ninas', version: 2,
  })
  assert.equal(store.services[0].category_slug, 'ninas')
  assert.equal(store.services[0].version, 2)
  assert.equal(store.moving.size, 0)
  assert.deepEqual(backend.calls.slice(1), ['patch /admin/services/category/SRV-1', 'get /admin/services/SRV-1'])
})

test('a lost answer to a move that was not saved restores the card with the current version', async () => {
  setActivePinia(createPinia())
  const store = useServiceStore()
  const backend = boardServer({ savesMove: false })
  apiClient.defaults.adapter = backend.adapter
  await store.loadAdmin()
  backend.saved.version = 3

  await assert.rejects(store.move('SRV-1', 'ninas'), /No pudimos conectar con el servidor/)
  assert.equal(store.services[0].category_slug, 'adultos')
  assert.equal(store.services[0].version, 3)
  assert.equal(store.moving.size, 0)
})

test('a move that cannot be confirmed restores the card and asks to reload', async () => {
  setActivePinia(createPinia())
  const store = useServiceStore()
  const backend = boardServer({ savesMove: true, detailFails: true })
  apiClient.defaults.adapter = backend.adapter
  await store.loadAdmin()

  await assert.rejects(store.move('SRV-1', 'ninas'), (cause) => {
    assert.equal(cause.message, toastTexts.SERVICE_MOVE_UNCONFIRMED)
    assert.equal(cause.unconfirmed, true)
    return true
  })
  assert.equal(store.services[0].category_slug, 'adultos')
  assert.equal(store.moving.size, 0)
})
