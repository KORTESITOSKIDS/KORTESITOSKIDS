<script setup>
import { PhWarning } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import { useInventoryStore } from '@/stores/inventory'

defineEmits(['purchase'])
const { products } = storeToRefs(useInventoryStore())
const low = computed(() => products.value.filter((product) => product.low))
</script>

<template>
  <section v-if="low.length" class="flex flex-col gap-4 rounded-md border border-orange bg-surface p-4 sm:p-5 lg:flex-row lg:items-center" aria-labelledby="low-banner-title">
    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-orange/15 max-sm:hidden" aria-hidden="true"><PhWarning :size="22" /></span>
    <div class="min-w-0 flex-1">
      <h2 id="low-banner-title" class="text-base font-semibold">
        {{ low.length === 1 ? 'Hay 1 producto' : `Hay ${low.length} productos` }} por debajo de la cantidad mínima. Toca comprar más.
      </h2>
      <ul class="mt-2 flex flex-wrap gap-2">
        <li v-for="product in low" :key="product.sku">
          <button
            type="button"
            class="min-h-12 rounded-pill border border-border bg-bg px-4 text-left text-sm hover:bg-primary-soft"
            :aria-label="`Registrar compra de ${product.name}, quedan ${product.stock} de ${product.min_stock}`"
            @click="$emit('purchase', product.sku)"
          >
            {{ product.name }} · <strong>{{ product.stock }}</strong> de {{ product.min_stock }}
          </button>
        </li>
      </ul>
    </div>
    <AppButton variant="outline" @click="$emit('purchase', low.length === 1 ? low[0].sku : '')">Registrar compra</AppButton>
  </section>
</template>
