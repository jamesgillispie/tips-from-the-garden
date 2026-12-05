<?php

namespace App\Pipeline\Transcribers;

use App\Pipeline\Contracts\TranscriberContract;
use App\Pipeline\Data\TranscriptionResult;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessSignaledException;

class WhisperCppTranscriber implements TranscriberContract
{
    public function __construct(
        protected string $binary,
        protected string $model,
        protected string $ffmpeg,
        protected int $threads = 8,
        protected ?string $promptHint = null,
    ) {}

    public function transcribe(string $audioPath): TranscriptionResult
    {
        if (! is_file($audioPath)) {
            throw new RuntimeException("Audio file not found: {$audioPath}");
        }

        // whisper.cpp wants 16kHz mono WAV — voice memos arrive as m4a etc.
        $wavPath = sys_get_temp_dir().'/'.uniqid('tftg_', true).'.wav';

        try {
            $convert = $this->runProcess([
                $this->ffmpeg, '-y', '-i', $audioPath,
                '-ar', '16000', '-ac', '1', '-c:a', 'pcm_s16le',
                $wavPath,
            ], 300, 'ffmpeg');

            if (! $convert->successful()) {
                throw new RuntimeException('ffmpeg failed: '.$convert->errorOutput());
            }

            $duration = $this->probeDuration($audioPath);

            $command = [
                $this->binary,
                '-m', $this->model,
                '-f', $wavPath,
                '-t', (string) $this->threads,
                '--no-timestamps',
                '--language', 'auto',
            ];

            // A garden-vocabulary initial prompt biases whisper toward the right
            // spellings (e.g. "arugula", "Cherokee Purple") instead of phonetic
            // guesses. --carry-initial-prompt keeps the bias active across the
            // whole memo, not just the first decoding window.
            if ($this->promptHint !== null && $this->promptHint !== '') {
                $command[] = '--prompt';
                $command[] = $this->promptHint;
                $command[] = '--carry-initial-prompt';
            }

            $run = $this->runProcess($command, 3600, 'whisper.cpp');

            if (! $run->successful()) {
                throw new RuntimeException('whisper.cpp failed: '.$run->errorOutput());
            }

            $text = trim($run->output());

            if ($text === '') {
                throw new RuntimeException('whisper.cpp produced an empty transcript.');
            }

            return new TranscriptionResult(text: $text, durationSeconds: $duration);
        } finally {
            @unlink($wavPath);
        }
    }

    public function identifier(): string
    {
        return 'whisper_cpp:'.basename($this->model);
    }

    protected function probeDuration(string $audioPath): ?float
    {
        $ffprobe = str_replace('ffmpeg', 'ffprobe', $this->ffmpeg);

        if (! is_file($ffprobe)) {
            return null;
        }

        $probe = $this->runProcess([
            $ffprobe, '-v', 'error',
            '-show_entries', 'format=duration',
            '-of', 'default=noprint_wrappers=1:nokey=1',
            $audioPath,
        ], 60, 'ffprobe');

        return $probe->successful() ? (float) trim($probe->output()) : null;
    }

    protected function runProcess(array $command, int $timeout, string $program): ProcessResult
    {
        try {
            return Process::timeout($timeout)->run($command);
        } catch (ProcessSignaledException $e) {
            $stderr = trim($e->getProcess()->getErrorOutput());

            // Keep the native failure at the end of verbose startup output within
            // Submission::markFailed()'s 2,000-character error field. Never include
            // stdout, which may contain a transcript.
            $detail = $stderr === ''
                ? 'No diagnostic output was captured.'
                : Str::substr($stderr, -1600);

            throw new RuntimeException(
                "{$program} terminated with signal {$e->getSignal()}. {$detail}",
                previous: $e,
            );
        }
    }
}
