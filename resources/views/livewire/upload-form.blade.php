<div class="space-y-8">
    <x-page-header title="Talk to your garden"
        :subtitle="$canWriteArticles
            ? 'Record a memo and get a journal entry back in your own voice.'
            : ($canTranscribe
                ? 'Record a memo and keep the transcript as your garden notes.'
                : 'Type your garden notes and keep them without AI processing.')">
        <x-back-to-desk />
    </x-page-header>

    @if (! $canTranscribe || ! $canWriteArticles || ! $canLearnVoice)
        <flux:callout icon="adjustments-horizontal" variant="warning">
            <flux:callout.heading>Your AI settings are shaping this visit</flux:callout.heading>
            <flux:callout.text>
                @if (! $canTranscribe)
                    Recordings are paused because transcription is off.
                @elseif (! $canWriteArticles)
                    Recordings can be transcribed, but the AI writer is off—so you will receive your notes without a rewritten journal entry.
                @else
                    Voice learning is off. This memo will not become a new writing sample.
                @endif
                <flux:callout.link href="{{ route('account') }}">Review AI & privacy settings</flux:callout.link>
            </flux:callout.text>
        </flux:callout>
    @endif

    @error('ai')
        <flux:callout variant="danger" icon="exclamation-triangle">
            <flux:callout.text>{{ $message }}</flux:callout.text>
        </flux:callout>
    @enderror

    {{-- Switch how you share — recording is the default and first tab. The tabs
         sit at the top level (just like the garden desk's tabs) so moving between
         the desk and this screen feels like one continuous app, not two. --}}
    {{-- .live so selecting a tab commits $mode to the server, which swaps the
         server-rendered panel below and fires updatedMode() to clear stale errors. --}}
    <flux:tabs wire:model.live="mode" variant="segmented" scrollable class="w-full">
        <flux:tab name="record" icon="microphone">Record</flux:tab>
        <flux:tab name="audio" icon="arrow-up-tray">Upload</flux:tab>
        <flux:tab name="paste" icon="pencil-square">Type</flux:tab>
    </flux:tabs>

    <flux:card class="space-y-6">
        <form wire:submit="submit" class="space-y-7">
            @if ($mode === 'record')
                @if (! $canTranscribe)
                    <flux:callout wire:key="mode-record-disabled" icon="microphone" class="mx-auto max-w-md">
                        <flux:callout.heading>Recording is paused</flux:callout.heading>
                        <flux:callout.text>
                            We will not record or upload audio while AI transcription is off.
                            You can still use the <strong>Type</strong> tab to save your own notes without model processing.
                        </flux:callout.text>
                    </flux:callout>
                @else
                <div wire:key="mode-record" x-data="voiceRecorder({ ready: @js($audio !== null) })" aria-live="polite" class="text-center" @if ($animateMode) wire:transition="intake-panel" @endif>

                    {{-- This browser can't record --}}
                    <flux:callout x-show="state === 'unsupported'" x-cloak icon="information-circle" class="text-left">
                        <flux:callout.text>
                            This browser can't record audio, but no matter — use the
                            <strong>Upload</strong> tab above, or email your memo to us
                            instead (see below).
                        </flux:callout.text>
                    </flux:callout>

                    {{-- Ready to record --}}
                    <div x-show="state === 'idle'">
                        <button type="button" x-on:click="start"
                            class="mx-auto flex h-44 w-44 flex-col items-center justify-center gap-1 rounded-full bg-garden-700 text-white shadow-lg transition hover:bg-garden-800 active:scale-95">
                            <span class="text-4xl" aria-hidden="true">🎙️</span>
                            <span class="text-lg font-semibold leading-tight">Press to<br>record</span>
                        </button>
                        <p class="mx-auto mt-5 max-w-sm text-base text-zinc-600">
                            Just talk, like you're telling a friend.
                        </p>
                        <p class="mx-auto mt-2 max-w-sm text-sm text-zinc-400">
                            Keep it between <strong>5 seconds</strong> and <strong>3 minutes</strong> —
                            recording stops on its own at 3:00.
                        </p>
                    </div>

                    {{-- Recording — live timer front and centre --}}
                    <div x-show="state === 'recording'" x-cloak>
                        <div class="flex items-center justify-center gap-2 text-red-600">
                            <span class="inline-block h-3 w-3 animate-pulse rounded-full bg-red-600" aria-hidden="true"></span>
                            <span class="text-base font-semibold uppercase tracking-wide">Recording — we're listening</span>
                        </div>
                        <p class="mt-2 text-6xl font-bold tabular-nums text-garden-800"
                            x-text="clock" aria-label="Recording time" aria-live="off"></p>
                        <button type="button" x-on:click="stop"
                            class="relative mx-auto mt-6 flex h-44 w-44 flex-col items-center justify-center gap-1 rounded-full bg-red-600 text-white shadow-lg transition hover:bg-red-700 active:scale-95">
                            <span class="absolute inset-0 -z-10 animate-ping rounded-full bg-red-400 opacity-40" aria-hidden="true"></span>
                            <span class="text-4xl" aria-hidden="true">⏹</span>
                            <span class="text-lg font-semibold leading-tight">Press when<br>you're done</span>
                        </button>
                        <p class="mx-auto mt-4 max-w-sm text-sm text-zinc-400">
                            Give it at least 5 seconds — we'll stop automatically at 3 minutes.
                        </p>
                    </div>

                    {{-- Saving the recording --}}
                    <div x-show="state === 'uploading'" x-cloak class="mx-auto max-w-md">
                        <p class="text-lg font-medium text-garden-800">Saving your recording…</p>
                        <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-garden-100">
                            <div class="h-full rounded-full bg-garden-600 transition-all"
                                x-bind:style="'width: ' + progress + '%'"></div>
                        </div>
                    </div>

                    {{-- Saved — the photo step and send button appear below --}}
                    <div x-show="state === 'recorded'" x-cloak class="mx-auto max-w-md">
                        <p class="text-lg font-semibold text-garden-800">
                            ✅ Recording saved<span x-show="seconds > 0" x-text="' (' + clock + ')'"></span>
                        </p>
                        <audio x-show="previewUrl" x-bind:src="previewUrl" controls class="mx-auto mt-4 w-full"></audio>
                        <p class="mt-3 text-base text-zinc-600">
                            Add photos below if you like, then send it off.
                        </p>
                        <button type="button" x-on:click="discard" class="mt-2 text-sm font-semibold text-garden-700 underline">
                            Record again
                        </button>
                    </div>

                    {{-- Too short to use --}}
                    <flux:callout x-show="state === 'error' && error === 'short'" x-cloak variant="warning" icon="exclamation-triangle" class="text-left">
                        <flux:callout.text>
                            That was too quick to work with — a recording needs to be at
                            least <strong>5 seconds</strong>.
                            <button type="button" x-on:click="start" class="font-semibold text-garden-700 underline">Record again</button>.
                        </flux:callout.text>
                    </flux:callout>

                    {{-- Microphone blocked --}}
                    <flux:callout x-show="state === 'error' && error === 'denied'" x-cloak variant="warning" icon="exclamation-triangle" class="text-left">
                        <flux:callout.text>
                            We couldn't reach your microphone. If your browser asked for
                            permission, choose <strong>Allow</strong> and
                            <button type="button" x-on:click="start" class="font-semibold text-garden-700 underline">try again</button>.
                            Or use the <strong>Upload</strong> tab above.
                        </flux:callout.text>
                    </flux:callout>

                    {{-- Upload hiccup --}}
                    <flux:callout x-show="state === 'error' && error === 'upload'" x-cloak variant="warning" icon="exclamation-triangle" class="text-left">
                        <flux:callout.text>
                            Hmm, your recording didn't save — your internet connection
                            may have hiccuped.
                            <button type="button" x-on:click="finish" class="font-semibold text-garden-700 underline">Try saving it again</button>
                            or <button type="button" x-on:click="discard" class="font-semibold text-garden-700 underline">start over</button>.
                        </flux:callout.text>
                    </flux:callout>

                    @error('audio') <p class="mt-4 text-base font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
                @endif
            @elseif ($mode === 'audio')
                <div wire:key="mode-audio" class="mx-auto max-w-md" @if ($animateMode) wire:transition="intake-panel" @endif>
                    <flux:field>
                        <flux:label>Your voice memo file</flux:label>
                        <flux:description>
                            The file from your Voice Memos or recorder app — m4a, mp3, and wav all work.
                        </flux:description>
                        <input type="file" id="audio" wire:model="audio"
                            accept="audio/*,.m4a,.mp3,.wav,.aac,.ogg,.flac,.webm"
                            @disabled(! $canTranscribe)
                            class="mt-2 block w-full text-base disabled:cursor-not-allowed disabled:opacity-50 file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-garden-100 file:px-5 file:py-3 file:text-base file:font-semibold file:text-garden-800 hover:file:bg-garden-100/70">
                        <div wire:loading wire:target="audio" class="mt-2 flex items-center gap-2 text-base font-medium text-garden-700">
                            <flux:icon.loading class="size-4" /> Uploading your file…
                        </div>
                        <div wire:loading.remove wire:target="audio">
                            @if ($audio)
                                <div class="mt-2"><flux:badge color="green" icon="check">File attached</flux:badge></div>
                            @endif
                        </div>
                        <flux:error name="audio" />
                    </flux:field>
                </div>
            @else
                <div wire:key="mode-paste" class="mx-auto max-w-md" @if ($animateMode) wire:transition="intake-panel" @endif>
                    <flux:field>
                        <flux:label>Your notes</flux:label>
                        <flux:description>
                            Type or paste what you'd say out loud — rough notes are perfect.
                            @unless ($canWriteArticles)
                                We will save and return them as-is while AI writing is off.
                            @endunless
                        </flux:description>
                        <flux:textarea wire:model="transcript" rows="7"
                            placeholder="The tomatoes finally set fruit after that cold snap, and the basil needs pinching back…" />
                        <flux:error name="transcript" />
                    </flux:field>
                </div>
            @endif

            {{-- Photos ride along with every kind of memo, so this sits outside
                 the mode panels — switching tabs keeps what you've attached. On the
                 Record tab it's the step after recording: hidden until the clip is
                 saved, so the camera can't interrupt the microphone mid-recording. --}}
            @if ($mode !== 'record' || $audio)
            <div class="mx-auto max-w-md">
                <flux:field>
                    <flux:label>Photos from the garden <span class="font-normal text-zinc-400">(optional)</span></flux:label>
                    <flux:description>
                        Snap what you're talking about — up to
                        {{ config('pipeline.photos.max_per_submission') }} photos will
                        appear with your saved notes or journal entry.
                    </flux:description>
                    <input type="file" id="photos" wire:model="photos" multiple
                        accept="image/*"
                        class="mt-2 block w-full text-base file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-garden-100 file:px-5 file:py-3 file:text-base file:font-semibold file:text-garden-800 hover:file:bg-garden-100/70">
                    <div wire:loading wire:target="photos" class="mt-2 flex items-center gap-2 text-base font-medium text-garden-700">
                        <flux:icon.loading class="size-4" /> Adding your photos…
                    </div>
                    <div wire:loading.remove wire:target="photos">
                        @if (count($photos))
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach ($photos as $index => $photo)
                                    <span wire:key="photo-{{ $index }}"
                                        class="inline-flex items-center gap-2 rounded-full bg-garden-100 px-3 py-1 text-sm font-medium text-garden-800">
                                        📷 {{ $photo->getClientOriginalName() }}
                                        <button type="button" wire:click="removePhoto({{ $index }})"
                                            class="font-semibold text-garden-700 hover:text-garden-800"
                                            aria-label="Remove {{ $photo->getClientOriginalName() }}">&times;</button>
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <flux:error name="photos" />
                    @foreach (collect($errors->get('photos.*'))->flatten()->unique() as $message)
                        <p class="mt-1 text-sm font-medium text-red-600">{{ $message }}</p>
                    @endforeach
                </flux:field>
            </div>
            @endif

            <p class="mx-auto max-w-md text-center text-base text-zinc-500">
                Posting as <span class="font-semibold text-garden-800">{{ auth()->user()->email }}</span> —
                it'll land on your garden desk.
            </p>

            {{-- On the Record tab the button appears once the clip is saved. It
                 stays disabled while audio or photos are still uploading. --}}
            @if ($mode !== 'record' || $audio)
                <div class="mx-auto max-w-md">
                    <flux:button type="submit" variant="primary" icon="paper-airplane" class="w-full"
                        :disabled="$mode === 'audio' && ! $canTranscribe"
                        wire:loading.attr="disabled" wire:target="audio, photos">
                        {{ $canWriteArticles ? 'Turn it into a journal entry' : 'Save my notes' }}
                    </flux:button>
                </div>
            @endif
        </form>
    </flux:card>
</div>
