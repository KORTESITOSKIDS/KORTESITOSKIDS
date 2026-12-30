<script setup>
import { storeToRefs } from 'pinia'
import { computed } from 'vue'
import StatTile from '@/components/admin/inventory/StatTile.vue'
import { useInventoryStore } from '@/stores/inventory'

const { products, productsReady, productsError } = storeToRefs(useInventoryStore())
const sale = computed(() => products.value.filter(({ type }) => type === 'sale').length)
const active = computed(() => products.value.filter((product) => product.active))
const units = computed(() => active.value.reduce((sum, product) => sum + product.stock, 0))
const empty = computed(() => active.value.filter((product) => product.stock === 0).length)

// null keeps the tile loading; a dash means its data did not load.
const count = (value) => (productsReady.value ? value : productsError.value ? '—' : null)
</script>

<template>
  <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
    <StatTile tone="soft" label="Productos registrados" :value="count(products.length)" :note="productsReady ? `${sale} de venta · ${products.length - sale} insumos` : ''" />
    <StatTile tone="soft" label="Unidades disponibles" :value="count(units)" note="Suma de las existencias activas" />
    <StatTile tone="error" label="Agotados" :value="count(empty)" note="Productos activos sin unidades" class="max-sm:col-span-2" />
  </dl>
</template>
