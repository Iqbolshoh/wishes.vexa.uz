#!/usr/bin/env bash
# Re-renders the raster brand assets from the vector sources in design/.
# Needs chromium + ImageMagick; run as root or the site user from anywhere.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
D="$ROOT/design"; A="$ROOT/public/assets"
node "$D/gen-hero-tree.js" > "$D/hero-tree.svg"
CHROME="${CHROME:-$(ls -d /root/.cache/puppeteer/chrome-headless-shell/*/chrome-headless-shell-linux64/chrome-headless-shell 2>/dev/null | tail -1)}"
CHROME="${CHROME:-chromium-browser}"
shot() { # html out width height
  "$CHROME" --headless --no-sandbox --disable-gpu --hide-scrollbars --allow-file-access-from-files \
    --force-device-scale-factor=1 --virtual-time-budget=2000 \
    --window-size="$3,$4" --screenshot="$2" "file://$1" >/dev/null 2>&1
}
shot "$D/og-cover.html"   "$A/og-cover.png"   1200 630
shot "$D/bot-avatar.html" "$A/bot-avatar.png" 640 640
shot "$D/story-bg.html"   "$ROOT/src/assets/story-bg.png" 720 1280
shot "$D/og-share-bg.html" "$ROOT/src/assets/og-share-bg.png" 1200 630
shot "$D/og-greet-bg.html" "$ROOT/src/assets/og-greet-bg.png" 1200 630
magick "$A/bot-avatar.png" -quality 92 "$A/bot-avatar.jpg"
magick -background none -density 384 "$A/logo.svg" -resize 180x180 "$A/apple-touch-icon.png"
magick -background none -density 384 "$A/logo.svg" -resize 512x512 "$A/icon-512.png"
magick -background none -density 384 "$A/logo.svg" -resize 192x192 "$A/icon-192.png"
magick -background none -density 512 "$A/favicon.svg" -define icon:auto-resize=48,32,16 "$ROOT/public/favicon.ico"
echo "brand assets rendered"
