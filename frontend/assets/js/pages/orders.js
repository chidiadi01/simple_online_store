// ============================================================================
// pages/orders.js — My Orders page
// ============================================================================
import { API_BASE }      from '../config.js';
import { ApiService }    from '../classes/ApiService.js';
import { AuthManager }   from '../classes/AuthManager.js';
import { CartManager }   from '../classes/CartManager.js';
import { OrderManager }  from '../classes/OrderManager.js';
import { esc, money, statusBadge, requireAuth, initNavbar } from '../utils.js';

const api   = new ApiService(API_BASE);
const auth  = new AuthManager(api);
const cart  = new CartManager(api, auth);
const orders = new OrderManager(api);

const LIMIT = 10;
let currentPage = Number(new URLSearchParams(location.search).get('page')) || 1;
let totalPages  = 1;

$(async () => {
  const user = await requireAuth(auth);
  if (!user) return;

  await initNavbar(auth, cart);
  await loadOrders();
});

async function loadOrders() {
  $('#orders-root').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>');
  try {
    const offset = (currentPage - 1) * LIMIT;
    const data   = await orders.fetchOrders({ limit: LIMIT, offset });
    const list   = data.orders || [];
    totalPages   = Math.ceil((data.total || 0) / LIMIT) || 1;

    if (!list.length) {
      $('#orders-root').html(`
        <div class="text-center py-5">
          <i class="bi bi-bag-x fs-1 text-muted d-block mb-3"></i>
          <h5 class="text-muted">No orders yet.</h5>
          <a href="index.html" class="btn btn-primary mt-3"><i class="bi bi-shop me-1"></i>Start Shopping</a>
        </div>`);
      return;
    }

    const rows = list.map(o => {
      const shortId = o.id.substring(0, 8).toUpperCase();
      const date    = new Date(o.created_at + ' UTC').toLocaleDateString('en-NG', { day:'numeric', month:'short', year:'numeric' });
      return `<tr>
        <td><a href="order.html?id=${esc(o.id)}" class="fw-semibold text-decoration-none">#${esc(shortId)}</a></td>
        <td>${esc(date)}</td>
        <td>${statusBadge(o.status)}</td>
        <td class="fw-semibold">${money(o.total)}</td>
        <td><a href="order.html?id=${esc(o.id)}" class="btn btn-sm btn-outline-primary">View</a></td>
      </tr>`;
    }).join('');

    $('#orders-root').html(`
      <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr><th>Order</th><th>Date</th><th>Status</th><th>Total</th><th>Action</th></tr>
              </thead>
              <tbody>${rows}</tbody>
            </table>
          </div>
        </div>
      </div>
      <nav class="mt-4 d-flex justify-content-center" id="orders-pagination"></nav>`);

    renderPagination();
  } catch (err) {
    $('#orders-root').html(`<div class="alert alert-danger">Could not load orders: ${esc(err.message)}</div>`);
  }
}

function renderPagination() {
  const $pag = $('#orders-pagination');
  if (totalPages <= 1) return;
  let html = '<ul class="pagination">';
  html += `<li class="page-item ${currentPage===1?'disabled':''}"><a class="page-link" href="#" data-page="${currentPage-1}">&laquo;</a></li>`;
  for (let i = 1; i <= totalPages; i++) {
    html += `<li class="page-item ${i===currentPage?'active':''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
  }
  html += `<li class="page-item ${currentPage===totalPages?'disabled':''}"><a class="page-link" href="#" data-page="${currentPage+1}">&raquo;</a></li>`;
  html += '</ul>';
  $pag.html(html).on('click', 'a.page-link', async (e) => {
    e.preventDefault();
    const p = Number($(e.currentTarget).data('page'));
    if (p < 1 || p > totalPages || p === currentPage) return;
    currentPage = p;
    history.pushState({}, '', `?page=${p}`);
    await loadOrders();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
}
