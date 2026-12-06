{{--
    Direction A — Field notebook. Spare and date-led: the date is the headline,
    a margin "ledger" holds the facts you'd jot in a field book, photos are
    small numbered plates, and every paragraph carries the timestamp it came
    from so you can check it against what you said.
--}}
@extends('prototypes.journal-entry.layout', ['label' => 'Field notebook', 'bodyClass' => 'bg-[var(--nb-paper)] text-[var(--nb-ink)]'])

@php
    $e = $entry;
    $asset = fn ($f) => route('prototypes.journal-entry.asset', $f);
    [$m, $s] = array_map('intval', explode(':', $e['duration']));
@endphp

@section('content')
<div x-data="journalEntry(@js($e['body']), {{ $m * 60 + $s }})" class="mx-auto max-w-5xl px-5 pb-20 sm:px-8">
    <audio x-ref="audio" src="{{ $asset($e['audio']) }}" preload="metadata"
        x-on:play="playing = true" x-on:pause="playing = false" x-on:ended="playing = false; progress = 1"
        x-on:timeupdate="tick()"></audio>

    {{-- Running head --}}
    <nav class="flex items-center justify-between border-b border-[var(--nb-rule)] py-4 font-mono text-[0.7rem] uppercase tracking-[0.18em] text-[var(--nb-faint)]">
        <a href="#" class="hover:text-[var(--nb-ink)]">← Garden journal</a>
        <span>2026 · Week {{ $e['date']->weekOfYear }}</span>
    </nav>

    <div class="mt-10 grid gap-x-12 gap-y-8 lg:grid-cols-[13rem_1fr]">

        {{-- ── Date block (spans the margin on desktop) ── --}}
        <header class="lg:col-span-2">
            <p class="font-mono text-xs uppercase tracking-[0.22em] text-[var(--nb-faint)]">{{ $e['date']->format('l') }}</p>
            <div class="mt-1 flex items-end gap-4">
                <span class="font-serif text-[6rem] font-light leading-[0.8] tracking-tight sm:text-[8rem]">{{ $e['date']->format('j') }}</span>
                <span class="pb-1 font-mono text-sm uppercase leading-snug tracking-[0.18em]">
                    {{ $e['date']->format('F') }}<br>{{ $e['date']->format('Y') }}
                </span>
            </div>
            <h1 class="mt-6 max-w-2xl font-serif text-[1.9rem] italic leading-tight text-[var(--nb-green)] sm:text-4xl">
                {{ $e['title'] }}
            </h1>
        </header>

        {{-- ── Margin ledger: the facts, field-book style ── --}}
        <aside class="lg:sticky lg:top-8 lg:self-start">
            <dl class="grid grid-cols-[6rem_1fr] gap-x-3 gap-y-2 border-y border-[var(--nb-rule)] py-4 font-mono text-[0.72rem] leading-relaxed lg:grid-cols-1 lg:gap-y-0">
                @foreach ([
                    'Time' => $e['date']->format('g:i a'),
                    'Season' => $e['season'],
                    'Place' => $e['place'],
                    'Length' => $e['duration'].' memo',
                ] as $k => $v)
                    <dt class="uppercase tracking-[0.16em] text-[var(--nb-faint)] lg:mt-3 lg:first:mt-0">{{ $k }}</dt>
                    <dd>{{ $v }}</dd>
                @endforeach
                <dt class="uppercase tracking-[0.16em] text-[var(--nb-faint)] lg:mt-3">Seen</dt>
                <dd>{{ implode(' · ', $e['mentions']) }}</dd>
            </dl>

            {{-- Source memo — a single hairline player --}}
            <div class="mt-5">
                <button type="button" x-on:click="toggle()"
                    class="flex w-full items-center gap-3 whitespace-nowrap font-mono text-[0.72rem] uppercase tracking-[0.16em]">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full border border-[var(--nb-ink)]">
                        <svg x-show="!playing" class="ml-0.5 size-3.5" viewBox="0 0 12 12" fill="currentColor"><path d="M2 1l9 5-9 5z"/></svg>
                        <svg x-show="playing" x-cloak class="size-3.5" viewBox="0 0 12 12" fill="currentColor"><path d="M2 1h3v10H2zM7 1h3v10H7z"/></svg>
                    </span>
                    <span x-text="playing ? 'Listening' : 'Hear it'">Hear it</span>
                    <span class="ml-auto tabular-nums text-[var(--nb-faint)]"><span x-text="clock">0:00</span> / {{ $e['duration'] }}</span>
                </button>
                <div class="mt-3 h-px bg-[var(--nb-rule)]">
                    <div class="h-px bg-[var(--nb-ink)]" x-bind:style="'width:' + (progress * 100) + '%'"></div>
                </div>
            </div>

            @if ($e['ai_assisted'])
                <p class="mt-5 flex items-center gap-2 font-mono text-[0.65rem] uppercase tracking-[0.16em] text-[var(--nb-faint)]">
                    <img src="{{ asset('icons/eu-ai-labels/ai-label-black.svg') }}" alt="" class="size-4 opacity-60"> Written up with AI from your memo
                </p>
            @endif
        </aside>

        {{-- ── The entry ── --}}
        <main>
            <div class="space-y-1">
                @foreach ($e['body'] as $i => $para)
                    <div class="group grid grid-cols-[2.75rem_1fr] gap-x-3 sm:grid-cols-[3.25rem_1fr]">
                        <button type="button" x-on:click="seek('{{ $e['body_stamps'][$i] }}')"
                            class="pt-[0.45rem] text-left font-mono text-[0.68rem] tabular-nums text-[var(--nb-faint)] hover:text-[var(--nb-green)]"
                            aria-label="Hear this part of the memo">{{ $e['body_stamps'][$i] }}</button>

                        <div class="relative rounded-sm py-1.5">
                            <p x-show="editing !== {{ $i }}" x-on:click="edit({{ $i }})" x-text="body[{{ $i }}]"
                                class="-mx-2 cursor-text rounded px-2 font-serif text-[1.15rem] leading-[1.75] transition hover:bg-[var(--nb-rule)]/50">{{ $para }}</p>
                            <div x-show="editing === {{ $i }}" x-cloak>
                                <textarea x-ref="editor{{ $i }}" x-model="draft" rows="5"
                                    x-on:keydown.escape="cancel()" x-on:keydown.meta.enter="save({{ $i }})"
                                    class="-mx-2 block w-[calc(100%+1rem)] resize-y rounded border border-[var(--nb-ink)]/30 bg-white/70 px-2 py-1 font-serif text-[1.15rem] leading-[1.75] focus:outline-none"></textarea>
                                <div class="mt-2 flex items-center gap-4 font-mono text-[0.7rem] uppercase tracking-[0.16em]">
                                    <button type="button" x-on:click="save({{ $i }})" class="text-[var(--nb-green)] underline underline-offset-4">Save correction</button>
                                    <button type="button" x-on:click="cancel()" class="text-[var(--nb-faint)]">Cancel</button>
                                    <button type="button" x-on:click="seek('{{ $e['body_stamps'][$i] }}')" class="ml-auto text-[var(--nb-faint)]">▸ Hear {{ $e['body_stamps'][$i] }}</button>
                                </div>
                            </div>
                            <span x-show="corrected.includes({{ $i }})" x-cloak
                                class="mt-1 block font-mono text-[0.62rem] uppercase tracking-[0.16em] text-[var(--nb-green)]">✓ Corrected by you</span>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="ml-[3.5rem] mt-3 font-mono text-[0.65rem] uppercase tracking-[0.16em] text-[var(--nb-faint)] sm:ml-[4rem]">
                Tap a paragraph to correct it · tap a time to hear it
            </p>

            {{-- Plates --}}
            <section class="mt-12 border-t border-[var(--nb-rule)] pt-6">
                <h2 class="font-mono text-[0.7rem] uppercase tracking-[0.2em] text-[var(--nb-faint)]">Plates</h2>
                <div class="mt-4 grid grid-cols-3 gap-3 sm:gap-5">
                    @foreach ($e['photos'] as $n => $p)
                        <figure>
                            <img src="{{ $asset($p['file']) }}" alt="{{ $p['caption'] }}"
                                class="aspect-[4/5] w-full object-cover grayscale-[15%]">
                            <figcaption class="mt-2 font-mono text-[0.62rem] leading-snug text-[var(--nb-faint)] sm:text-[0.68rem]">
                                <span class="text-[var(--nb-ink)]">Fig. {{ $n + 1 }}</span> {{ $p['caption'] }}
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>

            {{-- What you said --}}
            <section class="mt-10 border-t border-[var(--nb-rule)] pt-6">
                <button type="button" x-on:click="transcriptOpen = !transcriptOpen"
                    class="flex w-full items-center justify-between font-mono text-[0.7rem] uppercase tracking-[0.2em] text-[var(--nb-faint)]">
                    <span>What you said — {{ count($e['transcript']) }} lines</span>
                    <span x-text="transcriptOpen ? '−' : '+'">+</span>
                </button>
                <ol x-show="transcriptOpen" x-collapse x-cloak class="mt-4 space-y-2">
                    @foreach ($e['transcript'] as $j => [$t, $line])
                        <li>
                            <button type="button" x-on:click="seek('{{ $t }}', {{ $j }})"
                                class="grid w-full grid-cols-[2.75rem_1fr] gap-x-3 text-left sm:grid-cols-[3.25rem_1fr]"
                                x-bind:class="activeLine === {{ $j }} && 'text-[var(--nb-green)]'">
                                <span class="pt-0.5 font-mono text-[0.68rem] tabular-nums text-[var(--nb-faint)]">{{ $t }}</span>
                                <span class="font-mono text-[0.8rem] leading-relaxed">{{ $line }}</span>
                            </button>
                        </li>
                    @endforeach
                </ol>
            </section>

            {{-- Earlier --}}
            <section class="mt-10 border-t border-[var(--nb-rule)] pt-6">
                <h2 class="font-mono text-[0.7rem] uppercase tracking-[0.2em] text-[var(--nb-faint)]">Earlier in the journal</h2>
                <ul class="mt-2 divide-y divide-[var(--nb-rule)]">
                    @foreach ($e['earlier'] as $prev)
                        <li>
                            <a href="#" class="grid grid-cols-[4.5rem_1fr] gap-x-3 py-4 hover:text-[var(--nb-green)]">
                                <span class="font-mono text-xs uppercase leading-tight tracking-[0.14em]">
                                    <span class="block font-serif text-2xl tracking-normal">{{ $prev['date']->format('j') }}</span>{{ $prev['date']->format('M') }}
                                </span>
                                <span>
                                    <span class="block font-serif text-lg italic">{{ $prev['title'] }}</span>
                                    <span class="mt-0.5 block font-mono text-[0.72rem] leading-relaxed text-[var(--nb-faint)]">“{{ $prev['line'] }}”</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        </main>
    </div>
</div>
@endsection
