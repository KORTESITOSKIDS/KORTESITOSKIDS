<script setup>
import CategoryAdminList from '../../components/admin/CategoryAdminList.vue'
import PageTitle from '../../components/ui/PageTitle.vue'
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Categorías" subtitle="Agrupan los servicios. Un servicio también puede no tener categoría." />
    <CategoryAdminList />
  </div>
</template>
