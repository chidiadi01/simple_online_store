// ============================================================================
// utils.js — shared helpers imported by every page module
// ============================================================================
import { API_BASE, CURRENCY_LOCALE, CURRENCY } from './config.js';

/** Format integer kobo/cents as local currency (default NGN). */
export function money(cents) {
  return new Intl.NumberFormat(CURRENCY_LOCALE, {
    style: 'currency',
    currency: CURRENCY,
    minimumFractionDigits: 2,
  }).format(Number(cents || 0) / 100);
}

/** HTML-escape a value to prevent XSS when building innerHTML strings. */
export function esc(str) {
  const d = document.createElement('div');
  d.textContent = str == null ? '' : String(str);
  return d.innerHTML;
}

/**
 * Inject a dismissible Bootstrap alert into the element with the given ID.
 * @param {string} containerId
 * @param {string} message
 * @param {'danger'|'warning'|'success'|'info'} type
 */
export function showAlert(containerId, message, type = 'danger') {
  const el = document.getElementById(containerId);
  if (!el) return;
  el.innerHTML = `
    <div class="alert alert-${esc(type)} alert-dismissible fade show" role="alert">
      <i class="bi bi-exclamation-circle me-2"></i>${esc(message)}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>`;
}

/** Clear the contents of an alert container. */
export function clearAlert(containerId) {
  const el = document.getElementById(containerId);
  if (el) el.innerHTML = '';
}

/**
 * Show a Bootstrap toast in #toast-container.
 * @param {string} message
 * @param {'success'|'warning'|'danger'|'info'} type
 */
export function showToast(message, type = 'success') {
  const container = document.getElementById('toast-container');
  if (!container) return;
  const id = 'toast-' + Date.now();
  const bgMap = { success: 'bg-success', warning: 'bg-warning text-dark', danger: 'bg-danger', info: 'bg-info text-dark' };
  const bg = bgMap[type] || 'bg-secondary';
  container.insertAdjacentHTML('beforeend', `
    <div id="${id}" class="toast align-items-center text-white ${bg} border-0" role="alert" aria-live="assertive">
      <div class="d-flex">
        <div class="toast-body">${esc(message)}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>`);
  const toastEl = document.getElementById(id);
  const toast = new bootstrap.Toast(toastEl, { delay: 3200 });
  toast.show();
  toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}

/**
 * Return a Bootstrap badge <span> coloured by order status.
 * @param {string} status
 * @returns {string} HTML string
 */
export function statusBadge(status) {
  const map = {
    pending:   'bg-warning text-dark',
    paid:      'bg-success',
    shipped:   'bg-info text-dark',
    delivered: 'bg-primary',
    cancelled: 'bg-secondary',
    refunded:  'bg-dark',
  };
  const cls = map[status] || 'bg-secondary';
  return `<span class="badge ${cls}">${esc(status)}</span>`;
}

/**
 * Ensure the user is authenticated. Redirects to login.html if not.
 * Returns the user object on success, null on redirect.
 * @param {import('./classes/AuthManager.js').AuthManager} authManager
 */
export async function requireAuth(authManager) {
  try {
    const user = authManager.getUser() || await authManager.me();
    if (!user) throw new Error('Not logged in');
    return user;
  } catch (e) {
    window.location.href = `login.html?next=${encodeURIComponent(window.location.href)}`;
    return null;
  }
}

/**
 * Ensure the user is authenticated AND has role 'admin'.
 * Shows an access-denied message in <body> if not an admin.
 * @param {import('./classes/AuthManager.js').AuthManager} authManager
 */
export async function requireAdmin(authManager) {
  const user = await requireAuth(authManager);
  if (!user) return null; // redirect already issued
  if (user.role !== 'admin') {
    document.body.innerHTML = `
      <div class="container mt-5">
        <div class="alert alert-danger d-flex align-items-center gap-3">
          <i class="bi bi-shield-exclamation fs-3"></i>
          <div><strong>Access Denied</strong><br>You need admin privileges to view this page.</div>
        </div>
        <a href="index.html" class="btn btn-primary">Back to Home</a>
      </div>`;
    return null;
  }
  return user;
}

/**
 * Update the shared navbar based on auth state.
 * Call this near the top of every page's init function.
 * @param {import('./classes/AuthManager.js').AuthManager} authManager
 * @param {import('./classes/CartManager.js').CartManager} [cartManager]
 */
export async function initNavbar(authManager, cartManager) {
  let user = null;
  try {
    user = authManager.getUser() || await authManager.me();
  } catch (e) { /* session expired or not logged in — stay as guest */ }

  if (user) {
    document.getElementById('nav-login-item')?.classList.add('d-none');
    document.getElementById('nav-register-item')?.classList.add('d-none');
    document.getElementById('nav-user-item')?.classList.remove('d-none');
    document.getElementById('nav-cart-item')?.classList.remove('d-none');

    const nameEl = document.getElementById('nav-user-name');
    if (nameEl) nameEl.textContent = user.displayName || user.firstName || user.email || 'Account';

    if (user.role === 'admin') {
      document.getElementById('nav-admin-link')?.classList.remove('d-none');
    }

    // Load cart count without blocking
    if (cartManager) {
      try {
        await cartManager.load();
        const badge = document.getElementById('cart-badge');
        if (badge) badge.textContent = cartManager.getItemCount();
      } catch (e) { /* ignore */ }
    }
  } else {
    document.getElementById('nav-login-item')?.classList.remove('d-none');
    document.getElementById('nav-register-item')?.classList.remove('d-none');
    document.getElementById('nav-user-item')?.classList.add('d-none');
    document.getElementById('nav-cart-item')?.classList.add('d-none');
  }

  // Logout handler
  document.getElementById('btn-logout')?.addEventListener('click', async (e) => {
    e.preventDefault();
    await authManager.logout();
    window.location.href = 'index.html';
  });
}

/** Convert a name string to a URL-friendly slug. */
export function toSlug(str) {
  return String(str || '')
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/(^-|-$)/g, '');
}
