import assert from 'node:assert/strict'
import { mkdtemp, rm } from 'node:fs/promises'
import { tmpdir } from 'node:os'
import { join } from 'node:path'
import { fileURLToPath } from 'node:url'
import { after, before, test } from 'node:test'
import { createPinia, setActivePinia } from 'pinia'
import { createServer } from 'vite'

let server
let cacheDir
let apiClient
let useReviewStore
let useBusinessStore
let reviews

before(async () => {
  cacheDir = await mkdtemp(join(tmpdir(), 'kortesitoskids-review-test-'))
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
  ;({ useReviewStore } = await server.ssrLoadModule('/src/stores/review.js'))
  ;({ useBusinessStore } = await server.ssrLoadModule('/src/stores/business.js'))
  reviews = await server.ssrLoadModule('/src/lib/reviews.js')
})

after(async () => {
  await server?.close()
  if (cacheDir) await rm(cacheDir, { recursive: true, force: true })
})

const place = { available: true, rating: 4.9, total: 120, reviews: [], google_url: 'https://maps.google.com/?cid=1', write_review_url: null }

test('the review store asks the server once per visit, even when the bar and the section ask together', async () => {
  setActivePinia(createPinia())
  const store = useReviewStore()
  let calls = 0
  apiClient.defaults.adapter = async (config) => {
    assert.equal(config.url, '/reviews')
    calls += 1
    return { data: { data: place, message: 'Operación exitosa.' }, status: 200, statusText: 'OK', headers: {}, config }
  }

  await Promise.all([store.load(), store.load()])
  await store.load()
  assert.equal(calls, 1)
  assert.equal(store.place.rating, 4.9)
})

test('the review store keeps the error and asks again on retry', async () => {
  setActivePinia(createPinia())
  const store = useReviewStore()
  let fail = true
  apiClient.defaults.adapter = async (config) => {
    if (fail) return Promise.reject(Object.assign(new Error('Network Error'), { config }))
    return { data: { data: place, message: 'Operación exitosa.' }, status: 200, statusText: 'OK', headers: {}, config }
  }

  await store.load()
  assert.ok(store.error)
  assert.equal(store.place, null)

  fail = false
  await store.load()
  assert.equal(store.error, '')
  assert.equal(store.place.total, 120)
})

test('review texts use the comma, the plural, half stars and a fallback initial', () => {
  assert.equal(reviews.formatRating(4.9), '4,9')
  assert.equal(reviews.formatRating(5), '5,0')
  assert.equal(reviews.reviewCount(1), '1 reseña')
  assert.equal(reviews.reviewCount(1250), '1.250 reseñas')
  assert.equal(reviews.initialOf(' ana'), 'A')
  assert.equal(reviews.initialOf(''), 'G')
  assert.equal(reviews.toneOf(5), 'bg-sage')
  assert.deepEqual(reviews.starShapes(4.5), ['full', 'full', 'full', 'full', 'half'])
  assert.deepEqual(reviews.starShapes(4.8), ['full', 'full', 'full', 'full', 'full'])
  assert.deepEqual(reviews.starShapes(4.2), ['full', 'full', 'full', 'full', 'empty'])
  assert.deepEqual(reviews.starShapes(2), ['full', 'full', 'empty', 'empty', 'empty'])
})

test('saving another Place ID or hiding the business forgets the reviews; other changes keep them', async () => {
  setActivePinia(createPinia())
  const reviews = useReviewStore()
  const business = useBusinessStore()
  const saved = { google_place_id: 'ChIJ-uno', is_visible: true }
  apiClient.defaults.adapter = async (config) => {
    const data = config.url === '/reviews' ? place : { ...saved, ...JSON.parse(config.data ?? '{}') }
    return { data: { data, message: 'Operación exitosa.' }, status: 200, statusText: 'OK', headers: {}, config }
  }

  business.editable = { ...saved }
  await reviews.load()
  await business.save({ ...saved, description: 'Otra descripción' })
  assert.equal(reviews.place.rating, 4.9)

  await business.save({ ...saved, google_place_id: 'ChIJ-dos' })
  assert.equal(reviews.place, null)

  await reviews.load()
  await business.save({ google_place_id: 'ChIJ-dos', is_visible: false })
  assert.equal(reviews.place, null)
})
