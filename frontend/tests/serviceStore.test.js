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
let useCategoryStore

before(async () => {
  cacheDir = await mkdtemp(join(tmpdir(), 'kortesitoskids-store-test-'))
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
  ;({ useCategoryStore } = await server.ssrLoadModule('/src/stores/category.js'))
})

after(async () => {
  await server?.close()
  if (cacheDir) await rm(cacheDir, { recursive: true, force: true })
})

function response(config, data, meta = undefined) {
  return { data: { data, meta, message: 'Operación exitosa.' }, status: 200, statusText: 'OK', headers: {}, config }
}

function deferredResponse(config) {
  let resolve
  const promise = new Promise((done) => { resolve = done })
  return { promise, resolve: (data, meta) => resolve(response(config, data, meta)) }
}

test('the real Pinia stores revalidate services and categories on a subsequent load', async () => {
  setActivePinia(createPinia())
  const services = useServiceStore()
  const categories = useCategoryStore()
  let price = 30000
  let categoryName = 'Cortes'
  const calls = { services: 0, categories: 0 }

  apiClient.defaults.adapter = async (config) => {
    if (config.url === '/services') {
      calls.services += 1
      return response(config, [{ slug: 'corte', category_slug: 'cortes', duration_min: 30, price }])
    }
    assert.equal(config.url, '/categories')
    calls.categories += 1
    return response(config, [{ slug: 'cortes', name: categoryName, image_url: null }])
  }

  await Promise.all([services.loadPublic(), services.loadPublic(), categories.load(), categories.load()])
  assert.deepEqual(calls, { services: 1, categories: 1 })
  assert.equal(services.publicServices[0].price, 30000)

  price = 35000
  categoryName = 'Cortes infantiles'
  await Promise.all([services.loadPublic(), categories.load()])
  assert.deepEqual(calls, { services: 2, categories: 2 })
  assert.equal(services.publicServices[0].price, 35000)
  assert.equal(categories.categories[0].name, 'Cortes infantiles')
})

test('the service store sends the saved ETag and keeps its data on HTTP 304', async () => {
  setActivePinia(createPinia())
  const store = useServiceStore()
  const sent = []
  let price = 30000
  let etag = 'W/"first"'

  apiClient.defaults.adapter = async (config) => {
    const validator = config.headers.get('If-None-Match') ?? null
    sent.push(validator)
    if (validator === etag) {
      assert.equal(config.validateStatus(304), true)
      return { data: '', status: 304, statusText: 'Not Modified', headers: { etag }, config }
    }
    const result = response(config, [{ slug: 'corte', price, category_slug: 'cortes', duration_min: 30 }])
    return { ...result, headers: { etag } }
  }

  await store.loadPublic()
  const original = store.publicServices
  await store.loadPublic()
  assert.equal(store.publicServices, original)
  assert.equal(store.publicLoaded, true)
  assert.equal(store.publicError, '')

  price = 35000
  etag = 'W/"second"'
  await store.loadPublic()
  assert.equal(store.publicServices[0].price, 35000)
  await store.loadPublic()
  store.invalidatePublic()
  await store.loadPublic()
  assert.deepEqual(sent, [null, 'W/"first"', 'W/"first"', 'W/"second"', null])
})

test('board revalidation preserves a moving card and discards a response that predates its confirmation', async () => {
  setActivePinia(createPinia())
  const store = useServiceStore()
  const original = { id: 'service-1', category_id: 'category-a', updated_at: '2026-12-21T12:00:00Z', version: 1 }
  const updated = { ...original, category_id: 'category-b', version: 2 }
  let initial = true
  let movement
  const reads = []

  apiClient.defaults.adapter = (config) => {
    if (config.url === '/admin/services/board') {
      if (initial) {
        initial = false
        return Promise.resolve(response(config, [{ ...original }]))
      }
      const request = deferredResponse(config)
      reads.push(request)
      return request.promise
    }
    assert.equal(config.method, 'patch')
    assert.equal(JSON.parse(config.data).expected_version, 1)
    movement = deferredResponse(config)
    return movement.promise
  }

  await store.loadAdmin()
  const card = store.services[0]
  const move = store.move(card.id, updated.category_id)
  assert.equal(card.category_id, updated.category_id)

  const duringMove = store.loadAdmin()
  await setImmediate()
  reads[0].resolve([{ ...original }])
  await duringMove
  assert.equal(store.services[0], card)
  assert.equal(card.category_id, updated.category_id)

  const staleRead = store.loadAdmin()
  await setImmediate()
  movement.resolve(updated)
  await move
  await setImmediate()
  assert.equal(reads.length, 3)
  reads[2].resolve([{ ...updated }])
  reads[1].resolve([{ ...original }])
  await staleRead
  assert.equal(store.services[0], card)
  assert.equal(card.category_id, updated.category_id)
  assert.equal(card.updated_at, updated.updated_at)
  assert.equal(card.version, 2)
  assert.equal(store.moving.size, 0)
})

test('undo sends the original movement version and refreshes the card after a conflict', async () => {
  setActivePinia(createPinia())
  const store = useServiceStore()
  const original = { id: 'service-1', category_id: 'category-b', version: 2, updated_at: '2026-12-21T12:00:00Z' }
  const latest = { ...original, version: 4 }
  let moves = 0
  apiClient.defaults.adapter = async (config) => {
    if (config.url === '/admin/services/board') return response(config, [{ ...original }])
    if (config.method === 'patch') {
      moves += 1
      assert.equal(JSON.parse(config.data).expected_version, 2)
      throw { response: { status: 409, data: { message: 'El servicio cambió.' } }, config }
    }
    assert.equal(config.url, '/admin/services/service-1')
    return response(config, latest)
  }

  await store.loadAdmin()
  await assert.rejects(store.move(original.id, 'category-a', 2), /El servicio cambió/)
  assert.equal(store.services[0].category_id, 'category-b')
  assert.equal(store.services[0].version, 4)
  assert.equal(store.moving.size, 0)

  await assert.rejects(store.move(original.id, 'category-a', 2), /El servicio cambió/)
  assert.equal(moves, 1)
  assert.equal(store.services[0].version, 4)
})

test('the admin list retains the latest page and its pagination metadata', async () => {
  setActivePinia(createPinia())
  const store = useServiceStore()
  const requests = new Map()
  apiClient.defaults.adapter = (config) => {
    assert.equal(config.url, '/admin/services')
    const request = deferredResponse(config)
    requests.set(config.params.page, request)
    return request.promise
  }

  const first = store.loadAdminPage(1)
  const second = store.loadAdminPage(2)
  await setImmediate()
  requests.get(2).resolve([{ id: 'service-11' }], { page: 2, per_page: 10, total: 20 })
  await second
  requests.get(1).resolve([{ id: 'service-1' }], { page: 1, per_page: 10, total: 20 })
  await first

  assert.equal(store.adminPageServices[0].id, 'service-11')
  assert.equal(store.adminPagination.page, 2)
})

test('HTTP reads have a bounded timeout while writes keep their own timeout', async () => {
  const requests = []
  apiClient.defaults.adapter = async (config) => {
    requests.push({ method: config.method, timeout: config.timeout })
    return response(config, [])
  }

  await apiClient.get('/services')
  await apiClient.head('/services')
  await apiClient.get('/services', { timeout: 2000 })
  await apiClient.post('/admin/services', {})
  assert.deepEqual(requests, [
    { method: 'get', timeout: 10000 },
    { method: 'head', timeout: 10000 },
    { method: 'get', timeout: 2000 },
    { method: 'post', timeout: 0 },
  ])
})
