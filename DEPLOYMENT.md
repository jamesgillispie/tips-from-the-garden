# Deploying & running Tips From The Garden

Operations runbook for hosting the app on the **always-on Mac mini**, edited
from the **laptop**. Read the next section first — almost all confusion comes
from not knowing *which machine* a command runs on.

---

## 🧭 The two machines (read this first)

There are **two separate copies** of the app. They each have their own `.env`,
their own database, and their own role. Code flows one way: laptop → mini.

```
🖥️  LAPTOP  (your dev machine)                🖧  MAC MINI  (the live host)
    ──────────────────────────                   ──────────────────────────
    Path:  /Users/jamesgillispie/                Path:  /Users/jdg/
           Websites/tips-from-the-garden                tips-from-the-garden
    Reach: it's right here                       Reach: ssh jdgs-mac-mini     (Tailscale)
    Serve: HERD → tips-from-the-garden.test      Serve: php artisan serve (Step 4)
    Role:  WHERE YOU EDIT CODE                   Role:  WHAT GARDENERS ACTUALLY USE
    .env:  pgsql · ollama · log-mail (dev)        .env:  sqlite · Anthropic · whisper (live)
                                  │
                                  │   rsync  (the "deploy" — see Operations)
                                  └──────────────────────────────▶
```

**What this means in practice:**

- **The live site runs on the MINI.** SQLite, the Anthropic writer, whisper —
  that copy is what the Cloudflare tunnel will expose to a gardener.
- **The laptop copy is for development.** Herd serves it at
  `tips-from-the-garden.test` so you can build and test locally. Editing it
  changes *only* local dev.
- **Two different `.env` files.** Editing the laptop's `.env` (e.g. in your IDE)
  does **nothing** to the live site. To change live config you edit
  `.env` **on the mini** and re-cache (see the gotcha in Step 4b).
- **Herd Pro is a laptop-only dev tool.** The mini has no Herd and doesn't need
  it (see the note in Step 4c if you'd rather change that).

> **Convention below:** every command block is tagged **`# 🖧 ON THE MINI`** or
> **`# 🖥️ ON THE LAPTOP`**. "On the mini" means: `ssh jdgs-mac-mini` first,
> then `cd ~/tips-from-the-garden`.

---

## TL;DR — what's left

1. [x] ~~Add the Anthropic API key~~ ✅ done
2. [x] ~~Prove a full memo→article round-trip~~ ✅ **verified (9s on the M4)**
3. [x] ~~Test from your phone (quick tunnel)~~ ✅ done
4. [x] ~~Make it permanent: php limits, production mode, background services~~ ✅ **done — 3 LaunchAgents live**
5. [x] ~~Give it a stable URL~~ ✅ **LIVE at https://journal.manorhousegardens.org**
6. [x] ~~Turn on real email (Postmark)~~ ✅ **done — outbound + inbound verified end-to-end**
7. [ ] (Optional) Set up the `/admin` back-office → **Step 7**
8. [ ] (Recommended) Cloudflare WAF skip rule for the webhook → **Step 8**

> **Current status:** fully live and working end-to-end — on-page recorder AND
> the `memos@manorhousegardens.org` email door both flow through transcribe →
> Claude → article, with real Postmark emails (delivery, magic-link, failure
> notices) going out. Replies go to `visit@` → your Yahoo. Remaining items are
> optional hardening (Step 8) and the admin console (Step 7).

---

## Current state (already done, on the mini)

| Thing | Status |
|---|---|
| Homebrew toolchain | ✅ php 8.5, composer, ffmpeg, whisper-cpp, cloudflared |
| App code | ✅ at `/Users/jdg/tips-from-the-garden` (rsync'd from the laptop) |
| PHP + JS dependencies | ✅ `composer install` + `npm run build` done |
| Database | ✅ SQLite, migrated, article template seeded |
| Whisper transcription | ✅ verified (~real-time on the M4) |
| **Anthropic writer** | ✅ **key added, full pipeline verified end-to-end** |
| Web app | ✅ verified booting; homepage, recorder, login all serve |
| Sleep | ✅ disabled — true always-on box |
| Public URL / tunnel | ⬜ not yet (Steps 3 & 5) |
| Background services | ⬜ not yet (Step 4) |
| Real email | ⬜ currently `log` driver (Step 6) |

### Paths & credentials (on the mini)

| | |
|---|---|
| SSH in | `ssh jdgs-mac-mini` (alias in `~/.ssh/config`: user `jdg`, the Mini's Tailscale address) |
| App directory | `/Users/jdg/tips-from-the-garden` |
| PHP (use full path in scripts) | `/opt/homebrew/bin/php` |
| Composer | `/opt/homebrew/bin/composer` |
| Database | SQLite at `database/database.sqlite` |
| Whisper binary / model | `/opt/homebrew/bin/whisper-cli` · `/opt/homebrew/share/whisper-cpp/ggml-large-v3-turbo.bin` |
| ffmpeg | `/opt/homebrew/bin/ffmpeg` |
| App logs | `storage/logs/laravel.log` |

---

## Step 1 — Anthropic API key ✅ DONE

The key is in the mini's `.env` and the writer is working. For reference, to
change it later:

```bash
# 🖧 ON THE MINI
cd ~/tips-from-the-garden
sed -i '' 's|^ANTHROPIC_API_KEY=.*|ANTHROPIC_API_KEY=sk-ant-NEWKEY|' .env
php artisan config:clear     # (or config:cache if you've cached — see Step 4b)
```

Model is `claude-sonnet-4-6` (great voice-matching, pennies/article). For the
top model set `ANTHROPIC_MODEL=claude-opus-4-8`.

---

## Step 2 — Full pipeline test ✅ DONE

Verified: whisper transcribed locally → Claude wrote the article → 9s total. To
re-run anytime:

```bash
# 🖧 ON THE MINI
cd ~/tips-from-the-garden
say -o /tmp/memo.aiff "Out by the raised beds this morning, the Cherokee Purple \
tomatoes finally set fruit after that cold snap. The basil needs pinching back."
php artisan pipeline:run /tmp/memo.aiff --email=you@example.com
```

Add `--deliver` to also send the article-ready email (goes to
`storage/logs/laravel.log` until Postmark is set up in Step 6).

---

## Step 3 — Test from your phone TODAY (free quick tunnel)

No domain or account needed. Gives a temporary public HTTPS URL so you can try
the in-browser recorder on a real phone. **The URL changes on restart — testing
only.** Run three things at once (use `tmux`, three SSH tabs, or the `nohup …&`
form):

```bash
# 🖧 ON THE MINI — terminal 1: the app
cd ~/tips-from-the-garden && php artisan serve --host=127.0.0.1 --port=8000

# 🖧 ON THE MINI — terminal 2: the queue worker (or nothing processes)
cd ~/tips-from-the-garden && php artisan queue:work --timeout=3600

# 🖧 ON THE MINI — terminal 3: the tunnel (prints a https://….trycloudflare.com URL)
cloudflared tunnel --url http://localhost:8000
```

Open the printed `https://….trycloudflare.com` URL on your phone, record a memo,
submit, and watch it flow (the "ready" email lands in `storage/logs/laravel.log`
until Step 6). Once this works, make it permanent ↓.

---

## Step 4 — Make it permanent (all on the mini)

### 4a. Raise PHP's upload limits (important!)

Homebrew PHP caps uploads at **2 MB** by default — a long voice memo gets
rejected. Raise it:

```bash
# 🖧 ON THE MINI
PHPINI=/opt/homebrew/etc/php/8.5/php.ini      # if the path differs, run `php --ini`
sed -i '' 's/^upload_max_filesize = .*/upload_max_filesize = 120M/' "$PHPINI"
sed -i '' 's/^post_max_size = .*/post_max_size = 120M/' "$PHPINI"
sed -i '' 's/^memory_limit = .*/memory_limit = 512M/' "$PHPINI"
```

### 4b. Switch to production mode

```bash
# 🖧 ON THE MINI
cd ~/tips-from-the-garden
sed -i '' 's/^APP_ENV=.*/APP_ENV=production/' .env
sed -i '' 's/^APP_DEBUG=.*/APP_DEBUG=false/' .env
php artisan config:clear   # see the gotcha below before you cache anything
```

> ⚠️ **Do NOT run `php artisan route:cache` on this app** — it has a closure route
> (the logout handler in `routes/web.php`), and route caching refuses to
> serialize closures. It will error. `config:cache` and `view:cache` are fine.
>
> ⚠️ **Cached-config gotcha:** if you *do* run `php artisan config:cache` (a perf
> win), then **`.env` edits do nothing** until you re-run `config:cache` (or
> `config:clear`). During this setup phase we're leaving config **uncached** so
> `.env` stays live-editable — `APP_DEBUG=false` already covers the security need.
> Cache it once everything (incl. Postmark) is final.

### 4c. Background services that survive reboots

Two LaunchAgents keep the **web server** and **queue worker** running and
auto-restart them. **Requires the mini to auto-login to the desktop** (System
Settings → Users & Groups → Automatic login) or they won't start after a reboot.

Create **`~/Library/LaunchAgents/com.tipsfromthegarden.web.plist`**:
```xml
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0"><dict>
  <key>Label</key><string>com.tipsfromthegarden.web</string>
  <key>ProgramArguments</key><array>
    <string>/opt/homebrew/bin/php</string>
    <string>artisan</string><string>serve</string>
    <string>--host=127.0.0.1</string><string>--port=8000</string>
  </array>
  <key>WorkingDirectory</key><string>/Users/jdg/tips-from-the-garden</string>
  <key>EnvironmentVariables</key><dict>
    <key>PATH</key><string>/opt/homebrew/bin:/usr/bin:/bin:/usr/sbin:/sbin</string>
    <key>PHP_CLI_SERVER_WORKERS</key><string>4</string>
  </dict>
  <key>RunAtLoad</key><true/><key>KeepAlive</key><true/>
  <key>StandardOutPath</key><string>/Users/jdg/tips-from-the-garden/storage/logs/web.log</string>
  <key>StandardErrorPath</key><string>/Users/jdg/tips-from-the-garden/storage/logs/web.log</string>
</dict></plist>
```

Create **`~/Library/LaunchAgents/com.tipsfromthegarden.queue.plist`**:
```xml
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE plist PUBLIC "-//Apple//DTD PLIST 1.0//EN" "http://www.apple.com/DTDs/PropertyList-1.0.dtd">
<plist version="1.0"><dict>
  <key>Label</key><string>com.tipsfromthegarden.queue</string>
  <key>ProgramArguments</key><array>
    <string>/opt/homebrew/bin/php</string>
    <string>artisan</string><string>queue:work</string>
    <string>--timeout=3600</string><string>--tries=3</string>
    <string>--sleep=3</string><string>--rest=1</string>
  </array>
  <key>WorkingDirectory</key><string>/Users/jdg/tips-from-the-garden</string>
  <key>EnvironmentVariables</key><dict>
    <key>PATH</key><string>/opt/homebrew/bin:/usr/bin:/bin:/usr/sbin:/sbin</string>
  </dict>
  <key>RunAtLoad</key><true/><key>KeepAlive</key><true/>
  <key>StandardOutPath</key><string>/Users/jdg/tips-from-the-garden/storage/logs/queue.log</string>
  <key>StandardErrorPath</key><string>/Users/jdg/tips-from-the-garden/storage/logs/queue.log</string>
</dict></plist>
```

Load them:
```bash
# 🖧 ON THE MINI
launchctl bootstrap gui/$(id -u) ~/Library/LaunchAgents/com.tipsfromthegarden.web.plist
launchctl bootstrap gui/$(id -u) ~/Library/LaunchAgents/com.tipsfromthegarden.queue.plist
launchctl list | grep tipsfromthegarden        # confirm both are listed
```

Controls for later: `launchctl kickstart -k gui/$(id -u)/com.tipsfromthegarden.queue`
(restart — do this after every deploy) · `launchctl bootout gui/$(id -u)/com.tipsfromthegarden.web` (stop).

> **Note on Herd:** the mini has no Herd, and the `php artisan serve` agent above
> is the simplest fully-headless way to serve it. You *could* instead install
> Herd on the mini to serve the site (nicer php-fpm, but it's a GUI app needing
> the desktop session) — if you do, skip the **web** plist above but still create
> the **queue** plist and still do the tunnel (Step 5). Herd doesn't run the
> queue worker or the tunnel for you. The cloudflared tunnel is installed as its
> own system service (Step 5), not as a LaunchAgent.

---

## Step 5 — Stable URL: domain + named tunnel

The quick tunnel (Step 3) changes URL on restart. For a permanent address — and
for the `memos@` email + Postmark webhook — you need a domain on Cloudflare and a
**named** tunnel.

1. **Domain onto Cloudflare** — register (~$10/yr) or move an existing domain's
   nameservers to Cloudflare; dashboard → add site.
2. **Create the tunnel** — Cloudflare **Zero Trust** dashboard → Networks →
   Tunnels → *Create a tunnel* → **Cloudflared** → name it `garden`. Copy the
   token it shows.
3. **Install it on the mini as a system service** (persists across reboots):
   ```bash
   # 🖧 ON THE MINI
   sudo cloudflared service install <TOKEN_FROM_DASHBOARD>
   ```
4. **Route a hostname** — in the tunnel's *Public Hostname* tab: add
   `garden.yourdomain.com` → service **HTTP** → `localhost:8000`.
5. **Point the app at the real URL:**
   ```bash
   # 🖧 ON THE MINI
   cd ~/tips-from-the-garden
   sed -i '' 's|^APP_URL=.*|APP_URL=https://garden.yourdomain.com|' .env
   php artisan config:cache
   ```

The app already trusts proxy headers (`bootstrap/app.php`), so HTTPS and signed
magic-login links work correctly behind the tunnel.

---

## Step 6 — Real email (Postmark) ✅ DONE

Configured and verified end-to-end. For reference, here's what's in place:

**Outbound** — Postmark SMTP, set in the mini's `.env`:
```ini
MAIL_MAILER=smtp
MAIL_HOST=smtp.postmarkapp.com
MAIL_PORT=587
MAIL_USERNAME=<Postmark Server API Token>      # same token for both
MAIL_PASSWORD=<Postmark Server API Token>
MAIL_FROM_ADDRESS="hello@manorhousegardens.org"
MAIL_REPLY_TO_ADDRESS=visit@manorhousegardens.org   # replies forward to your Yahoo
INBOUND_EMAIL_ADDRESS=memos@manorhousegardens.org   # shown on the homepage
POSTMARK_INBOUND_TOKEN=<secret matching the ?token= in the Postmark webhook URL>
```
(Domain `manorhousegardens.org` is DKIM + Return-Path verified in Postmark; those
records were added in Cloudflare DNS, MX/Email-Routing untouched.)

**Inbound (`memos@` door)** — a **Cloudflare Email Routing** rule forwards
`memos@manorhousegardens.org` → the Postmark inbound address; Postmark's inbound
webhook posts to `https://journal.manorhousegardens.org/webhooks/postmark?token=…`.
The app validates the token and runs the pipeline. Verified: real audio in →
article out → emails sent.

**Two Cloudflare gotchas hit during setup (both handled):**

1. **Email obfuscation** — Cloudflare's Scrape Shield was rewriting the on-page
   `memos@…` address into a `[email protected]` JS link. Fixed in the blade by
   wrapping it in `<!--email_off-->…<!--/email_off-->`, which tells Cloudflare to
   leave it alone. (Alternatively: Scrape Shield → Email Address Obfuscation → off.)
2. **Bot challenge on the webhook** — a programmatic POST with a `Python-urllib`
   user-agent got a 403 from Cloudflare's bot detection. Real Postmark POSTs use a
   normal UA + known IPs and pass fine, but see **Step 8** to make it bulletproof.

After any `.env` change here: `php artisan config:clear` (config is intentionally
left uncached — see Step 4b).

---

## Step 7 — (Optional) the `/admin` back-office

The gardener never needs this; it's your console for templates/submissions.
`/admin` currently 404s because Twill isn't installed:

```bash
# 🖧 ON THE MINI
cd ~/tips-from-the-garden
php artisan twill:superadmin    # create your admin login
php artisan config:cache
```

Then visit `https://journal.manorhousegardens.org/admin`.

---

## Step 8 — (Recommended) shield the webhook from Cloudflare bot rules

Inbound email depends on Postmark being able to POST to
`/webhooks/postmark`. It works today, but Cloudflare's Bot Fight Mode / WAF can
occasionally challenge automated POSTs. To guarantee Postmark is never blocked,
add a **skip rule** in the Cloudflare dashboard (zone `manorhousegardens.org`):

- **Security → WAF → Custom rules → Create rule** (or **Settings → Bots**):
  - **If** `URI Path equals /webhooks/postmark` (and optionally `Hostname equals
    journal.manorhousegardens.org`)
  - **Then** choose **Skip** → tick **All managed rules**, **Bot Fight Mode**, and
    **Security Level**.
- Deploy.

This leaves the rest of the site protected while letting the webhook through. The
app still secures the endpoint itself via the `?token=` secret, so skipping
Cloudflare's bot checks here is safe.

**Confirm inbound for real:** email a short voice memo from a phone to
`memos@manorhousegardens.org`, then on the mini watch it land:
`tail -f storage/logs/queue.log` and check `/admin` or the DB for a new
`source=email` submission going `received → ready`.

---

## Operations

### Deploy a code change (laptop → mini)

When you change code on the laptop, run the deployment script:

```bash
# 🖥️ ON THE LAPTOP
cd /Users/jamesgillispie/Websites/tips-from-the-garden
./deploy.sh
```

`deploy.sh` uses the local SSH alias `jdgs-mac-mini`. Define it in `~/.ssh/config`
with user `jdg` and the Mini's Tailscale address; keep addresses out of the repo.

The Mini is meant to accept SSH keys only (see
[Key-only SSH](#key-only-ssh-from-the-laptop-once)). The shared `mini-ssh.sh`
helper uses SSH batch mode in noninteractive runners, and still allows one
password prompt in a terminal for a Mini that hasn't been switched yet. An
authentication failure stops setup or deployment before installation or code
sync begins. The helper does not change your SSH configuration.

The script checks PHP, Composer, Node, npm, the Imagick PHP extension, and
FFmpeg/FFprobe startup before syncing. Both remote commands explicitly add `/opt/homebrew/bin` and
`/opt/homebrew/sbin` to `PATH`:
an SSH command does not inherit your interactive terminal's environment, and
calling Composer by its full path still requires `php` on `PATH` (likewise
`node` for npm).

The sync excludes `bootstrap/cache/*.php`, `storage/`, SQLite database files
and sidecars, `public/hot`, and `public/storage`, as well as the server's `.env`,
dependencies, and built assets. Generated Laravel package manifests can name
development-only providers that are absent on the Mini. Composer's configured
`post-autoload-dump` hook clears and rebuilds those manifests on the server;
the remaining deployment steps clear and rebuild Laravel caches. A final HTTP
check follows the homepage redirect to login and must succeed before the script
prints `Done`.

For the September 2026 failure and validation status, see
[deployment troubleshooting notes](docs/deploy-mini-php-path-2026-09-07.md).

> The IMPORTANT bit: **always restart the queue worker after a deploy**
> (`kickstart` above) — workers hold old code in memory until restarted.
>
> Longer term, consider committing to GitHub and deploying via `git pull` instead
> of rsync. The remote (`git@github.com:jamesgillispie/tips-from-the-garden.git`)
> exists, but **today's work is uncommitted on the laptop** — commit it when you can.

### Required PHP extension: Imagick

`composer.json` requires `ext-imagick` because `PhotoStorer` uses it to resize
photos, convert them to JPEG, and strip metadata. The Mini's PHP 8.5.7 was
confirmed in the deployment output on 2026-09-07, but Imagick was missing.
Install the extension on the Mini using its Homebrew PHP. Keep the application's
locked dependencies and platform requirements intact.

Run this from the **laptop project directory**, after exiting any SSH session:

```bash
bash setup-mini-imagick.sh && ./deploy.sh
```

The setup script logs into `jdgs-mac-mini` and targets its Homebrew PHP 8.5.
If Imagick cannot load, it backs up the existing `20-imagick.ini` beside the
original with a `.backup.XXXXXX` suffix and comments out that file while
installing. It installs ImageMagick and pkgconf and resolves the running PHP's
extension directory through any Homebrew symlinks. If an installed Imagick
binary already loads, it enables that binary. Otherwise it downloads the
official Imagick 3.8.1 source release, builds it with PHP's `phpize` tool, and
copies the verified module directly into the active extension directory.
An existing unloadable module is backed up before replacement. Build files
are retained in the printed temporary directory for troubleshooting.

This direct installation handles the Mini's PEAR error `failed to mkdir
/opt/homebrew/Cellar/php/8.5.7/pecl/20250925` after successful compilation.
It does not use or update PECL's installation registry; PHP loading the module
and Composer's platform check are the verification steps.

The script verifies the compiled binary loads before writing
`extension=imagick.so`. It then verifies JPEG encoding, HEIC support, and the
locked Composer platform requirements. If Imagick already loads, installation
and configuration edits are skipped and the verification still runs. On an
installation failure, the previous configuration remains in the reported
backup and the missing extension stays disabled in `20-imagick.ini`.

The `&&` starts deployment only when setup succeeds. Deployment restarts the
web and queue services so they load the extension. The diagnostic captured
on 2026-09-07 at 20:37 UTC confirms Imagick now loads in the Mini's PHP 8.5.7.
The homepage subsequently returned HTTP 200, but a recording still failed;
a successful homepage check alone does not verify the queued pipeline.

Sources: [Imagick 3.8.1 PHP 8.5 compilation fix](https://pecl.php.net/package/imagick/3.8.1),
[Homebrew ImageMagick and its libheif dependency](https://formulae.brew.sh/formula/imagemagick),
[PHP extension compilation with phpize](https://www.php.net/manual/en/install.pecl.phpize.php),
and [Composer's platform check](https://getcomposer.org/doc/03-cli.md#check-platform-reqs).

### Key-only SSH (from the laptop, once)

Turns off password and keyboard-interactive login on the Mini, so only your
SSH key gets in. Connect Tailscale to the Mini's network first, then:

```bash
# 🖥️ ON THE LAPTOP, in macOS Terminal
cd /Users/jamesgillispie/Websites/tips-from-the-garden
bash harden-mini-ssh.sh
```

It asks for the Mini password at most twice: once for `ssh-copy-id` if your key
isn't installed yet, and once for `sudo`. In order, it:

1. Proves key login works before changing anything on the Mini.
2. Writes `/etc/ssh/sshd_config.d/000-garden-key-only.conf`, validates it with
   `sshd -t`, and checks `sshd -T` shows passwords off. Otherwise it removes the file.
3. Arms a 3-minute root timer on the Mini that deletes the file unless the
   laptop confirms that a fresh connection works with the key and is refused
   with a password. If anything goes wrong, password login comes back by itself.
4. Updates the `jdgs-mac-mini` entry in `~/.ssh/config` to use
   `~/.ssh/id_ed25519` (a timestamped backup is kept next to it).

macOS starts a new `sshd` for each connection, so no restart is needed and open
sessions stay connected. To restore password login:
`ssh jdgs-mac-mini 'sudo rm /etc/ssh/sshd_config.d/000-garden-key-only.conf'`.
Keep a backup way in, like Screen Sharing over Tailscale or physical access,
in case the laptop's key is lost.

### Diagnose a failed recording (from the laptop)

The flower error screen is the generic display for a submission whose status
is `failed`. The underlying exception is stored in `submissions.error`.
Run this in **macOS Terminal**, from the laptop project directory:

```bash
bash diagnose-mini.sh
```

The script reads the Mini's runtime configuration, launchd service listing,
transcription binary/model availability, and five most recent submissions
and failed jobs. It checks whether local audio still exists and whether each
submission has a transcript or article. It does not read recording contents,
transcript text, or article bodies. Selected configured credentials are
redacted from error messages, and the SQLite connection is set to query-only.

For native crashes, it also includes the transcription stack frames from
failed jobs, runs FFmpeg/FFprobe version checks and Whisper's help command,
and reads selected fields from the five latest `.ips` crash reports for those
programs. These startup checks do not load a model or process audio. A file
being present and executable does not guarantee its shared libraries can load.

The report is printed and saved locally to
`docs/mini-diagnostics-latest.md` only after a successful run. It does not
retry a job, dispatch a submission, or send email. Use the stored exception
to identify the failed stage before attempting another recording.

The 2026-09-07 report confirms recordings 34 and 35 remain stored but failed
before saving a transcript. The expanded report identifies FFmpeg/FFprobe
aborting because `libx265.216.dylib` is missing. The transcriber now preserves
the program name, signal number, and the end of native stderr for future
failures. See [the investigation](docs/recording-signal-6-2026-09-07.md).

### Repair FFmpeg's missing x265 library (from the laptop)

For the confirmed `Library not loaded: /opt/homebrew/opt/x265/lib/libx265.216.dylib`
failure, run this in macOS Terminal from the laptop project directory:

```bash
bash repair-mini-ffmpeg.sh
```

The helper refreshes Homebrew metadata and reinstalls `x265` and `ffmpeg` on
the Mini. It suppresses automatic upgrades of unrelated dependents and
automatic cleanup, while allowing the named formulae's required dependencies
to be installed or updated. It then checks native startup and verifies a
generated M4A tone converts to 16 kHz mono PCM WAV. It reports success only
after verifying the output format and duration, and removes its test files.

The conversion code starts FFmpeg and FFprobe afresh for each call, so replacing
the native programs takes effect on the next conversion. The helper does not
deploy application code, retry submissions, or send email. Old failed-job and
crash records remain historical evidence after the repair.

The user's successful run on 2026-09-07 installed x265 4.3 and FFmpeg 9.0.1_1.
Both native programs started, and the conversion check verified a one-second
16 kHz mono PCM WAV. The missing-library failure is fixed on the Mini. A short
recording through the website remains the check for full pipeline recovery.
The subsequent `./deploy.sh` run also completed successfully, including the
frontend build, cache refresh, queue/web service restarts, and public HTTP
check. The transcriber's improved crash reporting is deployed.

### Logs (on the mini)

```bash
# 🖧 ON THE MINI
tail -f storage/logs/laravel.log   # app errors
tail -f storage/logs/queue.log     # the pipeline worker
tail -f storage/logs/web.log       # the web server
```

### Health checks (on the mini)

```bash
# 🖧 ON THE MINI
launchctl list | grep tipsfromthegarden                            # services up?
curl -s -o /dev/null -w '%{http_code}\n' http://127.0.0.1:8000/    # app responding?
php artisan queue:work --once                                      # process one job by hand
```

### Troubleshooting

| Symptom | Look at |
|---|---|
| Submissions stuck at "Received" | queue worker down — `launchctl list \| grep queue`; `storage/logs/queue.log` |
| 500 in the browser | `storage/logs/laravel.log`; temporarily set `APP_DEBUG=true` + `config:clear` |
| ".env change did nothing" | config is cached — re-run `php artisan config:cache` |
| Upload rejected / fails | PHP upload limits (Step 4a); restart the web agent |
| Transcription fails | check `WHISPER_BINARY` / `WHISPER_MODEL` paths exist |
| Writing fails | API key/model in `.env`; `storage/logs/laravel.log` |
| Tunnel down | `sudo launchctl list \| grep cloudflared`; re-run service install |
| Nothing restarts after reboot | enable **automatic login** for the desktop user |

---

## Rough cost

| Item | Cost |
|---|---|
| Mac mini hosting | $0 (own it, already on) |
| Domain | ~$10/yr |
| Cloudflare Tunnel + Email Routing | free |
| Postmark | free tier (100 emails/mo ≈ 30–40 memos) |
| Anthropic API (Sonnet) | a few cents per article |

**≈ $1–2/month at testing volume, plus the domain.**
