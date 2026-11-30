// ============================================================================
// AdminManager — admin-only operations (stats, orders, products, categories, users)
// ============================================================================
export class AdminManager {
  constructor(api) {
    this.api = api;
  }

  // ---- Stats ----

  /** Returns { orders: [{status, cnt, total}], low_stock, total_products } */
  async fetchStats() {
    return this.api.get('/admin/stats');
  }

  // ---- Admin Orders ----

  /** Returns { orders, total, limit, offset } */
  async fetchAdminOrders(params = {}) {
    return this.api.get('/admin/orders', params);
  }

  /** Returns { order } */
  async updateOrderStatus(id, status) {
    return this.api.patch('/admin/orders/' + id, { status });
  }

  /** Returns { ok } — local accounting only, no Paystack API call */
  async refundOrder(id) {
    return this.api.post('/admin/orders/' + id + '/refund');
  }

  // ---- Products ----

  /** @param {{ name, slug, categoryId?, description?, price, stock? }} data */
  async createProduct(data) {
    return this.api.post('/products', data);
  }

  async updateProduct(id, data) {
    return this.api.patch('/products/' + id, data);
  }

  async deleteProduct(id) {
    return this.api.del('/products/' + id);
  }

  /** @param {{ url, altText?, sortOrder? }} data */
  async addProductImage(productId, data) {
    return this.api.post('/products/' + productId + '/images', data);
  }

  /** Returns { product: { id, name, stock } } */
  async updateStock(productId, stock) {
    return this.api.patch('/admin/products/' + productId + '/stock', { stock });
  }

  // ---- Categories ----

  async createCategory(data) {
    return this.api.post('/categories', data);
  }

  async updateCategory(id, data) {
    return this.api.patch('/categories/' + id, data);
  }

  async deleteCategory(id) {
    return this.api.del('/categories/' + id);
  }

  // ---- Users ----

  /** Returns { users, total, limit, offset } */
  async fetchUsers(params = {}) {
    return this.api.get('/auth/users', params);
  }

  /** @param {{ role?, status? }} data */
  async updateUser(id, data) {
    return this.api.patch('/auth/users/' + id, data);
  }
}
