<script setup>
// One shift of the day sheet: when the person comes in and leaves, inside the business hours of that day.
import { PhTrash } from '@phosphor-icons/vue'
import { computed } from 'vue'
import { endOptions, startOptions, withCurrent } from '@/lib/workerShifts'
import DropdownField from '@/components/ui/forms/DropdownField.vue'

const props = defineProps({
  index: { type: Number, required: true },
  businessDay: { type: Object, required: true },
  errors: { type: Object, default: () => ({}) },
  removable: Boolean,
  highlighted: Boolean, // the shift tapped on the calendar
})
const shift = defineModel({ type: Object, required: true })
const emit = defineEmits(['edit', 'remove'])

const starts = computed(() => withCurrent(startOptions(props.businessDay), shift.value.starts_at))
const ends = computed(() => withCurrent(endOptions(props.businessDay, shift.value.starts_at), shift.value.ends_at))

function change(field, value) {
  shift.value = { ...shift.value, [field]: value }
  emit('edit', field)
}
</script>

<template>
  <fieldset class="space-y-3 rounded-sm p-3" :class="highlighted ? 'border-2 border-primary' : 'border border-border'">
    <legend class="px-1 font-medium">Franja {{ index + 1 }}</legend>
    <div class="grid grid-cols-2 gap-3">
      <DropdownField
        :id="`shift-${index}-starts`"
        :model-value="shift.starts_at"
        label="Entra"
        :options="starts"
        :error="errors[`${index}.starts_at`]?.[0]"
        @update:model-value="change('starts_at', $event)"
      />
      <DropdownField
        :id="`shift-${index}-ends`"
        :model-value="shift.ends_at"
        label="Sale"
        :options="ends"
        :error="errors[`${index}.ends_at`]?.[0]"
        @update:model-value="change('ends_at', $event)"
      />
    </div>
    <button
      v-if="removable"
      type="button"
      class="flex min-h-12 items-center gap-2 rounded-pill px-3 font-medium text-ink-soft hover:bg-bg hover:text-ink"
      @click="emit('remove')"
    >
      <PhTrash :size="20" aria-hidden="true" />
      Quitar franja {{ index + 1 }}
    </button>
  </fieldset>
</template>
