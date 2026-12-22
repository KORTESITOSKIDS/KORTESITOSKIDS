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

  async function save(id, data, onUploadProgress) {
    const response = await categoryService.saveCategory(id, data, onUploadProgress)
    useServiceStore().invalidatePublic()
    void reloadLists()
    return response
  }

  const bySlug = (slug) => publicList.data.value.find((category) => category.slug === slug)

  async function remove(id) {
    const response = await categoryService.deleteCategory(id)
    const serviceStore = useServiceStore()
    serviceStore.invalidatePublic()
    await Promise.all([serviceStore.unassignCategory(id), reloadLists()])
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
    adminError: adminList.error,
    loadAdmin: () => adminList.load(),
    save,
    remove,
  }
})
