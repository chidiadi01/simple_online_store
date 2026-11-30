// ============================================================================
// pages/admin.js — Admin Dashboard
// ============================================================================
import { API_BASE } from '../config.js';
import { ApiService } from '../classes/ApiService.js';
import { AuthManager } from '../classes/AuthManager.js';
import { CartManager } from '../classes/CartManager.js';
import { ProductCatalog } from '../classes/ProductCatalog.js';
import { AdminManager } from '../classes/AdminManager.js';
import { esc, money, statusBadge, showAlert, clearAlert, showToast, requireAdmin, toSlug } from '../utils.js';

const api = new ApiService(API_BASE);
const auth = new AuthManager(api);
const cart = new CartManager(api, auth);
const catalog = new ProductCatalog(api);
const admin = new AdminManager(api);

let productModal, categoryModal, imagesModal;
let categories = [];

$(async () => {
  const user = await requireAdmin(auth);
  if (!user) return;

  // Update admin navbar name
  const nameEl = document.getElementById('nav-user-name');
  if (nameEl) nameEl.textContent = user.displayName || user.firstName || 'Admin';

  // Logout
  document.getElementById('btn-logout')?.addEventListener('click', async (e) => {
    e.preventDefault();
    await auth.logout();
    window.location.href = 'index.html';
  });

  productModal = new bootstrap.Modal('#productModal');
  categoryModal = new bootstrap.Modal('#categoryModal');
  imagesModal = new bootstrap.Modal('#imagesModal');

  // Load categories globally (used by product form)
  try {
    categories = await catalog.fetchCategories();
  } catch (e) { /* non-critical */ }

  // Sidebar tab switching
  $('[data-admin-tab]').on('click', async function (e) {
    e.preventDefault();
    $('[data-admin-tab]').removeClass('active');
    $(this).addClass('active');
    const tab = $(this).data('admin-tab');
    await loadTab(tab);
  });

  // Auto-slug from product name
  $(document).on('input', '#p-name', function () {
    $('#p-slug').val(toSlug($(this).val()));
  });
  $(document).on('input', '#cat-name', function () {
    $('#cat-slug').val(toSlug($(this).val()));
  });

  // Initial load
  await loadTab('dashboard');
});

async function loadTab(tab) {
  $('#admin-content').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>');
  switch (tab) {
    case 'dashboard': await renderDashboard(); break;
    case 'products': await renderProducts(); break;
    case 'categories': await renderCategories(); break;
    case 'orders': await renderOrders(); break;
    case 'users': await renderUsers(); break;
  }
}

// ---- Dashboard ----
async function renderDashboard() {
  try {
    const stats = await admin.fetchStats();
    const orderStats = stats.orders || [];
    const statCards = orderStats.map(o => `
      <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm text-center p-3">
          <div class="display-6 fw-bold">${o.cnt}</div>
          <div>${statusBadge(o.status)}</div>
          <div class="small text-muted mt-1">${money(o.total)}</div>
        </div>
      </div>`).join('');

    $('#admin-content').html(`
      <h5 class="fw-bold mb-4"><i class="bi bi-speedometer2 me-2"></i>Dashboard</h5>
      <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
          <div class="card border-0 shadow-sm text-center p-3 bg-primary text-white">
            <div class="display-6 fw-bold">${stats.total_products}</div>
            <div class="small">Total Products</div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="card border-0 shadow-sm text-center p-3 bg-warning">
            <div class="display-6 fw-bold">${stats.low_stock}</div>
            <div class="small">Low Stock (&le;5)</div>
          </div>
        </div>
        ${statCards}
      </div>
      <div class="row g-3">
        <div class="col-md-4">
          <a href="#" class="card border-0 shadow-sm p-3 text-decoration-none text-dark d-block" data-admin-tab="products">
            <i class="bi bi-box-seam fs-3 text-primary"></i>
            <div class="fw-semibold mt-2">Manage Products</div>
          </a>
        </div>
        <div class="col-md-4">
          <a href="#" class="card border-0 shadow-sm p-3 text-decoration-none text-dark d-block" data-admin-tab="orders">
            <i class="bi bi-bag-check fs-3 text-success"></i>
            <div class="fw-semibold mt-2">Manage Orders</div>
          </a>
        </div>
        <div class="col-md-4">
          <a href="#" class="card border-0 shadow-sm p-3 text-decoration-none text-dark d-block" data-admin-tab="categories">
            <i class="bi bi-tags fs-3 text-warning"></i>
            <div class="fw-semibold mt-2">Manage Categories</div>
          </a>
        </div>
      </div>`);

    // Re-bind quick links
    $('#admin-content').off();
    $('#admin-content').on('click', '[data-admin-tab]', async function (e) {
      e.preventDefault();
      $('[data-admin-tab]').removeClass('active');
      $(`[data-admin-tab="${$(this).data('admin-tab')}"]`).first().addClass('active');
      await loadTab($(this).data('admin-tab'));
    });
  } catch (err) {
    $('#admin-content').html(`<div class="alert alert-danger">Could not load stats: ${esc(err.message)}</div>`);
  }
}

// ---- Products ----
async function renderProducts(page = 1) {
  try {
    const res = await catalog.fetchProducts({ page, limit: 20, sort: 'created_at', dir: 'DESC' });
    const catFlat = ProductCatalog.flattenCategories(categories);
    const catMap = Object.fromEntries(catFlat.map(c => [c.id, c.name]));

    const rows = res.products.map(p => `
      <tr>
        <td><strong>${esc(p.name)}</strong><br><small class="text-muted">${esc(p.slug)}</small></td>
        <td>${esc(catMap[p.category_id] || '—')}</td>
        <td>${money(p.price)}</td>
        <td>
          <div class="input-group input-group-sm" style="max-width:110px">
            <input type="number" class="form-control stock-input" data-id="${esc(p.id)}" value="${p.stock}" min="0" style="max-width:60px">
            <button class="btn btn-outline-secondary btn-save-stock" data-id="${esc(p.id)}" title="Save stock"><i class="bi bi-check2"></i></button>
          </div>
        </td>
        <td>${p.active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Hidden</span>'}</td>
        <td>
          <div class="d-flex gap-1">
            <button class="btn btn-sm btn-outline-primary btn-edit-product" data-product='${JSON.stringify(p)}' title="Edit"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-secondary btn-manage-images" data-id="${esc(p.id)}" title="Images"><i class="bi bi-images"></i></button>
            <button class="btn btn-sm btn-outline-danger btn-delete-product" data-id="${esc(p.id)}" title="Delete"><i class="bi bi-trash"></i></button>
          </div>
        </td>
      </tr>`).join('');

    $('#admin-content').html(`
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-box-seam me-2"></i>Products</h5>
        <button class="btn btn-primary btn-sm" id="btn-add-product"><i class="bi bi-plus me-1"></i>Add Product</button>
      </div>
      <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr><th>Name</th><th>Category</th><th>Price</th><th style="width:130px">Stock</th><th>Status</th><th>Actions</th></tr>
              </thead>
              <tbody>${rows || '<tr><td colspan="6" class="text-center text-muted py-4">No products found.</td></tr>'}</tbody>
            </table>
          </div>
        </div>
      </div>`);

    // Add product
    $('#admin-content').off();
    $('#admin-content').on('click', '#btn-add-product', () => openProductModal(null, catFlat));

    // Edit
    $('#admin-content').on('click', '.btn-edit-product', function () {
      const p = $(this).data('product');
      if (p) openProductModal(p, catFlat);
    });

    // Images
    $('#admin-content').on('click', '.btn-manage-images', function () {
      const id = $(this).data('id');
      clearAlert('images-modal-alert');
      $('#images-product-id').val(id);
      $('#img-url').val(''); $('#img-alt').val(''); $('#img-sort').val(0);
      imagesModal.show();
    });

    // Save stock
    $('#admin-content').on('click', '.btn-save-stock', async function () {
      const id = $(this).data('id');
      const stock = Number($(this).closest('.input-group').find('.stock-input').val());
      try {
        await admin.updateStock(id, stock);
        showToast('Stock updated!', 'success');
      } catch (err) { showToast(err.message || 'Could not update stock.', 'danger'); }
    });

    // Delete product
    $('#admin-content').on('click', '.btn-delete-product', async function () {
      if (!confirm('Delete this product? This cannot be undone.')) return;
      try {
        await admin.deleteProduct($(this).data('id'));
        showToast('Product deleted.', 'success');
        await renderProducts(page);
      } catch (err) { showToast(err.message || 'Could not delete.', 'danger'); }
    });

    // Save image
    $('#btn-add-image').off('click').on('click', async () => {
      const url = $('#img-url').val().trim();
      if (!url) { showAlert('images-modal-alert', 'Image URL is required.'); return; }
      try {
        await admin.addProductImage($('#images-product-id').val(), {
          url,
          altText: $('#img-alt').val().trim() || undefined,
          sortOrder: Number($('#img-sort').val()) || 0,
        });
        showToast('Image added!', 'success');
        $('#img-url').val(''); $('#img-alt').val(''); $('#img-sort').val(0);
      } catch (err) { showAlert('images-modal-alert', err.message || 'Could not add image.'); }
    });

    // Save product
    $('#btn-save-product').off('click').on('click', async () => {
      clearAlert('product-modal-alert');
      const id = $('#product-id').val();
      const price = parseFloat($('#p-price').val());
      if (!$('#p-name').val().trim() || !$('#p-slug').val().trim() || isNaN(price)) {
        showAlert('product-modal-alert', 'Name, slug, and price are required.');
        return;
      }
      const $btn = $('#btn-save-product').prop('disabled', true).text('Saving…');
      try {
        if (id) {
          await admin.updateProduct(id, {
            name: $('#p-name').val().trim(),
            slug: $('#p-slug').val().trim(),
            category_id: $('#p-category').val() || undefined,
            description: $('#p-desc').val().trim() || undefined,
            price: Math.round(price * 100),
            stock: Number($('#p-stock').val()) || 0,
            active: $('#p-active').prop('checked') ? 1 : 0,
          });
          showToast('Product updated!', 'success');
        } else {
          await admin.createProduct({
            name: $('#p-name').val().trim(),
            slug: $('#p-slug').val().trim(),
            categoryId: $('#p-category').val() || undefined,
            description: $('#p-desc').val().trim() || undefined,
            price: Math.round(price * 100),
            stock: Number($('#p-stock').val()) || 0,
          });
          showToast('Product created!', 'success');
        }
        productModal.hide();
        await renderProducts(page);
      } catch (err) {
        showAlert('product-modal-alert', err.message || 'Could not save product.');
      } finally { $btn.prop('disabled', false).text('Save Product'); }
    });

  } catch (err) {
    $('#admin-content').html(`<div class="alert alert-danger">Could not load products: ${esc(err.message)}</div>`);
  }
}

function openProductModal(product, catFlat) {
  clearAlert('product-modal-alert');
  const catOptions = '<option value="">No category</option>' +
    catFlat.map(c => `<option value="${esc(c.id)}">${esc(c.name)}</option>`).join('');
  $('#p-category').html(catOptions);

  if (product) {
    $('#productModalTitle').text('Edit Product');
    $('#product-id').val(product.id);
    $('#p-name').val(product.name);
    $('#p-slug').val(product.slug);
    $('#p-category').val(product.category_id || '');
    $('#p-price').val((product.price / 100).toFixed(2));
    $('#p-stock').val(product.stock);
    $('#p-desc').val(product.description || '');
    $('#p-active').prop('checked', !!product.active);
  } else {
    $('#productModalTitle').text('Add Product');
    $('#product-form')[0].reset();
    $('#product-id').val('');
    $('#p-active').prop('checked', true);
  }
  productModal.show();
}

// ---- Categories ----
async function renderCategories() {
  try {
    const cats = await catalog.fetchCategories();
    const catFlat = ProductCatalog.flattenCategories(cats);
    const catMap = Object.fromEntries(catFlat.map(c => [c.id, c.name]));

    const rows = catFlat.map(c => {
      const indent = c.parent_id ? '&nbsp;&nbsp;&nbsp;↳ ' : '';
      return `<tr>
        <td>${indent}<strong>${esc(c.name)}</strong></td>
        <td><code class="small">${esc(c.slug)}</code></td>
        <td>${esc(catMap[c.parent_id] || '—')}</td>
        <td>${esc(c.gender || 'unisex')}</td>
        <td>${c.sort_order}</td>
        <td>
          <div class="d-flex gap-1">
            <button class="btn btn-sm btn-outline-primary btn-edit-cat" data-cat='${JSON.stringify(c)}' title="Edit"><i class="bi bi-pencil"></i></button>
            <button class="btn btn-sm btn-outline-danger btn-delete-cat" data-id="${esc(c.id)}" title="Delete"><i class="bi bi-trash"></i></button>
          </div>
        </td>
      </tr>`;
    }).join('');

    $('#admin-content').html(`
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-tags me-2"></i>Categories</h5>
        <button class="btn btn-primary btn-sm" id="btn-add-cat"><i class="bi bi-plus me-1"></i>Add Category</button>
      </div>
      <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr><th>Name</th><th>Slug</th><th>Parent</th><th>Gender</th><th>Order</th><th>Actions</th></tr>
              </thead>
              <tbody>${rows || '<tr><td colspan="6" class="text-center text-muted py-4">No categories yet.</td></tr>'}</tbody>
            </table>
          </div>
        </div>
      </div>`);

    // Add category
    $('#admin-content').off();
    $('#admin-content').on('click', '#btn-add-cat', () => openCategoryModal(null, catFlat));

    // Edit
    $('#admin-content').on('click', '.btn-edit-cat', function () {
      const c = $(this).data('cat');
      if (c) openCategoryModal(c, catFlat);
    });

    // Delete
    $('#admin-content').on('click', '.btn-delete-cat', async function () {
      if (!confirm('Delete this category?')) return;
      try {
        await admin.deleteCategory($(this).data('id'));
        showToast('Category deleted.', 'success');
        await renderCategories();
      } catch (err) { showToast(err.message || 'Could not delete — may have products.', 'danger'); }
    });

    // Save category
    $('#btn-save-category').off('click').on('click', async () => {
      clearAlert('category-modal-alert');
      const id = $('#cat-id').val();
      const name = $('#cat-name').val().trim();
      const slug = $('#cat-slug').val().trim();
      if (!name || !slug) { showAlert('category-modal-alert', 'Name and slug are required.'); return; }
      const data = {
        name, slug,
        parentId: $('#cat-parent').val() || undefined,
        sortOrder: Number($('#cat-sort').val()) || 0,
        gender: $('#cat-gender').val(),
      };
      const $btn = $('#btn-save-category').prop('disabled', true).text('Saving…');
      try {
        if (id) { await admin.updateCategory(id, data); showToast('Category updated!', 'success'); }
        else { await admin.createCategory(data); showToast('Category created!', 'success'); }
        categoryModal.hide();
        await renderCategories();
      } catch (err) {
        showAlert('category-modal-alert', err.message || 'Could not save.');
      } finally { $btn.prop('disabled', false).text('Save Category'); }
    });

  } catch (err) {
    $('#admin-content').html(`<div class="alert alert-danger">Could not load categories: ${esc(err.message)}</div>`);
  }
}

function openCategoryModal(cat, catFlat) {
  clearAlert('category-modal-alert');
  const parentOptions = '<option value="">No parent (top-level)</option>' +
    catFlat.map(c => `<option value="${esc(c.id)}">${esc(c.name)}</option>`).join('');
  $('#cat-parent').html(parentOptions);
  if (cat) {
    $('#categoryModalTitle').text('Edit Category');
    $('#cat-id').val(cat.id);
    $('#cat-name').val(cat.name);
    $('#cat-slug').val(cat.slug);
    $('#cat-parent').val(cat.parent_id || '');
    $('#cat-sort').val(cat.sort_order || 0);
    $('#cat-gender').val(cat.gender || 'unisex');
  } else {
    $('#categoryModalTitle').text('Add Category');
    $('#category-form')[0].reset();
    $('#cat-id').val('');
  }
  categoryModal.show();
}

// ---- Orders ----
async function renderOrders(statusFilter = '', page = 1) {
  try {
    const offset = (page - 1) * 25;
    const data = await admin.fetchAdminOrders({ status: statusFilter || undefined, limit: 25, offset });
    const list = data.orders || [];

    const statusButtons = ['', 'pending', 'paid', 'shipped', 'delivered', 'cancelled', 'refunded']
      .map(s => `<button class="btn btn-sm ${!s && !statusFilter ? 'btn-primary' : s === statusFilter ? 'btn-primary' : 'btn-outline-secondary'} order-status-filter" data-status="${s}">${s || 'All'}</button>`)
      .join('');

    const rows = list.map(o => {
      const shortId = o.id.substring(0, 8).toUpperCase();
      const date = new Date(o.created_at + ' UTC').toLocaleDateString('en-NG', { dateStyle: 'short' });
      const statusOpts = ['pending', 'paid', 'shipped', 'delivered', 'cancelled', 'refunded']
        .map(s => `<option value="${s}" ${s === o.status ? 'selected' : ''}>${s}</option>`).join('');
      return `<tr>
        <td><a href="order.html?id=${esc(o.id)}" class="fw-semibold text-decoration-none">#${esc(shortId)}</a></td>
        <td class="text-muted small">${esc(date)}</td>
        <td>${statusBadge(o.status)}</td>
        <td>${money(o.total)}</td>
        <td>
          <select class="form-select form-select-sm order-status-select" data-id="${esc(o.id)}" style="max-width:130px">${statusOpts}</select>
        </td>
        <td>
          ${o.status === 'paid' ? `<button class="btn btn-sm btn-outline-warning btn-refund" data-id="${esc(o.id)}" title="Refund"><i class="bi bi-arrow-counterclockwise"></i> Refund</button>` : ''}
        </td>
      </tr>`;
    }).join('');

    $('#admin-content').html(`
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-bag-check me-2"></i>Orders</h5>
      </div>
      <div class="btn-group mb-3 flex-wrap gap-1">${statusButtons}</div>
      <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr><th>Order</th><th>Date</th><th>Status</th><th>Total</th><th>Change Status</th><th>Actions</th></tr>
              </thead>
              <tbody>${rows || '<tr><td colspan="6" class="text-center text-muted py-4">No orders found.</td></tr>'}</tbody>
            </table>
          </div>
        </div>
      </div>`);

    // Filter by status
    $('#admin-content').off();
    $('#admin-content').on('click', '.order-status-filter', async function () {
      await renderOrders($(this).data('status'), 1);
    });

    // Status select change
    $('#admin-content').on('change', '.order-status-select', async function () {
      const id = $(this).data('id');
      const status = $(this).val();
      try {
        await admin.updateOrderStatus(id, status);
        showToast(`Order status updated to "${status}".`, 'success');
      } catch (err) {
        showToast(err.message || 'Could not update status.', 'danger');
        await renderOrders(statusFilter, page);
      }
    });

    // Refund
    $('#admin-content').on('click', '.btn-refund', async function () {
      if (!confirm('Mark this order as refunded? This records a local refund only — you must also process the refund in Paystack.')) return;
      try {
        await admin.refundOrder($(this).data('id'));
        showToast('Refund recorded.', 'success');
        await renderOrders(statusFilter, page);
      } catch (err) { showToast(err.message || 'Could not process refund.', 'danger'); }
    });

  } catch (err) {
    $('#admin-content').html(`<div class="alert alert-danger">Could not load orders: ${esc(err.message)}</div>`);
  }
}

// ---- Users ----
async function renderUsers(page = 1) {
  try {
    const offset = (page - 1) * 25;
    const data = await admin.fetchUsers({ limit: 25, offset });
    const list = data.users || [];

    const rows = list.map(u => {
      const name = esc(u.displayName || `${u.firstName} ${u.lastName}`.trim() || u.email);
      const date = new Date(u.createdAt + ' UTC').toLocaleDateString('en-NG', { dateStyle: 'short' });
      const roleOpts = ['user', 'admin'].map(r => `<option value="${r}" ${r === u.role ? 'selected' : ''}>${r}</option>`).join('');
      const statOpts = ['active', 'suspended'].map(s => `<option value="${s}" ${s === u.status ? 'selected' : ''}>${s}</option>`).join('');
      return `<tr>
        <td>${name}</td>
        <td class="small text-muted">${esc(u.email)}</td>
        <td>
          <select class="form-select form-select-sm user-role-select" data-id="${esc(u.id)}" style="max-width:100px">${roleOpts}</select>
        </td>
        <td>
          <select class="form-select form-select-sm user-status-select" data-id="${esc(u.id)}" style="max-width:120px">${statOpts}</select>
        </td>
        <td class="small text-muted">${esc(date)}</td>
      </tr>`;
    }).join('');

    $('#admin-content').html(`
      <h5 class="fw-bold mb-3"><i class="bi bi-people me-2"></i>Users</h5>
      <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table align-middle mb-0">
              <thead class="table-light">
                <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th></tr>
              </thead>
              <tbody>${rows || '<tr><td colspan="5" class="text-center text-muted py-4">No users found.</td></tr>'}</tbody>
            </table>
          </div>
        </div>
      </div>`);

    $('#admin-content').off();
    $('#admin-content').on('change', '.user-role-select', async function () {
      try {
        await admin.updateUser($(this).data('id'), { role: $(this).val() });
        showToast('Role updated.', 'success');
      } catch (err) { showToast(err.message || 'Could not update role.', 'danger'); await renderUsers(page); }
    });

    $('#admin-content').on('change', '.user-status-select', async function () {
      try {
        await admin.updateUser($(this).data('id'), { status: $(this).val() });
        showToast('Status updated.', 'success');
      } catch (err) { showToast(err.message || 'Could not update status.', 'danger'); await renderUsers(page); }
    });

  } catch (err) {
    $('#admin-content').html(`<div class="alert alert-danger">Could not load users: ${esc(err.message)}</div>`);
  }
}
