<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>E-School Zambia — Mobile App</title>
  @include('partials.pwa-head')
  <link rel="stylesheet" href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}">
  <style>
<link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
<script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}"></script>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background: #f0f4f8;
      color: #111827;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .hero {
      background: linear-gradient(145deg, #0b3b24 0%, #0f5132 55%, #1e8449 100%);
      color: #ffffff;
      padding: calc(36px + env(safe-area-inset-top, 0px)) 24px 42px;
      border-bottom-left-radius: 28px;
      border-bottom-right-radius: 28px;
      text-align: center;
      box-shadow: 0 8px 24px rgba(15, 81, 50, 0.22);
    }
    .hero-logo {
      width: 76px;
      height: 76px;
      border-radius: 20px;
      background: #ffffff;
      padding: 8px;
      margin: 0 auto 14px;
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18);
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .hero-logo img {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
    }
    .hero h1 {
      font-size: 1.5rem;
      font-weight: 800;
      letter-spacing: -0.02em;
      margin-bottom: 6px;
    }
    .hero p {
      font-size: 0.92rem;
      color: rgba(255, 255, 255, 0.88);
      max-width: 320px;
      margin: 0 auto;
      line-height: 1.4;
    }
    .status-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      margin-top: 14px;
      padding: 5px 12px;
      border-radius: 999px;
      font-size: 12px;
      font-weight: 600;
      background: rgba(255, 255, 255, 0.16);
      color: #ecfdf5;
    }
    .status-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #4ade80;
    }
    body.is-offline .status-dot { background: #fbbf24; }
    .container {
      width: 100%;
      max-width: 460px;
      margin: -22px auto 0;
      padding: 0 18px calc(32px + env(safe-area-inset-bottom, 0px));
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 14px;
    }
    .role-card {
      background: #ffffff;
      border-radius: 18px;
      padding: 20px 18px;
      border: 1px solid #e5e7eb;
      box-shadow: 0 4px 14px rgba(15, 23, 42, 0.06);
      display: flex;
      align-items: center;
      gap: 16px;
      text-decoration: none;
      color: inherit;
      transition: transform 0.14s ease, box-shadow 0.14s ease;
    }
    .role-card:active {
      transform: scale(0.985);
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
    }
    .role-icon {
      width: 54px;
      height: 54px;
      border-radius: 14px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 22px;
      flex-shrink: 0;
    }
    .role-icon.parent {
      background: #ecfdf5;
      color: #0f5132;
    }
    .role-icon.staff {
      background: #eff6ff;
      color: #1d4ed8;
    }
    .role-body {
      flex: 1;
      min-width: 0;
    }
    .role-title {
      font-size: 1.05rem;
      font-weight: 700;
      color: #0f172a;
      margin-bottom: 3px;
    }
    .role-desc {
      font-size: 0.84rem;
      color: #64748b;
      line-height: 1.38;
    }
    .role-arrow {
      color: #94a3b8;
      font-size: 16px;
    }
    .security-note {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 14px;
      padding: 13px 15px;
      display: flex;
      align-items: flex-start;
      gap: 10px;
      font-size: 0.8rem;
      color: #475569;
      line-height: 1.45;
      margin-top: 4px;
    }
    .security-note i {
      color: #0f5132;
      margin-top: 2px;
      flex-shrink: 0;
    }
    .footer-links {
      margin-top: auto;
      padding-top: 18px;
      display: flex;
      justify-content: center;
      gap: 18px;
      flex-wrap: wrap;
      font-size: 0.84rem;
    }
    .footer-links a {
      color: #0f5132;
      font-weight: 600;
      text-decoration: none;
    }
  </style>
</head>
<body>
  <header class="hero">
    <div class="hero-logo">
      <img src="{{ asset('images/logo_school.png') }}" alt="E-School Zambia Logo">
    </div>
    <h1>E-School Zambia</h1>
    <p>One app for school staff &amp; parents — results, attendance, timetables &amp; secure fees.</p>
    <div class="status-pill" id="launcher-status-pill">
      <span class="status-dot"></span>
      <span id="launcher-status-text">Online</span>
    </div>
  </header>

  <main class="container">
    <a href="{{ route('parent.search.page') }}" class="role-card">
      <div class="role-icon parent">
        <i class="fas fa-user-friends"></i>
      </div>
      <div class="role-body">
        <div class="role-title">Parent Portal</div>
        <div class="role-desc">View child exam results, download report cards &amp; pay school fees with OTP security.</div>
      </div>
      <i class="fas fa-chevron-right role-arrow"></i>
    </a>

    <a href="{{ route('users.login') }}" class="role-card">
      <div class="role-icon staff">
        <i class="fas fa-chalkboard-teacher"></i>
      </div>
      <div class="role-body">
        <div class="role-title">Staff Login</div>
        <div class="role-desc">For School Admins, Teachers &amp; Secretaries — attendance, grades, timetables &amp; finance.</div>
      </div>
      <i class="fas fa-chevron-right role-arrow"></i>
    </a>

    <div class="security-note">
      <i class="fas fa-shield-alt"></i>
      <div>
        <strong>Offline &amp; Security:</strong> Previously opened timetables, classes, and results stay readable offline. Payments, receipts, and logins always require a live internet connection.
      </div>
    </div>

    <div class="footer-links">
      <a href="{{ route('users.create') }}"><i class="fas fa-school mr-1"></i> Register School</a>
      <a href="{{ route('privacy.policy') }}">Privacy Policy</a>
      <a href="{{ url('/') }}">Full Website</a>
    </div>
  </main>

  @include('partials.pwa-runtime')
  <script>
    (function () {
      function updatePill() {
        var el = document.getElementById('launcher-status-text');
        if (el) el.textContent = navigator.onLine ? 'Connected' : 'Offline Mode';
      }
      window.addEventListener('online', updatePill);
      window.addEventListener('offline', updatePill);
      updatePill();
    })();
  </script>
</body>
</html>
