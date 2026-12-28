<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#0f5132">
  <title>{{ ($mode ?? 'offline') === 'online-required' ? 'Internet Required — E-School Zambia' : 'You Are Offline — E-School Zambia' }}</title>
  <style>
<link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
<script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}"></script>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      background: #f0f4f8;
      color: #0f172a;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px 18px;
    }
    .card {
      background: #ffffff;
      border-radius: 20px;
      max-width: 400px;
      width: 100%;
      padding: 32px 24px 26px;
      text-align: center;
      border: 1px solid #e5e7eb;
      box-shadow: 0 8px 28px rgba(15, 23, 42, 0.08);
    }
    .badge {
      width: 68px;
      height: 68px;
      border-radius: 20px;
      margin: 0 auto 18px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 30px;
    }
    .badge.offline { background: #fef3c7; color: #b45309; }
    .badge.secure  { background: #ecfdf5; color: #0f5132; }
    h1 {
      font-size: 1.3rem;
      font-weight: 800;
      margin-bottom: 10px;
      color: #0f172a;
    }
    p {
      font-size: 0.9rem;
      color: #475569;
      line-height: 1.5;
      margin-bottom: 22px;
    }
    .actions {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .btn {
      display: block;
      width: 100%;
      padding: 13px 16px;
      border-radius: 12px;
      font-size: 0.95rem;
      font-weight: 700;
      text-decoration: none;
      border: none;
      cursor: pointer;
    }
    .btn-primary {
      background: linear-gradient(135deg, #0f5132, #1e8449);
      color: #ffffff;
    }
    .btn-secondary {
      background: #f1f5f9;
      color: #334155;
    }
    .hint {
      margin-top: 16px;
      font-size: 0.78rem;
      color: #64748b;
    }
  </style>
</head>
<body>
  <div class="card">
    @if (($mode ?? 'offline') === 'online-required')
      <div class="badge secure" aria-hidden="true">&#128274;</div>
      <h1>Internet Required</h1>
      <p>
        For your security, school fee payments, receipts, financial records, and account sign-in
        only work with a live internet connection and are never stored offline.
      </p>
    @else
      <div class="badge offline" aria-hidden="true">&#128225;</div>
      <h1>You&rsquo;re Offline</h1>
      <p>
        This page hasn&rsquo;t been saved on your phone yet. Connect to mobile data or Wi-Fi to load it,
        or go back to previously opened timetables, attendance views, and report cards.
      </p>
    @endif

    <div class="actions">
      <button type="button" class="btn btn-primary" onclick="window.location.reload()">Try Again</button>
      <button type="button" class="btn btn-secondary" onclick="history.length > 1 ? history.back() : (window.location.href='/app')">Go Back</button>
    </div>

    <div class="hint">E-School Zambia &bull; Secure Mobile Portal</div>
  </div>
</body>
</html>
