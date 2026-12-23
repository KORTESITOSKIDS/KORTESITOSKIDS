<script setup>
import { PhPlus } from '@phosphor-icons/vue'
import ServiceAdminList from '@/components/admin/services/ServiceAdminList.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import RouteTabs from '@/components/ui/navigation/RouteTabs.vue'
import { useServiceTabs } from '@/composables/useServiceTabs'

const tabs = useServiceTabs()
</script>

<template>
  <ServiceAdminList>
    <template #heading>
      <div class="flex flex-col gap-3 lg:gap-4">
        <div class="flex flex-col gap-0.5">
          <PageTitle title="Servicios" class="items-center!">
            <AppButton :to="{ name: 'admin-service-create' }" class="shrink-0 max-sm:px-4">
              <PhPlus :size="20" weight="bold" aria-hidden="true" /> Nuevo<span class="max-sm:sr-only"> servicio</span>
            </AppButton>
          </PageTitle>
          <p class="service-subtitle text-sm text-ink-soft sm:text-base">Los precios que cambies aquí se ven en la web y en el bot.</p>
        </div>
        <RouteTabs :tabs="tabs" label="Secciones de servicios" />
      </div>
    </template>
  </ServiceAdminList>
</template>

<style scoped>
@media (max-height: 40rem) {
  .service-subtitle {
    display: none;
  }
}
</style>
