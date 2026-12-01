{{-- Connectivity Banner + PWA Service Worker Runtime --}}
<div id="eschool-offline-banner" role="status" aria-live="polite">
  <i class="fas fa-wifi" aria-hidden="true"></i>
  <span id="eschool-offline-text">Offline mode — viewing saved pages. Payments &amp; sign-in require internet.</span>
</div>

<script>
(function () {
  var banner = document.getElementById('eschool-offline-banner');
  var bannerText = document.getElementById('eschool-offline-text');
  var onlineToastTimer = null;

  function syncOnlineState(showBackOnlineToast) {
    if (!navigator.onLine) {
      document.body.classList.add('is-offline');
      if (banner) {
        banner.classList.remove('is-online-toast');
        banner.classList.add('is-visible');
        if (bannerText) {
          bannerText.textContent = 'Offline mode — viewing saved pages. Payments & changes require internet.';
        }
      }
      if (onlineToastTimer) clearTimeout(onlineToastTimer);
    } else {
      document.body.classList.remove('is-offline');
      if (banner) {
        if (showBackOnlineToast) {
          banner.classList.add('is-online-toast', 'is-visible');
          if (bannerText) bannerText.textContent = 'Back online — live data available.';
          onlineToastTimer = setTimeout(function () {
            banner.classList.remove('is-visible', 'is-online-toast');
          }, 2800);
        } else {
          banner.classList.remove('is-visible', 'is-online-toast');
        }
      }
    }
  }

  window.addEventListener('offline', function () { syncOnlineState(false); });
  window.addEventListener('online', function () { syncOnlineState(true); });
  syncOnlineState(false);

  // Auto-wrap bare .table elements so mobile screens never clip horizontally
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('table.table').forEach(function (tbl) {
      if (!tbl.closest('.table-responsive, .es-table-scroll')) {
        var wrap = document.createElement('div');
        wrap.className = 'es-table-scroll';
        tbl.parentNode.insertBefore(wrap, tbl);
        wrap.appendChild(tbl);
      }
    });
  });

  // Register Service Worker (Tier 1 network-only + Tier 2 offline read-only)
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js', { scope: '/' }).then(function (reg) {
        @if (session('clear_offline_cache'))
        // Logout / Parent Exit: immediately wipe all Tier 2 user-scoped caches
        var msg = { type: 'CLEAR_USER_CACHE' };
        if (navigator.serviceWorker.controller) {
          navigator.serviceWorker.controller.postMessage(msg);
        } else if (reg.active) {
          reg.active.postMessage(msg);
        }
        @endif
      }).catch(function () {
        // Non-HTTPS or blocked SW environment: fail silently, app works normally
      });
    });
  }
})();
</script>
