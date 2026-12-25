<script setup>
// One category of the board: its numbers, its products and the place to drop one.
import { PhPencilSimple, PhTag, PhTrash } from '@phosphor-icons/vue'
import { computed, ref } from 'vue'
import BoardProductCard from '@/components/admin/inventory/BoardProductCard.vue'

const props = defineProps({
  category: { type: Object, required: true },
  products: { type: Array, required: true },
  dragging: { type: Object, default: null }, // the product being dragged
  draggable: { type: Boolean, default: false },
  moving: { type: Set, required: true },
})
const emit = defineEmits(['drag', 'drop', 'move', 'edit', 'delete', 'edit-product'])
const over = ref(false)

const accepts = computed(() => props.category.active && props.dragging && props.dragging.category.slug !== props.category.slug)

function enter(event) {
  if (!accepts.value) return
  event.preventDefault()
  over.value = true
}

function leave(event) {
  if (!event.currentTarget.contains(event.relatedTarget)) over.value = false
}

function drop() {
  over.value = false
  if (accepts.value) emit('drop', props.dragging)
}
</script>

<template>
  <section
    class="flex w-[85%] shrink-0 snap-start flex-col rounded-md border-2 bg-bg p-3 transition-colors sm:w-[calc((100%-var(--spacing)*3)/2)] lg:w-[calc((100%-var(--spacing)*6)/3)]"
    :class="over ? 'border-primary bg-primary-soft' : 'border-border'"
    :aria-label="`Categoría ${category.name}`"
    @dragover="enter"
    @dragleave="leave"
    @drop.prevent="drop"
  >
    <header class="flex items-center gap-2.5 px-1 pb-3">
      <span class="grid size-12 shrink-0 place-items-center rounded-sm bg-primary-soft text-primary-hover" aria-hidden="true"><PhTag :size="22" /></span>
      <div class="min-w-0 flex-1">
        <h3 class="text-lg leading-tight font-semibold wrap-break-word">{{ category.name }}</h3>
        <p class="mt-0.5 flex flex-wrap items-center gap-x-1.5 text-sm text-ink-soft">
          {{ products.length === 1 ? '1 producto' : `${products.length} productos` }}
          <span class="rounded-pill px-2 py-0.5 text-xs font-medium" :class="category.active ? 'bg-success-bg text-success' : 'bg-bg text-ink-soft ring-1 ring-border ring-inset'">
            {{ category.active ? 'Visible' : 'Oculta' }}
          </span>
        </p>
      </div>
      <button type="button" class="grid size-12 shrink-0 place-items-center rounded-pill text-primary-hover hover:bg-primary-soft" :aria-label="`Editar ${category.name}`" @click="emit('edit', category)">
        <PhPencilSimple :size="20" aria-hidden="true" />
      </button>
      <button type="button" class="grid size-12 shrink-0 place-items-center rounded-pill text-error hover:bg-error-bg" :aria-label="`Eliminar ${category.name}`" @click="emit('delete', category)">
        <PhTrash :size="20" aria-hidden="true" />
      </button>
    </header>

    <ul v-if="products.length" class="space-y-2">
      <BoardProductCard
        v-for="product in products"
        :key="product.sku"
        :product="product"
        :draggable="draggable"
        :busy="moving.has(product.sku)"
        @drag="emit('drag', $event)"
        @move="emit('move', $event)"
        @edit="emit('edit-product', $event)"
      />
    </ul>
    <p v-else class="grid min-h-24 flex-1 place-items-center rounded-md border-2 border-dashed border-border p-4 text-center text-sm text-ink-soft">
      {{ draggable ? 'Arrastra un producto aquí' : 'Sin productos' }}
    </p>
  </section>
</template>
