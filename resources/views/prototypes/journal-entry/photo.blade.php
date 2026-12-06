{{--
    Direction B — Photo-led garden journal. The best photo is the cover, the
    source memo floats on it like a voice note pinned to a print, photos sit
    inside the story where they happened, and the facts live in a side panel.
--}}
@extends('prototypes.journal-entry.layout', ['label' => 'Photo journal', 'bodyClass' => 'bg-[var(--pj-cream)] text-zinc-800'])

@php
    $e = $entry;
    $asset = fn ($f) => route('prototypes.journal-entry.asset', $f);
    [$m, $s] = array_map('intval', explode(':', $e['duration']));
    [$cover, $left, $right] = $e['photos'];
@endphp

@section('content')
<div x-data="journalEntry(@js($e['body']), {{ $m * 60 + $s }})" class="pb-20">
    <audio x-ref="audio" src="{{ $asset($e['audio']) }}" preload="metadata"
        x-on:play="playing = true" x-on:pause="playing = false" x-on:ended="playing = false; progress = 1"
        x-on:timeupdate="tick()"></audio>

    {{-- ── Cover ── --}}
    <header class="relative mx-auto max-w-6xl sm:px-6 sm:pt-6">
        <div class="relative overflow-hidden sm:rounded-3xl">
            <img src="{{ $asset($cover['file']) }}" alt="{{ $cover['caption'] }}"
                class="aspect-[4/5] w-full object-cover sm:aspect-[16/8]">
            <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/10 to-black/30"></div>

            <a href="#" class="absolute left-4 top-4 flex size-10 items-center justify-center rounded-full bg-black/30 text-white backdrop-blur sm:left-6 sm:top-6" aria-label="Back to journal">
                <svg class="size-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 4l-6 6 6 6"/></svg>
            </a>
            <span class="absolute right-4 top-4 rounded-full bg-white/90 px-3 py-1.5 text-sm font-semibold text-[var(--pj-moss)] sm:right-6 sm:top-6">
                {{ $e['season'] }}
            </span>

            <div class="absolute inset-x-0 bottom-0 p-5 text-white sm:p-10">
                <p class="text-sm font-medium uppercase tracking-[0.14em] text-white/80">
                    {{ $e['date']->format('l, j F Y') }}
                </p>
                <h1 class="mt-2 font-serif text-4xl font-semibold leading-tight sm:text-6xl">{{ $e['title'] }}</h1>

                {{-- The voice note, pinned to the cover --}}
                <button type="button" x-on:click="toggle()"
                    class="mt-5 flex w-full max-w-sm items-center gap-3 rounded-full bg-white/95 py-2 pl-2 pr-5 text-left text-[var(--pj-moss)] shadow-lg">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-[var(--pj-moss)] text-white">
                        <svg x-show="!playing" class="ml-0.5 size-4" viewBox="0 0 12 12" fill="currentColor"><path d="M2 1l9 5-9 5z"/></svg>
                        <svg x-show="playing" x-cloak class="size-4" viewBox="0 0 12 12" fill="currentColor"><path d="M2 1h3v10H2zM7 1h3v10H7z"/></svg>
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-semibold" x-text="playing ? 'Playing your memo' : 'Hear your memo'">Hear your memo</span>
                        <span class="mt-1 block h-1 overflow-hidden rounded-full bg-[var(--pj-moss)]/15">
                            <span class="block h-full rounded-full bg-[var(--pj-moss)]" x-bind:style="'width:' + (progress * 100) + '%'"></span>
                        </span>
                    </span>
                    <span class="text-sm tabular-nums"><span x-text="clock">0:00</span>/{{ $e['duration'] }}</span>
                </button>
            </div>
        </div>
    </header>

    <div class="mx-auto mt-8 grid max-w-6xl grid-cols-[minmax(0,1fr)] gap-10 px-5 sm:mt-12 sm:px-6 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">

        {{-- ── Story ── --}}
        <main class="max-w-2xl">
            <p class="text-base text-[var(--pj-bark)]">
                {{ $e['place'] }} · {{ $e['date']->format('g:i a') }}
            </p>

            @foreach ($e['body'] as $i => $para)
                <div class="group relative mt-5">
                    <p x-show="editing !== {{ $i }}" x-text="body[{{ $i }}]"
                        class="font-serif text-[1.2rem] leading-[1.7] {{ $i === 0 ? 'first-letter:float-left first-letter:mr-2 first-letter:font-serif first-letter:text-[3.6rem] first-letter:leading-[0.85] first-letter:text-[var(--pj-moss)]' : '' }}">{{ $para }}</p>

                    {{-- Correction affordance: a visible pencil, no hidden gestures --}}
                    <div x-show="editing !== {{ $i }}" class="mt-1 flex items-center gap-4 text-sm">
                        <button type="button" x-on:click="edit({{ $i }})"
                            class="inline-flex items-center gap-1 font-medium text-[var(--pj-bark)]/70 hover:text-[var(--pj-moss)] sm:opacity-0 sm:transition sm:group-hover:opacity-100 sm:focus:opacity-100">
                            <svg class="size-3.5" viewBox="0 0 16 16" fill="currentColor"><path d="M11.7 1.3a1 1 0 011.4 0l1.6 1.6a1 1 0 010 1.4L5.5 13.5 2 14l.5-3.5z"/></svg> Fix
                        </button>
                        <button type="button" x-on:click="seek('{{ $e['body_stamps'][$i] }}')"
                            class="inline-flex items-center gap-1 font-medium text-[var(--pj-bark)]/70 hover:text-[var(--pj-moss)] sm:opacity-0 sm:transition sm:group-hover:opacity-100 sm:focus:opacity-100">
                            ▸ Hear this bit
                        </button>
                        <span x-show="corrected.includes({{ $i }})" x-cloak class="rounded-full bg-[var(--pj-moss)]/10 px-2 py-0.5 text-xs font-semibold text-[var(--pj-moss)]">Corrected</span>
                    </div>

                    <div x-show="editing === {{ $i }}" x-cloak class="rounded-2xl bg-white p-3 shadow-sm ring-1 ring-black/5">
                        <textarea x-ref="editor{{ $i }}" x-model="draft" rows="5"
                            x-on:keydown.escape="cancel()" x-on:keydown.meta.enter="save({{ $i }})"
                            class="block w-full resize-y border-0 bg-transparent font-serif text-[1.2rem] leading-[1.7] focus:outline-none"></textarea>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <button type="button" x-on:click="save({{ $i }})" class="rounded-full bg-[var(--pj-moss)] px-4 py-2 text-sm font-semibold text-white">Save</button>
                            <button type="button" x-on:click="cancel()" class="rounded-full px-4 py-2 text-sm font-semibold text-zinc-600">Cancel</button>
                            <button type="button" x-on:click="seek('{{ $e['body_stamps'][$i] }}')" class="ml-auto text-sm font-medium text-[var(--pj-bark)]">▸ Hear what you said</button>
                        </div>
                    </div>
                </div>

                {{-- Photos sit where they happened in the story --}}
                @if ($i === 1)
                    <div class="-mx-5 mt-7 grid grid-cols-2 gap-1.5 sm:mx-0 sm:gap-3">
                        @foreach ([$left, $right] as $p)
                            <figure>
                                <img src="{{ $asset($p['file']) }}" alt="{{ $p['caption'] }}" class="aspect-[3/4] w-full object-cover sm:rounded-2xl">
                            </figure>
                        @endforeach
                    </div>
                    <p class="mt-2 text-sm text-[var(--pj-bark)]">{{ $left['caption'] }} — {{ lcfirst($right['caption']) }}.</p>
                @endif
            @endforeach

            @if ($e['ai_assisted'])
                <p class="mt-8 inline-flex items-center gap-2 rounded-full border border-zinc-300/70 px-3 py-1.5 text-sm text-zinc-600">
                    <img src="{{ asset('icons/eu-ai-labels/ai-label-black.svg') }}" alt="" class="size-4"> AI-assisted, from your memo
                </p>
            @endif
        </main>

        {{-- ── Side panel: facts, transcript, neighbours ── --}}
        <aside class="space-y-6 lg:sticky lg:top-6 lg:self-start">
            <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5">
                <h2 class="text-sm font-semibold uppercase tracking-[0.12em] text-[var(--pj-bark)]">In this entry</h2>
                <ul class="mt-3 flex flex-wrap gap-2">
                    @foreach ($e['mentions'] as $tag)
                        <li class="rounded-full bg-[var(--pj-moss)]/10 px-3 py-1 text-sm font-medium text-[var(--pj-moss)]">{{ $tag }}</li>
                    @endforeach
                </ul>
                <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-zinc-100 pt-4 text-sm">
                    <div><dt class="text-zinc-500">Recorded</dt><dd class="font-medium">{{ $e['date']->format('g:i a') }}</dd></div>
                    <div><dt class="text-zinc-500">Memo</dt><dd class="font-medium">{{ $e['duration'] }}</dd></div>
                    <div class="col-span-2"><dt class="text-zinc-500">Where</dt><dd class="font-medium">{{ $e['place'] }}</dd></div>
                </dl>
            </section>

            <section class="rounded-3xl bg-white p-5 shadow-sm ring-1 ring-black/5">
                <button type="button" x-on:click="transcriptOpen = !transcriptOpen" class="flex w-full items-center justify-between">
                    <h2 class="text-sm font-semibold uppercase tracking-[0.12em] text-[var(--pj-bark)]">What you said</h2>
                    <span class="text-sm font-medium text-[var(--pj-moss)]" x-text="transcriptOpen ? 'Hide' : 'Show'">Show</span>
                </button>
                <p x-show="!transcriptOpen" class="mt-3 text-[0.95rem] italic leading-relaxed text-zinc-600">“{{ $e['transcript'][0][1] }}”</p>
                <ol x-show="transcriptOpen" x-collapse x-cloak class="mt-3 space-y-1">
                    @foreach ($e['transcript'] as $j => [$t, $line])
                        <li>
                            <button type="button" x-on:click="seek('{{ $t }}', {{ $j }})"
                                class="flex w-full gap-3 rounded-xl px-2 py-1.5 text-left text-[0.95rem] leading-snug hover:bg-[var(--pj-cream)]"
                                x-bind:class="activeLine === {{ $j }} && 'bg-[var(--pj-cream)]'">
                                <span class="w-9 shrink-0 pt-0.5 text-xs font-semibold tabular-nums text-[var(--pj-moss)]">{{ $t }}</span>
                                <span>{{ $line }}</span>
                            </button>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section>
                <h2 class="text-sm font-semibold uppercase tracking-[0.12em] text-[var(--pj-bark)]">Earlier this year</h2>
                <ul class="mt-3 space-y-3">
                    @foreach ($e['earlier'] as $prev)
                        <li>
                            <a href="#" class="flex items-center gap-3 rounded-2xl bg-white p-2.5 shadow-sm ring-1 ring-black/5 hover:ring-[var(--pj-moss)]/30">
                                {{-- No photos on these entries: a season tile stands in --}}
                                <span class="flex size-16 shrink-0 flex-col items-center justify-center rounded-xl bg-[#dfe8cf] text-[var(--pj-moss)]">
                                    <span class="font-serif text-2xl leading-none">{{ $prev['date']->format('j') }}</span>
                                    <span class="text-xs font-semibold uppercase">{{ $prev['date']->format('M') }}</span>
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate font-serif text-lg font-semibold text-[var(--pj-moss)]">{{ $prev['title'] }}</span>
                                    <span class="block truncate text-sm text-zinc-500">{{ $prev['line'] }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        </aside>
    </div>
</div>
@endsection
