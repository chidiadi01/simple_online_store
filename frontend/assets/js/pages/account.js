// ============================================================================
// pages/account.js — My Account page (profile, addresses, wishlist)
// ============================================================================
import { API_BASE }        from '../config.js';
import { ApiService }      from '../classes/ApiService.js';
import { AuthManager }     from '../classes/AuthManager.js';
import { CartManager }     from '../classes/CartManager.js';
import { AccountManager }  from '../classes/AccountManager.js';
import { esc, money, showAlert, clearAlert, showToast, requireAuth, initNavbar } from '../utils.js';

const api     = new ApiService(API_BASE);
const auth    = new AuthManager(api);
const cart    = new CartManager(api, auth);
const account = new AccountManager(api);

let addressModal;

$(async () => {
  const user = await requireAuth(auth);
  if (!user) return;

  await initNavbar(auth, cart);
  addressModal = new bootstrap.Modal('#addressModal');

  // Seed profile form
  $('#profile-first').val(user.firstName || '');
  $('#profile-last').val(user.lastName || '');
  $('#profile-display').val(user.displayName || '');
  $('#profile-avatar').val(user.avatarUrl || '');
  $('#profile-gender').val(user.gender || '');

  // Sidebar tab switching
  $('[data-tab]').on('click', async function (e) {
    e.preventDefault();
    $('[data-tab]').removeClass('active');
    $(this).addClass('active');
    $('.tab-panel').addClass('d-none');
    const tab = $(this).data('tab');
    $(`#tab-${tab}`).removeClass('d-none');
    if (tab === 'addresses') await loadAddresses();
    if (tab === 'wishlist')  await loadWishlist();
  });

  // Profile form submit
  $('#profile-form').on('submit', async (e) => {
    e.preventDefault();
    clearAlert('profile-alert');
    const $btn = $('#btn-save-profile').prop('disabled', true)
      .html('<span class="spinner-border spinner-border-sm me-1"></span>Saving…');
    try {
      const updatedUser = await auth.updateProfile({
        firstName:   $('#profile-first').val().trim(),
        lastName:    $('#profile-last').val().trim(),
        displayName: $('#profile-display').val().trim() || undefined,
        avatarUrl:   $('#profile-avatar').val().trim() || undefined,
        gender:      $('#profile-gender').val() || undefined,
      });
      showToast('Profile updated!', 'success');
      // Update navbar name
      const nameEl = document.getElementById('nav-user-name');
      if (nameEl) nameEl.textContent = updatedUser.displayName || updatedUser.firstName || updatedUser.email;
    } catch (err) {
      showAlert('profile-alert', err.message || 'Could not save profile.');
    } finally {
      $btn.prop('disabled', false).html('<i class="bi bi-save me-1"></i>Save Changes');
    }
  });

  // Add address button
  $('#btn-add-address').on('click', () => {
    openAddressModal(null);
  });

  // Save address button (in modal)
  $('#btn-save-address').on('click', async () => {
    clearAlert('address-modal-alert');
    const id      = $('#address-id').val();
    const data = {
      label:      $('#addr-label').val().trim() || undefined,
      name:       $('#addr-name').val().trim()  || undefined,
      line1:      $('#addr-line1').val().trim(),
      line2:      $('#addr-line2').val().trim() || undefined,
      city:       $('#addr-city').val().trim(),
      state:      $('#addr-state').val().trim() || undefined,
      postalCode: $('#addr-postal').val().trim() || undefined,
      country:    $('#addr-country').val().trim(),
      isDefault:  $('#addr-default').prop('checked'),
    };

    if (!data.line1 || !data.city || !data.country) {
      showAlert('address-modal-alert', 'Address Line 1, City, and Country are required.');
      return;
    }

    const $btn = $('#btn-save-address').prop('disabled', true).text('Saving…');
    try {
      if (id) {
        await account.updateAddress(id, data);
        showToast('Address updated!', 'success');
      } else {
        await account.createAddress(data);
        showToast('Address added!', 'success');
      }
      addressModal.hide();
      await loadAddresses();
    } catch (err) {
      showAlert('address-modal-alert', err.message || 'Could not save address.');
    } finally {
      $btn.prop('disabled', false).text('Save Address');
    }
  });

  // Delegated events for address list
  $(document).on('click', '.btn-edit-address', function () {
    const data = $(this).closest('[data-address]').data('address');
    if (data) openAddressModal(data);
  });

  $(document).on('click', '.btn-delete-address', async function () {
    const id = $(this).data('id');
    if (!confirm('Delete this address?')) return;
    try {
      await account.deleteAddress(id);
      showToast('Address deleted.', 'success');
      await loadAddresses();
    } catch (err) {
      showToast(err.message || 'Could not delete.', 'danger');
    }
  });

  $(document).on('click', '.btn-set-default', async function () {
    const id = $(this).data('id');
    try {
      await account.updateAddress(id, { isDefault: true });
      showToast('Default address updated.', 'success');
      await loadAddresses();
    } catch (err) {
      showToast(err.message || 'Could not update.', 'danger');
    }
  });

  // Wishlist: remove + add to cart
  $(document).on('click', '.btn-remove-wishlist', async function () {
    const productId = $(this).data('id');
    try {
      await account.removeFromWishlist(productId);
      $(this).closest('.col').remove();
      showToast('Removed from wishlist.', 'success');
    } catch (err) {
      showToast(err.message || 'Could not remove.', 'danger');
    }
  });

  $(document).on('click', '.btn-wishlist-add-cart', async function () {
    if (!auth.isAuthenticated()) { showToast('Please log in.', 'warning'); return; }
    try {
      await cart.add($(this).data('id'), 1);
      $('#cart-badge').text(cart.getItemCount());
      showToast('Added to cart!', 'success');
    } catch (err) {
      showToast(err.message || 'Could not add to cart.', 'danger');
    }
  });
});

function openAddressModal(address) {
  clearAlert('address-modal-alert');
  if (address) {
    $('#addressModalLabel').text('Edit Address');
    $('#address-id').val(address.id);
    $('#addr-label').val(address.label || '');
    $('#addr-name').val(address.name || '');
    $('#addr-line1').val(address.line1 || '');
    $('#addr-line2').val(address.line2 || '');
    $('#addr-city').val(address.city || '');
    $('#addr-state').val(address.state || '');
    $('#addr-postal').val(address.postal_code || '');
    $('#addr-country').val(address.country || '');
    $('#addr-default').prop('checked', !!address.is_default);
  } else {
    $('#addressModalLabel').text('Add Address');
    $('#address-form')[0].reset();
    $('#address-id').val('');
  }
  addressModal.show();
}

async function loadAddresses() {
  $('#addresses-list').html('<div class="text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></div>');
  try {
    const { addresses } = await account.fetchAddresses();
    if (!addresses.length) {
      $('#addresses-list').html('<p class="text-muted text-center py-3">No addresses saved yet.</p>');
      return;
    }
    const html = addresses.map(a => `
      <div class="d-flex justify-content-between align-items-start border-bottom py-3" data-address='${JSON.stringify(a)}'>
        <div>
          <div class="fw-semibold">${esc(a.label || 'Address')} ${a.is_default ? '<span class="badge bg-primary ms-1 small">Default</span>' : ''}</div>
          ${a.name ? `<div class="small">${esc(a.name)}</div>` : ''}
          <div class="small text-muted">${esc(a.line1)}${a.line2 ? ', ' + esc(a.line2) : ''}, ${esc(a.city)}, ${esc(a.country)}</div>
        </div>
        <div class="d-flex gap-1 ms-2 flex-shrink-0">
          ${!a.is_default ? `<button class="btn btn-outline-secondary btn-sm btn-set-default" data-id="${esc(a.id)}" title="Set default"><i class="bi bi-star"></i></button>` : ''}
          <button class="btn btn-outline-secondary btn-sm btn-edit-address" title="Edit"><i class="bi bi-pencil"></i></button>
          <button class="btn btn-outline-danger btn-sm btn-delete-address" data-id="${esc(a.id)}" title="Delete"><i class="bi bi-trash"></i></button>
        </div>
      </div>`).join('');
    $('#addresses-list').html(html);
  } catch (err) {
    $('#addresses-list').html(`<div class="alert alert-danger small">Could not load addresses: ${esc(err.message)}</div>`);
  }
}

async function loadWishlist() {
  $('#wishlist-grid').html('<div class="col-12 text-center py-4"><div class="spinner-border spinner-border-sm text-primary"></div></div>');
  try {
    const { wishlist } = await account.fetchWishlist();
    if (!wishlist.length) {
      $('#wishlist-grid').html('<div class="col-12 text-center py-4 text-muted"><i class="bi bi-heart fs-1 d-block mb-2"></i>Your wishlist is empty.</div>');
      return;
    }
    const html = wishlist.map(w => `
      <div class="col">
        <div class="card h-100 border-0 shadow-sm product-card">
          <a href="product.html?id=${esc(w.product_id)}" class="text-decoration-none">
            <div class="product-img-placeholder" style="height:120px"><i class="bi bi-image fs-2"></i></div>
          </a>
          <div class="card-body p-2">
            <a href="product.html?id=${esc(w.product_id)}" class="text-decoration-none text-dark">
              <h6 class="card-title small fw-semibold mb-1">${esc(w.name)}</h6>
            </a>
            <div class="fw-bold text-primary small mb-2">${money(w.price)}</div>
            <div class="d-flex gap-1">
              <button class="btn btn-sm btn-primary flex-grow-1 btn-wishlist-add-cart" data-id="${esc(w.product_id)}">
                <i class="bi bi-cart-plus me-1"></i>Add
              </button>
              <button class="btn btn-sm btn-outline-danger btn-remove-wishlist" data-id="${esc(w.product_id)}" title="Remove">
                <i class="bi bi-heart-fill"></i>
              </button>
            </div>
          </div>
        </div>
      </div>`).join('');
    $('#wishlist-grid').html(html);
  } catch (err) {
    $('#wishlist-grid').html(`<div class="col-12"><div class="alert alert-danger small">Could not load wishlist.</div></div>`);
  }
}
