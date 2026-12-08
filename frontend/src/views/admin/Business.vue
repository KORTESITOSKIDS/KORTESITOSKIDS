<script setup>
import { storeToRefs } from 'pinia'
import { onMounted } from 'vue'
import { useBusinessStore } from '@/stores/business'
import BusinessForm from '@/components/business/BusinessForm.vue'
import AppButton from '@/components/ui/AppButton.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageTitle from '@/components/ui/PageTitle.vue'

const businessStore = useBusinessStore()
const { editable, editLoading, editError } = storeToRefs(businessStore)

onMounted(businessStore.loadEditable)
</script>

<template>
  <div class="space-y-6">
    <PageTitle title="Negocio" subtitle="Datos que muestran la web y el asistente de WhatsApp." />

    <p v-if="editLoading" role="status" class="text-ink-soft">Cargando los datos del negocio…</p>
    <div v-else-if="editError" class="space-y-3">
      <ErrorMessage :message="editError" />
      <AppButton variant="secondary" @click="businessStore.loadEditable()">Reintentar</AppButton>
    </div>
    <BusinessForm v-else-if="editable" :business="editable" />
  </div>
</template>
