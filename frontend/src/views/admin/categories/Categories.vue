<script setup>
import { PhArrowsDownUp, PhPlus } from '@phosphor-icons/vue'
import { storeToRefs } from 'pinia'
import { ref } from 'vue'
import CategoryBoard from '@/components/admin/categories/CategoryBoard.vue'
import CategoryOrderSheet from '@/components/admin/categories/CategoryOrderSheet.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import RouteTabs from '@/components/ui/navigation/RouteTabs.vue'
import { useServiceTabs } from '@/composables/useServiceTabs'
import { useCategoryStore } from '@/stores/category'

const tabs = useServiceTabs()
const { adminCategories } = storeToRefs(useCategoryStore())
const ordering = ref(false)
</script>

<template>
  <div class="flex min-h-0 flex-1 flex-col gap-3 lg:gap-4">
    <div class="flex shrink-0 flex-col gap-3 lg:gap-4">
      <div class="flex flex-col gap-0.5">
        <PageTitle title="Categorías" class="items-center!">
          <div class="flex shrink-0 gap-2">
            <AppButton
              variant="secondary"
              :disabled="adminCategories.length < 2"
              class="max-lg:hidden disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:bg-primary-soft"
              @click="ordering = true"
            >
              <PhArrowsDownUp :size="20" aria-hidden="true" /> Ordenar
            </AppButton>
            <AppButton :to="{ name: 'admin-category-create' }" class="max-sm:px-4">
              <PhPlus :size="20" weight="bold" aria-hidden="true" /> Nueva<span class="max-sm:sr-only"> categoría</span>
            </AppButton>
          </div>
        </PageTitle>
        <p class="category-subtitle text-sm text-ink-soft sm:text-base">Organiza los servicios del catálogo por categoría.</p>
      </div>
      <RouteTabs :tabs="tabs" label="Secciones de servicios" />
    </div>
    <CategoryBoard @order="ordering = true" />
    <CategoryOrderSheet v-model:open="ordering" />
    <RouterView v-slot="{ Component, route }">
      <component :is="Component" :key="route.path" />
    </RouterView>
  </div>
</template>

<style scoped>
@media (max-height: 40rem) {
  .category-subtitle {
    display: none;
  }
}
</style>
