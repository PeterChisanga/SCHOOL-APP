# Android transition: TWA (current) → Capacitor (planned)

_Status: planned and deliberately deferred (recorded 2026-12-24). The current
Trusted Web Activity build in `android-app/` stays the release version and is
not deleted or modified by this plan._

## 1. What the original (current) Android version is

- **Project:** `android-app/` (Gradle, Java 17, `com.google.androidbrowserhelper:androidbrowserhelper:2.5.0`).
- **Packages / flavors:**
  - `staging`: `com.eschoolzambia.app.staging`, label `e-School Staging`,
    launch URL `https://test.e-schoolzambia.site/app`, host `test.e-schoolzambia.site`.
  - `prod`: `com.eschoolzambia.app`, label `e-School Zambia`,
    launch URL `https://e-schoolzambia.site/app`, host `e-schoolzambia.site`.
- **Config:** `minSdk 24`, `targetSdk 36`, `versionCode 2`, `versionName 1.0.0`,
  R8 minify on release, HTTPS-only `network_security_config.xml`, `allowBackup="false"`.
- **Build:** `android-app/build-releases.sh [all|staging-apk|staging-aab|prod-apk|prod-aab]`;
  outputs under `android-app/app/build/outputs/`.
- **Signing keystore (outside git):** `~/.eschool-keystore/eschool-upload.jks`
  and `~/.eschool-keystore/keystore.properties`; upload cert SHA-256
  `F8:AD:CF:8A:45:A1:A5:5D:C7:40:AC:E6:31:20:20:9D:12:1B:E1:FB:29:A7:8C:BB:20:A9:51:3B:5B:8F:FC:33`.
- **Web side (PWA):** `public/manifest.json` (`start_url: /app`),
  `public/sw.js` (`eschool-static-v2` / `eschool-pages-v1`),
  `public/.well-known/assetlinks.json`, `/app`, `/offline`, `/app/online-required`,
  `/privacy-policy`, `/account-deletion` (via `AppShellController`).
- **Git landmarks:** `3bd0401` (Phase 1 TWA + PWA), `1c372cd` (Play Store readiness,
  targetSdk 36, sw.js no-cache), `35f06e1`/`7299fd5` (public nav redesign + CSS cache-bust),
  `40c87e7` (first staging→main merge that actually deployed `/app` + `assetlinks.json` to prod).
- **Release docs:** `android-app/RELEASE.md`, `play-store-assets/PLAY_CONSOLE_GUIDE.md`.

### What went wrong with the TWA (why prod looked broken)

- The prod flavor launched `https://e-schoolzambia.site/app` and claimed
  `https://e-schoolzambia.site` links, but the Phase 1 web work had never been
  merged to `main`: `/app` and `/.well-known/assetlinks.json` both returned **404**
  on prod, so the app opened straight to 404 and App Links verification failed.
- Fixed by merging `staging` → `main` (`40c87e7`); both URLs returned 200 after
  the Actions deploy. On devices that had previously denied the link, App Links
  verification may need a reinstall/toggle.
- Structural TWA fragility exposed: the Android app is only as correct as the
  live origin's `assetlinks.json`, its exact Play-signing fingerprint, and the
  launch path — any one missing/broken produces plain browser UI or a 404.
- Also observed: TWA cannot suppress Chrome's first-launch "Running in Chrome"
  toast; without verified asset links it shows a URL bar; there is no native
  plugin access (push, biometrics, secure storage) beyond web APIs.

## 2. Why move to Capacitor (reasoning)

Goal: a closer-to-native Android build **without rewriting the Laravel/Blade
app** (110 Blade views, server-rendered PHP; all business logic lives in web
controllers; DomPDF receipts/exports and PhpSpreadsheet downloads depend on the
web session).

- **Own Android shell:** no Chrome/Custom Tab dependency, no `assetlinks.json`
  requirement for full-screen rendering, no "Running in Chrome" disclosure,
  controllable splash/status bar/back-button/deep links.
- **Native capability where the PWA hits walls:** FCM push notifications,
  biometric app lock, secure storage, native file/share/camera hooks, download
  handling — all via Capacitor plugins while keeping the same web UI.
- **Still instant web deploys:** using `server.url` to the live Laravel origin
  (or bundled shell for offline-first later) means normal Laravel/CSS/Blade
  deploys still ship without a Play Store upload.
- **vs custom WebView (Option B, rejected earlier):** Option B still wraps the
  site and forces hand-rolled file chooser, PDF download, payment redirects,
  back-button, and carries a higher Play Store "thin WebView wrapper" review
  risk (policy recalled, verify in Play Console).
- **vs Flutter/React Native rewrite (rejected):** full native UI would mean
  rebuilding auth, OTP, payments, PDFs and 110 views — disproportionate cost and
  divergence from the working PHP app.

## 3. Offline capability that must be preserved (already implemented)

Verified in `public/sw.js`, `resources/views/partials/pwa-runtime.blade.php`,
`app/Http/Middleware/NoStoreSensitive.php`:

- **Tier 1 — strictly online (never cached):** login/logout, OTP, payments
  (Lenco/Tumeny), receipts, fees, expenses, incomes, payment verification, SMS.
  Middleware sends `Cache-Control: no-store` + `X-Offline-Policy: network-only`;
  SW is network-only with one 350 ms retry and falls back to
  `/app/online-required`. Mutations (non-GET) are never intercepted.
- **Tier 2 — offline read-only:** network-first cache `eschool-pages-v1` for
  dashboards, pupils/classes/subjects/teachers, timetable, attendance views,
  exam results/assessments, parent results; fallback chain cached page →
  `/offline`. Logout/parent-exit wipes the user cache (`CLEAR_USER_CACHE`).
- **Shell/UX:** static cache `eschool-static-v2` (stale-while-revalidate),
  precached `/app`, `/offline`, `/app/online-required`, CSS/icons; offline/online
  banner; `body.is-offline` online-only indicator on financial nav.
- **NOT implemented (deliberately deferred):** Tier 3 offline writes/sync queue
  — no IndexedDB, no Background Sync, no queued attendance/grades writes.
- CSS is cache-busted with `?v={{ filemtime(...) }}` on `style.css` and
  `css/mobile-app.css` because Hostinger serves static files with 7-day cache.

## 4. Verification checklist for the Capacitor build (critical features)

Must all pass on a real device before replacing the TWA release:

- [ ] Cold start, splash, status bar/safe areas, Android 15 edge-to-edge, back button.
- [ ] Staff login (phone/email + password), session cookie persistence across restart, logout.
- [ ] Parent portal: search, SMS OTP flow, results access, fee-clearance lock/unlock.
- [ ] Payments: Lenco/Tumeny redirect + return, pending/success status, webhook path,
      proof-of-payment upload (camera/gallery file chooser), receipts download/view.
- [ ] PDF receipts/attendance sheets and Excel exports download/open/share correctly.
- [ ] Attendance register (present/sick/excused + reason), per-pupil term sheet, admin attendance.
- [ ] Timetable views/printing; results entry/archive.
- [ ] Platform admin `/platform`, `/platform/admins`, `/platform/payouts`, `/admin/online-payments`
      (including 4% service charge display).
- [ ] Offline: Tier 1 blocked with internet-required screen, Tier 2 cached pages readable,
      logout wipes cached pages, banner toggles online/offline.
- [ ] Deep links (https App Links if retained) open the right in-app route; external
      payment pages open safely.
- [ ] Service worker registration/caching inside the Capacitor WebView (and no stale CSS).
- [ ] Release signing with the existing keystore, Play Console upload, Play App Signing
      SHA-256 added to `assetlinks.json` if App Links are kept.

## 5. Capacitor plan (when resumed)

- Tooling verified on this machine 2026-12-19: Node `v22.19.0`; npm latest
  `@capacitor/core` / `@capacitor/cli` = `9.2.0` (re-verify at start).
- Keep `android-app/` intact as the original TWA reference/build; create the
  Capacitor project separately (e.g. `capacitor/`) so both can be built until
  cut-over. Preserve the same application IDs, flavors, signing config and
  keystore so existing installs upgrade cleanly.
- Config: `server.url` → `https://e-schoolzambia.site` (prod) /
  `https://test.e-schoolzambia.site` (staging); `androidScheme: https` so cookies
  and `https://<host>` origin semantics match the web app.
- Native shell: back-button handling, external-link interception, file
  chooser/download handling, deep links via App Links intent filter + `@capacitor/app`.
- Plugins only if requested: Push/FCM, Biometric/Identity, Preferences/Secure Storage,
  StatusBar, SplashScreen, App, Share/Filesystem/Camera.
- Open decisions before work starts: replace TWA vs keep both; whether to add FCM
  (needs Firebase project/google-services.json) and biometric lock; whether to
  move toward bundled/offline-first shell or stay `server.url`-driven; Play
  Console app entry for staging vs sideload-only.

## 6. How to keep/revert to the original version

- The original TWA is complete and buildable at any time from `android-app/`
  using `android-app/build-releases.sh` and the existing keystore.
- Do not delete `android-app/`, `public/.well-known/assetlinks.json`, or the PWA
  files during the Capacitor port; the web PWA also serves browser users, and the
  TWA remains the fallback if the Capacitor build fails review/verification.
