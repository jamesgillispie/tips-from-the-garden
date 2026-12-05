#!/usr/bin/env bash
# Run from the laptop: bash setup-mini-imagick.sh
# Installs Imagick for the Mini's Homebrew PHP; deploy.sh restarts the services.
set -euo pipefail
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/mini-ssh.sh"

MINI="jdgs-mac-mini"

echo "==> Setting up Imagick on the mini…"
garden_mini_ssh "$MINI" /bin/bash -s <<'REMOTE'
set -euo pipefail
export PATH="/opt/homebrew/bin:/opt/homebrew/sbin:$PATH"

for tool in php php-config phpize brew composer; do
  if [ ! -x "/opt/homebrew/bin/$tool" ]; then
    echo "Missing /opt/homebrew/bin/$tool on the Mini." >&2
    exit 1
  fi
done

php_series=$(php -n -r 'echo PHP_MAJOR_VERSION, ".", PHP_MINOR_VERSION;')
if [ "$php_series" != "8.5" ]; then
  echo "This setup targets PHP 8.5; the Mini is running PHP $php_series." >&2
  exit 1
fi

ini_dir="/opt/homebrew/etc/php/$php_series/conf.d"
ini_file="$ini_dir/20-imagick.ini"

if ! php --ri imagick >/dev/null 2>&1; then
  mkdir -p "$ini_dir"

  # Preserve the config created during troubleshooting, then stop PHP from
  # trying to load a missing binary while it is being installed.
  if [ -f "$ini_file" ]; then
    ini_backup=$(mktemp "$ini_file.backup.XXXXXX")
    cp -p "$ini_file" "$ini_backup"
    printf '%s\n' '; Imagick setup pending: enable only after the binary loads.' > "$ini_file"
    echo "Saved the previous Imagick config to $ini_backup"
  fi

  echo "==> Installing ImageMagick and build tools…"
  brew install imagemagick pkgconf </dev/null

  # Match the active PHP, then resolve Homebrew's symlinks to the actual
  # extension directory rather than using PEAR's compiled install paths.
  php_version=$(php -n -r 'echo PHP_VERSION;')
  if [ "$(php-config --version)" != "$php_version" ]; then
    echo "php-config does not match PHP $php_version; cannot build Imagick." >&2
    exit 1
  fi
  extension_dir=$(php -d display_errors=0 -d display_startup_errors=0 -r 'echo ini_get("extension_dir");')
  if [ -z "$extension_dir" ] || [ "${extension_dir#/}" = "$extension_dir" ]; then
    echo "PHP did not report an absolute extension directory." >&2
    exit 1
  fi

  mkdir -p "$extension_dir"
  extension_dir=$(cd "$extension_dir" && pwd -P)

  if [ -f "$extension_dir/imagick.so" ] && \
    php -n -d "extension=$extension_dir/imagick.so" --ri imagick >/dev/null 2>&1; then
    echo "==> Found an installed Imagick binary that loads successfully."
  else
    echo "==> Building Imagick 3.8.1 for PHP ${php_version}…"
    imagick_build_dir=$(mktemp -d "${TMPDIR:-/tmp}/garden-imagick.XXXXXX")
    echo "Build files: $imagick_build_dir"

    # Build the official release with phpize. PEAR's installer failed after
    # compilation with "failed to mkdir" on the Mini's Homebrew Cellar path.
    # Install only the verified module into the runtime extension directory.
    (
      cd "$imagick_build_dir"
      curl --fail --location --retry 2 --connect-timeout 10 --max-time 60 \
        --output imagick.tgz https://pecl.php.net/get/imagick-3.8.1.tgz </dev/null
      tar -xzf imagick.tgz
      cd imagick-3.8.1
      phpize </dev/null
      ./configure --with-php-config=/opt/homebrew/bin/php-config \
        --with-imagick=/opt/homebrew </dev/null
      make -j2 </dev/null

      php -n -d "extension=$PWD/modules/imagick.so" --ri imagick >/dev/null
      if [ -f "$extension_dir/imagick.so" ]; then
        module_backup=$(mktemp "$extension_dir/imagick.so.backup.XXXXXX")
        cp -p "$extension_dir/imagick.so" "$module_backup"
        echo "Saved the previous Imagick binary to $module_backup"
      fi
      install -m 755 modules/imagick.so "$extension_dir/imagick.so"
    )
  fi

  php -n -d "extension=$extension_dir/imagick.so" --ri imagick >/dev/null
  printf '%s\n' 'extension=imagick.so' > "$ini_file"
fi

echo "==> Verifying Imagick and photo format support…"
php <<'PHP'
<?php
if (! extension_loaded('imagick') || ! Imagick::queryFormats('HEIC')) {
    fwrite(STDERR, "Imagick with HEIC support is required for photos.\n");
    exit(1);
}
$image = new Imagick;
$image->newImage(2, 2, 'white');
$image->setImageFormat('jpeg');
$image->stripImage();
if ($image->getImageBlob() === '') {
    fwrite(STDERR, "Imagick could not encode a JPEG.\n");
    exit(1);
}
$image->clear();
echo 'Imagick ', phpversion('imagick'), ": JPEG encoding and HEIC support verified.\n";
PHP

cd /Users/jdg/tips-from-the-garden
composer --no-interaction --no-plugins --no-scripts check-platform-reqs --lock --no-dev </dev/null
REMOTE

echo "==> Imagick setup complete. The mini is ready for ./deploy.sh."
