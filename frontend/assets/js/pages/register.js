// ============================================================================
// pages/register.js — Registration page
// ============================================================================
import { API_BASE } from '../config.js';
import { ApiService } from '../classes/ApiService.js';
import { AuthManager } from '../classes/AuthManager.js';
import { CartManager } from '../classes/CartManager.js';
import { showAlert, initNavbar } from '../utils.js';

const api = new ApiService(API_BASE);
const auth = new AuthManager(api);
const cart = new CartManager(api, auth);

// ── Bind the form handler IMMEDIATELY (synchronously), before any awaits.
// If we waited until after auth.me() resolved, a fast user click could
// submit the native form and reload the page before the listener attached.
$('#register-form').on('submit', handleRegister);

$(async () => {
  // If already logged in, redirect — but do this AFTER the handler is bound
  try {
    const user = await auth.me();
    if (user) { window.location.href = 'index.html'; return; }
  } catch (e) { /* not logged in — normal, ignore */ }

  await initNavbar(auth, cart);

  // Set Google auth link
  $('#btn-google-login').attr('href', auth.googleAuthUrl(API_BASE));

  // Password visibility toggle
  $(document).on('click', '.toggle-password', function () {
    const targetId = $(this).data('target');
    const input = document.getElementById(targetId);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    $(this).find('i').toggleClass('bi-eye bi-eye-slash');
  });
});

async function handleRegister(e) {
  e.preventDefault();

  const firstName = $('#reg-first').val().trim();
  const lastName = $('#reg-last').val().trim();
  const email = $('#reg-email').val().trim();
  const password = $('#reg-password').val();
  const gender = $('#reg-gender').val() || null;

  // Clear any previous alert
  $('#register-alert').empty();

  if (!firstName) { showAlert('register-alert', 'First name is required.'); return; }
  if (!lastName) { showAlert('register-alert', 'Last name is required.'); return; }
  if (!email) { showAlert('register-alert', 'Email address is required.'); return; }
  if (!password) { showAlert('register-alert', 'Password is required.'); return; }
  if (password.length < 8) {
    showAlert('register-alert', 'Password must be at least 8 characters.');
    return;
  }

  const $btn = $('#btn-register');
  $btn.prop('disabled', true)
    .html('<span class="spinner-border spinner-border-sm me-2" role="status"></span>Creating account…');

  try {
    await auth.register({ email, password, firstName, lastName, gender });
    // Success — redirect to home
    window.location.href = 'index.html';
  } catch (err) {
    showAlert('register-alert', err.message || 'Registration failed. Please try again.');
    $btn.prop('disabled', false)
      .html('<i class="bi bi-person-check me-1"></i>Create account');
  }
}
