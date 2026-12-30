<script setup>
// Special dates of the panel: upcoming ones as calendar pages, the ones that passed only to look at.
import { PhCaretRight, PhPlus, PhTrash } from '@phosphor-icons/vue'
import { computed, nextTick, ref, useTemplateRef } from 'vue'
import { useBusinessStore } from '@/stores/business'
import { useToast } from '@/composables/useToast'
import { formatDateLong } from '@/lib/dateTime'
import { dayHours, splitSpecialDates } from '@/lib/businessHours'
import SpecialDateItem from '@/components/admin/business/SpecialDateItem.vue'
import SpecialDateSheet from '@/components/admin/business/SpecialDateSheet.vue'
import ConfirmSheet from '@/components/ui/overlays/ConfirmSheet.vue'

const props = defineProps({
  dates: { type: Array, required: true },
})

const store = useBusinessStore()
const toast = useToast()
const addButton = useTemplateRef('addButton')
const lists = computed(() => splitSpecialDates(props.dates))
const sheetOpen = ref(false)
const editing = ref(null)
const showPast = ref(false)
const confirmOpen = ref(false)
const removing = ref(false)
const target = ref(null)

const removeMessage = computed(() =>
  target.value ? `Los clientes dejarán de ver «${target.value.reason}» del ${formatDateLong(target.value.date)}.` : '',
)

function openSheet(day = null) {
  editing.value = day
  sheetOpen.value = true
}

function askRemove(day) {
  sheetOpen.value = false
  target.value = day
  confirmOpen.value = true
}

async function remove() {
  if (removing.value) return

  removing.value = true
  let removed = false
  try {
    toast.success(await store.removeSpecialDate(target.value.id))
    removed = true
  } catch (cause) {
    toast.error(cause.message)
  } finally {
    removing.value = false
    confirmOpen.value = false
  }
  // The page that had the focus is gone: it moves to «Agregar día especial».
  await nextTick()
  if (removed) addButton.value?.focus()
}
</script>

<template>
  <section aria-labelledby="special-dates-title" class="space-y-4">
    <div>
      <h2 id="special-dates-title" class="text-xl font-semibold">Días especiales</h2>
      <p class="text-sm text-ink-soft">Ese día reemplaza a la semana. Los clientes lo ven desde 30 días antes.</p>
    </div>

    <p v-if="!lists.upcoming.length" class="text-ink-soft">No hay días especiales próximos.</p>

    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-2">
      <li>
        <button
          ref="addButton"
          type="button"
          class="flex h-full min-h-44 w-full flex-col items-center justify-center gap-2 rounded-md border-2 border-dashed border-primary p-3 text-center font-semibold text-primary-hover hover:bg-primary-soft"
          aria-haspopup="dialog"
          @click="openSheet()"
        >
          <PhPlus :size="28" aria-hidden="true" />
          Agregar día especial
        </button>
      </li>
      <li v-for="day in lists.upcoming" :key="day.id">
        <SpecialDateItem :day="day" @open="openSheet(day)" />
      </li>
    </ul>

    <div v-if="lists.past.length">
      <button
        type="button"
        class="flex min-h-12 items-center gap-2 font-medium text-ink-soft hover:text-ink"
        :aria-expanded="showPast"
        aria-controls="special-dates-past"
        @click="showPast = !showPast"
      >
        <PhCaretRight :size="20" aria-hidden="true" class="motion-safe:transition-transform" :class="{ 'rotate-90': showPast }" />
        Ya pasaron ({{ lists.past.length }})
      </button>
      <ul v-show="showPast" id="special-dates-past" class="divide-y divide-border border-t border-border text-ink-soft">
        <li v-for="day in lists.past" :key="day.id" class="py-3">
          <p class="font-semibold first-letter:uppercase">{{ formatDateLong(day.date) }}</p>
          <p class="wrap-break-word">{{ day.reason }}</p>
          <p class="text-sm">{{ dayHours(day) }}</p>
        </li>
      </ul>
    </div>

    <SpecialDateSheet v-model:open="sheetOpen" :day="editing" @remove="askRemove" />
    <ConfirmSheet
      v-model:open="confirmOpen"
      title="¿Quitar este día especial?"
      :message="removeMessage"
      :icon="PhTrash"
      confirm-label="Quitar"
      busy-label="Quitando…"
      :busy="removing"
      @confirm="remove"
    />
  </section>
</template>
