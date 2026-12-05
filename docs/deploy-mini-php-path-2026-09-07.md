# Mini deployment and recording failure investigation

Date: 2026-09-07

## Evidence

- The reported deployment completed rsync, then stopped at
  `/opt/homebrew/bin/composer install` with `env: php: No such file or directory`.
  An absolute Composer path does not supply the interpreter's search path.
- The user's `MINI="jdgs-mac-mini"` change is preserved. A current local
  `ssh -G jdgs-mac-mini` check resolves user `jdg`, the Mini's Tailscale host, and
  `IdentitiesOnly yes`.
- An initial external GET to `https://journal.manorhousegardens.org/` returned
  HTTP 500. A later GET during the recording-failure investigation returned
  HTTP 200.
- The previous rsync filters allowed `bootstrap/cache/packages.php` and
  `bootstrap/cache/services.php` from the laptop onto the server. Both local
  files reference `NunoMaduro\Collision\Adapters\Laravel\CollisionServiceProvider`,
  which belongs to the development dependency `nunomaduro/collision`.
- An authenticated remote inspection was unavailable: the read-only batch SSH
  check reached the Mini but returned `Permission denied
  (publickey,password,keyboard-interactive)`. Direct remote inspection remains
  unavailable; the following toolchain evidence comes from the user's rerun.
- The user's rerun confirmed the PATH fix: `/opt/homebrew/bin/php` runs PHP
  8.5.7; Composer 2.10.1, Node 25.6.1, and npm 11.9.0 also run. Composer then
  stopped because the required `ext-imagick` extension was missing. Its loaded
  configuration is `/opt/homebrew/etc/php/8.5/php.ini`.
- A subsequent user check read `20-imagick.ini`, but PHP could not find
  `/opt/homebrew/lib/php/pecl/20250925/imagick.so`. Enabling the extension did
  not install its binary.
- The subsequent setup run compiled Imagick successfully, then PEAR failed
  while installing it: `ERROR: failed to mkdir
  /opt/homebrew/Cellar/php/8.5.7/pecl/20250925`, with `mkdir(): File exists`.
  This is still an installation failure. The helper stopped, so the chained
  deployment did not start. The exact state of that remote path has not been
  inspected directly.
- The subsequent noninteractive setup attempt failed SSH authentication with
  `Too many authentication failures`, before the setup commands ran. Current
  `ssh -G` output selects password authentication. The user can supply that
  password in macOS Terminal; the failed tool-runner attempt did not do so.
- The user now sees the generic failed-submission screen after recording.
  `resources/views/livewire/submission-status.blade.php` displays that screen
  when the submission is failed. `Submission::markFailed()` stores the actual
  exception in `submissions.error`.
- The user's diagnostic captured at 2026-09-07 20:37:11 UTC confirms Imagick
  loads, both launchd services have PIDs, and recordings 34 and 35 still exist.
  Both failed with `The process has been signaled with signal "6".` before
  saving a transcript. The native binaries and model exist, but their ability
  to start was not covered by that first report. See the
  [recording crash investigation](recording-signal-6-2026-09-07.md).
- The expanded report at 20:49:27 UTC identifies the crash: FFmpeg and FFprobe
  8.1.1 cannot load `/opt/homebrew/opt/x265/lib/libx265.216.dylib`, including
  through the active `x265/4.3` path. The failed-job stack points to FFmpeg
  conversion, and macOS crash reports confirm a missing library at launch.
  Whisper's help command starts successfully.

The rerun confirms the interpreter search path problem is resolved, and the
latest diagnostic confirms Imagick is loaded. Password authentication works
from the user's Terminal. The homepage is responding, while transcription
still fails because a subprocess aborts. A copied development
package cache was a candidate for the earlier HTTP 500; its cause was not
confirmed from server logs.

## Changes

- Export Homebrew's bin directories on PATH for both SSH commands.
- Check PHP, Composer, Node, and npm before rsync changes the server's code.
- Check that Imagick loads in the same Homebrew PHP used for deployment; fail
  before rsync with a pointer to the installation instructions if it does not.
- Exclude generated Laravel caches, runtime storage, SQLite files and sidecars,
  the Vite development marker, and the public storage symlink from the sync.
- Preserve root-anchored excludes so `resources/views/vendor/` still deploys.
- Check the public homepage, following redirects, before reporting success.
- Make the operations runbook use `./deploy.sh` as its deployment procedure.
- Document installation of ImageMagick and Imagick 3.8.1 on the Mini, enabling
  it for PHP 8.5, and checking HEIC support and Composer platform requirements.
- Provide `setup-mini-imagick.sh` so one laptop command handles installation,
  configuration, and verification. It backs up the troubleshooting INI file,
  checks that PHP and php-config versions match, resolves the active extension
  directory, and enables only a binary that loads. After the PEAR install error,
  it was changed to reuse a loadable installed binary or build the official
  release with phpize and install the module directly. Existing unloadable
  modules are backed up before replacement.
- Share SSH handling through `mini-ssh.sh`: allow one password prompt in a
  terminal, use batch mode otherwise, and explain authentication failures.
  The rsync transport also limits password attempts to one.
- Add `diagnose-mini.sh` to read runtime details, transcription dependencies,
  recent submission errors, stage completion, audio existence, and failed-job
  summaries. It redacts selected configured credentials and sets SQLite to
  query-only. A successful report is saved locally as
  `docs/mini-diagnostics-latest.md`; a failed run preserves an existing report.

Composer already invokes Laravel's `ComposerScripts::postAutoloadDump`, which
clears cached config, services, and package manifests before package discovery.
A successful rerun therefore regenerates those caches for the installed
production dependencies. No direct database or application-content repair is
part of this change.

The recording screen alone does not identify the failed stage. Transcription,
writing, or delivery can fail the submission. Imagick is needed for photo
processing, but `PhotoStorer` catches photo errors and skips the photo, so the
missing extension is not sufficient evidence for this recording failure.
The diagnostic does not retry jobs, run a real pipeline, or send email.

The app's `PhotoStorer` instantiates Imagick for photo re-encoding and metadata
stripping. [ADR 0003](adr/0003-photos-reencoded-originals-discarded.md) also calls
for HEIF support. [Imagick 3.8.1](https://pecl.php.net/package/imagick/3.8.1)
includes the PHP 8.5 compilation fix, and
[Homebrew's ImageMagick](https://formulae.brew.sh/formula/imagemagick) depends on
libheif. Follow [the runbook](../DEPLOYMENT.md#required-php-extension-imagick) to
install and enable the extension; the application requirements remain intact.

[PHP documents the phpize build process](https://www.php.net/manual/en/install.pecl.phpize.php).
[PEAR's builder](https://github.com/pear/pear-core/blob/master/PEAR/Builder.php)
uses a temporary `INSTALL_ROOT`; its successful compilation output does not
establish that the module reached PHP's runtime directory.

## Validation and next run

Local validation passed:

- `bash -n deploy.sh` and `git diff --check`.
- An isolated execution of the script with a minimal remote PATH and stubbed
  deployment tools: Composer's env shebang found PHP and npm's found Node.
- Missing remote PHP stopped execution before rsync; a failed build stopped
  before migrations and service restarts; a failed HTTP check prevented `Done`.
- A real local rsync between temporary fixture directories preserved server
  caches, SQLite files and sidecars, storage, and `.env`, while still copying
  application code, migrations, and `resources/views/vendor/`.
- Follow-up isolated checks confirmed that missing Imagick stops before rsync
  with the runbook pointer, while enabled Imagick allows the sync stage to
  start. The Imagick installation command blocks also passed shell syntax
  checks; the installation commands themselves were not executed.
- The earlier PECL-based setup helper passed isolated checks for a successful installation,
  an already enabled extension, PECL failure, a missing output binary, mismatched
  PHP build tools, a binary that fails to load, missing HEIC support, and failed
  Composer platform requirements. Config backups retained their original
  contents, and unsuccessful cases never reported setup completion.
- The revised direct-build helper passed eleven isolated cases: installation
  through a Homebrew-style symlink into an existing API directory, an already
  enabled extension, enabling an existing binary, replacing an unloadable
  binary with a backup, download failure, build failure, invalid build output,
  mismatched build tools, an obstructed destination directory, missing HEIC
  support, and failed platform requirements. These checks used real local
  symlinks, tar extraction, directory creation, and module copying; remote
  commands, downloads, compilation, and PHP module loading were simulated.
- The official Imagick 3.8.1 release archive was downloaded separately and
  inspected: the expected source directory, `config.m4`, and C sources are
  present, and `php_imagick.h` declares version `3.8.1` without needing PEAR
  task substitution. The embedded PHP verification also passed syntax checking.
- Shell syntax and the embedded PHP verification syntax passed. A macOS Bash
  3.2 issue with an unbraced variable immediately followed by a Unicode ellipsis
  was reproduced, fixed, and covered by the successful execution checks.
- The diagnostic's PHP passed syntax checking and an isolated Laravel/SQLite
  fixture check: stored and missing audio, transcript/article completion,
  soft-deleted records, executable/model availability, credential redaction,
  omission of content and email fields, and SQLite rejecting subsequent writes.
- Mock SSH checks passed for terminal versus noninteractive options, exit-code
  propagation, report saving, and preservation of an earlier report after a
  failure. Authentication failure stopped setup and deployment before rsync.
- All four shell scripts passed `bash -n`, and `git diff --check` passed.

The execution checks intercepted SSH, deployment commands, and HTTP checks;
they made no live changes and ran no application jobs. The deployment changes
initially required no application test suite or asset build. The subsequent
transcription error-handling change was checked with 16 targeted tests; the
details are in the recording investigation. The latest external homepage check
returned HTTP 200, and the user's later diagnostic confirms Imagick loads.
The native crash is now identified. The user's successful
`repair-mini-ffmpeg.sh` run installed x265 4.3 and FFmpeg 9.0.1_1, verified
FFmpeg/FFprobe startup, and converted a generated M4A tone into a one-second
16 kHz mono PCM WAV on the Mini. The missing-library failure is fixed; full
recording-to-entry recovery remains pending a short test through the website.

The user then supplied successful `./deploy.sh` output: tool preflight, rsync,
Composer install, Vite build, Laravel cache refresh, queue/web service restarts,
and the live HTTP check all completed. The application error-reporting change
is deployed. Four high-severity npm audit findings, two abandoned Azure storage
packages, and a CSS optimization warning remain separate follow-up items.

From the laptop project directory, run setup before deployment:

```bash
bash setup-mini-imagick.sh && ./deploy.sh
```

To inspect the recording failure, run this in macOS Terminal from the laptop
project directory. Enter the Mini's password when prompted:

```bash
bash diagnose-mini.sh
```
