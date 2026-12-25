import { onBeforeUnmount, onMounted } from 'vue'

export function useFocusRevalidation(revalidate) {
  let suspended = false

  function suspend() {
    suspended = true
  }

  function resume() {
    if (!suspended || document.visibilityState !== 'visible') return

    suspended = false
    void revalidate()
  }

  function visibilityChanged() {
    if (document.visibilityState === 'visible') resume()
    else suspend()
  }

  onMounted(() => {
    suspended = document.visibilityState !== 'visible' || !document.hasFocus()
    window.addEventListener('blur', suspend)
    window.addEventListener('focus', resume)
    window.addEventListener('pagehide', suspend)
    window.addEventListener('pageshow', resume)
    document.addEventListener('visibilitychange', visibilityChanged)
  })

  onBeforeUnmount(() => {
    window.removeEventListener('blur', suspend)
    window.removeEventListener('focus', resume)
    window.removeEventListener('pagehide', suspend)
    window.removeEventListener('pageshow', resume)
    document.removeEventListener('visibilitychange', visibilityChanged)
  })
}
