<script setup>
import { computed, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRoute, useRouter } from 'vue-router'
import ServiceEditor from '@/components/admin/services/ServiceEditor.vue'
import ServiceEditorSkeleton from '@/components/admin/services/ServiceEditorSkeleton.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import Breadcrumbs from '@/components/ui/navigation/Breadcrumbs.vue'
import { useToast } from '@/composables/useToast'
import { useServiceStore } from '@/stores/service'

const props = defineProps({
  reference: { type: String, default: null },
})
const route = useRoute()
const router = useRouter()
const toast = useToast()
const store = useServiceStore()
const { adminDetail, detailLoading, detailError } = storeToRefs(store)
const service = computed(() => adminDetail.value?.reference === props.reference ? adminDetail.value : null)
// Editing from the Categorías board returns there.
const origin = computed(() => route.query.from === 'categories'
  ? { label: 'Categorías', to: { name: 'admin-categories' } }
  : { label: 'Servicios', to: { name: 'admin-services' } })
const breadcrumbs = computed(() => [
  origin.value,
  { label: props.reference ? service.value?.name ?? 'Editar servicio' : 'Nuevo servicio' },
])

function goBack() {
  return router.push(origin.value.to)
}

async function loadService() {
  if (props.reference) await store.loadDetail(props.reference)
}

watch(detailError, (message) => {
  if (props.reference && message) toast.error(message)
})
watch(() => props.reference, loadService, { immediate: true })
</script>

<template>
  <div class="space-y-2">
    <Breadcrumbs :items="breadcrumbs" />
    <ServiceEditorSkeleton v-if="reference && detailLoading" />
    <div v-else-if="reference && !service" class="space-y-4">
      <PageTitle title="Editar servicio" />
      <div class="flex flex-wrap gap-2">
        <AppButton variant="secondary" @click="goBack">Volver a {{ origin.label.toLowerCase() }}</AppButton>
        <AppButton @click="loadService">Reintentar</AppButton>
      </div>
    </div>
    <ServiceEditor v-else :key="reference ?? 'new'" :service="service" @saved="goBack" @cancel="goBack" />
  </div>
</template>
