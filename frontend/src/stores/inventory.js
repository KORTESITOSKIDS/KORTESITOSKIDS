import { defineStore } from 'pinia'
import { reactive, ref, toRefs } from 'vue'
import { filtersKey } from '@/lib/inventory'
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
  // Products whose category change is still on its way.
  const moving = ref(new Set())

  // Pages already asked, by `movementsKey`. The version grows with every new movement.
  const movements = ref({})
  const movementsVersion = ref(0)
  const movementsRequests = ref({})

  // People who registered movements, for the person-in-charge filter.
  const authors = ref([])
  const authorsError = ref('')
  const authorsLoading = ref(false)
  let authorsLoaded = false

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

  function countProducts(slug, change) {
    const category = categories.value.find((item) => item.slug === slug)
    if (category) category.products_count += change
  }

  // Product rows show the name of their category.
  function relabelProducts(slug, { slug: newSlug, name }) {
    products.value = products.value.map((product) => (product.category?.slug === slug ? { ...product, category: { slug: newSlug, name } } : product))
  }

  async function saveCategory(slug, name, active) {
    const { data, message } = await inventoryService.saveCategory(slug, name, active)
    keepCategory(data)
    if (slug) relabelProducts(slug, data)
    return { category: data, message }
  }

  async function deleteCategory(slug, moveTo) {
    const { message } = await inventoryService.deleteCategory(slug, moveTo)
    const moved = categories.value.find((item) => item.slug === slug)?.products_count ?? 0
    const target = categories.value.find((item) => item.slug === moveTo)
    if (target) {
      countProducts(moveTo, moved)
      relabelProducts(slug, target)
    }
    categories.value = categories.value.filter((item) => item.slug !== slug)
    return message
  }

  const setMoving = (sku, on) => {
    const next = new Set(moving.value)
    if (on) next.add(sku)
    else next.delete(sku)
    moving.value = next
  }

  // The card changes column at once; if the server says no, it goes back.
  async function moveProduct(sku, target) {
    const before = products.value.find((item) => item.sku === sku)
    if (!before || moving.value.has(sku)) return null
    const from = before.category?.slug ?? null
    const to = target?.slug ?? null
    if (from === to) return null

    setMoving(sku, true)
    keepProduct({ ...before, category: target ? { slug: to, name: target.name } : null })
    countProducts(from, -1)
    countProducts(to, 1)
    try {
      const { data, message } = await inventoryService.moveProduct(sku, {
        category: to,
        expected_category: from,
        expected_updated_at: before.updated_at,
      })
      keepProduct(data)
      return { product: data, from: before.category, message }
    } catch (cause) {
      keepProduct(before)
      countProducts(from, 1)
      countProducts(to, -1)
      // Someone changed it meanwhile, or the category is gone: show what the server has.
      if (cause.status === 409 || cause.fields) await Promise.all([loadProducts(true), loadCategories(true)])
      throw cause
    } finally {
      setMoving(sku, false)
    }
  }

  async function saveProduct(sku, payload) {
    const before = products.value.find((product) => product.sku === sku)
    const { data, message } = await inventoryService.saveProduct(sku, payload)
    keepProduct(data)
    const from = before?.category?.slug ?? null
    const to = data.category?.slug ?? null
    if (from !== to) {
      countProducts(from, -1)
      countProducts(to, 1)
    }
    // The report shows the current name and type; the initial stock is a movement.
    if (before && (before.name !== data.name || before.type !== data.type)) reports.value = {}
    if (!sku && data.stock > 0) expireMovements(data.sku)
    return { product: data, message }
  }

  const movementsKey = (sku, page, filters = {}) => `${sku}:${page}:${filtersKey(filters)}`

  // Without a sku: movements of every product, newest day first.
  async function loadMovements(sku = '', page = 1, filters = {}, force = false) {
    const key = movementsKey(sku, page, filters)
    if (!force && movements.value[key] && !movements.value[key].stale) return

    const version = movementsVersion.value
    await once(`movements:${key}:${version}`, async () => {
      const state = reactive({ loading: true, error: '' })
      movementsRequests.value[key] = state
      const { loading, error } = toRefs(state)
      await track(loading, error, async () => {
        const { data, meta } = await (sku ? inventoryService.listMovements(sku, page, filters) : inventoryService.listHistory(page, filters))
        // An answer older than the last movement is dropped: the screen already asked again.
        if (version === movementsVersion.value) movements.value = { ...movements.value, [key]: { items: data, meta, stale: false } }
      })
    })
  }

  async function loadAuthors() {
    if (authorsLoaded) return
    await once('authors', () => track(authorsLoading, authorsError, async () => {
      const { data } = await inventoryService.listAuthors()
      authors.value = data
      authorsLoaded = true
    }))
  }

  // The old rows stay on screen until the new ones arrive; other products are not touched.
  function expireMovements(sku) {
    movements.value = Object.fromEntries(Object.entries(movements.value).map(([key, entry]) => [
      key, [sku, ''].includes(key.split(':')[0]) ? { ...entry, stale: true } : entry,
    ]))
    movementsVersion.value++
  }

  function afterMovement(sku, { data, message }) {
    keepProduct(data.product)
    const { type, moved_on: day } = data.movement
    // Only sales and internal use count in the report, in the month they happened.
    if (['sale', 'internal_use'].includes(type)) {
      const { [day.slice(0, 7)]: _expired, ...rest } = reports.value
      reports.value = rest
    }
    const { author } = data.movement
    if (authorsLoaded && author && !authors.value.some(({ id }) => id === author.id)) authors.value = [...authors.value, author].sort(byName)
    expireMovements(sku)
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
    const version = movementsVersion.value
    await once(`report:${month}:${version}`, () => track(reportLoading, reportError, async () => {
      const { data } = await inventoryService.getReport(month)
      if (version === movementsVersion.value) reports.value = { ...reports.value, [month]: data }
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
    products, productsReady, productsLoading, productsError, moving,
    movements, movementsVersion, movementsRequests,
    authors, authorsLoading, authorsError,
    reports, reportLoading, reportError,
    lowStock, lowStockLoading, lowStockError,
    loadCategories, loadProducts, loadProduct, saveCategory, deleteCategory, saveProduct, moveProduct,
    movementsKey, loadMovements, loadAuthors, registerMovement, reverseMovement, loadReport, loadLowStock,
  }
})
