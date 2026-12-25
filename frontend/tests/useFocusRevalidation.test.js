import assert from 'node:assert/strict'
import test from 'node:test'
import { createRenderer, h } from 'vue'
import { useFocusRevalidation } from '../src/composables/useFocusRevalidation.js'

function mountFocusHook(revalidate, focused = true) {
  const originalWindow = globalThis.window
  const originalDocument = globalThis.document
  const window = new EventTarget()
  const document = new EventTarget()
  document.visibilityState = 'visible'
  document.hasFocus = () => focused
  globalThis.window = window
  globalThis.document = document

  const renderer = createRenderer({
    createElement: () => ({}),
    insert: () => {},
    remove: () => {},
    patchProp: () => {},
    setElementText: () => {},
  })
  const app = renderer.createApp({
    setup() {
      useFocusRevalidation(revalidate)
      return () => h('div')
    },
  })
  app.mount({})

  function cleanup() {
    app.unmount()
    if (originalWindow === undefined) delete globalThis.window
    else globalThis.window = originalWindow
    if (originalDocument === undefined) delete globalThis.document
    else globalThis.document = originalDocument
  }

  return { window, document, cleanup }
}

test('visibility and focus events from the same return trigger a single revalidation', () => {
  let calls = 0
  const { window, document, cleanup } = mountFocusHook(() => { calls += 1 })

  try {
    window.dispatchEvent(new Event('focus'))
    assert.equal(calls, 0)

    window.dispatchEvent(new Event('blur'))
    document.visibilityState = 'hidden'
    document.dispatchEvent(new Event('visibilitychange'))
    window.dispatchEvent(new Event('focus'))
    assert.equal(calls, 0)

    document.visibilityState = 'visible'
    document.dispatchEvent(new Event('visibilitychange'))
    window.dispatchEvent(new Event('focus'))
    window.dispatchEvent(new Event('pageshow'))
    assert.equal(calls, 1)

    window.dispatchEvent(new Event('blur'))
    window.dispatchEvent(new Event('focus'))
    assert.equal(calls, 2)

    window.dispatchEvent(new Event('pagehide'))
    window.dispatchEvent(new Event('pageshow'))
    assert.equal(calls, 3)
  } finally {
    cleanup()
  }

  window.dispatchEvent(new Event('blur'))
  window.dispatchEvent(new Event('focus'))
  document.dispatchEvent(new Event('visibilitychange'))
  assert.equal(calls, 3)
})

test('a screen opened in the background revalidates when it first receives focus', () => {
  let calls = 0
  const { window, cleanup } = mountFocusHook(() => { calls += 1 }, false)

  try {
    window.dispatchEvent(new Event('focus'))
    window.dispatchEvent(new Event('focus'))
    assert.equal(calls, 1)
  } finally {
    cleanup()
  }
})
