// ============================================================================
// pages/payment-return.js — Paystack payment callback landing page
// ============================================================================
import { API_BASE }        from '../config.js';
import { ApiService }      from '../classes/ApiService.js';
import { AuthManager }     from '../classes/AuthManager.js';
import { CartManager }     from '../classes/CartManager.js';
import { PaymentManager }  from '../classes/PaymentManager.js';
import { money, esc } from '../utils.js';

const api     = new ApiService(API_BASE);
const auth    = new AuthManager(api);
const cart    = new CartManager(api, auth);
const payment = new PaymentManager(api);

const params         = new URLSearchParams(location.search);
const paymentResult  = params.get('payment'); // 'succeeded' | 'failed'
const paymentId      = params.get('ref');

$(async () => {
  if (!paymentResult) {
    window.location.href = 'index.html';
    return;
  }

  if (paymentResult === 'succeeded' && paymentId) {
    try {
      const { payment: p } = await payment.verify(paymentId);
      showSuccess(p);
    } catch (e) {
      // Could not verify but Paystack said success — still show success
      showSuccess(null);
    }
  } else {
    showFailure();
  }
});

function showSuccess(p) {
  const amountStr = p ? money(p.amount) : '';
  const orderId   = p ? esc(p.order_id || '') : '';
  const shortId   = orderId ? orderId.substring(0, 8).toUpperCase() : '';

  $('#result-card .card-body').html(`
    <i class="bi bi-check-circle-fill text-success mb-3" style="font-size:4rem"></i>
    <h3 class="fw-bold text-success mb-2">Payment Successful!</h3>
    ${shortId ? `<p class="text-muted mb-1">Order <strong>#${shortId}</strong></p>` : ''}
    ${amountStr ? `<p class="fs-4 fw-bold text-primary mb-3">${amountStr}</p>` : ''}
    <p class="text-muted small mb-4">Your order is confirmed. You'll receive updates as it progresses.</p>
    <div class="d-flex flex-column gap-2">
      <a href="orders.html" class="btn btn-primary"><i class="bi bi-bag me-1"></i>View My Orders</a>
      <a href="index.html" class="btn btn-outline-secondary"><i class="bi bi-shop me-1"></i>Continue Shopping</a>
    </div>`);
}

function showFailure() {
  $('#result-card .card-body').html(`
    <i class="bi bi-x-circle-fill text-danger mb-3" style="font-size:4rem"></i>
    <h3 class="fw-bold text-danger mb-2">Payment Failed</h3>
    <p class="text-muted mb-4">Something went wrong with your payment. Your order has not been charged.</p>
    <div class="d-flex flex-column gap-2">
      <a href="orders.html" class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i>Try Again</a>
      <a href="index.html" class="btn btn-outline-secondary"><i class="bi bi-shop me-1"></i>Continue Shopping</a>
    </div>`);
}
