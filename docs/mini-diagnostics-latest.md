# Mini pipeline diagnostics
Captured: 2026-09-07 20:49:27 UTC

## Services visible to the SSH session
```text
PID	Status	Label
86462	0	com.tipsfromthegarden.queue
86464	0	com.tipsfromthegarden.web
```

## Runtime and recent failures
```json
{
    "php": "8.5.7",
    "php_binary": "/opt/homebrew/Cellar/php/8.5.7/bin/php",
    "php_ini": "/opt/homebrew/etc/php/8.5/php.ini",
    "imagick_loaded": true,
    "config_cached": true,
    "database_driver": "sqlite",
    "queue_connection": "database",
    "transcriber": "whisper_cpp",
    "writer": "anthropic",
    "writer_model": "claude-sonnet-4-6",
    "anthropic_key_configured": true,
    "mail_driver": "smtp",
    "audio_disk": "local",
    "transcription_files": {
        "binary": {
            "path": "/opt/homebrew/bin/whisper-cli",
            "readable": true,
            "executable": true
        },
        "ffmpeg": {
            "path": "/opt/homebrew/bin/ffmpeg",
            "readable": true,
            "executable": true
        },
        "model": {
            "path": "/opt/homebrew/share/whisper-cpp/ggml-large-v3-turbo.bin",
            "readable": true,
            "executable": null
        }
    },
    "recent_submissions": [
        {
            "id": 35,
            "created_at": "2026-09-07 20:18:05",
            "updated_at": "2026-09-07 20:18:07",
            "source": "record",
            "status": "failed",
            "error": "The process has been signaled with signal \"6\".",
            "audio_file_exists": true,
            "transcript_saved": false,
            "article_saved": false
        },
        {
            "id": 34,
            "created_at": "2026-09-07 20:17:31",
            "updated_at": "2026-09-07 20:17:33",
            "source": "record",
            "status": "failed",
            "error": "The process has been signaled with signal \"6\".",
            "audio_file_exists": true,
            "transcript_saved": false,
            "article_saved": false
        },
        {
            "id": 33,
            "created_at": "2026-08-28 18:55:16",
            "updated_at": "2026-08-28 18:55:26",
            "source": "record",
            "status": "ready",
            "error": null,
            "audio_file_exists": true,
            "transcript_saved": true,
            "article_saved": true
        },
        {
            "id": 32,
            "created_at": "2026-08-28 18:51:59",
            "updated_at": "2026-08-28 18:52:15",
            "source": "record",
            "status": "ready",
            "error": null,
            "audio_file_exists": true,
            "transcript_saved": true,
            "article_saved": true
        },
        {
            "id": 31,
            "created_at": "2026-08-01 16:31:48",
            "updated_at": "2026-08-01 16:32:03",
            "source": "record",
            "status": "ready",
            "error": null,
            "audio_file_exists": true,
            "transcript_saved": true,
            "article_saved": true
        }
    ],
    "recent_failed_jobs": [
        {
            "failed_at": "2026-09-07 20:18:07",
            "queue": "default",
            "exception": "Symfony\\Component\\Process\\Exception\\ProcessSignaledException: The process has been signaled with signal \"6\". in /Users/jdg/tips-from-the-garden/vendor/symfony/process/Process.php:492",
            "transcription_stack": [
                "#3 /Users/jdg/tips-from-the-garden/app/Pipeline/Transcribers/WhisperCppTranscriber.php(30): Illuminate\\Process\\PendingProcess->run(''/opt/homebrew/...')",
                "#4 /Users/jdg/tips-from-the-garden/app/Jobs/TranscribeAudio.php(36): App\\Pipeline\\Transcribers\\WhisperCppTranscriber->transcribe('/Users/jdg/tips...')"
            ]
        },
        {
            "failed_at": "2026-09-07 20:17:33",
            "queue": "default",
            "exception": "Symfony\\Component\\Process\\Exception\\ProcessSignaledException: The process has been signaled with signal \"6\". in /Users/jdg/tips-from-the-garden/vendor/symfony/process/Process.php:492",
            "transcription_stack": [
                "#3 /Users/jdg/tips-from-the-garden/app/Pipeline/Transcribers/WhisperCppTranscriber.php(30): Illuminate\\Process\\PendingProcess->run(''/opt/homebrew/...')",
                "#4 /Users/jdg/tips-from-the-garden/app/Jobs/TranscribeAudio.php(36): App\\Pipeline\\Transcribers\\WhisperCppTranscriber->transcribe('/Users/jdg/tips...')"
            ]
        }
    ],
    "program_startup_checks": {
        "ffmpeg": {
            "path": "/opt/homebrew/bin/ffmpeg",
            "resolved_path": "/opt/homebrew/Cellar/ffmpeg/8.1.1/bin/ffmpeg",
            "exit_code": 134,
            "error": "The process has been signaled with signal \"6\".",
            "stdout": "",
            "stderr": "dyld[90762]: Library not loaded: /opt/homebrew/opt/x265/lib/libx265.216.dylib\n  Referenced from: <1F27962C-C51A-377D-AF80-FAEB9525E6A7> /opt/homebrew/Cellar/ffmpeg/8.1.1/bin/ffmpeg\n  Reason: tried: '/opt/homebrew/opt/x265/lib/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/opt/x265/lib/libx265.216.dylib' (no such file), '/opt/homebrew/opt/x265/lib/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file)\n"
        },
        "ffprobe": {
            "path": "/opt/homebrew/bin/ffprobe",
            "resolved_path": "/opt/homebrew/Cellar/ffmpeg/8.1.1/bin/ffprobe",
            "exit_code": 134,
            "error": "The process has been signaled with signal \"6\".",
            "stdout": "",
            "stderr": "dyld[90763]: Library not loaded: /opt/homebrew/opt/x265/lib/libx265.216.dylib\n  Referenced from: <3F5611B4-4967-3E9F-8E2C-7E2F943D43BE> /opt/homebrew/Cellar/ffmpeg/8.1.1/bin/ffprobe\n  Reason: tried: '/opt/homebrew/opt/x265/lib/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/opt/x265/lib/libx265.216.dylib' (no such file), '/opt/homebrew/opt/x265/lib/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file)\n"
        },
        "whisper": {
            "path": "/opt/homebrew/bin/whisper-cli",
            "resolved_path": "/opt/homebrew/Cellar/whisper-cpp/1.8.6/bin/whisper-cli",
            "exit_code": 0,
            "error": null,
            "stdout": "",
            "stderr": "load_backend: loaded BLAS backend from /opt/homebrew/Cellar/ggml/0.15.1/libexec/libggml-blas.so\nggml_metal_device_init: tensor API disabled for pre-M5 and pre-A19 devices\nggml_metal_library_init: using embedded metal library\nggml_metal_library_init: loaded in 0.027 sec\nggml_metal_rsets_init: creating a residency set collection (keep_alive = 180 s)\nggml_metal_device_init: GPU name:   MTL0 (Apple M4)\nggml_metal_device_init: GPU family: MTLGPUFamilyApple9  (1009)\nggml_metal_device_init: GPU family: MTLGPUFamilyCommon3 (3003)\nggml_metal_device_init: GPU family: MTLGPUFamilyMetal4  (5002)\nggml_metal_device_init: simdgroup reduction   = true\nggml_metal_device_init: simdgroup matrix mul. = true\nggml_metal_device_init: has unified memory    = true\nggml_metal_device_init: has bfloat            = true\nggml_metal_device_init: has tensor            = false\nggml_metal_device_init: use residency sets    = true\nggml_metal_device_init: use shared buffers    = true\nggml_metal_device_init: recommendedMaxWorkingSetSize  = 12713.12 MB\nload_backend: loaded MTL backend from /opt/homebrew/Cellar/ggml/0.15.1/libexec/libggml-metal.so\nload_backend: loaded CPU backend from /opt/homebrew/Cellar/ggml/0.15.1/libexec/libggml-cpu-apple_m4.so\n\nusage: /opt/homebrew/bin/whisper-cli [options] file0 file1 ...\nsupported audio formats: flac, mp3, ogg, wav\n\noptions:\n  -h,        --help                 [default] show this help message and exit\n  -t N,      --threads N            [4      ] number of threads to use during computation\n  -p N,      --processors N         [1      ] number of processors to use during computation\n  -ot N,     --offset-t N           [0      ] time offset in milliseconds\n  -on N,     --offset-n N           [0      ] segment index offset\n  -d  N,     --duration N           [0      ] duration of audio to process in milliseconds\n  -mc N,     --max-context N        [-1     ] maximum number of text context tokens to store\n  -ml N,     --max-len N            [0      ] maximum segment length in characters\n  -sow,      --split-on-word        [false  ] split on word rather than on token\n  -bo N,     --best-of N            [5      ] number of best candidates to keep\n  -bs N,     --beam-size N          [5      ] beam size for beam search\n  -ac N,     --audio-ctx N          [0      ] audio context size (0 - all)\n  -wt N,     --word-thold N         [0.01   ] word timestamp probability threshold\n  -et N,     --entropy-thold N      [2.40   ] entropy threshold for decoder fail\n  -lpt N,    --logprob-thold N      [-1.00  ] log probability threshold for decoder fail\n  -nth N,    --no-speech-thold N    [0.60   ] no speech threshold\n  -tp,       --temperature N        [0.00   ] The sampling temperature, between 0 and 1\n  -tpi,      --temperature-inc N    [0.20   ] The increment of temperature, between 0 and 1\n  -debug,    --debug-mode           [false  ] enable debug mode (eg. dump log_mel)\n  -tr,       --translate            [false  ] translate from source language to english\n  -di,       --diarize              [false  ] stereo audio diarization\n  -tdrz,     --tinydiarize          [false  ] enable tinydiarize (requires a tdrz model)\n  -nf,       --no-fallback          [false  ] do not use temperature fallback while decoding\n  -otxt,     --output-txt           [false  ] output result in a text file\n  -ovtt,     --output-vtt           [false  ] output result in a vtt file\n  -osrt,     --output-srt           [false  ] output result in a srt file\n  -olrc,     --output-lrc           [false  ] output result in a lrc file\n  -owts,     --output-words         [false  ] output script for generating karaoke video\n  -fp,       --font-path            [/System/Library/Fonts/Supplemental/Courier New Bold.ttf] path to a monospace font for karaoke video\n  -ocsv,     --output-csv           [false  ] output result in a CSV file\n  -oj,       --output-json          [false  ] output result in a JSON file\n  -ojf,      --output-json-full     [false  ] include more information in the J..."
        }
    },
    "recent_native_crashes": [
        {
            "file": "ffmpeg-2026-09-07-164928.ips",
            "process": "ffmpeg",
            "captured_at": "2026-09-07 16:49:28.1590 -0400",
            "os_version": {
                "train": "macOS 26.6.2",
                "build": "25G83",
                "releaseType": "User"
            },
            "exception": {
                "codes": "0x0000000000000000, 0x0000000000000000",
                "rawCodes": [
                    0,
                    0
                ],
                "type": "EXC_CRASH",
                "signal": "SIGABRT"
            },
            "termination": {
                "code": 1,
                "flags": 518,
                "namespace": "DYLD",
                "indicator": "Library missing",
                "details": [
                    "(terminated at launch; ignore backtrace)"
                ],
                "reasons": [
                    "Library not loaded: /opt/homebrew/*/libx265.216.dylib",
                    "Referenced from: <1F27962C-C51A-377D-AF80-FAEB9525E6A7> /opt/homebrew/*/ffmpeg",
                    "Reason: tried: '/opt/homebrew/*/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file)"
                ]
            },
            "application_specific_information": null
        },
        {
            "file": "ffprobe-2026-09-07-164928.ips",
            "process": "ffprobe",
            "captured_at": "2026-09-07 16:49:28.1939 -0400",
            "os_version": {
                "train": "macOS 26.6.2",
                "build": "25G83",
                "releaseType": "User"
            },
            "exception": {
                "codes": "0x0000000000000000, 0x0000000000000000",
                "rawCodes": [
                    0,
                    0
                ],
                "type": "EXC_CRASH",
                "signal": "SIGABRT"
            },
            "termination": {
                "code": 1,
                "flags": 518,
                "namespace": "DYLD",
                "indicator": "Library missing",
                "details": [
                    "(terminated at launch; ignore backtrace)"
                ],
                "reasons": [
                    "Library not loaded: /opt/homebrew/*/libx265.216.dylib",
                    "Referenced from: <3F5611B4-4967-3E9F-8E2C-7E2F943D43BE> /opt/homebrew/*/ffprobe",
                    "Reason: tried: '/opt/homebrew/*/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file)"
                ]
            },
            "application_specific_information": null
        },
        {
            "file": "ffmpeg-2026-09-07-161807.ips",
            "process": "ffmpeg",
            "captured_at": "2026-09-07 16:18:07.8276 -0400",
            "os_version": {
                "train": "macOS 26.6.2",
                "build": "25G83",
                "releaseType": "User"
            },
            "exception": {
                "codes": "0x0000000000000000, 0x0000000000000000",
                "rawCodes": [
                    0,
                    0
                ],
                "type": "EXC_CRASH",
                "signal": "SIGABRT"
            },
            "termination": {
                "code": 1,
                "flags": 518,
                "namespace": "DYLD",
                "indicator": "Library missing",
                "details": [
                    "(terminated at launch; ignore backtrace)"
                ],
                "reasons": [
                    "Library not loaded: /opt/homebrew/*/libx265.216.dylib",
                    "Referenced from: <1F27962C-C51A-377D-AF80-FAEB9525E6A7> /opt/homebrew/*/ffmpeg",
                    "Reason: tried: '/opt/homebrew/*/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file)"
                ]
            },
            "application_specific_information": null
        },
        {
            "file": "ffmpeg-2026-09-07-161806.ips",
            "process": "ffmpeg",
            "captured_at": "2026-09-07 16:18:06.7377 -0400",
            "os_version": {
                "train": "macOS 26.6.2",
                "build": "25G83",
                "releaseType": "User"
            },
            "exception": {
                "codes": "0x0000000000000000, 0x0000000000000000",
                "rawCodes": [
                    0,
                    0
                ],
                "type": "EXC_CRASH",
                "signal": "SIGABRT"
            },
            "termination": {
                "code": 1,
                "flags": 518,
                "namespace": "DYLD",
                "indicator": "Library missing",
                "details": [
                    "(terminated at launch; ignore backtrace)"
                ],
                "reasons": [
                    "Library not loaded: /opt/homebrew/*/libx265.216.dylib",
                    "Referenced from: <1F27962C-C51A-377D-AF80-FAEB9525E6A7> /opt/homebrew/*/ffmpeg",
                    "Reason: tried: '/opt/homebrew/*/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file)"
                ]
            },
            "application_specific_information": null
        },
        {
            "file": "ffmpeg-2026-09-07-161733.ips",
            "process": "ffmpeg",
            "captured_at": "2026-09-07 16:17:33.1277 -0400",
            "os_version": {
                "train": "macOS 26.6.2",
                "build": "25G83",
                "releaseType": "User"
            },
            "exception": {
                "codes": "0x0000000000000000, 0x0000000000000000",
                "rawCodes": [
                    0,
                    0
                ],
                "type": "EXC_CRASH",
                "signal": "SIGABRT"
            },
            "termination": {
                "code": 1,
                "flags": 518,
                "namespace": "DYLD",
                "indicator": "Library missing",
                "details": [
                    "(terminated at launch; ignore backtrace)"
                ],
                "reasons": [
                    "Library not loaded: /opt/homebrew/*/libx265.216.dylib",
                    "Referenced from: <1F27962C-C51A-377D-AF80-FAEB9525E6A7> /opt/homebrew/*/ffmpeg",
                    "Reason: tried: '/opt/homebrew/*/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/*/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/System/Volumes/Preboot/Cryptexes/OS/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file), '/opt/homebrew/Cellar/x265/4.3/lib/libx265.216.dylib' (no such file)"
                ]
            },
            "application_specific_information": null
        }
    ]
}
```
