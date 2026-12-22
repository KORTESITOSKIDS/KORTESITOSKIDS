<script setup>
import { PhCamera, PhPencilSimple } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { formatPhone } from '@/lib/format'
import { isInvited, roleLabel } from '@/lib/team'
import UserAvatar from '@/components/shared/UserAvatar.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import TeamStatusBadge from '@/components/admin/workers/TeamStatusBadge.vue'

const props = defineProps({
  person: { type: Object, required: true },
})

defineEmits(['edit', 'photo'])

const isWorker = computed(() => props.person.role === 'worker')
const phone = computed(() => {
  const { phone: number } = props.person
  if (number) return `${number.dial_code} ${formatPhone(number.number)}`
  return isInvited(props.person) ? 'Lo agrega al aceptar la invitación' : 'Sin WhatsApp'
})
</script>

<template>
  <section aria-labelledby="member-details-title" class="space-y-5 rounded-md border border-border bg-surface p-4 sm:p-6">
    <div class="flex items-center gap-4">
      <UserAvatar :user="person" size="lg" />
      <div class="min-w-0">
        <h2 id="member-details-title" class="truncate text-xl font-semibold">{{ person.name }}</h2>
        <p class="text-ink-soft">{{ roleLabel(person) }}</p>
        <TeamStatusBadge class="mt-1" :status="person.status" />
      </div>
    </div>

    <dl class="grid gap-4 sm:grid-cols-2">
      <div class="min-w-0">
        <dt class="text-sm text-ink-soft">Correo</dt>
        <dd class="break-words font-medium">{{ person.email }}</dd>
      </div>
      <div>
        <dt class="text-sm text-ink-soft">WhatsApp</dt>
        <dd class="font-medium">{{ phone }}</dd>
      </div>
      <div>
        <dt class="text-sm text-ink-soft">Rol</dt>
        <dd class="font-medium">{{ person.role === 'admin' ? 'Administrador' : 'Trabajador' }}</dd>
      </div>
      <div v-if="isWorker">
        <dt class="text-sm text-ink-soft">Tipo</dt>
        <dd class="font-medium">{{ person.worker_type?.name ?? 'Sin tipo' }}</dd>
      </div>
    </dl>

    <div v-if="isWorker">
      <h3 class="text-sm text-ink-soft">Descripción</h3>
      <p v-if="person.bio" class="mt-1 whitespace-pre-line wrap-break-word">{{ person.bio }}</p>
      <p v-else class="mt-1">Todavía no tiene descripción. La escribes en «Editar datos».</p>
    </div>

    <div v-if="isWorker">
      <h3 class="text-sm text-ink-soft">Servicios que hace</h3>
      <ul v-if="person.services.length" class="mt-2 flex flex-wrap gap-2">
        <li v-for="service in person.services" :key="service.slug" class="rounded-pill bg-primary-soft px-3 py-1 text-sm font-medium">
          {{ service.name }}
        </li>
      </ul>
      <p v-else class="mt-1">Todavía no tiene servicios. Se marcan en cada servicio, desde «Servicios».</p>
    </div>

    <div class="space-y-2">
      <div class="flex flex-wrap gap-2">
        <AppButton variant="secondary" @click="$emit('edit')">
          <PhPencilSimple :size="20" aria-hidden="true" />
          Editar datos
        </AppButton>
        <AppButton v-if="!isInvited(person)" variant="secondary" @click="$emit('photo')">
          <PhCamera :size="20" aria-hidden="true" />
          {{ person.avatar ? 'Cambiar foto' : 'Agregar foto' }}
        </AppButton>
      </div>
      <p v-if="isInvited(person)" class="text-sm text-ink-soft">La foto se agrega cuando acepte la invitación.</p>
    </div>
  </section>
</template>
