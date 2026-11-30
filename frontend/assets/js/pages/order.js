// ============================================================================
// pages/order.js — Order detail page
// ============================================================================
import { API_BASE }        from '../config.js';
import { ApiService }      from '../classes/ApiService.js';
import { AuthManager }     from '../classes/AuthManager.js';
import { CartManager }     from '../classes/CartManager.js';
import { OrderManager }    from '../classes/OrderManager.js';
import { PaymentManager }  from '../classes/PaymentManager.js';
import { AccountManager }  from '../classes/AccountManager.js';
import { esc, money, statusBadge, showToast, requireAuth, initNavbar } from '../utils.js';

const api     = new ApiService(API_BASE);
const auth    = new AuthManager(api);
const cart    = new CartManager(api, auth);
const orders  = new OrderManager(api);
const payment = new PaymentManager(api);
const account = new AccountManager(api);

const orderId = new URLSearchParams(location.search).get('id');

$(async () => {
  const user = await requireAuth(auth);
  if (!user) return;
  if (!orderId) { window.location.href = 'orders.html'; return; }

  await initNavbar(auth, cart);
  await loadOrder();

  // Share link modal copy button
  $('#btn-copy-link').on('click', () => {
    const url = $('#share-url-input').val();
    if (!url) return;
    navigator.clipboard.writeText(url).then(() => {
      showToast('Link copied to clipboard!', 'success');
      $('#btn-copy-link').html('<i class="bi bi-clipboard-check"></i>');
      setTimeout(() => $('#btn-copy-link').html('<i class="bi bi-clipboard"></i>'), 2000);
    }).catch(() => {
      $('#share-url-input').select();
      document.execCommand('copy');
      showToast('Link copied!', 'success');
    });
  });
});

async function loadOrder() {
  $('#order-root').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>');
  try {
    const [orderData, addressData] = await Promise.all([
      orders.fetchOrder(orderId),
      account.fetchAddresses().catch(() => ({ addresses: [] })),
    ]);

    const order    = orderData.order;
    const items    = orderData.items || [];
    const shortId  = order.id.substring(0, 8).toUpperCase();
    const dateStr  = new Date(order.created_at + ' UTC').toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short' });

    document.title = `Order #${shortId} — Storefront`;
    $('#breadcrumb-order').text(`#${shortId}`);

    // Find matching address
    const addresses = addressData.addresses || [];
    const address   = addresses.find(a => a.id === order.address_id);

    const itemRows = items.map(it => `
      <tr>
        <td><a href="product.html?id=${esc(it.product_id)}" class="text-decoration-none text-dark">${esc(it.name)}</a></td>
        <td class="text-center">${it.quantity}</td>
        <td class="text-end">${money(it.price)}</td>
        <td class="text-end fw-semibold">${money(it.price * it.quantity)}</td>
      </tr>`).join('');

    const addressHtml = address
      ? `<div class="mt-3 p-3 bg-light rounded">
           <strong>${esc(address.label || 'Delivery Address')}</strong><br>
           ${address.name ? `${esc(address.name)}<br>` : ''}
           ${esc(address.line1)}${address.line2 ? ', ' + esc(address.line2) : ''}<br>
           ${esc(address.city)}${address.state ? ', ' + esc(address.state) : ''} ${esc(address.postal_code || '')}<br>
           ${esc(address.country)}
         </div>`
      : '';

    const isPending = order.status === 'pending';

    $('#order-root').html(`
      <div class="row g-4">
        <!-- Order detail -->
        <div class="col-lg-8">
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
              <span class="fw-semibold">Order #${esc(shortId)}</span>
              ${statusBadge(order.status)}
            </div>
            <div class="card-body">
              <p class="text-muted small mb-3"><i class="bi bi-calendar3 me-1"></i>Placed on ${esc(dateStr)}</p>
              <div class="table-responsive">
                <table class="table mb-0">
                  <thead class="table-light">
                    <tr><th>Product</th><th class="text-center">Qty</th><th class="text-end">Unit Price</th><th class="text-end">Subtotal</th></tr>
                  </thead>
                  <tbody>${itemRows}</tbody>
                  <tfoot class="table-light">
                    <tr>
                      <td colspan="3" class="fw-bold text-end">Total</td>
                      <td class="fw-bold text-primary text-end fs-5">${money(order.total)}</td>
                    </tr>
                  </tfoot>
                </table>
              </div>
              ${addressHtml}
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="col-lg-4">
          <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Actions</div>
            <div class="card-body d-flex flex-column gap-2">
              ${isPending ? `
                <button class="btn btn-success" id="btn-pay-now">
                  <i class="bi bi-credit-card me-1"></i>Pay Now
                </button>
                <button class="btn btn-outline-primary" id="btn-share-link">
                  <i class="bi bi-share me-1"></i>Share Payment Link
                </button>
                <hr class="my-1">
                <button class="btn btn-outline-danger" id="btn-cancel-order">
                  <i class="bi bi-x-circle me-1"></i>Cancel Order
                </button>` : ''}
              <a href="orders.html" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back to Orders
              </a>
            </div>
          </div>
        </div>
      </div>`);

    if (isPending) {
      // Pay Now
      $('#btn-pay-now').on('click', async () => {
        const $btn = $('#btn-pay-now').prop('disabled', true)
          .html('<span class="spinner-border spinner-border-sm me-1"></span>Redirecting…');
        try {
          const returnUrl = window.location.origin + '/payment-return.html';
          const { authorizationUrl } = await payment.initiate(orderId, returnUrl);
          window.location.href = authorizationUrl;
        } catch (err) {
          showToast(err.message || 'Could not initiate payment.', 'danger');
          $btn.prop('disabled', false).html('<i class="bi bi-credit-card me-1"></i>Pay Now');
        }
      });

      // Share Link
      $('#btn-share-link').on('click', async () => {
        const $btn = $('#btn-share-link').prop('disabled', true)
          .html('<span class="spinner-border spinner-border-sm me-1"></span>Generating…');
        try {
          const returnUrl = window.location.origin + '/payment-return.html';
          const data = await orders.createShareLink(orderId, returnUrl);
          $('#share-url-input').val(data.shareUrl);
          new bootstrap.Modal('#shareLinkModal').show();
        } catch (err) {
          showToast(err.message || 'Could not generate share link.', 'danger');
        } finally {
          $btn.prop('disabled', false).html('<i class="bi bi-share me-1"></i>Share Payment Link');
        }
      });

      // Cancel
      $('#btn-cancel-order').on('click', async () => {
        if (!confirm('Are you sure you want to cancel this order? This action cannot be undone.')) return;
        const $btn = $('#btn-cancel-order').prop('disabled', true)
          .html('<span class="spinner-border spinner-border-sm me-1"></span>Cancelling…');
        try {
          await orders.cancelOrder(orderId);
          showToast('Order cancelled successfully.', 'success');
          setTimeout(() => location.reload(), 1000);
        } catch (err) {
          showToast(err.message || 'Could not cancel order.', 'danger');
          $btn.prop('disabled', false).html('<i class="bi bi-x-circle me-1"></i>Cancel Order');
        }
      });
    }
  } catch (err) {
    $('#order-root').html(`<div class="alert alert-danger">Could not load order: ${esc(err.message)}</div>`);
  }
}
