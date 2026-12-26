<script setup>
import { PhInfo } from '@phosphor-icons/vue'
import { computed, ref, useId, watch } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'

const props = defineProps({
  service: { type: Object, default: null },
  categories: { type: Array, required: true },
  counts: { type: Map, required: true },
  busy: Boolean,
})

const emit = defineEmits(['close', 'move'])
const formId = useId()
const destination = ref(null)
const source = computed(() => props.service?.category_slug ?? '')
const sourceName = computed(() => props.categories.find((category) => category.slug === source.value)?.name ?? 'Sin categoría')
const canSubmit = computed(() => destination.value !== null && destination.value !== source.value && !props.busy)
// The current place goes first and cannot be chosen again.
const options = computed(() => {
  const all = [
    { value: '', name: 'Sin categoría', note: 'Se ve solo en «Todos»' },
    ...props.categories.map((category) => ({
      value: category.slug,
      name: category.name,
      note: category.active ? '' : 'Oculta en la web',
      count: props.counts.get(category.slug) ?? 0,
    })),
  ]
  const current = all.find((option) => option.value === source.value)
  return current ? [current, ...all.filter((option) => option !== current)] : all
})

watch(() => props.service, () => {
  destination.value = null
})

function submit() {
  if (canSubmit.value) emit('move', destination.value || null)
}
</script>

<template>
  <BottomSheet :open="Boolean(service)" :title="service ? `Mover ${service.name}` : 'Mover servicio'" :dismissible="!busy" @update:open="emit('close')">
    <p class="-mt-1 mb-3 text-sm text-ink-soft">Ahora está en <strong class="font-semibold text-ink">{{ sourceName }}</strong>.</p>
    <form :id="formId" @submit.prevent="submit">
      <fieldset class="grid min-w-0 gap-2" :disabled="busy">
        <legend class="mb-2 font-semibold">Categoría de destino</legend>
        <label
          v-for="option in options"
          :key="option.value"
          class="flex min-h-14 items-center gap-3 rounded-sm border px-3.5 py-2 transition-colors"
          :class="option.value === source
            ? 'cursor-not-allowed border-border bg-bg'
            : 'cursor-pointer border-border bg-surface hover:bg-primary-soft has-checked:border-primary has-checked:bg-primary-soft has-focus-visible:outline-3 has-focus-visible:outline-ink'"
        >
          <input v-model="destination" type="radio" :name="`${formId}-destination`" :value="option.value" :disabled="option.value === source" class="peer sr-only" />
          <span
            aria-hidden="true"
            class="grid size-5 shrink-0 place-items-center rounded-pill border-2 peer-checked:border-primary peer-disabled:border-border peer-disabled:bg-border"
            :class="option.value === source ? '' : 'border-field-border'"
          >
            <span v-if="destination === option.value" class="size-2.5 rounded-pill bg-primary" />
          </span>
          <span class="min-w-0 flex-1">
            <span class="block wrap-break-word font-medium" :class="{ 'text-ink-soft': option.value === source }">{{ option.name }}</span>
            <span v-if="option.note" class="block text-sm text-ink-soft">{{ option.note }}</span>
          </span>
          <span v-if="option.value === source" class="shrink-0 rounded-pill bg-primary-soft px-2.5 py-0.5 text-xs font-semibold text-primary-hover">Actual</span>
          <span v-else-if="option.count !== undefined" class="shrink-0 text-sm text-ink-soft">
            {{ option.count }}<span class="sr-only"> {{ option.count === 1 ? 'servicio' : 'servicios' }}</span>
          </span>
        </label>
      </fieldset>
    </form>
    <template #footer>
      <p v-if="!canSubmit && !busy" :id="`${formId}-hint`" class="mb-3 flex items-center gap-2 text-sm text-ink-soft">
        <PhInfo :size="18" aria-hidden="true" /> Elige otra categoría para moverlo.
      </p>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="secondary" :disabled="busy" @click="emit('close')">Cancelar</AppButton>
        <AppButton
          type="submit"
          :form="formId"
          :disabled="!canSubmit"
          :aria-describedby="!canSubmit && !busy ? `${formId}-hint` : undefined"
          class="disabled:cursor-not-allowed disabled:bg-border disabled:text-ink-soft disabled:hover:bg-border"
        >
          {{ busy ? 'Moviendo…' : 'Mover' }}
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>
