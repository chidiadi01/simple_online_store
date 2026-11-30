// ============================================================================
// pages/checkout.js — Checkout page
// ============================================================================
import { API_BASE }        from '../config.js';
import { ApiService }      from '../classes/ApiService.js';
import { AuthManager }     from '../classes/AuthManager.js';
import { CartManager }     from '../classes/CartManager.js';
import { AccountManager }  from '../classes/AccountManager.js';
import { PaymentManager }  from '../classes/PaymentManager.js';
import { esc, money, showAlert, requireAuth, initNavbar } from '../utils.js';

const api     = new ApiService(API_BASE);
const auth    = new AuthManager(api);
const cart    = new CartManager(api, auth);
const account = new AccountManager(api);
const payment = new PaymentManager(api);

$(async () => {
  const user = await requireAuth(auth);
  if (!user) return;

  await initNavbar(auth, cart);

  // Load cart
  try { await cart.load(); } catch (e) {
    $('#checkout-root').html('<div class="alert alert-danger">Could not load cart.</div>');
    return;
  }

  if (!cart.getItems().length) {
    $('#checkout-root').html(`
      <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-cart-x fs-4"></i>
        <span>Your cart is empty. <a href="index.html">Start shopping</a></span>
      </div>`);
    return;
  }

  // Load addresses
  let addresses = [];
  try {
    const res = await account.fetchAddresses();
    addresses  = res.addresses || [];
  } catch (e) { /* non-critical */ }

  renderCheckout(addresses);
});

function renderCheckout(addresses) {
  const items   = cart.getItems();
  const total   = cart.getTotal();

  const orderRows = items.map(it => `
    <tr>
      <td>${esc(it.name)}</td>
      <td class="text-center">×${it.quantity}</td>
      <td class="text-end fw-semibold">${money(it.line_total)}</td>
    </tr>`).join('');

  const addressOptions = addresses.length
    ? addresses.map(a => `<option value="${esc(a.id)}">${esc(a.label || 'Address')} — ${esc(a.line1)}, ${esc(a.city)}</option>`).join('')
    : '<option value="">No saved addresses</option>';

  $('#checkout-root').html(`
    <div class="row g-4">
      <!-- Order summary -->
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-white fw-semibold">
            <i class="bi bi-receipt me-1"></i>Order Summary
          </div>
          <div class="card-body p-0">
            <table class="table mb-0">
              <thead class="table-light">
                <tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr>
              </thead>
              <tbody>${orderRows}</tbody>
              <tfoot class="table-light">
                <tr>
                  <td colspan="2" class="fw-bold">Total</td>
                  <td class="text-end fw-bold text-primary fs-5">${money(total)}</td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
        <a href="cart.html" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Edit cart</a>
      </div>

      <!-- Action card -->
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white fw-semibold">
            <i class="bi bi-lock me-1"></i>Complete Your Order
          </div>
          <div class="card-body">
            <div class="mb-3">
              <label class="form-label fw-semibold small">Delivery Address <span class="text-muted fw-normal">(optional)</span></label>
              <select class="form-select form-select-sm" id="address-select">
                <option value="">No specific address</option>
                ${addressOptions}
              </select>
              <div class="mt-1">
                <a href="account.html" class="small text-muted text-decoration-none">
                  <i class="bi bi-plus-circle me-1"></i>Manage addresses
                </a>
              </div>
            </div>

            <div id="checkout-alert" class="mb-3"></div>

            <div class="d-grid">
              <button class="btn btn-success btn-lg fw-semibold" id="btn-place-order">
                <i class="bi bi-credit-card me-2"></i>Place Order &amp; Pay
              </button>
            </div>
            <p class="text-muted small text-center mt-3 mb-0">
              <i class="bi bi-shield-lock me-1"></i>
              You'll be redirected to Paystack to complete payment securely.
            </p>
          </div>
        </div>
      </div>
    </div>`);

  $('#btn-place-order').on('click', async () => {
    const $btn = $('#btn-place-order').prop('disabled', true)
      .html('<span class="spinner-border spinner-border-sm me-2"></span>Processing…');

    try {
      // 1. Create order
      const { orderId } = await api.post('/checkout');

      // 2. Initiate payment — returnUrl points back to our payment-return page
      const returnUrl = window.location.origin + '/payment-return.html';
      const { authorizationUrl } = await payment.initiate(orderId, returnUrl);

      // 3. Redirect to Paystack
      window.location.href = authorizationUrl;
    } catch (err) {
      showAlert('checkout-alert', err.message || 'Checkout failed. Please try again.');
      $btn.prop('disabled', false).html('<i class="bi bi-credit-card me-2"></i>Place Order &amp; Pay');
    }
  });
}
