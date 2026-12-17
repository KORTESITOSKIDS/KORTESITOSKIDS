import '@fontsource/fredoka/400.css'
import '@fontsource/fredoka/500.css'
import '@fontsource/fredoka/600.css'

import { createPinia } from 'pinia'
import { createApp, nextTick } from 'vue'
import App from '@/App.vue'
import router from '@/router/router.js'

createApp(App).use(createPinia()).use(router).mount('#app')

const startupScreen = document.getElementById('startup-screen')
if (startupScreen && !startupScreen.hidden) void finishStartup(startupScreen)

async function finishStartup(screen) {
  try {
    await router.isReady()
    await nextTick()
  } catch {
    screen.remove()
    return
  }

  screen.setAttribute('aria-hidden', 'true')
}
