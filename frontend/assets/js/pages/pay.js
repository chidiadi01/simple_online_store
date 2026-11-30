// ============================================================================
// pages/pay.js — Shared payment link landing page (no auth required)
// ============================================================================
import { API_BASE }       from '../config.js';
import { ApiService }     from '../classes/ApiService.js';
import { AuthManager }    from '../classes/AuthManager.js';
import { PaymentManager } from '../classes/PaymentManager.js';
import { money, esc } from '../utils.js';

const api     = new ApiService(API_BASE);
const auth    = new AuthManager(api);
const payment = new PaymentManager(api);

const token = new URLSearchParams(location.search).get('token');

$(async () => {
  if (!token) {
    showError('Invalid payment link. The token is missing.');
    return;
  }

  try {
    const data = await payment.fetchShared(token);
    renderPayCard(data);
  } catch (err) {
    showError(err.message || 'This payment link is invalid or has expired.');
  }
});

function renderPayCard(data) {
  $('#pay-card .card-body').html(`
    <i class="bi bi-credit-card text-primary mb-3" style="font-size:3.5rem"></i>
    <h4 class="fw-bold mb-1">Payment Request</h4>
    <p class="text-muted small mb-3">Someone has shared a payment link with you.</p>
    <div class="display-6 fw-bold text-primary mb-1">${money(data.amount)}</div>
    <span class="badge bg-secondary mb-4">${esc(data.currency || 'NGN')}</span>
    <div class="d-grid">
      <button class="btn btn-success btn-lg fw-semibold" id="btn-pay-now">
        <i class="bi bi-credit-card me-2"></i>Pay Now
      </button>
    </div>
    <p class="text-muted small mt-3 mb-0">
      <i class="bi bi-shield-lock me-1"></i>Secured by Paystack
    </p>`);

  $('#btn-pay-now').on('click', () => {
    window.location.href = data.authorizationUrl;
  });
}

function showError(message) {
  $('#pay-card .card-body').html(`
    <i class="bi bi-exclamation-circle-fill text-warning mb-3" style="font-size:3rem"></i>
    <h5 class="fw-bold">Invalid Link</h5>
    <p class="text-muted">${esc(message)}</p>
    <a href="index.html" class="btn btn-outline-primary btn-sm">Go to Store</a>`);
}
