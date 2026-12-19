<script setup>
import { computed, watch } from 'vue'
import { storeToRefs } from 'pinia'
import { useRouter } from 'vue-router'
import ServiceEditor from '@/components/admin/services/ServiceEditor.vue'
import ServiceEditorSkeleton from '@/components/admin/services/ServiceEditorSkeleton.vue'
import AppButton from '@/components/ui/controls/AppButton.vue'
import PageTitle from '@/components/ui/display/PageTitle.vue'
import Breadcrumbs from '@/components/ui/navigation/Breadcrumbs.vue'
import { useToast } from '@/composables/useToast'
import { useServiceStore } from '@/stores/service'

const props = defineProps({
  id: { type: String, default: null },
})
const router = useRouter()
const toast = useToast()
const store = useServiceStore()
const { adminDetail, detailLoading, detailError } = storeToRefs(store)
const service = computed(() => adminDetail.value?.id === props.id ? adminDetail.value : null)
const title = computed(() => props.id ? 'Editar servicio' : 'Nuevo servicio')
const breadcrumbs = computed(() => [
  { label: 'Administración', to: { name: 'admin-summary' } },
  { label: 'Servicios', to: { name: 'admin-services' } },
  { label: title.value },
])

function goToServices() {
  return router.push({ name: 'admin-services' })
}

async function loadService() {
  if (props.id) await store.loadDetail(props.id)
}

watch(detailError, (message) => {
  if (props.id && message) toast.error(message)
})
watch(() => props.id, loadService, { immediate: true })
</script>

<template>
  <div class="space-y-4">
    <div>
      <PageTitle :title="title" />
      <Breadcrumbs :items="breadcrumbs" />
      <p v-if="service" class="text-sm text-ink-soft">Ref. <strong class="text-ink">{{ service.reference }}</strong></p>
      <div v-else-if="id && detailLoading" aria-hidden="true" class="h-5 w-28 rounded-pill bg-primary-soft motion-safe:animate-pulse" />
    </div>
    <ServiceEditorSkeleton v-if="id && detailLoading" />
    <div v-else-if="id && !service" class="flex flex-wrap gap-2">
      <AppButton variant="secondary" @click="goToServices">Volver a servicios</AppButton>
      <AppButton @click="loadService">Reintentar</AppButton>
    </div>
    <ServiceEditor v-else :key="id ?? 'new'" :service="service" @saved="goToServices" @cancel="goToServices" />
  </div>
</template>
