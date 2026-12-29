<script setup>
// One person of the team list: a compact row on phones and a card from tablets up.
import { PhCaretRight } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import { useWorkerStore } from '@/stores/worker'
import { useToast } from '@/composables/useToast'
import { roleLabel } from '@/lib/team'
import UserAvatar from '@/components/shared/UserAvatar.vue'
import TeamStatusBadge from '@/components/admin/workers/TeamStatusBadge.vue'
import TeamScheduleBadge from '@/components/admin/workers/TeamScheduleBadge.vue'

const props = defineProps({
  person: { type: Object, required: true },
})

const workerStore = useWorkerStore()
const toast = useToast()
const sending = ref(false)
const inactive = computed(() => props.person.status === 'inactive')
// A schedule to fix opens the person's «Horario» tab; an expired invitation needs «Reenviar» first.
const scheduleToFix = computed(() => props.person.status !== 'expired' && ['missing', 'outside'].includes(props.person.schedule))
const link = computed(() => ({ name: 'admin-worker', params: { id: props.person.id }, query: scheduleToFix.value ? { tab: 'schedule' } : {} }))

async function resend() {
  if (sending.value) return
  sending.value = true
  try {
    toast.success(await workerStore.resendInvitation(props.person))
  } catch (cause) {
    toast.error(cause.message)
  } finally {
    sending.value = false
  }
}
</script>

<template>
  <div
    class="flex items-center gap-2 p-3 md:flex-col md:items-stretch md:gap-3 md:rounded-md md:border md:border-border md:p-4"
    :class="inactive ? 'md:bg-bg' : 'md:bg-surface'"
  >
    <RouterLink
      :to="link"
      class="flex min-h-12 min-w-0 flex-1 items-center gap-3 rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary md:gap-4"
    >
      <UserAvatar :user="person" size="md" :muted="inactive" />
      <span class="min-w-0 flex-1">
        <span class="block truncate font-semibold md:text-lg" :class="{ 'text-ink-soft': inactive }">{{ person.name }}</span>
        <span class="hidden truncate text-sm text-ink-soft md:block">{{ person.email }}</span>
        <span class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-ink-soft md:font-medium md:text-ink">
          {{ roleLabel(person) }}
          <TeamStatusBadge v-if="person.status !== 'active'" :status="person.status" short />
          <TeamScheduleBadge v-if="scheduleToFix" :schedule="person.schedule" />
        </span>
      </span>
      <PhCaretRight :size="20" class="shrink-0 text-ink-soft" aria-hidden="true" />
    </RouterLink>

    <div
      v-if="person.status === 'expired'"
      class="flex shrink-0 items-center justify-between gap-3 md:border-t md:border-border md:pt-3"
    >
      <p class="hidden text-sm text-ink-soft md:block">El enlace venció.</p>
      <button
        type="button"
        class="min-h-12 rounded-pill bg-primary-soft px-4 font-semibold text-primary-hover transition-colors hover:bg-border disabled:opacity-60"
        :disabled="sending"
        :aria-label="`Reenviar la invitación a ${person.name}`"
        @click="resend"
      >
        {{ sending ? 'Reenviando…' : 'Reenviar' }}
      </button>
    </div>
  </div>
</template>
