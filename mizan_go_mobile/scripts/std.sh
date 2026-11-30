#!/usr/bin/env bash
# Build aplikasi yang mengarah ke server STD (config/std.json).
#
#   scripts/std.sh apk      APK Android release, untuk dibagikan langsung
#   scripts/std.sh iphone   install release ke iPhone yang tersambung (kabel atau Wi-Fi)
set -euo pipefail
cd "$(dirname "$0")/.."
env=config/std.json

case "${1:-}" in
  apk)
    flutter build apk --release --dart-define-from-file=$env
    out=build/app/outputs/flutter-apk/mizan-go-std-$(grep '^version:' pubspec.yaml | cut -d' ' -f2 | tr + -).apk
    cp build/app/outputs/flutter-apk/app-release.apk "$out"
    echo "APK: $out"
    ;;
  iphone)
    device=$(flutter devices --machine | python3 -c 'import json,sys; d=[x for x in json.load(sys.stdin) if x["targetPlatform"]=="ios" and not x["emulator"]]; print(d[0]["id"] if d else "")')
    [[ -n "$device" ]] || { echo "Tidak ada iPhone yang tersambung."; exit 1; }
    flutter run --release -d "$device" --dart-define-from-file=$env
    ;;
  *)
    sed -n '2,6p' "$0"; exit 1 ;;
esac
