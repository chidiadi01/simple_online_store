// ============================================================================
// AuthManager — login / register / logout / me / profile
// ============================================================================
export class AuthManager {
  constructor(api) {
    this.api = api;
    this.user = null;
  }

  async login(email, password) {
    const data = await this.api.post('/auth/login', { email, password });
    this.user = data.user || null;
    return this.user;
  }

  async register({ email, password, firstName, lastName, gender }) {
    const data = await this.api.post('/auth/register', {
      email,
      password,
      firstName,
      lastName,
      gender: gender || null,
    });
    this.user = data.user || null;
    return this.user;
  }

  async me() {
    const data = await this.api.get('/auth/me');
    this.user = data.user || null;
    return this.user;
  }

  async logout() {
    try { await this.api.post('/auth/logout'); } catch (e) { /* ignore */ }
    this.user = null;
  }

  /**
   * Update the current user's profile fields.
   * @param {{ firstName?, lastName?, displayName?, avatarUrl?, gender? }} data
   */
  async updateProfile(data) {
    const res = await this.api.patch('/account/profile', data);
    this.user = res.user || this.user;
    return this.user;
  }

  /**
   * Returns the URL to redirect the browser to for Google OAuth login.
   * @param {string} apiBase
   * @returns {string}
   */
  googleAuthUrl(apiBase) {
    return apiBase + '/auth/google';
  }

  isAuthenticated() { return !!this.user; }
  getUser()         { return this.user; }
}
