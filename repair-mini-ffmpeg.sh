#!/usr/bin/env bash
# Repair the Mini's FFmpeg/x265 installation from the laptop's macOS Terminal.
set -euo pipefail
source "$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/mini-ssh.sh"

garden_mini_ssh jdgs-mac-mini /bin/bash -s <<'REMOTE'
set -euo pipefail
export PATH="/opt/homebrew/bin:/opt/homebrew/sbin:$PATH"
ulimit -c 0

# Keep the operation scoped to these formulae and their required dependencies.
# Do not upgrade unrelated dependents or automatically clean up other packages.
export HOMEBREW_NO_INSTALLED_DEPENDENTS_CHECK=1
export HOMEBREW_NO_INSTALL_CLEANUP=1

echo '==> Refreshing Homebrew formulae on the Mini…'
/opt/homebrew/bin/brew update </dev/null

echo '==> Reinstalling x265 and FFmpeg with matching dependencies…'
/opt/homebrew/bin/brew reinstall --formula --no-ask x265 ffmpeg </dev/null

echo '==> Checking FFmpeg and FFprobe startup…'
/opt/homebrew/bin/ffmpeg -version </dev/null
/opt/homebrew/bin/ffprobe -version </dev/null

check_dir=$(mktemp -d "${TMPDIR:-/tmp}/garden-ffmpeg-check.XXXXXX")
cleanup() {
  rm -f "$check_dir/source.m4a" "$check_dir/converted.wav" "$check_dir/metadata.json"
  rmdir "$check_dir"
}
trap cleanup EXIT

echo '==> Testing M4A conversion with a generated one-second tone…'
/opt/homebrew/bin/ffmpeg -hide_banner -loglevel error -nostdin \
  -f lavfi -i 'sine=frequency=440:sample_rate=48000' -t 1 -c:a aac \
  "$check_dir/source.m4a" </dev/null
/opt/homebrew/bin/ffmpeg -hide_banner -loglevel error -nostdin \
  -i "$check_dir/source.m4a" -ar 16000 -ac 1 -c:a pcm_s16le \
  "$check_dir/converted.wav" </dev/null
/opt/homebrew/bin/ffprobe -v error -select_streams a:0 \
  -show_entries stream=codec_name,sample_rate,channels -show_entries format=duration \
  -of json "$check_dir/converted.wav" > "$check_dir/metadata.json" </dev/null

/opt/homebrew/bin/php -r '
  $metadata = json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
  $stream = $metadata["streams"][0] ?? [];
  $duration = (float) ($metadata["format"]["duration"] ?? 0);
  if (($stream["codec_name"] ?? null) !== "pcm_s16le"
      || (int) ($stream["sample_rate"] ?? 0) !== 16000
      || (int) ($stream["channels"] ?? 0) !== 1
      || $duration < 0.9 || $duration > 1.2) {
    fwrite(STDERR, "Audio conversion verification failed.\n");
    exit(1);
  }
  echo "Verified: PCM WAV, 16000 Hz, mono, {$duration} seconds.\n";
' "$check_dir/metadata.json" </dev/null

echo '==> FFmpeg repair verified. New conversions can use the repaired programs.'
REMOTE
