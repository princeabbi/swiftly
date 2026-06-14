// === API client ===
const API_BASE = window.SWIFTLY_API || 'http://localhost:8000';

const tokenKey = 'swiftly_token';
const userKey  = 'swiftly_user';

const Auth = {
  token: () => localStorage.getItem(tokenKey),
  user:  () => { try { return JSON.parse(localStorage.getItem(userKey)); } catch { return null; } },
  set: (token, user) => { localStorage.setItem(tokenKey, token); localStorage.setItem(userKey, JSON.stringify(user)); },
  clear: () => { localStorage.removeItem(tokenKey); localStorage.removeItem(userKey); },
  isLoggedIn: () => !!localStorage.getItem(tokenKey),
  guard: (allowedRoles) => {
    if (!Auth.isLoggedIn()) { location.href = '/pages/login.html'; return; }
    if (allowedRoles && !allowedRoles.includes(Auth.user()?.role)) {
      toast('Access denied', 'error');
      setTimeout(() => location.href = '/', 800);
    }
  },
};

async function api(path, opts = {}) {
  const headers = { 'Content-Type': 'application/json', ...(opts.headers || {}) };
  const token = Auth.token();
  if (token) headers.Authorization = `Bearer ${token}`;
  const res = await fetch(`${API_BASE}/api${path}`, {
    method: opts.method || 'GET',
    headers,
    body: opts.body ? JSON.stringify(opts.body) : undefined,
  });
  const json = await res.json().catch(() => ({}));
  if (!res.ok || json.success === false) {
    throw new Error(json.message || `Request failed (${res.status})`);
  }
  return json.data || json;
}

// === Toast ===
function toast(msg, kind = '') {
  let host = document.querySelector('.toast-host');
  if (!host) { host = document.createElement('div'); host.className = 'toast-host'; document.body.appendChild(host); }
  const el = document.createElement('div');
  el.className = `toast ${kind}`;
  el.textContent = msg;
  host.appendChild(el);
  setTimeout(() => { el.style.opacity = '0'; el.style.transition = 'opacity .3s'; setTimeout(() => el.remove(), 300); }, 3000);
}

// === Theme ===
(function initTheme() {
  const saved = localStorage.getItem('theme') || 'light';
  document.documentElement.dataset.theme = saved;
})();
function toggleTheme() {
  const next = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
  document.documentElement.dataset.theme = next;
  localStorage.setItem('theme', next);
}

// === Format helpers ===
const fmt = {
  money: (n) => `$${Number(n || 0).toFixed(2)}`,
  date:  (d) => d ? new Date(d.$date?.$numberLong ? +d.$date.$numberLong : d).toLocaleString() : '-',
  id:    (x) => typeof x === 'object' ? (x.$oid || x['$oid'] || '') : (x || ''),
};
