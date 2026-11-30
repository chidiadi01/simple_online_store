// ============================================================================
// CartManager — cart data management (rendering is in pages/cart.js)
// ============================================================================
export class CartManager {
  constructor(api, auth) {
    this.api   = api;
    this.auth  = auth;
    this.items = [];
    this.total = 0;
    this.count = 0;
  }

  async load() {
    const data = await this.api.get('/cart');
    this.items = Array.isArray(data.items) ? data.items : [];
    this.total = data.total || 0;
    this.count = data.count || 0;
    return this;
  }

  async add(productId, quantity = 1) {
    const data = await this.api.post('/cart/items', { productId, quantity });
    await this.load();
    return data;
  }

  async update(itemId, quantity) {
    await this.api.patch(`/cart/items/${itemId}`, { quantity });
    await this.load();
  }

  async remove(itemId) {
    await this.api.del(`/cart/items/${itemId}`);
    await this.load();
  }

  async clear() {
    await this.api.del('/cart');
    this.items = [];
    this.total = 0;
    this.count = 0;
  }

  getItemCount() {
    return this.items.reduce((s, it) => s + Number(it.quantity || 0), 0);
  }

  getTotal()  { return this.total; }
  getItems()  { return this.items; }
}
