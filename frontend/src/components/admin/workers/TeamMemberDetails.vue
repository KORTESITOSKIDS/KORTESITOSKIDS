<script setup>
import { PhPencilSimple, PhWhatsappLogo } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { COPIED } from '@/composables/useToast'
import { formatDate } from '@/lib/dateTime'
import { formatPhone } from '@/lib/format'
import { isInvited, roleLabel } from '@/lib/team'
import ProfilePhoto from '@/components/shared/ProfilePhoto.vue'
import UserAvatar from '@/components/shared/UserAvatar.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import CopyButton from '@/components/ui/controls/CopyButton.vue'
import TeamStatusBadge from '@/components/admin/workers/TeamStatusBadge.vue'

const props = defineProps({
  person: { type: Object, required: true },
})

defineEmits(['edit', 'photo'])

const isWorker = computed(() => props.person.role === 'worker')
const invited = computed(() => isInvited(props.person))
const phone = computed(() => props.person.phone)
const phoneText = computed(() => {
  if (phone.value) return `${phone.value.dial_code} ${formatPhone(phone.value.number)}`
  return invited.value ? 'Lo agrega al aceptar la invitación' : 'Sin WhatsApp'
})
</script>

<template>
  <section aria-labelledby="member-details-title" class="space-y-5 rounded-md border border-border bg-surface p-4 sm:p-6">
    <div class="flex items-center gap-4 sm:gap-6">
      <UserAvatar v-if="invited" :user="person" size="2xl" />
      <ProfilePhoto v-else :person="person" editable @change="$emit('photo')" />
      <div class="min-w-0">
        <h2 id="member-details-title" class="text-xl font-semibold wrap-break-word sm:text-2xl">{{ person.name }}</h2>
        <p class="text-ink-soft sm:text-lg">{{ roleLabel(person) }}</p>
        <TeamStatusBadge class="mt-1" :status="person.status" />
      </div>
    </div>

    <!-- On wider screens the ID takes the whole row under email and WhatsApp. -->
    <dl class="grid gap-4 sm:grid-cols-2 sm:gap-x-6">
      <div class="min-w-0 sm:col-start-1 sm:row-start-1">
        <dt class="text-sm text-ink-soft">Correo</dt>
        <dd class="flex items-center justify-between gap-2 sm:justify-start sm:gap-1">
          <span class="min-w-0 font-medium wrap-anywhere">{{ person.email }}</span>
          <CopyButton :value="person.email" label="Copiar correo" :message="COPIED.email" />
        </dd>
      </div>
      <div class="min-w-0 sm:col-span-2 sm:row-start-2">
        <dt class="text-sm text-ink-soft">ID de la cuenta</dt>
        <dd class="flex items-center justify-between gap-2 sm:justify-start sm:gap-1">
          <span class="min-w-0 text-sm font-medium wrap-anywhere">{{ person.id }}</span>
          <CopyButton :value="person.id" label="Copiar ID de la cuenta" :message="COPIED.id" />
        </dd>
      </div>
      <div class="min-w-0 sm:col-start-2 sm:row-start-1">
        <dt class="text-sm text-ink-soft">WhatsApp</dt>
        <dd v-if="phone" class="flex items-center justify-between gap-2 sm:justify-start sm:gap-1">
          <span class="flex items-center gap-2 font-medium">
            <PhWhatsappLogo :size="22" weight="fill" class="shrink-0 text-whatsapp" aria-hidden="true" />
            {{ phoneText }}
          </span>
          <CopyButton :value="`${phone.dial_code}${phone.number}`" label="Copiar WhatsApp" :message="COPIED.whatsapp" />
        </dd>
        <dd v-else class="font-medium">{{ phoneText }}</dd>
      </div>
      <div>
        <dt class="text-sm text-ink-soft">Rol</dt>
        <dd class="font-medium">{{ person.role === 'admin' ? 'Administrador' : 'Trabajador' }}</dd>
      </div>
      <div v-if="isWorker">
        <dt class="text-sm text-ink-soft">Tipo</dt>
        <dd class="font-medium">{{ person.worker_type?.name ?? 'Sin tipo' }}</dd>
      </div>
      <div v-if="person.member_since">
        <dt class="text-sm text-ink-soft">Miembro desde</dt>
        <dd class="font-medium">{{ formatDate(person.member_since) }}</dd>
      </div>
      <div v-if="person.invited_by">
        <dt class="text-sm text-ink-soft">Invitado por</dt>
        <dd class="font-medium">{{ person.invited_by }}</dd>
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
      <AppButton variant="secondary" class="max-sm:w-full" @click="$emit('edit')">
        <PhPencilSimple :size="20" aria-hidden="true" />
        Editar datos
      </AppButton>
      <p v-if="invited" class="text-sm text-ink-soft">La foto se agrega cuando acepte la invitación.</p>
    </div>
  </section>
</template>
