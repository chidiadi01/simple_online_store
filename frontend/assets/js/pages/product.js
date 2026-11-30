// ============================================================================
// pages/product.js — Product detail page
// ============================================================================
import { API_BASE }        from '../config.js';
import { ApiService }      from '../classes/ApiService.js';
import { AuthManager }     from '../classes/AuthManager.js';
import { CartManager }     from '../classes/CartManager.js';
import { ProductCatalog }  from '../classes/ProductCatalog.js';
import { AccountManager }  from '../classes/AccountManager.js';
import { esc, money, showToast, showAlert, clearAlert, initNavbar } from '../utils.js';

const api     = new ApiService(API_BASE);
const auth    = new AuthManager(api);
const cart    = new CartManager(api, auth);
const catalog = new ProductCatalog(api);
const account = new AccountManager(api);

const params    = new URLSearchParams(location.search);
const productId = params.get('id');

let selectedRating = 0;

$(async () => {
  if (!productId) { window.location.href = 'products.html'; return; }

  await initNavbar(auth, cart);

  // Fetch product
  let product;
  try {
    product = await catalog.fetchProduct(productId);
  } catch (e) {
    $('#product-loading').addClass('d-none');
    $('#product-error').removeClass('d-none');
    return;
  }
  if (!product) {
    $('#product-loading').addClass('d-none');
    $('#product-error').removeClass('d-none');
    return;
  }

  renderProduct(product);
  $('#product-loading').addClass('d-none');
  $('#product-detail').removeClass('d-none');

  // Wire qty buttons
  $('#btn-qty-minus').on('click', () => {
    const v = Math.max(1, Number($('#detail-qty').val()) - 1);
    $('#detail-qty').val(v);
  });
  $('#btn-qty-plus').on('click', () => {
    const max = product.stock || 999;
    const v = Math.min(max, Number($('#detail-qty').val()) + 1);
    $('#detail-qty').val(v);
  });

  // Add to cart
  $('#btn-add-cart-detail').on('click', async () => {
    if (!auth.isAuthenticated()) { showToast('Please log in to add items to cart.', 'warning'); return; }
    const qty = Number($('#detail-qty').val()) || 1;
    const $btn = $('#btn-add-cart-detail').prop('disabled', true);
    try {
      await cart.add(productId, qty);
      $('#cart-badge').text(cart.getItemCount());
      showToast(`Added ${qty}× ${product.name} to cart!`, 'success');
    } catch (err) {
      showToast(err.message || 'Could not add to cart.', 'danger');
    } finally { $btn.prop('disabled', false); }
  });

  // Add to wishlist
  $('#btn-wishlist-detail').on('click', async () => {
    if (!auth.isAuthenticated()) { showToast('Please log in to use the wishlist.', 'warning'); return; }
    try {
      const res = await account.addToWishlist(productId);
      if (res.already) showToast('Already in your wishlist.', 'warning');
      else             showToast('Added to wishlist!', 'success');
      $('#btn-wishlist-detail').find('i').removeClass('bi-heart').addClass('bi-heart-fill text-danger');
    } catch (err) { showToast(err.message || 'Could not add.', 'danger'); }
  });

  // Tab switching
  $('#product-tabs').on('click', 'button[data-tab]', async function () {
    $('#product-tabs button').removeClass('active');
    $(this).addClass('active');
    const tab = $(this).data('tab');
    $('#tab-description, #tab-reviews').addClass('d-none');
    $(`#tab-${tab}`).removeClass('d-none');
    if (tab === 'reviews') await loadReviews();
  });

  // Star rating input
  $('#star-input .rating-star').on('click', function () {
    selectedRating = Number($(this).data('value'));
    $('#review-rating').val(selectedRating);
    $('#star-input .rating-star').each(function () {
      $(this).toggleClass('active', Number($(this).data('value')) <= selectedRating);
    });
  });

  // Review form submit
  $('#review-form').on('submit', async (e) => {
    e.preventDefault();
    clearAlert('review-alert');
    const rating = Number($('#review-rating').val());
    if (!rating) { showAlert('review-alert', 'Please select a rating.', 'warning'); return; }
    const $btn = $('#btn-submit-review').prop('disabled', true).text('Submitting…');
    try {
      await catalog.submitReview(productId, {
        rating,
        title: $('#review-title').val().trim() || undefined,
        body:  $('#review-body').val().trim()  || undefined,
      });
      showToast('Review submitted!', 'success');
      $('#review-form')[0].reset();
      selectedRating = 0;
      $('#star-input .rating-star').removeClass('active');
      $('#review-rating').val(0);
      await loadReviews();
    } catch (err) {
      showAlert('review-alert', err.message || 'Could not submit review.');
    } finally { $btn.prop('disabled', false).text('Submit Review'); }
  });
});

function renderProduct(p) {
  document.title = `${p.name} — Storefront`;
  $('#breadcrumb-name').text(p.name);
  $('#product-name').text(p.name);
  $('#product-price').html(`<span class="fs-3 fw-bold text-primary">${money(p.price)}</span>`);
  $('#product-description').text(p.description || 'No description available.');

  if (p.stock > 0) {
    const low = p.stock <= 5;
    $('#stock-indicator').html(`<span class="badge ${low ? 'bg-warning text-dark' : 'bg-success'}">
      <i class="bi bi-${low ? 'exclamation-triangle' : 'check-circle'} me-1"></i>
      ${low ? `Only ${p.stock} left` : `In Stock (${p.stock} available)`}
    </span>`);
    $('#btn-add-cart-detail').prop('disabled', false);
  } else {
    $('#stock-indicator').html('<span class="badge bg-danger"><i class="bi bi-x-circle me-1"></i>Out of Stock</span>');
    $('#btn-add-cart-detail').prop('disabled', true);
  }
  $('#detail-qty').attr('max', p.stock || 1);

  // Gallery
  const images = p.images || [];
  if (images.length > 0) {
    $('#main-image').attr('src', images[0].url).attr('alt', images[0].alt_text || p.name);
    if (images.length > 1) {
      const thumbsHtml = images.map((img, i) => `
        <div class="gallery-thumb ${i === 0 ? 'active' : ''}" style="width:64px;height:64px" data-src="${esc(img.url)}" data-alt="${esc(img.alt_text || p.name)}">
          <img src="${esc(img.url)}" alt="${esc(img.alt_text || p.name)}" style="width:64px;height:64px;object-fit:cover">
        </div>`).join('');
      $('#thumb-strip').html(thumbsHtml).on('click', '.gallery-thumb', function () {
        $('#thumb-strip .gallery-thumb').removeClass('active');
        $(this).addClass('active');
        $('#main-image').attr('src', $(this).data('src')).attr('alt', $(this).data('alt'));
      });
    }
  } else {
    $('#main-image').attr('src', '').parent().html('<div class="product-img-placeholder" style="height:300px"><i class="bi bi-image fs-1"></i></div>');
  }

  // Auth state for review section
  if (auth.isAuthenticated()) {
    $('#write-review-section').removeClass('d-none');
    $('#login-to-review').addClass('d-none');
  } else {
    $('#write-review-section').addClass('d-none');
    $('#login-to-review').removeClass('d-none');
  }
}

async function loadReviews() {
  $('#reviews-list').html('<div class="text-center py-3"><div class="spinner-border spinner-border-sm text-primary"></div></div>');
  try {
    const data = await catalog.fetchReviews(productId);
    const reviews = data.reviews || [];
    $('#review-count-badge').text(data.total || 0);
    if (!reviews.length) {
      $('#reviews-list').html('<p class="text-muted small">No reviews yet. Be the first!</p>');
      return;
    }
    $('#reviews-list').html(reviews.map(r => {
      const reviewer = r.user_name || r.user_email || 'Anonymous';
      const stars    = Array.from({ length: 5 }, (_, i) =>
        `<i class="bi ${i < r.rating ? 'bi-star-fill' : 'bi-star'} text-warning small"></i>`).join('');
      return `
        <div class="border-bottom pb-3 mb-3">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="d-flex gap-1 mb-1">${stars}</div>
              ${r.title ? `<strong class="d-block">${esc(r.title)}</strong>` : ''}
              <p class="text-muted small mb-1">${esc(r.body || '')}</p>
            </div>
            <span class="text-muted small ms-2 text-nowrap">${esc(reviewer)}</span>
          </div>
        </div>`;
    }).join(''));
  } catch (err) {
    $('#reviews-list').html('<div class="alert alert-warning small">Could not load reviews.</div>');
  }
}
