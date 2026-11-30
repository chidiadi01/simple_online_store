// ============================================================================
// pages/cart.js — Cart page
// ============================================================================
import { API_BASE }    from '../config.js';
import { ApiService }  from '../classes/ApiService.js';
import { AuthManager } from '../classes/AuthManager.js';
import { CartManager } from '../classes/CartManager.js';
import { esc, money, showToast, initNavbar } from '../utils.js';

const api  = new ApiService(API_BASE);
const auth = new AuthManager(api);
const cart = new CartManager(api, auth);

$(async () => {
  await initNavbar(auth, cart);

  if (!auth.isAuthenticated()) {
    $('#cart-root').html(`
      <div class="text-center py-5">
        <i class="bi bi-cart-x fs-1 text-muted d-block mb-3"></i>
        <h5 class="text-muted">Please log in to view your cart.</h5>
        <a href="login.html?next=cart.html" class="btn btn-primary mt-3"><i class="bi bi-box-arrow-in-right me-1"></i>Log in</a>
      </div>`);
    return;
  }

  await renderCart();

  // Quantity change (debounced)
  let qtyTimer;
  $(document).on('input', '.cart-qty', function () {
    const $input = $(this);
    clearTimeout(qtyTimer);
    qtyTimer = setTimeout(async () => {
      const id  = $input.data('id');
      const qty = Math.max(1, Number($input.val()) || 1);
      $input.val(qty);
      try {
        await cart.update(id, qty);
        updateSummary();
        $('#cart-badge').text(cart.getItemCount());
      } catch (err) {
        showToast(err.message || 'Could not update quantity.', 'danger');
        await renderCart();
      }
    }, 500);
  });

  // Remove item
  $(document).on('click', '.btn-remove-item', async function () {
    const id  = $(this).data('id');
    const $row = $(this).closest('tr');
    $(this).prop('disabled', true);
    try {
      await cart.remove(id);
      $row.fadeOut(200, () => {
        $row.remove();
        updateSummary();
        $('#cart-badge').text(cart.getItemCount());
        if (cart.getItems().length === 0) renderCart();
      });
    } catch (err) {
      showToast(err.message || 'Could not remove item.', 'danger');
      $(this).prop('disabled', false);
    }
  });

  // Clear cart
  $(document).on('click', '#btn-clear-cart', async () => {
    if (!confirm('Clear your entire cart?')) return;
    try {
      await cart.clear();
      renderCart();
      $('#cart-badge').text('0');
    } catch (err) {
      showToast(err.message || 'Could not clear cart.', 'danger');
    }
  });
});

async function renderCart() {
  $('#cart-root').html('<div class="text-center py-4"><div class="spinner-border text-primary"></div></div>');
  try {
    await cart.load();
  } catch (err) {
    $('#cart-root').html('<div class="alert alert-danger">Could not load cart.</div>');
    return;
  }

  const items = cart.getItems();
  if (!items.length) {
    $('#cart-root').html(`
      <div class="text-center py-5">
        <i class="bi bi-cart-x fs-1 text-muted d-block mb-3"></i>
        <h5 class="text-muted">Your cart is empty.</h5>
        <a href="products.html" class="btn btn-primary mt-3"><i class="bi bi-grid me-1"></i>Continue Shopping</a>
      </div>`);
    return;
  }

  const rows = items.map(it => `
    <tr>
      <td>
        <a href="product.html?id=${esc(it.product_id)}" class="text-decoration-none text-dark fw-semibold">${esc(it.name)}</a>
      </td>
      <td class="text-center">${money(it.price)}</td>
      <td class="text-center" style="width:110px">
        <input type="number" class="form-control form-control-sm text-center cart-qty" data-id="${esc(it.id)}" value="${it.quantity}" min="1" max="${it.stock || 999}" style="width:72px;margin:auto">
      </td>
      <td class="text-center fw-bold">${money(it.line_total)}</td>
      <td class="text-center">
        <button class="btn btn-sm btn-outline-danger btn-remove-item" data-id="${esc(it.id)}" title="Remove"><i class="bi bi-trash"></i></button>
      </td>
    </tr>`).join('');

  $('#cart-root').html(`
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th>Product</th>
                    <th class="text-center">Price</th>
                    <th class="text-center">Qty</th>
                    <th class="text-center">Total</th>
                    <th class="text-center">Remove</th>
                  </tr>
                </thead>
                <tbody id="cart-tbody">${rows}</tbody>
              </table>
            </div>
          </div>
          <div class="card-footer bg-white d-flex justify-content-between align-items-center">
            <button class="btn btn-outline-secondary btn-sm" id="btn-clear-cart"><i class="bi bi-trash me-1"></i>Clear cart</button>
            <a href="products.html" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left me-1"></i>Continue shopping</a>
          </div>
        </div>
      </div>

      <div class="col-lg-4">
        <div class="card border-0 shadow-sm" id="cart-summary">
          <div class="card-header bg-white fw-semibold">Order Summary</div>
          <div class="card-body">
            <div class="d-flex justify-content-between mb-2">
              <span class="text-muted">Items (<span id="summary-count">${cart.getItemCount()}</span>)</span>
              <span id="summary-subtotal" class="fw-semibold">${money(cart.getTotal())}</span>
            </div>
            <hr>
            <div class="d-flex justify-content-between fw-bold fs-5 mb-3">
              <span>Total</span>
              <span id="summary-total" class="text-primary">${money(cart.getTotal())}</span>
            </div>
            <a href="checkout.html" class="btn btn-success w-100 fw-semibold">
              <i class="bi bi-lock me-1"></i>Proceed to Checkout
            </a>
          </div>
        </div>
      </div>
    </div>`);
}

function updateSummary() {
  $('#summary-count').text(cart.getItemCount());
  $('#summary-subtotal').text(money(cart.getTotal()));
  $('#summary-total').text(money(cart.getTotal()));
}
