// ============================================================================
// PaymentManager — Paystack payment initiation & verification
// ============================================================================
export class PaymentManager {
  constructor(api) {
    this.api = api;
  }

  /**
   * Initialise a Paystack transaction for a pending order.
   * Returns { payment, authorizationUrl, accessCode }
   */
  async initiate(orderId, returnUrl) {
    return this.api.post('/payments/initiate', { orderId, returnUrl });
  }

  /**
   * Verify a payment's status (uses internal payment UUID, not Paystack ref).
   * Returns { payment, gatewayResponse }
   */
  async verify(paymentId) {
    return this.api.get('/payments/verify/' + paymentId);
  }

  /**
   * Retrieve payment details for a shared link token (no auth required).
   * Returns { paymentId, orderId, amount, currency, authorizationUrl, accessCode, returnUrl }
   */
  async fetchShared(token) {
    return this.api.get('/payments/shared/' + token);
  }
}
