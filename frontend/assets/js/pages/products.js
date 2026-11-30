// ============================================================================
// pages/products.js — Shop / Product listing page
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

let currentPage = 1;
let totalPages  = 1;
let totalItems  = 0;

function getFilters() {
  const params = new URLSearchParams(location.search);
  return {
    category:  params.get('category')  || '',
    q:         params.get('q')         || '',
    min_price: params.get('min_price') || '',
    max_price: params.get('max_price') || '',
    sort:      params.get('sort')      || '',
    dir:       params.get('dir')       || '',
    page:      Number(params.get('page')) || 1,
  };
}

function pushFilters(filters) {
  const params = new URLSearchParams();
  for (const [k, v] of Object.entries(filters)) {
    if (v !== '' && v != null && v !== 0) params.set(k, v);
  }
  history.pushState({}, '', '?' + params.toString());
}

$(async () => {
  await initNavbar(auth, cart);

  // Load categories for sidebar
  try {
    const cats = await catalog.fetchCategories();
    renderSidebarCategories(cats);
  } catch (e) { /* non-critical */ }

  // Seed form from URL params
  const f = getFilters();
  currentPage = f.page;
  if (f.q)         $('#filter-search').val(f.q);
  if (f.min_price) $('#filter-min').val(f.min_price / 100);
  if (f.max_price) $('#filter-max').val(f.max_price / 100);
  if (f.sort)      syncSortSelect(f.sort, f.dir);

  await loadProducts();

  // Search (debounced)
  let searchTimer;
  $('#filter-search').on('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { currentPage = 1; applyAndLoad(); }, 420);
  });

  // Price apply
  $('#btn-apply-price').on('click', () => { currentPage = 1; applyAndLoad(); });

  // Sort change
  $('#filter-sort').on('change', () => { currentPage = 1; applyAndLoad(); });

  // Add to cart (delegated)
  $(document).on('click', '.btn-add-cart', async function (e) {
    e.preventDefault(); e.stopPropagation();
    if (!auth.isAuthenticated()) { showToast('Please log in to add items to cart.', 'warning'); return; }
    const $btn = $(this);
    $btn.prop('disabled', true);
    try {
      await cart.add($btn.data('id'), 1);
      $('#cart-badge').text(cart.getItemCount());
      showToast('Added to cart!', 'success');
    } catch (err) {
      showToast(err.message || 'Could not add to cart.', 'danger');
    } finally { $btn.prop('disabled', false); }
  });

  // Wishlist (delegated)
  $(document).on('click', '.btn-wishlist', async function (e) {
    e.preventDefault(); e.stopPropagation();
    if (!auth.isAuthenticated()) { showToast('Please log in to use the wishlist.', 'warning'); return; }
    try {
      const res = await account.addToWishlist($(this).data('id'));
      if (res.already) showToast('Already in wishlist.', 'warning');
      else             showToast('Added to wishlist!', 'success');
      $(this).find('i').removeClass('bi-heart').addClass('bi-heart-fill text-danger');
    } catch (err) { showToast(err.message || 'Could not add to wishlist.', 'danger'); }
  });
});

function applyAndLoad() {
  const sortVal   = $('#filter-sort').val();
  let sort = '', dir = '';
  if (sortVal === 'price_asc')  { sort = 'price'; dir = 'ASC'; }
  if (sortVal === 'price_desc') { sort = 'price'; dir = 'DESC'; }
  if (sortVal === 'name_asc')   { sort = 'name';  dir = 'ASC'; }

  const minNgn = parseFloat($('#filter-min').val()) || null;
  const maxNgn = parseFloat($('#filter-max').val()) || null;

  const filters = {
    category:  $('#sidebar-categories .active').data('cat') || '',
    q:         $('#filter-search').val().trim(),
    min_price: minNgn ? Math.round(minNgn * 100) : '',
    max_price: maxNgn ? Math.round(maxNgn * 100) : '',
    sort, dir,
    page: currentPage,
  };
  pushFilters(filters);
  loadProducts();
}

async function loadProducts() {
  $('#products-grid').html(`<div class="col-12 text-center py-5"><div class="spinner-border text-primary" role="status"></div></div>`);
  const f = getFilters();
  currentPage = f.page;

  try {
    const res = await catalog.fetchProducts({
      category:  f.category  || undefined,
      q:         f.q         || undefined,
      min_price: f.min_price || undefined,
      max_price: f.max_price || undefined,
      sort:      f.sort      || undefined,
      dir:       f.dir       || undefined,
      page:      currentPage,
      limit:     18,
    });
    totalPages = res.pages;
    totalItems = res.total;
    $('#result-count').text(`Showing ${res.products.length} of ${totalItems} products`);
    renderGrid(res.products);
    renderPagination();
  } catch (err) {
    $('#products-grid').html('<div class="col-12"><div class="alert alert-danger">Failed to load products.</div></div>');
  }
}

function renderSidebarCategories(categories) {
  const $list = $('#sidebar-categories');
  const f = getFilters();
  $list.empty();
  $list.append(`<a href="#" class="list-group-item list-group-item-action py-2 small ${!f.category ? 'active' : ''}" data-cat="">All</a>`);
  const flat = ProductCatalog.flattenCategories(categories);
  flat.forEach(c => {
    const indent = c.parent_id ? 'ps-3' : '';
    $list.append(`<a href="#" class="list-group-item list-group-item-action py-2 small ${indent} ${f.category === c.id ? 'active' : ''}" data-cat="${esc(c.id)}">${esc(c.name)}</a>`);
  });
  $list.on('click', 'a', function (e) {
    e.preventDefault();
    $list.find('a').removeClass('active');
    $(this).addClass('active');
    currentPage = 1;
    applyAndLoad();
  });
}

function syncSortSelect(sort, dir) {
  if (sort === 'price' && dir === 'ASC')  $('#filter-sort').val('price_asc');
  else if (sort === 'price' && dir === 'DESC') $('#filter-sort').val('price_desc');
  else if (sort === 'name')  $('#filter-sort').val('name_asc');
}

function renderGrid(products) {
  if (!products.length) {
    $('#products-grid').html('<div class="col-12 text-center py-5 text-muted"><i class="bi bi-search fs-1 d-block mb-2"></i>No products found.</div>');
    return;
  }
  $('#products-grid').html(products.map(productCardHtml).join(''));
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
          ${p.stock <= 0 ? '<span class="badge bg-danger mb-2">Out of stock</span>' : p.stock <= 5 ? `<span class="badge bg-warning text-dark mb-2">Only ${p.stock} left</span>` : ''}
          <div class="d-flex justify-content-between align-items-center mt-auto">
            <span class="fw-bold text-primary">${money(p.price)}</span>
            <div class="d-flex gap-1">
              <button class="btn btn-sm btn-outline-secondary btn-wishlist" data-id="${esc(p.id)}" title="Wishlist"><i class="bi bi-heart"></i></button>
              <button class="btn btn-sm btn-primary btn-add-cart" data-id="${esc(p.id)}" title="Add to cart" ${p.stock <= 0 ? 'disabled' : ''}><i class="bi bi-cart-plus"></i></button>
            </div>
          </div>
        </div>
      </div>
    </div>`;
}

function renderPagination() {
  const $pag = $('#products-pagination');
  if (totalPages <= 1) { $pag.empty(); return; }
  let html = '<ul class="pagination">';
  html += `<li class="page-item ${currentPage === 1 ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${currentPage - 1}">&laquo;</a></li>`;
  const start = Math.max(1, currentPage - 2);
  const end   = Math.min(totalPages, currentPage + 2);
  if (start > 1) html += `<li class="page-item"><a class="page-link" href="#" data-page="1">1</a></li>${start > 2 ? '<li class="page-item disabled"><span class="page-link">…</span></li>' : ''}`;
  for (let i = start; i <= end; i++) {
    html += `<li class="page-item ${i === currentPage ? 'active' : ''}"><a class="page-link" href="#" data-page="${i}">${i}</a></li>`;
  }
  if (end < totalPages) html += `${end < totalPages - 1 ? '<li class="page-item disabled"><span class="page-link">…</span></li>' : ''}<li class="page-item"><a class="page-link" href="#" data-page="${totalPages}">${totalPages}</a></li>`;
  html += `<li class="page-item ${currentPage === totalPages ? 'disabled' : ''}"><a class="page-link" href="#" data-page="${currentPage + 1}">&raquo;</a></li>`;
  html += '</ul>';
  $pag.html(html);
  $pag.off('click').on('click', 'a.page-link', (e) => {
    e.preventDefault();
    const page = Number($(e.currentTarget).data('page'));
    if (page < 1 || page > totalPages || page === currentPage) return;
    currentPage = page;
    const params = new URLSearchParams(location.search);
    params.set('page', page);
    history.pushState({}, '', '?' + params.toString());
    loadProducts();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  });
}
