#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
export JAVA_HOME="${JAVA_HOME:-/usr/lib/jvm/java-17-openjdk-amd64}"
export ANDROID_HOME="${ANDROID_HOME:-/home/gold/android-sdk}"
export ANDROID_SDK_ROOT="$ANDROID_HOME"

GRADLE_BIN="$(ls "$HOME"/.gradle/wrapper/dists/gradle-8.4-bin/*/gradle-8.4/bin/gradle 2>/dev/null | head -n 1 || true)"
if [ -z "$GRADLE_BIN" ]; then
  GRADLE_BIN="$(command -v gradle)"
fi

TARGET="${1:-all}"
cd "$ROOT_DIR"

GRADLE_FLAGS=(--no-daemon --max-workers=2)

case "$TARGET" in
  staging-apk)
    "$GRADLE_BIN" "${GRADLE_FLAGS[@]}" assembleStagingRelease
    ;;
  staging-aab)
    "$GRADLE_BIN" "${GRADLE_FLAGS[@]}" bundleStagingRelease
    ;;
  prod-apk)
    "$GRADLE_BIN" "${GRADLE_FLAGS[@]}" assembleProdRelease
    ;;
  prod-aab)
    "$GRADLE_BIN" "${GRADLE_FLAGS[@]}" bundleProdRelease
    ;;
  all)
    "$GRADLE_BIN" "${GRADLE_FLAGS[@]}" assembleStagingRelease bundleStagingRelease assembleProdRelease bundleProdRelease
    ;;
  *)
    echo "Usage: $0 [staging-apk|staging-aab|prod-apk|prod-aab|all]"
    exit 1
    ;;
esac

echo ""
echo "=== Built Release Artifacts ==="
find "$ROOT_DIR/app/build/outputs" -type f \( -name "*.apk" -o -name "*.aab" \) -printf "%p (%s bytes)\n" | sort
