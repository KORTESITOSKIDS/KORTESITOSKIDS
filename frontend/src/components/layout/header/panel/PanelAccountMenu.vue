<script setup>
// Account menu opened from the panel topbar avatar bubble: AppDropdown on desktop, BottomSheet on mobile.
import { PhArrowUpRight, PhCaretRight, PhSignOut } from '@phosphor-icons/vue'
import { createReusableTemplate } from '@vueuse/core'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import UserAvatar from '@/components/shared/UserAvatar.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import AppDropdown from '@/components/ui/overlays/AppDropdown.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useIsDesktop } from '@/composables/useIsDesktop'

const props = defineProps({
  user: { type: Object, default: null },
  publicTo: { type: [String, Object], default: '/' },
  publicLabel: { type: String, default: 'Ir al sitio público' },
  logoutLabel: { type: String, default: 'Cerrar sesión' },
  roleLabels: { type: Object, default: () => ({ admin: 'Administrador', worker: 'Trabajador' }) },
})

const emit = defineEmits(['logout'])
const open = defineModel('open', { type: Boolean, default: false })
const isDesktop = useIsDesktop()
const [DefineBody, ReuseBody] = createReusableTemplate()

const roleLabel = computed(() => props.roleLabels?.[props.user?.role] ?? 'Equipo')
const accountTo = computed(() => ({ name: props.user?.role === 'admin' ? 'admin-account' : 'worker-account' }))

const dropdownOpen = computed({
  get: () => isDesktop.value && open.value,
  set: (value) => {
    if (isDesktop.value) open.value = value
  },
})

function closeMenu() {
  open.value = false
}

function requestLogout() {
  closeMenu()
  emit('logout')
}
</script>

<template>
  <DefineBody>
    <div class="space-y-3">
      <div class="flex items-center gap-3 rounded-md border border-border bg-bg p-3">
        <UserAvatar :user="user" :size="isDesktop ? 'md' : 'lg'" />
        <div class="min-w-0 flex-1">
          <p class="truncate font-bold text-ink" :class="isDesktop ? '' : 'text-lg'">{{ user?.name ?? 'Equipo' }}</p>
          <span class="mt-0.5 inline-block rounded-pill bg-primary-soft px-2.5 py-0.5 text-xs font-semibold text-primary-hover">
            {{ roleLabel }}
          </span>
          <p v-if="user?.email" class="mt-1 truncate text-xs text-ink-soft">{{ user.email }}</p>
        </div>
      </div>

      <div :class="isDesktop ? 'space-y-1 border-t border-border pt-2' : 'space-y-2'">
        <RouterLink
          :to="accountTo"
          class="flex min-h-12 items-center justify-between px-3 font-medium text-ink transition-colors hover:bg-bg"
          :class="isDesktop ? 'rounded-sm' : 'rounded-pill border border-border bg-surface px-4'"
          @click="closeMenu"
        >
          <span>Mi cuenta</span>
          <PhCaretRight :size="18" class="text-ink-soft" aria-hidden="true" />
        </RouterLink>

        <RouterLink
          :to="publicTo"
          class="flex min-h-12 items-center justify-between px-3 font-medium text-ink transition-colors hover:bg-bg"
          :class="isDesktop ? 'rounded-sm' : 'rounded-pill border border-border bg-surface px-4'"
          @click="closeMenu"
        >
          <span>{{ publicLabel }}</span>
          <PhArrowUpRight :size="18" class="text-ink-soft" aria-hidden="true" />
        </RouterLink>

        <button
          v-if="isDesktop"
          type="button"
          class="flex min-h-12 w-full items-center gap-2.5 rounded-sm px-3 font-semibold text-error transition-colors hover:bg-error-bg"
          @click="requestLogout"
        >
          <PhSignOut :size="18" aria-hidden="true" />
          <span>{{ logoutLabel }}</span>
        </button>

        <AppButton v-else variant="secondary" class="w-full justify-center" @click="requestLogout">
          <PhSignOut :size="20" aria-hidden="true" />
          {{ logoutLabel }}
        </AppButton>
      </div>
    </div>
  </DefineBody>

  <AppDropdown
    v-model:open="dropdownOpen"
    align="right"
    width-class="w-[calc(100vw-2rem)] sm:w-76"
    label="Menú de tu sesión"
  >
    <template #trigger>
      <button
        type="button"
        aria-label="Tu cuenta y sesión"
        :aria-haspopup="isDesktop ? 'dialog' : 'true'"
        :aria-expanded="open"
        class="glass-liquid relative grid size-12 place-items-center overflow-hidden rounded-full border border-surface/90 p-1 transition-transform active:scale-95"
        :class="open ? 'ring-2 ring-primary/35' : ''"
        @click="open = !open"
      >
        <span class="pointer-events-none absolute inset-0 rounded-full bg-linear-to-b from-surface/35 to-transparent to-45%" aria-hidden="true" />
        <UserAvatar :user="user" size="sm" class="relative" />
      </button>
    </template>

    <ReuseBody />
  </AppDropdown>

  <BottomSheet v-if="!isDesktop" v-model:open="open" title="Tu sesión">
    <ReuseBody />
  </BottomSheet>
</template>
