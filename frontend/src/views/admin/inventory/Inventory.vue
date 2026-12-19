<script setup>
import { PhChartBar, PhPlus, PhTag } from '@phosphor-icons/vue'
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import ProductCategoriesSheet from '@/components/admin/inventory/ProductCategoriesSheet.vue'
import ProductList from '@/components/admin/inventory/ProductList.vue'
import ProductSheet from '@/components/admin/inventory/ProductSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'

const router = useRouter()
const creating = ref(false)
const managingCategories = ref(false)

const openProduct = (product) => router.push({ name: 'admin-inventory-product', params: { sku: product.sku } })
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Inventario" subtitle="Cuántos productos hay, cuánto se vende y cuándo comprar más.">
      <div class="flex flex-wrap gap-2">
        <AppButton variant="secondary" @click="managingCategories = true"><PhTag :size="20" aria-hidden="true" /> Categorías</AppButton>
        <AppButton variant="secondary" :to="{ name: 'admin-inventory-report' }"><PhChartBar :size="20" aria-hidden="true" /> Reporte</AppButton>
        <AppButton @click="creating = true"><PhPlus :size="20" weight="bold" aria-hidden="true" /> Nuevo producto</AppButton>
      </div>
    </PageTitle>

    <ProductList />

    <ProductSheet v-model:open="creating" @saved="openProduct" />
    <ProductCategoriesSheet v-model:open="managingCategories" />
  </div>
</template>
