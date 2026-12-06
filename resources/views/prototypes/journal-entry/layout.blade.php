{{--
    Prototype shell — deliberately NOT components/layouts/app, so explorations
    can't leak into live pages. Reuses the app's Tailwind build (app.css already
    scans resources/views) and Livewire's bundled Alpine; skips app.js so the
    cookie banner and recorder don't load.
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $entry['title'] }} — {{ $label }} prototype</title>
    @vite(['resources/css/app.css'])
    @livewireStyles
    <style>
        /* Prototype-only tokens. Scoped to this shell, not the @theme. */
        :root {
            --nb-paper: #f7f4ec;
            --nb-ink: #23291f;
            --nb-faint: #8a8676;
            --nb-rule: #e4dfd1;
            --nb-green: #3a5530;
            --pj-cream: #f4efe4;
            --pj-moss: #2d4226;
            --pj-bark: #5a4636;
            --font-mono: ui-monospace, "SF Mono", "Menlo", monospace;
        }
        .font-mono { font-family: var(--font-mono); }
        [x-cloak] { display: none !important; }
        #herd-ai-host { display: none !important; } /* local dev overlay */
    </style>
</head>
<body class="{{ $bodyClass ?? '' }} min-h-screen antialiased">
    @yield('content')

    <script>
        /*
         * Shared behaviour for both directions (identical interactions so only
         * the presentation differs):
         *  - play/pause the source memo, with a progress readout
         *  - tap a transcript line or a paragraph's timestamp to hear that moment
         *  - correct a paragraph inline (client-side only in the prototype)
         *
         * The fixture's timestamps describe a ~1:47 memo but the demo audio is
         * the real 8-second clip, so seeks are mapped proportionally.
         */
        document.addEventListener('alpine:init', () => {
            Alpine.data('journalEntry', (body, nominalSeconds) => ({
                body: [...body],
                corrected: [],
                editing: null,
                draft: '',
                playing: false,
                progress: 0,
                nominal: nominalSeconds,
                transcriptOpen: false,
                activeLine: null,

                toggle() {
                    const a = this.$refs.audio;
                    a.paused ? a.play() : a.pause();
                },
                tick() {
                    const a = this.$refs.audio;
                    this.progress = a.duration ? a.currentTime / a.duration : 0;
                },
                get clock() {
                    const s = Math.round(this.progress * this.nominal);
                    return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0');
                },
                seek(stamp, line = null) {
                    const [m, s] = stamp.split(':').map(Number);
                    const a = this.$refs.audio;
                    const ratio = Math.min(0.98, (m * 60 + s) / this.nominal);
                    const go = () => { a.currentTime = ratio * a.duration; a.play(); };
                    a.duration ? go() : a.addEventListener('loadedmetadata', go, { once: true });
                    this.activeLine = line;
                },
                edit(i) {
                    this.editing = i;
                    this.draft = this.body[i];
                    this.$nextTick(() => this.$refs['editor' + i]?.focus());
                },
                save(i) {
                    if (this.draft.trim() && this.draft !== this.body[i]) {
                        this.body[i] = this.draft.trim();
                        if (!this.corrected.includes(i)) this.corrected.push(i);
                    }
                    this.editing = null;
                },
                cancel() { this.editing = null; },
            }));
        });
    </script>
    @livewireScripts
</body>
</html>
