<script setup>
// Account quick-actions sheet opened from the panel topbar avatar bubble.
import { PhArrowUpRight, PhSignOut } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import UserAvatar from '@/components/shared/UserAvatar.vue'
import AppButton from '@/components/ui/AppButton.vue'
import BottomSheet from '@/components/ui/BottomSheet.vue'

const props = defineProps({ user: { type: Object, default: null } })
const emit = defineEmits(['logout'])
const open = defineModel('open', { type: Boolean, default: false })

const roleLabels = { admin: 'Administrador', worker: 'Trabajador' }
const roleLabel = computed(() => roleLabels[props.user?.role] ?? 'Equipo')

function requestLogout() {
  open.value = false
  emit('logout')
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Tu sesión">
    <div class="space-y-5">
      <div class="flex items-center gap-3 rounded-md border border-border bg-bg p-3">
        <UserAvatar :user="user" size="lg" />
        <div class="min-w-0 flex-1">
          <p class="truncate text-lg font-bold text-ink">{{ user?.name ?? 'Equipo' }}</p>
          <p class="text-sm font-medium text-primary-hover">{{ roleLabel }}</p>
          <p v-if="user?.email" class="truncate text-sm text-ink-soft">{{ user.email }}</p>
        </div>
      </div>

      <div class="space-y-2">
        <RouterLink
          to="/"
          class="flex min-h-12 items-center justify-between rounded-pill border border-border bg-surface px-4 font-medium text-ink transition-colors hover:bg-bg"
          @click="open = false"
        >
          <span>Ir al sitio público</span>
          <PhArrowUpRight :size="20" class="text-ink-soft" aria-hidden="true" />
        </RouterLink>

        <AppButton variant="secondary" class="w-full justify-center" @click="requestLogout">
          <PhSignOut :size="20" aria-hidden="true" />
          Cerrar sesión
        </AppButton>
      </div>
    </div>
  </BottomSheet>
</template>
