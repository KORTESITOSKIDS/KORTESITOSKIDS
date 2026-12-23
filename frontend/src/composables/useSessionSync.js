// Tabs of this browser share one session cookie: each change of person is announced to the others.
const CHANNEL_NAME = 'kortesitos-session'

export function useSessionSync(signedInId) {
  const channel = typeof BroadcastChannel === 'undefined' ? null : new BroadcastChannel(CHANNEL_NAME)

  // Another tab changed the signed-in person: a full reload empties this tab's stores.
  channel?.addEventListener('message', ({ data }) => {
    const current = signedInId()
    if (current && current !== data?.userId) window.location.reload()
  })

  function announce(userId) {
    channel?.postMessage({ userId: userId ?? null })
  }

  return { announce }
}
