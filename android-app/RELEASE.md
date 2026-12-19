# e-School Zambia Android TWA — Staging & Production Release Guide

## Architecture
- **Trusted Web Activity (TWA)** powered by `com.google.androidbrowserhelper:androidbrowserhelper:2.5.0` with automatic WebView fallback (`WebViewFallbackActivity`) on devices without Chrome.
- **HTTPS-only** (`network_security_config.xml` sets `cleartextTrafficPermitted="false"`).
- **Backup disabled** (`android:allowBackup="false"`) so school/session data is never copied to cloud backups.

## Flavors (installable side-by-side on the same phone)
| Flavor | Package (`applicationId`) | App Label | Target URL |
|---|---|---|---|
| `staging` | `com.eschoolzambia.app.staging` | `e-School Staging` | `https://test.e-schoolzambia.site/app` |
| `prod` | `com.eschoolzambia.app` | `e-School Zambia` | `https://e-schoolzambia.site/app` |

## Signing Keystore (KEEP BACKED UP, NEVER COMMIT)
- Keystore: `~/.eschool-keystore/eschool-upload.jks` (`chmod 600`)
- Gradle properties: `~/.eschool-keystore/keystore.properties` (`chmod 600`)
- Upload key SHA-256 fingerprint:
  `F8:AD:CF:8A:45:A1:A5:5D:C7:40:AC:E6:31:20:20:9D:12:1B:E1:FB:29:A7:8C:BB:20:A9:51:3B:5B:8F:FC:33`
- Override path on CI/another machine with `ESCHOOL_KEYSTORE_PROPERTIES=/path/to/keystore.properties`.

> **Back up `~/.eschool-keystore/eschool-upload.jks` and `keystore.properties` to an encrypted drive/password manager immediately.** Losing the upload key requires a Play Console key reset.

## Building Artifacts
```bash
cd android-app
./build-releases.sh all          # Builds staging APK/AAB + prod APK/AAB
./build-releases.sh staging-apk  # Direct-install staging APK
./build-releases.sh prod-apk     # Direct-install production APK
./build-releases.sh prod-aab     # Google Play Store bundle (.aab)
```

Outputs land under `android-app/app/build/outputs/`:
- Staging APK: `apk/staging/release/app-staging-release.apk`
- Staging AAB: `bundle/stagingRelease/app-staging-release.aab`
- Production APK: `apk/prod/release/app-prod-release.apk`
- Production AAB: `bundle/prodRelease/app-prod-release.aab`

Increment `versionCode` (integer) and `versionName` in `android-app/app/build.gradle` before every new Play Store upload.

## Deploy Flow (`site` → `staging` → review → `main`)
1. Deploy `site` → `staging` (`https://test.e-schoolzambia.site`).
2. Confirm staging `.env` has:
   - `APP_URL=https://test.e-schoolzambia.site`
   - `SESSION_SECURE_COOKIE=true`
   - `SESSION_SAME_SITE=lax`
3. Verify `https://test.e-schoolzambia.site/.well-known/assetlinks.json` returns `200 OK` JSON and `https://test.e-schoolzambia.site/privacy-policy` returns `200 OK`.
4. Install `app-staging-release.apk` on a phone and test over Wi-Fi/mobile data:
   - Full-screen TWA launches with **no browser URL bar** (proves Digital Asset Links passed).
   - Staff login + Parent OTP + Payments work online; airplane mode shows cached Tier 2 pages and blocks Tier 1 with **"Internet Required"**.
5. Only after staging sign-off, merge `staging` → `main` (`https://e-schoolzambia.site`).

## Google Play Store Checklist (`prod` AAB)
1. Upload `app-prod-release.aab` to Play Console (Internal / Closed Testing first).
2. Copy the **App signing key certificate SHA-256** from Play Console → *Setup → App signing* and **add it** to `sha256_cert_fingerprints` in `public/.well-known/assetlinks.json` (keep the upload key SHA-256 too so direct APKs also verify!). Deploy that update so Play-signed installs hide the Chrome URL bar.
3. Listing requirements:
   - Privacy Policy URL: `https://e-schoolzambia.site/privacy-policy`
   - App icon: `public/icons/icon-512.png` (512×512 PNG)
   - Feature graphic: 1024×500 PNG + phone screenshots
   - Data Safety: declare phone numbers, user account info, student records, and financial payment references (encrypted in transit, not sold/shared for ads).
