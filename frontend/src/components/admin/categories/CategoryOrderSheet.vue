<script setup>
import { PhArrowDown, PhArrowUp, PhInfo } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, nextTick, ref, useId, watch } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import BottomSheet from '@/components/ui/overlays/BottomSheet.vue'
import { useToast } from '@/composables/useToast'
import { useCategoryStore } from '@/stores/category'

const open = defineModel('open', { type: Boolean, default: false })
const categoryStore = useCategoryStore()
const { adminCategories } = storeToRefs(categoryStore)
const toast = useToast()
const hintId = useId()
const list = ref(null)
const draft = ref([])
const base = ref('')
const saving = ref(false)
const announcement = ref('')
const arrows = [
  { direction: 'up', step: -1, label: 'Subir', icon: PhArrowUp },
  { direction: 'down', step: 1, label: 'Bajar', icon: PhArrowDown },
]
const slugs = (categories) => categories.map((category) => category.slug).join('\n')
const changed = computed(() => slugs(draft.value) !== base.value)

function reset() {
  draft.value = adminCategories.value.map(({ slug, name, active }) => ({ slug, name, active }))
  base.value = slugs(draft.value)
  announcement.value = ''
}

watch(open, (value) => {
  if (value) reset()
})

// A refreshed list replaces the draft only while nothing was moved.
watch(adminCategories, () => {
  if (open.value && !changed.value) reset()
})

async function move(index, step) {
  const target = index + step
  const next = [...draft.value]
  ;[next[index], next[target]] = [next[target], next[index]]
  draft.value = next
  const category = next[target]
  announcement.value = `${category.name}, puesto ${target + 1} de ${next.length}`

  // At the first or last place, focus moves to the arrow that still works.
  const blocked = target === 0 || target === next.length - 1
  const direction = (step < 0) !== blocked ? 'up' : 'down'
  await nextTick()
  list.value?.querySelector(`[data-order="${CSS.escape(category.slug)}"] [data-direction="${direction}"]`)?.focus()
}

async function save() {
  if (!changed.value || saving.value) return
  saving.value = true
  try {
    const { message } = await categoryStore.saveOrder(draft.value.map((category) => category.slug))
    toast.success(message)
    open.value = false
  } catch (cause) {
    toast.error(cause.message)
    if (cause.status === 409) reset()
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <BottomSheet v-model:open="open" title="Ordenar categorías" :dismissible="!saving">
    <p class="-mt-1 mb-3 text-sm text-ink-soft">Este orden se usa en la web y en el panel.</p>
    <div ref="list">
      <TransitionGroup tag="ol" class="grid gap-2" move-class="motion-safe:transition-transform motion-safe:duration-200 motion-safe:ease-sheet" aria-label="Categorías en orden">
        <li
          v-for="(category, index) in draft"
          :key="category.slug"
          :data-order="category.slug"
          class="flex min-h-16 min-w-0 items-center gap-3 rounded-sm border border-border bg-surface py-2 pr-2 pl-3"
        >
          <span class="grid size-8 shrink-0 place-items-center rounded-pill bg-primary-soft text-sm font-semibold text-primary-hover" aria-hidden="true">{{ index + 1 }}</span>
          <span class="min-w-0 flex-1">
            <span class="block font-medium wrap-break-word">{{ category.name }}</span>
            <span v-if="!category.active" class="block text-sm text-ink-soft">Oculta en la web</span>
          </span>
          <span class="flex shrink-0 sm:gap-1">
            <button
              v-for="arrow in arrows"
              :key="arrow.direction"
              type="button"
              :data-direction="arrow.direction"
              :aria-label="`${arrow.label} ${category.name}`"
              :title="`${arrow.label} ${category.name}`"
              :disabled="saving || (arrow.step < 0 ? index === 0 : index === draft.length - 1)"
              class="inline-flex min-h-12 min-w-12 flex-col items-center justify-center rounded-pill px-1.5 text-xs font-semibold text-primary-hover hover:bg-primary-soft focus-visible:outline-3 focus-visible:outline-ink disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-transparent sm:flex-row sm:gap-1.5 sm:px-3 sm:text-base"
              @click="move(index, arrow.step)"
            >
              <component :is="arrow.icon" :size="20" aria-hidden="true" />
              <span>{{ arrow.label }}</span>
            </button>
          </span>
        </li>
      </TransitionGroup>
    </div>
    <p class="sr-only" aria-live="polite">{{ announcement }}</p>
    <template #footer>
      <p v-if="!changed && !saving" :id="hintId" class="mb-3 flex items-center gap-2 text-sm text-ink-soft">
        <PhInfo :size="18" aria-hidden="true" /> Usa las flechas para cambiar el orden.
      </p>
      <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
        <AppButton variant="secondary" :disabled="saving" @click="open = false">Cancelar</AppButton>
        <AppButton
          :disabled="!changed || saving"
          :aria-describedby="!changed && !saving ? hintId : undefined"
          class="disabled:cursor-not-allowed disabled:bg-border disabled:text-ink-soft disabled:hover:bg-border"
          @click="save"
        >
          {{ saving ? 'Guardando…' : 'Guardar orden' }}
        </AppButton>
      </div>
    </template>
  </BottomSheet>
</template>
