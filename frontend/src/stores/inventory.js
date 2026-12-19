import { defineStore } from 'pinia'
import { ref } from 'vue'
import * as inventoryService from '@/services/inventoryService'

// Runs one request at a time per key: a second caller waits for the same answer.
function createLoader() {
  const pending = new Map()

  return (key, request) => {
    if (!pending.has(key)) pending.set(key, request().finally(() => pending.delete(key)))
    return pending.get(key)
  }
}

const byName = (a, b) => a.name.localeCompare(b.name, 'es', { sensitivity: 'base' })

export const useInventoryStore = defineStore('inventory', () => {
  const once = createLoader()

  const categories = ref([])
  const categoriesLoading = ref(false)
  const categoriesError = ref('')
  let categoriesLoaded = false

  const products = ref([])
  const productsLoading = ref(false)
  const productsError = ref('')
  const productsReady = ref(false)

  const movements = ref({})
  const movementsLoading = ref(false)
  const movementsError = ref('')

  const history = ref(null)
  const historyLoading = ref(false)
  const historyError = ref('')

  const reports = ref({})
  const reportLoading = ref(false)
  const reportError = ref('')

  const lowStock = ref([])
  const lowStockLoading = ref(false)
  const lowStockError = ref('')

  async function track(loading, error, request) {
    loading.value = true
    error.value = ''
    try {
      return await request()
    } catch (cause) {
      error.value = cause.message
      return null
    } finally {
      loading.value = false
    }
  }

  // Categories and products barely change: asked once, then kept up to date by the save actions.
  async function loadCategories(force = false) {
    if (categoriesLoaded && !force) return
    await once('categories', () => track(categoriesLoading, categoriesError, async () => {
      const { data } = await inventoryService.listCategories()
      categories.value = data
      categoriesLoaded = true
    }))
  }

  async function loadProducts(force = false) {
    if (productsReady.value && !force) return
    await once('products', () => track(productsLoading, productsError, async () => {
      const { data } = await inventoryService.listProducts()
      products.value = data
      productsReady.value = true
    }))
  }

  // A product opened by its link before the list was loaded.
  async function loadProduct(sku) {
    const known = products.value.find((product) => product.sku === sku)
    if (known) return known

    return once(`product:${sku}`, async () => {
      productsLoading.value = true
      productsError.value = ''
      try {
        const { data } = await inventoryService.getProduct(sku)
        keepProduct(data)
        return data
      } catch (cause) {
        // 404 is not an error to retry: the product simply does not exist.
        if (cause.status !== 404) productsError.value = cause.message
        return null
      } finally {
        productsLoading.value = false
      }
    })
  }

  function keepProduct(product) {
    const index = products.value.findIndex((item) => item.sku === product.sku)
    if (index === -1) products.value = [...products.value, product].sort(byName)
    else products.value.splice(index, 1, product)
  }

  function keepCategory(category) {
    const index = categories.value.findIndex((item) => item.slug === category.slug)
    if (index === -1) categories.value = [...categories.value, category].sort(byName)
    else categories.value.splice(index, 1, category)
  }

  async function saveCategory(slug, name) {
    const { data, message } = await inventoryService.saveCategory(slug, name)
    keepCategory(data)
    // Product rows show the category name.
    if (slug) void loadProducts(true)
    return { category: data, message }
  }

  async function saveProduct(sku, payload) {
    const { data, message } = await inventoryService.saveProduct(sku, payload)
    keepProduct(data)
    // Product counts per category and report names follow the saved product.
    void loadCategories(true)
    reports.value = {}
    if (!sku) void loadHistory(1)
    return { product: data, message }
  }

  async function loadMovements(sku, page = 1) {
    await once(`movements:${sku}:${page}`, () => track(movementsLoading, movementsError, async () => {
      const { data, meta } = await inventoryService.listMovements(sku, page)
      movements.value = { ...movements.value, [sku]: { items: data, meta } }
    }))
  }

  // Movements of every product, newest day first.
  async function loadHistory(page = 1) {
    await once(`history:${page}`, () => track(historyLoading, historyError, async () => {
      const { data, meta } = await inventoryService.listHistory(page)
      history.value = { items: data, meta }
    }))
  }

  // A new or reversed movement changes stock, history and reports: refresh what depends on it.
  async function afterMovement(sku, { data, message }) {
    keepProduct(data.product)
    reports.value = {}
    await Promise.all([loadHistory(1), movements.value[sku] && loadMovements(sku, 1)])
    return { ...data, message }
  }

  async function registerMovement(sku, payload) {
    return afterMovement(sku, await inventoryService.registerMovement(sku, payload))
  }

  async function reverseMovement(sku, id, reason) {
    return afterMovement(sku, await inventoryService.reverseMovement(id, reason))
  }

  async function loadReport(month, force = false) {
    if (reports.value[month] && !force) return
    await once(`report:${month}`, () => track(reportLoading, reportError, async () => {
      const { data } = await inventoryService.getReport(month)
      reports.value = { ...reports.value, [month]: data }
    }))
  }

  // Live data for the admin summary: asked every time the screen opens.
  async function loadLowStock() {
    await once('low-stock', () => track(lowStockLoading, lowStockError, async () => {
      const { data } = await inventoryService.listLowStock()
      lowStock.value = data
    }))
  }

  return {
    categories, categoriesLoading, categoriesError,
    products, productsReady, productsLoading, productsError,
    movements, movementsLoading, movementsError,
    history, historyLoading, historyError,
    reports, reportLoading, reportError,
    lowStock, lowStockLoading, lowStockError,
    loadCategories, loadProducts, loadProduct, saveCategory, saveProduct,
    loadMovements, loadHistory, registerMovement, reverseMovement, loadReport, loadLowStock,
  }
})
