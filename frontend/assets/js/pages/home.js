// ============================================================================
// pages/home.js — Home page
// ============================================================================
import { API_BASE }        from '../config.js';
import { ApiService }      from '../classes/ApiService.js';
import { AuthManager }     from '../classes/AuthManager.js';
import { CartManager }     from '../classes/CartManager.js';
import { ProductCatalog }  from '../classes/ProductCatalog.js';
import { AccountManager }  from '../classes/AccountManager.js';
import { esc, money, showToast, initNavbar } from '../utils.js';

const api     = new ApiService(API_BASE);
const auth    = new AuthManager(api);
const cart    = new CartManager(api, auth);
const catalog = new ProductCatalog(api);
const account = new AccountManager(api);

let currentCategory = null;
let currentPage     = 1;
let totalPages      = 1;

$(async () => {
  await initNavbar(auth, cart);

  // Load categories → pill tabs
  try {
    const cats = await catalog.fetchCategories();
    renderCategoryPills(cats);
  } catch (e) { /* categories not critical */ }

  // Initial product load
  await loadProducts();

  // Search (debounced)
  let searchTimer;
  $('#home-search').on('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { currentPage = 1; loadProducts(); }, 420);
  });

  // Sort change
  $('#home-sort').on('change', () => { currentPage = 1; loadProducts(); });

  // Add to cart (delegated)
  $(document).on('click', '.btn-add-cart', async function (e) {
    e.preventDefault();
    e.stopPropagation();
    if (!auth.isAuthenticated()) { showToast('Please log in to add items to cart.', 'warning'); return; }
    const productId = $(this).data('id');
    const $btn = $(this);
    $btn.prop('disabled', true);
    try {
      await cart.add(productId, 1);
      $('#cart-badge').text(cart.getItemCount());
      showToast('Added to cart!', 'success');
    } catch (err) {
      showToast(err.message || 'Could not add to cart.', 'danger');
    } finally {
      $btn.prop('disabled', false);
    }
  });

  // Add to wishlist (delegated)
  $(document).on('click', '.btn-wishlist', async function (e) {
    e.preventDefault();
    e.stopPropagation();
    if (!auth.isAuthenticated()) { showToast('Please log in to use the wishlist.', 'warning'); return; }
    const productId = $(this).data('id');
    try {
      const res = await account.addToWishlist(productId);
      if (res.already) showToast('Already in your wishlist.', 'warning');
      else             showToast('Added to wishlist!', 'success');
      $(this).find('i').removeClass('bi-heart').addClass('bi-heart-fill text-danger');
    } catch (err) {
      showToast(err.message || 'Could not add to wishlist.', 'danger');
    }
  });
});

function renderCategoryPills(categories) {
  const $pills = $('#category-pills');
  $pills.empty();
  $pills.append('<li class="nav-item"><a class="nav-link active" href="#" data-cat="">All</a></li>');
  const flat = ProductCatalog.flattenCategories(categories);
  flat.forEach(c => {
    $pills.append(`<li class="nav-item"><a class="nav-link" href="#" data-cat="${esc(c.id)}">${esc(c.name)}</a></li>`);
  });
  $pills.on('click', 'a.nav-link', async function (e) {
    e.preventDefault();
    $pills.find('.nav-link').removeClass('active');
    $(this).addClass('active');
    currentCategory = $(this).data('cat') || null;
    currentPage = 1;
    await loadProducts();
  });
}

async function loadProducts() {
  $('#home-products').html(`
    <div class="col-12 text-center py-5">
      <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading…</span></div>
    </div>`);

  const rawSort = $('#home-sort').val() || '';
  let sort, dir;
  if (rawSort.includes('&dir=')) {
    [sort, dir] = rawSort.split('&dir=');
  } else {
    sort = rawSort || undefined;
    dir  = undefined;
  }

  try {
    const res = await catalog.fetchProducts({
      category: currentCategory || undefined,
      q:    $('#home-search').val().trim() || undefined,
      sort,
      dir,
      page:  currentPage,
      limit: 12,
    });
    totalPages = res.pages;
    renderProductGrid(res.products);
    renderPagination();
  } catch (err) {
    $('#home-products').html('<div class="col-12"><div class="alert alert-danger">Failed to load products. Is the backend running?</div></div>');
  }
}

function renderProductGrid(products) {
  if (!products.length) {
    $('#home-products').html('<div class="col-12 text-center py-5 text-muted"><i class="bi bi-search fs-1 d-block mb-2"></i>No products found.</div>');
    return;
  }
  $('#home-products').html(products.map(productCardHtml).join(''));
}

function productCardHtml(p) {
  const img = p.images && p.images[0] ? p.images[0].url : null;
  const imgHtml = img
    ? `<img src="${esc(img)}" class="product-img" alt="${esc(p.name)}" loading="lazy">`
    : `<div class="product-img-placeholder"><i class="bi bi-image fs-1"></i></div>`;
  return `
    <div class="col">
      <div class="card h-100 product-card border-0 shadow-sm">
        <a href="product.html?id=${esc(p.id)}" class="text-decoration-none">${imgHtml}</a>
        <div class="card-body d-flex flex-column p-3">
          <a href="product.html?id=${esc(p.id)}" class="text-decoration-none text-dark">
            <h6 class="card-title fw-semibold mb-1 lh-sm" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">${esc(p.name)}</h6>
          </a>
          <p class="text-muted small mb-2 flex-grow-1" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">${esc(p.description || '')}</p>
          <div class="d-flex justify-content-between align-items-center mt-auto">
            <span class="fw-bold text-primary">${money(p.price)}</span>
            <div class="d-flex gap-1">
              <button class="btn btn-sm btn-outline-secondary btn-wishlist" data-id="${esc(p.id)}" title="Add to wishlist">
                <i class="bi bi-heart"></i>
              </button>
              <button class="btn btn-sm btn-primary btn-add-cart" data-id="${esc(p.id)}" title="Add to cart">
                <i class="bi bi-cart-plus"></i>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>`;
}

function renderPagination() {
  const $pag = $('#home-pagination');
  if (totalPages <= 1) { $pag.empty(); return; }
  let html = '<ul class="pagination">';
  html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
    <a class="page-link" href="#" data-page="${currentPage - 1}">&laquo;</a></li>`;
  for (let i = 1; i <= totalPages; i++) {
    html += `<li class="page-item ${i === currentPage ? 'active' : ''}">
      <a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
  }
  html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
    <a class="page-link" href="#" data-page="${currentPage + 1}">&raquo;</a></li>`;
  html += '</ul>';
  $pag.html(html);
  $pag.off('click').on('click', 'a.page-link', async (e) => {
    e.preventDefault();
    const page = Number($(e.currentTarget).data('page'));
    if (page < 1 || page > totalPages || page === currentPage) return;
    currentPage = page;
    await loadProducts();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
}
