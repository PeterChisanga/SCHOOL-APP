/* E-School Zambia — Tier 1 (Strictly Online) & Tier 2 (Offline Read-Only) Service Worker */
const STATIC_CACHE = 'eschool-static-v2';
const USER_DATA_CACHE = 'eschool-pages-v1';

const PRECACHE_URLS = [
  '/app',
  '/offline',
  '/app/online-required',
  '/css/mobile-app.css',
  '/dist/css/adminlte.min.css',
  '/plugins/fontawesome-free/css/all.min.css',
  '/plugins/jquery/jquery.min.js',
  '/plugins/bootstrap/js/bootstrap.bundle.min.js',
  '/dist/js/adminlte.js',
  '/images/logo_school.png',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
];

// Tier 1: Strictly network-only paths (NEVER cached, NEVER served from cache)
const TIER1_STRICT_ONLINE_PATTERNS = [
  /^\/login(\/|$)/,
  /^\/logout(\/|$)/,
  /^\/users(\/|$)/,
  /^\/change-password(\/|$)/,
  /^\/payment(\/|$)/,
  /^\/payments(\/|$)/,
  /^\/parent\/otp(\/|$)/,
  /^\/parent\/search(\/|$)/,
  /^\/parent\/payments(\/|$)/,
  /^\/parent\/pay(\/|$)/,
  /^\/parent\/payment(\/|$)/,
  /^\/parent\/receipt(\/|$)/,
  /^\/parent\/logout(\/|$)/,
  /^\/admin\/payment-verification(\/|$)/,
  /^\/admin\/schools\/[^/]+\/payment-details(\/|$)/,
  /^\/expenses(\/|$)/,
  /^\/incomes(\/|$)/,
  /^\/fees(\/|$)/,
  /^\/subscription(\/|$)/,
  /^\/lenco(\/|$)/,
  /^\/tumeny(\/|$)/,
  /^\/results\/send-sms(\/|$)/,
  /^\/debug-sms(\/|$)/,
];

// Tier 2: Offline read-only allowlist (network-first, cached after authenticated visit)
const TIER2_OFFLINE_READ_PATTERNS = [
  /^\/$/,
  /^\/app$/,
  /^\/admin\/dashboard$/,
  /^\/secretary\/dashboard$/,
  /^\/teacher\/dashboard$/,
  /^\/pupils(\/[^/]+)?$/,
  /^\/parents(\/)?$/,
  /^\/classes(\/[^/]+)?$/,
  /^\/subjects(\/[^/]+)?$/,
  /^\/teachers(\/[^/]+)?$/,
  /^\/timetable(\/.*)?$/,
  /^\/teacher\/attendance(\/.*)?$/,
  /^\/admin\/attendance(\/.*)?$/,
  /^\/examResults(\/.*)?$/,
  /^\/assessments(\/[^/]+)?$/,
  /^\/parent\/results\/[^/]+$/,
];

const STATIC_EXT_RE = /\.(?:css|js|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|eot)$/i;

function isTier1(pathname) {
  return TIER1_STRICT_ONLINE_PATTERNS.some((re) => re.test(pathname));
}

function isTier2(pathname) {
  return TIER2_OFFLINE_READ_PATTERNS.some((re) => re.test(pathname));
}

function isLogoutPath(pathname) {
  return pathname === '/logout' || pathname === '/parent/logout';
}

function responseForbidsCaching(response) {
  if (!response || !response.ok) return true;
  const cc = (response.headers.get('Cache-Control') || '').toLowerCase();
  const policy = (response.headers.get('X-Offline-Policy') || '').toLowerCase();
  if (cc.includes('no-store') || policy === 'network-only') return true;
  // Never cache redirects to login/search under a protected Tier 2 URL
  if (response.redirected) {
    try {
      const finalPath = new URL(response.url).pathname;
      if (isTier1(finalPath)) return true;
    } catch (_) {
      return true;
    }
  }
  return false;
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE).then((cache) =>
      Promise.allSettled(
        PRECACHE_URLS.map((url) =>
          fetch(url, { credentials: 'same-origin' })
            .then((res) => (res && res.ok ? cache.put(url, res) : null))
            .catch(() => null)
        )
      )
    ).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  const keep = new Set([STATIC_CACHE, USER_DATA_CACHE]);
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => !keep.has(k)).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

// Wipe user-scoped Tier 2 cache on logout or parent exit
self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'CLEAR_USER_CACHE') {
    event.waitUntil(caches.delete(USER_DATA_CACHE));
  }
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);

  // Only handle same-origin requests
  if (url.origin !== self.location.origin) return;

  // Never intercept or cache mutations (POST, PUT, PATCH, DELETE)
  if (req.method !== 'GET') return;

  const pathname = url.pathname;

  // Defense-in-depth: wipe Tier 2 user cache immediately when hitting logout
  if (isLogoutPath(pathname)) {
    event.waitUntil(caches.delete(USER_DATA_CACHE));
  }

  // ── TIER 1: Strictly Online (Network-Only, 1 quick retry for transient blips)
  if (isTier1(pathname)) {
    const fetchNetworkOnly = () =>
      fetch(req).catch(() =>
        new Promise((resolve) => setTimeout(resolve, 350)).then(() => fetch(req))
      );

    event.respondWith(
      fetchNetworkOnly().catch(() => {
        if (req.mode === 'navigate') {
          return caches.match('/app/online-required').then(
            (cached) =>
              cached ||
              new Response(
                '<h1>Internet Required</h1><p>Payments and sign-in require a live connection.</p>',
                { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
              )
          );
        }
        return new Response(
          JSON.stringify({ error: 'Internet connection required for this action.' }),
          { status: 503, headers: { 'Content-Type': 'application/json' } }
        );
      })
    );
    return;
  }

  // ── Static Assets: Stale-While-Revalidate ───────────────────────────
  if (STATIC_EXT_RE.test(pathname)) {
    event.respondWith(
      caches.open(STATIC_CACHE).then((cache) =>
        cache.match(req).then((cached) => {
          const networkFetch = fetch(req)
            .then((res) => {
              if (res && res.ok && !responseForbidsCaching(res)) {
                cache.put(req, res.clone());
              }
              return res;
            })
            .catch(() => cached);
          return cached || networkFetch;
        })
      )
    );
    return;
  }

  // ── TIER 2: Offline Read-Only Pages (Network-First → Cache → /offline)
  if (req.mode === 'navigate' && isTier2(pathname)) {
    event.respondWith(
      fetch(req)
        .then((res) => {
          if (!responseForbidsCaching(res)) {
            const copy = res.clone();
            caches.open(USER_DATA_CACHE).then((cache) => cache.put(req, copy));
          }
          return res;
        })
        .catch(() =>
          caches.open(USER_DATA_CACHE)
            .then((cache) => cache.match(req))
            .then((cached) => cached || caches.match(req))
            .then((cached) => cached || caches.match('/offline'))
        )
    );
    return;
  }

  // ── All other GET navigations: network-first, branded /offline fallback
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match('/offline'))
    );
  }
});
