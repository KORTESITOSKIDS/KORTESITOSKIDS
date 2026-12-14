<script setup>
import ClientList from '@/components/admin/clients/ClientList.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Clientes" subtitle="Personas que han reservado, con su historial. Se arma solo con las reservas." />
    <ClientList />
  </div>
</template>
