import { storeToRefs } from 'pinia'
import { computed, onMounted } from 'vue'
import { adminServiceTabs } from '@/router/navigation'
import { useCategoryStore } from '@/stores/category'
import { useServiceStore } from '@/stores/service'

// Tabs of the admin Servicios section, each one with its count once it is known.
export function useServiceTabs() {
  const serviceStore = useServiceStore()
  const { serviceCounts } = storeToRefs(serviceStore)
  const { adminCategories, adminLoaded } = storeToRefs(useCategoryStore())

  onMounted(() => serviceStore.loadCounts())

  return computed(() => adminServiceTabs.map((tab) => ({
    ...tab,
    count: tab.key === 'services' ? serviceCounts.value?.total : adminLoaded.value ? adminCategories.value.length : null,
  })))
}
