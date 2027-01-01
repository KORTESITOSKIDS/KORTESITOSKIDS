import assert from 'node:assert/strict'
import { test } from 'node:test'
import { bringLastFront, placement, releaseVelocity, sendTopBack, springFor } from '../src/lib/cardStackMotion.js'

test('the card stack moves the top card to the back and the last one back to the top', () => {
  assert.deepEqual(sendTopBack([0, 1, 2, 3, 4]), [1, 2, 3, 4, 0])
  assert.deepEqual(bringLastFront([1, 2, 3, 4, 0]), [0, 1, 2, 3, 4])
  assert.deepEqual(sendTopBack([0]), [0])
  assert.deepEqual(bringLastFront([]), [])
})

test('the fan places deeper cards turned and smaller', () => {
  assert.deepEqual(placement(0, 0.5, 0.5), { x: 0, y: 0, rotate: 0, scale: 1 })
  const third = placement(2, 0.5, 0.5)
  assert.equal(third.rotate, 8)
  assert.ok(Math.abs(third.scale - 0.88) < 1e-9)
})

test('the release speed comes from the last 100 ms and reduced motion avoids springs', () => {
  assert.deepEqual(releaseVelocity([[0, 0, 0]], 10), [0, 0])
  assert.deepEqual(releaseVelocity([[0, 0, 0], [50, 0, 50], [100, 0, 100]], 100), [1000, 0])
  assert.deepEqual(springFor('fling', { reduceMotion: true, speed: 1 }), { duration: 0.2, ease: 'easeOut', delay: 0 })
  assert.equal(springFor('fling', { reduceMotion: false, speed: 1 }).type, 'spring')
})
