<script setup>
import { PhPlus, PhTag } from '@phosphor-icons/vue'
import ServiceAdminList from '@/components/admin/services/ServiceAdminList.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
</script>

<template>
  <ServiceAdminList>
    <template #heading="{ createService }">
      <PageTitle class="service-heading" title="Servicios" subtitle="Los precios que cambies aquí se ven en la web y en el bot.">
        <div class="flex flex-wrap gap-2 max-sm:gap-1">
          <AppButton to="/admin/categories" variant="secondary" class="max-sm:px-2 max-sm:text-base">
            <PhTag :size="20" aria-hidden="true" /> Categorías
          </AppButton>
          <AppButton class="max-sm:px-2 max-sm:text-base" @click="createService">
            <PhPlus :size="20" weight="bold" aria-hidden="true" /> Nuevo servicio
          </AppButton>
        </div>
      </PageTitle>
    </template>
  </ServiceAdminList>
</template>

<style scoped>
@media (max-height: 40rem) {
  .service-heading :deep(p) {
    display: none;
  }
}
</style>
