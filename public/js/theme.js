/* Global light/dark theme.
   - Applies the saved choice (localStorage 'e-school.theme') or the OS preference
     before first paint, then keeps every [data-theme-toggle] control in sync.
   - Pages that have no toggle control of their own get a small floating button. */
(function () {
  var KEY = 'e-school.theme';
  var root = document.documentElement;

  function stored() {
    try { var v = localStorage.getItem(KEY); return (v === 'dark' || v === 'light') ? v : null; } catch (e) { return null; }
  }
  function preferred() {
    var s = stored();
    if (s) return s;
    return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
  }
  function current() { return root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light'; }

  function syncControls(theme) {
    var dark = theme === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', dark ? 'true' : 'false');
      btn.setAttribute('title', dark ? 'Switch to light mode' : 'Switch to dark mode');
      btn.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
      var icon = btn.querySelector('[data-theme-icon]');
      if (icon) icon.textContent = dark ? '\u2600\uFE0F' : '\uD83C\uDF19';
    });
  }

  function apply(theme) {
    root.setAttribute('data-theme', theme);
    root.style.colorScheme = theme;
    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', theme === 'dark' ? '#0f172a' : '#0f5132');
    syncControls(theme);
  }

  window.toggleTheme = function () {
    var next = current() === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem(KEY, next); } catch (e) {}
    apply(next);
  };

  // Set before paint.
  apply(preferred());

  function injectFallbackToggle() {
    if (document.querySelector('[data-theme-toggle]')) return;
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'tt-theme-fab';
    btn.setAttribute('data-theme-toggle', '');
    btn.innerHTML = '<span data-theme-icon aria-hidden="true">\uD83C\uDF19</span>';
    btn.addEventListener('click', window.toggleTheme);
    document.body.appendChild(btn);
    syncControls(root.getAttribute('data-theme'));
  }

  document.addEventListener('DOMContentLoaded', function () {
    injectFallbackToggle();
    syncControls(root.getAttribute('data-theme'));
  });

  if (window.matchMedia) {
    var mq = window.matchMedia('(prefers-color-scheme: dark)');
    var onChange = function (e) { if (!stored()) apply(e.matches ? 'dark' : 'light'); };
    if (mq.addEventListener) mq.addEventListener('change', onChange);
    else if (mq.addListener) mq.addListener(onChange);
  }
})();
