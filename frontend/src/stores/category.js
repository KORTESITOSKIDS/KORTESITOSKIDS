import { defineStore } from 'pinia'
import { useCachedQuery } from '@/composables/useCachedQuery'
import * as categoryService from '@/services/categoryService'
import { useServiceStore } from '@/stores/service'

function createCategoryList(fetchList) {
  return useCachedQuery(fetchList, {
    select: ({ data }) => data.map(({ image_url, ...category }) => ({ ...category, image: image_url })),
  })
}

export const useCategoryStore = defineStore('category', () => {
  const publicList = createCategoryList(categoryService.getCategories)
  const adminList = createCategoryList(categoryService.listCategories)

  function reloadLists() {
    adminList.invalidate()
    publicList.invalidate({ clear: true, refreshPending: true })
    return adminList.load()
  }

  // A slug that changed elsewhere refreshes the list before the error is shown.
  async function staleAware(request) {
    try {
      return await request()
    } catch (cause) {
      if (cause.status === 404) void reloadLists()
      throw cause
    }
  }

  async function save(slug, data, onUploadProgress) {
    const response = await staleAware(() => categoryService.saveCategory(slug, data, onUploadProgress))
    const serviceStore = useServiceStore()
    if (slug && response.data.slug !== slug) serviceStore.renameCategory(slug, response.data.slug)
    serviceStore.invalidatePublic()
    void reloadLists()
    return response
  }

  const bySlug = (slug) => publicList.data.value.find((category) => category.slug === slug)

  async function remove(slug) {
    const response = await staleAware(() => categoryService.deleteCategory(slug))
    const serviceStore = useServiceStore()
    serviceStore.invalidatePublic()
    await Promise.all([serviceStore.unassignCategory(slug), reloadLists()])
    return response
  }

  return {
    categories: publicList.data,
    loading: publicList.loading,
    loaded: publicList.loaded,
    error: publicList.error,
    load: () => publicList.load(),
    bySlug,
    adminCategories: adminList.data,
    adminLoading: adminList.loading,
    adminLoaded: adminList.loaded,
    adminError: adminList.error,
    loadAdmin: () => adminList.load(),
    save,
    remove,
  }
})
