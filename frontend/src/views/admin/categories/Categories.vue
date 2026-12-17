<script setup>
import CategoryAdminList from '@/components/admin/categories/CategoryAdminList.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Categorías" subtitle="Agrupan los servicios. Un servicio también puede no tener categoría." />
    <CategoryAdminList />
    <RouterView v-slot="{ Component, route }">
      <component :is="Component" :key="route.path" />
    </RouterView>
  </div>
</template>
