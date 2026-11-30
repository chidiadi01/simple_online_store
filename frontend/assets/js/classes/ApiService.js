// ============================================================================
// ApiService — all backend HTTP calls (uses jQuery.ajax)
// ============================================================================
export class ApiService {
  constructor(baseUrl) {
    this.baseUrl = baseUrl;
  }

  async request(path, method = 'GET', body) {
    try {
      const res = await $.ajax({
        url: this.baseUrl + path,
        method,
        contentType: 'application/json',
        data: body !== undefined ? JSON.stringify(body) : undefined,
        dataType: 'json',
        xhrFields: { withCredentials: true }, // send session cookies cross-origin
      });
      return res;
    } catch (err) {
      const status = err.status || 0;
      // Backend error key is 'error', not 'message'
      const msg =
        (err.responseJSON && (err.responseJSON.error || err.responseJSON.message)) ||
        err.statusText ||
        'Network error';
      const e = new Error(msg);
      e.status = status;
      e.responseJSON = err.responseJSON || null;
      throw e;
    }
  }

  get(path, params) {
    let url = path;
    if (params) {
      // Remove undefined/null/empty values to avoid ?key= noise in the URL
      const clean = {};
      for (const [k, v] of Object.entries(params)) {
        if (v !== undefined && v !== null && v !== '') clean[k] = v;
      }
      const qs = new URLSearchParams(clean).toString();
      if (qs) url += (url.includes('?') ? '&' : '?') + qs;
    }
    return this.request(url, 'GET');
  }

  post(path, body) { return this.request(path, 'POST', body); }
  patch(path, body) { return this.request(path, 'PATCH', body); }
  put(path, body)   { return this.request(path, 'PUT', body); }
  del(path)         { return this.request(path, 'DELETE'); }
}
