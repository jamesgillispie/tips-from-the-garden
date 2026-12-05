#!/usr/bin/env bash
# Deploy laptop → live Mac mini (https://journal.manorhousegardens.org).
# See DEPLOYMENT.md → Operations → "Deploy a code change".
# Usage:  ./deploy.sh   (or:  bash deploy.sh)
set -euo pipefail
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/mini-ssh.sh"

LAPTOP_DIR="/Users/jamesgillispie/Websites/tips-from-the-garden/"
MINI="jdgs-mac-mini"
MINI_DIR="/Users/jdg/tips-from-the-garden/"

echo "==> Checking deployment tools on the mini…"
# SSH commands do not inherit an interactive shell's Homebrew PATH.
# Composer and npm use /usr/bin/env to find php and node, even when the
# Composer/npm commands themselves are invoked by absolute path.
garden_mini_ssh "$MINI" 'export PATH="/opt/homebrew/bin:/opt/homebrew/sbin:$PATH"; \
  command -v php && command -v composer && command -v node && command -v npm && \
  php --version && composer --version && node --version && npm --version && \
  if ! /opt/homebrew/bin/php --ri imagick >/dev/null; then
    echo "Imagick is missing or cannot load in the Mini PHP. Run bash setup-mini-imagick.sh from the laptop." >&2
    exit 1
  fi && \
  for tool in /opt/homebrew/bin/ffmpeg /opt/homebrew/bin/ffprobe; do
    if ! "$tool" -version >/dev/null; then
      echo "Audio tools cannot start. Run bash repair-mini-ffmpeg.sh from the laptop." >&2
      exit 1
    fi
  done'

echo "==> 1/2  Syncing code to the mini…"
# Excludes are ANCHORED with a leading "/" so they only match the top-level
# dir. An unanchored "vendor" would also skip resources/views/vendor/ (the
# published mail components + email theme), which is exactly what broke a deploy.
# Keep generated caches and runtime data on the mini. Laptop package manifests
# can reference dev-only providers that do not exist after composer --no-dev.
rsync -az --stats -e 'ssh -o NumberOfPasswordPrompts=1' \
  --exclude='/vendor' --exclude='/node_modules' --exclude='/.git' --exclude='/.env' \
  --exclude='/bootstrap/cache/*.php' --exclude='/storage' --exclude='/database/*.sqlite*' \
  --exclude='/public/build' --exclude='/public/hot' --exclude='/public/storage' \
  "$LAPTOP_DIR" "$MINI:$MINI_DIR"

echo "==> 2/2  Rebuilding + restarting services on the mini…"
garden_mini_ssh "$MINI" 'export PATH="/opt/homebrew/bin:/opt/homebrew/sbin:$PATH"; \
  cd ~/tips-from-the-garden && \
  /opt/homebrew/bin/composer install --no-dev -o --no-interaction && \
  /opt/homebrew/bin/npm ci && \
  /opt/homebrew/bin/npm run build && \
  /opt/homebrew/bin/php artisan migrate --force && \
  /opt/homebrew/bin/php artisan optimize:clear && \
  /opt/homebrew/bin/php artisan config:cache && \
  /opt/homebrew/bin/php artisan view:cache && \
  launchctl kickstart -k gui/$(id -u)/com.tipsfromthegarden.queue && \
  launchctl kickstart -k gui/$(id -u)/com.tipsfromthegarden.web'

echo "==> Checking the live site…"
curl --fail --silent --show-error --location --max-time 20 \
  --retry 5 --retry-delay 2 --retry-connrefused --output /dev/null \
  https://journal.manorhousegardens.org/

echo "==> Done. Live at https://journal.manorhousegardens.org"
