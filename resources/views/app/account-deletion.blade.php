<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Account &amp; Data Deletion — e-School Zambia</title>
  @include('partials.pwa-head')
  <link rel="stylesheet" href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}">
  <style>
<link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ filemtime(public_path('css/theme.css')) }}">
<script src="{{ asset('js/theme.js') }}?v={{ filemtime(public_path('js/theme.js')) }}"></script>
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: #f4f6f9;
      color: #1f2937;
      line-height: 1.6;
      padding: 20px 14px 48px;
    }
    .doc {
      max-width: 760px;
      margin: 0 auto;
      background: #ffffff;
      border-radius: 16px;
      padding: 28px 24px;
      box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);
      border: 1px solid #e5e7eb;
    }
    .doc-head {
      display: flex;
      align-items: center;
      gap: 14px;
      padding-bottom: 18px;
      border-bottom: 1px solid #e5e7eb;
      margin-bottom: 20px;
    }
    .doc-head img {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      background: #0d1b3e;
      padding: 6px;
      object-fit: contain;
    }
    .doc h1 { font-size: 1.35rem; margin: 0 0 2px; color: #0d1b3e; }
    .doc .sub { font-size: 0.85rem; color: #6b7280; margin: 0; }
    .doc h2 { font-size: 1.05rem; margin: 22px 0 8px; color: #0d1b3e; }
    .doc p, .doc li { font-size: 0.94rem; color: #374151; }
    .doc ul, .doc ol { padding-left: 20px; margin: 6px 0 12px; }
    .contact-box {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      border-radius: 12px;
      padding: 16px 18px;
      margin: 14px 0;
    }
    .contact-box a { color: #0d6efd; font-weight: 600; text-decoration: none; }
    .back-link {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 14px;
      color: #0d6efd;
      font-weight: 600;
      text-decoration: none;
      font-size: 0.92rem;
    }
  </style>
</head>
<body>
  <div style="max-width:760px;margin:0 auto;">
    <a href="{{ route('app.entry') }}" class="back-link">
      <i class="fas fa-arrow-left"></i> Back to e-School Zambia
    </a>
  </div>

  <main class="doc">
    <div class="doc-head">
      <img src="{{ asset('images/logo_school.png') }}" alt="e-School Zambia">
      <div>
        <h1>Account &amp; Data Deletion</h1>
        <p class="sub">e-School Zambia Mobile &amp; Web Platform</p>
      </div>
    </div>

    <p>
      Users of the <strong>e-School Zambia</strong> app (school administrators, teachers, secretaries,
      and parents/guardians) can request deletion of their account and associated personal data at any time.
    </p>

    <h2>How to Request Account or Data Deletion</h2>
    <ol>
      <li>
        <strong>Email our support team</strong> from your registered email address (or include your registered
        phone number and school name) with the subject line <code>Account Deletion Request</code>:
        <div class="contact-box">
          <div><i class="fas fa-envelope"></i> Email: <a href="mailto:eschool240@gmail.com?subject=Account%20Deletion%20Request%20-%20e-School%20Zambia">eschool240@gmail.com</a></div>
          <div style="margin-top:6px;"><i class="fas fa-phone"></i> Phone: <a href="tel:+260765574796">+260 765 574 796</a></div>
        </div>
      </li>
      <li>
        <strong>Or ask your School Administrator</strong> directly — school administrators can remove staff
        accounts or parent/pupil contact records from their school portal immediately.
      </li>
      <li>
        We verify the requester's identity (via registered email, phone number, or school authorization) and
        complete verified deletion requests within <strong>14 business days</strong>.
      </li>
    </ol>

    <h2>What Data Is Deleted</h2>
    <ul>
      <li>Staff login profile (name, email, phone number, password hash, and active sessions).</li>
      <li>Parent contact record (name, phone number, email, address) and SMS OTP verification logs.</li>
      <li>Any locally cached read-only pages on the device (also cleared immediately when signing out).</li>
    </ul>

    <h2>What Data May Be Retained</h2>
    <ul>
      <li>
        <strong>School-owned academic &amp; financial records:</strong> Official fee payment receipts,
        transaction references, and historical school registers managed by a participating school may be
        retained by the school to meet Zambian educational, tax, and financial audit obligations, or until
        the school closes its account.
      </li>
      <li>
        <strong>Security &amp; fraud logs:</strong> Minimal anonymized audit logs may be retained for up to
        90 days for security and payment dispute resolution.
      </li>
    </ul>

    <p style="margin-top:20px;">
      See our full <a href="{{ route('privacy.policy') }}">Privacy Policy</a> for more details.
    </p>
  </main>

  @include('partials.pwa-runtime')
</body>
</html>
