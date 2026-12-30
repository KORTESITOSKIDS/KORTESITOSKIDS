import { defineStore } from 'pinia'
import { ref } from 'vue'
import { useCachedQuery } from '@/composables/useCachedQuery'
import { filtersKey } from '@/lib/inventory'
import * as inventoryService from '@/services/inventoryService'

const byName = (a, b) => a.name.localeCompare(b.name, 'es', { sensitivity: 'base' })

// The same list of movements (one product or all, same filters) on any page.
const movementsListKey = (sku, filters = {}) => `${sku}:${filtersKey(filters)}`
// The same product list (same search and filter) on any page.
const productsListKey = ({ search = '', filter = '' } = {}) => JSON.stringify({ search, filter })

// Revalidated like the services panel (RQ-04): asked again on open and on focus, keeping what is shown.
export const useInventoryStore = defineStore('inventory', () => {
  // Products whose category change is still on its way.
  const moving = ref(new Set())
  // Grows with every local change: a product asked before it is dropped.
  let edits = 0

  const categoryList = useCachedQuery(() => inventoryService.listCategories())
  const productList = useCachedQuery(() => inventoryService.listProducts(), {
    // A card still moving keeps its new column until the server answers.
    select: ({ data }) => data.map((incoming) => (moving.value.has(incoming.sku) ? productList.data.value.find((item) => item.sku === incoming.sku) ?? incoming : incoming)),
  })
  const productPageList = useCachedQuery(async (key) => {
    const { page, search, filter } = JSON.parse(key)
    const response = await inventoryService.listProductPage(page, { search, filter })
    return { ...response, list: productsListKey({ search, filter }) }
  }, { initialValue: () => null, select: ({ data, meta, list }) => ({ list, items: data, meta }) })
  const productCountList = useCachedQuery(() => inventoryService.getProductCounts(), { initialValue: () => null })
  // Every list that shows products; they are asked again after a local change.
  const productLists = [productList, productPageList, productCountList]
  const movementList = useCachedQuery(async (key) => {
    const { sku, page, filters } = JSON.parse(key)
    const response = await (sku ? inventoryService.listMovements(sku, page, filters) : inventoryService.listHistory(page, filters))
    return { ...response, list: movementsListKey(sku, filters) }
  }, { initialValue: () => null, select: ({ data, meta, list }) => ({ list, items: data, meta }) })
  const authorList = useCachedQuery(() => inventoryService.listAuthors())
  // A month and the one before, to compare them. The month shows even if the one before fails.
  const reportQuery = useCachedQuery(async (key) => {
    const [month, previousMonth] = key.split('|')
    const [current, previous] = await Promise.allSettled([inventoryService.getReport(month), inventoryService.getReport(previousMonth)])
    if (current.status === 'rejected') throw current.reason
    return { month, current: current.value.data, previous: previous.value?.data ?? null, previousError: previous.reason?.message ?? '' }
  }, { initialValue: () => null, select: (report) => report })
  const lowStockList = useCachedQuery(() => inventoryService.listLowStock())

  const categories = categoryList.data
  const products = productList.data
  const authors = authorList.data
  // Grows with every new movement: the screens showing movements or reports ask again.
  const movementsVersion = ref(0)
  // Grows with every local change to a product: the product page asks again.
  const productsVersion = ref(0)

  const productLoading = ref(false)
  const productError = ref('')
  let productRequest = 0

  const loadCategories = () => categoryList.load()
  const loadProducts = () => productList.load()
  const loadProductPage = ({ page = 1, search = '', filter = '' } = {}) => productPageList.load(JSON.stringify({ page, search, filter }))
  const loadProductCounts = () => productCountList.load()
  const loadAuthors = () => authorList.load()
  const loadLowStock = () => lowStockList.load()
  const loadMovements = (sku = '', page = 1, filters = {}) => movementList.load(JSON.stringify({ sku, page, filters }))
  const loadReport = (month, previousMonth) => reportQuery.load(`${month}|${previousMonth}`)

  // One product, asked each time its page opens; it joins the list the other screens read.
  async function loadProduct(sku) {
    const current = ++productRequest
    const seen = edits
    productLoading.value = true
    productError.value = ''
    try {
      const { data } = await inventoryService.getProduct(sku)
      if (current === productRequest && seen === edits) keepProduct(data)
      return data
    } catch (cause) {
      // 404 is not an error to retry: the product simply does not exist.
      if (current === productRequest && cause.status !== 404) productError.value = cause.message
      return null
    } finally {
      if (current === productRequest) productLoading.value = false
    }
  }

  // A local change drops the answers asked before it and asks again what was on its way.
  function changed(...lists) {
    edits++
    for (const list of lists) list.invalidate({ refreshPending: true })
    if (lists.includes(productList)) productsVersion.value++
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
    changed(categoryList, ...productLists)
    keepCategory(data)
    if (slug) relabelProducts(slug, data)
    return { category: data, message }
  }

  async function deleteCategory(slug, moveTo) {
    const { message } = await inventoryService.deleteCategory(slug, moveTo)
    changed(categoryList, ...productLists)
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
        expected_version: before.version,
      })
      changed(...productLists, categoryList)
      keepProduct(data)
      return { product: data, from: before.category, message }
    } catch (cause) {
      keepProduct(before)
      countProducts(from, 1)
      countProducts(to, -1)
      setMoving(sku, false)
      // Someone changed it meanwhile, or the category is gone: show what the server has.
      if (cause.status === 409 || cause.fields) {
        changed(...productLists, categoryList)
        await Promise.all([loadProducts(), loadCategories()])
      }
      throw cause
    } finally {
      setMoving(sku, false)
    }
  }

  async function saveProduct(sku, payload) {
    const before = products.value.find((product) => product.sku === sku)
    let response
    try {
      response = await inventoryService.saveProduct(sku, payload)
    } catch (cause) {
      // Someone changed it meanwhile: show what the server has.
      if (cause.status === 409) {
        changed(...productLists, categoryList)
        await Promise.all([loadProducts(), loadCategories()])
      }
      throw cause
    }
    const { data, message } = response
    changed(...productLists, categoryList)
    keepProduct(data)
    const from = before?.category?.slug ?? null
    const to = data.category?.slug ?? null
    if (from !== to) {
      countProducts(from, -1)
      countProducts(to, 1)
    }
    // The report shows the current name and type; the initial stock is a movement.
    if (before && (before.name !== data.name || before.type !== data.type)) reportQuery.invalidate({ refreshPending: true })
    if (!sku && data.stock > 0) newMovement()
    return { product: data, message }
  }

  function newMovement() {
    movementList.invalidate({ refreshPending: true })
    movementsVersion.value++
  }

  function afterMovement({ data, message }) {
    changed(...productLists, lowStockList)
    keepProduct(data.product)
    // Only sales and internal use count in the report.
    if (['sale', 'internal_use'].includes(data.movement.type)) reportQuery.invalidate({ refreshPending: true })
    const { author } = data.movement
    if (authorList.loaded.value && author && !authors.value.some(({ id }) => id === author.id)) {
      authorList.invalidate({ refreshPending: true })
      authors.value = [...authors.value, author].sort(byName)
    }
    newMovement()
    return { ...data, message }
  }

  async function registerMovement(sku, payload) {
    try {
      return afterMovement(await inventoryService.registerMovement(sku, payload))
    } catch (cause) {
      // The sheet already saved a movement whose answer was lost: show what the server has.
      if (cause.status === 409) {
        changed(...productLists, lowStockList)
        reportQuery.invalidate({ refreshPending: true })
        newMovement()
        await loadProducts()
      }
      throw cause
    }
  }

  async function reverseMovement(id, reason) {
    return afterMovement(await inventoryService.reverseMovement(id, reason))
  }

  return {
    categories, categoriesReady: categoryList.loaded, categoriesLoading: categoryList.loading, categoriesError: categoryList.error,
    products, productsReady: productList.loaded, productsLoading: productList.loading, productsError: productList.error, moving,
    productPage: productPageList.data, productPageLoading: productPageList.loading, productPageError: productPageList.error, productsVersion,
    productCounts: productCountList.data, productCountsError: productCountList.error,
    productLoading, productError,
    movements: movementList.data, movementsLoading: movementList.loading, movementsError: movementList.error, movementsVersion,
    authors, authorsLoading: authorList.loading, authorsError: authorList.error,
    report: reportQuery.data, reportLoading: reportQuery.loading, reportError: reportQuery.error,
    lowStock: lowStockList.data, lowStockLoading: lowStockList.loading, lowStockError: lowStockList.error,
    loadCategories, loadProducts, loadProductPage, loadProductCounts, productsListKey, loadProduct, saveCategory, deleteCategory, saveProduct, moveProduct,
    movementsListKey, loadMovements, loadAuthors, registerMovement, reverseMovement, loadReport, loadLowStock,
  }
})
