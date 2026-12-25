import assert from 'node:assert/strict'
import test from 'node:test'
import { useCachedQuery } from '../src/composables/useCachedQuery.js'

function deferred() {
  let resolve
  let reject
  const promise = new Promise((resolvePromise, rejectPromise) => {
    resolve = resolvePromise
    reject = rejectPromise
  })
  return { promise, resolve, reject }
}

test('revalidates while retaining data and shares simultaneous requests', async () => {
  const requests = []
  const query = useCachedQuery(() => {
    const request = deferred()
    requests.push(request)
    return request.promise
  })

  const initial = query.load()
  assert.equal(query.load(), initial)
  assert.equal(requests.length, 1)
  requests[0].resolve({ data: [{ price: 30000 }] })
  await initial

  const refresh = query.load()
  assert.equal(query.loaded.value, true)
  assert.equal(query.loading.value, true)
  assert.deepEqual(query.data.value, [{ price: 30000 }])
  assert.equal(query.load(), refresh)
  assert.equal(requests.length, 2)
  requests[1].resolve({ data: [{ price: 35000 }] })
  await refresh
  assert.deepEqual(query.data.value, [{ price: 35000 }])
  assert.equal(query.loading.value, false)
})

test('an older page cannot replace the latest requested page', async () => {
  const requests = new Map()
  const query = useCachedQuery((page) => {
    const request = deferred()
    requests.set(page, request)
    return request.promise
  })

  const first = query.load(1)
  const second = query.load(2)
  requests.get(2).resolve({ data: ['page 2'] })
  await second
  requests.get(1).resolve({ data: ['page 1'] })
  await first
  assert.deepEqual(query.data.value, ['page 2'])
})

test('invalidation replaces a pending request and discards its obsolete response', async () => {
  const requests = []
  const query = useCachedQuery(() => {
    const request = deferred()
    requests.push(request)
    return request.promise
  })

  const previous = query.load()
  const refreshed = query.invalidate({ clear: true, refreshPending: true })
  assert.equal(requests.length, 2)
  requests[1].resolve({ data: ['updated'] })
  await refreshed
  requests[0].resolve({ data: ['obsolete'] })
  await previous
  assert.deepEqual(query.data.value, ['updated'])
  assert.equal(query.loaded.value, true)
})

test('a failed revalidation preserves previously loaded data and can be retried', async () => {
  let fail = false
  const query = useCachedQuery(async () => {
    if (fail) throw new Error('Connection lost')
    return { data: ['saved'] }
  })

  await query.load()
  fail = true
  await query.load()
  assert.equal(query.error.value, 'Connection lost')
  assert.equal(query.loaded.value, true)
  assert.deepEqual(query.data.value, ['saved'])
  fail = false
  await query.load()
  assert.equal(query.error.value, '')
  assert.equal(query.loading.value, false)
})

test('an unchanged response preserves the stored data reference', async () => {
  const query = useCachedQuery(async () => ({ data: [{ price: 30000 }] }))
  await query.load()
  const original = query.data.value

  await query.load()
  assert.equal(query.data.value, original)
})

test('304 reuses the stored data and invalidation or a different key discards the validator', async () => {
  const received = []
  let selectCount = 0
  const query = useCachedQuery(async (key, etag) => {
    received.push({ key, etag })
    if (etag) return { notModified: true, etag }
    return { data: [key], etag: `W/"${key}"` }
  }, {
    select: ({ data }) => { selectCount += 1; return data },
  })

  await query.load('first')
  const original = query.data.value
  await query.load('first')
  assert.equal(query.data.value, original)
  assert.equal(selectCount, 1)
  assert.deepEqual(received[1], { key: 'first', etag: 'W/"first"' })

  await query.load('second')
  assert.deepEqual(received[2], { key: 'second', etag: null })
  query.invalidate()
  await query.load('second')
  assert.deepEqual(received[3], { key: 'second', etag: null })
  assert.equal(query.loaded.value, true)
})
