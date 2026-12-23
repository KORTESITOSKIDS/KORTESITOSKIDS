<script setup>
import { PhPlus } from '@phosphor-icons/vue'
import CategoryBoard from '@/components/admin/categories/CategoryBoard.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import RouteTabs from '@/components/ui/navigation/RouteTabs.vue'
import { useServiceTabs } from '@/composables/useServiceTabs'

const tabs = useServiceTabs()
</script>

<template>
  <div class="flex min-h-0 flex-1 flex-col gap-3 lg:gap-4">
    <PageTitle class="category-heading shrink-0" title="Categorías" subtitle="Organiza los servicios del catálogo por categoría.">
      <AppButton :to="{ name: 'admin-category-create' }" class="max-sm:px-2 max-sm:text-base"><PhPlus :size="20" weight="bold" aria-hidden="true" /> Nueva categoría</AppButton>
    </PageTitle>
    <RouteTabs :tabs="tabs" label="Secciones de servicios" />
    <CategoryBoard />
    <RouterView v-slot="{ Component, route }">
      <component :is="Component" :key="route.path" />
    </RouterView>
  </div>
</template>

<style scoped>
@media (max-height: 40rem) {
  .category-heading {
    flex-wrap: nowrap;
    align-items: center;
    gap: calc(var(--spacing) * 2);
  }

  .category-heading :deep(h1) {
    font-size: var(--text-xl);
  }

  .category-heading :deep(p) {
    display: none;
  }
}
</style>
