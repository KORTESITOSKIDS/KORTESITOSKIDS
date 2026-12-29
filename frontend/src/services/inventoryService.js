// Inventory of products and supplies (RQ-18).
import apiClient from '@/config/apiClient'
import { API_ENDPOINTS } from '@/config/apiEndpoints'

const { inventory } = API_ENDPOINTS

export async function listCategories() {
  return apiClient.get(inventory.categories)
}

// active: undefined keeps the current visibility; a new category starts visible.
export async function saveCategory(slug, name, active) {
  return slug ? apiClient.put(inventory.category(slug), { name, active }) : apiClient.post(inventory.categories, { name, active })
}

// moveTo: slug of the category that receives its products.
export async function deleteCategory(slug, moveTo) {
  return apiClient.delete(inventory.category(slug), { data: { move_to: moveTo } })
}

// Every product, up to the server's cap: the board, the pickers and today's stock value.
export async function listProducts() {
  return apiClient.get(inventory.allProducts)
}

// query: { search, filter }, both optional; ten products per page.
export async function listProductPage(page, { search = '', filter = '' } = {}) {
  return apiClient.get(inventory.products, { params: { page, search: search || undefined, filter: filter || undefined } })
}

export async function getProductCounts() {
  return apiClient.get(inventory.productCounts)
}

// payload: { category, expected_category, expected_version }
export async function moveProduct(sku, payload) {
  return apiClient.patch(inventory.productCategory(sku), payload)
}

export async function listLowStock() {
  return apiClient.get(inventory.lowStock)
}

export async function getProduct(sku) {
  return apiClient.get(inventory.product(sku))
}

export async function saveProduct(sku, payload) {
  return sku ? apiClient.put(inventory.product(sku), payload) : apiClient.post(inventory.products, payload)
}

// filters: { movement_id, product, author, type, from, to }, all optional.
export async function listMovements(sku, page, filters = {}) {
  return apiClient.get(inventory.movements(sku), { params: { page, ...filters } })
}

export async function listHistory(page, filters = {}) {
  return apiClient.get(inventory.history, { params: { page, ...filters } })
}

export async function listAuthors() {
  return apiClient.get(inventory.authors)
}

export async function registerMovement(sku, payload) {
  return apiClient.post(inventory.movements(sku), payload)
}

export async function reverseMovement(id, reason) {
  return apiClient.post(inventory.reversal(id), { reason })
}

export async function getReport(month) {
  return apiClient.get(inventory.report, { params: { month } })
}
