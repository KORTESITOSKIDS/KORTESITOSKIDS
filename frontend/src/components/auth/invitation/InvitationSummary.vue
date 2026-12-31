<script setup>
import { computed } from 'vue'

const props = defineProps({
  invitation: { type: Object, required: true },
})

const items = computed(() => {
  const { name, email, role, worker_type: type } = props.invitation

  return [
    { label: 'Nombre', value: name },
    { label: 'Correo', value: email },
    { label: 'Rol', value: role === 'admin' ? 'Administrador' : 'Trabajador' },
    ...(type ? [{ label: 'Tipo', value: type.name }] : []),
  ]
})
</script>

<template>
  <dl class="divide-y divide-border rounded-md bg-surface px-4">
    <div v-for="item in items" :key="item.label" class="flex items-baseline justify-between gap-4 py-3">
      <dt class="shrink-0 text-sm text-ink-soft">{{ item.label }}</dt>
      <dd class="min-w-0 text-end font-medium break-all text-ink">{{ item.value }}</dd>
    </div>
  </dl>
</template>
