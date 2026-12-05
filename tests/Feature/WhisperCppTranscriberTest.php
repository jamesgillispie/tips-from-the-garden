<?php

namespace Tests\Feature;

use App\Pipeline\Transcribers\WhisperCppTranscriber;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Process\Exception\ProcessSignaledException;
use Symfony\Component\Process\Process as SymfonyProcess;
use Tests\TestCase;

class WhisperCppTranscriberTest extends TestCase
{
    private string $directory;

    private ?string $wavPath = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/garden-whisper-test-'.bin2hex(random_bytes(8));
        File::makeDirectory($this->directory);
        File::put($this->directory.'/recording.webm', 'original recording fixture');
        File::put($this->directory.'/ffprobe', 'placeholder for the file-existence check');
        Process::preventStrayProcesses();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public static function crashingPrograms(): array
    {
        return [
            'conversion' => ['ffmpeg', 'ffmpeg'],
            'duration probe' => ['ffprobe', 'ffprobe'],
            'transcription' => ['whisper-cli', 'whisper.cpp'],
        ];
    }

    #[DataProvider('crashingPrograms')]
    public function test_signal_failures_identify_the_program_and_preserve_its_error(string $program, string $label): void
    {
        $nativeError = 'dyld: Library not loaded: /opt/homebrew/opt/fixture/lib/missing.dylib';
        $this->fakeTranscription($program, $nativeError);

        try {
            $this->transcriber()->transcribe($this->directory.'/recording.webm');
            $this->fail('The crashed subprocess must fail transcription.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString("{$label} terminated with signal 6", $e->getMessage());
            $this->assertStringContainsString($nativeError, $e->getMessage());
            $this->assertInstanceOf(ProcessSignaledException::class, $e->getPrevious());
        }

        $this->assertFileDoesNotExist($this->wavPath);
        $this->assertSame('original recording fixture', File::get($this->directory.'/recording.webm'));
    }

    public function test_the_end_of_long_native_errors_fits_in_the_submission_error_field(): void
    {
        $this->fakeTranscription('whisper-cli', str_repeat('initialization detail ', 250).'FATAL native assertion fixture');

        try {
            $this->transcriber()->transcribe($this->directory.'/recording.webm');
            $this->fail('The crashed subprocess must fail transcription.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('FATAL native assertion fixture', $e->getMessage());
            $this->assertLessThan(2000, mb_strlen($e->getMessage()));
        }
    }

    public function test_a_signal_without_stderr_still_identifies_the_program(): void
    {
        $this->fakeTranscription('ffmpeg');

        $this->expectExceptionMessage('ffmpeg terminated with signal 6. No diagnostic output was captured.');
        $this->transcriber()->transcribe($this->directory.'/recording.webm');
    }

    public function test_successful_transcription_returns_the_text_and_duration_and_cleans_up_the_wav(): void
    {
        $this->fakeTranscription();

        $result = $this->transcriber()->transcribe($this->directory.'/recording.webm');

        $this->assertSame('The arugula is growing.', $result->text);
        $this->assertSame(12.5, $result->durationSeconds);
        $this->assertFileDoesNotExist($this->wavPath);
        Process::assertRanTimes(fn () => true, 3);
    }

    private function transcriber(): WhisperCppTranscriber
    {
        return $this->app->makeWith(WhisperCppTranscriber::class, [
            'binary' => $this->directory.'/whisper-cli',
            'model' => $this->directory.'/model.bin',
            'ffmpeg' => $this->directory.'/ffmpeg',
            'promptHint' => 'arugula',
        ]);
    }

    private function fakeTranscription(?string $crashingProgram = null, string $errorOutput = ''): void
    {
        Process::fake(function (PendingProcess $process) use ($crashingProgram, $errorOutput) {
            $program = basename($process->command[0]);

            if ($program === 'ffmpeg') {
                $this->wavPath = end($process->command);
                File::put($this->wavPath, 'temporary WAV fixture');
            }

            if ($program === $crashingProgram) {
                $nativeProcess = $this->createMock(SymfonyProcess::class);
                $nativeProcess->method('getTermSignal')->willReturn(6);
                $nativeProcess->method('getErrorOutput')->willReturn($errorOutput);
                $nativeProcess->expects($this->never())->method('getOutput');

                throw new ProcessSignaledException($nativeProcess);
            }

            return Process::result(output: match ($program) {
                'ffmpeg' => '',
                'ffprobe' => '12.5',
                'whisper-cli' => "  The arugula is growing.\n",
                default => throw new RuntimeException("Unexpected program: {$program}"),
            });
        });
    }
}
