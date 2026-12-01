<script setup>
import { PhTag } from '@phosphor-icons/vue'
import ServiceAdminList from '../../components/admin/ServiceAdminList.vue'
import AppButton from '../../components/ui/AppButton.vue'
import PageTitle from '../../components/ui/PageTitle.vue'
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Servicios" subtitle="Los precios que cambies aquí se ven en la web y en el bot.">
      <AppButton to="/admin/categories" variant="secondary"><PhTag :size="20" aria-hidden="true" /> Categorías</AppButton>
    </PageTitle>
    <ServiceAdminList />
  </div>
</template>
