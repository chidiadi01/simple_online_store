// ============================================================================
// OrderManager — orders and share-link operations
// ============================================================================
export class OrderManager {
  constructor(api) {
    this.api = api;
  }

  /** List the current user's orders. Returns { orders, total, limit, offset } */
  async fetchOrders(params = {}) {
    return this.api.get('/orders', params);
  }

  /** Get order detail + items. Returns { order, items } */
  async fetchOrder(id) {
    return this.api.get('/orders/' + id);
  }

  /** Cancel a pending order. Returns { ok } */
  async cancelOrder(id) {
    return this.api.post('/orders/' + id + '/cancel');
  }

  /**
   * Generate a shareable payment link for a pending order.
   * Returns { paymentId, shareToken, shareUrl, amount, currency, created }
   */
  async createShareLink(orderId, returnUrl) {
    return this.api.post('/payments/' + orderId + '/share-link', { returnUrl });
  }
}
