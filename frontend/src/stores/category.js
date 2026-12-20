import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as categoryService from '@/services/categoryService'
import { useServiceStore } from '@/stores/service'

function createCategoryList(fetchList) {
  const categories = ref([])
  const loading = ref(false)
  const error = ref('')
  let loaded = false
  let pending

  async function load(force = false) {
    if (force && pending) await pending
    if (pending) return pending
    if (!force && loaded) return

    loading.value = true
    error.value = ''
    pending = fetchCategories()
    return pending
  }

  async function fetchCategories() {
    try {
      const { data } = await fetchList()
      categories.value = data.map(({ image_url, ...category }) => ({ ...category, image: image_url }))
      loaded = true
    } catch (cause) {
      loaded = false
      error.value = cause.message
    } finally {
      loading.value = false
      pending = null
    }
  }

  return { categories, loading, error, load }
}

export const useCategoryStore = defineStore('category', () => {
  const publicList = createCategoryList(categoryService.getCategories)
  const adminList = createCategoryList(categoryService.listCategories)

  async function save(id, data, onUploadProgress) {
    const response = await categoryService.saveCategory(id, data, onUploadProgress)
    useServiceStore().invalidatePublic()
    void adminList.load(true)
    void publicList.load(true)
    return response
  }

  const bySlug = (slug) => publicList.categories.value.find((category) => category.slug === slug)

  async function remove(id) {
    const response = await categoryService.deleteCategory(id)
    useServiceStore().invalidatePublic()
    await Promise.all([adminList.load(true), publicList.load(true)])
    return response
  }

  return {
    categories: publicList.categories,
    loading: publicList.loading,
    error: publicList.error,
    load: publicList.load,
    bySlug,
    adminCategories: adminList.categories,
    adminLoading: adminList.loading,
    adminError: adminList.error,
    loadAdmin: adminList.load,
    save,
    remove,
  }
})
