// ============================================================================
// ProductCatalog — categories + products fetching
// ============================================================================
export class ProductCatalog {
  constructor(api) {
    this.api = api;
    this.categories = [];
    this.products    = [];
    this.currentProduct = null;
  }

  // ---- Categories ----

  async fetchCategories(params = {}) {
    const data = await this.api.get('/categories', params);
    this.categories = Array.isArray(data.categories) ? data.categories : [];
    return this.categories;
  }

  /**
   * Flatten a nested category tree into a single array.
   * @param {Array} nodes
   * @param {Array} result
   * @returns {Array}
   */
  static flattenCategories(nodes, result = []) {
    for (const c of nodes) {
      result.push(c);
      if (c.children && c.children.length) ProductCatalog.flattenCategories(c.children, result);
    }
    return result;
  }

  /**
   * Populate a <select> element with category options.
   * @param {HTMLSelectElement} selectEl
   * @param {boolean} includeAll
   */
  categoryOptions(selectEl, includeAll = true) {
    const html = [];
    if (includeAll) html.push('<option value="">All categories</option>');
    const walk = (nodes, depth = 0) => {
      for (const c of nodes) {
        const pad = '\u00a0'.repeat(depth * 3);
        html.push(`<option value="${this._esc(c.id)}">${pad}${this._esc(c.name)}</option>`);
        if (c.children && c.children.length) walk(c.children, depth + 1);
      }
    };
    walk(this.categories);
    selectEl.innerHTML = html.join('');
  }

  // ---- Products ----

  async fetchProducts(params = {}) {
    const data = await this.api.get('/products', params);
    this.products = Array.isArray(data.products) ? data.products : [];
    return {
      products: this.products,
      total:    data.total  || 0,
      pages:    data.pages  || 1,
      page:     data.page   || 1,
      limit:    data.limit  || 25,
    };
  }

  async fetchProduct(id) {
    const data = await this.api.get(`/products/${id}`);
    this.currentProduct = data.product || null;
    if (this.currentProduct) {
      this.currentProduct.images = Array.isArray(data.images) ? data.images : [];
    }
    return this.currentProduct;
  }

  // ---- Reviews ----

  async fetchReviews(productId, params = {}) {
    return this.api.get(`/products/${productId}/reviews`, params);
  }

  async submitReview(productId, { rating, title, body }) {
    return this.api.post(`/products/${productId}/reviews`, { rating, title, body });
  }

  // ---- Internal ----

  _esc(str) {
    const d = document.createElement('div');
    d.textContent = str == null ? '' : String(str);
    return d.innerHTML;
  }
}
