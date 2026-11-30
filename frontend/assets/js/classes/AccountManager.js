// ============================================================================
// AccountManager — addresses and wishlist operations
// ============================================================================
export class AccountManager {
  constructor(api) {
    this.api = api;
  }

  // ---- Addresses ----

  /** Returns { addresses: [...] } */
  async fetchAddresses() {
    return this.api.get('/addresses');
  }

  /**
   * @param {{ line1, city, country, label?, name?, line2?, state?, postalCode?, isDefault? }} data
   * Returns { address }
   */
  async createAddress(data) {
    return this.api.post('/addresses', data);
  }

  /** Returns { address } */
  async updateAddress(id, data) {
    return this.api.patch('/addresses/' + id, data);
  }

  /** Returns { ok } */
  async deleteAddress(id) {
    return this.api.del('/addresses/' + id);
  }

  // ---- Wishlist ----

  /** Returns { wishlist: [...] } */
  async fetchWishlist() {
    return this.api.get('/wishlist');
  }

  /** Returns { ok, already? } */
  async addToWishlist(productId) {
    return this.api.post('/wishlist', { productId });
  }

  /** Returns { ok } */
  async removeFromWishlist(productId) {
    return this.api.del('/wishlist/' + productId);
  }
}
