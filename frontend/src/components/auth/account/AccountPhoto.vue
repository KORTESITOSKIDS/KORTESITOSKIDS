<script setup>
// Team photo in «Mi cuenta»: admins change their own; a worker's is changed by an admin.
import { PhCamera } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { ref } from 'vue'
import { useSessionStore } from '@/stores/session'
import PhotoSheet from '@/components/shared/PhotoSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'

const session = useSessionStore()
const { user, isAdmin } = storeToRefs(session)
const choosing = ref(false)
</script>

<template>
  <div v-if="isAdmin">
    <AppButton variant="secondary" block @click="choosing = true">
      <PhCamera :size="20" aria-hidden="true" />
      {{ user.avatar ? 'Cambiar foto' : 'Agregar foto' }}
    </AppButton>
    <PhotoSheet v-model:open="choosing" title="Tu foto" :photo="user.avatar" :save="session.savePhoto" />
  </div>
  <p v-else class="text-sm text-ink-soft">Tu foto la cambia el administrador.</p>
</template>
