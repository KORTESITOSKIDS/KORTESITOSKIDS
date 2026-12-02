<script setup>
// Simulated login for the demo: pick a role. The real app will use user and password.
import { PhCrown } from '@phosphor-icons/vue'
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { getLoginWorkers } from '@/services/authService'
import { initial } from '@/lib/text'
import { useSessionStore } from '@/stores/session'
import AppButton from '@/components/ui/AppButton.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'

const session = useSessionStore()
const router = useRouter()
const workers = ref([])
const error = ref('')

onMounted(async () => {
  workers.value = await getLoginWorkers()
})

async function enter(payload, path) {
  error.value = ''
  try {
    await session.login(payload)
    router.push(path)
  } catch (e) {
    error.value = e.message
  }
}
</script>

<template>
  <div class="space-y-8 rounded-lg border border-border bg-surface p-6 lg:p-8">
    <div>
      <h1 class="text-2xl text-primary">Acceso del equipo</h1>
      <p class="text-ink-soft">Versión de demostración: elige con quién entrar, sin contraseña.</p>
    </div>

    <AppButton block @click="enter({ role: 'admin' }, '/admin')">
      <PhCrown :size="22" weight="fill" aria-hidden="true" /> Entrar como administrador
    </AppButton>
    <ErrorMessage :message="error" />

    <div class="space-y-3">
      <h2 class="text-sm font-medium text-ink-soft">Entrar como trabajador</h2>
      <ul class="grid gap-2 sm:grid-cols-2">
        <li v-for="worker in workers" :key="worker.id">
          <button
            type="button"
            class="flex min-h-14 w-full items-center gap-3 rounded-pill bg-primary-soft px-3 text-left font-medium text-primary-hover hover:bg-border"
            @click="enter({ role: 'worker', workerId: worker.id }, '/worker')"
          >
            <span class="grid size-9 place-items-center rounded-full bg-surface font-bold" aria-hidden="true">{{ initial(worker.name) }}</span>
            {{ worker.name }} <span class="text-sm font-normal">· {{ worker.role }}</span>
          </button>
        </li>
      </ul>
    </div>
  </div>
</template>
