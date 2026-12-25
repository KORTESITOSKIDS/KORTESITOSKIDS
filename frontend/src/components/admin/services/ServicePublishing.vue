<script setup>
import { PhCaretRight, PhTag } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed, onMounted } from 'vue'
import { RouterLink } from 'vue-router'
import ToggleSwitch from '@/components/ui/forms/ToggleSwitch.vue'
import { useCategoryStore } from '@/stores/category'

const active = defineModel('active', { type: Boolean, required: true })
const featured = defineModel('featured', { type: Boolean, required: true })
const props = defineProps({
  categorySlug: { type: String, default: null },
  isNew: Boolean,
  errors: { type: Object, required: true },
})

const categoryStore = useCategoryStore()
const { adminCategories, adminLoaded, adminError } = storeToRefs(categoryStore)
const categoryName = computed(() => {
  if (!props.categorySlug) return 'Sin categoría'
  return adminCategories.value.find((category) => category.slug === props.categorySlug)?.name ?? (adminLoaded.value || adminError.value ? props.categorySlug : '')
})

onMounted(() => {
  if (props.categorySlug) categoryStore.loadAdmin()
})
</script>

<template>
  <section class="min-w-0 space-y-4 rounded-md border border-border bg-surface p-4 lg:p-6" aria-labelledby="service-publishing-title">
    <h2 id="service-publishing-title" class="text-xl font-medium">Publicación</h2>
    <ToggleSwitch
      v-model="active"
      label="Visible en el catálogo"
      :description="active ? 'Se muestra en la web y en el bot.' : 'Queda oculto en la web y en el bot.'"
      tone="primary"
      class="min-h-16 rounded-sm border border-border bg-bg px-3 py-2"
    />
    <ToggleSwitch
      v-model="featured"
      label="Destacar en el inicio"
      description="Aparece en el inicio mientras esté visible."
      :error="errors.featured"
      tone="primary"
      class="min-h-16 rounded-sm border bg-surface px-3 py-2"
      :class="errors.featured ? 'border-error' : 'border-border'"
    />

    <div class="space-y-2 border-t-2 border-dashed border-border pt-4">
      <p class="field-label">Categoría</p>
      <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
        <span v-if="categoryName" class="inline-flex min-w-0 items-center gap-1.5 rounded-pill bg-primary-soft px-3.5 py-1.5 font-semibold text-primary-hover">
          <PhTag :size="16" class="shrink-0" aria-hidden="true" />
          <span class="truncate">{{ categoryName }}</span>
        </span>
        <span v-else aria-hidden="true" class="h-9 w-28 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
        <RouterLink
          v-if="!isNew"
          :to="{ name: 'admin-categories' }"
          class="inline-flex min-h-12 items-center gap-1 rounded-sm font-semibold text-primary-hover hover:underline focus-visible:outline-3 focus-visible:outline-ink"
        >
          Cambiar en Categorías <PhCaretRight :size="16" aria-hidden="true" />
        </RouterLink>
      </div>
      <p class="text-sm text-ink-soft">
        {{ isNew ? 'El servicio nuevo queda sin categoría. Asígnala en Categorías después de crearlo.' : 'La categoría se organiza en el tablero de Categorías.' }}
      </p>
    </div>
  </section>
</template>
