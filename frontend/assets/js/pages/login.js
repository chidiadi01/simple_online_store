// ============================================================================
// pages/login.js — Login page
// ============================================================================
import { API_BASE } from '../config.js';
import { ApiService }  from '../classes/ApiService.js';
import { AuthManager } from '../classes/AuthManager.js';
import { CartManager } from '../classes/CartManager.js';
import { showAlert, initNavbar } from '../utils.js';

const api  = new ApiService(API_BASE);
const auth = new AuthManager(api);
const cart = new CartManager(api, auth);

// ── Bind form handler IMMEDIATELY before any awaits (prevents native submit race).
$('#login-form').on('submit', handleLogin);

$(async () => {
  // If already authenticated, skip login page entirely
  try {
    const user = await auth.me();
    if (user) {
      const next = new URLSearchParams(location.search).get('next');
      window.location.href = next || 'index.html';
      return;
    }
  } catch (e) { /* not logged in — normal */ }

  await initNavbar(auth, cart);

  // Set Google auth link
  $('#btn-google-login').attr('href', auth.googleAuthUrl(API_BASE));

  // Password visibility toggle
  $(document).on('click', '.toggle-password', function () {
    const targetId = $(this).data('target');
    const input    = document.getElementById(targetId);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    $(this).find('i').toggleClass('bi-eye bi-eye-slash');
  });
});

async function handleLogin(e) {
  e.preventDefault();

  const email    = $('#login-email').val().trim();
  const password = $('#login-password').val();

  $('#login-alert').empty();

  if (!email)    { showAlert('login-alert', 'Email address is required.'); return; }
  if (!password) { showAlert('login-alert', 'Password is required.'); return; }

  const $btn = $('#btn-login');
  $btn.prop('disabled', true)
      .html('<span class="spinner-border spinner-border-sm me-2" role="status"></span>Logging in…');

  try {
    await auth.login(email, password);
    const next = new URLSearchParams(location.search).get('next');
    window.location.href = next || 'index.html';
  } catch (err) {
    showAlert('login-alert', err.message || 'Login failed. Please check your credentials.');
    $btn.prop('disabled', false)
        .html('<i class="bi bi-box-arrow-in-right me-1"></i>Log in');
  }
}
