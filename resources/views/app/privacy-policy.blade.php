<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Privacy Policy — e-School Zambia</title>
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
    .pp-doc {
      max-width: 760px;
      margin: 0 auto;
      background: #ffffff;
      border-radius: 16px;
      padding: 28px 24px;
      box-shadow: 0 6px 24px rgba(15, 23, 42, 0.06);
      border: 1px solid #e5e7eb;
    }
    .pp-doc-head {
      display: flex;
      align-items: center;
      gap: 14px;
      padding-bottom: 18px;
      border-bottom: 1px solid #e5e7eb;
      margin-bottom: 20px;
    }
    .pp-doc-head img {
      width: 48px;
      height: 48px;
      border-radius: 12px;
      background: #0d1b3e;
      padding: 6px;
      object-fit: contain;
    }
    .pp-doc h1 {
      font-size: 1.4rem;
      margin: 0 0 2px;
      color: #0d1b3e;
    }
    .pp-doc .updated {
      font-size: 0.85rem;
      color: #6b7280;
      margin: 0;
    }
    .pp-doc h2 {
      font-size: 1.05rem;
      margin: 22px 0 8px;
      color: #0d1b3e;
    }
    .pp-doc p, .pp-doc li {
      font-size: 0.94rem;
      color: #374151;
    }
    .pp-doc ul {
      padding-left: 20px;
      margin: 6px 0 12px;
    }
    .pp-back {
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
    <a href="{{ route('app.entry') }}" class="pp-back">
      <i class="fas fa-arrow-left"></i> Back to e-School Zambia
    </a>
  </div>

  <main class="pp-doc">
    <div class="pp-doc-head">
      <img src="{{ asset('images/logo_school.png') }}" alt="e-School Zambia">
      <div>
        <h1>Privacy Policy</h1>
        <p class="updated">e-School Zambia Mobile &amp; Web Platform &middot; Effective December 2026</p>
      </div>
    </div>

    <p>
      <strong>e-School Zambia</strong> ("we", "our", or "the platform") provides school administration,
      academic reporting, attendance tracking, and school fee payment services to participating schools,
      staff members, and parents/guardians in Zambia. This Privacy Policy explains how information is
      collected, used, stored, and protected across our web application and Android mobile application.
    </p>

    <h2>1. Information We Collect</h2>
    <ul>
      <li><strong>School &amp; Staff Account Data:</strong> Names, email addresses, phone numbers, school affiliation, role (administrator, teacher, secretary), and securely hashed login credentials.</li>
      <li><strong>Pupil &amp; Academic Records:</strong> Pupil names, class enrollment, attendance records, timetables, assessments, and exam results entered and managed by the pupil's school.</li>
      <li><strong>Parent / Guardian Contact Data:</strong> Parent names and mobile phone numbers used to link parents to their children's records and deliver SMS one-time passcodes (OTP) and result notifications.</li>
      <li><strong>Payment Information:</strong> School fee balances, transaction references, receipt numbers, and optional proof-of-payment uploads submitted for manual verification. Mobile money and bank payment processing is handled online via authorized payment gateways; we do not store mobile money PINs or card secrets.</li>
    </ul>

    <h2>2. How We Use Information</h2>
    <ul>
      <li>Authenticate school staff and verify parent identity via SMS OTP before displaying pupil records or fee details.</li>
      <li>Display class rosters, timetables, attendance, exam results, and fee statements strictly scoped to the user's school or verified parent account.</li>
      <li>Process and verify school fee payments, issue official receipts, and send school-authorized SMS notifications.</li>
      <li>Maintain security, audit trails, and reliability of the service.</li>
    </ul>

    <h2>3. Security &amp; Offline Storage</h2>
    <ul>
      <li>All communication between the Android app and our servers is encrypted over HTTPS (TLS).</li>
      <li><strong>Strictly Online Financial &amp; Authentication Data:</strong> Login pages, OTP verification, fee payments, receipts, and financial management screens are never cached for offline use (<code>Cache-Control: no-store</code>).</li>
      <li><strong>Read-Only Offline Cache:</strong> Recently viewed non-financial academic pages (such as timetables, rosters, and published results) may be temporarily cached on the device for offline viewing and are automatically cleared when the user signs out.</li>
    </ul>

    <h2>4. Data Sharing &amp; Third Parties</h2>
    <p>
      We do not sell personal data or share it with advertisers. Data is shared only with infrastructure
      service providers strictly required to operate the platform — specifically SMS delivery providers
      (for parent OTP and school notifications) and authorized payment processors (for online fee
      payments) — and only to the extent required to complete the requested action.
    </p>

    <h2>5. Data Retention &amp; Deletion Requests</h2>
    <p>
      School and pupil records are controlled by each participating school and retained for as long as
      the school maintains an active account or as required by educational and financial record-keeping
      obligations. Parents or staff can request account or personal data deletion at any time by following
      our <a href="{{ route('account.deletion') }}">Account &amp; Data Deletion instructions</a> or by
      contacting their school administrator.
    </p>

    <h2>6. Children's Privacy</h2>
    <p>
      e-School Zambia is a school-managed platform intended for adult school staff and parents/guardians
      (ages 18+). Pupil records are entered and maintained exclusively by authorized school administrators
      and teachers, and parent access requires phone number verification via OTP.
    </p>

    <h2>7. Contact Us</h2>
    <p>
      If you have questions about this Privacy Policy or wish to submit a data privacy or account deletion
      request, please contact the e-School Zambia team:
    </p>
    <ul>
      <li>Email: <a href="mailto:eschool240@gmail.com">eschool240@gmail.com</a></li>
      <li>Phone: <a href="tel:+260765574796">+260 765 574 796</a></li>
      <li>Web: <a href="{{ url('/contact') }}">e-schoolzambia.site/contact</a></li>
    </ul>
  </main>

  @include('partials.pwa-runtime')
</body>
</html>
