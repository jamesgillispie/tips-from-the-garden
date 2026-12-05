#!/usr/bin/env bash
# Read-only pipeline diagnostics. Run from the laptop in macOS Terminal.
set -euo pipefail

GARDEN_SCRIPT_DIR=$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)
source "$GARDEN_SCRIPT_DIR/mini-ssh.sh"
report_tmp=$(mktemp "${TMPDIR:-/tmp}/garden-mini-report.XXXXXX")

garden_mini_ssh jdgs-mac-mini /bin/bash -s <<'REMOTE' | tee "$report_tmp"
set -euo pipefail
export PATH="/opt/homebrew/bin:/opt/homebrew/sbin:$PATH"
ulimit -c 0
cd /Users/jdg/tips-from-the-garden

echo '# Mini pipeline diagnostics'
date -u '+Captured: %Y-%m-%d %H:%M:%S UTC'
echo
echo '## Services visible to the SSH session'
echo '```text'
launchctl list | awk 'NR == 1 || $3 == "com.tipsfromthegarden.queue" || $3 == "com.tipsfromthegarden.web"'
echo '```'
echo
echo '## Runtime and recent failures'
echo '```json'
/opt/homebrew/bin/php <<'PHP'
<?php
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$secrets = array_filter([
    config('app.key'),
    config('pipeline.anthropic.api_key'),
    config('services.postmark.token'),
    config('services.postmark.inbound_token'),
    config('mail.mailers.smtp.username'),
    config('mail.mailers.smtp.password'),
    config('filesystems.disks.s3.key'),
    config('filesystems.disks.s3.secret'),
], fn ($value) => is_string($value) && strlen($value) >= 8);
$redact = static function (?string $text) use ($secrets): ?string {
    return $text === null ? null : str_replace(array_values($secrets), '[redacted]', $text);
};

$db = Illuminate\Support\Facades\DB::connection();
if ($db->getDriverName() === 'sqlite') {
    $db->statement('PRAGMA query_only = ON');
}
$disk = config('pipeline.audio.disk');
$report = [
    'php' => PHP_VERSION,
    'php_binary' => PHP_BINARY,
    'php_ini' => php_ini_loaded_file(),
    'imagick_loaded' => extension_loaded('imagick'),
    'config_cached' => $app->configurationIsCached(),
    'database_driver' => $db->getDriverName(),
    'queue_connection' => config('queue.default'),
    'transcriber' => config('pipeline.transcriber'),
    'writer' => config('pipeline.writer'),
    'writer_model' => config('pipeline.'.config('pipeline.writer').'.model'),
    'anthropic_key_configured' => filled(config('pipeline.anthropic.api_key')),
    'mail_driver' => config('mail.default'),
    'audio_disk' => $disk,
    'transcription_files' => [],
    'recent_submissions' => [],
    'recent_failed_jobs' => [],
    'program_startup_checks' => [],
    'recent_native_crashes' => [],
];

foreach (['binary', 'ffmpeg', 'model'] as $key) {
    $path = config('pipeline.whisper_cpp.'.$key);
    $report['transcription_files'][$key] = [
        'path' => $path,
        'readable' => is_string($path) && is_file($path) && is_readable($path),
        'executable' => $key === 'model' ? null : (is_string($path) && is_executable($path)),
    ];
}

foreach ($db->table('submissions')->whereNull('deleted_at')->orderByDesc('id')->limit(5)
    ->get(['id', 'created_at', 'updated_at', 'source', 'status', 'error', 'audio_path']) as $row) {
    $audioExists = null;
    if ($row->audio_path && config('filesystems.disks.'.$disk.'.driver') === 'local') {
        $audioExists = Illuminate\Support\Facades\Storage::disk($disk)->exists($row->audio_path);
    }
    $report['recent_submissions'][] = [
        'id' => $row->id,
        'created_at' => $row->created_at,
        'updated_at' => $row->updated_at,
        'source' => $row->source,
        'status' => $row->status,
        'error' => $redact($row->error),
        'audio_file_exists' => $audioExists,
        'transcript_saved' => $db->table('transcripts')->where('submission_id', $row->id)->exists(),
        'article_saved' => $db->table('articles')->where('submission_id', $row->id)->whereNull('deleted_at')->exists(),
    ];
}

if ($db->getSchemaBuilder()->hasTable('failed_jobs')) {
    foreach ($db->table('failed_jobs')->orderByDesc('id')->limit(5)->get(['failed_at', 'queue', 'exception']) as $job) {
        $report['recent_failed_jobs'][] = [
            'failed_at' => $job->failed_at,
            'queue' => $job->queue,
            'exception' => $redact(strtok($job->exception, "\n") ?: ''),
            'transcription_stack' => array_values(array_filter(
                explode("\n", $redact($job->exception)),
                static fn (string $line) => str_contains($line, '/WhisperCppTranscriber.php(')
                    || str_contains($line, '/TranscribeAudio.php('),
            )),
        ];
    }
}

// Startup checks do not load a model or open a recording.
$ffmpeg = config('pipeline.whisper_cpp.ffmpeg');
foreach ([
    'ffmpeg' => [$ffmpeg, '-version'],
    'ffprobe' => [str_replace('ffmpeg', 'ffprobe', $ffmpeg), '-version'],
    'whisper' => [config('pipeline.whisper_cpp.binary'), '--help'],
] as $name => $command) {
    $process = new Symfony\Component\Process\Process($command, timeout: 15);
    $failure = null;
    try {
        $process->run();
    } catch (Throwable $e) {
        $failure = $e->getMessage();
    }
    $report['program_startup_checks'][$name] = [
        'path' => $command[0],
        'resolved_path' => realpath($command[0]) ?: null,
        'exit_code' => $process->getExitCode(),
        'error' => $redact($failure),
        'stdout' => Illuminate\Support\Str::limit($process->getOutput(), 1000),
        'stderr' => Illuminate\Support\Str::limit($process->getErrorOutput(), 4000),
    ];
}

// Read only the crash records belonging to the three transcription programs.
$crashFiles = [];
$crashDirectories = ['/Library/Logs/DiagnosticReports'];
if ($userHome = getenv('HOME')) {
    $crashDirectories[] = $userHome.'/Library/Logs/DiagnosticReports';
}
foreach ($crashDirectories as $directory) {
    foreach (['ffmpeg', 'ffprobe', 'whisper-cli'] as $name) {
        foreach (glob($directory.'/'.$name.'-*.ips') ?: [] as $path) {
            if (is_readable($path)) {
                $crashFiles[$path] = filemtime($path);
            }
        }
    }
}
arsort($crashFiles);
foreach (array_slice(array_keys($crashFiles), 0, 5) as $path) {
    $contents = file_get_contents($path, false, null, 0, 2 * 1024 * 1024);
    // Apple's .ips format has one metadata JSON line followed by the report JSON.
    $parts = explode("\n", $contents, 2);
    $crash = json_decode($parts[1] ?? '', true);
    if (! is_array($crash)) {
        continue;
    }
    $report['recent_native_crashes'][] = [
        'file' => basename($path),
        'process' => $crash['procName'] ?? null,
        'captured_at' => $crash['captureTime'] ?? null,
        'os_version' => $crash['osVersion'] ?? null,
        'exception' => $crash['exception'] ?? null,
        'termination' => $crash['termination'] ?? null,
        'application_specific_information' => $crash['asi'] ?? null,
    ];
}

echo $redact(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR)), "\n";
PHP
echo '```'
REMOTE

mv "$report_tmp" "$GARDEN_SCRIPT_DIR/docs/mini-diagnostics-latest.md"
echo "Report saved to $GARDEN_SCRIPT_DIR/docs/mini-diagnostics-latest.md"
