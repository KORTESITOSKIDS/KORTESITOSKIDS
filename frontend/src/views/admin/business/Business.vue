<script setup>
import { storeToRefs } from 'pinia'
import { onMounted } from 'vue'
import { useBusinessStore } from '@/stores/business'
import { useToast } from '@/composables/useToast'
import BusinessForm from '@/components/admin/business/BusinessForm.vue'
import BusinessFormSkeleton from '@/components/admin/business/BusinessFormSkeleton.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'

const businessStore = useBusinessStore()
const { editable, editLoading, editError } = storeToRefs(businessStore)
const toast = useToast()

async function load() {
  await businessStore.loadEditable()
  if (editError.value) toast.error(editError.value)
}

onMounted(load)
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Negocio" subtitle="Datos que muestran la web y el asistente de WhatsApp.">
      <div id="business-visibility" class="w-full sm:w-auto" />
    </PageTitle>

    <BusinessFormSkeleton v-if="editLoading" />
    <div v-else-if="editError" class="space-y-3">
      <p class="text-ink-soft">No pudimos cargar los datos del negocio.</p>
      <AppButton variant="secondary" @click="load">Reintentar</AppButton>
    </div>
    <BusinessForm v-else-if="editable" :business="editable" />
  </div>
</template>
