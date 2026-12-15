<script setup>
// "Explora por categoría": swipe on phones; arrows appear only when the cards don't fit.
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { RouterLink } from 'vue-router'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useToast } from '@/composables/useToast'
import { DEFAULT_CATEGORY_IMAGE } from '@/lib/images'
import { useCategoryStore } from '@/stores/category'

const store = useCategoryStore()
const { categories, loading, error } = storeToRefs(store)
const toast = useToast()
const track = ref(null)
const canPrev = ref(false)
const canNext = ref(false)

function update() {
  const el = track.value
  if (!el) return
  canPrev.value = el.scrollLeft > 4
  canNext.value = el.scrollLeft + el.clientWidth < el.scrollWidth - 4
}

function page(direction) {
  track.value.scrollBy({ left: direction * track.value.clientWidth * 0.85, behavior: 'smooth' })
}

watch(categories, async () => {
  await nextTick()
  update()
})

watch(error, (message) => {
  if (message) toast.error(message, { action: { label: 'Reintentar', onClick: () => store.load() } })
})

onMounted(() => {
  void store.load()
  update()
  window.addEventListener('resize', update)
})
onBeforeUnmount(() => window.removeEventListener('resize', update))
</script>

<template>
  <section v-if="categories.length || loading || error" class="mx-auto max-w-6xl space-y-5 px-4 py-8 lg:px-8">
    <div class="flex items-center justify-between gap-4">
      <h2 class="text-xl lg:text-2xl">Explora por categoría</h2>
      <div v-if="canPrev || canNext" class="hidden gap-2 sm:flex">
        <button
          type="button"
          class="grid size-12 place-items-center rounded-full border border-border bg-surface transition-opacity disabled:opacity-40"
          :disabled="!canPrev"
          aria-label="Ver categorías anteriores"
          @click="page(-1)"
        >
          <PhCaretLeft :size="22" aria-hidden="true" />
        </button>
        <button
          type="button"
          class="grid size-12 place-items-center rounded-full border border-border bg-surface transition-opacity disabled:opacity-40"
          :disabled="!canNext"
          aria-label="Ver más categorías"
          @click="page(1)"
        >
          <PhCaretRight :size="22" aria-hidden="true" />
        </button>
      </div>
    </div>

    <!-- data-lenis-prevent-horizontal: Lenis leaves horizontal swipes/scrolls to the browser -->
    <div v-if="loading" role="status" class="-mx-4 flex gap-4 overflow-hidden px-4 lg:mx-0 lg:px-0">
      <span class="sr-only">Cargando categorías…</span>
      <div
        v-for="n in 4"
        :key="n"
        class="aspect-[4/3] w-[78%] shrink-0 rounded-lg bg-primary-soft motion-safe:animate-pulse sm:w-[calc((100%_-_1rem)/2)] lg:w-[calc((100%_-_3rem)/4)]"
        aria-hidden="true"
      />
    </div>
    <AppButton v-else-if="error" variant="secondary" @click="store.load()">Reintentar</AppButton>
    <ul
      v-else
      ref="track"
      data-lenis-prevent-horizontal
      class="no-scrollbar -mx-4 flex snap-x snap-mandatory scroll-px-4 gap-4 overflow-x-auto px-4 lg:mx-0 lg:scroll-px-0 lg:px-0"
      @scroll.passive="update"
    >
      <li
        v-for="category in categories"
        :key="category.id"
        class="w-[78%] shrink-0 snap-start sm:w-[calc((100%_-_1rem)/2)] lg:w-[calc((100%_-_3rem)/4)]"
      >
        <RouterLink
          :to="{ path: '/services', query: { category: category.slug } }"
          class="group relative block aspect-[4/3] overflow-hidden rounded-lg"
        >
          <img
            :src="category.image || DEFAULT_CATEGORY_IMAGE"
            alt=""
            loading="lazy"
            class="size-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-105"
          />
          <span class="absolute inset-0 bg-linear-to-t from-ink/80 via-ink/25 via-35% to-transparent to-70%" aria-hidden="true" />
          <span class="absolute inset-x-4 bottom-4 text-xl font-bold text-white lg:text-2xl">{{ category.name }}</span>
        </RouterLink>
      </li>
    </ul>
  </section>
</template>
