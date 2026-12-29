{{-- Shared public navigation for the landing page and auth screens --}}
<header class="site-header {{ $navVariant ?? '' }}">
  <nav class="site-nav" aria-label="Primary navigation">
    <a href="/" class="site-brand" aria-label="E-School Zambia home">
      <img src="{{ asset('images/logo_school.png') }}" alt="" />
      <span class="site-brand__text"><strong>E-School</strong><small>Zambia</small></span>
    </a>

    <button class="site-menu-btn" type="button" aria-controls="siteNavLinks" aria-expanded="false" aria-label="Open menu">
      <span></span><span></span>
    </button>

    <div class="site-nav-links" id="siteNavLinks">
      <a href="/">Home</a>
      <a href="/contact">Contact</a>
      <a href="/parent/search">Parent Portal</a>
      <button type="button" class="site-nav-theme" data-theme-toggle onclick="toggleTheme()" aria-label="Switch colour theme" title="Switch colour theme"><i class="fas fa-moon" data-theme-icon aria-hidden="true"></i></button>
      <a href="/login" class="site-nav-cta">Staff Login</a>
    </div>
  </nav>
  <button class="site-nav-backdrop" type="button" tabindex="-1" aria-label="Close menu"></button>
</header>

<script>
(function () {
  var header = document.currentScript.previousElementSibling;
  var btn = header.querySelector('.site-menu-btn');
  var backdrop = header.querySelector('.site-nav-backdrop');
  function setOpen(open) {
    header.classList.toggle('nav-open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    btn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    document.body.style.overflow = open ? 'hidden' : '';
  }
  btn.addEventListener('click', function () { setOpen(!header.classList.contains('nav-open')); });
  backdrop.addEventListener('click', function () { setOpen(false); });
  header.querySelectorAll('.site-nav-links a').forEach(function (a) {
    a.addEventListener('click', function () { setOpen(false); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && header.classList.contains('nav-open')) setOpen(false);
  });
})();
</script>
