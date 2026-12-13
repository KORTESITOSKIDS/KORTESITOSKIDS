<script setup>
import { PhCaretRight, PhLockSimple, PhUser } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import { formatPhone } from '@/lib/format'

const props = defineProps({
  user: { type: Object, required: true },
})

const rows = computed(() => {
  const { name, phone, has_password: hasPassword } = props.user

  return [
    {
      section: 'details',
      label: 'Mis datos',
      hint: phone ? `${name} · ${phone.dial_code} ${formatPhone(phone.number)}` : name,
      icon: PhUser,
    },
    {
      section: 'password',
      label: hasPassword ? 'Contraseña' : 'Crear contraseña',
      hint: hasPassword ? 'Cámbiala cuando quieras' : 'Para entrar también con tu correo',
      icon: PhLockSimple,
    },
  ]
})
</script>

<template>
  <nav aria-label="Mi cuenta" class="overflow-hidden rounded-md bg-surface">
    <ul>
      <li v-for="row in rows" :key="row.section" class="border-b border-border last:border-b-0">
        <RouterLink
          :to="{ query: { section: row.section } }"
          class="flex min-h-18 items-center gap-3 px-4 py-3 transition-colors hover:bg-bg"
        >
          <span class="grid size-10 shrink-0 place-items-center rounded-pill bg-primary-soft text-primary-hover" aria-hidden="true">
            <component :is="row.icon" :size="20" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block font-semibold text-ink">{{ row.label }}</span>
            <span class="block truncate text-sm text-ink-soft">{{ row.hint }}</span>
          </span>
          <PhCaretRight :size="20" class="shrink-0 text-ink-soft" aria-hidden="true" />
        </RouterLink>
      </li>
    </ul>
  </nav>
</template>
